<?php
// models/ReviewCriteria.php - Quản lý tiêu chí đánh giá review_criteria (100% CSDL)

require_once __DIR__ . '/../../../config/Database.php';

class ReviewCriteria {

    public static function all() {
        $db = Database::getConnection();
        if (!$db) return [];

        try {
            return $db->query("
                SELECT rc.*,
                       (SELECT COUNT(*) FROM reviews r WHERE r.criteria_id = rc.criteria_id) AS usage_count
                FROM review_criteria rc
                ORDER BY rc.target_type ASC, rc.display_order ASC, rc.criteria_id ASC
            ")->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("[ReviewCriteria::all Error] " . $e->getMessage());
            return [];
        }
    }

    public static function findById($id) {
        $db = Database::getConnection();
        if (!$db) return null;

        try {
            $stmt = $db->prepare("SELECT * FROM review_criteria WHERE criteria_id = :id");
            $stmt->execute([':id' => intval($id)]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            error_log("[ReviewCriteria::findById Error] " . $e->getMessage());
            return null;
        }
    }

    public static function getByTargetType($targetType) {
        $db = Database::getConnection();
        if (!$db) return [];

        try {
            $stmt = $db->prepare("SELECT * FROM review_criteria WHERE target_type = :target ORDER BY display_order ASC, criteria_id ASC");
            $stmt->execute([':target' => $targetType]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("[ReviewCriteria::getByTargetType Error] " . $e->getMessage());
            return [];
        }
    }

    public static function getNextDisplayOrder($targetType) {
        $db = Database::getConnection();
        if (!$db) return 1;

        try {
            $stmt = $db->prepare("SELECT COALESCE(MAX(display_order), 0) + 1 FROM review_criteria WHERE target_type = :target");
            $stmt->execute([':target' => $targetType]);
            return max(1, (int)$stmt->fetchColumn());
        } catch (PDOException $e) {
            return 1;
        }
    }

    public static function existsName($targetType, $criteriaName, $excludeId = 0) {
        $db = Database::getConnection();
        if (!$db) return false;

        try {
            $sql = "SELECT COUNT(*) FROM review_criteria WHERE target_type = :target AND LOWER(TRIM(criteria_name)) = LOWER(TRIM(:name))";
            $params = [':target' => $targetType, ':name' => $criteriaName];
            if ($excludeId > 0) {
                $sql .= " AND criteria_id != :eid";
                $params[':eid'] = intval($excludeId);
            }
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return ((int)$stmt->fetchColumn()) > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    public static function create($data) {
        $db = Database::getConnection();
        if (!$db) return false;

        $targetType = in_array($data['target_type'] ?? '', ['employer', 'candidate'], true)
            ? $data['target_type']
            : 'employer';
        $criteriaName = trim((string)($data['criteria_name'] ?? ''));
        $displayOrder = isset($data['display_order']) && intval($data['display_order']) > 0
            ? intval($data['display_order'])
            : self::getNextDisplayOrder($targetType);

        if ($criteriaName === '') return false;

        try {
            $stmt = $db->prepare("
                INSERT INTO review_criteria (target_type, criteria_name, display_order, created_at)
                VALUES (:target, :name, :ord, NOW())
            ");
            $stmt->execute([
                ':target' => $targetType,
                ':name'   => $criteriaName,
                ':ord'    => $displayOrder
            ]);
            return $db->lastInsertId();
        } catch (PDOException $e) {
            error_log("[ReviewCriteria::create Error] " . $e->getMessage());
            return false;
        }
    }

    public static function update($id, $data) {
        $db = Database::getConnection();
        if (!$db) return false;

        $targetType = in_array($data['target_type'] ?? '', ['employer', 'candidate'], true)
            ? $data['target_type']
            : 'employer';
        $criteriaName = trim((string)($data['criteria_name'] ?? ''));
        $displayOrder = max(1, intval($data['display_order'] ?? 1));

        if ($criteriaName === '') return false;

        try {
            $stmt = $db->prepare("
                UPDATE review_criteria
                SET target_type = :target,
                    criteria_name = :name,
                    display_order = :ord
                WHERE criteria_id = :id
            ");
            return $stmt->execute([
                ':target' => $targetType,
                ':name'   => $criteriaName,
                ':ord'    => $displayOrder,
                ':id'     => intval($id)
            ]);
        } catch (PDOException $e) {
            error_log("[ReviewCriteria::update Error] " . $e->getMessage());
            return false;
        }
    }

    public static function delete($id) {
        $db = Database::getConnection();
        if (!$db) return false;

        try {
            $stmt = $db->prepare("DELETE FROM review_criteria WHERE criteria_id = :id");
            return $stmt->execute([':id' => intval($id)]);
        } catch (PDOException $e) {
            error_log("[ReviewCriteria::delete Error] " . $e->getMessage());
            return false;
        }
    }
}
