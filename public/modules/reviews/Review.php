<?php
// models/Review.php - Quản lý đánh giá reviews (100% CSDL)

require_once __DIR__ . '/../../../config/Database.php';

class Review {

    public static function getByEmployer($employerId) {
        $db = Database::getConnection();
        if (!$db) return [];

        try {
            $stmt = $db->prepare("
                SELECT r.*, s.full_name as seeker_name, s.avatar_url as seeker_avatar, c.criteria_name 
                FROM reviews r
                JOIN user_seekers s ON r.seeker_id = s.seeker_id
                LEFT JOIN review_criteria c ON r.criteria_id = c.criteria_id
                WHERE r.employer_id = :eid AND r.approval_status = 'approved'
                ORDER BY r.created_at DESC
            ");
            $stmt->execute([':eid' => $employerId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("[Review::getByEmployer Error] " . $e->getMessage());
            return [];
        }
    }

    public static function getBySeeker($seekerId) {
        $db = Database::getConnection();
        if (!$db) return [];

        try {
            $stmt = $db->prepare("
                SELECT r_ext.*, e.employer_name, e.avatar_url as employer_avatar, c.criteria_name,
                       COALESCE(jp.job_post_id, r_ext.job_post_id) AS resolved_job_post_id,
                       jp.job_title, jp.salary_amount, jp.employment_type,
                       jp.workplace_address, jp.work_shift, jp.application_deadline,
                       jr.applied_at, jr.onboarding_details, jr.status_updated_at
                FROM (
                    SELECT r.*,
                           COALESCE(
                               r.request_id,
                               (
                                   SELECT jr2.request_id
                                   FROM job_requests jr2
                                   JOIN job_posts jp2 ON jr2.job_post_id = jp2.job_post_id
                                   WHERE jr2.seeker_id = r.seeker_id
                                     AND jp2.employer_id = r.employer_id
                                     AND jr2.request_status = 'accepted'
                                     AND COALESCE(jr2.seeker_decision, 'confirmed') != 'declined'
                                     AND jp2.employment_type IN ('part_time', 'temporary', 'seasonal')
                                   ORDER BY jr2.applied_at DESC
                                   LIMIT 1
                               )
                           ) AS resolved_request_id
                    FROM reviews r
                    WHERE r.seeker_id = :sid AND r.approval_status = 'approved'
                ) r_ext
                JOIN user_employers e ON r_ext.employer_id = e.employer_id
                LEFT JOIN review_criteria c ON r_ext.criteria_id = c.criteria_id
                LEFT JOIN job_requests jr ON jr.request_id = r_ext.resolved_request_id
                LEFT JOIN job_posts jp ON jp.job_post_id = COALESCE(r_ext.job_post_id, jr.job_post_id)
                ORDER BY r_ext.created_at DESC
            ");
            $stmt->execute([':sid' => $seekerId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("[Review::getBySeeker Error] " . $e->getMessage());
            return [];
        }
    }

    /**
     * Lấy danh sách ca làm việc Part-time và Thời vụ mà Người lao động đã trúng tuyển / nhận việc
     * Tính năng đánh giá 2 chiều chỉ dành riêng cho nhóm công việc này
     */
    public static function getEligibleShiftsForSeeker($seekerId) {
        $db = Database::getConnection();
        if (!$db) return [];

        try {
            $stmt = $db->prepare("
                SELECT r.request_id, r.applied_at, r.request_status,
                       p.job_post_id, p.job_title, p.employment_type, p.work_shift, p.workplace_address,
                       e.employer_id, e.employer_name, e.avatar_url
                FROM job_requests r
                JOIN job_posts p ON r.job_post_id = p.job_post_id
                JOIN user_employers e ON p.employer_id = e.employer_id
                WHERE r.seeker_id = :sid 
                  AND r.request_status = 'accepted'
                  AND COALESCE(r.seeker_decision, 'confirmed') = 'confirmed'
                  AND p.employment_type IN ('part_time', 'temporary', 'seasonal')
                ORDER BY r.applied_at DESC
            ");
            $stmt->execute([':sid' => $seekerId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("[Review::getEligibleShiftsForSeeker Error] " . $e->getMessage());
            return [];
        }
    }

    /**
     * Lấy danh sách nhân sự Part-time và Thời vụ mà Doanh nghiệp đã nhận việc vào các ca làm
     * Dùng cho NTD đánh giá người lao động sau ca
     */
    public static function getEligibleShiftsForEmployer($employerId) {
        $db = Database::getConnection();
        if (!$db) return [];

        try {
            $stmt = $db->prepare("
                SELECT r.request_id, r.applied_at, r.request_status,
                       p.job_post_id, p.job_title, p.employment_type, p.work_shift,
                       s.seeker_id, s.full_name, s.phone_number, s.avatar_url
                FROM job_requests r
                JOIN job_posts p ON r.job_post_id = p.job_post_id
                JOIN user_seekers s ON r.seeker_id = s.seeker_id
                WHERE p.employer_id = :eid 
                  AND r.request_status = 'accepted'
                  AND COALESCE(r.seeker_decision, 'confirmed') = 'confirmed'
                  AND p.employment_type IN ('part_time', 'temporary', 'seasonal')
                ORDER BY r.applied_at DESC
            ");
            $stmt->execute([':eid' => $employerId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("[Review::getEligibleShiftsForEmployer Error] " . $e->getMessage());
            return [];
        }
    }

    public static function all() {
        $db = Database::getConnection();
        if (!$db) return [];

        try {
            return $db->query("
                SELECT r.*, e.employer_name, s.full_name as seeker_name, c.criteria_name 
                FROM reviews r
                JOIN user_employers e ON r.employer_id = e.employer_id
                JOIN user_seekers s ON r.seeker_id = s.seeker_id
                LEFT JOIN review_criteria c ON r.criteria_id = c.criteria_id
                ORDER BY r.review_id DESC
            ")->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("[Review::all Error] " . $e->getMessage());
            return [];
        }
    }

    public static function create($data) {
        $db = Database::getConnection();
        if (!$db) return false;

        try {
            $stmt = $db->prepare("
                INSERT INTO reviews (
                    review_type, reviewer_account_id, employer_id, seeker_id, request_id, job_post_id, criteria_id, 
                    overall_rating, review_content, is_anonymous, approval_status, created_at
                ) VALUES (
                    :type, :reviewer, :eid, :sid, :req_id, :job_id, :crit, :rating, :content, :anon, 'approved', NOW()
                )
            ");
            return $stmt->execute([
                ':type' => $data['review_type'],
                ':reviewer' => $data['reviewer_account_id'],
                ':eid' => $data['employer_id'],
                ':sid' => $data['seeker_id'],
                ':req_id' => !empty($data['request_id']) ? intval($data['request_id']) : null,
                ':job_id' => !empty($data['job_post_id']) ? intval($data['job_post_id']) : null,
                ':crit' => $data['criteria_id'],
                ':rating' => $data['overall_rating'],
                ':content' => $data['review_content'],
                ':anon' => $data['is_anonymous'] ?? 0
            ]);
        } catch (PDOException $e) {
            error_log("[Review::create Error] " . $e->getMessage());
            return false;
        }
    }

    public static function moderate($reviewId, $status) {
        $db = Database::getConnection();
        if (!$db) return false;

        try {
            $stmt = $db->prepare("UPDATE reviews SET approval_status = :status WHERE review_id = :id");
            return $stmt->execute([':id' => $reviewId, ':status' => $status]);
        } catch (PDOException $e) {
            error_log("[Review::moderate Error] " . $e->getMessage());
            return false;
        }
    }

    public static function updateStatus($reviewId, $status) {
        return self::moderate($reviewId, $status);
    }

    public static function delete($reviewId) {
        $db = Database::getConnection();
        if (!$db) return false;

        try {
            $stmt = $db->prepare("DELETE FROM reviews WHERE review_id = :id");
            return $stmt->execute([':id' => $reviewId]);
        } catch (PDOException $e) {
            error_log("[Review::delete Error] " . $e->getMessage());
            return false;
        }
    }
}
