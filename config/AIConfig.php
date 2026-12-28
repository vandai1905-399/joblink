<?php
/**
 * config/AIConfig.php
 * File cấu hình và quản lý AI cho Hệ thống JobLink
 * Hỗ trợ chế độ Local AI Engine (chạy 100% nội bộ, không cần API ngoài) và Google Gemini AI
 */

require_once __DIR__ . '/Environment.php';
require_once __DIR__ . '/Database.php';

class AIConfig {
    // Chế độ AI mặc định: 'cloud' (Google Gemini AI Cloud)
    public const DEFAULT_ENGINE_MODE = 'cloud';
    public const GEMINI_MODEL        = 'gemini-4-hydrogen';
    public const API_BASE_URL        = 'https://generativelanguage.googleapis.com/v1beta/models/';
    public const REQUEST_TIMEOUT     = 20;
    public const PROJECT_NAME        = 'DoAnTotNghiep';
    public const BILLING_TIER        = 'Free tier';
    private const MODEL_CACHE_TTL    = 3600; // Làm mới danh sách model từ Google mỗi 1 giờ

    private static $cachedSettings = null;
    private static $cachedAutoModels = null;

    /**
     * Danh sách fallback mặc định sắp xếp từ phiên bản lớn nhất xuống thấp hơn
     */
    public static function getDefaultCandidateModels() {
        return [
            'gemini-4-hydrogen',
            'gemini-4-neon',
            'gemini-4-carbon',
            'gemini-3.8-flash',
            'gemini-3.7-flash',
            'gemini-3.6-flash',
            'gemini-3.5-flash',
            'gemini-3.5-flash-lite',
            'gemini-3.1-pro-preview',
            'gemini-3.1-flash-lite',
            'gemini-3-flash-preview',
            'gemini-2.5-pro',
            'gemini-2.5-flash-lite',
            'gemini-flash-latest',
        ];
    }

    /**
     * Trích xuất điểm phiên bản từ tên model Gemini để tự động ưu tiên phiên bản lớn nhất
     */
    public static function getModelVersionScore($modelId) {
        $id = strtolower(trim((string)$modelId));
        $major = 0.0;
        if (preg_match('/gemini-(\d+(?:\.\d+)?)/', $id, $m)) {
            $major = (float)$m[1];
        } elseif (strpos($id, 'flash-latest') !== false) {
            $major = 2.95;
        } elseif (strpos($id, 'pro-latest') !== false) {
            $major = 2.94;
        } elseif (strpos($id, 'flash-lite-latest') !== false) {
            $major = 2.93;
        }

        // Ưu tiên phiên bản ổn định hơn preview, ưu tiên flagship/pro/flash trước flash-lite
        $tier = 50;
        if (strpos($id, 'hydrogen') !== false) $tier = 90;
        elseif (strpos($id, 'carbon') !== false) $tier = 85;
        elseif (strpos($id, 'neon') !== false) $tier = 80;
        elseif (strpos($id, '-pro') !== false) $tier = 75;
        elseif (strpos($id, 'flash-lite') !== false) $tier = 55;
        elseif (strpos($id, 'flash') !== false) $tier = 70;

        $stability = (strpos($id, 'preview') !== false || strpos($id, 'exp') !== false) ? -5 : 5;
        return ($major * 1000) + $tier + $stability;
    }

    /**
     * Lọc các model text/chat phù hợp (loại bỏ model TTS, tạo ảnh, transcribe, robotics...)
     */
    public static function isTextChatModel($modelId) {
        $id = strtolower(trim((string)$modelId));
        if (strpos($id, 'gemini') === false) return false;
        $excluded = ['tts', 'image', 'nano-banana', 'transcribe', 'robotics', 'computer-use', 'customtools', 'embedding', 'aqa', 'argon'];
        foreach ($excluded as $kw) {
            if (strpos($id, $kw) !== false) return false;
        }
        return true;
    }

