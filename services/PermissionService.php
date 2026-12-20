<?php
/**
 * services/PermissionService.php
 * Quản lý phân quyền chi tiết cho tài khoản nhân viên nội bộ (RBAC theo từng tài khoản)
 */

require_once __DIR__ . '/../config/Database.php';

class PermissionService {
    private static $schemaChecked = false;
    private static $permCache = [];

    /**
     * Danh mục toàn bộ quyền chức năng trong khu vực quản trị JobLink
     */
    public static function getCatalog() {
        return [
            'dashboard' => [
                'key' => 'dashboard',
                'label' => 'Bảng điều khiển',
                'short' => 'Thống kê',
                'group' => 'Báo cáo và thống kê',
                'url' => '/admin/dashboard',
                'desc' => 'Xem tổng quan KPI, biểu đồ và thống kê toàn hệ thống'
            ],
            'contracts' => [
                'key' => 'contracts',
                'label' => 'Hợp đồng điện tử sàn',
                'short' => 'Hợp đồng',
                'group' => 'Chữ ký số và pháp lý DN',
                'url' => '/admin/contracts',
                'desc' => 'Tạo, xem và ký duyệt hợp đồng điện tử với doanh nghiệp'
            ],
            'employers' => [
                'key' => 'employers',
                'label' => 'Xác minh doanh nghiệp',
                'short' => 'Xác minh DN',
                'group' => 'Chữ ký số và pháp lý DN',
                'url' => '/admin/employers',
                'desc' => 'Kiểm tra và duyệt giấy phép kinh doanh của nhà tuyển dụng'
            ],
            'job_posts' => [
                'key' => 'job_posts',
                'label' => 'Duyệt tin tuyển dụng',
                'short' => 'Duyệt tin',
                'group' => 'Kiểm duyệt và vận hành',
                'url' => '/admin/job-posts',
                'desc' => 'Phê duyệt, từ chối hoặc gỡ các tin tuyển dụng trên sàn'
            ],
            'review_criteria' => [
                'key' => 'review_criteria',
                'label' => 'Tiêu chí đánh giá 2 chiều',
                'short' => 'Tiêu chí ĐG',
                'group' => 'Kiểm duyệt và vận hành',
                'url' => '/admin/review-criteria',
                'desc' => 'Xem và cấu hình bộ tiêu chí đánh giá giữa NTD và NLĐ'
            ],
            'reviews' => [
                'key' => 'reviews',
                'label' => 'Quản lý đánh giá',
                'short' => 'Đánh giá',
                'group' => 'Kiểm duyệt và vận hành',
                'url' => '/admin/reviews',
                'desc' => 'Xem nội dung và xóa các đánh giá ca làm việc'
            ],
            'accounts' => [
                'key' => 'accounts',
                'label' => 'Tài khoản hệ thống',
                'short' => 'Tài khoản',
                'group' => 'Quản trị người dùng',
                'url' => '/admin/accounts',
                'desc' => 'Xem, chỉnh sửa, khóa/mở khóa và xóa tài khoản người dùng'
            ],
            'profile_history' => [
                'key' => 'profile_history',
                'label' => 'Lịch sử thay đổi hồ sơ',
                'short' => 'Lịch sử HS',
                'group' => 'Quản trị người dùng',
                'url' => '/admin/profile-history',
                'desc' => 'Tra cứu nhật ký audit chỉnh sửa hồ sơ trên toàn hệ thống'
            ],
            'staffs' => [
                'key' => 'staffs',
                'label' => 'Nhân viên nội bộ & Phân quyền',
                'short' => 'Nhân viên',
                'group' => 'Quản trị người dùng',
                'url' => '/admin/staffs',
                'desc' => 'Quản lý nhân sự nội bộ, tài khoản đăng nhập và phân quyền'
            ],
            'messages' => [
                'key' => 'messages',
                'label' => 'Thông báo & Tin nhắn hệ thống',
                'short' => 'Thông báo',
                'group' => 'Thông báo hệ thống',
                'url' => '/admin/messages',
                'desc' => 'Gửi thông báo toàn hệ thống và hỗ trợ trò chuyện người dùng'
            ],
            'ai_analytics' => [
                'key' => 'ai_analytics',
                'label' => 'Báo cáo dữ liệu huấn luyện AI',
                'short' => 'Dữ liệu AI',
                'group' => 'Trí tuệ nhân tạo (AI)',
                'url' => '/admin/ai-analytics',
                'desc' => 'Xem nhật ký chat AI, đồng bộ tri thức và xuất dữ liệu huấn luyện'
            ],
            'ai_studio' => [
                'key' => 'ai_studio',
                'label' => 'Quản lý API & Cài đặt hệ thống',
                'short' => 'API & Cài đặt',
                'group' => 'Trí tuệ nhân tạo (AI)',
                'url' => '/admin/ai-studio',
                'desc' => 'Cấu hình Gemini AI API, máy chủ mail, CA và cài đặt hệ thống'
            ]
        ];
    }

