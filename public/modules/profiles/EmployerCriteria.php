<?php
// models/EmployerCriteria.php - Quản lý cấu hình tiêu chí tương thích riêng cho từng Nhà tuyển dụng

require_once __DIR__ . '/../../../config/Database.php';

class EmployerCriteria {

    private static $employerCache = [];
    private static $activeConfigCache = [];

    public static function clearCache($employerId = null) {
        if ($employerId === null) {
            self::$employerCache = [];
            self::$activeConfigCache = [];
        } else {
            $eid = intval($employerId);
            unset(self::$employerCache[$eid], self::$activeConfigCache[$eid]);
        }
    }

    /**
     * Danh sách tiêu chí mặc định ban đầu của hệ thống
     */
    public static function getDefaultCriteriaList() {
        return [
            [
                'key' => 'skills',
                'name' => 'Kỹ năng chuyên môn và Vị trí ứng tuyển',
                'desc' => 'Đối chiếu kỹ năng, chuyên môn và chức danh công việc',
                'is_custom' => 0,
                'order' => 1
            ],
            [
                'key' => 'experience',
                'name' => 'Số năm kinh nghiệm làm việc',
                'desc' => 'Đối soát số năm kinh nghiệm thực tế với yêu cầu của tin tuyển dụng',
                'is_custom' => 0,
                'order' => 2
            ],
            [
                'key' => 'age',
                'name' => 'Độ tuổi phù hợp yêu cầu',
                'desc' => 'Nằm trong khung độ tuổi tuyển dụng của doanh nghiệp',
                'is_custom' => 0,
                'order' => 3
            ],
            [
                'key' => 'gender',
                'name' => 'Giới tính theo yêu cầu',
                'desc' => 'Khớp đúng yêu cầu giới tính theo đặc thù công việc',
                'is_custom' => 0,
                'order' => 4
            ],
            [
                'key' => 'education',
                'name' => 'Trình độ học vấn và Bằng cấp',
                'desc' => 'Đạt chuẩn cấp học vấn tối thiểu doanh nghiệp đề ra',
                'is_custom' => 0,
                'order' => 5
            ],
            [
                'key' => 'location',
                'name' => 'Địa điểm làm việc và Khoảng cách gần',
                'desc' => 'Thuận tiện di chuyển, gần nơi làm việc của doanh nghiệp',
                'is_custom' => 0,
                'order' => 6
            ],
            [
                'key' => 'employment',
                'name' => 'Hình thức làm việc và Thu nhập kỳ vọng',
                'desc' => 'Khớp hình thức toàn thời gian / bán thời gian và mức lương',
                'is_custom' => 0,
                'order' => 7
            ],
            [
                'key' => 'shifts',
                'name' => 'Sẵn sàng làm việc xoay ca / Tăng ca',
                'desc' => 'Linh hoạt thời gian, sẵn sàng tăng ca khi có nhu cầu',
                'is_custom' => 0,
                'order' => 8
            ],
            [
                'key' => 'vehicle',
                'name' => 'Có phương tiện đi lại cá nhân (Xe máy)',
                'desc' => 'Chủ động phương tiện di chuyển phục vụ công việc',
                'is_custom' => 0,
                'order' => 9
            ],
            [
                'key' => 'communication',
                'name' => 'Kỹ năng giao tiếp và Thái độ làm việc',
                'desc' => 'Nhanh nhẹn, nhiệt tình, trung thực, có tinh thần trách nhiệm',
                'is_custom' => 0,
                'order' => 10
            ],
            [
                'key' => 'office_it',
                'name' => 'Tin học văn phòng cơ bản',
                'desc' => 'Biết sử dụng máy tính, Word, Excel cơ bản',
                'is_custom' => 0,
                'order' => 11
            ],
        ];
    }