    /**
     * Tự động quét & xếp hạng các model từ Google Gemini API (ưu tiên phiên bản lớn nhất)
     */
    public static function resolveAutoModels($forceRefresh = false) {
        if (!$forceRefresh && self::$cachedAutoModels !== null) {
            return self::$cachedAutoModels;
        }

        $apiKey = self::getApiKey();
        if (empty($apiKey)) {
            self::$cachedAutoModels = self::getDefaultCandidateModels();
            return self::$cachedAutoModels;
        }

        // Kiểm tra cache trong DB để tránh gọi /models trên mỗi request
        if (!$forceRefresh) {
            $cacheRaw = self::get('ai_auto_models_cache', '');
            $cacheTs = (int)self::get('ai_auto_models_cached_at', 0);
            if (!empty($cacheRaw) && (time() - $cacheTs) < self::MODEL_CACHE_TTL) {
                $decoded = json_decode($cacheRaw, true);
                if (is_array($decoded) && !empty($decoded)) {
                    self::$cachedAutoModels = $decoded;
                    return self::$cachedAutoModels;
                }
            }
        }

        $url = 'https://generativelanguage.googleapis.com/v1beta/models?key=' . urlencode($apiKey);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $resolved = [];
        $metaList = [];
        if ($httpCode === 200 && !empty($response)) {
            $data = json_decode($response, true);
            foreach ($data['models'] ?? [] as $m) {
                $methods = $m['supportedGenerationMethods'] ?? [];
                if (!in_array('generateContent', $methods, true)) continue;
                $cleanId = str_replace('models/', '', (string)($m['name'] ?? ''));
                if (!self::isTextChatModel($cleanId)) continue;

                $resolved[] = $cleanId;
                $metaList[$cleanId] = [
                    'id'                 => $cleanId,
                    'display_name'       => $m['displayName'] ?? $cleanId,
                    'version'            => $m['version'] ?? '',
                    'description'        => $m['description'] ?? '',
                    'input_token_limit'  => $m['inputTokenLimit'] ?? null,
                    'output_token_limit' => $m['outputTokenLimit'] ?? null,
                    'score'              => self::getModelVersionScore($cleanId),
                ];
            }
        }

        if (!empty($resolved)) {
            usort($resolved, function ($a, $b) {
                return self::getModelVersionScore($b) <=> self::getModelVersionScore($a);
            });
            $resolved = array_values(array_unique($resolved));
            self::set('ai_auto_models_cache', json_encode($resolved, JSON_UNESCAPED_UNICODE), 'Danh sách model Gemini tự động sắp xếp theo phiên bản lớn nhất');
            self::set('ai_auto_models_meta_cache', json_encode($metaList, JSON_UNESCAPED_UNICODE), 'Metadata các model Gemini từ Google API');
            self::set('ai_auto_models_cached_at', (string)time(), 'Thời điểm cache model tự động');
            self::$cachedAutoModels = $resolved;
            return $resolved;
        }

        self::$cachedAutoModels = self::getDefaultCandidateModels();
        return self::$cachedAutoModels;
    }

    /**
     * Lấy danh sách candidate model để gọi theo thứ tự ưu tiên.
     * Mặc định ưu tiên model vừa phản hồi thành công gần nhất để tránh bị kẹt timeout ở các model preview/hết quota.
     */
    public static function getCandidateModels($forceRefresh = false, $prioritizeLastActive = true) {
        $models = self::resolveAutoModels($forceRefresh);
        $defaults = self::getDefaultCandidateModels();
        $merged = array_values(array_unique(array_merge($models, $defaults)));

        if ($prioritizeLastActive) {
            $lastActive = trim((string)self::get('ai_last_active_model', ''));
            if ($lastActive !== '' && self::isTextChatModel($lastActive)) {
                $merged = array_values(array_unique(array_merge([$lastActive], $merged)));
            }
        }

        return $merged;
    }