    public static function getGroupedCatalog() {
        $groups = [];
        foreach (self::getCatalog() as $key => $item) {
            $groups[$item['group']][$key] = $item;
        }
        return $groups;
    }

    public static function getAllKeys() {
        return array_keys(self::getCatalog());
    }

    public static function isSystemStaffRole($roleCode) {
        return in_array($roleCode, ['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF'], true);
    }

    /**
     * Bộ quyền mặc định theo vai trò khi tài khoản chưa thiết lập quyền tùy chỉnh
     */
    public static function getDefaultPermissionsForRole($roleCode) {
        switch ($roleCode) {
            case 'SUPER_ADMIN':
                return self::getAllKeys();
            case 'SUB_ADMIN':
                return [
                    'dashboard', 'contracts', 'employers', 'job_posts',
                    'review_criteria', 'reviews', 'accounts', 'profile_history',
                    'staffs', 'messages', 'ai_analytics'
                ];
            case 'CSKH_STAFF':
                return [
                    'dashboard', 'employers', 'job_posts', 'reviews',
                    'accounts', 'profile_history', 'messages'
                ];
            default:
                return [];
        }
    }

    /**
     * Tự động đảm bảo cấu trúc bảng phân quyền & cột hỗ trợ trên user_staffs / user_accounts
     * Có cache cờ trên disk (temp dir) để không chạy 4 câu SHOW/CREATE lặp lại ở mọi request
     */
    public static function ensureSchema($force = false) {
        if (!$force && self::$schemaChecked) return true;
        $markerFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'joblink_perm_schema_v2.flag';
        if (!$force && file_exists($markerFile)) {
            self::$schemaChecked = true;
            return true;
        }
        $db = Database::getConnection();
        if (!$db) return false;

        try {
            // 1. Bảng lưu quyền chi tiết theo từng tài khoản nhân viên
            $db->exec("
                CREATE TABLE IF NOT EXISTS `staff_permissions` (
                    `id` BIGINT(20) NOT NULL AUTO_INCREMENT,
                    `account_id` BIGINT(20) NOT NULL,
                    `permission_key` VARCHAR(64) NOT NULL,
                    `granted_by` BIGINT(20) DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq_account_perm` (`account_id`, `permission_key`),
                    KEY `idx_perm_key` (`permission_key`),
                    CONSTRAINT `fk_staff_perm_account` FOREIGN KEY (`account_id`) REFERENCES `user_accounts` (`account_id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // 2. Cột đánh dấu tài khoản đang dùng bộ quyền tùy chỉnh trong user_accounts
            $hasCol = $db->query("SHOW COLUMNS FROM `user_accounts` LIKE 'has_custom_permissions'")->fetch();
            if (!$hasCol) {
                $db->exec("ALTER TABLE `user_accounts` ADD COLUMN `has_custom_permissions` TINYINT(1) NOT NULL DEFAULT 0 AFTER `account_status`");
            }

            // 3. Cột trạng thái làm việc trong user_staffs
            $hasStatus = $db->query("SHOW COLUMNS FROM `user_staffs` LIKE 'work_status'")->fetch();
            if (!$hasStatus) {
                $db->exec("ALTER TABLE `user_staffs` ADD COLUMN `work_status` ENUM('active','inactive','resigned') NOT NULL DEFAULT 'active' AFTER `avatar_url`");
            }

            // 4. Cho phép user_staffs.account_id NULL để nhân viên có thể tồn tại độc lập / đổi tài khoản liên kết
            $accCol = $db->query("SHOW COLUMNS FROM `user_staffs` LIKE 'account_id'")->fetch(PDO::FETCH_ASSOC);
            if ($accCol && strtoupper($accCol['Null'] ?? '') !== 'YES') {
                // Gỡ FK cũ (nếu có) rồi đổi cột sang NULL và tạo lại FK ON DELETE SET NULL
                $fkRow = $db->query("
                    SELECT CONSTRAINT_NAME
                    FROM information_schema.KEY_COLUMN_USAGE
                    WHERE TABLE_SCHEMA = DATABASE()
                      AND TABLE_NAME = 'user_staffs'
                      AND COLUMN_NAME = 'account_id'
                      AND REFERENCED_TABLE_NAME = 'user_accounts'
                    LIMIT 1
                ")->fetch(PDO::FETCH_ASSOC);
                if ($fkRow && !empty($fkRow['CONSTRAINT_NAME'])) {
                    $fkName = preg_replace('/[^a-zA-Z0-9_]/', '', $fkRow['CONSTRAINT_NAME']);
                    $db->exec("ALTER TABLE `user_staffs` DROP FOREIGN KEY `{$fkName}`");
                }
                $db->exec("ALTER TABLE `user_staffs` MODIFY COLUMN `account_id` BIGINT(20) NULL DEFAULT NULL");
                $db->exec("ALTER TABLE `user_staffs` ADD CONSTRAINT `fk_user_staffs_account` FOREIGN KEY (`account_id`) REFERENCES `user_accounts` (`account_id`) ON DELETE SET NULL");
            }

            @file_put_contents($markerFile, '1');
            self::$schemaChecked = true;
            return true;
        } catch (PDOException $e) {
            error_log("[PermissionService::ensureSchema Error] " . $e->getMessage());
            return false;
        }
    }

    public static function clearCache($accountId = null) {
        if ($accountId === null) {
            self::$permCache = [];
        } else {
            unset(self::$permCache[intval($accountId)]);
        }
    }

    /**
     * Nạp sẵn cache quyền cho 1 tài khoản từ truy vấn gộp (tránh truy vấn lặp lại trong cùng request)
     */
    public static function seedAccountPermissionsCache($accountId, array $perms) {
        $aid = intval($accountId);
        if ($aid > 0) {
            self::$permCache[$aid] = array_values($perms);
        }
    }

    /**
     * Tải quyền hàng loạt cho danh sách nhiều tài khoản nhân viên chỉ bằng 1 câu SQL (tránh N+1)
     */
    public static function getPermissionsForAccounts(array $accountRows) {
        self::ensureSchema();
        $result = [];
        $validKeys = self::getAllKeys();
        $customIds = [];

        foreach ($accountRows as $acc) {
            $aid = intval($acc['account_id'] ?? 0);
            if ($aid <= 0) continue;
            $role = $acc['role_code'] ?? '';
            if (!self::isSystemStaffRole($role)) {
                $result[$aid] = [];
                self::$permCache[$aid] = [];
                continue;
            }
            if ($aid === 1 && $role === 'SUPER_ADMIN') {
                $result[$aid] = $validKeys;
                self::$permCache[$aid] = $validKeys;
                continue;
            }
            if (intval($acc['has_custom_permissions'] ?? 0) === 1) {
                $customIds[] = $aid;
                $result[$aid] = [];
            } else {
                $perms = self::getDefaultPermissionsForRole($role);
                $result[$aid] = $perms;
                self::$permCache[$aid] = $perms;
            }
        }

        if (!empty($customIds)) {
            $db = Database::getConnection();
            if ($db) {
                try {
                    $customIds = array_values(array_unique($customIds));
                    $placeholders = implode(',', array_fill(0, count($customIds), '?'));
                    $stmt = $db->prepare("SELECT account_id, permission_key FROM staff_permissions WHERE account_id IN ({$placeholders}) ORDER BY id ASC");
                    $stmt->execute($customIds);
                    $grouped = [];
                    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                        $rid = intval($row['account_id']);
                        $grouped[$rid][] = $row['permission_key'];
                    }
                    foreach ($customIds as $cid) {
                        $perms = array_values(array_intersect($validKeys, $grouped[$cid] ?? []));
                        $result[$cid] = $perms;
                        self::$permCache[$cid] = $perms;
                    }
                } catch (PDOException $e) {
                    error_log("[PermissionService::getPermissionsForAccounts Error] " . $e->getMessage());
                }
            }
        }

        return $result;
    }

    /**
     * Lấy danh sách quyền hiệu lực của một tài khoản nhân viên (1 câu JOIN gộp thay vì 2 câu rời)
     */
    public static function getAccountPermissions($accountId, $roleCode = null) {
        self::ensureSchema();
        $aid = intval($accountId);
        if ($aid <= 0) return [];

        if (isset(self::$permCache[$aid])) {
            return self::$permCache[$aid];
        }

        $db = Database::getConnection();
        if (!$db) {
            return self::getDefaultPermissionsForRole($roleCode);
        }

        try {
            $stmt = $db->prepare("
                SELECT a.has_custom_permissions, r.role_code,
                       GROUP_CONCAT(sp.permission_key ORDER BY sp.id ASC SEPARATOR ',') AS custom_perm_keys
                FROM user_accounts a
                JOIN user_roles r ON a.user_role_id = r.user_role_id
                LEFT JOIN staff_permissions sp ON sp.account_id = a.account_id AND a.has_custom_permissions = 1
                WHERE a.account_id = :id
                GROUP BY a.account_id, a.has_custom_permissions, r.role_code
                LIMIT 1
            ");
            $stmt->execute([':id' => $aid]);
            $acc = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$acc) return [];

            $effectiveRole = $acc['role_code'] ?? $roleCode;
            if (!self::isSystemStaffRole($effectiveRole)) {
                self::$permCache[$aid] = [];
                return [];
            }

            $validKeys = self::getAllKeys();
            if (intval($acc['has_custom_permissions']) === 1) {
                $rawKeys = !empty($acc['custom_perm_keys']) ? explode(',', $acc['custom_perm_keys']) : [];
                $perms = array_values(array_intersect($validKeys, $rawKeys));
            } else {
                $perms = self::getDefaultPermissionsForRole($effectiveRole);
            }

            // Bảo vệ tài khoản Super Admin gốc (ID = 1) luôn giữ toàn quyền để không thể tự khóa hệ thống
            if ($aid === 1 && $effectiveRole === 'SUPER_ADMIN') {
                $perms = $validKeys;
            }

            self::$permCache[$aid] = $perms;
            return $perms;
        } catch (PDOException $e) {
            error_log("[PermissionService::getAccountPermissions Error] " . $e->getMessage());
            return self::getDefaultPermissionsForRole($roleCode);
        }
    }

    /**
     * Kiểm tra người dùng có quyền cụ thể hay không
     */
    public static function can($userOrAccountId, $permissionKey) {
        if (is_array($userOrAccountId)) {
            $aid = intval($userOrAccountId['account_id'] ?? 0);
            $roleCode = $userOrAccountId['role_code'] ?? '';
        } else {
            $aid = intval($userOrAccountId);
            $roleCode = null;
        }
        if ($aid <= 0) return false;
        $perms = self::getAccountPermissions($aid, $roleCode);
        return in_array($permissionKey, $perms, true);
    }

    /**
     * Ghi đè toàn bộ danh sách quyền tùy chỉnh cho một tài khoản
     */
    public static function setAccountPermissions($accountId, array $permissionKeys, $grantedBy = null) {
        self::ensureSchema();
        $db = Database::getConnection();
        if (!$db) return false;

        $aid = intval($accountId);
        $validKeys = self::getAllKeys();
        $cleanKeys = array_values(array_unique(array_intersect($validKeys, $permissionKeys)));

        // Tài khoản Super Admin gốc #1 luôn giữ toàn quyền
        if ($aid === 1) {
            $cleanKeys = $validKeys;
        }

        try {
            $db->beginTransaction();

            $db->prepare("DELETE FROM staff_permissions WHERE account_id = :id")->execute([':id' => $aid]);
            $ins = $db->prepare("
                INSERT INTO staff_permissions (account_id, permission_key, granted_by, created_at)
                VALUES (:aid, :pkey, :gby, NOW())
            ");
            foreach ($cleanKeys as $key) {
                $ins->execute([
                    ':aid' => $aid,
                    ':pkey' => $key,
                    ':gby' => $grantedBy ? intval($grantedBy) : null
                ]);
            }

            $db->prepare("UPDATE user_accounts SET has_custom_permissions = 1, updated_at = NOW() WHERE account_id = :id")
               ->execute([':id' => $aid]);

            $db->commit();
            self::clearCache($aid);
            return true;
        } catch (PDOException $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log("[PermissionService::setAccountPermissions Error] " . $e->getMessage());
            return false;
        }
    }

    /**
     * Thêm 1 quyền vào tài khoản nhân viên
     */
    public static function addAccountPermission($accountId, $permissionKey, $grantedBy = null) {
        self::ensureSchema();
        $validKeys = self::getAllKeys();
        if (!in_array($permissionKey, $validKeys, true)) return false;

        $current = self::getAccountPermissions($accountId);
        if (!in_array($permissionKey, $current, true)) {
            $current[] = $permissionKey;
        }
        return self::setAccountPermissions($accountId, $current, $grantedBy);
    }

    /**
     * Xoá 1 quyền khỏi tài khoản nhân viên
     */
    public static function removeAccountPermission($accountId, $permissionKey, $grantedBy = null) {
        self::ensureSchema();
        $aid = intval($accountId);
        if ($aid === 1) return false; // Không thu hồi quyền của Super Admin gốc

        $current = self::getAccountPermissions($aid);
        $updated = array_values(array_filter($current, function($k) use ($permissionKey) {
            return $k !== $permissionKey;
        }));
        return self::setAccountPermissions($aid, $updated, $grantedBy);
    }

    /**
     * Đặt lại quyền của tài khoản về mặc định theo vai trò
     */
    public static function resetToRoleDefaults($accountId) {
        self::ensureSchema();
        $db = Database::getConnection();
        if (!$db) return false;
        $aid = intval($accountId);

        try {
            $db->beginTransaction();
            $db->prepare("DELETE FROM staff_permissions WHERE account_id = :id")->execute([':id' => $aid]);
            $db->prepare("UPDATE user_accounts SET has_custom_permissions = 0, updated_at = NOW() WHERE account_id = :id")
               ->execute([':id' => $aid]);
            $db->commit();
            self::clearCache($aid);
            return true;
        } catch (PDOException $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log("[PermissionService::resetToRoleDefaults Error] " . $e->getMessage());
            return false;
        }
    }

    /**
     * Ánh xạ đường dẫn URL khu vực quản trị sang mã quyền tương ứng
     */
    public static function resolvePermissionForPath($rawPath) {
        $path = parse_url((string)$rawPath, PHP_URL_PATH) ?? '/';
        $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
        $cleanBase = str_replace('\\', '/', $scriptDir);
        if ($cleanBase !== '/' && $cleanBase !== '' && strpos($path, $cleanBase) === 0) {
            $path = substr($path, strlen($cleanBase));
        }
        $path = preg_replace('#^/(Joblink|public|Joblink/public)#i', '', $path);
        $path = '/' . trim((string)$path, '/');

        // Thứ tự từ đường dẫn cụ thể đến tổng quát
        $map = [
            '/admin/staffs'           => 'staffs',
            '/admin/accounts'         => 'accounts',
            '/api/admin/accounts'     => 'accounts',
            '/admin/profile-history'  => 'profile_history',
            '/admin/contracts'        => 'contracts',
            '/admin/employers'        => 'employers',
            '/admin/job-posts'        => 'job_posts',
            '/admin/review-criteria'  => 'review_criteria',
            '/admin/reviews'          => 'reviews',
            '/admin/messages'         => 'messages',
            '/admin/notifications'    => 'messages',
            '/admin/ai-analytics'     => 'ai_analytics',
            '/admin/ai-studio'        => 'ai_studio',
            '/admin/ai-settings'      => 'ai_studio',
            '/admin/api/ai'           => 'ai_studio',
            '/admin/settings'         => 'ai_studio',
            '/admin/dashboard'        => 'dashboard',
        ];

        foreach ($map as $prefix => $permKey) {
            if ($path === $prefix || strpos($path, $prefix . '/') === 0) {
                return $permKey;
            }
        }
        return null;
    }

    /**
     * Kiểm tra đường dẫn hiện tại có được phép truy cập theo quyền của nhân viên hay không
     */
    public static function checkCurrentRoutePermission($user) {
        if (empty($user['account_id']) || !self::isSystemStaffRole($user['role_code'] ?? '')) {
            return true;
        }
        $reqUri = $_SERVER['REQUEST_URI'] ?? '/';
        $permKey = self::resolvePermissionForPath($reqUri);
        // Dashboard luôn là khung workspace gốc để hiển thị menu chức năng được phân quyền
        if ($permKey === null || $permKey === 'dashboard') {
            return true;
        }
        return self::can($user, $permKey);
    }
}