    /**
     * Khởi tạo bộ tiêu chí mặc định riêng cho một nhà tuyển dụng (1 câu multi-row INSERT thay vì 11 round-trip)
     */
    public static function seedDefaults($employerId) {
        $db = Database::getConnection();
        if (!$db || empty($employerId)) return false;

        try {
            $defaults = self::getDefaultCriteriaList();
            if (empty($defaults)) return true;

            $placeholders = [];
            $params = [];
            foreach ($defaults as $i => $d) {
                $placeholders[] = "(:eid{$i}, :key{$i}, :name{$i}, :desc{$i}, 1, :custom{$i}, :order{$i}, NOW())";
                $params[":eid{$i}"]    = intval($employerId);
                $params[":key{$i}"]    = $d['key'];
                $params[":name{$i}"]   = $d['name'];
                $params[":desc{$i}"]   = $d['desc'];
                $params[":custom{$i}"] = $d['is_custom'];
                $params[":order{$i}"]  = $d['order'];
            }

            $sql = "
                INSERT INTO employer_matching_criteria
                (employer_id, criteria_key, criteria_name, criteria_desc, is_active, is_custom, display_order, created_at)
                VALUES " . implode(', ', $placeholders);
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return true;
        } catch (Throwable $e) {
            error_log("[EmployerCriteria::seedDefaults Error] " . $e->getMessage());
            return false;
        }
    }

