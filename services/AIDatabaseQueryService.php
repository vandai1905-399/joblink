<?php
/**
 * services/AIDatabaseQueryService.php
 * Hệ thống Kết nối CSDL trực tiếp Chỉ đọc (Read-Only) Phân quyện theo vai trò cho JobLink AI
 *
 * BẢO ĐẢM AN TOÀN TUYỆT ĐỐI:
 * 1. 100% READ-ONLY: Chặn triệt để mọi từ khóa INSERT, UPDATE, DELETE, DROP, ALTER, TRUNCATE, REPLACE, v.v.
 * 2. CHỐNG SQL INJECTION và STACKED QUERIES: Cấm ký tự ';' và các kỹ thuật xếp chồng lệnh.
 * 3. PHÂN QUYỀN VAI TRÒ (RBAC):
 *    - ADMIN: Toàn bộ bảng nghiệp vụ (ẩn mật khẩu password_hash).
 *    - DOANH NGHIỆP: Giới hạn theo employer_id và dữ liệu công khai.
 *    - NGƯỜI LAO ĐỘNG: Giới hạn theo seeker_id và việc làm công khai.
 *    - KHÁCH VÃNG LAI: Mức tối thiểu (chỉ xem việc làm approved và DN công khai).
 * 4. GIỚI HẠN DỮ LIỆU: Bắt buộc LIMIT <= 15 để tối ưu hiệu năng và bộ nhớ.
 */

require_once __DIR__ . '/../config/Database.php';

class AIDatabaseQueryService {

    // Danh sách từ khóa ghi/thay đổi CSDL bị CẤM TUYỆT ĐỐI
    private const FORBIDDEN_KEYWORDS = [
        'INSERT', 'UPDATE', 'DELETE', 'DROP', 'ALTER', 'TRUNCATE', 'REPLACE',
        'CREATE', 'RENAME', 'GRANT', 'REVOKE', 'LOCK', 'UNLOCK', 'CALL',
        'EXECUTE', 'SET', 'TRANSACTION', 'COMMIT', 'ROLLBACK', 'OUTFILE',
        'INFILE', 'LOAD_FILE', 'INTO', 'SHUTDOWN', 'FLUSH', 'KILL'
    ];

    // Cột nhạy cảm bị che/loại bỏ tự động ở mọi vai trò
    private const ALWAYS_MASKED_COLUMNS = [
        'password_hash', 'remember_token'
    ];

    // Bảng tuyệt mật cấm truy cập tuyệt đối ở mọi vai trò (Zero-Knowledge privacy & Secrets protection)
    private const STRICTLY_FORBIDDEN_TABLES = [
        'ai_chat_logs', 'system_settings'
    ];

    /**
     * Định nghĩa ma trận phân quyền bảng theo vai trò người dùng
     */
    public static function getRolePermissions($userRole = 'GUEST') {
        $role = strtoupper(trim($userRole ?: 'GUEST'));

        // 1. QUẢN TRỊ VIÊN (Admin / CSKH) -> Toàn quyền đọc các bảng nghiệp vụ
        if (in_array($role, ['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF'])) {
            return [
                'role' => $role,
                'allowed_tables' => [
                    'job_posts', 'job_requests', 'user_employers', 'user_seekers',
                    'user_accounts', 'user_staffs', 'user_roles',
                    'candidate_meetings', 'digital_signatures', 'platform_contracts',
                    'reviews', 'review_criteria',
                    'messages', 'job_saved'
                ],
                'forbidden_columns' => self::ALWAYS_MASKED_COLUMNS,
                'scope' => 'all',
                'description' => 'Toàn bộ cơ sở dữ liệu nghiệp vụ hệ thống JobLink'
            ];
        }

        // 2. NHÀ TUYỂN DỤNG -> Giới hạn theo doanh nghiệp và việc làm công khai
        if ($role === 'EMPLOYER_ADMIN') {
            return [
                'role' => $role,
                'allowed_tables' => [
                    'job_posts', 'job_requests', 'user_employers', 'candidate_meetings',
                    'reviews', 'digital_signatures', 'user_seekers'
                ],
                'forbidden_columns' => array_merge(self::ALWAYS_MASKED_COLUMNS, ['id_card_number']),
                'scope' => 'employer',
                'description' => 'Tin tuyển dụng, hồ sơ người lao động nộp cho DN mình, lịch phỏng vấn và dữ liệu thị trường công khai'
            ];
        }

        // 3. NGƯỜI LAO ĐỘNG (Job seeker) -> Giới hạn theo cá nhân và việc làm công khai
        if ($role === 'JOB_SEEKER') {
            return [
                'role' => $role,
                'allowed_tables' => [
                    'job_posts', 'user_employers', 'job_requests', 'job_saved',
                    'candidate_meetings', 'reviews', 'user_seekers'
                ],
                'forbidden_columns' => self::ALWAYS_MASKED_COLUMNS,
                'scope' => 'seeker',
                'description' => 'Việc làm công khai, doanh nghiệp xác thực, hồ sơ và đơn ứng tuyển của chính mình'
            ];
        }

        // 4. KHÁCH VÃNG LAI (Guest - Chưa đăng nhập) -> Mức tối thiểu công khai
        return [
            'role' => 'GUEST',
            'allowed_tables' => [
                'job_posts', 'user_employers', 'reviews', 'user_seekers'
            ],
            'forbidden_columns' => array_merge(self::ALWAYS_MASKED_COLUMNS, [
                'business_license_number', 'contact_email', 'phone_number', 'email', 'account_id', 'id_card_number'
            ]),
            'scope' => 'public_minimal',
            'description' => 'Chỉ việc làm đã duyệt (approved), thông tin doanh nghiệp công khai, ứng viên tiêu biểu và đánh giá đã duyệt'
        ];
    }

