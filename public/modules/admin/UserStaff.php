<?php
// public/modules/admin/UserStaff.php - Quản lý nhân sự nội bộ & tài khoản nhân viên (100% CSDL)

require_once __DIR__ . '/../../../config/Database.php';
require_once __DIR__ . '/../../../services/PermissionService.php';

class UserStaff {

    public static function all() {
        return self::allWithAccounts();
    }

    /**
     * Danh sách nhân viên kèm tài khoản liên kết, hỗ trợ tìm kiếm, lọc, sắp xếp
     */
    public static function allWithAccounts($filters = []) {
        PermissionService::ensureSchema();
        $db = Database::getConnection();
        if (!$db) return [];

        try {
            $sql = "
                SELECT s.*,
                       a.username, a.email, a.account_status, a.user_role_id, a.has_custom_permissions,
                       r.role_code, r.role_name
                FROM user_staffs s
                LEFT JOIN user_accounts a ON s.account_id = a.account_id
                LEFT JOIN user_roles r ON a.user_role_id = r.user_role_id
                WHERE 1=1
            ";
            $params = [];

            $q = trim($filters['q'] ?? '');
            if ($q !== '') {
                $numId = preg_replace('/[^0-9]/', '', $q);
                $sql .= " AND (
                    s.full_name LIKE :q1
                    OR s.department LIKE :q2
                    OR s.position LIKE :q3
                    OR s.phone_number LIKE :q4
                    OR a.username LIKE :q5
                    OR a.email LIKE :q6
                    " . ($numId !== '' ? " OR s.staff_id = :sid" : "") . "
                )";
                $like = '%' . $q . '%';
                $params[':q1'] = $like;
                $params[':q2'] = $like;
                $params[':q3'] = $like;
                $params[':q4'] = $like;
                $params[':q5'] = $like;
                $params[':q6'] = $like;
                if ($numId !== '') {
                    $params[':sid'] = intval($numId);
                }
            }

            $dept = trim($filters['department'] ?? '');
            if ($dept !== '') {
                $sql .= " AND s.department = :dept";
                $params[':dept'] = $dept;
            }

            $workStatus = trim($filters['work_status'] ?? '');
            if (in_array($workStatus, ['active', 'inactive', 'resigned'], true)) {
                $sql .= " AND s.work_status = :wstatus";
                $params[':wstatus'] = $workStatus;
            }

            $linkStatus = trim($filters['link_status'] ?? '');
            if ($linkStatus === 'linked') {
                $sql .= " AND s.account_id IS NOT NULL";
            } elseif ($linkStatus === 'unlinked') {
                $sql .= " AND s.account_id IS NULL";
            }

            $sort = $filters['sort'] ?? 'id_asc';
            switch ($sort) {
                case 'id_desc':
                    $sql .= " ORDER BY s.staff_id DESC";
                    break;
                case 'name_asc':
                    $sql .= " ORDER BY s.full_name ASC, s.staff_id ASC";
                    break;
                case 'name_desc':
                    $sql .= " ORDER BY s.full_name DESC, s.staff_id DESC";
                    break;
                case 'dept_asc':
                    $sql .= " ORDER BY s.department ASC, s.full_name ASC";
                    break;
                case 'newest':
                    $sql .= " ORDER BY s.created_at DESC, s.staff_id DESC";
                    break;
                case 'id_asc':
                default:
                    $sql .= " ORDER BY s.staff_id ASC";
                    break;
            }

            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("[UserStaff::allWithAccounts Error] " . $e->getMessage());
            return [];
        }
    }

    /**
     * Lấy danh sách tất cả bộ phận hiện có
     */
    public static function getDepartments() {
        $db = Database::getConnection();
        if (!$db) return [];
        try {
            return $db->query("
                SELECT DISTINCT department
                FROM user_staffs
                WHERE department IS NOT NULL AND TRIM(department) != ''
                ORDER BY department ASC
            ")->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Lấy danh sách tài khoản đăng nhập nội bộ (SUPER_ADMIN, SUB_ADMIN, CSKH_STAFF) kèm nhân viên liên kết & quyền chi tiết
     */
    public static function getStaffAccounts($filters = []) {
        PermissionService::ensureSchema();
        $db = Database::getConnection();
        if (!$db) return [];

        try {
            $sql = "
                SELECT a.account_id, a.username, a.email, a.account_status, a.user_role_id,
                       a.has_custom_permissions, a.created_at, a.updated_at,
                       r.role_code, r.role_name,
                       s.staff_id, s.full_name AS staff_name, s.department AS staff_department,
                       s.position AS staff_position, s.phone_number AS staff_phone,
                       s.avatar_url AS staff_avatar, s.work_status AS staff_work_status
                FROM user_accounts a
                JOIN user_roles r ON a.user_role_id = r.user_role_id
                LEFT JOIN user_staffs s ON s.account_id = a.account_id
                WHERE r.role_code IN ('SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF')
            ";
            $params = [];

            $q = trim($filters['q'] ?? '');
            if ($q !== '') {
                $numId = preg_replace('/[^0-9]/', '', $q);
                $sql .= " AND (
                    a.username LIKE :q1
                    OR a.email LIKE :q2
                    OR s.full_name LIKE :q3
                    OR s.department LIKE :q4
                    OR r.role_name LIKE :q5
                    " . ($numId !== '' ? " OR a.account_id = :aid OR s.staff_id = :sid" : "") . "
                )";
                $like = '%' . $q . '%';
                $params[':q1'] = $like;
                $params[':q2'] = $like;
                $params[':q3'] = $like;
                $params[':q4'] = $like;
                $params[':q5'] = $like;
                if ($numId !== '') {
                    $params[':aid'] = intval($numId);
                    $params[':sid'] = intval($numId);
                }
            }

            $roleCode = trim($filters['role_code'] ?? '');
            if (in_array($roleCode, ['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF'], true)) {
                $sql .= " AND r.role_code = :rc";
                $params[':rc'] = $roleCode;
            }

            $accStatus = trim($filters['account_status'] ?? '');
            if (in_array($accStatus, ['active', 'banned'], true)) {
                $sql .= " AND a.account_status = :ast";
                $params[':ast'] = $accStatus;
            }

            $linkStatus = trim($filters['link_status'] ?? '');
            if ($linkStatus === 'linked') {
                $sql .= " AND s.staff_id IS NOT NULL";
            } elseif ($linkStatus === 'unlinked') {
                $sql .= " AND s.staff_id IS NULL";
            }

            $stmt = $db->prepare($sql . " ORDER BY a.account_id ASC");
            $stmt->execute($params);
            $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Đính kèm danh sách quyền hiệu lực hàng loạt chỉ bằng 1 câu SQL (loại bỏ lỗi N+1)
            $bulkPerms = PermissionService::getPermissionsForAccounts($accounts);
            foreach ($accounts as &$acc) {
                $aid = intval($acc['account_id'] ?? 0);
                $acc['permissions'] = $bulkPerms[$aid] ?? PermissionService::getDefaultPermissionsForRole($acc['role_code'] ?? '');
                $acc['permission_count'] = count($acc['permissions']);
            }
            unset($acc);

            // Lọc theo quyền cụ thể nếu có
            $permFilter = trim($filters['permission'] ?? '');
            if ($permFilter !== '') {
                $accounts = array_values(array_filter($accounts, function($acc) use ($permFilter) {
                    return in_array($permFilter, $acc['permissions'] ?? [], true);
                }));
            }

            // Sắp xếp danh sách tài khoản
            $sort = $filters['sort'] ?? 'oldest';
            usort($accounts, function($a, $b) use ($sort) {
                switch ($sort) {
                    case 'newest':
                        return intval($b['account_id']) <=> intval($a['account_id']);
                    case 'username_asc':
                        return strcasecmp($a['username'] ?? '', $b['username'] ?? '');
                    case 'username_desc':
                        return strcasecmp($b['username'] ?? '', $a['username'] ?? '');
                    case 'role':
                        $cmp = intval($a['user_role_id']) <=> intval($b['user_role_id']);
                        return $cmp !== 0 ? $cmp : (intval($a['account_id']) <=> intval($b['account_id']));
                    case 'perm_desc':
                        $cmp = intval($b['permission_count']) <=> intval($a['permission_count']);
                        return $cmp !== 0 ? $cmp : (intval($a['account_id']) <=> intval($b['account_id']));
                    case 'perm_asc':
                        $cmp = intval($a['permission_count']) <=> intval($b['permission_count']);
                        return $cmp !== 0 ? $cmp : (intval($a['account_id']) <=> intval($b['account_id']));
                    case 'oldest':
                    default:
                        return intval($a['account_id']) <=> intval($b['account_id']);
                }
            });

            return $accounts;
        } catch (PDOException $e) {
            error_log("[UserStaff::getStaffAccounts Error] " . $e->getMessage());
            return [];
        }
    }

    public static function findByAccountId($accountId) {
        PermissionService::ensureSchema();
        $db = Database::getConnection();
        if (!$db) return null;

        try {
            $stmt = $db->prepare("SELECT * FROM user_staffs WHERE account_id = :acc_id LIMIT 1");
            $stmt->execute([':acc_id' => intval($accountId)]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            error_log("[UserStaff::findByAccountId Error] " . $e->getMessage());
            return null;
        }
    }

    public static function findById($staffId) {
        PermissionService::ensureSchema();
        $db = Database::getConnection();
        if (!$db) return null;

        try {
            $stmt = $db->prepare("
                SELECT s.*, a.username, a.email, a.account_status, a.user_role_id, r.role_code, r.role_name
                FROM user_staffs s
                LEFT JOIN user_accounts a ON s.account_id = a.account_id
                LEFT JOIN user_roles r ON a.user_role_id = r.user_role_id
                WHERE s.staff_id = :id
                LIMIT 1
            ");
            $stmt->execute([':id' => intval($staffId)]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            error_log("[UserStaff::findById Error] " . $e->getMessage());
            return null;
        }
    }

    public static function createDefault($accountId, $fullName = 'Nhân viên', $phone = '') {
        return self::create([
            'account_id' => $accountId,
            'full_name' => $fullName,
            'phone_number' => $phone
        ]);
    }

    /**
     * Thêm mới nhân viên nội bộ (có thể gắn sẵn tài khoản hoặc để trống)
     */
    public static function create($data) {
        PermissionService::ensureSchema();
        $db = Database::getConnection();
        if (!$db) return false;

        try {
            $db->beginTransaction();

            $accountId = !empty($data['account_id']) ? intval($data['account_id']) : null;
            if ($accountId !== null) {
                // Gỡ liên kết cũ nếu tài khoản đang gắn nhân viên khác
                $db->prepare("UPDATE user_staffs SET account_id = NULL WHERE account_id = :aid")
                   ->execute([':aid' => $accountId]);
            }

            $workStatus = in_array($data['work_status'] ?? 'active', ['active', 'inactive', 'resigned'], true)
                ? $data['work_status']
                : 'active';

            $stmt = $db->prepare("
                INSERT INTO user_staffs (account_id, full_name, department, position, phone_number, avatar_url, work_status, created_at)
                VALUES (:acc_id, :full_name, :dept, :pos, :phone, :avatar, :wstatus, NOW())
            ");
            $stmt->execute([
                ':acc_id' => $accountId,
                ':full_name' => trim($data['full_name'] ?? ''),
                ':dept' => trim($data['department'] ?? '') ?: null,
                ':pos' => trim($data['position'] ?? '') ?: null,
                ':phone' => trim($data['phone_number'] ?? '') ?: null,
                ':avatar' => !empty($data['avatar_url']) ? trim($data['avatar_url']) : null,
                ':wstatus' => $workStatus
            ]);

            $newId = intval($db->lastInsertId());
            $db->commit();
            return $newId;
        } catch (PDOException $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log("[UserStaff::create Error] " . $e->getMessage());
            return false;
        }
    }

    public static function update($staffId, $data) {
        PermissionService::ensureSchema();
        $db = Database::getConnection();
        if (!$db) return false;

        try {
            $workStatus = isset($data['work_status']) && in_array($data['work_status'], ['active', 'inactive', 'resigned'], true)
                ? $data['work_status']
                : null;

            $stmt = $db->prepare("
                UPDATE user_staffs SET
                    full_name = :full_name,
                    department = :dept,
                    position = :pos,
                    phone_number = :phone,
                    avatar_url = COALESCE(:avatar, avatar_url),
                    work_status = COALESCE(:wstatus, work_status)
                WHERE staff_id = :id
            ");
            return $stmt->execute([
                ':full_name' => trim($data['full_name'] ?? ''),
                ':dept' => trim($data['department'] ?? '') ?: null,
                ':pos' => trim($data['position'] ?? '') ?: null,
                ':phone' => trim($data['phone_number'] ?? '') ?: null,
                ':avatar' => !empty($data['avatar_url']) ? trim($data['avatar_url']) : null,
                ':wstatus' => $workStatus,
                ':id' => intval($staffId)
            ]);
        } catch (PDOException $e) {
            error_log("[UserStaff::update Error] " . $e->getMessage());
            return false;
        }
    }

    /**
     * Đổi nhân viên liên kết cho một tài khoản đăng nhập (hoặc gỡ liên kết nếu $staffId <= 0)
     */
    public static function linkAccountToStaff($accountId, $staffId = 0) {
        PermissionService::ensureSchema();
        $db = Database::getConnection();
        if (!$db) return false;

        $aid = intval($accountId);
        $sid = intval($staffId);

        try {
            $db->beginTransaction();

            // Gỡ liên kết hiện tại của tài khoản này (nếu đang gắn nhân viên khác)
            $db->prepare("UPDATE user_staffs SET account_id = NULL WHERE account_id = :aid")
               ->execute([':aid' => $aid]);

            // Nếu chọn nhân viên mới -> gán tài khoản này cho nhân viên đó (thay thế liên kết cũ của nhân viên nếu có)
            if ($sid > 0) {
                $db->prepare("UPDATE user_staffs SET account_id = :aid WHERE staff_id = :sid")
                   ->execute([':aid' => $aid, ':sid' => $sid]);
            }

            $db->commit();
            return true;
        } catch (PDOException $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log("[UserStaff::linkAccountToStaff Error] " . $e->getMessage());
            return false;
        }
    }

    /**
     * Gỡ liên kết tài khoản khỏi bảng user_staffs (dùng trước khi xoá tài khoản đăng nhập để giữ lại hồ sơ nhân viên)
     */
    public static function unlinkAccount($accountId) {
        PermissionService::ensureSchema();
        $db = Database::getConnection();
        if (!$db) return false;
        try {
            $stmt = $db->prepare("UPDATE user_staffs SET account_id = NULL WHERE account_id = :aid");
            return $stmt->execute([':aid' => intval($accountId)]);
        } catch (PDOException $e) {
            error_log("[UserStaff::unlinkAccount Error] " . $e->getMessage());
            return false;
        }
    }

    /**
     * Xoá nhân viên khỏi user_staffs (tùy chọn có xoá luôn tài khoản đăng nhập liên kết hay không)
     */
    public static function delete($staffId, $deleteLinkedAccount = false, $currentAdminId = 0) {
        PermissionService::ensureSchema();
        $db = Database::getConnection();
        if (!$db) return ['success' => false, 'message' => 'Lỗi kết nối cơ sở dữ liệu!'];

        $sid = intval($staffId);
        $staff = self::findById($sid);
        if (!$staff) {
            return ['success' => false, 'message' => 'Không tìm thấy nhân viên cần xoá!'];
        }

        $linkedAccountId = !empty($staff['account_id']) ? intval($staff['account_id']) : 0;
        if ($deleteLinkedAccount && $linkedAccountId > 0) {
            if ($linkedAccountId === intval($currentAdminId)) {
                return ['success' => false, 'message' => 'Không thể xoá tài khoản đang đăng nhập của chính bạn!'];
            }
            if ($linkedAccountId === 1) {
                return ['success' => false, 'message' => 'Không thể xoá tài khoản Super Admin gốc của hệ thống!'];
            }
        }

        try {
            $db->prepare("DELETE FROM user_staffs WHERE staff_id = :sid")->execute([':sid' => $sid]);

            if ($deleteLinkedAccount && $linkedAccountId > 0) {
                require_once __DIR__ . '/../auth/UserAccount.php';
                UserAccount::deleteAccountWithProfiles($linkedAccountId);
                return ['success' => true, 'message' => "Đã xoá nhân viên '{$staff['full_name']}' cùng tài khoản đăng nhập liên kết!"];
            }

            return ['success' => true, 'message' => "Đã xoá nhân viên '{$staff['full_name']}' thành công!"];
        } catch (PDOException $e) {
            error_log("[UserStaff::delete Error] " . $e->getMessage());
            return ['success' => false, 'message' => 'Không thể xoá nhân viên, vui lòng thử lại!'];
        }
    }
}