    /**
     * Nạp hàng loạt cấu hình tiêu chí cho nhiều nhà tuyển dụng chỉ bằng 1 câu SQL (triệt tiêu N+1 trên trang Tìm việc / Dashboard NLĐ)
     */
    public static function primeForEmployers(array $employerIds) {
        $ids = [];
        foreach ($employerIds as $rawId) {
            $eid = intval($rawId);
            if ($eid > 0 && !isset(self::$activeConfigCache[$eid]) && !isset(self::$employerCache[$eid])) {
                $ids[$eid] = $eid;
            }
        }
        if (empty($ids)) return;

        $db = Database::getConnection();
        if (!$db) return;

        try {
            $idList = array_values($ids);
            $in = implode(',', $idList);
            $rows = $db->query("
                SELECT * FROM employer_matching_criteria
                WHERE employer_id IN ({$in})
                ORDER BY employer_id ASC, display_order ASC, criteria_id ASC
            ")->fetchAll(PDO::FETCH_ASSOC);

            $grouped = [];
            foreach ($idList as $eid) {
                $grouped[$eid] = [];
            }
            foreach ($rows as $row) {
                $eid = intval($row['employer_id']);
                $grouped[$eid][] = $row;
            }

            $defaultActiveKeys = array_column(self::getDefaultCriteriaList(), 'key');
            foreach ($grouped as $eid => $list) {
                if (empty($list)) {
                    // Nhà tuyển dụng chưa tùy chỉnh -> dùng cấu hình mặc định trong bộ nhớ (không phát sinh INSERT khi chỉ đọc matching)
                    self::$activeConfigCache[$eid] = [
                        'active_keys'   => $defaultActiveKeys,
                        'inactive_keys' => [],
                        'active_custom' => [],
                        'all'           => []
                    ];
                } else {
                    self::$employerCache[$eid] = $list;
                    self::$activeConfigCache[$eid] = self::buildActiveConfigFromList($list);
                }
            }
        } catch (Throwable $e) {
            error_log("[EmployerCriteria::primeForEmployers Error] " . $e->getMessage());
        }
    }

    private static function buildActiveConfigFromList(array $all) {
        $activeKeys = [];
        $inactiveKeys = [];
        $activeCustom = [];

        foreach ($all as $item) {
            $isActive = !empty($item['is_active']);
            $key = $item['criteria_key'] ?? '';
            $isCustom = !empty($item['is_custom']);

            if ($key) {
                if ($isActive) {
                    $activeKeys[] = $key;
                } else {
                    $inactiveKeys[] = $key;
                }
            } else if ($isCustom && $isActive) {
                $activeCustom[] = [
                    'id'   => $item['criteria_id'],
                    'name' => $item['criteria_name'],
                    'desc' => $item['criteria_desc'] ?? ''
                ];
            }
        }

        return [
            'active_keys'   => $activeKeys,
            'inactive_keys' => $inactiveKeys,
            'active_custom' => $activeCustom,
            'all'           => $all
        ];
    }

    /**
     * Lấy toàn bộ danh sách tiêu chí của 1 nhà tuyển dụng
     */
    public static function getByEmployer($employerId) {
        $eid = intval($employerId);
        if ($eid <= 0) return [];
        if (isset(self::$employerCache[$eid])) {
            return self::$employerCache[$eid];
        }

        $db = Database::getConnection();
        if (!$db) return [];

        try {
            $stmt = $db->prepare("
                SELECT * FROM employer_matching_criteria
                WHERE employer_id = :eid
                ORDER BY display_order ASC, criteria_id ASC
            ");
            $stmt->execute([':eid' => $eid]);
            $list = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Nếu nhà tuyển dụng chưa có bộ tiêu chí riêng -> tự động khởi tạo bộ mặc định
            if (empty($list)) {
                self::seedDefaults($eid);
                $stmt->execute([':eid' => $eid]);
                $list = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }

            self::$employerCache[$eid] = $list;
            return $list;
        } catch (Throwable $e) {
            error_log("[EmployerCriteria::getByEmployer Error] " . $e->getMessage());
            return [];
        }
    }

    /**
     * Bật / Tắt (chọn hoặc bỏ chọn lọc) 1 tiêu chí
     */
    public static function toggle($criteriaId, $employerId, $isActive) {
        self::clearCache($employerId);
        $db = Database::getConnection();
        if (!$db) return false;

        try {
            $stmt = $db->prepare("
                UPDATE employer_matching_criteria
                SET is_active = :act, updated_at = NOW()
                WHERE criteria_id = :cid AND employer_id = :eid
            ");
            return $stmt->execute([
                ':act' => $isActive ? 1 : 0,
                ':cid' => $criteriaId,
                ':eid' => $employerId
            ]);
        } catch (Throwable $e) {
            error_log("[EmployerCriteria::toggle Error] " . $e->getMessage());
            return false;
        }
    }

    /**
     * Thêm tiêu chí mới riêng cho nhà tuyển dụng
     */
    public static function add($employerId, $name, $desc = '') {
        self::clearCache($employerId);
        $db = Database::getConnection();
        if (!$db || empty($name)) return false;

        try {
            // Lấy thứ tự lớn nhất hiện tại
            $stmtMax = $db->prepare("SELECT MAX(display_order) as max_ord FROM employer_matching_criteria WHERE employer_id = :eid");
            $stmtMax->execute([':eid' => $employerId]);
            $row = $stmtMax->fetch(PDO::FETCH_ASSOC);
            $nextOrder = intval($row['max_ord'] ?? 0) + 1;

            $stmt = $db->prepare("
                INSERT INTO employer_matching_criteria
                (employer_id, criteria_key, criteria_name, criteria_desc, is_active, is_custom, display_order, created_at)
                VALUES (:eid, NULL, :name, :desc, 1, 1, :order, NOW())
            ");
            $ok = $stmt->execute([
                ':eid'   => $employerId,
                ':name'  => trim($name),
                ':desc'  => trim($desc),
                ':order' => $nextOrder
            ]);

            return $ok ? $db->lastInsertId() : false;
        } catch (Throwable $e) {
            error_log("[EmployerCriteria::add Error] " . $e->getMessage());
            return false;
        }
    }

    /**
     * Xóa 1 tiêu chí của nhà tuyển dụng
     */
    public static function delete($criteriaId, $employerId) {
        self::clearCache($employerId);
        $db = Database::getConnection();
        if (!$db) return false;

        try {
            $stmt = $db->prepare("
                DELETE FROM employer_matching_criteria
                WHERE criteria_id = :cid AND employer_id = :eid
            ");
            return $stmt->execute([
                ':cid' => $criteriaId,
                ':eid' => $employerId
            ]);
        } catch (Throwable $e) {
            error_log("[EmployerCriteria::delete Error] " . $e->getMessage());
            return false;
        }
    }

    /**
     * Khôi phục toàn bộ tiêu chí về mặc định
     */
    public static function resetDefaults($employerId) {
        self::clearCache($employerId);
        $db = Database::getConnection();
        if (!$db) return false;

        try {
            $stmtDel = $db->prepare("DELETE FROM employer_matching_criteria WHERE employer_id = :eid");
            $stmtDel->execute([':eid' => $employerId]);
            return self::seedDefaults($employerId);
        } catch (Throwable $e) {
            error_log("[EmployerCriteria::resetDefaults Error] " . $e->getMessage());
            return false;
        }
    }

    /**
     * Lấy cấu hình các tiêu chí đang active và custom của nhà tuyển dụng để truyền vào AI Matching
     */
    public static function getActiveConfig($employerId) {
        $eid = intval($employerId);
        if ($eid <= 0) {
            return ['active_keys' => [], 'inactive_keys' => [], 'active_custom' => [], 'all' => []];
        }
        if (isset(self::$activeConfigCache[$eid])) {
            return self::$activeConfigCache[$eid];
        }

        $all = self::getByEmployer($eid);
        $cfg = self::buildActiveConfigFromList($all);
        self::$activeConfigCache[$eid] = $cfg;
        return $cfg;
    }
}