    /**
     * Lấy metadata các model đã quét từ Google API
     */
    public static function getResolvedModelsMeta($forceRefresh = false) {
        self::resolveAutoModels($forceRefresh);
        $raw = self::get('ai_auto_models_meta_cache', '');
        $decoded = !empty($raw) ? json_decode($raw, true) : [];
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Lưu tên model vừa phản hồi thành công gần nhất
     */
    public static function setLastActiveModel($modelId, $modelVersion = '') {
        if (empty($modelId)) return;
        self::set('ai_last_active_model', (string)$modelId, 'Model Gemini phản hồi thành công gần nhất');
        if (!empty($modelVersion)) {
            self::set('ai_last_active_version', (string)$modelVersion, 'Phiên bản model thực tế từ Google API');
        }
        self::set('ai_last_active_at', date('Y-m-d H:i:s'), 'Thời điểm phản hồi thành công gần nhất');
    }

    /**
     * Lấy danh sách các model Gemini (tương thích ngược)
     */
    public static function getSupportedModels() {
        $meta = self::getResolvedModelsMeta();
        if (!empty($meta)) {
            uasort($meta, function ($a, $b) {
                return ($b['score'] ?? 0) <=> ($a['score'] ?? 0);
            });
            $out = [];
            foreach ($meta as $id => $info) {
                $out[$id] = [
                    'name'  => ($info['display_name'] ?? $id) . " ({$id})",
                    'desc'  => $info['description'] ?? 'Model Google Gemini',
                    'badge' => 'Auto Latest',
                ];
            }
            return $out;
        }
        return [
            self::GEMINI_MODEL => [
                'name'  => 'Gemini 4 Hydrogen (Auto Latest)',
                'desc'  => 'Tự động chọn phiên bản Gemini cao nhất khả dụng.',
                'badge' => 'Google Gemini • Auto',
            ]
        ];
    }

    /**
     * Khởi tạo bảng system_settings nếu chưa có và lấy toàn bộ setting
     */
    public static function loadSettings() {
        if (self::$cachedSettings !== null) {
            return self::$cachedSettings;
        }

        self::$cachedSettings = [
            'ai_engine_mode'     => self::DEFAULT_ENGINE_MODE, // 'local' hoặc 'gemini'
            'gemini_api_key'     => self::getApiKey(),
            'gemini_model'       => self::GEMINI_MODEL,
            'gemini_is_active'   => '1',
            'gemini_temperature' => '0.2'
        ];

        try {
            $db = Database::getConnection();
            if ($db) {
                $markerFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'joblink_syssettings_schema_v1.flag';
                $ensureSettingsTable = function () use ($db, $markerFile) {
                    $db->exec("
                        CREATE TABLE IF NOT EXISTS system_settings (
                            setting_key VARCHAR(100) PRIMARY KEY,
                            setting_value TEXT NULL,
                            setting_group VARCHAR(50) DEFAULT 'general',
                            description VARCHAR(255) NULL,
                            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
                    ");
                    @file_put_contents($markerFile, '1');
                };

                if (!file_exists($markerFile)) {
                    $ensureSettingsTable();
                }

                try {
                    $stmt = $db->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_group = 'ai'");
                    $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
                } catch (PDOException $ex) {
                    if (strpos($ex->getMessage(), '1146') !== false) {
                        $ensureSettingsTable();
                        $stmt = $db->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_group = 'ai'");
                        $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
                    } else {
                        throw $ex;
                    }
                }

                if (!empty($rows)) {
                    foreach ($rows as $k => $v) {
                        if ($k === 'gemini_api_key') {
                            continue; // API key chỉ đọc từ biến môi trường / file .env
                        }
                        self::$cachedSettings[$k] = $v;
                    }
                }
            }
        } catch (Throwable $e) {
            error_log("[AIConfig::loadSettings Error] " . $e->getMessage());
        }

        return self::$cachedSettings;
    }

    /**
     * Lấy giá trị của một thiết lập AI
     */
    public static function get($key, $default = null) {
        $settings = self::loadSettings();
        return $settings[$key] ?? $default;
    }

    /**
     * Lấy chế độ chạy AI
     */
    public static function getEngineMode() {
        return self::DEFAULT_ENGINE_MODE;
    }

    /**
     * Kiểm tra xem hệ thống có đang ở chế độ Local engine không
     */
    public static function isLocalMode() {
        return empty(self::getApiKey());
    }

    /**
     * Lưu một thiết lập/cache nội bộ vào CSDL
     */
    public static function set($key, $value, $description = '') {
        try {
            $db = Database::getConnection();
            if ($db) {
                self::loadSettings(); // đảm bảo bảng đã được tạo
                $stmt = $db->prepare("
                    INSERT INTO system_settings (setting_key, setting_value, setting_group, description, updated_at)
                    VALUES (:key, :val, 'ai', :desc, NOW())
                    ON DUPLICATE KEY UPDATE setting_value = :val2, description = :desc2, updated_at = NOW()
                ");
                $stmt->execute([
                    ':key'   => $key,
                    ':val'   => $value,
                    ':desc'  => $description,
                    ':val2'  => $value,
                    ':desc2' => $description
                ]);
                if (self::$cachedSettings !== null) {
                    self::$cachedSettings[$key] = $value;
                }
                return true;
            }
        } catch (Throwable $e) {
            error_log("[AIConfig::set Error] " . $e->getMessage());
        }
        return false;
    }

    /**
     * Lấy API Key từ biến môi trường hoặc file .env cục bộ
     */
    public static function getApiKey() {
        return EnvironmentConfig::get('GEMINI_API_KEY');
    }

    /**
     * Trả về API Key dạng che bớt ký tự giữa để hiển thị an toàn trên UI
     */
    public static function getMaskedApiKey() {
        $key = self::getApiKey();
        if (strlen($key) <= 14) return $key;
        return substr($key, 0, 9) . str_repeat('•', 12) . substr($key, -6);
    }

    /**
     * Tự động lấy model Gemini có phiên bản lớn nhất khả dụng
     */
    public static function getModel() {
        $candidates = self::resolveAutoModels();
        return !empty($candidates[0]) ? $candidates[0] : self::GEMINI_MODEL;
    }

    /**
     * Lấy thông tin tổng quan API & AI đang vận hành thực tế
     */
    public static function getRuntimeInfo($forceRefresh = false) {
        $candidates = self::resolveAutoModels($forceRefresh);
        $meta = self::getResolvedModelsMeta($forceRefresh);
        $highestModel = $candidates[0] ?? self::GEMINI_MODEL;
        $lastActiveModel = self::get('ai_last_active_model', '') ?: $highestModel;
        $lastActiveVer = self::get('ai_last_active_version', '');
        if (empty($lastActiveVer) && isset($meta[$lastActiveModel]['version'])) {
            $lastActiveVer = $meta[$lastActiveModel]['version'];
        }
        if (empty($lastActiveVer) && isset($meta[$highestModel]['version'])) {
            $lastActiveVer = $meta[$highestModel]['version'];
        }

        return [
            'provider'           => 'Google Gemini Cloud AI',
            'fallback_engine'    => 'JobLink Local AI Engine',
            'project_name'       => self::PROJECT_NAME,
            'billing_tier'       => self::BILLING_TIER,
            'endpoint'           => self::API_BASE_URL,
            'key_source'         => 'Environment variable GEMINI_API_KEY or local .env file',
            'masked_key'         => self::getMaskedApiKey(),
            'highest_model'      => $highestModel,
            'highest_display'    => $meta[$highestModel]['display_name'] ?? $highestModel,
            'active_model'       => $lastActiveModel,
            'active_display'     => $meta[$lastActiveModel]['display_name'] ?? $lastActiveModel,
            'active_version'     => $lastActiveVer ?: 'v1beta (Auto Latest)',
            'last_active_at'     => self::get('ai_last_active_at', ''),
            'candidate_models'   => $candidates,
            'models_meta'        => $meta,
            'total_models_found' => count($meta),
        ];
    }

    /**
     * Lấy tên hiển thị của Engine AI hiện tại
     */
    public static function getEngineName() {
        return self::isLocalMode() ? 'JobLink Local AI Engine' : 'Google Gemini Cloud AI';
    }

    /**
     * Kiểm tra xem AI đã sẵn sàng hoạt động hay chưa
     */
    public static function isConfigured() {
        return !empty(self::getApiKey());
    }
}
