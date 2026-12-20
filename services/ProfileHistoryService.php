<?php
// services/ProfileHistoryService.php - Ghi nhận và truy xuất lịch sử thay đổi thông tin (Audit trail)
// Hỗ trợ cả Người lao động và Nhà tuyển dụng (tự cập nhật hoặc bị Admin cập nhật)

require_once __DIR__ . '/../config/Database.php';

class ProfileHistoryService {

    // Nhãn tiếng Việt cho các trường của Người lao động
    const SEEKER_FIELD_LABELS = [
        'full_name' => 'Họ và tên',
        'date_of_birth' => 'Ngày sinh',
        'gender' => 'Giới tính',
        'email' => 'Email liên hệ',
        'phone_number' => 'Số điện thoại',
        'address' => 'Địa chỉ cư trú',
        'avatar_url' => 'Ảnh đại diện',
        'id_card_number' => 'Số CCCD / Định danh',
        'skills' => 'Kỹ năng chuyên môn',
        'skill_proofs' => 'Minh chứng kỹ năng / Chứng chỉ',
        'experience_years' => 'Số năm kinh nghiệm',
        'experience_summary' => 'Tóm tắt kinh nghiệm làm việc',
        'work_history' => 'Lịch sử công tác / Quá trình làm việc',
        'desired_position' => 'Vị trí mong muốn',
        'expected_salary' => 'Mức lương kỳ vọng',
        'preferred_employment_type' => 'Hình thức làm việc ưu tiên',
        'preferred_location' => 'Khu vực làm việc ưu tiên',
        'bio' => 'Giới thiệu bản thân',
        'education_level' => 'Trình độ học vấn'
    ];

    // Nhãn tiếng Việt cho các trường của Doanh nghiệp / Nhà tuyển dụng
    const EMPLOYER_FIELD_LABELS = [
        'employer_name' => 'Tên doanh nghiệp / Công ty',
        'employer_type' => 'Loại hình doanh nghiệp',
        'representative_name' => 'Người đại diện pháp luật',
        'business_license_number' => 'Mã số thuế / GPKD',
        'contact_email' => 'Email liên hệ công ty',
        'phone_number' => 'Số điện thoại công ty',
        'address' => 'Địa chỉ trụ sở chính',
        'avatar_url' => 'Logo công ty',
        'map_url' => 'Bản đồ vị trí (Google Maps)',
        'branches' => 'Cơ sở và Chi nhánh',
        'work_shifts' => 'Khung ca làm việc',
        'website_url' => 'Địa chỉ Website',
        'business_field' => 'Lĩnh vực kinh doanh',
        'verification_status' => 'Trạng thái xác minh pháp lý',
        'digital_signature_status' => 'Trạng thái chữ ký số'
    ];

    // Nhãn tiếng Việt cho các trường của Nhân viên / Quản trị viên
    const STAFF_FIELD_LABELS = [
        'full_name' => 'Họ và tên',
        'department' => 'Phòng ban công tác',
        'position' => 'Chức vụ',
        'phone_number' => 'Số điện thoại nội bộ',
        'avatar_url' => 'Ảnh đại diện'
    ];

    // Nhãn cho thông tin tài khoản chung
    const ACCOUNT_FIELD_LABELS = [
        'username' => 'Tên đăng nhập',
        'email' => 'Email tài khoản',
        'account_status' => 'Trạng thái tài khoản',
        'user_role_id' => 'Vai trò tài khoản'
    ];