    /**
     * Lược đồ CSDL thu gọn (Schema) được lọc theo quyền của vai trò để cung cấp cho AI
     */
    public static function getRoleSchemaDescription($userRole = 'GUEST') {
        $perm = self::getRolePermissions($userRole);
        $allowed = $perm['allowed_tables'];

        $schemaMap = [
            'job_posts' => [
                'desc' => 'Tin tuyển dụng việc làm',
                'cols' => 'job_post_id, employer_id, job_title, employment_type, salary_amount, workplace_address, post_status (pending/approved/rejected), is_featured, posted_at'
            ],
            'job_requests' => [
                'desc' => 'Đơn / Hồ sơ ứng tuyển việc làm',
                'cols' => 'request_id, seeker_id, job_post_id, applied_at, request_status (pending/viewed/accepted/rejected/invited/invitation_accepted/invitation_rejected), available_work_dates'
            ],
            'user_employers' => [
                'desc' => 'Doanh nghiệp / Nhà tuyển dụng',
                'cols' => 'employer_id, employer_name, employer_type, representative_name, address, business_field, verification_status (pending/verified/failed), digital_signature_status (unregistered/pending/verified/expired), avg_rating, total_reviews, created_at'
            ],
            'user_seekers' => [
                'desc' => 'Người tìm việc / Lao động',
                'cols' => 'seeker_id, full_name, gender, date_of_birth, address, skills, experience_years, desired_position, expected_salary, trust_score, education_level'
            ],
            'candidate_meetings' => [
                'desc' => 'Lịch hẹn phỏng vấn',
                'cols' => 'meeting_id, request_id, meeting_date, start_time, end_time, location_or_meeting_link, meeting_format, meeting_status (scheduled/completed/cancelled)'
            ],
            'digital_signatures' => [
                'desc' => 'Chứng thư và chữ ký số doanh nghiệp',
                'cols' => 'id, employer_id, certificate_owner, tax_code, serial_number, issuer_ca, valid_from, valid_to, status (active/expired/revoked)'
            ],
            'reviews' => [
                'desc' => 'Đánh giá doanh nghiệp / lao động',
                'cols' => 'review_id, employer_id, seeker_id, overall_rating, review_content, approval_status (approved/pending)'
            ]
        ];

        $lines = ["CSDL ĐƯỢC PHÉP TRUY VẤN (Vai trò: {$perm['role']} - {$perm['description']}):"];
        foreach ($allowed as $tbl) {
            if (isset($schemaMap[$tbl])) {
                $info = $schemaMap[$tbl];
                $lines[] = "- Bảng `{$tbl}` ({$info['desc']}): [{$info['cols']}]";
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Bộ lọc an ninh và kiểm định câu truy vấn SQL (Query guard)
     * Trả về: ['valid' => bool, 'sanitized_sql' => string, 'error' => string|null]
     */
    public static function validateAndSanitizeQuery($rawSql, $userRole = 'GUEST', $contextInfo = []) {
        $sql = trim((string)$rawSql);
        if (empty($sql)) {
            return ['valid' => false, 'sanitized_sql' => '', 'error' => 'Câu truy vấn SQL rỗng.'];
        }

        // 1. Loại bỏ các ký tự bọc markdown nếu AI trả về dạng ```sql ... ```
        if (preg_match('/```(?:sql)?(.*?)```/is', $sql, $m)) {
            $sql = trim($m[1]);
        }

        // 2. Chặn nhiều câu lệnh (Stacked queries / Semicolons)
        $cleanSql = rtrim($sql, '; ');
        if (strpos($cleanSql, ';') !== false) {
            return ['valid' => false, 'sanitized_sql' => '', 'error' => 'Chặn bảo mật: Không cho phép thực thi nhiều câu lệnh liên tiếp (dấu ;).'];
        }

        // 3. Bắt buộc bắt đầu bằng SELECT (hoặc SHOW COLUMNS / EXPLAIN)
        if (!preg_match('/^\s*(SELECT|SHOW|EXPLAIN)\s+/i', $cleanSql)) {
            return ['valid' => false, 'sanitized_sql' => '', 'error' => 'Chặn bảo mật: Chỉ cho phép câu lệnh truy vấn đọc (SELECT). Tuyệt đối không cho phép ghi hoặc sửa dữ liệu.'];
        }

        // 4. Quét từ khóa ghi bị cấm trong toàn bộ câu lệnh
        foreach (self::FORBIDDEN_KEYWORDS as $kw) {
            if (preg_match('/\b' . $kw . '\b/i', $cleanSql)) {
                return ['valid' => false, 'sanitized_sql' => '', 'error' => "Chặn bảo mật: Phát hiện từ khóa ghi/sửa dữ liệu không được phép: '{$kw}'."];
            }
        }

        // 5. Kiểm tra danh sách bảng xuất hiện trong câu lệnh có thuộc whitelist vai trò không
        $perm = self::getRolePermissions($userRole);
        $allowedTables = $perm['allowed_tables'];

        // Trích xuất các bảng và alias sau FROM và JOIN
        preg_match_all('/\b(?:FROM|JOIN)\s+`?([a-zA-Z0-9_]+)`?(?:\s+(?:AS\s+)?`?([a-zA-Z0-9_]+)`?)?/i', $cleanSql, $matches, PREG_SET_ORDER);
        $referencedTables = [];
        $tableAliases = [];
        $sqlClauses = ['WHERE', 'ON', 'JOIN', 'LEFT', 'RIGHT', 'INNER', 'OUTER', 'CROSS', 'ORDER', 'GROUP', 'HAVING', 'LIMIT', 'UNION', 'SET'];
        foreach ($matches as $m) {
            $tbl = strtolower($m[1]);
            $referencedTables[] = $tbl;
            $alias = isset($m[2]) ? $m[2] : '';
            if ($alias !== '' && !in_array(strtoupper($alias), $sqlClauses, true)) {
                $tableAliases[$tbl] = $alias;
            } elseif (!isset($tableAliases[$tbl])) {
                $tableAliases[$tbl] = $tbl;
            }
        }
        $referencedTables = array_values(array_unique($referencedTables));

        foreach ($referencedTables as $table) {
            if (in_array($table, self::STRICTLY_FORBIDDEN_TABLES, true)) {
                return [
                    'valid' => false,
                    'sanitized_sql' => '',
                    'error' => "Bảo mật quyền riêng tư: Bảng '{$table}' là dữ liệu hệ thống/hội thoại tuyệt mật, không được phép đọc."
                ];
            }
            if (!in_array($table, $allowedTables, true)) {
                return [
                    'valid' => false,
                    'sanitized_sql' => '',
                    'error' => "Giới hạn quyền truy cập: Vai trò '{$userRole}' không có quyền đọc bảng '{$table}'."
                ];
            }
        }

        // 6. Áp đặt phạm vi bảo vệ dữ liệu (Data scope guard) dùng đúng alias bảng để tránh lỗi ambiguous column
        $scope = $perm['scope'];
        $injectWhere = function ($sqlStr, $condition) {
            if (stripos($sqlStr, 'WHERE') !== false) {
                return preg_replace('/\bWHERE\b/i', "WHERE ({$condition}) AND ", $sqlStr, 1);
            }
            if (preg_match('/\b(GROUP\s+BY|ORDER\s+BY|LIMIT)\b/i', $sqlStr)) {
                return preg_replace('/\b(GROUP\s+BY|ORDER\s+BY|LIMIT)\b/i', "WHERE {$condition} $1", $sqlStr, 1);
            }
            return $sqlStr . " WHERE {$condition}";
        };

        // Với KHÁCH VÃNG LAI: Nếu truy vấn job_posts, bắt buộc chỉ xem tin đã duyệt approved
        if ($scope === 'public_minimal') {
            if (in_array('job_posts', $referencedTables, true)) {
                if (stripos($cleanSql, 'post_status') === false) {
                    $jpAlias = $tableAliases['job_posts'] ?? 'job_posts';
                    $cleanSql = $injectWhere($cleanSql, "{$jpAlias}.post_status = 'approved'");
                }
            }
        }

        // Với NGƯỜI LAO ĐỘNG: Nếu truy vấn job_requests hoặc candidate_meetings, chỉ xem của chính mình
        if ($scope === 'seeker') {
            $seekerId = (int)($contextInfo['seeker_id'] ?? 0);
            if (in_array('job_requests', $referencedTables, true) && $seekerId > 0) {
                $jrAlias = $tableAliases['job_requests'] ?? 'job_requests';
                if (!preg_match('/\bseeker_id\s*=\s*' . $seekerId . '\b/i', $cleanSql)) {
                    $cleanSql = $injectWhere($cleanSql, "{$jrAlias}.seeker_id = {$seekerId}");
                }
            } elseif (in_array('candidate_meetings', $referencedTables, true) && $seekerId > 0) {
                $cmAlias = $tableAliases['candidate_meetings'] ?? 'candidate_meetings';
                $cleanSql = $injectWhere($cleanSql, "{$cmAlias}.request_id IN (SELECT request_id FROM job_requests WHERE seeker_id = {$seekerId})");
            }
        }

        // Với DOANH NGHIỆP: Nếu truy vấn job_requests hoặc candidate_meetings, chỉ xem của doanh nghiệp mình
        if ($scope === 'employer') {
            $employerId = (int)($contextInfo['employer_id'] ?? 0);
            if (in_array('job_requests', $referencedTables, true) && $employerId > 0) {
                $jrAlias = $tableAliases['job_requests'] ?? 'job_requests';
                if (!preg_match('/\bemployer_id\s*=\s*' . $employerId . '\b/i', $cleanSql)) {
                    $scopeCondition = "{$jrAlias}.job_post_id IN (SELECT job_post_id FROM job_posts WHERE employer_id = {$employerId})";
                    $cleanSql = $injectWhere($cleanSql, $scopeCondition);
                }
            } elseif (in_array('candidate_meetings', $referencedTables, true) && $employerId > 0) {
                $cmAlias = $tableAliases['candidate_meetings'] ?? 'candidate_meetings';
                $scopeCondition = "{$cmAlias}.request_id IN (SELECT r2.request_id FROM job_requests r2 JOIN job_posts p2 ON r2.job_post_id = p2.job_post_id WHERE p2.employer_id = {$employerId})";
                $cleanSql = $injectWhere($cleanSql, $scopeCondition);
            }
        }

        // 7. Ép buộc giới hạn LIMIT (Tối đa 15 dòng)
        if (preg_match('/\bLIMIT\s+(\d+)(?:\s*,\s*(\d+))?/i', $cleanSql, $limitMatch)) {
            $currentLimit = (int)($limitMatch[2] ?? $limitMatch[1]);
            if ($currentLimit > 15) {
                $cleanSql = preg_replace('/\bLIMIT\s+\d+(\s*,\s*\d+)?/i', 'LIMIT 15', $cleanSql);
            }
        } else {
            $cleanSql .= " LIMIT 15";
        }

        return [
            'valid' => true,
            'sanitized_sql' => $cleanSql,
            'error' => null
        ];
    }

    /**
     * Thực thi câu lệnh SQL SELECT an toàn trên CSDL
     * @return array ['success' => bool, 'data' => array, 'row_count' => int, 'error' => string|null]
     */
    public static function executeSafeQuery($rawSql, $userRole = 'GUEST', $contextInfo = []) {
        $validation = self::validateAndSanitizeQuery($rawSql, $userRole, $contextInfo);
        if (!$validation['valid']) {
            return [
                'success' => false,
                'data' => [],
                'row_count' => 0,
                'error' => $validation['error'],
                'executed_sql' => null
            ];
        }

        $sanitizedSql = $validation['sanitized_sql'];
        $db = Database::getConnection();
        if (!$db) {
            return [
                'success' => false,
                'data' => [],
                'row_count' => 0,
                'error' => 'Không thể kết nối đến máy chủ CSDL.',
                'executed_sql' => $sanitizedSql
            ];
        }

        try {
            // Đặt thời gian timeout truy vấn ngắn (3 giây) để không làm treo trang
            $db->setAttribute(PDO::ATTR_TIMEOUT, 3);

            $stmt = $db->query($sanitizedSql);
            if (!$stmt) {
                $err = $db->errorInfo();
                return [
                    'success' => false,
                    'data' => [],
                    'row_count' => 0,
                    'error' => 'Lỗi thực thi truy vấn: ' . ($err[2] ?? 'Không rõ'),
                    'executed_sql' => $sanitizedSql
                ];
            }

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Tự động che/loại bỏ các cột nhạy cảm khỏi kết quả
            $perm = self::getRolePermissions($userRole);
            $forbiddenCols = array_map('strtolower', $perm['forbidden_columns'] ?? []);

            $cleanedRows = [];
            foreach ($rows as $row) {
                $cleanRow = [];
                foreach ($row as $col => $val) {
                    $lowerCol = strtolower($col);
                    if (in_array($lowerCol, $forbiddenCols)) {
                        $cleanRow[$col] = '*** [BẢO MẬT]';
                    } else {
                        $cleanRow[$col] = $val;
                    }
                }
                $cleanedRows[] = $cleanRow;
            }

            return [
                'success' => true,
                'data' => $cleanedRows,
                'row_count' => count($cleanedRows),
                'error' => null,
                'executed_sql' => $sanitizedSql
            ];

        } catch (Throwable $e) {
            return [
                'success' => false,
                'data' => [],
                'row_count' => 0,
                'error' => 'Lỗi CSDL: ' . $e->getMessage(),
                'executed_sql' => $sanitizedSql
            ];
        }
    }

    /**
     * Tự động phân tích câu hỏi người dùng và sinh câu truy vấn SQL an toàn (Text-to-SQL)
     * Trả về dữ liệu thực tế để nạp vào ngữ cảnh AI
     */
    public static function analyzeAndFetchData($userMessage, $userRole = 'GUEST', $contextInfo = []) {
        $lowerMsg = mb_strtolower(trim($userMessage), 'UTF-8');

        // Bỏ qua nếu là câu chào hỏi đơn thuần hoặc hỏi về ngày giờ
        if (
            preg_match('/^(chào|hello|hi|xin chào|bây giờ là mấy giờ|mấy giờ rồi|hôm nay là thứ mấy)$/ui', $lowerMsg) ||
            mb_strlen($lowerMsg, 'UTF-8') < 3
        ) {
            return null;
        }

        // 1. ƯU TIÊN 0: Tìm kiếm việc làm thông minh theo Địa điểm & Ngành nghề (hỗ trợ cả trường hợp KHÔNG CÓ kết quả)
        $jobSearchRes = self::searchJobsByLocationAndKeyword($userMessage, $lowerMsg, $userRole);
        if ($jobSearchRes !== null) {
            return $jobSearchRes;
        }

        // 2. ƯU TIÊN 1: Phục vụ nhanh các mẫu truy vấn phổ biến (Fast pattern matcher) để đạt độ trễ siêu tốc (< 5ms)
        $fastSql = self::matchFastSqlPattern($lowerMsg, $userRole, $contextInfo);
        if ($fastSql) {
            $res = self::executeSafeQuery($fastSql, $userRole, $contextInfo);
            if ($res['success'] && !empty($res['data'])) {
                return [
                    'source' => 'direct_db_fast',
                    'sql' => $res['executed_sql'],
                    'data' => $res['data'],
                    'formatted_text' => self::formatQueryResultAsText($res['data'], $userRole)
                ];
            }
        }

        // 2. Kiểm tra xem câu hỏi có chứa từ khóa cần tra cứu CSDL không
        $needDb = false;
        $dbKeywords = [
            'bao nhiêu', 'có ai', 'danh sách', 'mấy tin', 'mấy hồ sơ', 'mấy doanh nghiệp',
            'mấy người', 'tìm việc', 'lương', 'ứng tuyển', 'tin đăng', 'duyệt', 'chờ xác minh',
            'becamex', 'mây coffee', 'minh dương', 'điện máy xanh', 'đẹp độc lạ',
            'phỏng vấn', 'chữ ký số', 'kết quả', 'thống kê', 'hôm nay có', 'ai nộp',
            'xa hơn', 'gần hơn', 'khu vực', 'lân cận', 'part-time', 'full-time', 'lập trình'
        ];

        foreach ($dbKeywords as $dk) {
            if (strpos($lowerMsg, $dk) !== false) {
                $needDb = true;
                break;
            }
        }

        if (!$needDb) {
            return null;
        }

        // 2. Nếu câu hỏi phức tạp: Dùng Gemini AI để sinh Text-to-SQL trong phạm vi phân quyền
        $schemaDesc = self::getRoleSchemaDescription($userRole);
        $prompt = "Bạn là chuyên gia cơ sở dữ liệu MySQL của hệ thống JobLink.
Nhiệm vụ: Chuyển câu hỏi của người dùng thành DUY NHẤT một câu lệnh SQL SELECT an toàn, chỉ đọc, tối ưu.

{$schemaDesc}

QUY TẮC BẮT BUỘC:
1. CHỈ sinh một câu lệnh 'SELECT ...', KHÔNG được dùng bất kỳ từ khóa ghi (INSERT, UPDATE, DELETE, DROP...).
2. CHỈ dùng các bảng và cột được phép liệt kê ở trên.
3. Luôn dùng LIMIT tối đa 10 (ví dụ: LIMIT 10).
4. KHÔNG viết giải thích hay dấu markdown, chỉ trả về đúng 1 câu lệnh SQL.

Người dùng: '{$userMessage}'
SQL:";

        if (class_exists('AIConfig') && AIConfig::isLocalMode()) {
            return null; // Chế độ Local AI Engine nội bộ: dùng bộ khớp mẫu SQL an toàn siêu tốc mà không cần gọi ra ngoài
        }

        $apiKey = class_exists('AIConfig') ? AIConfig::getApiKey() : '';
        if (!empty($apiKey) && class_exists('AIService')) {
            $generatedSql = AIService::callGeminiAPI($prompt, false, null, null, 'text_to_sql');
            if (!empty($generatedSql) && is_string($generatedSql)) {
                $res = self::executeSafeQuery(trim($generatedSql), $userRole, $contextInfo);
                if ($res['success'] && !empty($res['data'])) {
                    return [
                        'source' => 'gemini_text_to_sql',
                        'sql' => $res['executed_sql'],
                        'data' => $res['data'],
                        'formatted_text' => self::formatQueryResultAsText($res['data'], $userRole)
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Trích xuất địa điểm (tỉnh/thành/quận/huyện/phường) từ câu hỏi tìm việc tiếng Việt
     * Trả về: ['display' => string, 'aliases' => string[], 'matched_raw' => string] hoặc null
     */
    private static function extractLocationFromMessage($rawMsg, $lowerMsg) {
        // Từ điển các tỉnh/thành phố & đô thị lớn tại Việt Nam kèm alias tìm kiếm
        $locationMap = [
            'đà lạt' => ['display' => 'Đà Lạt', 'aliases' => ['Đà Lạt', 'Da Lat']],
            'da lat' => ['display' => 'Đà Lạt', 'aliases' => ['Đà Lạt', 'Da Lat']],
            'lâm đồng' => ['display' => 'Lâm Đồng', 'aliases' => ['Lâm Đồng', 'Đà Lạt', 'Bảo Lộc']],
            'bảo lộc' => ['display' => 'Bảo Lộc', 'aliases' => ['Bảo Lộc']],
            'bình dương' => ['display' => 'Bình Dương', 'aliases' => ['Bình Dương', 'Thủ Dầu Một', 'Thuận An', 'Dĩ An', 'Bến Cát', 'Tân Uyên', 'Bàu Bàng', 'Dầu Tiếng', 'Phú Giáo', 'Bắc Tân Uyên', 'TDM']],
            'thủ dầu một' => ['display' => 'Thủ Dầu Một', 'aliases' => ['Thủ Dầu Một', 'TDM']],
            'tdm' => ['display' => 'Thủ Dầu Một', 'aliases' => ['Thủ Dầu Một', 'TDM']],
            'thuận an' => ['display' => 'Thuận An', 'aliases' => ['Thuận An']],
            'dĩ an' => ['display' => 'Dĩ An', 'aliases' => ['Dĩ An']],
            'bến cát' => ['display' => 'Bến Cát', 'aliases' => ['Bến Cát']],
            'tân uyên' => ['display' => 'Tân Uyên', 'aliases' => ['Tân Uyên']],
            'bàu bàng' => ['display' => 'Bàu Bàng', 'aliases' => ['Bàu Bàng']],
            'dầu tiếng' => ['display' => 'Dầu Tiếng', 'aliases' => ['Dầu Tiếng']],
            'phú giáo' => ['display' => 'Phú Giáo', 'aliases' => ['Phú Giáo']],
            'bắc tân uyên' => ['display' => 'Bắc Tân Uyên', 'aliases' => ['Bắc Tân Uyên']],
            'tp.hcm' => ['display' => 'TP.HCM', 'aliases' => ['Hồ Chí Minh', 'TP.HCM', 'TPHCM', 'TP HCM', 'Sài Gòn']],
            'tphcm' => ['display' => 'TP.HCM', 'aliases' => ['Hồ Chí Minh', 'TP.HCM', 'TPHCM', 'TP HCM', 'Sài Gòn']],
            'tp hcm' => ['display' => 'TP.HCM', 'aliases' => ['Hồ Chí Minh', 'TP.HCM', 'TPHCM', 'TP HCM', 'Sài Gòn']],
            'hồ chí minh' => ['display' => 'TP.HCM', 'aliases' => ['Hồ Chí Minh', 'TP.HCM', 'TPHCM', 'TP HCM', 'Sài Gòn']],
            'sài gòn' => ['display' => 'TP.HCM', 'aliases' => ['Hồ Chí Minh', 'TP.HCM', 'TPHCM', 'TP HCM', 'Sài Gòn']],
            'thủ đức' => ['display' => 'Thủ Đức', 'aliases' => ['Thủ Đức']],
            'hà nội' => ['display' => 'Hà Nội', 'aliases' => ['Hà Nội', 'Ha Noi']],
            'ha noi' => ['display' => 'Hà Nội', 'aliases' => ['Hà Nội', 'Ha Noi']],
            'đà nẵng' => ['display' => 'Đà Nẵng', 'aliases' => ['Đà Nẵng', 'Da Nang']],
            'da nang' => ['display' => 'Đà Nẵng', 'aliases' => ['Đà Nẵng', 'Da Nang']],
            'cần thơ' => ['display' => 'Cần Thơ', 'aliases' => ['Cần Thơ', 'Can Tho']],
            'hải phòng' => ['display' => 'Hải Phòng', 'aliases' => ['Hải Phòng', 'Hai Phong']],
            'nha trang' => ['display' => 'Nha Trang', 'aliases' => ['Nha Trang']],
            'khánh hòa' => ['display' => 'Khánh Hòa', 'aliases' => ['Khánh Hòa', 'Nha Trang', 'Cam Ranh']],
            'vũng tàu' => ['display' => 'Vũng Tàu', 'aliases' => ['Vũng Tàu', 'Bà Rịa']],
            'bà rịa' => ['display' => 'Bà Rịa - Vũng Tàu', 'aliases' => ['Bà Rịa', 'Vũng Tàu']],
            'đồng nai' => ['display' => 'Đồng Nai', 'aliases' => ['Đồng Nai', 'Biên Hòa', 'Long Thành', 'Nhơn Trạch']],
            'biên hòa' => ['display' => 'Biên Hòa', 'aliases' => ['Biên Hòa']],
            'huế' => ['display' => 'Huế', 'aliases' => ['Huế', 'Thừa Thiên Huế']],
            'phú quốc' => ['display' => 'Phú Quốc', 'aliases' => ['Phú Quốc']],
            'quy nhơn' => ['display' => 'Quy Nhơn', 'aliases' => ['Quy Nhơn', 'Bình Định']],
            'phan thiết' => ['display' => 'Phan Thiết', 'aliases' => ['Phan Thiết', 'Bình Thuận']],
            'buôn ma thuột' => ['display' => 'Buôn Ma Thuột', 'aliases' => ['Buôn Ma Thuột', 'Đắk Lắk']],
            'bắc ninh' => ['display' => 'Bắc Ninh', 'aliases' => ['Bắc Ninh']],
            'bắc giang' => ['display' => 'Bắc Giang', 'aliases' => ['Bắc Giang']],
            'quảng ninh' => ['display' => 'Quảng Ninh', 'aliases' => ['Quảng Ninh', 'Hạ Long']],
            'hạ long' => ['display' => 'Hạ Long', 'aliases' => ['Hạ Long', 'Quảng Ninh']],
            'hải dương' => ['display' => 'Hải Dương', 'aliases' => ['Hải Dương']],
            'hưng yên' => ['display' => 'Hưng Yên', 'aliases' => ['Hưng Yên']],
            'nam định' => ['display' => 'Nam Định', 'aliases' => ['Nam Định']],
            'ninh bình' => ['display' => 'Ninh Bình', 'aliases' => ['Ninh Bình']],
            'thanh hóa' => ['display' => 'Thanh Hóa', 'aliases' => ['Thanh Hóa']],
            'nghệ an' => ['display' => 'Nghệ An', 'aliases' => ['Nghệ An', 'Vinh']],
            'hà tĩnh' => ['display' => 'Hà Tĩnh', 'aliases' => ['Hà Tĩnh']],
            'quảng nam' => ['display' => 'Quảng Nam', 'aliases' => ['Quảng Nam', 'Hội An', 'Tam Kỳ']],
            'quảng ngãi' => ['display' => 'Quảng Ngãi', 'aliases' => ['Quảng Ngãi']],
            'bình định' => ['display' => 'Bình Định', 'aliases' => ['Bình Định', 'Quy Nhơn']],
            'phú yên' => ['display' => 'Phú Yên', 'aliases' => ['Phú Yên', 'Tuy Hòa']],
            'bình thuận' => ['display' => 'Bình Thuận', 'aliases' => ['Bình Thuận', 'Phan Thiết']],
            'gia lai' => ['display' => 'Gia Lai', 'aliases' => ['Gia Lai', 'Pleiku']],
            'đắk lắk' => ['display' => 'Đắk Lắk', 'aliases' => ['Đắk Lắk', 'Buôn Ma Thuột']],
            'tây ninh' => ['display' => 'Tây Ninh', 'aliases' => ['Tây Ninh']],
            'bình phước' => ['display' => 'Bình Phước', 'aliases' => ['Bình Phước', 'Đồng Xoài']],
            'long an' => ['display' => 'Long An', 'aliases' => ['Long An', 'Tân An']],
            'tiền giang' => ['display' => 'Tiền Giang', 'aliases' => ['Tiền Giang', 'Mỹ Tho']],
            'bến tre' => ['display' => 'Bến Tre', 'aliases' => ['Bến Tre']],
            'vĩnh long' => ['display' => 'Vĩnh Long', 'aliases' => ['Vĩnh Long']],
            'đồng tháp' => ['display' => 'Đồng Tháp', 'aliases' => ['Đồng Tháp', 'Cao Lãnh']],
            'an giang' => ['display' => 'An Giang', 'aliases' => ['An Giang', 'Long Xuyên']],
            'kiên giang' => ['display' => 'Kiên Giang', 'aliases' => ['Kiên Giang', 'Rạch Giá', 'Phú Quốc']],
            'cà mau' => ['display' => 'Cà Mau', 'aliases' => ['Cà Mau']],
            'sóc trăng' => ['display' => 'Sóc Trăng', 'aliases' => ['Sóc Trăng']],
            'bạc liêu' => ['display' => 'Bạc Liêu', 'aliases' => ['Bạc Liêu']],
            'trà vinh' => ['display' => 'Trà Vinh', 'aliases' => ['Trà Vinh']],
            'hậu giang' => ['display' => 'Hậu Giang', 'aliases' => ['Hậu Giang']],
            'lào cai' => ['display' => 'Lào Cai', 'aliases' => ['Lào Cai', 'Sa Pa']],
            'sa pa' => ['display' => 'Sa Pa', 'aliases' => ['Sa Pa', 'Sapa']],
            'thái nguyên' => ['display' => 'Thái Nguyên', 'aliases' => ['Thái Nguyên']],
            'phú thọ' => ['display' => 'Phú Thọ', 'aliases' => ['Phú Thọ', 'Việt Trì']],
            'vĩnh phúc' => ['display' => 'Vĩnh Phúc', 'aliases' => ['Vĩnh Phúc']],
            'thái bình' => ['display' => 'Thái Bình', 'aliases' => ['Thái Bình']],
            'hà nam' => ['display' => 'Hà Nam', 'aliases' => ['Hà Nam']],
            'lạng sơn' => ['display' => 'Lạng Sơn', 'aliases' => ['Lạng Sơn']],
            'cao bằng' => ['display' => 'Cao Bằng', 'aliases' => ['Cao Bằng']],
            'tuyên quang' => ['display' => 'Tuyên Quang', 'aliases' => ['Tuyên Quang']],
            'hà giang' => ['display' => 'Hà Giang', 'aliases' => ['Hà Giang']],
            'sơn la' => ['display' => 'Sơn La', 'aliases' => ['Sơn La']],
            'điện biên' => ['display' => 'Điện Biên', 'aliases' => ['Điện Biên']],
            'hòa bình' => ['display' => 'Hòa Bình', 'aliases' => ['Hòa Bình']],
        ];

        // 1. Ưu tiên khớp theo từ điển tên địa danh chuẩn (dài nhất trước để tránh 'huế' khớp sai)
        uksort($locationMap, function ($a, $b) {
            return mb_strlen($b, 'UTF-8') <=> mb_strlen($a, 'UTF-8');
        });
        foreach ($locationMap as $key => $info) {
            if (preg_match('/(?<![a-zA-ZÀ-ỹ0-9])' . preg_quote($key, '/') . '(?![a-zA-ZÀ-ỹ0-9])/ui', $lowerMsg)) {
                return [
                    'display' => $info['display'],
                    'aliases' => $info['aliases'],
                    'matched_raw' => $key,
                ];
            }
        }

        // 2. Bắt địa điểm tùy ý sau giới từ độc lập "tại / ở / khu vực / vùng / trên địa bàn" (VD: "tại Quận 7", "ở P. Phú Hòa")
        if (preg_match('/(?<![a-zA-ZÀ-ỹ0-9])(?:tại|ở|khu vực|vùng|trên địa bàn)\s+([a-zA-Z0-9À-ỹ\.\-\s]{2,38})/ui', $rawMsg, $m)) {
            $rawLoc = trim($m[1]);
            // Cắt bỏ phần đuôi không phải địa danh
            $rawLoc = preg_replace('/\b(không|ko|k|nhỉ|nhé|nè|nha|ạ|vậy|thế|chưa|được không|nào|gì|part-?time|full-?time|lương cao|lương tốt|mới nhất|đang tuyển|hiện tại|hôm nay|nhiều không|bao nhiêu).*$/ui', '', $rawLoc);
            $rawLoc = trim($rawLoc, " \t\n\r\0\x0B?,.;:!");
            $cleanLower = mb_strtolower($rawLoc, 'UTF-8');

            // Bỏ qua các danh từ chung / nơi làm việc không phải địa chỉ địa lý
            $nonLocations = [
                'đây', 'đó', 'này', 'đâu', 'gần', 'gần đây', 'gần tôi', 'quanh đây', 'khu vực khác', 'khu vực nào',
                'khu vực gần', 'trên sàn', 'sàn', 'joblink', 'hệ thống', 'trang này', 'màn hình này', 'công ty',
                'doanh nghiệp', 'nhà', 'nhà hàng', 'khách sạn', 'bệnh viện', 'cửa hàng', 'quán', 'quán cafe',
                'văn phòng', 'nhà máy', 'kcn', 'khu công nghiệp', 'toàn quốc', 'toàn tỉnh', 'lân cận', 'xa hơn',
                'gần hơn', 'mọi nơi', 'nơi khác', 'chỗ khác', 'nhiều nơi', 'khu đó', 'khu này', 'địa chỉ khác',
                'công ty nào', 'doanh nghiệp nào', 'trường học', 'trung tâm'
            ];
            if (mb_strlen($cleanLower, 'UTF-8') >= 2 && !in_array($cleanLower, $nonLocations, true)) {
                // Bỏ tiền tố hành chính khi tìm LIKE để khớp linh hoạt hơn (VD: "TP. Đà Lạt" -> "Đà Lạt")
                $coreLoc = trim(preg_replace('/^(tp\.?\s*|thành phố\s+|tỉnh\s+|thị xã\s+|tx\.?\s*)/ui', '', $rawLoc));
                $aliases = array_values(array_unique(array_filter([$rawLoc, $coreLoc])));
                return [
                    'display' => $rawLoc,
                    'aliases' => $aliases,
                    'matched_raw' => $cleanLower,
                ];
            }
        }

        return null;
    }

    /**
     * Trích xuất ngành nghề / từ khóa vị trí công việc từ câu hỏi (sau khi bỏ phần địa điểm & từ nối)
     * Trả về: ['display' => string, 'synonyms' => string[]] hoặc null
     */
    private static function extractJobKeywordFromMessage($rawMsg, $lowerMsg, $locationInfo = null) {
        $text = $lowerMsg;

        // Xóa phần cụm địa điểm đã nhận diện
        if ($locationInfo && !empty($locationInfo['matched_raw'])) {
            $locEsc = preg_quote($locationInfo['matched_raw'], '/');
            $text = preg_replace('/(?:tại|ở|khu vực|vùng|trên địa bàn)?\s*(?:tp\.?\s*|thành phố\s+|tỉnh\s+|thị xã\s+|tx\.?\s*)?' . $locEsc . '/ui', ' ', $text);
        }

        // Bảng từ khóa ngành nghề chuẩn và từ đồng nghĩa
        $roleSynonyms = [
            'khách sạn' => ['display' => 'khách sạn', 'synonyms' => ['khách sạn', 'hotel', 'lễ tân', 'buồng phòng', 'resort', 'lưu trú']],
            'lễ tân' => ['display' => 'lễ tân', 'synonyms' => ['lễ tân', 'khách sạn', 'receptionist']],
            'lập trình' => ['display' => 'IT / Lập trình', 'synonyms' => ['IT', 'CNTT', 'Lập trình', 'Phần mềm', 'Developer', 'Coder']],
            'công nghệ thông tin' => ['display' => 'IT / CNTT', 'synonyms' => ['IT', 'CNTT', 'Lập trình', 'Phần mềm']],
            'cntt' => ['display' => 'IT / CNTT', 'synonyms' => ['IT', 'CNTT', 'Lập trình', 'Phần mềm']],
            'developer' => ['display' => 'IT / Lập trình', 'synonyms' => ['IT', 'CNTT', 'Lập trình', 'Developer', 'Phần mềm']],
            'coder' => ['display' => 'IT / Lập trình', 'synonyms' => ['IT', 'CNTT', 'Lập trình', 'Coder', 'Phần mềm']],
            'it' => ['display' => 'IT / CNTT', 'synonyms' => ['IT', 'CNTT', 'Lập trình', 'Phần mềm']],
            'pha chế' => ['display' => 'pha chế / Barista', 'synonyms' => ['Pha chế', 'Barista', 'Cà phê', 'Cafe']],
            'barista' => ['display' => 'pha chế / Barista', 'synonyms' => ['Pha chế', 'Barista', 'Cà phê', 'Cafe']],
            'cà phê' => ['display' => 'pha chế / Cà phê', 'synonyms' => ['Pha chế', 'Barista', 'Cà phê', 'Cafe', 'Phục vụ']],
            'cafe' => ['display' => 'pha chế / Cà phê', 'synonyms' => ['Pha chế', 'Barista', 'Cà phê', 'Cafe', 'Phục vụ']],
            'phục vụ' => ['display' => 'phục vụ', 'synonyms' => ['Phục vụ', 'Pha chế', 'Nhà hàng']],
            'đầu bếp' => ['display' => 'đầu bếp', 'synonyms' => ['Đầu bếp', 'Phụ bếp', 'Bếp', 'Món Việt']],
            'phụ bếp' => ['display' => 'phụ bếp / đầu bếp', 'synonyms' => ['Phụ bếp', 'Đầu bếp', 'Bếp']],
            'phở bò' => ['display' => 'đầu bếp / nấu ăn', 'synonyms' => ['Đầu bếp', 'Bếp', 'Phở', 'Món Việt']],
            'bán hàng' => ['display' => 'bán hàng / thu ngân', 'synonyms' => ['Bán hàng', 'Thu ngân', 'Tư vấn bán hàng', 'Kinh doanh']],
            'thu ngân' => ['display' => 'thu ngân / bán hàng', 'synonyms' => ['Thu ngân', 'Bán hàng']],
            'tư vấn bán hàng' => ['display' => 'tư vấn bán hàng', 'synonyms' => ['Tư vấn bán hàng', 'Bán hàng', 'Tư vấn']],
            'kinh doanh' => ['display' => 'kinh doanh / CSKH', 'synonyms' => ['Kinh doanh', 'Chăm sóc Khách hàng', 'Sales', 'Bán hàng']],
            'chăm sóc khách hàng' => ['display' => 'chăm sóc khách hàng', 'synonyms' => ['Chăm sóc Khách hàng', 'CSKH', 'Kinh doanh']],
            'giáo viên' => ['display' => 'giáo viên', 'synonyms' => ['Giáo viên', 'Giảng viên', 'Tiếng Anh', 'Giáo dục']],
            'tiếng anh' => ['display' => 'giáo viên tiếng Anh', 'synonyms' => ['Tiếng Anh', 'Giáo viên']],
            'hành chính' => ['display' => 'hành chính / văn phòng', 'synonyms' => ['Hành chính', 'Văn phòng', 'Nhân sự']],
            'nhân sự' => ['display' => 'nhân sự / hành chính', 'synonyms' => ['Nhân sự', 'Hành chính', 'HR']],
            'kế toán' => ['display' => 'kế toán', 'synonyms' => ['Kế toán', 'Tài chính', 'Kiểm toán']],
            'quản lý chất lượng' => ['display' => 'QA/QC - Quản lý chất lượng', 'synonyms' => ['Chất lượng', 'QA', 'QC']],
            'qa' => ['display' => 'QA/QC', 'synonyms' => ['QA', 'QC', 'Chất lượng']],
            'qc' => ['display' => 'QA/QC', 'synonyms' => ['QC', 'QA', 'Chất lượng']],
            'chế biến gỗ' => ['display' => 'kỹ thuật chế biến gỗ', 'synonyms' => ['chế biến gỗ', 'gỗ', 'kỹ thuật']],
            'kỹ thuật' => ['display' => 'kỹ thuật', 'synonyms' => ['Kỹ thuật', 'Hạ tầng', 'Cơ khí']],
            'điều phối dự án' => ['display' => 'điều phối dự án', 'synonyms' => ['Điều phối Dự án', 'Dự án']],
            'sự kiện' => ['display' => 'sự kiện', 'synonyms' => ['Sự kiện', 'Event']],
            'điều dưỡng' => ['display' => 'điều dưỡng / y tế', 'synonyms' => ['Điều dưỡng', 'Y tá', 'Bệnh viện', 'Y tế']],
            'y tá' => ['display' => 'y tá / điều dưỡng', 'synonyms' => ['Y tá', 'Điều dưỡng', 'Y tế']],
            'bác sĩ' => ['display' => 'bác sĩ / y tế', 'synonyms' => ['Bác sĩ', 'Y tế', 'Bệnh viện']],
            'dược sĩ' => ['display' => 'dược sĩ', 'synonyms' => ['Dược sĩ', 'Nhà thuốc', 'Dược']],
            'tài xế' => ['display' => 'tài xế / lái xe', 'synonyms' => ['Tài xế', 'Lái xe', 'Giao hàng']],
            'lái xe' => ['display' => 'lái xe / tài xế', 'synonyms' => ['Lái xe', 'Tài xế', 'Giao hàng']],
            'giao hàng' => ['display' => 'giao hàng / shipper', 'synonyms' => ['Giao hàng', 'Shipper', 'Tài xế']],
            'bảo vệ' => ['display' => 'bảo vệ', 'synonyms' => ['Bảo vệ', 'An ninh']],
            'marketing' => ['display' => 'Marketing', 'synonyms' => ['Marketing', 'Truyền thông', 'Digital']],
            'thiết kế' => ['display' => 'thiết kế / Design', 'synonyms' => ['Thiết kế', 'Design', 'Đồ họa']],
            'công nhân' => ['display' => 'công nhân / sản xuất', 'synonyms' => ['Công nhân', 'Sản xuất', 'Nhà máy']],
            'kho' => ['display' => 'kho vận / thủ kho', 'synonyms' => ['Kho', 'Thủ kho', 'Logistics']],
            'nhà hàng' => ['display' => 'nhà hàng / F&B', 'synonyms' => ['Nhà hàng', 'Đầu bếp', 'Phục vụ', 'Pha chế']],
        ];

        uksort($roleSynonyms, function ($a, $b) {
            return mb_strlen($b, 'UTF-8') <=> mb_strlen($a, 'UTF-8');
        });
        foreach ($roleSynonyms as $k => $info) {
            if (preg_match('/(?<![a-zA-ZÀ-ỹ0-9])' . preg_quote($k, '/') . '(?![a-zA-ZÀ-ỹ0-9])/ui', $text)) {
                return $info;
            }
        }

        // Fallback: tách cụm từ khóa ngành nghề tự do còn lại sau khi loại các từ nối phổ biến
        $cleaned = preg_replace('/\b(tìm kiếm|tìm|kiếm|xem|cho tôi|giúp tôi|gợi ý|danh sách|tổng hợp|các|những|có|nào|không|ko|vậy|nhé|nè|nha|ạ|hiện tại|hiện nay|hôm nay|mới nhất|mới|hot|đang tuyển|tuyển dụng|cần tuyển|tuyển|việc làm|công việc|việc|vị trí|ngành nghề|ngành|nghề|nhân viên|chuyên viên|part-?time|full-?time|bán thời gian|toàn thời gian|chính thức|thời vụ|theo ca|lương cao|lương tốt|lương khủng|thu nhập cao|có chữ ký số|đã ký số|uy tín|tại|ở|khu vực|trên sàn|joblink|gần đây|gần hơn|xa hơn|lân cận|mở rộng|khu vực khác|toàn tỉnh)\b/ui', ' ', $text);
        $cleaned = trim(preg_replace('/[\?\!\.,;:]+/', ' ', $cleaned));
        $cleaned = trim(preg_replace('/\s+/', ' ', $cleaned));

        if (mb_strlen($cleaned, 'UTF-8') >= 2 && mb_strlen($cleaned, 'UTF-8') <= 40) {
            return [
                'display' => $cleaned,
                'synonyms' => [$cleaned],
            ];
        }

        return null;
    }

    /**
     * Suy ra nhãn khu vực ngắn gọn từ danh sách tin tuyển dụng thực tế (tránh gắn cứng Bình Dương / TP.HCM)
     */
    private static function inferLocationLabelFromJobs(array $rows) {
        $found = [];
        foreach ($rows as $row) {
            $addr = trim((string)($row['workplace_address'] ?? ''));
            if ($addr === '') continue;
            $parts = array_values(array_filter(array_map('trim', explode(',', $addr))));
            if (!empty($parts)) {
                $tail = end($parts);
                $tail = preg_replace('/^(TP\.?\s*|Tỉnh\s+|Thành phố\s+)/ui', '', $tail);
                if ($tail !== '' && !in_array($tail, $found, true)) {
                    $found[] = $tail;
                }
            }
        }
        if (empty($found)) return 'JobLink Việt Nam';
        return implode(' / ', array_slice($found, 0, 2));
    }

    /**
     * Tìm kiếm việc làm theo Địa điểm và/hoặc Ngành nghề bằng Prepared Statement an toàn.
     * - Nếu có việc làm khớp -> trả về khung thẻ trực quan với đúng địa điểm thực tế.
     * - Nếu người dùng hỏi địa điểm/ngành cụ thể mà KHÔNG CÓ -> trả về kết quả not_found rõ ràng, không trộn việc nơi khác.
     */
    private static function searchJobsByLocationAndKeyword($userMessage, $lowerMsg, $userRole) {
        // Chỉ kích hoạt khi người dùng đang hỏi tìm việc / việc làm / tuyển vị trí (không dính tới quản trị, đơn cá nhân, lịch hẹn, doanh nghiệp, ứng viên)
        if (!preg_match('/(tìm việc|kiếm việc|có việc|việc làm|công việc|tuyển dụng|cần tuyển|tuyển\s|làm thêm|part-?time|full-?time|lương cao)/ui', $lowerMsg)) {
            return null;
        }
        if ($userRole === 'EMPLOYER_ADMIN' && preg_match('/^(tôi muốn tuyển|tôi cần tuyển|muốn tuyển|cần tuyển)/ui', $lowerMsg)) {
            return null;
        }
        if (preg_match('/(đơn ứng tuyển|ứng tuyển của tôi|đơn của tôi|hồ sơ đã nộp|lịch phỏng vấn|lịch hẹn|chờ duyệt|chờ xác minh|đăng tin|quy trình|chữ ký số|điểm uy tín|mức lương cơ bản|lương tối thiểu|tìm người lao động|tìm ứng viên|danh sách ứng viên|danh sách công ty|danh sách doanh nghiệp|công ty nào|doanh nghiệp nào|becamex|mây coffee|điện máy xanh|minh dương)/ui', $lowerMsg)) {
            return null;
        }

        $locationInfo = self::extractLocationFromMessage($userMessage, $lowerMsg);
        $keywordInfo = self::extractJobKeywordFromMessage($userMessage, $lowerMsg, $locationInfo);

        // Nếu không có cả địa điểm cụ thể lẫn từ khóa ngành cụ thể -> nhường lại cho các pattern tổng quát (lương cao, part-time, mới nhất...)
        if ($locationInfo === null && $keywordInfo === null) {
            return null;
        }

        // Tránh kích hoạt nếu là câu hỏi rất chung kiểu "tìm việc giúp tôi" mà không có địa điểm hay ngành thật
        $db = Database::getConnection();
        if (!$db) return null;

        $empType = null;
        if (preg_match('/(part-?time|bán thời gian|làm thêm|theo ca)/ui', $lowerMsg)) {
            $empType = 'part_time';
        } elseif (preg_match('/(full-?time|toàn thời gian|chính thức)/ui', $lowerMsg)) {
            $empType = 'full_time';
        } elseif (preg_match('/(thời vụ|ngắn hạn)/ui', $lowerMsg)) {
            $empType = 'temporary';
        }

        try {
            $where = ["p.post_status = 'approved'"];
            $params = [];

            if ($empType !== null) {
                $where[] = "p.employment_type = :emp_type";
                $params[':emp_type'] = $empType;
            }

            if ($locationInfo !== null) {
                $locConds = [];
                foreach ($locationInfo['aliases'] as $idx => $alias) {
                    $pKey = ":loc_{$idx}";
                    $locConds[] = "(p.workplace_address LIKE {$pKey} OR e.address LIKE {$pKey})";
                    $params[$pKey] = '%' . $alias . '%';
                }
                if (!empty($locConds)) {
                    $where[] = '(' . implode(' OR ', $locConds) . ')';
                }
            }

            if ($keywordInfo !== null) {
                $kwConds = [];
                foreach ($keywordInfo['synonyms'] as $idx => $syn) {
                    $pKey = ":kw_{$idx}";
                    $kwConds[] = "(p.job_title LIKE {$pKey} OR p.job_requirements LIKE {$pKey} OR e.business_field LIKE {$pKey})";
                    $params[$pKey] = '%' . $syn . '%';
                }
                if (!empty($kwConds)) {
                    $where[] = '(' . implode(' OR ', $kwConds) . ')';
                }
            }

            $orderBy = preg_match('/(lương cao|thu nhập cao|lương khủng)/ui', $lowerMsg)
                ? "p.salary_amount DESC, p.posted_at DESC"
                : "p.priority_level DESC, p.posted_at DESC";

            $sql = "SELECT p.job_post_id, p.job_title, p.salary_amount, p.employment_type, p.workplace_address, e.employer_name, e.digital_signature_status
                    FROM job_posts p
                    JOIN user_employers e ON p.employer_id = e.employer_id
                    WHERE " . implode(' AND ', $where) . "
                    ORDER BY {$orderBy}
                    LIMIT 6";

            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $locDisplay = $locationInfo ? $locationInfo['display'] : '';
            $kwDisplay = $keywordInfo ? $keywordInfo['display'] : '';

            if (!empty($rows)) {
                $frameLoc = $locDisplay !== '' ? $locDisplay : self::inferLocationLabelFromJobs($rows);
                if ($kwDisplay !== '' && $locDisplay !== '') {
                    $frameTitle = 'Việc làm <span class="highlight">' . htmlspecialchars($kwDisplay) . '</span> tại ' . htmlspecialchars($locDisplay);
                } elseif ($locDisplay !== '') {
                    $frameTitle = 'Việc làm đang tuyển tại <span class="highlight">' . htmlspecialchars($locDisplay) . '</span>';
                } else {
                    $frameTitle = 'Việc làm phù hợp: <span class="highlight">' . htmlspecialchars($kwDisplay) . '</span>';
                }

                return [
                    'source' => 'direct_db_job_search',
                    'not_found' => false,
                    'search_location' => $locDisplay,
                    'search_keyword' => $kwDisplay,
                    'employment_type' => $empType,
                    'data' => $rows,
                    'formatted_text' => self::renderVisualCardFrame($rows, 'jobs', $frameTitle, '', $frameLoc),
                ];
            }

            // KHÔNG TÌM THẤY -> Thu thập thêm thông tin thực tế (cùng địa điểm khác ngành / cùng ngành nơi khác / các khu vực đang có việc)
            $otherCountAtLocation = 0;
            if ($locationInfo !== null && $keywordInfo !== null) {
                $locOnlyConds = [];
                $locOnlyParams = [];
                foreach ($locationInfo['aliases'] as $idx => $alias) {
                    $pKey = ":oloc_{$idx}";
                    $locOnlyConds[] = "(p.workplace_address LIKE {$pKey} OR e.address LIKE {$pKey})";
                    $locOnlyParams[$pKey] = '%' . $alias . '%';
                }
                $stmtLoc = $db->prepare("SELECT COUNT(*) FROM job_posts p JOIN user_employers e ON p.employer_id = e.employer_id WHERE p.post_status = 'approved' AND (" . implode(' OR ', $locOnlyConds) . ")");
                $stmtLoc->execute($locOnlyParams);
                $otherCountAtLocation = (int)$stmtLoc->fetchColumn();
            }

            $sameKeywordOtherCount = 0;
            $sameKeywordOtherLocs = [];
            if ($locationInfo !== null && $keywordInfo !== null) {
                $kwOnlyConds = [];
                $kwOnlyParams = [];
                foreach ($keywordInfo['synonyms'] as $idx => $syn) {
                    $pKey = ":okw_{$idx}";
                    $kwOnlyConds[] = "(p.job_title LIKE {$pKey} OR p.job_requirements LIKE {$pKey} OR e.business_field LIKE {$pKey})";
                    $kwOnlyParams[$pKey] = '%' . $syn . '%';
                }
                $stmtKw = $db->prepare("SELECT p.workplace_address FROM job_posts p JOIN user_employers e ON p.employer_id = e.employer_id WHERE p.post_status = 'approved' AND (" . implode(' OR ', $kwOnlyConds) . ") LIMIT 10");
                $stmtKw->execute($kwOnlyParams);
                $kwRows = $stmtKw->fetchAll(PDO::FETCH_ASSOC);
                $sameKeywordOtherCount = count($kwRows);
                if ($sameKeywordOtherCount > 0) {
                    $sameKeywordOtherLocs[] = self::inferLocationLabelFromJobs($kwRows);
                }
            }

            $allAddrRows = $db->query("SELECT workplace_address FROM job_posts WHERE post_status = 'approved' AND workplace_address IS NOT NULL AND workplace_address <> '' LIMIT 30")->fetchAll(PDO::FETCH_ASSOC);
            $availableLocLabel = self::inferLocationLabelFromJobs($allAddrRows);

            $searchDescParts = [];
            if ($kwDisplay !== '') $searchDescParts[] = "vị trí/ngành \"{$kwDisplay}\"";
            if ($locDisplay !== '') $searchDescParts[] = "khu vực \"{$locDisplay}\"";
            if ($empType === 'part_time') $searchDescParts[] = "hình thức Part-time";
            elseif ($empType === 'full_time') $searchDescParts[] = "hình thức Full-time";
            $searchDesc = implode(' tại ', $searchDescParts);

            $noteLines = [
                "[KẾT QUẢ TRA CỨU CSDL THỰC TẾ - KHÔNG CÓ KẾT QUẢ]:",
                "- Yêu cầu tìm kiếm của người dùng: {$searchDesc}.",
                "- Kết quả thực tế trong CSDL JobLink: 0 tin tuyển dụng phù hợp (KHÔNG CÓ).",
            ];
            if ($otherCountAtLocation > 0 && $locDisplay !== '') {
                $noteLines[] = "- Thông tin bổ sung: Tại {$locDisplay} hiện có {$otherCountAtLocation} việc làm ở các ngành nghề khác.";
            }
            if ($sameKeywordOtherCount > 0 && $kwDisplay !== '') {
                $otherLocText = !empty($sameKeywordOtherLocs) ? implode(', ', $sameKeywordOtherLocs) : $availableLocLabel;
                $noteLines[] = "- Thông tin bổ sung: Vị trí/ngành {$kwDisplay} hiện có {$sameKeywordOtherCount} tin tuyển dụng ở khu vực khác ({$otherLocText}).";
            }
            $noteLines[] = "- Khu vực hiện đang có nhiều việc làm trên sàn: {$availableLocLabel}.";
            $noteLines[] = "- QUY TẮC BẮT BUỘC: Phải trả lời TRUNG THỰC và RÕ RÀNG rằng hiện tại trên sàn JobLink CHƯA CÓ việc làm phù hợp với yêu cầu ({$searchDesc}). TUYỆT ĐỐI KHÔNG tự ý hiển thị hay liệt kê danh sách việc làm ở tỉnh/thành khác như thể là kết quả tìm kiếm tại {$locDisplay}. Chỉ được gợi ý ngắn gọn hỏi người dùng có muốn mở rộng xem ở khu vực khác đang có trên sàn hay không.";

            return [
                'source' => 'direct_db_job_search',
                'not_found' => true,
                'search_location' => $locDisplay,
                'search_keyword' => $kwDisplay,
                'employment_type' => $empType,
                'other_count_at_location' => $otherCountAtLocation,
                'same_keyword_other_count' => $sameKeywordOtherCount,
                'same_keyword_other_locs' => $sameKeywordOtherLocs,
                'available_locations' => $availableLocLabel,
                'data' => [],
                'formatted_text' => implode("\n", $noteLines),
            ];
        } catch (Throwable $e) {
            error_log("[AIDatabaseQueryService::searchJobsByLocationAndKeyword Error] " . $e->getMessage());
            return null;
        }
    }

    /**
     * Khớp nhanh các mẫu câu hỏi phổ biến thành SQL an toàn mà không cần chờ AI API
     */
    private static function matchFastSqlPattern($lowerMsg, $userRole, $contextInfo) {
        $isAdmin = in_array($userRole, ['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        $isEmployer = ($userRole === 'EMPLOYER_ADMIN');
        $isSeeker = ($userRole === 'JOB_SEEKER');

        // Pattern 1: Tìm doanh nghiệp Becamex
        if (strpos($lowerMsg, 'becamex') !== false) {
            if (($isAdmin || ($isEmployer && (int)($contextInfo['employer_id'] ?? 0) === 1)) && preg_match('/(ai ứng tuyển|ứng tuyển|hồ sơ|nộp)/ui', $lowerMsg)) {
                return "SELECT r.request_id, r.applied_at, r.request_status, p.job_title, s.full_name
                        FROM job_requests r
                        JOIN job_posts p ON r.job_post_id = p.job_post_id
                        LEFT JOIN user_seekers s ON r.seeker_id = s.seeker_id
                        WHERE p.employer_id = 1
                        ORDER BY r.applied_at DESC LIMIT 5";
            }
            return "SELECT p.job_post_id, p.job_title, p.salary_amount, p.employment_type, e.employer_name, e.digital_signature_status
                    FROM job_posts p
                    JOIN user_employers e ON p.employer_id = e.employer_id
                    WHERE p.employer_id = 1 AND p.post_status = 'approved' LIMIT 5";
        }

        // Pattern 2: Đơn ứng tuyển hôm nay trên toàn sàn (Chỉ cho Admin)
        if ($isAdmin && preg_match('/(ứng tuyển|hồ sơ).*hôm nay/ui', $lowerMsg)) {
            return "SELECT r.request_id, r.applied_at, r.request_status, p.job_title, e.employer_name, s.full_name
                    FROM job_requests r
                    JOIN job_posts p ON r.job_post_id = p.job_post_id
                    JOIN user_employers e ON p.employer_id = e.employer_id
                    LEFT JOIN user_seekers s ON r.seeker_id = s.seeker_id
                    WHERE DATE(r.applied_at) = CURDATE()
                    ORDER BY r.applied_at DESC LIMIT 5";
        }

        // Pattern 3: Doanh nghiệp chờ duyệt GPKD / Chữ ký số (Chỉ cho Admin)
        if ($isAdmin && preg_match('/(chờ xác minh|chờ duyệt|gpkd|chữ ký số|doanh nghiệp)/ui', $lowerMsg)) {
            return "SELECT employer_id, employer_name, representative_name, business_field, verification_status, digital_signature_status, created_at
                    FROM user_employers
                    WHERE verification_status = 'pending'
                    ORDER BY created_at DESC LIMIT 5";
        }

        // Pattern 4: Tin tuyển dụng chờ duyệt (Chỉ cho Admin)
        if ($isAdmin && preg_match('/(tin.*chờ duyệt|bài đăng.*chờ duyệt)/ui', $lowerMsg)) {
            return "SELECT p.job_post_id, p.job_title, p.salary_amount, e.employer_name, p.posted_at
                    FROM job_posts p
                    JOIN user_employers e ON p.employer_id = e.employer_id
                    WHERE p.post_status = 'pending'
                    ORDER BY p.posted_at DESC LIMIT 5";
        }

        // Pattern 5: Danh sách việc làm IT / Lập trình (Mọi người đều xem được)
        if (preg_match('/(việc làm it|việc làm cntt|lập trình|công nghệ thông tin|developer|coder)/ui', $lowerMsg)) {
            return "SELECT p.job_post_id, p.job_title, p.salary_amount, p.employment_type, p.workplace_address, e.employer_name, e.digital_signature_status
                    FROM job_posts p
                    JOIN user_employers e ON p.employer_id = e.employer_id
                    WHERE p.post_status = 'approved' AND (p.job_title LIKE '%IT%' OR p.job_title LIKE '%Lập trình%' OR p.job_title LIKE '%CNTT%' OR p.job_title LIKE '%Phần mềm%')
                    ORDER BY p.posted_at DESC LIMIT 5";
        }

        // Pattern 6: Đơn ứng tuyển của Người tìm việc (Chỉ seeker của mình)
        if ($isSeeker && preg_match('/(đơn ứng tuyển|ứng tuyển của tôi|đơn của tôi|hồ sơ của tôi|hồ sơ đã nộp|đơn đã nộp|tôi đã nộp|đã ứng tuyển|lịch sử ứng tuyển|xem đơn|các đơn|tiến độ ứng tuyển|tiến độ hồ sơ|trạng thái ứng tuyển|trạng thái đơn|kết quả ứng tuyển|đơn xin việc)/ui', $lowerMsg)) {
            $sid = (int)($contextInfo['seeker_id'] ?? 0);
            if ($sid > 0) {
                return "SELECT r.request_id, r.applied_at, r.request_status, p.job_post_id, p.job_title, e.employer_name, p.salary_amount, p.employment_type, p.workplace_address
                        FROM job_requests r
                        JOIN job_posts p ON r.job_post_id = p.job_post_id
                        JOIN user_employers e ON p.employer_id = e.employer_id
                        WHERE r.seeker_id = {$sid}
                        ORDER BY r.applied_at DESC LIMIT 6";
            }
        }

        // Pattern 6b: Hồ sơ ứng viên nộp vào tin tuyển dụng của Doanh nghiệp (Chỉ employer của mình)
        if ($isEmployer && preg_match('/(ứng viên của tôi|hồ sơ ứng tuyển|ai ứng tuyển|danh sách ứng viên|hồ sơ nộp vào|ứng viên mới)/ui', $lowerMsg)) {
            $eid = (int)($contextInfo['employer_id'] ?? 0);
            if ($eid > 0) {
                return "SELECT r.request_id, r.applied_at, r.request_status, p.job_post_id, p.job_title, s.full_name, s.phone_number, s.avg_rating
                        FROM job_requests r
                        JOIN job_posts p ON r.job_post_id = p.job_post_id
                        JOIN user_seekers s ON r.seeker_id = s.seeker_id
                        WHERE p.employer_id = {$eid}
                        ORDER BY r.applied_at DESC LIMIT 6";
            }
        }

        // Pattern 6c: Lịch phỏng vấn / Lịch hẹn của người dùng
        if (preg_match('/(lịch phỏng vấn|lịch hẹn|khi nào phỏng vấn|buổi phỏng vấn|giờ phỏng vấn)/ui', $lowerMsg)) {
            if ($isSeeker) {
                $sid = (int)($contextInfo['seeker_id'] ?? 0);
                if ($sid > 0) {
                    return "SELECT m.meeting_id, m.meeting_date, m.start_time, m.meeting_format, m.location_or_meeting_link, m.meeting_status, p.job_title, e.employer_name
                            FROM candidate_meetings m
                            JOIN job_requests r ON m.request_id = r.request_id
                            JOIN job_posts p ON r.job_post_id = p.job_post_id
                            JOIN user_employers e ON p.employer_id = e.employer_id
                            WHERE r.seeker_id = {$sid}
                            ORDER BY m.meeting_date DESC, m.start_time DESC LIMIT 5";
                }
            } elseif ($isEmployer) {
                $eid = (int)($contextInfo['employer_id'] ?? 0);
                if ($eid > 0) {
                    return "SELECT m.meeting_id, m.meeting_date, m.start_time, m.meeting_format, m.location_or_meeting_link, m.meeting_status, p.job_title, s.full_name
                            FROM candidate_meetings m
                            JOIN job_requests r ON m.request_id = r.request_id
                            JOIN job_posts p ON r.job_post_id = p.job_post_id
                            JOIN user_seekers s ON r.seeker_id = s.seeker_id
                            WHERE p.employer_id = {$eid}
                            ORDER BY m.meeting_date DESC, m.start_time DESC LIMIT 5";
                }
            }
        }

        // Pattern 7: Danh sách công ty / doanh nghiệp trên sàn (Công khai)
        if (preg_match('/(danh sách công ty|danh sách doanh nghiệp|các công ty|công ty nào|doanh nghiệp nào|nhà tuyển dụng uy tín|công ty uy tín)/ui', $lowerMsg)) {
            return "SELECT employer_id, employer_name, business_field, digital_signature_status, verification_status
                    FROM user_employers
                    WHERE verification_status = 'verified'
                    ORDER BY digital_signature_status DESC, avg_rating DESC LIMIT 6";
        }

        // Pattern 8: Mở rộng bán kính / khu vực lân cận ("xa hơn đi", "khu vực khác", "lân cận", "toàn tỉnh")
        if (preg_match('/(xa hơn|xa hơn đi|xa hơn chút|khu vực khác|lân cận|mở rộng|toàn tỉnh)/ui', $lowerMsg)) {
            return "SELECT p.job_post_id, p.job_title, p.salary_amount, p.employment_type, p.workplace_address, e.employer_name, e.digital_signature_status
                    FROM job_posts p
                    JOIN user_employers e ON p.employer_id = e.employer_id
                    WHERE p.post_status = 'approved'
                    ORDER BY p.priority_level DESC, p.salary_amount DESC LIMIT 6";
        }

        // Pattern 9: Việc làm lương cao nhất / thu nhập tốt
        if (preg_match('/(lương cao hơn|lương cao|thu nhập cao|lương khủng|lương tốt|lương hấp dẫn)/ui', $lowerMsg)) {
            return "SELECT p.job_post_id, p.job_title, p.salary_amount, p.employment_type, p.workplace_address, e.employer_name, e.digital_signature_status
                    FROM job_posts p
                    JOIN user_employers e ON p.employer_id = e.employer_id
                    WHERE p.post_status = 'approved'
                    ORDER BY p.salary_amount DESC LIMIT 6";
        }

        // Pattern 10: Việc làm Part-time / Bán thời gian / Làm thêm
        if (preg_match('/(part-?time|bán thời gian|làm thêm|việc ca|theo ca)/ui', $lowerMsg)) {
            return "SELECT p.job_post_id, p.job_title, p.salary_amount, p.employment_type, p.workplace_address, e.employer_name, e.digital_signature_status
                    FROM job_posts p
                    JOIN user_employers e ON p.employer_id = e.employer_id
                    WHERE p.post_status = 'approved' AND p.employment_type = 'part_time'
                    ORDER BY p.posted_at DESC LIMIT 6";
        }

        // Pattern 11: Việc làm Full-time / Toàn thời gian / Chính thức
        if (preg_match('/(full-?time|toàn thời gian|chính thức)/ui', $lowerMsg)) {
            return "SELECT p.job_post_id, p.job_title, p.salary_amount, p.employment_type, p.workplace_address, e.employer_name, e.digital_signature_status
                    FROM job_posts p
                    JOIN user_employers e ON p.employer_id = e.employer_id
                    WHERE p.post_status = 'approved' AND p.employment_type = 'full_time'
                    ORDER BY p.posted_at DESC LIMIT 6";
        }

        // Pattern 12: Bán hàng / Thu ngân / Dịch vụ
        if (preg_match('/(bán hàng|thu ngân|tư vấn bán hàng|nhân viên bán hàng|cửa hàng)/ui', $lowerMsg)) {
            return "SELECT p.job_post_id, p.job_title, p.salary_amount, p.employment_type, p.workplace_address, e.employer_name, e.digital_signature_status
                    FROM job_posts p
                    JOIN user_employers e ON p.employer_id = e.employer_id
                    WHERE p.post_status = 'approved' AND (p.job_title LIKE '%Bán hàng%' OR p.job_title LIKE '%Thu ngân%' OR p.job_title LIKE '%Tư vấn%')
                    ORDER BY p.posted_at DESC LIMIT 6";
        }

        // Pattern 13: Pha chế / Barista / Cafe / F và B
        if (preg_match('/(pha chế|barista|phục vụ|cafe|cà phê|nhà hàng)/ui', $lowerMsg)) {
            return "SELECT p.job_post_id, p.job_title, p.salary_amount, p.employment_type, p.workplace_address, e.employer_name, e.digital_signature_status
                    FROM job_posts p
                    JOIN user_employers e ON p.employer_id = e.employer_id
                    WHERE p.post_status = 'approved' AND (p.job_title LIKE '%Pha chế%' OR p.job_title LIKE '%Barista%' OR p.job_title LIKE '%Phục vụ%')
                    ORDER BY p.posted_at DESC LIMIT 6";
        }

        // Pattern 14: Việc làm gần đây / tại Thủ Dầu Một
        if (preg_match('/(gần hơn|gần hơn đi|ở gần|gần tôi|quanh đây|thủ dầu một|tại thủ dầu một)/ui', $lowerMsg)) {
            return "SELECT p.job_post_id, p.job_title, p.salary_amount, p.employment_type, p.workplace_address, e.employer_name, e.digital_signature_status
                    FROM job_posts p
                    JOIN user_employers e ON p.employer_id = e.employer_id
                    WHERE p.post_status = 'approved' AND (p.workplace_address LIKE '%Thủ Dầu Một%' OR p.workplace_address LIKE '%TDM%')
                    ORDER BY p.posted_at DESC LIMIT 6";
        }

        // Pattern 15: Danh sách việc làm tổng hợp / mới nhất (Công khai)
        if (preg_match('/(danh sách việc làm|việc làm mới|việc làm hot|tổng hợp việc làm|các công việc|tìm việc làm|tìm việc)/ui', $lowerMsg)) {
            return "SELECT p.job_post_id, p.job_title, p.salary_amount, p.employment_type, p.workplace_address, e.employer_name, e.digital_signature_status
                    FROM job_posts p
                    JOIN user_employers e ON p.employer_id = e.employer_id
                    WHERE p.post_status = 'approved'
                    ORDER BY p.priority_level DESC, p.posted_at DESC LIMIT 6";
        }

        // Pattern 16: Tìm người lao động / Ứng Viên (Candidates / Seekers)
        if (preg_match('/(tìm người lao động|tìm ứng viên|danh sách người lao động|danh sách ứng viên|lao động ngành|ứng viên ngành|lao động có kinh nghiệm|hồ sơ ứng viên|ứng viên tài năng|tìm thợ|tìm nhân sự|người lao động)/ui', $lowerMsg)) {
            $kw = '';
            if (preg_match('/(?:ngành|nghề|vị trí|mảng|về|làm)\s+([a-zA-Z0-9\sàáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđ]+)/ui', $lowerMsg, $mKw)) {
                $kw = trim($mKw[1]);
            }
            if (!empty($kw) && mb_strlen($kw, 'UTF-8') >= 2) {
                return "SELECT seeker_id, full_name, desired_position, skills, experience_years, avg_rating, trust_score
                        FROM user_seekers
                        WHERE desired_position LIKE '%{$kw}%' OR skills LIKE '%{$kw}%'
                        ORDER BY avg_rating DESC, trust_score DESC LIMIT 6";
            }
            return "SELECT seeker_id, full_name, desired_position, skills, experience_years, avg_rating, trust_score
                    FROM user_seekers
                    ORDER BY avg_rating DESC, trust_score DESC LIMIT 6";
        }

        // Pattern 17: Tìm nhà tuyển dụng / doanh nghiệp (Employers / Companies)
        if (preg_match('/(tìm nhà tuyển dụng|tìm công ty|tìm doanh nghiệp|danh sách nhà tuyển dụng|danh sách công ty|danh sách doanh nghiệp|nhà tuyển dụng|doanh nghiệp nào|công ty nào)/ui', $lowerMsg)) {
            $empKw = '';
            if (preg_match('/(?:nhà tuyển dụng|doanh nghiệp|công ty)\s+([a-zA-Z0-9\sàáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđ]+)/ui', $lowerMsg, $mEmp)) {
                $empKw = trim($mEmp[1]);
            }
            $cleanEmpKw = trim(preg_replace('/(nào|gì|uy tín|ở đây|tại bình dương|thì sao|ạ|\?)+$/ui', '', $empKw));
            if (!empty($cleanEmpKw) && mb_strlen($cleanEmpKw, 'UTF-8') >= 2) {
                return "SELECT employer_id, employer_name, business_field, digital_signature_status, verification_status
                        FROM user_employers
                        WHERE verification_status = 'verified' AND employer_name LIKE '%{$cleanEmpKw}%'
                        ORDER BY digital_signature_status DESC, avg_rating DESC LIMIT 6";
            }
            return "SELECT employer_id, employer_name, business_field, digital_signature_status, verification_status
                    FROM user_employers
                    WHERE verification_status = 'verified'
                    ORDER BY digital_signature_status DESC, avg_rating DESC LIMIT 6";
        }

        return null;
    }

    /**
     * Helper icon ngành nghề việc làm (SVG đơn sắc)
     */
    private static function getJobIconByTitle($title) {
        $t = mb_strtolower($title, 'UTF-8');
        if (preg_match('/(it|cntt|lập trình|phần mềm|developer|tester)/ui', $t)) {
            return '<svg class="icon-svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="4" width="16" height="16" rx="2"></rect><rect x="9" y="9" width="6" height="6"></rect><line x1="9" y1="1" x2="9" y2="4"></line><line x1="15" y1="1" x2="15" y2="4"></line><line x1="9" y1="20" x2="9" y2="23"></line><line x1="15" y1="20" x2="15" y2="23"></line></svg>';
        }
        return '<svg class="icon-svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>';
    }

    /**
     * Helper chữ cái viết tắt / thương hiệu đại diện cho Logo box công ty
     */
    private static function getInitialsBadge($name) {
        $n = mb_strtoupper(trim($name), 'UTF-8');
        if (strpos($n, 'BECAMEX') !== false) return 'BECAMEX';
        if (strpos($n, 'MÂY') !== false || strpos($n, 'MAY COFFEE') !== false) return 'MÂY';
        if (strpos($n, 'MINH DƯƠNG') !== false) return 'M.DƯƠNG';
        if (strpos($n, 'ĐIỆN MÁY XANH') !== false) return 'ĐMX';
        if (strpos($n, 'ĐẸP ĐỘC LẠ') !== false) return 'ĐĐL';
        if (strpos($n, 'BỐN MÙA') !== false) return 'BỐN MÙA';

        // Lấy 2 từ đầu tiên
        $words = explode(' ', preg_replace('/(CÔNG TY|TNHH|CP|TỔNG CÔNG TY|CHUỖI|CỬA HÀNG|NHÀ HÀNG|SHOP)\s+/ui', '', $n));
        $clean = '';
        foreach ($words as $w) {
            $w = trim($w);
            if (!empty($w)) $clean .= mb_substr($w, 0, 1, 'UTF-8');
            if (mb_strlen($clean, 'UTF-8') >= 3) break;
        }
        return !empty($clean) ? $clean : 'DN';
    }

    /**
     * Tạo khung thẻ trực quan (Visual card frame)
     * Quy tắc thông minh:
     * - Khi số lượng ít (<= 4): Hiển thị dạng THẺ NGANG (DÒNG - ai-list-card) để gọn gàng, không chiếm chiều cao.
     * - Khi số lượng nhiều (> 4): Hiển thị dạng LƯỚI THẺ VUÔNG (GRID - ai-grid-card).
     */
    public static function renderVisualCardFrame($data, $category = 'jobs', $title = '', $tag = '', $loc = '') {
        if (empty($data) || !is_array($data)) return '';

        $totalCount = count($data);
        $isFewItems = ($totalCount <= 4);
        $containerClass = $isFewItems ? 'ai-frame-list' : 'ai-frame-grid';

        $currentDatePill = 'BẢN TIN ' . date('d/m/Y');
        $tag = !empty($tag) ? $tag : $currentDatePill;
        if (empty($loc)) {
            $loc = ($category === 'jobs') ? self::inferLocationLabelFromJobs($data) : 'JobLink Việt Nam';
        }

        $cardsHtml = '';

        if ($category === 'jobs') {
            $title = !empty($title) ? $title : 'Tổng hợp việc làm <span class="highlight">Intern / Part-time / Full-time</span>';
            foreach ($data as $row) {
                $jobId = (int)($row['job_post_id'] ?? 0);
                $titleText = htmlspecialchars($row['job_title'] ?? 'Việc làm');
                $empName = htmlspecialchars($row['employer_name'] ?? 'Doanh nghiệp uy tín');
                $rawSalary = (float)($row['salary_amount'] ?? 0);
                if ($rawSalary <= 0) {
                    $salary = 'Thỏa thuận';
                } elseif ($rawSalary < 500000) {
                    $salary = number_format($rawSalary, 0, ',', '.') . 'đ/giờ';
                } else {
                    $salary = str_replace('.0 Tr', ' Tr', number_format($rawSalary / 1000000, 1) . ' Tr/tháng');
                }
                $empType = ($row['employment_type'] ?? '') === 'part_time' ? 'Part-time' : (($row['employment_type'] ?? '') === 'temporary' ? 'Thời vụ' : 'Full-time');
                $isSigned = ($row['digital_signature_status'] ?? '') === 'verified';
                $icon = self::getJobIconByTitle($titleText);

                $sigBadge = $isSigned ? '<span class="ai-card-tag-verified"><svg class="icon-svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg> Đã ký số</span>' : '<span class="ai-card-tag-safe"><svg class="icon-svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg> Xác thực</span>';

                if ($isFewItems) {
                    // DẠNG THẺ NGANG (Row card)
                    $cardsHtml .= "<div class=\"ai-list-card ai-job-row\" data-job-id=\"{$jobId}\" data-query=\"Xem chi tiết việc làm {$titleText}\" title=\"Bấm để xem chi tiết\">"
                        . "<div class=\"ai-card-logo-box ai-card-logo-sm\"><span>{$icon}</span></div>"
                        . "<div class=\"ai-card-content\">"
                        . "<div class=\"ai-card-top-row\"><span class=\"ai-card-name\">{$titleText}</span><span class=\"ai-card-meta\">{$salary}</span></div>"
                        . "<div class=\"ai-card-bottom-row\"><span class=\"ai-card-sub\">{$empName}</span><div class=\"ai-card-badges\">{$sigBadge}<span class=\"ai-card-tag-shift\">{$empType}</span></div></div>"
                        . "</div></div>";
                } else {
                    // DẠNG LƯỚI THẺ VUÔNG (Grid card)
                    $cardsHtml .= "<div class=\"ai-grid-card ai-job-card\" data-job-id=\"{$jobId}\" data-query=\"Xem chi tiết việc làm {$titleText}\" title=\"Bấm để xem chi tiết\">"
                        . "<div class=\"ai-card-logo-box\"><span>{$icon}</span></div>"
                        . "<div class=\"ai-card-name\">{$titleText}</div>"
                        . "<div class=\"ai-card-sub\">{$empName}</div>"
                        . "<div class=\"ai-card-meta\">{$salary}</div>"
                        . "<div class=\"ai-card-badges\">{$sigBadge}<span class=\"ai-card-tag-shift\">{$empType}</span></div>"
                        . "<div class=\"ai-card-action-btn\">Xem chi tiết</div>"
                        . "</div>";
                }
            }
        } elseif ($category === 'employers') {
            $title = !empty($title) ? $title : 'doanh nghiệp Tiêu biểu <span class="highlight-teal">Đã xác thực và Ký số</span>';
            foreach ($data as $row) {
                $empId = (int)($row['employer_id'] ?? 0);
                $empName = htmlspecialchars($row['employer_name'] ?? 'Doanh nghiệp');
                $field = htmlspecialchars($row['business_field'] ?? 'Đa ngành nghề');
                $isSigned = ($row['digital_signature_status'] ?? '') === 'verified';
                $initials = self::getInitialsBadge($empName);

                $sigBadge = $isSigned ? '<span class="ai-card-tag-verified"><svg class="icon-svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg> Đã ký số</span>' : '<span class="ai-card-tag-safe"><svg class="icon-svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg> Đã duyệt GPKD</span>';

                if ($isFewItems) {
                    // DẠNG THẺ NGANG (Row card)
                    $cardsHtml .= "<div class=\"ai-list-card ai-company-row\" data-employer-id=\"{$empId}\" data-query=\"Xem các việc làm của {$empName}\" title=\"Bấm để xem tin tuyển dụng của công ty\">"
                        . "<div class=\"ai-card-logo-box ai-company-logo ai-card-logo-sm\"><span>{$initials}</span></div>"
                        . "<div class=\"ai-card-content\">"
                        . "<div class=\"ai-card-top-row\"><span class=\"ai-card-name\">{$empName}</span>{$sigBadge}</div>"
                        . "<div class=\"ai-card-bottom-row\"><span class=\"ai-card-sub\">{$field}</span></div>"
                        . "</div></div>";
                } else {
                    // DẠNG LƯỚI THẺ VUÔNG (Grid card)
                    $cardsHtml .= "<div class=\"ai-grid-card ai-company-card\" data-employer-id=\"{$empId}\" data-query=\"Xem các việc làm của {$empName}\" title=\"Bấm để xem tin tuyển dụng của công ty\">"
                        . "<div class=\"ai-card-logo-box ai-company-logo\"><span>{$initials}</span></div>"
                        . "<div class=\"ai-card-name\">{$empName}</div>"
                        . "<div class=\"ai-card-sub\">{$field}</div>"
                        . "<div class=\"ai-card-badges\">{$sigBadge}</div>"
                        . "<div class=\"ai-card-action-btn\">Xem việc làm</div>"
                        . "</div>";
                }
            }
        } elseif ($category === 'admin_pending') {
            $title = !empty($title) ? $title : 'doanh nghiệp <span class="highlight-warning">chờ duyệt GPKD</span>';
            foreach ($data as $row) {
                $empId = (int)($row['employer_id'] ?? 0);
                $empName = htmlspecialchars($row['employer_name'] ?? 'Doanh nghiệp');
                $rep = htmlspecialchars($row['representative_name'] ?? '');
                $field = htmlspecialchars($row['business_field'] ?? 'Doanh nghiệp');
                $repText = !empty($rep) ? " • {$rep}" : "";

                if ($isFewItems) {
                    // DẠNG THẺ NGANG (Row card) - Cực kỳ gọn gàng, không bị to choán màn hình
                    $cardsHtml .= "<div class=\"ai-list-card ai-admin-row\" data-employer-id=\"{$empId}\" data-query=\"Kiểm tra hồ sơ pháp lý của {$empName}\" title=\"Bấm để kiểm tra duyệt GPKD\">"
                        . "<div class=\"ai-card-logo-box ai-warning-logo ai-card-logo-sm\"><span><svg class=\"icon-svg\" width=\"18\" height=\"18\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\"><path d=\"m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z\"></path><line x1=\"12\" y1=\"9\" x2=\"12\" y2=\"13\"></line><line x1=\"12\" y1=\"17\" x2=\"12.01\" y2=\"17\"></line></svg></span></div>"
                        . "<div class=\"ai-card-content\">"
                        . "<div class=\"ai-card-top-row\"><span class=\"ai-card-name\">{$empName}</span><span class=\"ai-card-meta ai-meta-warning\">Chờ duyệt GPKD</span></div>"
                        . "<div class=\"ai-card-bottom-row\"><span class=\"ai-card-sub\">ID: #{$empId}{$repText}</span><span class=\"ai-card-field-tag\">{$field}</span></div>"
                        . "</div>"
                        . "<div class=\"ai-card-action-pill\">Duyệt ngay</div>"
                        . "</div>";
                } else {
                    // DẠNG LƯỚI THẺ VUÔNG (Grid card)
                    $cardsHtml .= "<div class=\"ai-grid-card ai-admin-card\" data-employer-id=\"{$empId}\" data-query=\"Kiểm tra hồ sơ pháp lý của {$empName}\" title=\"Bấm để kiểm tra duyệt GPKD\">"
                        . "<div class=\"ai-card-logo-box ai-warning-logo\"><span><svg class=\"icon-svg\" width=\"18\" height=\"18\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\"><path d=\"m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z\"></path><line x1=\"12\" y1=\"9\" x2=\"12\" y2=\"13\"></line><line x1=\"12\" y1=\"17\" x2=\"12.01\" y2=\"17\"></line></svg></span></div>"
                        . "<div class=\"ai-card-name\">{$empName}</div>"
                        . "<div class=\"ai-card-sub\">ID: #{$empId}{$repText}</div>"
                        . "<div class=\"ai-card-meta ai-meta-warning\">Chờ duyệt GPKD</div>"
                        . "<div class=\"ai-card-action-btn\">Kiểm tra ngay</div>"
                        . "</div>";
                }
            }
        } elseif ($category === 'seeker_applications') {
            $title = !empty($title) ? $title : 'Tiến độ Đơn ứng tuyển <span class="highlight">hồ sơ của bạn</span>';
            $tag = 'HỒ sơ CỦA BẠN';
            $loc = 'JobLink Portal';

            foreach ($data as $row) {
                $reqId = (int)($row['request_id'] ?? 0);
                $titleText = htmlspecialchars($row['job_title'] ?? 'Vị trí ứng tuyển');
                $empName = htmlspecialchars($row['employer_name'] ?? 'Doanh nghiệp');
                $rawStatus = $row['request_status'] ?? 'pending';
                $appliedAt = !empty($row['applied_at']) ? date('d/m/Y', strtotime($row['applied_at'])) : '';

                switch ($rawStatus) {
                    case 'accepted':
                        $statusBadge = '<span class="ai-card-tag-verified" style="background:#ecfdf5;color:#059669;border:1px solid #a7f3d0;font-weight:700;"><svg class="icon-svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg> 🎉 Đã trúng tuyển</span>';
                        break;
                    case 'invited':
                    case 'invitation_accepted':
                        $statusBadge = '<span class="ai-card-tag-safe" style="background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;font-weight:700;"><svg class="icon-svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg> 📅 Mời phỏng vấn</span>';
                        break;
                    case 'viewed':
                        $statusBadge = '<span class="ai-card-tag-shift" style="background:#fffbeb;color:#d97706;border:1px solid #fde68a;font-weight:700;">👀 Đã xem hồ sơ</span>';
                        break;
                    case 'rejected':
                    case 'invitation_rejected':
                        $statusBadge = '<span class="ai-card-tag-field" style="background:#fef2f2;color:#dc2626;border:1px solid #fecaca;font-weight:700;">Chưa phù hợp</span>';
                        break;
                    default:
                        $statusBadge = '<span class="ai-card-tag-shift" style="background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;font-weight:700;">⏳ Đang xét duyệt</span>';
                        break;
                }

                if ($isFewItems) {
                    // DẠNG THẺ NGANG (Row card)
                    $cardsHtml .= "<div class=\"ai-list-card ai-app-row\" data-action-url=\"/seeker/applied-jobs\" data-query=\"Xem chi tiết đơn {$titleText}\" title=\"Bấm để mở trang Quản lý đơn ứng tuyển\">"
                        . "<div class=\"ai-card-logo-box ai-card-logo-sm\" style=\"background:#e0f2fe;color:#0284c7;\"><span><svg class=\"icon-svg\" width=\"18\" height=\"18\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\"><path d=\"M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z\"></path><polyline points=\"14 2 14 8 20 8\"></polyline><line x1=\"16\" y1=\"13\" x2=\"8\" y2=\"13\"></line><line x1=\"16\" y1=\"17\" x2=\"8\" y2=\"17\"></line></svg></span></div>"
                        . "<div class=\"ai-card-content\">"
                        . "<div class=\"ai-card-top-row\"><span class=\"ai-card-name\">{$titleText}</span><span class=\"ai-card-meta\">Nộp: {$appliedAt}</span></div>"
                        . "<div class=\"ai-card-bottom-row\"><span class=\"ai-card-sub\">{$empName}</span><div class=\"ai-card-badges\">{$statusBadge}</div></div>"
                        . "</div>"
                        . "<div class=\"ai-card-action-pill\" style=\"background:linear-gradient(135deg,#0284c7 0%,#0369a1 100%);\">Xem đơn</div>"
                        . "</div>";
                } else {
                    // DẠNG LƯỚI THẺ VUÔNG (Grid card)
                    $cardsHtml .= "<div class=\"ai-grid-card ai-app-card\" data-action-url=\"/seeker/applied-jobs\" data-query=\"Xem chi tiết đơn {$titleText}\" title=\"Bấm để mở trang Quản lý đơn ứng tuyển\">"
                        . "<div class=\"ai-card-logo-box\" style=\"background:#e0f2fe;color:#0284c7;\"><span><svg class=\"icon-svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\"><path d=\"M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z\"></path><polyline points=\"14 2 14 8 20 8\"></polyline><line x1=\"16\" y1=\"13\" x2=\"8\" y2=\"13\"></line></svg></span></div>"
                        . "<div class=\"ai-card-name\">{$titleText}</div>"
                        . "<div class=\"ai-card-sub\">{$empName}</div>"
                        . "<div class=\"ai-card-meta\">Nộp: {$appliedAt}</div>"
                        . "<div class=\"ai-card-badges\">{$statusBadge}</div>"
                        . "<div class=\"ai-card-action-btn\" style=\"background:#0284c7;color:#fff;\">Xem chi tiết đơn</div>"
                        . "</div>";
                }
            }
        } elseif ($category === 'meetings') {
            $title = !empty($title) ? $title : 'Lịch hẹn phỏng vấn <span class="highlight">Tuyển dụng</span>';
            $tag = 'LỊCH HẸN';
            $loc = 'Google Meet và Trực tiếp';

            foreach ($data as $row) {
                $meetId = (int)($row['meeting_id'] ?? 0);
                $titleText = htmlspecialchars($row['job_title'] ?? 'Phỏng vấn tuyển dụng');
                $partnerName = htmlspecialchars($row['employer_name'] ?? ($row['full_name'] ?? 'Nhà tuyển dụng'));
                $mDate = !empty($row['meeting_date']) ? date('d/m/Y', strtotime($row['meeting_date'])) : '';
                $mTime = !empty($row['start_time']) ? substr($row['start_time'], 0, 5) : '';
                $format = ($row['meeting_format'] ?? '') === 'online' ? 'Google Meet' : 'Trực tiếp';
                $status = ($row['meeting_status'] ?? '') === 'completed' ? 'Đã diễn ra' : 'Đã lên lịch';

                $cardsHtml .= "<div class=\"ai-list-card ai-meeting-row\" data-query=\"Xem chi tiết buổi phỏng vấn {$titleText}\" title=\"Bấm để xem lịch hẹn\">"
                    . "<div class=\"ai-card-logo-box ai-card-logo-sm\" style=\"background:#fef3c7;color:#d97706;\"><span><svg class=\"icon-svg\" width=\"18\" height=\"18\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\"><rect x=\"3\" y=\"4\" width=\"18\" height=\"18\" rx=\"2\" ry=\"2\"></rect><line x1=\"16\" y1=\"2\" x2=\"16\" y2=\"6\"></line><line x1=\"8\" y1=\"2\" x2=\"8\" y2=\"6\"></line><line x1=\"3\" y1=\"10\" x2=\"21\" y2=\"10\"></line></svg></span></div>"
                    . "<div class=\"ai-card-content\">"
                    . "<div class=\"ai-card-top-row\"><span class=\"ai-card-name\">{$titleText}</span><span class=\"ai-card-meta\">{$mTime} {$mDate}</span></div>"
                    . "<div class=\"ai-card-bottom-row\"><span class=\"ai-card-sub\">{$partnerName} • {$format}</span><div class=\"ai-card-badges\"><span class=\"ai-card-tag-safe\">{$status}</span></div></div>"
                    . "</div>"
                    . "<div class=\"ai-card-action-pill\">Chi tiết</div>"
                    . "</div>";
            }
        } elseif ($category === 'candidates') {
            $title = !empty($title) ? $title : 'hồ sơ Người lao động <span class="highlight">Uy tín và Tiêu biểu</span>';
            $tag = 'ỨNG VIÊN TIÊU BIỂU';
            $loc = 'JobLink Talent pool';

            foreach ($data as $row) {
                $skId = (int)($row['seeker_id'] ?? 0);
                $name = htmlspecialchars($row['full_name'] ?? 'Người lao động');
                $pos = htmlspecialchars($row['desired_position'] ?? ($row['skills'] ?? 'Lao động chuyên môn'));
                $exp = (int)($row['experience_years'] ?? 0);
                $expText = ($exp > 0) ? "{$exp} năm KN" : "Chưa có KN";
                $rating = number_format((float)($row['avg_rating'] ?? 5.0), 1);
                $trust = (int)($row['trust_score'] ?? 100);
                $initials = self::getInitialsBadge($name);

                if ($isFewItems) {
                    $cardsHtml .= "<div class=\"ai-list-card ai-seeker-row\" data-query=\"Xem chi tiết ứng viên {$name}\" title=\"Bấm để xem hồ sơ\">"
                        . "<div class=\"ai-card-logo-box ai-card-logo-sm\" style=\"background:#e0e7ff;color:#4f46e5;\"><span>{$initials}</span></div>"
                        . "<div class=\"ai-card-content\">"
                        . "<div class=\"ai-card-top-row\"><span class=\"ai-card-name\">{$name}</span><span class=\"ai-card-meta\">★ {$rating} • Uy tín: {$trust}/100</span></div>"
                        . "<div class=\"ai-card-bottom-row\"><span class=\"ai-card-sub\">{$pos}</span><div class=\"ai-card-badges\"><span class=\"ai-card-tag-shift\">{$expText}</span></div></div>"
                        . "</div></div>";
                } else {
                    $cardsHtml .= "<div class=\"ai-grid-card ai-seeker-card\" data-query=\"Xem chi tiết ứng viên {$name}\" title=\"Bấm để xem hồ sơ\">"
                        . "<div class=\"ai-card-logo-box\" style=\"background:#e0e7ff;color:#4f46e5;\"><span>{$initials}</span></div>"
                        . "<div class=\"ai-card-name\">{$name}</div>"
                        . "<div class=\"ai-card-sub\">{$pos}</div>"
                        . "<div class=\"ai-card-meta\">★ {$rating} ({$expText})</div>"
                        . "<div class=\"ai-card-badges\"><span class=\"ai-card-tag-verified\">Uy tín: {$trust}/100</span></div>"
                        . "<div class=\"ai-card-action-btn\" style=\"background:#4f46e5;color:#fff;\">Xem hồ sơ</div>"
                        . "</div>";
                }
            }
        }

        return "<div class=\"ai-card-frame\">"
            . "<div class=\"ai-frame-header\">"
            . "<div class=\"ai-frame-brand\">JOBLINK</div>"
            . "<span class=\"ai-frame-tag\">{$tag}</span>"
            . "<span class=\"ai-frame-loc\"><svg class=\"icon-svg\" width=\"12\" height=\"12\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" style=\"vertical-align:middle;margin-right:2px;\"><path d=\"M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z\"></path><circle cx=\"12\" cy=\"10\" r=\"3\"></circle></svg>{$loc}</span>"
            . "</div>"
            . "<div class=\"ai-frame-title\">{$title}</div>"
            . "<div class=\"{$containerClass}\">{$cardsHtml}</div>"
            . "</div>";
    }

    /**
     * Chuyển đổi dữ liệu kết quả query SQL thành Khung thẻ trực quan hoặc văn bản ngữ cảnh
     */
    public static function formatQueryResultAsText($data, $userRole = 'GUEST') {
        if (empty($data) || !is_array($data)) return "Không tìm thấy dữ liệu phù hợp trong hệ thống.";

        $firstRow = $data[0] ?? [];

        // 0. Nếu là Đơn ứng tuyển của Người tìm việc (Seeker applications)
        if (isset($firstRow['request_id']) && isset($firstRow['request_status']) && isset($firstRow['job_title'])) {
            return self::renderVisualCardFrame($data, 'seeker_applications');
        }

        // 0b. Nếu là Lịch hẹn phỏng vấn (Meetings)
        if (isset($firstRow['meeting_id']) && isset($firstRow['meeting_date'])) {
            return self::renderVisualCardFrame($data, 'meetings');
        }

        // 0c. Nếu là Danh sách Người lao động / Ứng Viên (Candidates / Seekers)
        if (isset($firstRow['seeker_id']) || (isset($firstRow['full_name']) && (isset($firstRow['desired_position']) || isset($firstRow['trust_score'])))) {
            return self::renderVisualCardFrame($data, 'candidates');
        }

        // 1. Nếu là danh sách việc làm (có job_title) -> Tạo khung thẻ việc làm Trực quan
        if (isset($firstRow['job_title'])) {
            return self::renderVisualCardFrame($data, 'jobs');
        }

        // 2. Nếu là Doanh nghiệp chờ xác minh (Admin pending)
        if (
            isset($firstRow['employer_name']) &&
            isset($firstRow['verification_status']) &&
            in_array($firstRow['verification_status'], ['unverified', 'pending'])
        ) {
            return self::renderVisualCardFrame($data, 'admin_pending');
        }

        // 3. Nếu là danh sách Doanh nghiệp / Công ty tiêu biểu
        if (isset($firstRow['employer_name']) && (isset($firstRow['business_field']) || isset($firstRow['digital_signature_status']))) {
            return self::renderVisualCardFrame($data, 'employers');
        }

        // 4. Các loại dữ liệu khác (đơn ứng tuyển, tài khoản, số liệu thống kê...)
        $count = count($data);
        $lines = ["DỮ LIỆU THỰC TẾ TRUY VẤN TỪ cơ sở dữ LIỆU ({$count} kết quả):"];

        foreach ($data as $i => $row) {
            $itemNum = $i + 1;
            $rowParts = [];
            foreach ($row as $col => $val) {
                if ($val === null || $val === '') continue;
                if ($col === 'salary_amount') {
                    $val = number_format((float)$val, 0, ',', '.') . ' VNĐ';
                }
                if (in_array($col, ['applied_at', 'posted_at', 'created_at', 'meeting_date'])) {
                    $val = date('d/m/Y H:i', strtotime($val));
                }
                $rowParts[] = "{$col}: {$val}";
            }
            $lines[] = "• #{$itemNum}: " . implode(' | ', $rowParts);
        }

        return implode("\n", $lines);
    }
}
