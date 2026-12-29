<?php
/**
 * services/RateLimitService.php
 * Dịch vụ chống dò mật khẩu (Brute-force Login Lockout) & Chống Spam (Rate Limiting) cho JobLink.
 * - Lưu trạng thái trên bảng `security_rate_limits` (tự tạo 1 lần), dự phòng bằng file tạm khi mất kết nối DB.
 * - Hỗ trợ khóa tạm tăng dần (Progressive Lockout) khi đăng nhập sai mật khẩu nhiều lần.
 */

require_once __DIR__ . '/../config/Database.php';

class RateLimitService {

    private const TABLE_NAME = 'security_rate_limits';

    // Ngưỡng khóa đăng nhập sai theo cặp (tài khoản + IP)
    public const LOGIN_MAX_ATTEMPTS      = 5;    // 5 lần sai liên tiếp trong 15 phút -> khóa 5 phút
    public const LOGIN_WINDOW_SECONDS    = 900;  // Cửa sổ đếm 15 phút
    public const LOGIN_IP_MAX_ATTEMPTS   = 15;   // 1 IP nhập sai 15 lần (trên nhiều tài khoản) -> khóa 15 phút
    public const LOGIN_IP_LOCK_SECONDS   = 900;

    private static $schemaChecked = false;

    /**
     * Lấy IP thực của client (ưu tiên REMOTE_ADDR để tránh bị giả mạo X-Forwarded-For)
     */
    public static function getClientIp() {
        $ip = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP)) {
            return '0.0.0.0';
        }
        return $ip;
    }

    /**
     * Định dạng thời gian chờ tiếng Việt dễ đọc
     */
    public static function formatWaitTime($seconds) {
        $sec = max(1, (int)$seconds);
        if ($sec >= 3600) {
            $h = intdiv($sec, 3600);
            $m = intdiv($sec % 3600, 60);
            return $m > 0 ? "{$h} giờ {$m} phút" : "{$h} giờ";
        }
        if ($sec >= 60) {
            $m = intdiv($sec, 60);
            $s = $sec % 60;
            return $s > 0 ? "{$m} phút {$s} giây" : "{$m} phút";
        }
        return "{$sec} giây";
    }

    /**
     * Tạo khóa định danh băm SHA-256 an toàn
     */
    private static function makeKey($action, $identifier) {
        $cleanAction = preg_replace('/[^a-z0-9_\-]/i', '', strtolower((string)$action)) ?: 'default';
        $cleanId = mb_strtolower(trim((string)$identifier), 'UTF-8');
        return $cleanAction . ':' . hash('sha256', $cleanId);
    }

    /**
     * Đảm bảo bảng security_rate_limits tồn tại (chỉ chạy DDL 1 lần)
     */
    private static function ensureSchema($db) {
        if (self::$schemaChecked || !$db) return;
        self::$schemaChecked = true;

        $flagFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'joblink_rate_limits_schema_v1.flag';
        if (is_file($flagFile)) return;

        try {
            $db->exec("
                CREATE TABLE IF NOT EXISTS `" . self::TABLE_NAME . "` (
                    `rate_key` VARCHAR(120) PRIMARY KEY,
                    `action_type` VARCHAR(50) NOT NULL,
                    `attempts` INT NOT NULL DEFAULT 0,
                    `first_attempt_at` DATETIME NOT NULL,
                    `last_attempt_at` DATETIME NOT NULL,
                    `locked_until` DATETIME NULL,
                    INDEX `idx_action_type` (`action_type`),
                    INDEX `idx_locked_until` (`locked_until`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ");
            @file_put_contents($flagFile, '1');
        } catch (Throwable $e) {
            error_log("[RateLimitService::ensureSchema Error] " . $e->getMessage());
        }
    }

    private static function readRecord($key) {
        $db = Database::getConnection();
        if ($db) {
            self::ensureSchema($db);
            try {
                $stmt = $db->prepare("SELECT rate_key, action_type, attempts, UNIX_TIMESTAMP(first_attempt_at) AS first_ts, UNIX_TIMESTAMP(last_attempt_at) AS last_ts, UNIX_TIMESTAMP(locked_until) AS locked_ts FROM `" . self::TABLE_NAME . "` WHERE rate_key = :k LIMIT 1");
                $stmt->execute([':k' => $key]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                return $row ?: null;
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), '1146') !== false) {
                    $flagFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'joblink_rate_limits_schema_v1.flag';
                    @unlink($flagFile);
                    self::$schemaChecked = false;
                    self::ensureSchema($db);
                }
                error_log("[RateLimitService::readRecord Error] " . $e->getMessage());
            }
        }

        return self::readFileFallback($key);
    }

    private static function saveRecord($key, $action, $attempts, $firstTs, $lastTs, $lockedTs = null) {
        $db = Database::getConnection();
        if ($db) {
            self::ensureSchema($db);
            try {
                $firstDt = date('Y-m-d H:i:s', $firstTs);
                $lastDt  = date('Y-m-d H:i:s', $lastTs);
                $lockDt  = $lockedTs ? date('Y-m-d H:i:s', $lockedTs) : null;

                $stmt = $db->prepare("
                    INSERT INTO `" . self::TABLE_NAME . "`
                    (rate_key, action_type, attempts, first_attempt_at, last_attempt_at, locked_until)
                    VALUES (:k, :act, :att, :fa, :la, :lu)
                    ON DUPLICATE KEY UPDATE
                        attempts = :att2,
                        first_attempt_at = :fa2,
                        last_attempt_at = :la2,
                        locked_until = :lu2
                ");
                $stmt->execute([
                    ':k'    => $key,
                    ':act'  => substr($action, 0, 50),
                    ':att'  => (int)$attempts,
                    ':fa'   => $firstDt,
                    ':la'   => $lastDt,
                    ':lu'   => $lockDt,
                    ':att2' => (int)$attempts,
                    ':fa2'  => $firstDt,
                    ':la2'  => $lastDt,
                    ':lu2'  => $lockDt,
                ]);

                // Dọn rác nhẹ (xác suất ~1% mỗi lượt ghi)
                if (mt_rand(1, 100) === 1) {
                    $cutoff = date('Y-m-d H:i:s', time() - 86400);
                    $db->prepare("DELETE FROM `" . self::TABLE_NAME . "` WHERE last_attempt_at < :c AND (locked_until IS NULL OR locked_until < NOW())")
                       ->execute([':c' => $cutoff]);
                }
                return true;
            } catch (Throwable $e) {
                error_log("[RateLimitService::saveRecord Error] " . $e->getMessage());
            }
        }

        return self::writeFileFallback($key, [
            'rate_key'    => $key,
            'action_type' => $action,
            'attempts'    => (int)$attempts,
            'first_ts'    => (int)$firstTs,
            'last_ts'     => (int)$lastTs,
            'locked_ts'   => $lockedTs ? (int)$lockedTs : null,
        ]);
    }

    private static function deleteRecord($key) {
        $db = Database::getConnection();
        if ($db) {
            self::ensureSchema($db);
            try {
                $stmt = $db->prepare("DELETE FROM `" . self::TABLE_NAME . "` WHERE rate_key = :k");
                $stmt->execute([':k' => $key]);
            } catch (Throwable $e) {
                error_log("[RateLimitService::deleteRecord Error] " . $e->getMessage());
            }
        }
        $file = self::fallbackPath($key);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private static function fallbackPath($key) {
        $dir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'joblink_rate_limits';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir . DIRECTORY_SEPARATOR . md5($key) . '.json';
    }

    private static function readFileFallback($key) {
        $file = self::fallbackPath($key);
        if (!is_file($file)) return null;
        $raw = @file_get_contents($file);
        if (!$raw) return null;
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    private static function writeFileFallback($key, array $data) {
        $file = self::fallbackPath($key);
        return @file_put_contents($file, json_encode($data), LOCK_EX) !== false;
    }

    // =========================================================================
    // 1. CHỐNG ĐĂNG NHẬP SAI MẬT KHẨU NHIỀU LẦN (PROGRESSIVE LOCKOUT)
    // =========================================================================

    /**
     * Kiểm tra tài khoản/IP hiện có đang bị khóa tạm đăng nhập không
     */
    public static function checkLoginLockout($username, $ip = null) {
        $ip = $ip ?: self::getClientIp();
        $now = time();

        $accKey = self::makeKey('login_acc', mb_strtolower(trim((string)$username), 'UTF-8') . '|' . $ip);
        $ipKey  = self::makeKey('login_ip', $ip);

        $maxRetry = 0;
        $lockedByIp = false;
        $accAttempts = 0;

        $accRec = self::readRecord($accKey);
        if ($accRec) {
            $lockedTs = (int)($accRec['locked_ts'] ?? 0);
            $lastTs   = (int)($accRec['last_ts'] ?? 0);
            if ($lockedTs > $now) {
                $maxRetry = max($maxRetry, $lockedTs - $now);
            }
            if (($now - $lastTs) <= self::LOGIN_WINDOW_SECONDS) {
                $accAttempts = (int)($accRec['attempts'] ?? 0);
            }
        }

        $ipRec = self::readRecord($ipKey);
        if ($ipRec) {
            $lockedTs = (int)($ipRec['locked_ts'] ?? 0);
            if ($lockedTs > $now) {
                $ipRetry = $lockedTs - $now;
                if ($ipRetry > $maxRetry) {
                    $maxRetry = $ipRetry;
                    $lockedByIp = true;
                }
            }
        }

        if ($maxRetry > 0) {
            $waitText = self::formatWaitTime($maxRetry);
            $msg = $lockedByIp
                ? "Thiết bị của bạn đã đăng nhập sai quá nhiều lần. Vui lòng thử lại sau {$waitText}!"
                : "Bạn đã nhập sai mật khẩu quá nhiều lần. Tài khoản tạm khóa đăng nhập trong {$waitText}!";
            return [
                'locked'      => true,
                'retry_after' => $maxRetry,
                'attempts'    => $accAttempts,
                'remaining'   => 0,
                'message'     => $msg,
            ];
        }

        $remaining = max(0, self::LOGIN_MAX_ATTEMPTS - ($accAttempts % self::LOGIN_MAX_ATTEMPTS));
        return [
            'locked'      => false,
            'retry_after' => 0,
            'attempts'    => $accAttempts,
            'remaining'   => $remaining,
            'message'     => '',
        ];
    }

    /**
     * Ghi nhận 1 lần đăng nhập thất bại và áp dụng khóa tạm tăng dần:
     * - 5 lần sai  -> khóa 5 phút
     * - 10 lần sai -> khóa 15 phút
     * - 15+ lần sai -> khóa 30 phút
     * - 15 lần sai theo IP (nhiều tài khoản) -> khóa IP 15 phút
     */
    public static function recordLoginFailure($username, $ip = null) {
        $ip = $ip ?: self::getClientIp();
        $now = time();

        $accKey = self::makeKey('login_acc', mb_strtolower(trim((string)$username), 'UTF-8') . '|' . $ip);
        $ipKey  = self::makeKey('login_ip', $ip);

        // 1. Cập nhật bộ đếm theo (tài khoản + IP)
        $accRec = self::readRecord($accKey);
        $accAttempts = 1;
        $accFirstTs = $now;
        if ($accRec) {
            $lastTs = (int)($accRec['last_ts'] ?? 0);
            // Reset chuỗi sai nếu đã qua cửa sổ 30 phút không có lỗi mới
            if (($now - $lastTs) <= (self::LOGIN_WINDOW_SECONDS * 2)) {
                $accAttempts = (int)($accRec['attempts'] ?? 0) + 1;
                $accFirstTs  = (int)($accRec['first_ts'] ?? $now);
            }
        }

        $accLockedTs = null;
        $lockSeconds = 0;
        if ($accAttempts >= 15 && ($accAttempts % 5 === 0)) {
            $lockSeconds = 1800; // 30 phút
        } elseif ($accAttempts >= 10 && ($accAttempts % 5 === 0)) {
            $lockSeconds = 900;  // 15 phút
        } elseif ($accAttempts >= self::LOGIN_MAX_ATTEMPTS && ($accAttempts % self::LOGIN_MAX_ATTEMPTS === 0)) {
            $lockSeconds = 300;  // 5 phút
        }
        if ($lockSeconds > 0) {
            $accLockedTs = $now + $lockSeconds;
        }
        self::saveRecord($accKey, 'login_acc', $accAttempts, $accFirstTs, $now, $accLockedTs);

        // 2. Cập nhật bộ đếm theo IP tổng thể
        $ipRec = self::readRecord($ipKey);
        $ipAttempts = 1;
        $ipFirstTs = $now;
        if ($ipRec && ($now - (int)($ipRec['first_ts'] ?? 0)) <= self::LOGIN_WINDOW_SECONDS) {
            $ipAttempts = (int)($ipRec['attempts'] ?? 0) + 1;
            $ipFirstTs  = (int)($ipRec['first_ts'] ?? $now);
        }
        $ipLockedTs = null;
        $ipLockSeconds = 0;
        if ($ipAttempts >= self::LOGIN_IP_MAX_ATTEMPTS) {
            $ipLockSeconds = self::LOGIN_IP_LOCK_SECONDS;
            $ipLockedTs = $now + $ipLockSeconds;
        }
        self::saveRecord($ipKey, 'login_ip', $ipAttempts, $ipFirstTs, $now, $ipLockedTs);

        $effectiveLock = max($lockSeconds, $ipLockSeconds);
        if ($effectiveLock > 0) {
            $waitText = self::formatWaitTime($effectiveLock);
            $msg = ($ipLockSeconds > $lockSeconds)
                ? "Thiết bị của bạn đã đăng nhập sai quá nhiều lần. Vui lòng thử lại sau {$waitText}!"
                : "Bạn đã nhập sai mật khẩu {$accAttempts} lần liên tiếp. Tài khoản tạm khóa đăng nhập trong {$waitText}!";
            return [
                'locked'      => true,
                'retry_after' => $effectiveLock,
                'attempts'    => $accAttempts,
                'remaining'   => 0,
                'message'     => $msg,
            ];
        }

        $mod = $accAttempts % self::LOGIN_MAX_ATTEMPTS;
        $remaining = self::LOGIN_MAX_ATTEMPTS - $mod;
        $msg = 'Tài khoản hoặc mật khẩu không chính xác!';
        if ($remaining <= 2) {
            $msg .= " (Còn {$remaining} lần thử trước khi bị khóa tạm thời)";
        }

        return [
            'locked'      => false,
            'retry_after' => 0,
            'attempts'    => $accAttempts,
            'remaining'   => $remaining,
            'message'     => $msg,
        ];
    }

    /**
     * Xóa lịch sử nhập sai khi đăng nhập thành công
     */
    public static function clearLoginFailures($username, $ip = null) {
        $ip = $ip ?: self::getClientIp();
        $accKey = self::makeKey('login_acc', mb_strtolower(trim((string)$username), 'UTF-8') . '|' . $ip);
        self::deleteRecord($accKey);
    }

    // =========================================================================
    // 2. BỘ GIỚI HẠN TẦN SUẤT CHỐNG SPAM DÙNG CHUNG (RATE LIMITER)
    // =========================================================================

    /**
     * Ghi nhận 1 lượt thao tác và kiểm tra có vượt ngưỡng chống spam không
     *
     * @param string      $action        Tên hành động (vd: 'ai_chat', 'register', 'forgot_pw', 'msg_send', 'remind_emp')
     * @param string      $identifier    Định danh (IP, account_id, request_id...)
     * @param int         $maxAttempts   Số lượt tối đa trong cửa sổ thời gian
     * @param int         $windowSeconds Cửa sổ thời gian (giây)
     * @param int|null    $lockSeconds   Thời gian khóa khi vượt ngưỡng (mặc định bằng phần thời gian còn lại của cửa sổ)
     * @param string|null $actionLabel   Nhãn tiếng Việt cho thông báo lỗi
     * @return array ['allowed' => bool, 'attempts' => int, 'remaining' => int, 'retry_after' => int, 'message' => string]
     */
    public static function hit($action, $identifier, $maxAttempts, $windowSeconds, $lockSeconds = null, $actionLabel = null) {
        $now = time();
        $key = self::makeKey($action, $identifier);
        $rec = self::readRecord($key);
        $label = $actionLabel ?: 'thao tác này';

        if ($rec) {
            $lockedTs = (int)($rec['locked_ts'] ?? 0);
            if ($lockedTs > $now) {
                $retry = $lockedTs - $now;
                return [
                    'allowed'     => false,
                    'attempts'    => (int)($rec['attempts'] ?? $maxAttempts),
                    'remaining'   => 0,
                    'retry_after' => $retry,
                    'message'     => "Bạn thực hiện {$label} quá nhanh. Vui lòng chờ " . self::formatWaitTime($retry) . " rồi thử lại!",
                ];
            }

            $firstTs = (int)($rec['first_ts'] ?? 0);
            if (($now - $firstTs) < $windowSeconds) {
                $attempts = (int)($rec['attempts'] ?? 0) + 1;
                if ($attempts > $maxAttempts) {
                    $wait = ($lockSeconds !== null && $lockSeconds > 0)
                        ? (int)$lockSeconds
                        : max(1, $windowSeconds - ($now - $firstTs));
                    self::saveRecord($key, $action, $attempts, $firstTs, $now, $now + $wait);
                    return [
                        'allowed'     => false,
                        'attempts'    => $attempts,
                        'remaining'   => 0,
                        'retry_after' => $wait,
                        'message'     => "Bạn thực hiện {$label} quá nhiều lần. Vui lòng thử lại sau " . self::formatWaitTime($wait) . "!",
                    ];
                }
                self::saveRecord($key, $action, $attempts, $firstTs, $now, null);
                return [
                    'allowed'     => true,
                    'attempts'    => $attempts,
                    'remaining'   => max(0, $maxAttempts - $attempts),
                    'retry_after' => 0,
                    'message'     => '',
                ];
            }
        }

        // Bắt đầu cửa sổ đếm mới
        self::saveRecord($key, $action, 1, $now, $now, null);
        return [
            'allowed'     => true,
            'attempts'    => 1,
            'remaining'   => max(0, $maxAttempts - 1),
            'retry_after' => 0,
            'message'     => '',
        ];
    }

    /**
     * Xóa bộ đếm cho một hành động + định danh cụ thể
     */
    public static function reset($action, $identifier) {
        self::deleteRecord(self::makeKey($action, $identifier));
    }
}