    /**
     * Ghi nhận các trường thông tin bị thay đổi giữa dữ liệu cũ và dữ liệu mới
     *
     * @param string $targetType 'SEEKER' | 'EMPLOYER' | 'STAFF' | 'ACCOUNT'
     * @param int $targetId seeker_id, employer_id, staff_id hoặc account_id
     * @param int $targetAccountId account_id của chủ hồ sơ
     * @param array $oldData Dữ liệu trước khi sửa
     * @param array $newData Dữ liệu mới gửi lên
     * @param array|null $actor Thông tin người thực hiện [account_id, role_code, display_name] (mặc định lấy từ $_SESSION['user'])
     * @return int Số lượng trường đã ghi nhận thay đổi
     */
    public static function logChanges($targetType, $targetId, $targetAccountId, array $oldData, array $newData, $actor = null) {
        $db = Database::getConnection();
        if (!$db) return 0;

        if (!$actor && !empty($_SESSION['user'])) {
            $actor = $_SESSION['user'];
        }

        $actorAccountId = intval($actor['account_id'] ?? 0);
        $actorRole = $actor['role_code'] ?? 'GUEST';
        $actorName = $actor['display_name'] ?? ($actor['username'] ?? 'Người dùng');

        // Xác định loại thay đổi: Bản thân tự đổi hay Quản trị viên đổi
        $isAdminRole = in_array($actorRole, ['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        if ($isAdminRole && $actorAccountId !== intval($targetAccountId)) {
            $changeType = 'ADMIN_UPDATE';
            $changedByName = "Quản trị viên: {$actorName} ({$actorRole})";
        } elseif ($actorAccountId === intval($targetAccountId)) {
            $changeType = 'SELF_UPDATE';
            $changedByName = "Bản thân: {$actorName}";
        } else {
            $changeType = 'ADMIN_UPDATE';
            $changedByName = "{$actorName} ({$actorRole})";
        }

        if ($targetType === 'SEEKER') {
            $labels = self::SEEKER_FIELD_LABELS;
        } elseif ($targetType === 'EMPLOYER') {
            $labels = self::EMPLOYER_FIELD_LABELS;
        } elseif ($targetType === 'STAFF') {
            $labels = self::STAFF_FIELD_LABELS;
        } elseif ($targetType === 'ACCOUNT') {
            $labels = self::ACCOUNT_FIELD_LABELS;
        } else {
            $labels = array_merge(self::SEEKER_FIELD_LABELS, self::EMPLOYER_FIELD_LABELS, self::STAFF_FIELD_LABELS, self::ACCOUNT_FIELD_LABELS);
        }
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $changesCount = 0;

        foreach ($newData as $field => $newVal) {
            // Chỉ theo dõi các trường có trong danh sách định nghĩa
            if (!isset($labels[$field])) {
                continue;
            }

            $oldVal = $oldData[$field] ?? null;

            // Chuẩn hóa so sánh
            if (!self::isValueChanged($oldVal, $newVal, $field)) {
                continue;
            }

            // Định dạng chuỗi hiển thị dễ đọc cho người dùng
            $formattedOld = self::formatValueForDisplay($field, $oldVal);
            $formattedNew = self::formatValueForDisplay($field, $newVal);
            $fieldLabel = $labels[$field];

            $summary = "Cập nhật {$fieldLabel} từ '{$formattedOld}' thành '{$formattedNew}'";

            try {
                $stmt = $db->prepare("
                    INSERT INTO profile_change_logs (
                        target_type, target_id, target_account_id,
                        changed_by_account_id, changed_by_role, changed_by_name,
                        change_type, field_name, field_label,
                        old_value, new_value, change_summary,
                        ip_address, created_at
                    ) VALUES (
                        :ttype, :tid, :taid,
                        :caid, :crole, :cname,
                        :ctype, :fname, :flabel,
                        :oldv, :newv, :sum,
                        :ip, NOW()
                    )
                ");

                $stmt->execute([
                    ':ttype' => $targetType,
                    ':tid' => $targetId,
                    ':taid' => $targetAccountId,
                    ':caid' => $actorAccountId,
                    ':crole' => $actorRole,
                    ':cname' => $changedByName,
                    ':ctype' => $changeType,
                    ':fname' => $field,
                    ':flabel' => $fieldLabel,
                    ':oldv' => $formattedOld,
                    ':newv' => $formattedNew,
                    ':sum' => $summary,
                    ':ip' => $ip
                ]);

                $changesCount++;
            } catch (PDOException $e) {
                error_log("[ProfileHistoryService::logChanges Error] " . $e->getMessage());
            }
        }

        return $changesCount;
    }

    /**
     * So sánh 2 giá trị xem có thực sự thay đổi không
     */
    private static function isValueChanged($old, $new, $field) {
        // Chuẩn hóa null và chuỗi rỗng
        $normOld = is_null($old) ? '' : trim((string)$old);
        $normNew = is_null($new) ? '' : trim((string)$new);

        if ($normOld === $normNew) {
            return false;
        }

        // Với số tiền hoặc số năm
        if (in_array($field, ['expected_salary', 'experience_years'])) {
            $fOld = floatval($old ?? 0);
            $fNew = floatval($new ?? 0);
            return abs($fOld - $fNew) > 0.0001;
        }

        // Với JSON phức tạp (branches, work_shifts, work_history, skill_proofs)
        if (in_array($field, ['branches', 'work_shifts', 'work_history', 'skill_proofs'])) {
            $decOld = json_decode((string)$old, true);
            $decNew = json_decode((string)$new, true);
            if (is_array($decOld) && is_array($decNew)) {
                return json_encode($decOld) !== json_encode($decNew);
            }
        }

        return true;
    }

    /**
     * Định dạng giá trị hiển thị thân thiện với người đọc
     */
    private static function formatValueForDisplay($field, $val) {
        if ($val === null || $val === '') {
            return '(Trống)';
        }

        if ($field === 'expected_salary' && is_numeric($val) && $val > 0) {
            return number_format((float)$val, 0, ',', '.') . ' VNĐ';
        }

        if ($field === 'date_of_birth' && !empty($val) && $val !== '0000-00-00') {
            $ts = strtotime($val);
            return $ts ? date('d/m/Y', $ts) : $val;
        }

        if ($field === 'preferred_employment_type') {
            return formatPreferredEmploymentTypes($val);
        }

        if ($field === 'verification_status') {
            $map = ['pending' => 'Chờ thẩm định', 'verified' => 'Đã xác thực hợp pháp', 'failed' => 'Thẩm định không đạt'];
            return $map[$val] ?? $val;
        }

        if ($field === 'digital_signature_status') {
            $map = ['verified' => 'Đã tích hợp Chữ ký số', 'pending' => 'Chờ duyệt chữ ký số', 'expired' => 'Hết hạn chữ ký số', 'unregistered' => 'Chưa đăng ký chữ ký số'];
            return $map[$val] ?? $val;
        }

        // Xử lý JSON mảng ca làm việc
        if ($field === 'work_shifts') {
            $decoded = json_decode((string)$val, true);
            if (is_array($decoded)) {
                $shiftsStr = [];
                foreach ($decoded as $s) {
                    $name = $s['name'] ?? 'Ca';
                    $time = $s['time'] ?? '';
                    $shiftsStr[] = "{$name} ({$time})";
                }
                return !empty($shiftsStr) ? implode('; ', $shiftsStr) : '(Không có ca làm)';
            }
        }

        // Xử lý JSON mảng chi nhánh
        if ($field === 'branches') {
            $decoded = json_decode((string)$val, true);
            if (is_array($decoded)) {
                $branchesStr = [];
                foreach ($decoded as $b) {
                    $name = $b['name'] ?? 'Cơ sở';
                    $addr = $b['address'] ?? '';
                    $branchesStr[] = "{$name}: {$addr}";
                }
                return !empty($branchesStr) ? implode(' | ', $branchesStr) : '(Không có chi nhánh)';
            }
        }

        // Xử lý JSON lịch sử làm việc
        if ($field === 'work_history') {
            $decoded = json_decode((string)$val, true);
            if (is_array($decoded)) {
                $workStr = [];
                foreach ($decoded as $w) {
                    $c = $w['company_name'] ?? '';
                    $p = $w['position'] ?? '';
                    if ($c || $p) $workStr[] = "{$p} tại {$c}";
                }
                return !empty($workStr) ? implode('; ', $workStr) : '(Chưa có lịch sử làm việc)';
            }
        }

        // Xử lý JSON minh chứng kỹ năng
        if ($field === 'skill_proofs') {
            $decoded = json_decode((string)$val, true);
            if (is_array($decoded)) {
                $proofStr = [];
                foreach ($decoded as $p) {
                    $n = $p['name'] ?? '';
                    $iss = $p['issuer'] ?? '';
                    if ($n) $proofStr[] = "{$n}" . ($iss ? " ({$iss})" : "");
                }
                return !empty($proofStr) ? implode('; ', $proofStr) : '(Chưa có chứng chỉ)';
            }
        }

        return (string)$val;
    }

    /**
     * Lấy danh sách lịch sử thay đổi của một Người lao động hoặc Doanh nghiệp cụ thể
     */
    public static function getHistoryForTarget($targetType, $targetId, $limit = 50) {
        $db = Database::getConnection();
        if (!$db) return [];

        try {
            $stmt = $db->prepare("
                SELECT * FROM profile_change_logs
                WHERE target_type = :ttype AND target_id = :tid
                ORDER BY created_at DESC, log_id DESC
                LIMIT :lim
            ");
            $stmt->bindValue(':ttype', $targetType, PDO::PARAM_STR);
            $stmt->bindValue(':tid', intval($targetId), PDO::PARAM_INT);
            $stmt->bindValue(':lim', intval($limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("[ProfileHistoryService::getHistoryForTarget Error] " . $e->getMessage());
            return [];
        }
    }

    /**
     * Lấy danh sách lịch sử thay đổi theo account_id của người dùng
     */
    public static function getHistoryForAccount($accountId, $limit = 50) {
        $db = Database::getConnection();
        if (!$db) return [];

        try {
            $stmt = $db->prepare("
                SELECT * FROM profile_change_logs
                WHERE target_account_id = :aid
                ORDER BY created_at DESC, log_id DESC
                LIMIT :lim
            ");
            $stmt->bindValue(':aid', intval($accountId), PDO::PARAM_INT);
            $stmt->bindValue(':lim', intval($limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("[ProfileHistoryService::getHistoryForAccount Error] " . $e->getMessage());
            return [];
        }
    }

    /**
     * Lấy danh sách toàn bộ lịch sử hệ thống (Dành cho Admin) có hỗ trợ phân trang và lọc
     */
    public static function getAllHistory($page = 1, $limit = 20, $filters = []) {
        $db = Database::getConnection();
        if (!$db) return ['data' => [], 'total' => 0, 'pages' => 1];

        $page = max(1, intval($page));
        $limit = max(1, min(100, intval($limit)));
        $offset = ($page - 1) * $limit;

        $where = [];
        $params = [];

        if (!empty($filters['target_type'])) {
            $where[] = "l.target_type = :target_type";
            $params[':target_type'] = $filters['target_type'];
        }

        if (!empty($filters['change_type'])) {
            $where[] = "l.change_type = :change_type";
            $params[':change_type'] = $filters['change_type'];
        }

        if (!empty($filters['search'])) {
            $search = '%' . trim($filters['search']) . '%';
            $where[] = "(l.changed_by_name LIKE :s1 OR l.field_label LIKE :s2 OR l.change_summary LIKE :s3 OR a.username LIKE :s4 OR actor.username LIKE :s5 OR us.full_name LIKE :s6 OR ue.employer_name LIKE :s7 OR ust.full_name LIKE :s8)";
            $params[':s1'] = $search;
            $params[':s2'] = $search;
            $params[':s3'] = $search;
            $params[':s4'] = $search;
            $params[':s5'] = $search;
            $params[':s6'] = $search;
            $params[':s7'] = $search;
            $params[':s8'] = $search;
        }

        $whereSql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

        try {
            // Đếm tổng số bản ghi (bỏ 5 LEFT JOIN không cần thiết khi không có từ khóa tìm kiếm)
            if (empty($filters['search'])) {
                $countStmt = $db->prepare("SELECT COUNT(*) FROM profile_change_logs l {$whereSql}");
            } else {
                $countStmt = $db->prepare("
                    SELECT COUNT(*) FROM profile_change_logs l
                    LEFT JOIN user_accounts a ON l.target_account_id = a.account_id
                    LEFT JOIN user_accounts actor ON l.changed_by_account_id = actor.account_id
                    LEFT JOIN user_seekers us ON l.target_type = 'SEEKER' AND us.seeker_id = l.target_id
                    LEFT JOIN user_employers ue ON l.target_type = 'EMPLOYER' AND ue.employer_id = l.target_id
                    LEFT JOIN user_staffs ust ON l.target_type = 'STAFF' AND ust.staff_id = l.target_id
                    {$whereSql}
                ");
            }
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $sort = $filters['sort'] ?? 'newest';
            switch ($sort) {
                case 'oldest':
                    $orderBySql = "ORDER BY l.created_at ASC, l.log_id ASC";
                    break;
                case 'target_asc':
                    $orderBySql = "ORDER BY target_display_name ASC, l.log_id DESC";
                    break;
                case 'field_asc':
                    $orderBySql = "ORDER BY l.field_label ASC, l.log_id DESC";
                    break;
                case 'newest':
                default:
                    $orderBySql = "ORDER BY l.created_at DESC, l.log_id DESC";
                    break;
            }

            // Lấy dữ liệu phân trang kèm thông tin chủ tài khoản & tài khoản người thực hiện
            $sql = "
                SELECT l.*, a.username as target_username, a.email as target_email,
                       actor.username as actor_username, actor.email as actor_email,
                       actor_role.role_name as actor_role_name,
                       COALESCE(us.full_name, ue.employer_name, ust.full_name, a.username, '') as target_display_name
                FROM profile_change_logs l
                LEFT JOIN user_accounts a ON l.target_account_id = a.account_id
                LEFT JOIN user_accounts actor ON l.changed_by_account_id = actor.account_id
                LEFT JOIN user_roles actor_role ON actor.user_role_id = actor_role.user_role_id
                LEFT JOIN user_seekers us ON l.target_type = 'SEEKER' AND us.seeker_id = l.target_id
                LEFT JOIN user_employers ue ON l.target_type = 'EMPLOYER' AND ue.employer_id = l.target_id
                LEFT JOIN user_staffs ust ON l.target_type = 'STAFF' AND ust.staff_id = l.target_id
                {$whereSql}
                {$orderBySql}
                LIMIT :limit OFFSET :offset
            ";

            $stmt = $db->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'data' => $data,
                'total' => $total,
                'pages' => ceil($total / $limit),
                'current_page' => $page,
                'limit' => $limit
            ];
        } catch (PDOException $e) {
            error_log("[ProfileHistoryService::getAllHistory Error] " . $e->getMessage());
            return ['data' => [], 'total' => 0, 'pages' => 1];
        }
    }

    /**
     * Helper render bảng lịch sử thay đổi dùng chung cho giao diện Người lao động / Doanh nghiệp
     */
    public static function renderHistoryTableHtml($logs, $emptyMessage = 'Chưa có lịch sử thay đổi thông tin nào.') {
        if (empty($logs)) {
            return "
                <div style='text-align: center; padding: 2.5rem 1rem; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 12px; color: #64748b;'>
                    <div style='font-size: 2rem; margin-bottom: 0.5rem;'>📋</div>
                    <div style='font-weight: 700; color: #334155; font-size: 1rem;'>{$emptyMessage}</div>
                    <div style='font-size: 0.85rem; margin-top: 0.25rem;'>Mọi cập nhật thông tin cá nhân hoặc do Quản trị viên thay đổi sẽ được lưu vết chi tiết tại đây.</div>
                </div>
            ";
        }

        $html = "
        <div class='table-responsive' style='overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 10px; background: #ffffff;'>
            <table class='table' data-no-sticky='1' style='width: 100%; margin: 0; border-collapse: collapse; font-size: 0.84rem; table-layout: fixed;'>
                <colgroup>
                    <col style='width: 106px;'>
                    <col style='width: 132px;'>
                    <col style='width: 26%;'>
                    <col style='width: 26%;'>
                    <col style='width: 148px;'>
                </colgroup>
                <thead>
                    <tr style='background: #f8fafc; border-bottom: 1.5px solid #e2e8f0; color: #334155; text-align: left;'>
                        <th style='padding: 0.65rem 0.7rem; font-size: 0.76rem; font-weight: 700;'>Thời gian</th>
                        <th style='padding: 0.65rem 0.7rem; font-size: 0.76rem; font-weight: 700;'>Trường thay đổi</th>
                        <th style='padding: 0.65rem 0.7rem; font-size: 0.76rem; font-weight: 700;'>Nội dung cũ</th>
                        <th style='padding: 0.65rem 0.7rem; font-size: 0.76rem; font-weight: 700;'>Nội dung mới</th>
                        <th style='padding: 0.65rem 0.7rem; font-size: 0.76rem; font-weight: 700;'>Người thực hiện</th>
                    </tr>
                </thead>
                <tbody>
        ";

        foreach ($logs as $log) {
            $ts = strtotime($log['created_at']);
            $datePart = $ts ? date('d/m/Y', $ts) : '';
            $timePart = $ts ? date('H:i:s', $ts) : '';
            $fieldLabel = htmlspecialchars($log['field_label'] ?? $log['field_name']);
            $oldVal = htmlspecialchars($log['old_value'] ?? '');
            $newVal = htmlspecialchars($log['new_value'] ?? '');
            $actor = htmlspecialchars($log['changed_by_name'] ?? '');
            $isSelf = ($log['change_type'] === 'SELF_UPDATE');

            $badgeActor = $isSelf
                ? "<span style='display: inline-block; padding: 0.22rem 0.5rem; background: #e0f2fe; color: #0369a1; border-radius: 6px; font-weight: 700; font-size: 0.75rem; line-height: 1.35; overflow-wrap: break-word;'>{$actor}</span>"
                : "<span style='display: inline-block; padding: 0.22rem 0.5rem; background: #fef3c7; color: #92400e; border-radius: 6px; font-weight: 700; font-size: 0.75rem; line-height: 1.35; overflow-wrap: break-word;'>{$actor}</span>";

            $oldBadge = $oldVal !== ''
                ? "<span style='display: inline-block; max-width: 100%; background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; padding: 0.22rem 0.48rem; border-radius: 6px; font-size: 0.79rem; line-height: 1.4; overflow-wrap: anywhere; box-sizing: border-box;'>{$oldVal}</span>"
                : "<span style='color: #94a3b8; font-size: 0.78rem;'>Trống</span>";

            $newBadge = $newVal !== ''
                ? "<span style='display: inline-block; max-width: 100%; background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; padding: 0.22rem 0.48rem; border-radius: 6px; font-size: 0.79rem; font-weight: 600; line-height: 1.4; overflow-wrap: anywhere; box-sizing: border-box;'>{$newVal}</span>"
                : "<span style='color: #94a3b8; font-size: 0.78rem;'>Trống</span>";

            $html .= "
                <tr style='border-bottom: 1px solid #f1f5f9; transition: background 0.15s;' onmouseover=\"this.style.background='#f8fafc'\" onmouseout=\"this.style.background='transparent'\">
                    <td style='padding: 0.65rem 0.7rem; vertical-align: top; color: #475569;'>
                        <div style='font-weight: 700; font-size: 0.8rem; color: #0f172a;'>{$datePart}</div>
                        <div style='font-size: 0.74rem; color: #64748b; margin-top: 2px;'>{$timePart}</div>
                    </td>
                    <td style='padding: 0.65rem 0.7rem; vertical-align: top; overflow-wrap: break-word;'>
                        <span style='font-weight: 700; color: #0f172a; font-size: 0.82rem; line-height: 1.35;'>{$fieldLabel}</span>
                    </td>
                    <td style='padding: 0.65rem 0.7rem; vertical-align: top;'>
                        {$oldBadge}
                    </td>
                    <td style='padding: 0.65rem 0.7rem; vertical-align: top;'>
                        {$newBadge}
                    </td>
                    <td style='padding: 0.65rem 0.7rem; vertical-align: top;'>
                        {$badgeActor}
                    </td>
                </tr>
            ";
        }

        $html .= "
                </tbody>
            </table>
        </div>
        ";

        return $html;
    }
}
