<?php
// models/UserSeeker.php - Quản lý thông tin người lao động user_seekers (100% CSDL)

require_once __DIR__ . '/../../../config/Database.php';

class UserSeeker {

    private static $accountCache = [];
    private static $idCache = [];

    public static function clearCache() {
        self::$accountCache = [];
        self::$idCache = [];
    }

    public static function create($data) {
        $db = Database::getConnection();
        if (!$db) return false;

        // BẢO VỆ dữ LIỆU: Kiểm tra chắc chắn tài khoản mang vai trò JOB_SEEKER
        if (!empty($data['account_id'])) {
            $stmtCheck = $db->prepare("
                SELECT r.role_code
                FROM user_accounts a
                JOIN user_roles r ON a.user_role_id = r.user_role_id
                WHERE a.account_id = :aid
            ");
            $stmtCheck->execute([':aid' => $data['account_id']]);
            $roleCode = $stmtCheck->fetchColumn();
            if ($roleCode && $roleCode !== 'JOB_SEEKER') {
                error_log("[UserSeeker::create Blocked] Account {$data['account_id']} has role {$roleCode}, not JOB_SEEKER");
                return false;
            }
        }

        try {
            $stmt = $db->prepare("
                INSERT INTO user_seekers (
                    account_id, full_name, date_of_birth, gender, email, phone_number, id_card_number,
                    address, avatar_url, trust_score, agreement_signed, skills, skill_proofs,
                    experience_years, experience_summary, work_history, desired_position, expected_salary,
                    preferred_employment_type, preferred_location, bio, education_level, created_at
                ) VALUES (
                    :account_id, :full_name, :dob, :gender, :email, :phone, :id_card_number,
                    :address, :avatar_url, :trust_score, :agreement_signed, :skills, :skill_proofs,
                    :experience_years, :experience_summary, :work_history, :desired_position, :expected_salary,
                    :preferred_employment_type, :preferred_location, :bio, :education_level, NOW()
                )
            ");
            $stmt->execute([
                ':account_id' => $data['account_id'],
                ':full_name' => !empty($data['full_name']) ? $data['full_name'] : 'Người lao động',
                ':dob' => !empty($data['date_of_birth']) ? $data['date_of_birth'] : null,
                ':gender' => $data['gender'] ?? 'Khác',
                ':email' => $data['email'] ?? null,
                ':phone' => $data['phone_number'] ?? null,
                ':id_card_number' => !empty($data['id_card_number']) ? trim($data['id_card_number']) : null,
                ':address' => $data['address'] ?? null,
                ':avatar_url' => $data['avatar_url'] ?? null,
                ':trust_score' => $data['trust_score'] ?? 100,
                ':agreement_signed' => $data['agreement_signed'] ?? 1,
                ':skills' => $data['skills'] ?? null,
                ':skill_proofs' => $data['skill_proofs'] ?? null,
                ':experience_years' => isset($data['experience_years']) ? intval($data['experience_years']) : 0,
                ':experience_summary' => $data['experience_summary'] ?? null,
                ':work_history' => $data['work_history'] ?? null,
                ':desired_position' => $data['desired_position'] ?? null,
                ':expected_salary' => !empty($data['expected_salary']) ? (function_exists('parseSalaryAmount') ? parseSalaryAmount($data['expected_salary']) : floatval(preg_replace('/[^\d]/', '', preg_replace('/[.,]00$/', '', (string)$data['expected_salary'])))) : null,
                ':preferred_employment_type' => $data['preferred_employment_type'] ?? 'full_time',
                ':preferred_location' => $data['preferred_location'] ?? null,
                ':bio' => $data['bio'] ?? null,
                ':education_level' => $data['education_level'] ?? null
            ]);
            return $db->lastInsertId();
        } catch (PDOException $e) {
            error_log("[UserSeeker::create Error] " . $e->getMessage());
            return false;
        }
    }

    public static function createDefault($accountId, $username = '', $email = '') {
        $fullName = !empty($username) ? $username : 'Người lao động';
        $phone = preg_match('/^[0-9]{9,12}$/', $username) ? $username : null;
        return self::create([
            'account_id' => $accountId,
            'full_name' => $fullName,
            'email' => $email,
            'phone_number' => $phone,
            'trust_score' => 100,
            'agreement_signed' => 1
        ]);
    }

    public static function findByAccountId($accountId) {
        $aid = intval($accountId);
        if ($aid > 0 && array_key_exists($aid, self::$accountCache)) {
            return self::$accountCache[$aid];
        }
        $db = Database::getConnection();
        if (!$db) return null;

        try {
            $stmt = $db->prepare("SELECT * FROM user_seekers WHERE account_id = :acc_id");
            $stmt->execute([':acc_id' => $aid]);
            $seeker = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($seeker) {
                self::$accountCache[$aid] = $seeker;
                self::$idCache[intval($seeker['seeker_id'])] = $seeker;
                return $seeker;
            }

            // Tự động kiểm tra và khởi tạo hồ sơ người tìm việc nếu tài khoản có vai trò JOB_SEEKER
            $stmtAcc = $db->prepare("
                SELECT a.*, r.role_code
                FROM user_accounts a
                JOIN user_roles r ON a.user_role_id = r.user_role_id
                WHERE a.account_id = :acc_id
            ");
            $stmtAcc->execute([':acc_id' => $aid]);
            $acc = $stmtAcc->fetch(PDO::FETCH_ASSOC);
            if ($acc && $acc['role_code'] === 'JOB_SEEKER') {
                self::createDefault($acc['account_id'], $acc['username'], $acc['email']);
                $stmt->execute([':acc_id' => $aid]);
                $created = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
                self::$accountCache[$aid] = $created;
                if ($created) self::$idCache[intval($created['seeker_id'])] = $created;
                return $created;
            }

            self::$accountCache[$aid] = null;
            return null;
        } catch (PDOException $e) {
            error_log("[UserSeeker::findByAccountId Error] " . $e->getMessage());
            return null;
        }
    }


    public static function findById($seekerId) {
        $sid = intval($seekerId);
        if ($sid > 0 && array_key_exists($sid, self::$idCache)) {
            return self::$idCache[$sid];
        }
        $db = Database::getConnection();
        if (!$db) return null;

        try {
            $stmt = $db->prepare("SELECT * FROM user_seekers WHERE seeker_id = :id");
            $stmt->execute([':id' => $sid]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            self::$idCache[$sid] = $row;
            if ($row && !empty($row['account_id'])) {
                self::$accountCache[intval($row['account_id'])] = $row;
            }
            return $row;
        } catch (PDOException $e) {
            error_log("[UserSeeker::findById Error] " . $e->getMessage());
            return null;
        }
    }

    public static function all() {
        $db = Database::getConnection();
        if (!$db) return [];

        try {
            return $db->query("
                SELECT s.*
                FROM user_seekers s
                JOIN user_accounts a ON s.account_id = a.account_id
                JOIN user_roles r ON a.user_role_id = r.user_role_id
                WHERE r.role_code = 'JOB_SEEKER'
                ORDER BY s.seeker_id ASC
            ")->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("[UserSeeker::all Error] " . $e->getMessage());
            return [];
        }
    }

    public static function update($seekerId, $data) {
        self::$accountCache = [];
        self::$idCache = [];
        $db = Database::getConnection();
        if (!$db) return false;

        try {
            $stmt = $db->prepare("
                UPDATE user_seekers SET
                    full_name = :full_name,
                    date_of_birth = :dob,
                    gender = :gender,
                    email = COALESCE(:email, email),
                    phone_number = :phone,
                    id_card_number = COALESCE(:id_card, id_card_number),
                    avatar_url = COALESCE(:avatar_url, avatar_url),
                    address = :address,
                    skills = :skills,
                    skill_proofs = :skill_proofs,
                    experience_years = :experience_years,
                    experience_summary = :experience_summary,
                    work_history = :work_history,
                    desired_position = :desired_position,
                    expected_salary = :expected_salary,
                    preferred_employment_type = :preferred_employment_type,
                    preferred_location = :preferred_location,
                    bio = :bio,
                    education_level = :education_level
                WHERE seeker_id = :id
            ");
            return $stmt->execute([
                ':full_name' => $data['full_name'],
                ':dob' => !empty($data['date_of_birth']) ? $data['date_of_birth'] : null,
                ':gender' => $data['gender'] ?? 'Khác',
                ':email' => !empty($data['email']) ? trim($data['email']) : null,
                ':phone' => $data['phone_number'],
                ':id_card' => !empty($data['id_card_number']) ? trim($data['id_card_number']) : null,
                ':avatar_url' => !empty($data['avatar_url']) ? trim($data['avatar_url']) : null,
                ':address' => $data['address'] ?? null,
                ':skills' => $data['skills'] ?? null,
                ':skill_proofs' => $data['skill_proofs'] ?? null,
                ':experience_years' => isset($data['experience_years']) ? intval($data['experience_years']) : 0,
                ':experience_summary' => $data['experience_summary'] ?? null,
                ':work_history' => $data['work_history'] ?? null,
                ':desired_position' => $data['desired_position'] ?? null,
                ':expected_salary' => !empty($data['expected_salary']) ? (function_exists('parseSalaryAmount') ? parseSalaryAmount($data['expected_salary']) : floatval(preg_replace('/[^\d]/', '', preg_replace('/[.,]00$/', '', (string)$data['expected_salary'])))) : null,
                ':preferred_employment_type' => $data['preferred_employment_type'] ?? 'full_time',
                ':preferred_location' => $data['preferred_location'] ?? null,
                ':bio' => $data['bio'] ?? null,
                ':education_level' => $data['education_level'] ?? null,
                ':id' => $seekerId
            ]);
        } catch (PDOException $e) {
            error_log("[UserSeeker::update Error] " . $e->getMessage());
            return false;
        }
    }

    public static function updateTrustScore($seekerId, $delta, $reason = '') {
        $db = Database::getConnection();
        if (!$db) return false;

        try {
            $stmt = $db->prepare("
                UPDATE user_seekers SET
                    trust_score = GREATEST(0, LEAST(100, trust_score + :delta)),
                    warning_count = CASE WHEN :delta < 0 THEN warning_count + 1 ELSE warning_count END
                WHERE seeker_id = :id
            ");
            return $stmt->execute([':delta' => $delta, ':id' => $seekerId]);
        } catch (PDOException $e) {
            error_log("[UserSeeker::updateTrustScore Error] " . $e->getMessage());
            return false;
        }
    }

    public static function signAgreement($seekerId) {
        $db = Database::getConnection();
        if (!$db) return false;

        try {
            $stmt = $db->prepare("
                UPDATE user_seekers SET
                    agreement_signed = 1,
                    agreement_signed_at = NOW()
                WHERE seeker_id = :id
            ");
            return $stmt->execute([':id' => $seekerId]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public static function updateIdCard($seekerId, $idCardNumber) {
        $db = Database::getConnection();
        if (!$db) return false;

        try {
            $stmt = $db->prepare("
                UPDATE user_seekers SET
                    id_card_number = :idcard
                WHERE seeker_id = :id
            ");
            return $stmt->execute([':idcard' => $idCardNumber, ':id' => $seekerId]);
        } catch (PDOException $e) {
            return false;
        }
    }
}
