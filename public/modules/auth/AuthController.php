<?php
// modules/auth/AuthController.php - Xử lý Xác thực, Phân quyền, Đăng nhập, Đăng ký, Profile

require_once __DIR__ . '/../../../helpers/functions.php';
require_once __DIR__ . '/../../../config/Database.php';
require_once __DIR__ . '/../../../services/AIService.php';
require_once __DIR__ . '/../../../services/PermissionService.php';
require_once __DIR__ . '/../../../services/RateLimitService.php';

class AuthController {

    /**
     * 1. Kiểm tra trạng thái đăng nhập
     */
    public static function checkAuth() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user'])) {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                http_response_code(401);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập để tiếp tục!'], JSON_UNESCAPED_UNICODE);
                exit();
            }
            header('Location: ' . url('/auth/login'));
            exit();
        }

        return $_SESSION['user'];
    }

    /**
     * 2. Phân quyền truy cập theo vai trò & phân quyền chi tiết tài khoản nhân viên (RBAC)
     */
    public static function checkRole($allowedRoles = []) {
        $user = self::checkAuth();
        $role = $user['role_code'] ?? '';
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

        // Đồng bộ trạng thái hoạt động, vai trò, nhân viên liên kết & quyền trong 1 câu JOIN duy nhất
        // Cache kết quả trong phiên 25s cho request GET để tránh tốn thêm 1 round-trip WAN trên từng cú click mở tab
        if (PermissionService::isSystemStaffRole($role) && !empty($user['account_id'])) {
            $aid = intval($user['account_id']);
            $isGetRequest = (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET');
            $lastSyncedAt = intval($user['_staff_synced_at'] ?? 0);
            $canReuseSync = $isGetRequest
                && $lastSyncedAt > 0
                && (time() - $lastSyncedAt) < 25
                && isset($user['permissions'])
                && is_array($user['permissions']);

            if ($canReuseSync) {
                PermissionService::seedAccountPermissionsCache($aid, $user['permissions']);
            } else {
                PermissionService::ensureSchema();
                $db = Database::getConnection();
                $freshAcc = null;
                $linkedStaff = null;
                $resolvedPerms = null;

                if ($db) {
                    try {
                        $stmt = $db->prepare("
                            SELECT a.account_id, a.username, a.email, a.account_status, a.user_role_id, a.has_custom_permissions,
                                   r.role_code, r.role_name,
                                   s.staff_id, s.full_name AS s_full_name, s.department AS s_department, s.position AS s_position,
                                   s.phone_number AS s_phone_number, s.avatar_url AS s_avatar_url, s.work_status AS s_work_status,
                                   s.created_at AS s_created_at,
                                   GROUP_CONCAT(sp.permission_key ORDER BY sp.id ASC SEPARATOR ',') AS custom_perm_keys
                            FROM user_accounts a
                            JOIN user_roles r ON a.user_role_id = r.user_role_id
                            LEFT JOIN user_staffs s ON s.account_id = a.account_id
                            LEFT JOIN staff_permissions sp ON sp.account_id = a.account_id AND a.has_custom_permissions = 1
                            WHERE a.account_id = :id
                            GROUP BY a.account_id, a.username, a.email, a.account_status, a.user_role_id, a.has_custom_permissions,
                                     r.role_code, r.role_name, s.staff_id, s.full_name, s.department, s.position,
                                     s.phone_number, s.avatar_url, s.work_status, s.created_at
                            LIMIT 1
                        ");
                        $stmt->execute([':id' => $aid]);
                        $row = $stmt->fetch(PDO::FETCH_ASSOC);
                        if ($row) {
                            $freshAcc = $row;
                            if (!empty($row['staff_id'])) {
                                $linkedStaff = [
                                    'staff_id'     => $row['staff_id'],
                                    'account_id'   => $aid,
                                    'full_name'    => $row['s_full_name'],
                                    'department'   => $row['s_department'],
                                    'position'     => $row['s_position'],
                                    'phone_number' => $row['s_phone_number'],
                                    'avatar_url'   => $row['s_avatar_url'],
                                    'work_status'  => $row['s_work_status'],
                                    'created_at'   => $row['s_created_at'],
                                ];
                            }
                            $effRole = $row['role_code'] ?? $role;
                            $validKeys = PermissionService::getAllKeys();
                            if (!PermissionService::isSystemStaffRole($effRole)) {
                                $resolvedPerms = [];
                            } elseif ($aid === 1 && $effRole === 'SUPER_ADMIN') {
                                $resolvedPerms = $validKeys;
                            } elseif (intval($row['has_custom_permissions'] ?? 0) === 1) {
                                $rawKeys = !empty($row['custom_perm_keys']) ? explode(',', $row['custom_perm_keys']) : [];
                                $resolvedPerms = array_values(array_intersect($validKeys, $rawKeys));
                            } else {
                                $resolvedPerms = PermissionService::getDefaultPermissionsForRole($effRole);
                            }
                            PermissionService::seedAccountPermissionsCache($aid, $resolvedPerms);
                        }
                    } catch (PDOException $e) {
                        error_log("[AuthController::checkRole Sync Error] " . $e->getMessage());
                        $freshAcc = UserAccount::findById($aid);
                        $linkedStaff = $freshAcc ? UserStaff::findByAccountId($aid) : null;
                    }
                } else {
                    $freshAcc = UserAccount::findById($aid);
                    $linkedStaff = $freshAcc ? UserStaff::findByAccountId($aid) : null;
                }

                if (!$freshAcc || ($freshAcc['account_status'] ?? '') !== 'active') {
                    unset($_SESSION['user'], $_SESSION['user_id'], $_SESSION['role'], $_SESSION['user_name']);
                    if ($isAjax) {
                        http_response_code(401);
                        header('Content-Type: application/json; charset=UTF-8');
                        echo json_encode(['success' => false, 'message' => 'Tài khoản đã bị khóa hoặc không còn tồn tại!'], JSON_UNESCAPED_UNICODE);
                        exit();
                    }
                    $_SESSION['login_error'] = 'Tài khoản của bạn đã bị khóa hoặc không còn tồn tại!';
                    header('Location: ' . url('/auth/login'));
                    exit();
                }
                $role = $freshAcc['role_code'] ?? $role;
                $_SESSION['user']['role_code'] = $role;
                $_SESSION['user']['role_name'] = $freshAcc['role_name'] ?? ($_SESSION['user']['role_name'] ?? '');
                $_SESSION['user']['user_role_id'] = $freshAcc['user_role_id'] ?? ($_SESSION['user']['user_role_id'] ?? null);
                $_SESSION['role'] = $role;

                if ($linkedStaff) {
                    $_SESSION['user']['display_name'] = $linkedStaff['full_name'] ?: $freshAcc['username'];
                    if (!empty($linkedStaff['avatar_url'])) {
                        $_SESSION['user']['avatar_url'] = $linkedStaff['avatar_url'];
                    }
                    $_SESSION['user']['profile'] = $linkedStaff;
                } else {
                    $_SESSION['user']['display_name'] = $freshAcc['username'];
                    $_SESSION['user']['profile'] = null;
                }
                $_SESSION['user']['permissions'] = ($resolvedPerms !== null)
                    ? $resolvedPerms
                    : PermissionService::getAccountPermissions($aid, $role);
                $_SESSION['user']['_staff_synced_at'] = time();
                $user = $_SESSION['user'];
            }
        }

        // Nhả khóa phiên sớm trên request GET nhúng (iframe) hoặc AJAX GET không có flash message để nhiều tab/API tải song song không xếp hàng chờ nhau
        if (
            ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
            && (!empty($_GET['embedded']) || $isAjax)
            && empty($_SESSION['flash_msg'])
            && empty($_SESSION['flash_error'])
            && empty($_SESSION['flash_success'])
            && empty($_SESSION['flash_warning'])
            && session_status() === PHP_SESSION_ACTIVE
        ) {
            session_write_close();
        }

        $isAdminRoute = !empty(array_intersect($allowedRoles, ['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']));
        $denyAccess = function($msg = 'Bạn không có quyền truy cập vào phân hệ này.') use ($isAjax) {
            if ($isAjax) {
                http_response_code(403);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                exit();
            }
            http_response_code(403);
            $homeUrl = PermissionService::isSystemStaffRole($_SESSION['user']['role_code'] ?? '') ? url('/admin/dashboard') : url('/');
            die("<!DOCTYPE html><html lang='vi'><head><meta charset='UTF-8'><title>403 - Không có quyền</title><link rel='stylesheet' href='" . asset('css/style.css') . "'></head><body style='text-align:center;padding:4rem 1.5rem;font-family:sans-serif;background:#f8fafc;color:#0f172a;'><div style='max-width:460px;margin:0 auto;background:#fff;padding:2.5rem;border-radius:16px;border:1px solid #e2e8f0;box-shadow:0 10px 30px rgba(15,23,42,0.06);'><h1 style='font-size:3rem;color:#ef4444;margin:0 0 0.5rem;'>403</h1><h2 style='font-size:1.15rem;margin:0 0 0.65rem;'>Không có quyền truy cập</h2><p style='color:#64748b;font-size:0.92rem;margin:0 0 1.5rem;'>" . htmlspecialchars($msg) . "</p><a href='{$homeUrl}' style='display:inline-block;padding:0.6rem 1.4rem;background:#0d9488;color:#fff;border-radius:8px;text-decoration:none;font-weight:700;'>Quay về trang chính</a></div></body></html>");
        };

        // Nhân viên hệ thống truy cập trang quản trị -> kiểm tra phân quyền chi tiết theo tài khoản
        if ($isAdminRoute && PermissionService::isSystemStaffRole($role)) {
            $reqUri = $_SERVER['REQUEST_URI'] ?? '/';
            $requiredPerm = PermissionService::resolvePermissionForPath($reqUri);
            if ($requiredPerm !== null && $requiredPerm !== 'dashboard') {
                if (!PermissionService::can($user, $requiredPerm)) {
                    $denyAccess('Tài khoản của bạn chưa được cấp quyền sử dụng chức năng này.');
                }
                return $user;
            }
            return $user;
        }

        if (!empty($allowedRoles) && !in_array($role, $allowedRoles)) {
            $denyAccess('Bạn không có quyền truy cập vào phân hệ này.');
        }

        return $user;
    }

    public function showLogin() {
        if (isset($_SESSION['user'])) {
            $this->redirectByRole($_SESSION['user']['role_code']);
        }
        $error = $_SESSION['login_error'] ?? null;
        unset($_SESSION['login_error']);
        $rememberedUsername = $_COOKIE['joblink_remember_username'] ?? '';
        $isRemembered = !empty($_COOKIE['joblink_remember_flag']) || !empty($rememberedUsername);
        $pageTitle = 'Đăng nhập - JobLink';
        require_once __DIR__ . '/login.php';
    }

    public function handleLogin() {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $rememberMe = !empty($_POST['remember_me']);
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

        if (!$username) {
            if ($isAjax) {
                http_response_code(400);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => false, 'message' => 'Vui lòng nhập tên đăng nhập hoặc email!'], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $_SESSION['login_error'] = 'Vui lòng nhập tên đăng nhập hoặc email!';
            header('Location: ' . url('/auth/login'));
            exit();
        }

        // Kiểm tra khóa tạm thời do đăng nhập sai mật khẩu nhiều lần
        $lockStatus = RateLimitService::checkLoginLockout($username);
        if (!empty($lockStatus['locked'])) {
            $retryAfter = (int)($lockStatus['retry_after'] ?? 300);
            if ($isAjax) {
                http_response_code(429);
                header('Retry-After: ' . $retryAfter);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode([
                    'success'     => false,
                    'locked'      => true,
                    'retry_after' => $retryAfter,
                    'message'     => $lockStatus['message'],
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $_SESSION['login_error'] = $lockStatus['message'];
            header('Location: ' . url('/auth/login'));
            exit();
        }

        $user = UserAccount::authenticate($username, $password);
        if ($user) {
            RateLimitService::clearLoginFailures($username);
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            $_SESSION['user'] = $user;
            $_SESSION['user_id'] = $user['account_id'];
            $_SESSION['role'] = $user['role_code'];
            $_SESSION['user_name'] = $user['username'];

            // Xử lý Ghi nhớ mật khẩu / Lưu thông tin đăng nhập trên trình duyệt
            if ($rememberMe) {
                $expireTime = time() + (86400 * 30); // 30 ngày
                setcookie('joblink_remember_username', $username, [
                    'expires' => $expireTime,
                    'path' => '/',
                    'httponly' => false,
                    'samesite' => 'Lax'
                ]);
                setcookie('joblink_remember_flag', '1', [
                    'expires' => $expireTime,
                    'path' => '/',
                    'httponly' => false,
                    'samesite' => 'Lax'
                ]);
                if (session_id()) {
                    $params = session_get_cookie_params();
                    setcookie(session_name(), session_id(), [
                        'expires' => $expireTime,
                        'path' => $params['path'],
                        'domain' => $params['domain'],
                        'secure' => $params['secure'],
                        'httponly' => $params['httponly'],
                        'samesite' => 'Lax'
                    ]);
                }
            } else {
                setcookie('joblink_remember_username', '', time() - 3600, '/');
                setcookie('joblink_remember_flag', '', time() - 3600, '/');
            }

            // Tìm chi tiết profile
            if ($user['role_code'] === 'JOB_SEEKER') {
                $seeker = UserSeeker::findByAccountId($user['account_id']);
                $_SESSION['user']['profile'] = $seeker;
                $_SESSION['user']['display_name'] = $seeker['full_name'] ?? $user['username'];
            } elseif ($user['role_code'] === 'EMPLOYER_ADMIN') {
                $employer = UserEmployer::findByAccountId($user['account_id']);
                $_SESSION['user']['profile'] = $employer;
                $_SESSION['user']['display_name'] = $employer['employer_name'] ?? $user['username'];
            } elseif (PermissionService::isSystemStaffRole($user['role_code'])) {
                $staff = UserStaff::findByAccountId($user['account_id']);
                $_SESSION['user']['profile'] = $staff;
                $_SESSION['user']['display_name'] = ($staff && !empty($staff['full_name'])) ? $staff['full_name'] : $user['username'];
                if ($staff && !empty($staff['avatar_url'])) {
                    $_SESSION['user']['avatar_url'] = $staff['avatar_url'];
                }
                $_SESSION['user']['permissions'] = PermissionService::getAccountPermissions($user['account_id'], $user['role_code']);
            } else {
                $_SESSION['user']['display_name'] = $user['username'];
            }

            if ($isAjax) {
                header('Content-Type: application/json; charset=UTF-8');
                $redirectUrl = $this->getRedirectUrlByRole($user['role_code']);
                echo json_encode(['success' => true, 'message' => 'Đăng nhập thành công!', 'redirect' => $redirectUrl], JSON_UNESCAPED_UNICODE);
                exit();
            }

            $this->redirectByRole($user['role_code']);
        } else {
            // Trì hoãn nhẹ 0.3s để làm chậm tấn công dò mật khẩu tự động
            usleep(300000);
            $failInfo = RateLimitService::recordLoginFailure($username);
            $isLocked = !empty($failInfo['locked']);
            $retryAfter = (int)($failInfo['retry_after'] ?? 0);
            $errMsg = $failInfo['message'] ?: 'Tài khoản hoặc mật khẩu không chính xác!';

            if ($isAjax) {
                http_response_code($isLocked ? 429 : 401);
                if ($isLocked && $retryAfter > 0) {
                    header('Retry-After: ' . $retryAfter);
                }
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode([
                    'success'     => false,
                    'locked'      => $isLocked,
                    'retry_after' => $retryAfter,
                    'remaining'   => (int)($failInfo['remaining'] ?? 0),
                    'message'     => $errMsg,
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $_SESSION['login_error'] = $errMsg;
            header('Location: ' . url('/auth/login'));
            exit();
        }
    }

    public function showRegister() {
        $step = intval($_GET['step'] ?? 1);
        $user = $_SESSION['user'] ?? null;
        $draft = $_SESSION['register_draft'] ?? null;
        $profile = null;

        // Mở mới trang đăng ký (bước 1) -> xóa bản nháp cũ chưa hoàn tất để tránh giữ lại dữ liệu thừa
        if ($step === 1) {
            unset($_SESSION['register_draft']);
            $draft = null;
        }

        // Chỉ cho phép xem trực tiếp bước 2 nếu đã có bản nháp hợp lệ từ bước 1
        if ($step === 2 && empty($draft)) {
            $step = 1;
        }

        // Chỉ cho phép xem trực tiếp bước 3 nếu tài khoản đã được tạo & đăng nhập
        if ($step === 3 && empty($user)) {
            $step = 1;
        }

        if ($user && $step === 3) {
            if (($user['role_code'] ?? '') === 'JOB_SEEKER') {
                $profile = UserSeeker::findByAccountId($user['account_id']);
            } elseif (($user['role_code'] ?? '') === 'EMPLOYER_ADMIN') {
                $profile = UserEmployer::findByAccountId($user['account_id']);
            }
        }

        $pageTitle = 'Đăng ký Tài khoản Đa bước - JobLink';
        require_once __DIR__ . '/register.php';
    }

    public function cancelRegisterDraft() {
        unset($_SESSION['register_draft']);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        exit();
    }

    public function handleRegister() {
        $roleType = trim($_POST['role_type'] ?? 'JOB_SEEKER');
        if (!in_array($roleType, ['JOB_SEEKER', 'EMPLOYER_ADMIN'], true)) {
            $roleType = 'JOB_SEEKER';
        }
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $confirmPassword = $_POST['confirm_password'] ?? null;
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

        $sendError = function($msg, $code = 400) use ($isAjax) {
            if ($isAjax) {
                http_response_code($code);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $_SESSION['register_error'] = $msg;
            header('Location: ' . url('/auth/register'));
            exit();
        };

        // Chống spam đăng ký tài khoản (tối đa 8 lần / 15 phút / IP)
        $regLimit = RateLimitService::hit('register', RateLimitService::getClientIp(), 8, 900, 900, 'đăng ký tài khoản');
        if (!$regLimit['allowed']) {
            $sendError($regLimit['message'], 429);
        }

        // 1. Kiểm tra tính hợp lệ của Tên tài khoản theo vai trò
        if ($roleType === 'JOB_SEEKER') {
            if (!preg_match('/^(0[3|5|7|8|9])[0-9]{8}$/', $username)) {
                $sendError('Tên tài khoản Người lao động bắt buộc phải là Số điện thoại Việt Nam hợp lệ (10 chữ số, ví dụ: 0901234567 hoặc 0912345678)!');
            }
        } else {
            if (preg_match('/^[0-9]+$/', $username)) {
                $sendError('Tên tài khoản Nhà tuyển dụng phải ở dạng chữ (Ví dụ: becamex_idc, vinamilk, fpt_software), không được đặt toàn bộ bằng số!');
            }
            if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
                $sendError('Tên tài khoản Nhà tuyển dụng chỉ bao gồm chữ cái không dấu, số và dấu gạch dưới (từ 3 đến 30 ký tự)!');
            }
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $sendError('Địa chỉ email không hợp lệ!');
        }

        if (mb_strlen($password) < 6) {
            $sendError('Mật khẩu phải có tối thiểu 6 ký tự!');
        }

        if ($confirmPassword !== null && $password !== trim($confirmPassword)) {
            $sendError('Mật khẩu xác nhận không trùng khớp!');
        }

        // 2. Kiểm tra trùng lặp tài khoản hoặc email trong CSDL
        if (UserAccount::isUsernameExists($username)) {
            $sendError('Tên tài khoản hoặc số điện thoại này đã được đăng ký!');
        }

        if (UserAccount::isEmailExists($email)) {
            $sendError('Địa chỉ email này đã được sử dụng!');
        }

        // 3. Lưu tạm thông tin Bước 1 vào phiên (CHƯA tạo bản ghi trong CSDL cho tới khi hoàn tất Bước 2)
        $isUpdate = !empty($_SESSION['register_draft']);
        $_SESSION['register_draft'] = [
            'role_type' => $roleType,
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'updated_at' => time()
        ];

        $msg = $isUpdate
            ? 'Đã cập nhật thông tin bước 1! Hãy hoàn thiện hồ sơ ở bước 2 để tạo tài khoản.'
            : 'Thông tin tài khoản hợp lệ! Hãy nhập đầy đủ hồ sơ bước 2 để hoàn tất đăng ký.';

        if ($isAjax) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => true,
                'step' => 2,
                'updated' => $isUpdate,
                'message' => $msg,
                'data' => [
                    'username' => $username,
                    'email' => $email,
                    'role' => $roleType
                ]
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        header('Location: ' . url('/auth/register?step=2'));
        exit();
    }

    public function handleRegisterStep2() {
        $draft = $_SESSION['register_draft'] ?? null;
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

        $sendError = function($msg, $code = 400, $extra = []) use ($isAjax) {
            if ($isAjax) {
                http_response_code($code);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(array_merge(['success' => false, 'message' => $msg], $extra), JSON_UNESCAPED_UNICODE);
                exit();
            }
            $_SESSION['register_error'] = $msg;
            header('Location: ' . url('/auth/register'));
            exit();
        };

        if (empty($draft) || empty($draft['username']) || empty($draft['email']) || empty($draft['password'])) {
            $sendError('Phiên đăng ký bước 1 đã hết hạn hoặc bị huỷ. Vui lòng nhập lại từ bước 1!', 400, ['redirect_step' => 1]);
        }

        $role = $draft['role_type'] ?? 'JOB_SEEKER';
        $username = trim($draft['username']);
        $email = trim($draft['email']);
        $password = $draft['password'];

        // 1. Bắt buộc người dùng phải nhập thông tin hồ sơ ở Bước 2 (không nhập sẽ không tạo tài khoản)
        if ($role === 'JOB_SEEKER') {
            $fullName = trim($_POST['full_name'] ?? '');
            $phoneNumber = trim($_POST['phone_number'] ?? '');
            if ($fullName === '') {
                $sendError('Vui lòng nhập Họ và Tên đầy đủ ở bước 2 để hoàn tất tạo tài khoản!');
            }
            if ($phoneNumber === '' || !preg_match('/^(0[3|5|7|8|9])[0-9]{8}$/', $phoneNumber)) {
                $sendError('Vui lòng nhập Số điện thoại liên hệ hợp lệ (10 chữ số) ở bước 2!');
            }
        } elseif ($role === 'EMPLOYER_ADMIN') {
            $employerName = trim($_POST['employer_name'] ?? '');
            if ($employerName === '') {
                $sendError('Vui lòng nhập Tên doanh nghiệp / công ty ở bước 2 để hoàn tất tạo tài khoản!');
            }
        }

        // 2. Kiểm tra lại trùng lặp tài khoản / email ngay trước khi ghi CSDL
        if (UserAccount::isUsernameExists($username)) {
            $sendError('Tên tài khoản hoặc số điện thoại này đã được đăng ký! Vui lòng quay lại bước 1 để thay đổi.', 400, ['redirect_step' => 1]);
        }

        if (UserAccount::isEmailExists($email)) {
            $sendError('Địa chỉ email này đã được sử dụng! Vui lòng quay lại bước 1 để thay đổi.', 400, ['redirect_step' => 1]);
        }

        // 3. Khởi tạo chính thức tài khoản & hồ sơ cùng lúc (nếu lỗi hồ sơ thì xóa ngay tài khoản vừa tạo)
        $roleId = ($role === 'EMPLOYER_ADMIN') ? 4 : 5;
        $accountId = UserAccount::register($username, $email, $password, $roleId);
        if (!$accountId) {
            $sendError('Không thể khởi tạo tài khoản, vui lòng thử lại!', 500);
        }

        $user = UserAccount::findById($accountId);
        $formattedId = '';
        $profileSaved = false;
        $displayName = $username;

        if ($role === 'JOB_SEEKER') {
            $fullName = trim($_POST['full_name'] ?? '');
            $phoneNumber = trim($_POST['phone_number'] ?? $username);
            $seekerId = UserSeeker::create([
                'account_id' => $accountId,
                'full_name' => $fullName,
                'date_of_birth' => !empty($_POST['date_of_birth']) ? trim($_POST['date_of_birth']) : null,
                'gender' => trim($_POST['gender'] ?? 'Nam'),
                'email' => $email,
                'phone_number' => $phoneNumber,
                'id_card_number' => trim($_POST['id_card_number'] ?? ''),
                'education_level' => trim($_POST['education_level'] ?? ''),
                'address' => trim($_POST['address'] ?? ''),
                'skills' => trim($_POST['skills'] ?? ''),
                'experience_years' => intval($_POST['experience_years'] ?? 0),
                'desired_position' => trim($_POST['desired_position'] ?? ''),
                'expected_salary' => !empty($_POST['expected_salary']) ? parseSalaryAmount($_POST['expected_salary']) : null,
                'preferred_employment_type' => normalizePreferredEmploymentType($_POST['preferred_employment_type'] ?? 'full_time'),
                'preferred_location' => trim($_POST['preferred_location'] ?? ''),
                'bio' => trim($_POST['bio'] ?? ''),
                'trust_score' => 100,
                'agreement_signed' => 1
            ]);
            if ($seekerId) {
                $profileSaved = true;
                $profile = UserSeeker::findById($seekerId);
                $displayName = $fullName;
                $formattedId = formatId('seeker', $seekerId);
            }
            $dashUrl = url('/seeker/dashboard');
            $aiJobsUrl = url('/jobs?ai_recommend=1');
        } elseif ($role === 'EMPLOYER_ADMIN') {
            $employerName = trim($_POST['employer_name'] ?? '');
            $empType = trim($_POST['employer_type'] ?? 'sme');
            if (!in_array($empType, ['enterprise', 'sme', 'household', 'startup'], true)) {
                $empType = 'sme';
            }
            $emp = UserEmployer::findByAccountId($accountId);
            if ($emp) {
                $updated = UserEmployer::updateProfile($emp['employer_id'], [
                    'employer_name' => $employerName,
                    'employer_type' => $empType,
                    'representative_name' => trim($_POST['representative_name'] ?? ''),
                    'business_license_number' => trim($_POST['business_license_number'] ?? ''),
                    'contact_email' => trim($_POST['contact_email'] ?? '') ?: $email,
                    'phone_number' => trim($_POST['phone_number'] ?? ''),
                    'address' => trim($_POST['address'] ?? ''),
                    'map_url' => trim($_POST['map_url'] ?? ''),
                    'branches' => trim($_POST['branches'] ?? ''),
                    'website_url' => trim($_POST['website_url'] ?? ''),
                    'business_field' => trim($_POST['business_field'] ?? '')
                ]);
                if ($updated) {
                    $profileSaved = true;
                    $profile = UserEmployer::findById($emp['employer_id']);
                    $displayName = $employerName;
                    $formattedId = formatId('employer', $emp['employer_id']);
                }
            }
            $dashUrl = url('/employer/dashboard');
            $aiJobsUrl = url('/employer/jobs/create');
        } else {
            $dashUrl = url('/');
            $aiJobsUrl = url('/jobs');
        }

        if (!$profileSaved) {
            UserAccount::deleteAccountWithProfiles($accountId);
            $sendError('Không thể lưu thông tin hồ sơ, tài khoản tạm đã được hủy bỏ. Vui lòng thử lại!', 500);
        }

        // 4. Hoàn tất: xóa nháp & đăng nhập phiên người dùng mới
        unset($_SESSION['register_draft']);
        $_SESSION['user'] = $user;
        $_SESSION['user_id'] = $accountId;
        $_SESSION['role'] = $user['role_code'] ?? $role;
        $_SESSION['user']['display_name'] = $displayName;
        $_SESSION['user']['profile'] = $profile ?? null;

        if ($isAjax) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => true,
                'step' => 3,
                'message' => 'Đăng ký tài khoản và lưu hồ sơ thành công!',
                'data' => [
                    'role' => $role,
                    'display_name' => $displayName,
                    'formatted_id' => $formattedId,
                    'dash_url' => $dashUrl,
                    'ai_url' => $aiJobsUrl
                ]
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        header('Location: ' . url('/auth/register?step=3'));
        exit();
    }


    public function showForgotPassword() {
        // Làm mới tiến trình khôi phục mật khẩu khi người dùng mở trang
        unset($_SESSION['forgot_account_id'], $_SESSION['forgot_verified'], $_SESSION['forgot_step']);
        $error = $_SESSION['forgot_error'] ?? null;
        $success = $_SESSION['forgot_success'] ?? null;
        unset($_SESSION['forgot_error'], $_SESSION['forgot_success']);
        $pageTitle = 'Quên mật khẩu - JobLink';
        require_once __DIR__ . '/forgot_password.php';
    }

    public function handleForgotPassword() {
        $step = intval($_POST['step'] ?? 1);
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

        // Chống spam dò tài khoản & thông tin xác thực quên mật khẩu (tối đa 6 lần / 15 phút / IP)
        $fpLimit = RateLimitService::hit('forgot_password', RateLimitService::getClientIp(), 6, 900, 900, 'khôi phục mật khẩu');
        if (!$fpLimit['allowed']) {
            if ($isAjax) {
                http_response_code(429);
                header('Retry-After: ' . (int)$fpLimit['retry_after']);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => false, 'message' => $fpLimit['message'], 'retry_after' => (int)$fpLimit['retry_after']], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $_SESSION['forgot_error'] = $fpLimit['message'];
            header('Location: ' . url('/auth/forgot-password'));
            exit();
        }

        // =========================================================================
        // BƯỚC 1: KIỂM TRA SỐ ĐIỆN THOẠI HOẶC EMAIL ĐĂNG KÝ
        // =========================================================================
        if ($step === 1 && empty($_POST['new_password'])) {
            $identity = trim($_POST['identity'] ?? '');
            if (!$identity) {
                $msg = 'Vui lòng nhập Số điện thoại hoặc Email đăng ký!';
                if ($isAjax) {
                    http_response_code(400);
                    header('Content-Type: application/json; charset=UTF-8');
                    echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                    exit();
                }
                $_SESSION['forgot_error'] = $msg;
                header('Location: ' . url('/auth/forgot-password'));
                exit();
            }

            // 1. Tìm trong bảng user_accounts trước
            $user = UserAccount::findByUsernameOrEmail($identity);

            // 2. Nếu chưa thấy, tìm trong hồ sơ Người lao động (phone hoặc email)
            if (!$user) {
                $db = Database::getConnection();
                if ($db) {
                    $stmt = $db->prepare("
                        SELECT a.*, r.role_code
                        FROM user_accounts a
                        JOIN user_roles r ON a.user_role_id = r.user_role_id
                        JOIN user_seekers s ON a.account_id = s.account_id
                        WHERE (s.phone_number = :p OR s.email = :e)
                        LIMIT 1
                    ");
                    $stmt->execute([':p' => $identity, ':e' => $identity]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                }
            }

            // 3. Nếu chưa thấy, tìm trong hồ sơ Doanh nghiệp (phone hoặc contact_email)
            if (!$user) {
                $db = Database::getConnection();
                if ($db) {
                    $stmt = $db->prepare("
                        SELECT a.*, r.role_code
                        FROM user_accounts a
                        JOIN user_roles r ON a.user_role_id = r.user_role_id
                        JOIN user_employers e ON a.account_id = e.account_id
                        WHERE (e.phone_number = :p OR e.contact_email = :e)
                        LIMIT 1
                    ");
                    $stmt->execute([':p' => $identity, ':e' => $identity]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                }
            }

            if (!$user) {
                $msg = 'Không tìm thấy tài khoản nào với số điện thoại hoặc email này!';
                if ($isAjax) {
                    http_response_code(404);
                    header('Content-Type: application/json; charset=UTF-8');
                    echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                    exit();
                }
                $_SESSION['forgot_error'] = $msg;
                header('Location: ' . url('/auth/forgot-password'));
                exit();
            }

            // Lưu tài khoản tìm thấy vào Session bảo mật
            $_SESSION['forgot_account_id'] = $user['account_id'];
            $_SESSION['forgot_verified'] = false;
            $_SESSION['forgot_step'] = 2;

            $roleCode = $user['role_code'] ?? 'JOB_SEEKER';
            $displayName = $user['username'];
            $maskedPhone = '';
            $hasDob = false;
            $hasIdCard = false;

            if ($roleCode === 'JOB_SEEKER') {
                $seeker = UserSeeker::findByAccountId($user['account_id']);
                if ($seeker) {
                    $displayName = $seeker['full_name'] ?? $user['username'];
                    $phone = $seeker['phone_number'] ?? $user['username'];
                    $maskedPhone = $this->maskString($phone, 'phone');
                    $hasDob = !empty($seeker['date_of_birth']);
                    $hasIdCard = !empty($seeker['id_card_number']);
                }
            } elseif ($roleCode === 'EMPLOYER_ADMIN') {
                $employer = UserEmployer::findByAccountId($user['account_id']);
                if ($employer) {
                    $displayName = $employer['employer_name'] ?? $user['username'];
                    $phone = $employer['phone_number'] ?? '';
                    $maskedPhone = $this->maskString($phone, 'phone');
                }
            } else {
                $phone = $user['username'];
                $maskedPhone = $this->maskString($phone, 'phone');
            }

            $maskedName = $this->maskString($displayName, 'name');

            if ($isAjax) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode([
                    'success' => true,
                    'step' => 2,
                    'message' => 'Đã tìm thấy tài khoản! Vui lòng hoàn thành câu hỏi xác thực bảo mật.',
                    'data' => [
                        'account_id' => $user['account_id'],
                        'role' => $roleCode,
                        'display_name' => $maskedName,
                        'masked_phone' => $maskedPhone,
                        'has_dob' => $hasDob,
                        'has_id_card' => $hasIdCard
                    ]
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }

            header('Location: ' . url('/auth/forgot-password?step=2'));
            exit();
        }

        // =========================================================================
        // BƯỚC 2: XÁC THỰC THÔNG TIN BẢO MẬT (NGÀY SINH, CCCD, GPKD...)
        // =========================================================================
        if ($step === 2) {
            $accountId = $_SESSION['forgot_account_id'] ?? null;
            if (!$accountId) {
                $msg = 'Phiên xác thực đã hết hạn, vui lòng quay lại bước 1!';
                if ($isAjax) {
                    http_response_code(400);
                    header('Content-Type: application/json; charset=UTF-8');
                    echo json_encode(['success' => false, 'message' => $msg, 'redirect_step' => 1], JSON_UNESCAPED_UNICODE);
                    exit();
                }
                $_SESSION['forgot_error'] = $msg;
                header('Location: ' . url('/auth/forgot-password'));
                exit();
            }

            $user = UserAccount::findById($accountId);
            $roleCode = $user['role_code'] ?? 'JOB_SEEKER';
            $isVerified = false;

            if ($roleCode === 'JOB_SEEKER') {
                $seeker = UserSeeker::findByAccountId($accountId);
                $inputDob = trim($_POST['verify_dob'] ?? '');
                $inputIdCard = trim($_POST['verify_id_card'] ?? '');

                if (!$seeker) {
                    $isVerified = false;
                } else {
                    // 1. Kiểm tra ngày sinh nếu hồ sơ có ngày sinh
                    $dobMatch = true;
                    if (!empty($seeker['date_of_birth'])) {
                        if (empty($inputDob)) {
                            $dobMatch = false;
                        } else {
                            $dobDb = date('Y-m-d', strtotime($seeker['date_of_birth']));
                            $dobIn = date('Y-m-d', strtotime($inputDob));
                            $dobMatch = ($dobDb === $dobIn);
                        }
                    }

                    // 2. Kiểm tra CCCD / CMND hoặc Họ và tên / SĐT
                    $idMatch = false;
                    $cleanInputDigits = preg_replace('/[^0-9]/', '', $inputIdCard);

                    // Nếu trong hồ sơ đã lưu số CCCD và người dùng nhập số
                    if (!empty($seeker['id_card_number']) && !empty($cleanInputDigits)) {
                        $cleanDbDigits = preg_replace('/[^0-9]/', '', $seeker['id_card_number']);
                        if ($cleanDbDigits === $cleanInputDigits) {
                            $idMatch = true;
                        }
                    }

                    // Nếu chưa khớp hoặc chưa có CCCD trong hồ sơ: đối chiếu Họ và tên hoặc Số điện thoại
                    if (!$idMatch && !empty($inputIdCard)) {
                        $dbName = mb_strtolower(trim($seeker['full_name'] ?? ''));
                        $inName = mb_strtolower(trim($inputIdCard));
                        if ($dbName === $inName || (mb_strlen($inName) >= 3 && strpos($dbName, $inName) !== false)) {
                            $idMatch = true;
                        }

                        $phoneDb = preg_replace('/[^0-9]/', '', $seeker['phone_number'] ?? '');
                        if (!empty($cleanInputDigits) && $cleanInputDigits === $phoneDb) {
                            $idMatch = true;
                        }
                    }

                    // Hợp lệ nếu cả 2 tiêu chí hoặc nếu hồ sơ không có ngày sinh thì chỉ cần CCCD/tên
                    if ($dobMatch && $idMatch) {
                        $isVerified = true;
                    }
                }
            } elseif ($roleCode === 'EMPLOYER_ADMIN') {
                $emp = UserEmployer::findByAccountId($accountId);
                $inputLicense = trim($_POST['verify_license'] ?? '');
                $inputRep = trim($_POST['verify_representative'] ?? '');

                if ($emp) {
                    $cleanLicDb = preg_replace('/[^a-zA-Z0-9]/', '', $emp['business_license_number'] ?? '');
                    $cleanLicIn = preg_replace('/[^a-zA-Z0-9]/', '', $inputLicense);
                    $licMatch = (!empty($cleanLicDb) && $cleanLicDb === $cleanLicIn);

                    $repDb = mb_strtolower(trim($emp['representative_name'] ?? ''));
                    $repIn = mb_strtolower(trim($inputRep));
                    $repMatch = (!empty($repDb) && ($repDb === $repIn || strpos($repDb, $repIn) !== false));

                    $phoneDb = preg_replace('/[^0-9]/', '', $emp['phone_number'] ?? '');
                    $cleanDigits = preg_replace('/[^0-9]/', '', $inputLicense . $inputRep);
                    $phoneMatch = (!empty($phoneDb) && strpos($cleanDigits, $phoneDb) !== false);

                    if (($licMatch && $repMatch) || $licMatch || ($repMatch && $phoneMatch)) {
                        $isVerified = true;
                    }
                }
            } else {
                // Quản trị viên / Nhân viên khác: xác thực qua email hoặc số điện thoại
                $inputInfo = trim($_POST['verify_id_card'] ?? $_POST['verify_info'] ?? '');
                if (!empty($inputInfo)) {
                    if (strcasecmp($inputInfo, $user['email']) === 0 || strcasecmp($inputInfo, $user['username']) === 0) {
                        $isVerified = true;
                    }
                }
            }

            if ($isVerified) {
                $_SESSION['forgot_verified'] = true;
                $_SESSION['forgot_step'] = 3;
                if ($isAjax) {
                    header('Content-Type: application/json; charset=UTF-8');
                    echo json_encode([
                        'success' => true,
                        'step' => 3,
                        'message' => 'Xác thực thông tin thành công! Mời bạn đặt mật khẩu mới.'
                    ], JSON_UNESCAPED_UNICODE);
                    exit();
                }
                header('Location: ' . url('/auth/forgot-password?step=3'));
                exit();
            } else {
                $msg = 'Thông tin xác thực không trùng khớp với hồ sơ đã đăng ký. Vui lòng kiểm tra lại Ngày sinh hoặc CCCD / Họ tên!';
                if ($isAjax) {
                    http_response_code(400);
                    header('Content-Type: application/json; charset=UTF-8');
                    echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                    exit();
                }
                $_SESSION['forgot_error'] = $msg;
                header('Location: ' . url('/auth/forgot-password?step=2'));
                exit();
            }
        }

        // =========================================================================
        // BƯỚC 3: ĐẶT MẬT KHẨU MỚI CHO TÀI KHOẢN
        // =========================================================================
        if ($step === 3 || (!empty($_POST['new_password']) && !empty($_POST['confirm_password']))) {
            $accountId = $_SESSION['forgot_account_id'] ?? null;
            $verified = $_SESSION['forgot_verified'] ?? false;

            // Nếu người dùng gửi theo form cũ kèm identity:
            if (!$accountId && !empty($_POST['identity'])) {
                $u = UserAccount::findByUsernameOrEmail(trim($_POST['identity']));
                if ($u) $accountId = $u['account_id'];
                $verified = true; // backward compatibility
            }

            if (!$accountId || !$verified) {
                $msg = 'Bạn chưa hoàn thành bước xác thực bảo mật!';
                if ($isAjax) {
                    http_response_code(403);
                    header('Content-Type: application/json; charset=UTF-8');
                    echo json_encode(['success' => false, 'message' => $msg, 'redirect_step' => 1], JSON_UNESCAPED_UNICODE);
                    exit();
                }
                $_SESSION['forgot_error'] = $msg;
                header('Location: ' . url('/auth/forgot-password'));
                exit();
            }

            $newPassword = trim($_POST['new_password'] ?? '');
            $confirmPassword = trim($_POST['confirm_password'] ?? '');

            if (mb_strlen($newPassword) < 6) {
                $msg = 'Mật khẩu mới phải có tối thiểu 6 ký tự!';
                if ($isAjax) {
                    http_response_code(400);
                    header('Content-Type: application/json; charset=UTF-8');
                    echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                    exit();
                }
                $_SESSION['forgot_error'] = $msg;
                header('Location: ' . url('/auth/forgot-password?step=3'));
                exit();
            }

            if ($newPassword !== $confirmPassword) {
                $msg = 'Mật khẩu xác nhận không khớp!';
                if ($isAjax) {
                    http_response_code(400);
                    header('Content-Type: application/json; charset=UTF-8');
                    echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                    exit();
                }
                $_SESSION['forgot_error'] = $msg;
                header('Location: ' . url('/auth/forgot-password?step=3'));
                exit();
            }

            $updated = UserAccount::updatePassword($accountId, $newPassword);
            if ($updated) {
                unset($_SESSION['forgot_account_id'], $_SESSION['forgot_verified'], $_SESSION['forgot_step']);
                $msg = 'Đặt lại mật khẩu thành công! Bạn có thể đăng nhập ngay với mật khẩu mới.';
                if ($isAjax) {
                    header('Content-Type: application/json; charset=UTF-8');
                    echo json_encode([
                        'success' => true,
                        'message' => $msg,
                        'redirect' => url('/auth/login')
                    ], JSON_UNESCAPED_UNICODE);
                    exit();
                }
                $_SESSION['flash_msg'] = $msg;
                header('Location: ' . url('/auth/login'));
                exit();
            } else {
                $msg = 'Lỗi hệ thống khi cập nhật mật khẩu, vui lòng thử lại sau!';
                if ($isAjax) {
                    http_response_code(500);
                    header('Content-Type: application/json; charset=UTF-8');
                    echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                    exit();
                }
                $_SESSION['forgot_error'] = $msg;
                header('Location: ' . url('/auth/forgot-password?step=3'));
                exit();
            }
        }
    }

    /**
     * Ẩn danh chuỗi họ tên hoặc số điện thoại để hiển thị an toàn
     */
    private function maskString($str, $type = 'phone') {
        if (empty($str)) return '';
        $str = trim($str);
        if ($type === 'phone') {
            $len = strlen($str);
            if ($len >= 7) {
                return substr($str, 0, 4) . '***' . substr($str, -3);
            }
            return substr($str, 0, 2) . '***';
        }
        $words = explode(' ', $str);
        if (count($words) > 1) {
            $last = array_pop($words);
            return implode(' ', $words) . ' ' . mb_substr($last, 0, 1, 'UTF-8') . '***';
        }
        return mb_substr($str, 0, 2, 'UTF-8') . '***';
    }

    public function showChangePassword() {
        self::checkAuth();
        $error = $_SESSION['change_pwd_error'] ?? null;
        $success = $_SESSION['change_pwd_success'] ?? null;
        unset($_SESSION['change_pwd_error'], $_SESSION['change_pwd_success']);
        $pageTitle = 'Đổi mật khẩu - JobLink';
        require_once __DIR__ . '/change_password.php';
    }

    public function handleChangePassword() {
        $currentUser = self::checkAuth();
        $currentPassword = trim($_POST['current_password'] ?? '');
        $newPassword = trim($_POST['new_password'] ?? '');
        $confirmPassword = trim($_POST['confirm_password'] ?? '');
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
        $isEmbedded = (!empty($_POST['embedded']) || !empty($_GET['embedded']));
        $pwdRedirect = url('/auth/change-password') . ($isEmbedded ? '?embedded=1' : '');

        if (!$currentPassword || !$newPassword || !$confirmPassword) {
            $msg = 'Vui lòng điền đầy đủ các thông tin!';
            if ($isAjax) {
                http_response_code(400);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $_SESSION['change_pwd_error'] = $msg;
            header('Location: ' . $pwdRedirect);
            exit();
        }

        if ($newPassword !== $confirmPassword) {
            $msg = 'Mật khẩu mới và xác nhận mật khẩu không khớp!';
            if ($isAjax) {
                http_response_code(400);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $_SESSION['change_pwd_error'] = $msg;
            header('Location: ' . $pwdRedirect);
            exit();
        }

        if (strlen($newPassword) < 6) {
            $msg = 'Mật khẩu mới phải có tối thiểu 6 ký tự!';
            if ($isAjax) {
                http_response_code(400);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $_SESSION['change_pwd_error'] = $msg;
            header('Location: ' . $pwdRedirect);
            exit();
        }

        // Kiểm tra mật khẩu hiện tại
        if (!UserAccount::verifyPassword($currentUser['account_id'], $currentPassword)) {
            $msg = 'Mật khẩu hiện tại không chính xác!';
            if ($isAjax) {
                http_response_code(400);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $_SESSION['change_pwd_error'] = $msg;
            header('Location: ' . $pwdRedirect);
            exit();
        }

        $updated = UserAccount::updatePassword($currentUser['account_id'], $newPassword);
        if ($updated) {
            $msg = 'Đổi mật khẩu thành công!';
            if ($isAjax) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => true, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $_SESSION['change_pwd_success'] = $msg;
            header('Location: ' . $pwdRedirect);
            exit();
        } else {
            $msg = 'Có lỗi xảy ra, vui lòng thử lại sau!';
            if ($isAjax) {
                http_response_code(500);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $_SESSION['change_pwd_error'] = $msg;
            header('Location: ' . $pwdRedirect);
            exit();
        }
    }

    public function logout() {
        session_destroy();
        header('Location: ' . url('/auth/login'));
        exit();
    }

    public function seekerDashboard() {
        $user = self::checkRole(['JOB_SEEKER']);
        $seeker = UserSeeker::findByAccountId($user['account_id']);
        if ($seeker) {
            $_SESSION['user']['profile'] = $seeker;
            if (!empty($seeker['avatar_url'])) {
                $_SESSION['user']['avatar_url'] = $seeker['avatar_url'];
            }
            if (!empty($seeker['full_name'])) {
                $_SESSION['user']['display_name'] = $seeker['full_name'];
            }
        }
        $seekerId = $seeker['seeker_id'] ?? 0;

        $appliedJobs = JobRequest::getBySeeker($seekerId);
        $savedJobs = JobSaved::getBySeeker($seekerId);
        $meetings = CandidateMeeting::getBySeeker($seekerId);
        $messages = Message::getInbox($user['account_id']);

        // AI Recommendation engine (tái sử dụng dữ liệu đã nạp để tránh 3+ truy vấn trùng lặp qua WAN)
        $aiRecommendedJobs = AIService::recommendJobsForSeeker($seekerId, 6, [
            'seeker'      => $seeker,
            'applied_ids' => !empty($appliedJobs) ? array_column($appliedJobs, 'job_post_id') : [],
            'saved_ids'   => !empty($savedJobs) ? array_column($savedJobs, 'job_post_id') : [],
        ]);

        $pageTitle = 'Bảng điều khiển người lao động - JobLink';
        require_once __DIR__ . '/../dashboards/seeker_dashboard.php';
    }

    public function employerDashboard() {
        $user = self::checkRole(['EMPLOYER_ADMIN']);
        $employer = UserEmployer::findByAccountId($user['account_id']);
        if ($employer) {
            $_SESSION['user']['profile'] = $employer;
            if (!empty($employer['avatar_url'])) {
                $_SESSION['user']['avatar_url'] = $employer['avatar_url'];
            }
            if (!empty($employer['employer_name'])) {
                $_SESSION['user']['display_name'] = $employer['employer_name'];
            }
        }
        $employerId = $employer['employer_id'] ?? 0;

        $jobs = JobPost::getByEmployer($employerId);
        $applications = JobRequest::getByEmployer($employerId);
        $meetings = CandidateMeeting::getByEmployer($employerId);
        $reviews = Review::getByEmployer($employerId);

        // Lấy danh sách tin tuyển dụng đang mở và ứng viên đề xuất AI
        $activeJobs = array_values(array_filter($jobs ?? [], fn($j) => ($j['post_status'] ?? '') === 'approved'));
        $selectedJobId = intval($_GET['job_id'] ?? ($activeJobs[0]['job_post_id'] ?? 0));
        $threshold = intval($_GET['threshold'] ?? 70);
        if ($threshold < 30 || $threshold > 100) $threshold = 70;

        require_once __DIR__ . '/../profiles/EmployerCriteria.php';
        $employerCriteriaList = EmployerCriteria::getByEmployer($employerId);

        $aiCandidates = [];
        if ($selectedJobId > 0) {
            AIService::seedJobsCache($jobs ?? [], $employer);
            $aiCandidates = AIService::matchCandidatesForJob($selectedJobId, 30, $applications ?? []);
        }

        // Tách theo hạn mức % tương thích
        $qualifiedCandidates = [];
        $unqualifiedCandidates = [];
        foreach ($aiCandidates as $cand) {
            if (($cand['ai_match_score'] ?? 0) >= $threshold) {
                $qualifiedCandidates[] = $cand;
            } else {
                $unqualifiedCandidates[] = $cand;
            }
        }

        $pageTitle = 'Bảng điều khiển nhà tuyển dụng - JobLink';
        require_once __DIR__ . '/../dashboards/employer_dashboard.php';
    }

    public function adminDashboard() {
        $currentUser = self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        $db = Database::getConnection();

        // Thống kê nhanh tài khoản & đánh giá bằng GROUP BY (thay vì tải toàn bộ hàng của 2 bảng lớn)
        $seekerCount = 0;
        $employerCount = 0;
        $adminCount = 0;
        $totalAccountsCount = 0;
        $employerReviewsCount = 0;
        $candidateReviewsCount = 0;
        $approvedReviewsCount = 0;

        if ($db) {
            try {
                // Gộp thống kê tài khoản + đánh giá thành 1 câu UNION ALL (tiết kiệm 1 round-trip WAN)
                $statRows = $db->query("
                    SELECT 'acc' AS kind, r.role_code AS grp, COUNT(*) AS cnt
                    FROM user_accounts a
                    JOIN user_roles r ON a.user_role_id = r.user_role_id
                    GROUP BY r.role_code
                    UNION ALL
                    SELECT 'rev' AS kind, COALESCE(review_type, 'employer_review') AS grp, COUNT(*) AS cnt
                    FROM reviews
                    GROUP BY review_type
                ")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($statRows as $sr) {
                    $cnt = intval($sr['cnt']);
                    if ($sr['kind'] === 'acc') {
                        $totalAccountsCount += $cnt;
                        $rc = $sr['grp'] ?? '';
                        if ($rc === 'JOB_SEEKER') $seekerCount += $cnt;
                        elseif ($rc === 'EMPLOYER_ADMIN') $employerCount += $cnt;
                        elseif (in_array($rc, ['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF'], true)) $adminCount += $cnt;
                    } else {
                        $approvedReviewsCount += $cnt;
                        if (($sr['grp'] ?? 'employer_review') === 'employer_review') {
                            $employerReviewsCount += $cnt;
                        } else {
                            $candidateReviewsCount += $cnt;
                        }
                    }
                }
            } catch (PDOException $e) {
                error_log("[adminDashboard aggregate Error] " . $e->getMessage());
            }
        }
        $accounts = $totalAccountsCount > 0 ? array_fill(0, $totalAccountsCount, null) : [];
        $reviews = $approvedReviewsCount > 0 ? array_fill(0, $approvedReviewsCount, null) : [];

        $employers = UserEmployer::all();
        $jobPosts = JobPost::all();
        $inboxMessages = Message::getInbox($currentUser['account_id'] ?? 1, 5);

        // Thống kê chi tiết tin tuyển dụng
        $pendingJobs = [];
        $approvedJobsCount = 0;
        $rejectedJobsCount = 0;
        $jobTypeStats = ['full_time' => 0, 'part_time' => 0, 'temporary' => 0];
        foreach ($jobPosts as $job) {
            $st = $job['post_status'] ?? 'pending';
            if ($st === 'pending') {
                $pendingJobs[] = $job;
            } elseif ($st === 'approved') {
                $approvedJobsCount++;
            } elseif ($st === 'rejected') {
                $rejectedJobsCount++;
            }
            $empType = $job['employment_type'] ?? 'full_time';
            if (isset($jobTypeStats[$empType])) {
                $jobTypeStats[$empType]++;
            }
        }

        // Thống kê doanh nghiệp và GPKD
        $pendingEmployers = [];
        $verifiedEmployersCount = 0;
        $failedEmployersCount = 0;
        foreach ($employers as $emp) {
            $vst = $emp['verification_status'] ?? 'pending';
            if ($vst === 'pending') {
                $pendingEmployers[] = $emp;
            } elseif ($vst === 'verified') {
                $verifiedEmployersCount++;
            } elseif ($vst === 'failed') {
                $failedEmployersCount++;
            }
        }

        // Thống kê đánh giá (hiển thị trực tiếp 2 chiều, không qua bước chờ duyệt)
        $pendingReviews = [];
        $pendingReviewsCount = 0;
        $rejectedReviewsCount = 0;

        $pageTitle = 'Bảng điều khiển quản trị - JobLink Admin';
        $extraCss = ['css/dashboards/dashboard.css'];
        require_once __DIR__ . '/../dashboards/admin_dashboard.php';
    }

    public function seekerProfile() {
        $user = self::checkRole(['JOB_SEEKER']);
        $seeker = UserSeeker::findByAccountId($user['account_id']);
        if (!$seeker) {
            UserSeeker::createDefault($user['account_id'], $user['username'] ?? '', $user['email'] ?? '');
            $seeker = UserSeeker::findByAccountId($user['account_id']);
        }
        $profileAdvice = AIService::optimizeProfileAdvice($seeker, false);
        require_once __DIR__ . '/../../../services/ProfileHistoryService.php';
        $historyLogs = ProfileHistoryService::getHistoryForTarget('SEEKER', $seeker['seeker_id'], 50);
        $pageTitle = 'Quản lý hồ sơ Cá nhân và Tối Ưu AI - JobLink';
        require_once __DIR__ . '/../profiles/seeker_profile.php';
    }

    public function updateSeekerProfile() {
        $user = self::checkRole(['JOB_SEEKER']);
        $seeker = UserSeeker::findByAccountId($user['account_id']);
        if (!$seeker) {
            UserSeeker::createDefault($user['account_id'], $user['username'] ?? '', $user['email'] ?? '');
            $seeker = UserSeeker::findByAccountId($user['account_id']);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $seeker) {
            $oldData = UserSeeker::findById($seeker['seeker_id']);

            // Xử lý skill_proofs nếu submit dạng form mảng
            $skillProofsJson = trim($_POST['skill_proofs'] ?? ($seeker['skill_proofs'] ?? ''));
            if (!empty($_POST['proof_name']) && is_array($_POST['proof_name'])) {
                $proofsList = [];
                foreach ($_POST['proof_name'] as $idx => $pName) {
                    $pName = trim($pName);
                    if ($pName !== '') {
                        $proofsList[] = [
                            'name' => $pName,
                            'issuer' => trim($_POST['proof_issuer'][$idx] ?? ''),
                            'year' => trim($_POST['proof_year'][$idx] ?? ''),
                            'link' => trim($_POST['proof_link'][$idx] ?? '')
                        ];
                    }
                }
                $skillProofsJson = !empty($proofsList) ? json_encode($proofsList, JSON_UNESCAPED_UNICODE) : '';
            }

            // Xử lý work_history nếu submit dạng form mảng
            $workHistoryJson = trim($_POST['work_history'] ?? ($seeker['work_history'] ?? ''));
            if (!empty($_POST['work_company']) && is_array($_POST['work_company'])) {
                $workList = [];
                foreach ($_POST['work_company'] as $idx => $wCompany) {
                    $wCompany = trim($wCompany);
                    if ($wCompany !== '') {
                        $workList[] = [
                            'company_name' => $wCompany,
                            'position' => trim($_POST['work_position'][$idx] ?? ''),
                            'start_date' => trim($_POST['work_start'][$idx] ?? ''),
                            'end_date' => trim($_POST['work_end'][$idx] ?? ''),
                            'description' => trim($_POST['work_desc'][$idx] ?? '')
                        ];
                    }
                }
                $workHistoryJson = !empty($workList) ? json_encode($workList, JSON_UNESCAPED_UNICODE) : '';
            }

            require_once __DIR__ . '/../../../helpers/functions.php';

            // Xử lý đổi email tài khoản nếu có
            if (isset($_POST['email'])) {
                $newEmail = trim($_POST['email']);
                if (!empty($newEmail) && $newEmail !== ($user['email'] ?? '')) {
                    if (UserAccount::isEmailExists($newEmail, $user['account_id'])) {
                        $_SESSION['flash_msg'] = 'Địa chỉ email này đã có tài khoản khác sử dụng!';
                        $_SESSION['flash_type'] = 'danger';
                        header('Location: ' . url('/seeker/profile'));
                        exit();
                    }
                    UserAccount::updateAccountInfo($user['account_id'], ['email' => $newEmail]);
                    $_SESSION['user']['email'] = $newEmail;
                }
            }

            // Xử lý tải ảnh đại diện nếu có
            $avatarUrl = $seeker['avatar_url'] ?? null;
            if (!empty($_FILES['avatar_file']['name'])) {
                $uploadRes = uploadAvatarFile('avatar_file', 'seekers', $user['account_id']);
                if ($uploadRes['success']) {
                    $avatarUrl = $uploadRes['url'];
                    $_SESSION['user']['avatar_url'] = $uploadRes['url'];
                }
            }

            $updatePayload = [
                'full_name' => trim($_POST['full_name'] ?? ($seeker['full_name'] ?? $user['username'])),
                'date_of_birth' => trim($_POST['date_of_birth'] ?? ''),
                'gender' => trim($_POST['gender'] ?? 'Nam'),
                'phone_number' => trim($_POST['phone_number'] ?? ''),
                'address' => trim($_POST['address'] ?? ''),
                'skills' => trim($_POST['skills'] ?? ''),
                'skill_proofs' => $skillProofsJson,
                'experience_years' => intval($_POST['experience_years'] ?? 0),
                'experience_summary' => trim($_POST['experience_summary'] ?? ''),
                'work_history' => $workHistoryJson,
                'desired_position' => trim($_POST['desired_position'] ?? ''),
                'expected_salary' => !empty($_POST['expected_salary']) ? parseSalaryAmount($_POST['expected_salary']) : null,
                'preferred_employment_type' => normalizePreferredEmploymentType($_POST['preferred_employment_type'] ?? 'full_time'),
                'preferred_location' => trim($_POST['preferred_location'] ?? ''),
                'bio' => trim($_POST['bio'] ?? ''),
                'education_level' => trim($_POST['education_level'] ?? ''),
                'email' => trim($_POST['email'] ?? ($seeker['email'] ?? ($user['email'] ?? ''))),
                'id_card_number' => trim($_POST['id_card_number'] ?? ($seeker['id_card_number'] ?? ''))
            ];
            if ($avatarUrl) {
                $updatePayload['avatar_url'] = $avatarUrl;
            }

            UserSeeker::update($seeker['seeker_id'], $updatePayload);

            $newData = UserSeeker::findById($seeker['seeker_id']);
            require_once __DIR__ . '/../../../services/ProfileHistoryService.php';
            ProfileHistoryService::logChanges('SEEKER', $seeker['seeker_id'], $seeker['account_id'], $oldData, $newData, $user);

            $_SESSION['flash_msg'] = 'Cập nhật thông tin hồ sơ và kỹ năng thành công! Điểm đề xuất AI đã được tối ưu hóa.';
            $_SESSION['user']['display_name'] = trim($_POST['full_name'] ?? ($seeker['full_name'] ?? $user['username']));
            $_SESSION['user']['profile'] = $newData;
            if (!empty($newData['avatar_url'])) {
                $_SESSION['user']['avatar_url'] = $newData['avatar_url'];
            }
        }
        $emb = (!empty($_POST['embedded']) || !empty($_GET['embedded'])) ? '?embedded=1' : '';
        header('Location: ' . url('/seeker/profile' . $emb));
        exit();
    }


    public function aiOptimizeProfile() {
        $user = self::checkRole(['JOB_SEEKER']);
        $seeker = UserSeeker::findByAccountId($user['account_id']);
        $advice = AIService::optimizeProfileAdvice($seeker, true);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['success' => true, 'data' => $advice], JSON_UNESCAPED_UNICODE);
        exit();
    }

    public function aiJobFitModal($jobId) {
        $user = self::checkRole(['JOB_SEEKER']);
        $seeker = UserSeeker::findByAccountId($user['account_id']);
        $analysis = AIService::analyzeJobFit($seeker['seeker_id'], $jobId, true);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['success' => true, 'data' => $analysis], JSON_UNESCAPED_UNICODE);
        exit();
    }

    public function employerProfile() {
        $user = self::checkRole(['EMPLOYER_ADMIN']);
        $employer = UserEmployer::findByAccountId($user['account_id']);
        if ($employer) {
            $_SESSION['user']['profile'] = $employer;
            if (!empty($employer['avatar_url'])) {
                $_SESSION['user']['avatar_url'] = $employer['avatar_url'];
            }
            if (!empty($employer['employer_name'])) {
                $_SESSION['user']['display_name'] = $employer['employer_name'];
            }
        }
        require_once __DIR__ . '/../../../services/ProfileHistoryService.php';
        $historyLogs = $employer ? ProfileHistoryService::getHistoryForTarget('EMPLOYER', $employer['employer_id'], 50) : [];
        $pageTitle = 'Cấu hình hồ sơ công ty và GPKD - JobLink';
        require_once __DIR__ . '/../profiles/employer_profile.php';
    }

    public function updateEmployerProfile() {
        $user = self::checkRole(['EMPLOYER_ADMIN']);
        $employer = UserEmployer::findByAccountId($user['account_id']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $employer) {
            $oldData = UserEmployer::findById($employer['employer_id']);

            // Xử lý danh sách các cơ sở / chi nhánh khác
            $branchesData = [];
            if (!empty($_POST['branches']) && is_array($_POST['branches'])) {
                foreach ($_POST['branches'] as $b) {
                    $name = trim($b['name'] ?? '');
                    $address = trim($b['address'] ?? '');
                    $phone = trim($b['phone'] ?? '');
                    $mapUrl = trim($b['map_url'] ?? '');

                    if (!empty($name) || !empty($address)) {
                        $branchesData[] = [
                            'name' => $name ?: 'Cơ sở chi nhánh',
                            'address' => $address,
                            'phone' => $phone,
                            'map_url' => $mapUrl ?: getGoogleMapsUrl($address)
                        ];
                    }
                }
            }
            $branchesJson = !empty($branchesData) ? json_encode($branchesData, JSON_UNESCAPED_UNICODE) : null;

            // Xử lý danh sách ca làm việc mẫu của doanh nghiệp
            $shiftsData = [];
            if (!empty($_POST['work_shifts']) && is_array($_POST['work_shifts'])) {
                foreach ($_POST['work_shifts'] as $s) {
                    $name = trim($s['name'] ?? '');
                    $time = trim($s['time'] ?? '');
                    if (empty($time) && (!empty($s['start_time']) || !empty($s['end_time']))) {
                        $st = trim($s['start_time'] ?? '');
                        $et = trim($s['end_time'] ?? '');
                        $time = ($st && $et) ? ($st . ' - ' . $et) : ($st ?: $et);
                    }
                    $desc = trim($s['description'] ?? '');
                    if (!empty($name) || !empty($time)) {
                        $shiftsData[] = [
                            'name' => $name ?: 'Ca làm việc',
                            'time' => $time,
                            'description' => $desc
                        ];
                    }
                }
            }
            $shiftsJson = !empty($shiftsData) ? json_encode($shiftsData, JSON_UNESCAPED_UNICODE) : null;

            $empName = trim($_POST['employer_name'] ?? '');
            if (empty($empName)) {
                $empName = !empty($employer['employer_name']) ? $employer['employer_name'] : 'doanh nghiệp';
            }

            require_once __DIR__ . '/../../../helpers/functions.php';

            $avatarUrl = $employer['avatar_url'] ?? null;
            if (!empty($_FILES['avatar_file']['name'])) {
                $uploadRes = uploadAvatarFile('avatar_file', 'employers', $user['account_id']);
                if ($uploadRes['success']) {
                    $avatarUrl = $uploadRes['url'];
                    $_SESSION['user']['avatar_url'] = $uploadRes['url'];
                }
            }

            $updatePayload = [
                'employer_name' => $empName,
                'employer_type' => trim($_POST['employer_type'] ?? ($employer['employer_type'] ?? 'enterprise')),
                'representative_name' => trim($_POST['representative_name'] ?? ''),
                'business_license_number' => trim($_POST['business_license_number'] ?? ''),
                'contact_email' => trim($_POST['contact_email'] ?? ''),
                'phone_number' => trim($_POST['phone_number'] ?? ''),
                'address' => trim($_POST['address'] ?? ''),
                'map_url' => trim($_POST['map_url'] ?? ''),
                'branches' => $branchesJson,
                'work_shifts' => $shiftsJson,
                'website_url' => trim($_POST['website_url'] ?? ''),
                'business_field' => trim($_POST['business_field'] ?? '')
            ];
            if ($avatarUrl) {
                $updatePayload['avatar_url'] = $avatarUrl;
            }

            UserEmployer::update($employer['employer_id'], $updatePayload);

            $newData = UserEmployer::findById($employer['employer_id']);
            require_once __DIR__ . '/../../../services/ProfileHistoryService.php';
            ProfileHistoryService::logChanges('EMPLOYER', $employer['employer_id'], $employer['account_id'], $oldData, $newData, $user);

            $_SESSION['user']['display_name'] = $empName;
            $_SESSION['user']['profile'] = $newData;
            if (!empty($newData['avatar_url'])) {
                $_SESSION['user']['avatar_url'] = $newData['avatar_url'];
            }
            $_SESSION['flash_msg'] = 'Cập nhật hồ sơ công ty, hệ thống cơ sở và ca làm việc thành công!';
        }
        $emb = (!empty($_POST['embedded']) || !empty($_GET['embedded'])) ? '?embedded=1' : '';
        header('Location: ' . url('/employer/company-profile' . $emb));
        exit();
    }

    public function apiSaveWorkShifts() {
        header('Content-Type: application/json; charset=UTF-8');
        $user = self::checkRole(['EMPLOYER_ADMIN']);
        $employer = UserEmployer::findByAccountId($user['account_id']);

        if (!$employer) {
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy hồ sơ nhà tuyển dụng']);
            exit();
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            $input = $_POST;
        }

        // Lấy danh sách ca hiện tại
        $currentShifts = UserEmployer::getWorkShifts($employer['employer_id']);

        // Nếu gửi 1 ca mới cần thêm vào:
        if (!empty($input['action']) && $input['action'] === 'add_single') {
            $name = trim($input['name'] ?? '');
            $time = trim($input['time'] ?? '');
            if (empty($time) && (!empty($input['start_time']) || !empty($input['end_time']))) {
                $st = trim($input['start_time'] ?? '');
                $et = trim($input['end_time'] ?? '');
                $time = ($st && $et) ? ($st . ' - ' . $et) : ($st ?: $et);
            }
            $desc = trim($input['description'] ?? '');

            if (empty($name) && empty($time)) {
                echo json_encode(['success' => false, 'message' => 'Vui lòng nhập tên ca hoặc khung giờ']);
                exit();
            }

            $newShift = [
                'name' => $name ?: 'Ca làm việc',
                'time' => $time,
                'description' => $desc
            ];

            // Tránh trùng lặp
            $exists = false;
            foreach ($currentShifts as $cs) {
                if (mb_strtolower($cs['name']) === mb_strtolower($newShift['name']) && $cs['time'] === $newShift['time']) {
                    $exists = true;
                    break;
                }
            }
            if (!$exists) {
                $currentShifts[] = $newShift;
            }

            $oldData = UserEmployer::findById($employer['employer_id']);
            UserEmployer::saveWorkShifts($employer['employer_id'], $currentShifts);
            $newData = UserEmployer::findById($employer['employer_id']);
            require_once __DIR__ . '/../../../services/ProfileHistoryService.php';
            ProfileHistoryService::logChanges('EMPLOYER', $employer['employer_id'], $employer['account_id'], $oldData, $newData, $user);

            $label = $newShift['name'] . (!empty($newShift['time']) ? ' (' . $newShift['time'] . ')' : '');
            echo json_encode([
                'success' => true,
                'message' => 'Thêm ca làm việc thành công',
                'shift' => $newShift,
                'label' => $label,
                'shifts' => $currentShifts
            ]);
            exit();
        }

        // Nếu gửi toàn bộ mảng shifts
        if (isset($input['shifts']) && is_array($input['shifts'])) {
            $cleaned = [];
            foreach ($input['shifts'] as $s) {
                $name = trim($s['name'] ?? '');
                $time = trim($s['time'] ?? '');
                $desc = trim($s['description'] ?? '');
                if (!empty($name) || !empty($time)) {
                    $cleaned[] = [
                        'name' => $name ?: 'Ca làm việc',
                        'time' => $time,
                        'description' => $desc
                    ];
                }
            }
            $oldData = UserEmployer::findById($employer['employer_id']);
            UserEmployer::saveWorkShifts($employer['employer_id'], $cleaned);
            $newData = UserEmployer::findById($employer['employer_id']);
            require_once __DIR__ . '/../../../services/ProfileHistoryService.php';
            ProfileHistoryService::logChanges('EMPLOYER', $employer['employer_id'], $employer['account_id'], $oldData, $newData, $user);

            echo json_encode([
                'success' => true,
                'message' => 'Lưu danh sách ca làm việc thành công',
                'shifts' => $cleaned
            ]);
            exit();
        }

        echo json_encode(['success' => false, 'message' => 'Yêu cầu không hợp lệ']);
        exit();
    }

    /**
     * API: Lấy danh sách tiêu chí tương thích của Nhà tuyển dụng
     */
    public function apiGetMatchingCriteria() {
        header('Content-Type: application/json; charset=UTF-8');
        $user = self::checkRole(['EMPLOYER_ADMIN']);
        $employer = UserEmployer::findByAccountId($user['account_id']);
        if (!$employer) {
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy hồ sơ nhà tuyển dụng']);
            exit();
        }

        require_once __DIR__ . '/../profiles/EmployerCriteria.php';
        $criteria = EmployerCriteria::getByEmployer($employer['employer_id']);
        echo json_encode(['success' => true, 'criteria' => $criteria]);
        exit();
    }

    /**
     * API: Bật / tắt 1 tiêu chí (chọn hoặc bỏ chọn lọc)
     */
    public function apiToggleMatchingCriteria() {
        header('Content-Type: application/json; charset=UTF-8');
        $user = self::checkRole(['EMPLOYER_ADMIN']);
        $employer = UserEmployer::findByAccountId($user['account_id']);
        if (!$employer) {
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy hồ sơ nhà tuyển dụng']);
            exit();
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $criteriaId = intval($input['criteria_id'] ?? 0);
        $isActive = intval($input['is_active'] ?? 0);

        require_once __DIR__ . '/../profiles/EmployerCriteria.php';
        $ok = EmployerCriteria::toggle($criteriaId, $employer['employer_id'], $isActive);
        echo json_encode([
            'success' => (bool)$ok,
            'message' => $ok ? 'Đã cập nhật trạng thái tiêu chí' : 'Lỗi khi cập nhật tiêu chí'
        ]);
        exit();
    }

    /**
     * API: Thêm tiêu chí tuyển dụng mới riêng cho Nhà tuyển dụng
     */
    public function apiAddMatchingCriteria() {
        header('Content-Type: application/json; charset=UTF-8');
        $user = self::checkRole(['EMPLOYER_ADMIN']);
        $employer = UserEmployer::findByAccountId($user['account_id']);
        if (!$employer) {
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy hồ sơ nhà tuyển dụng']);
            exit();
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $name = trim($input['criteria_name'] ?? '');
        $desc = trim($input['criteria_desc'] ?? '');

        if (empty($name)) {
            echo json_encode(['success' => false, 'message' => 'Vui lòng nhập tên tiêu chí mới']);
            exit();
        }

        require_once __DIR__ . '/../profiles/EmployerCriteria.php';
        $newId = EmployerCriteria::add($employer['employer_id'], $name, $desc);
        if ($newId) {
            echo json_encode([
                'success' => true,
                'message' => 'Đã thêm tiêu chí mới thành công!',
                'criterion' => [
                    'criteria_id'   => $newId,
                    'employer_id'   => $employer['employer_id'],
                    'criteria_key'  => null,
                    'criteria_name' => $name,
                    'criteria_desc' => $desc,
                    'is_active'     => 1,
                    'is_custom'     => 1
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Không thể thêm tiêu chí, vui lòng thử lại']);
        }
        exit();
    }

    /**
     * API: Xóa 1 tiêu chí khỏi danh sách của Nhà tuyển dụng
     */
    public function apiDeleteMatchingCriteria() {
        header('Content-Type: application/json; charset=UTF-8');
        $user = self::checkRole(['EMPLOYER_ADMIN']);
        $employer = UserEmployer::findByAccountId($user['account_id']);
        if (!$employer) {
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy hồ sơ nhà tuyển dụng']);
            exit();
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $criteriaId = intval($input['criteria_id'] ?? 0);

        require_once __DIR__ . '/../profiles/EmployerCriteria.php';
        $ok = EmployerCriteria::delete($criteriaId, $employer['employer_id']);
        echo json_encode([
            'success' => (bool)$ok,
            'message' => $ok ? 'Đã xóa tiêu chí thành công' : 'Không thể xóa tiêu chí'
        ]);
        exit();
    }

    /**
     * API: Khôi phục danh sách tiêu chí về mặc định
     */
    public function apiResetMatchingCriteria() {
        header('Content-Type: application/json; charset=UTF-8');
        $user = self::checkRole(['EMPLOYER_ADMIN']);
        $employer = UserEmployer::findByAccountId($user['account_id']);
        if (!$employer) {
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy hồ sơ nhà tuyển dụng']);
            exit();
        }

        require_once __DIR__ . '/../profiles/EmployerCriteria.php';
        $ok = EmployerCriteria::resetDefaults($employer['employer_id']);
        $criteria = EmployerCriteria::getByEmployer($employer['employer_id']);
        echo json_encode([
            'success'  => (bool)$ok,
            'message'  => $ok ? 'Đã khôi phục bộ tiêu chí mặc định thành công!' : 'Lỗi khi khôi phục',
            'criteria' => $criteria
        ]);
        exit();
    }

    /**
     * Lưu cấu hình tiêu chí đối sánh riêng cho một công việc cụ thể
     */
    public function apiSaveJobMatchingCriteria() {
        header('Content-Type: application/json; charset=UTF-8');
        $user = self::checkRole(['EMPLOYER_ADMIN']);
        $employer = UserEmployer::findByAccountId($user['account_id']);
        if (!$employer) {
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy hồ sơ nhà tuyển dụng']);
            exit();
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $jobPostId = intval($input['job_post_id'] ?? 0);
        $activeCriteria = $input['active_criteria'] ?? [];
        if ($jobPostId <= 0 || !is_array($activeCriteria)) {
            echo json_encode(['success' => false, 'message' => 'Thông tin công việc hoặc tiêu chí không hợp lệ']);
            exit();
        }

        $job = JobPost::findById($jobPostId);
        if (!$job || intval($job['employer_id']) !== intval($employer['employer_id'])) {
            echo json_encode(['success' => false, 'message' => 'Không có quyền cập nhật công việc này']);
            exit();
        }

        $existing = [];
        if (!empty($job['matching_criteria'])) {
            $existing = is_array($job['matching_criteria'])
                ? $job['matching_criteria']
                : (json_decode($job['matching_criteria'], true) ?: []);
        }

        $activeCriteria = array_values(array_unique(array_filter(array_map('strval', $activeCriteria))));
        $existing['active_criteria'] = $activeCriteria;

        $db = Database::getConnection();
        if (!$db) {
            echo json_encode(['success' => false, 'message' => 'Không thể kết nối cơ sở dữ liệu']);
            exit();
        }

        try {
            $stmt = $db->prepare("
                UPDATE job_posts
                SET matching_criteria = :criteria, updated_at = NOW()
                WHERE job_post_id = :job_id AND employer_id = :employer_id
            ");
            $ok = $stmt->execute([
                ':criteria' => json_encode($existing, JSON_UNESCAPED_UNICODE),
                ':job_id' => $jobPostId,
                ':employer_id' => $employer['employer_id']
            ]);
            echo json_encode([
                'success' => (bool)$ok,
                'message' => $ok ? 'Đã lưu tiêu chí cho công việc này' : 'Không thể lưu tiêu chí công việc'
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            error_log('[SaveJobMatchingCriteria Error] ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Không thể lưu tiêu chí công việc']);
        }
        exit();
    }

    public function adminAccounts() {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);

        $search = trim($_GET['q'] ?? '');
        $role = trim($_GET['role'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $sort = trim($_GET['sort'] ?? 'newest');

        // Lấy danh sách tài khoản theo bộ lọc và tìm kiếm
        $accounts = UserAccount::filterAccounts($search, $role, $status, $sort);

        // Tính KPI chips: tái sử dụng $accounts khi không lọc, hoặc 1 câu GROUP BY gọn nhẹ khi có bộ lọc
        if ($search === '' && $role === '' && $status === '') {
            $totalCount = count($accounts);
            $seekerCount = count(array_filter($accounts, fn($a) => ($a['role_code'] ?? '') === 'JOB_SEEKER'));
            $employerCount = count(array_filter($accounts, fn($a) => ($a['role_code'] ?? '') === 'EMPLOYER_ADMIN'));
            $adminStaffCount = count(array_filter($accounts, fn($a) => in_array($a['role_code'] ?? '', ['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF'], true)));
        } else {
            $totalCount = 0; $seekerCount = 0; $employerCount = 0; $adminStaffCount = 0;
            $db = Database::getConnection();
            if ($db) {
                $rows = $db->query("
                    SELECT r.role_code, COUNT(*) AS cnt
                    FROM user_accounts a
                    JOIN user_roles r ON a.user_role_id = r.user_role_id
                    GROUP BY r.role_code
                ")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as $r) {
                    $cnt = intval($r['cnt']);
                    $totalCount += $cnt;
                    if (($r['role_code'] ?? '') === 'JOB_SEEKER') $seekerCount += $cnt;
                    elseif (($r['role_code'] ?? '') === 'EMPLOYER_ADMIN') $employerCount += $cnt;
                    elseif (in_array($r['role_code'] ?? '', ['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF'], true)) $adminStaffCount += $cnt;
                }
            }
        }

        $pageTitle = 'Quản lý tài khoản hệ thống - JobLink Admin';
        require_once __DIR__ . '/../admin/admin_accounts.php';
    }

    public function toggleAccountStatus($id) {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN']);
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

        $account = UserAccount::findById($id);
        if (!$account) {
            if ($isAjax) {
                http_response_code(404);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Không tìm thấy tài khoản!']);
                exit();
            }
            header('Location: ' . url('/admin/accounts'));
            exit();
        }

        // Không cho phép tự khóa tài khoản của chính mình
        if ($account['account_id'] == ($_SESSION['user']['account_id'] ?? 0)) {
            $msg = 'Bạn không thể tự khóa tài khoản đang đăng nhập của chính mình!';
            if ($isAjax) {
                http_response_code(400);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $msg]);
                exit();
            }
            $_SESSION['flash_msg'] = $msg;
            $_SESSION['flash_type'] = 'error';
            header('Location: ' . url('/admin/accounts'));
            exit();
        }

        $newStatus = ($account['account_status'] === 'active') ? 'banned' : 'active';
        UserAccount::updateStatus($id, $newStatus);

        $msg = ($newStatus === 'active')
            ? "Đã mở khóa tài khoản '{$account['username']}' thành công!"
            : "Đã tạm khóa tài khoản '{$account['username']}'!";

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => $msg, 'new_status' => $newStatus]);
            exit();
        }

        $_SESSION['flash_msg'] = $msg;
        $_SESSION['flash_type'] = 'success';
        header('Location: ' . url('/admin/accounts'));
        exit();
    }

    public function getAccountDetailApi($id) {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        $account = UserAccount::findById($id);
        if (!$account) {
            http_response_code(404);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy tài khoản!']);
            exit();
        }

        $profile = null;
        if ($account['role_code'] === 'JOB_SEEKER') {
            $profile = UserSeeker::findByAccountId($id);
        } elseif ($account['role_code'] === 'EMPLOYER_ADMIN') {
            $profile = UserEmployer::findByAccountId($id);
        } elseif (in_array($account['role_code'], ['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF'])) {
            require_once __DIR__ . '/../admin/UserStaff.php';
            $profile = UserStaff::findByAccountId($id);
        }

        $rawAvatar = is_array($profile) ? ($profile['avatar_url'] ?? '') : '';
        $account['avatar_preview_url'] = getAvatarUrl($rawAvatar, $account['role_code'] ?? '');

        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'success' => true,
            'account' => $account,
            'profile' => $profile
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    public function deleteAccount($id) {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN']);
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

        $targetId = intval($id);
        $account = UserAccount::findById($targetId);
        if (!$account) {
            if ($isAjax) {
                http_response_code(404);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => false, 'message' => 'Không tìm thấy tài khoản để xóa!'], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $_SESSION['flash_msg'] = 'Không tìm thấy tài khoản để xóa!';
            $_SESSION['flash_type'] = 'error';
            header('Location: ' . url('/admin/accounts'));
            exit();
        }

        // Không cho phép tự xóa tài khoản của chính mình
        $currentAdminId = intval($_SESSION['user']['account_id'] ?? 0);
        if ($targetId === $currentAdminId) {
            $msg = 'Bạn không thể tự xóa tài khoản quản trị viên đang đăng nhập của chính mình!';
            if ($isAjax) {
                http_response_code(400);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $_SESSION['flash_msg'] = $msg;
            $_SESSION['flash_type'] = 'error';
            header('Location: ' . url('/admin/accounts'));
            exit();
        }

        // 1. Kiểm tra mật khẩu xác nhận của Admin
        $adminPassword = trim($_POST['admin_password'] ?? '');
        if (empty($adminPassword)) {
            $msg = 'Vui lòng nhập mật khẩu tài khoản quản trị viên của bạn để xác nhận xóa vĩnh viễn!';
            if ($isAjax) {
                http_response_code(400);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $_SESSION['flash_msg'] = $msg;
            $_SESSION['flash_type'] = 'error';
            header('Location: ' . url('/admin/accounts'));
            exit();
        }

        $currentAdmin = UserAccount::findById($currentAdminId);
        if (!$currentAdmin || !password_verify($adminPassword, $currentAdmin['password_hash'])) {
            $delLimit = RateLimitService::hit('admin_del_pw', 'acc_' . $currentAdminId, 5, 900, 900, 'nhập sai mật khẩu xác nhận xóa');
            $msg = !$delLimit['allowed']
                ? $delLimit['message']
                : 'Mật khẩu quản trị viên không chính xác! Không thể thực hiện xóa tài khoản.';
            if ($isAjax) {
                http_response_code(!$delLimit['allowed'] ? 429 : 400);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $_SESSION['flash_msg'] = $msg;
            $_SESSION['flash_type'] = 'error';
            header('Location: ' . url('/admin/accounts'));
            exit();
        }
        RateLimitService::reset('admin_del_pw', 'acc_' . $currentAdminId);

        // 2. Thực hiện xóa tài khoản và toàn bộ hồ sơ liên quan
        $result = UserAccount::deleteAccountWithProfiles($targetId);
        if ($result) {
            $msg = "Đã xóa vĩnh viễn tài khoản '{$account['username']}' cùng toàn bộ hồ sơ liên kết thành công!";
            if ($isAjax) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => true, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $_SESSION['flash_msg'] = $msg;
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . url('/admin/accounts'));
            exit();
        } else {
            $msg = 'Đã xảy ra lỗi trong quá trình xóa tài khoản, vui lòng thử lại!';
            if ($isAjax) {
                http_response_code(500);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $_SESSION['flash_msg'] = $msg;
            $_SESSION['flash_type'] = 'error';
            header('Location: ' . url('/admin/accounts'));
        }
    }

    public function getAccountProfileHistoryApi($id) {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        header('Content-Type: application/json; charset=UTF-8');
        require_once __DIR__ . '/../../../services/ProfileHistoryService.php';
        $logs = ProfileHistoryService::getHistoryForAccount(intval($id), 100);
        echo json_encode([
            'success' => true,
            'data' => $logs
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    public function adminUpdateUserProfile($id) {
        $admin = self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || (!empty($_POST['is_ajax']));

        $respondError = function ($errMsg, $httpCode = 400) use ($isAjax) {
            if ($isAjax) {
                http_response_code($httpCode);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => false, 'message' => $errMsg], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $_SESSION['flash_msg'] = $errMsg;
            $_SESSION['flash_type'] = 'danger';
            header('Location: ' . url('/admin/accounts'));
            exit();
        };

        $accountId = intval($id);
        $acc = UserAccount::findById($accountId);
        if (!$acc) {
            $respondError('Không tìm thấy tài khoản!', 404);
        }

        require_once __DIR__ . '/../../../services/ProfileHistoryService.php';
        require_once __DIR__ . '/../admin/UserStaff.php';
        require_once __DIR__ . '/../../../helpers/functions.php';

        try {
            // 1. Cập nhật thông tin tài khoản chung (user_accounts) nếu có thay đổi
            $oldAccountData = [
                'username' => $acc['username'],
                'email' => $acc['email'],
                'account_status' => $acc['account_status'],
                'user_role_id' => $acc['user_role_id']
            ];
            $newAccountData = [];

            if (isset($_POST['username'])) {
                $newUsername = trim($_POST['username']);
                if ($newUsername === '') {
                    $respondError('Tên đăng nhập không được để trống!');
                }
                if ($newUsername !== $acc['username']) {
                    if (UserAccount::isUsernameExists($newUsername, $accountId)) {
                        $respondError('Tên đăng nhập đã tồn tại trong hệ thống!');
                    }
                    $newAccountData['username'] = $newUsername;
                }
            }

            if (isset($_POST['email'])) {
                $newEmail = trim($_POST['email']);
                if ($newEmail === '' || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                    $respondError('Địa chỉ email không hợp lệ!');
                }
                if ($newEmail !== $acc['email']) {
                    if (UserAccount::isEmailExists($newEmail, $accountId)) {
                        $respondError('Địa chỉ email đã tồn tại trong hệ thống!');
                    }
                    $newAccountData['email'] = $newEmail;
                }
            }

            if (!empty($_POST['account_status'])) {
                $rawStatus = strtolower(trim($_POST['account_status']));
                $mappedStatus = ($rawStatus === 'active') ? 'active' : (in_array($rawStatus, ['banned', 'locked', 'suspended']) ? 'banned' : null);
                if ($mappedStatus && $mappedStatus !== strtolower($acc['account_status'] ?? 'active')) {
                    $newAccountData['account_status'] = $mappedStatus;
                }
            }

            if (!empty($_POST['user_role_id']) && in_array($admin['role_code'], ['SUPER_ADMIN', 'SUB_ADMIN'])) {
                $newRoleId = intval($_POST['user_role_id']);
                if ($newRoleId !== intval($acc['user_role_id'])) {
                    $newAccountData['user_role_id'] = $newRoleId;
                }
            }

            if (isset($_POST['new_password']) && trim($_POST['new_password']) !== '') {
                $newPass = trim($_POST['new_password']);
                if (mb_strlen($newPass) < 6) {
                    $respondError('Mật khẩu mới phải có tối thiểu 6 ký tự!');
                }
                $newAccountData['new_password'] = $newPass;
            }

            $accountUpdatedCount = 0;
            if (!empty($newAccountData)) {
                $accOk = UserAccount::updateAccountInfo($accountId, $newAccountData);
                if (!$accOk) {
                    $respondError('Không thể cập nhật thông tin tài khoản gốc!', 500);
                }
                $accountUpdatedCount = ProfileHistoryService::logChanges('ACCOUNT', $accountId, $accountId, $oldAccountData, $newAccountData, $admin);
                if (isset($newAccountData['user_role_id'])) {
                    $acc = UserAccount::findById($accountId) ?: $acc;
                }
            }

            $effectiveRole = $acc['role_code'];

            // 2. Xử lý ảnh đại diện nếu có upload
            $avatarSubfolder = 'seekers';
            if ($effectiveRole === 'EMPLOYER_ADMIN') $avatarSubfolder = 'employers';
            elseif (in_array($effectiveRole, ['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF'])) $avatarSubfolder = 'staffs';

            $uploadedAvatarUrl = null;
            if (!empty($_FILES['avatar_file']['name'])) {
                $uploadRes = uploadAvatarFile('avatar_file', $avatarSubfolder, $accountId);
                if (is_array($uploadRes) && !empty($uploadRes['success'])) {
                    $uploadedAvatarUrl = $uploadRes['url'];
                } else {
                    $respondError($uploadRes['message'] ?? 'Không thể tải lên ảnh đại diện!');
                }
            }

            $updatedCount = $accountUpdatedCount;

            // 3. Cập nhật hồ sơ chi tiết theo Role hiện hành
            if ($effectiveRole === 'JOB_SEEKER') {
                $seeker = UserSeeker::findByAccountId($accountId);
                if (!$seeker) {
                    UserSeeker::createDefault($accountId, $newAccountData['username'] ?? $acc['username'], $newAccountData['email'] ?? $acc['email']);
                    $seeker = UserSeeker::findByAccountId($accountId);
                }
                if (!$seeker) {
                    $respondError('Không thể khởi tạo hồ sơ người lao động!', 500);
                }
                $oldData = $seeker;

                $fullName = trim($_POST['full_name'] ?? ($seeker['full_name'] ?? ''));
                if ($fullName === '') {
                    $respondError('Họ và tên người lao động không được để trống!');
                }

                $updateData = [
                    'full_name' => $fullName,
                    'date_of_birth' => trim($_POST['date_of_birth'] ?? ($seeker['date_of_birth'] ?? '')),
                    'gender' => trim($_POST['gender'] ?? ($seeker['gender'] ?? 'Nam')),
                    'phone_number' => trim($_POST['phone_number'] ?? ($seeker['phone_number'] ?? '')),
                    'address' => trim($_POST['address'] ?? ($seeker['address'] ?? '')),
                    'skills' => trim($_POST['skills'] ?? ($seeker['skills'] ?? '')),
                    'skill_proofs' => $seeker['skill_proofs'] ?? '',
                    'experience_years' => intval($_POST['experience_years'] ?? ($seeker['experience_years'] ?? 0)),
                    'experience_summary' => trim($_POST['experience_summary'] ?? ($seeker['experience_summary'] ?? '')),
                    'work_history' => $seeker['work_history'] ?? '',
                    'desired_position' => trim($_POST['desired_position'] ?? ($seeker['desired_position'] ?? '')),
                    'expected_salary' => !empty($_POST['expected_salary']) ? parseSalaryAmount($_POST['expected_salary']) : ($seeker['expected_salary'] ?? null),
                    'preferred_employment_type' => normalizePreferredEmploymentType($_POST['preferred_employment_type'] ?? ($seeker['preferred_employment_type'] ?? 'full_time')),
                    'preferred_location' => trim($_POST['preferred_location'] ?? ($seeker['preferred_location'] ?? '')),
                    'bio' => trim($_POST['bio'] ?? ($seeker['bio'] ?? '')),
                    'education_level' => trim($_POST['education_level'] ?? ($seeker['education_level'] ?? '')),
                    'email' => trim($_POST['email'] ?? ($seeker['email'] ?? $acc['email'])),
                    'id_card_number' => trim($_POST['id_card_number'] ?? ($seeker['id_card_number'] ?? ''))
                ];

                if ($uploadedAvatarUrl) {
                    $updateData['avatar_url'] = $uploadedAvatarUrl;
                }

                if (!UserSeeker::update($seeker['seeker_id'], $updateData)) {
                    $respondError('Lỗi khi lưu hồ sơ người lao động vào cơ sở dữ liệu!', 500);
                }
                $newData = UserSeeker::findById($seeker['seeker_id']);
                $updatedCount += ProfileHistoryService::logChanges('SEEKER', $seeker['seeker_id'], $accountId, $oldData, $newData, $admin);

            } elseif ($effectiveRole === 'EMPLOYER_ADMIN') {
                $employer = UserEmployer::findByAccountId($accountId);
                if (!$employer) {
                    UserEmployer::createDefault($accountId, $newAccountData['username'] ?? $acc['username'], $newAccountData['email'] ?? $acc['email']);
                    $employer = UserEmployer::findByAccountId($accountId);
                }
                if (!$employer) {
                    $respondError('Không thể khởi tạo hồ sơ nhà tuyển dụng!', 500);
                }
                $oldData = $employer;

                $employerName = trim($_POST['employer_name'] ?? ($employer['employer_name'] ?? ''));
                if ($employerName === '') {
                    $respondError('Tên công ty / đơn vị tuyển dụng không được để trống!');
                }

                $updateData = [
                    'employer_name' => $employerName,
                    'employer_type' => trim($_POST['employer_type'] ?? ($employer['employer_type'] ?? 'enterprise')),
                    'representative_name' => trim($_POST['representative_name'] ?? ($employer['representative_name'] ?? '')),
                    'business_license_number' => trim($_POST['business_license_number'] ?? ($employer['business_license_number'] ?? '')),
                    'contact_email' => trim($_POST['contact_email'] ?? ($_POST['email'] ?? ($employer['contact_email'] ?? ''))),
                    'phone_number' => trim($_POST['phone_number'] ?? ($employer['phone_number'] ?? '')),
                    'address' => trim($_POST['address'] ?? ($employer['address'] ?? '')),
                    'map_url' => trim($_POST['map_url'] ?? ($employer['map_url'] ?? '')),
                    'branches' => $employer['branches'] ?? null,
                    'work_shifts' => $employer['work_shifts'] ?? null,
                    'website_url' => trim($_POST['website_url'] ?? ($employer['website_url'] ?? '')),
                    'business_field' => trim($_POST['business_field'] ?? ($employer['business_field'] ?? ''))
                ];

                if ($uploadedAvatarUrl) {
                    $updateData['avatar_url'] = $uploadedAvatarUrl;
                }

                if (!UserEmployer::updateProfile($employer['employer_id'], $updateData)) {
                    $respondError('Lỗi khi lưu hồ sơ doanh nghiệp vào cơ sở dữ liệu!', 500);
                }
                $newData = UserEmployer::findById($employer['employer_id']);
                $updatedCount += ProfileHistoryService::logChanges('EMPLOYER', $employer['employer_id'], $accountId, $oldData, $newData, $admin);

            } elseif (in_array($effectiveRole, ['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF'])) {
                $staff = UserStaff::findByAccountId($accountId);
                if (!$staff) {
                    UserStaff::createDefault($accountId, trim($_POST['full_name'] ?? $acc['username']), trim($_POST['phone_number'] ?? ''));
                    $staff = UserStaff::findByAccountId($accountId);
                }
                if (!$staff) {
                    $respondError('Không thể khởi tạo hồ sơ nhân sự nội bộ!', 500);
                }
                $oldData = $staff;

                $updateData = [
                    'full_name' => trim($_POST['full_name'] ?? ($staff['full_name'] ?? '')),
                    'department' => trim($_POST['department'] ?? ($staff['department'] ?? '')),
                    'position' => trim($_POST['position'] ?? ($staff['position'] ?? '')),
                    'phone_number' => trim($_POST['phone_number'] ?? ($staff['phone_number'] ?? ''))
                ];

                if ($uploadedAvatarUrl) {
                    $updateData['avatar_url'] = $uploadedAvatarUrl;
                }

                if (!UserStaff::update($staff['staff_id'], $updateData)) {
                    $respondError('Lỗi khi lưu hồ sơ nhân sự nội bộ!', 500);
                }
                $newData = UserStaff::findById($staff['staff_id']);
                $updatedCount += ProfileHistoryService::logChanges('STAFF', $staff['staff_id'], $accountId, $oldData, $newData, $admin);
            }

            $msg = "Đã cập nhật hồ sơ người dùng thành công! Ghi nhận {$updatedCount} trường thay đổi trong lịch sử (Audit trail).";

            if ($isAjax) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode([
                    'success' => true,
                    'message' => $msg,
                    'changes_count' => $updatedCount
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }

            $_SESSION['flash_msg'] = $msg;
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . url('/admin/accounts'));
            exit();
        } catch (Throwable $e) {
            error_log("[AuthController::adminUpdateUserProfile Error] " . $e->getMessage());
            $respondError($e->getMessage() ?: 'Đã xảy ra lỗi khi cập nhật hồ sơ người dùng!', 500);
        }
    }

    public function adminProfileHistory() {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        require_once __DIR__ . '/../../../services/ProfileHistoryService.php';

        $page = intval($_GET['page'] ?? 1);
        $targetType = trim($_GET['target_type'] ?? '');
        $changeType = trim($_GET['change_type'] ?? '');
        $search = trim($_GET['q'] ?? '');
        $sort = trim($_GET['sort'] ?? 'newest');

        $result = ProfileHistoryService::getAllHistory($page, 20, [
            'target_type' => $targetType,
            'change_type' => $changeType,
            'search' => $search,
            'sort' => $sort
        ]);

        $pageTitle = 'Nhật ký và lịch sử thay đổi hồ sơ người dùng (Audit trail) - JobLink Admin';
        require_once __DIR__ . '/../admin/admin_profile_history.php';
    }



    public function adminStaffs() {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        PermissionService::ensureSchema();

        $activeTab = ($_GET['tab'] ?? 'staffs') === 'accounts' ? 'accounts' : 'staffs';

        // Bộ lọc Tab 1: Nhân viên nội bộ
        $staffFilters = [
            'q'           => trim($_GET['q'] ?? ''),
            'department'  => trim($_GET['department'] ?? ''),
            'work_status' => trim($_GET['work_status'] ?? ''),
            'link_status' => trim($_GET['link_status'] ?? ''),
            'sort'        => trim($_GET['sort'] ?? 'id_asc')
        ];

        // Bộ lọc Tab 2: Tài khoản đăng nhập nhân viên
        $accFilters = [
            'q'              => trim($_GET['aq'] ?? ''),
            'role_code'      => trim($_GET['arole'] ?? ''),
            'account_status' => trim($_GET['astatus'] ?? ''),
            'permission'     => trim($_GET['aperm'] ?? ''),
            'link_status'    => trim($_GET['alink'] ?? ''),
            'sort'           => trim($_GET['asort'] ?? 'oldest')
        ];

        $hasStaffFilter = ($staffFilters['q'] !== '' || $staffFilters['department'] !== '' || $staffFilters['work_status'] !== '' || $staffFilters['link_status'] !== '');
        $hasAccFilter = ($accFilters['q'] !== '' || $accFilters['role_code'] !== '' || $accFilters['account_status'] !== '' || $accFilters['permission'] !== '' || $accFilters['link_status'] !== '');

        $staffs = UserStaff::allWithAccounts($staffFilters);
        $allStaffs = $hasStaffFilter ? UserStaff::allWithAccounts(['sort' => 'id_asc']) : $staffs;

        // Lấy danh sách phòng ban trực tiếp từ $allStaffs thay vì gửi thêm 1 câu SQL DISTINCT qua mạng
        $deptSet = [];
        foreach ($allStaffs as $stRow) {
            $d = trim((string)($stRow['department'] ?? ''));
            if ($d !== '') $deptSet[$d] = true;
        }
        $departments = array_keys($deptSet);
        sort($departments);

        $staffAccounts = UserStaff::getStaffAccounts($accFilters);
        $allStaffAccounts = $hasAccFilter ? UserStaff::getStaffAccounts(['sort' => 'oldest']) : $staffAccounts;

        // Vai trò hệ thống dành cho nhân viên nội bộ
        $systemRoles = array_values(array_filter(UserRole::all(), function($r) {
            return PermissionService::isSystemStaffRole($r['role_code'] ?? '');
        }));

        $permissionCatalog = PermissionService::getCatalog();
        $permissionGroups = PermissionService::getGroupedCatalog();
        $roleDefaultPerms = [
            'SUPER_ADMIN' => PermissionService::getDefaultPermissionsForRole('SUPER_ADMIN'),
            'SUB_ADMIN'   => PermissionService::getDefaultPermissionsForRole('SUB_ADMIN'),
            'CSKH_STAFF'  => PermissionService::getDefaultPermissionsForRole('CSKH_STAFF'),
        ];

        $pageTitle = 'Quản lý nhân viên nội bộ & Phân quyền - JobLink Admin';
        require_once __DIR__ . '/../admin/admin_staffs.php';
    }

    private function uploadStaffAvatarIfPresent($fileKey = 'avatar_file') {
        if (empty($_FILES[$fileKey]['tmp_name']) || ($_FILES[$fileKey]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($_FILES[$fileKey]['name'] ?? '', PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExt, true)) {
            return null;
        }
        $uploadDir = __DIR__ . '/../../uploads/avatars/admin/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }
        $filename = 'staff_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
        if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $uploadDir . $filename)) {
            return 'uploads/avatars/admin/' . $filename;
        }
        return null;
    }

    private function respondStaffJson($ok, $message, $extra = [], $statusCode = 200, $redirectTab = 'staffs') {
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
        if ($isAjax) {
            http_response_code($ok ? 200 : $statusCode);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(array_merge(['success' => $ok, 'message' => $message], $extra), JSON_UNESCAPED_UNICODE);
            exit();
        }
        $_SESSION['flash_msg'] = $message;
        $_SESSION['flash_type'] = $ok ? 'success' : 'error';
        header('Location: ' . url('/admin/staffs?tab=' . urlencode($redirectTab)));
        exit();
    }

    public function createStaff() {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        PermissionService::ensureSchema();

        $fullName = trim($_POST['full_name'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $position = trim($_POST['position'] ?? '');
        $phone = trim($_POST['phone_number'] ?? '');
        $workStatus = trim($_POST['work_status'] ?? 'active');
        $accountId = intval($_POST['account_id'] ?? 0);

        if ($fullName === '') {
            $this->respondStaffJson(false, 'Vui lòng nhập họ và tên nhân viên!', [], 400, 'staffs');
        }

        if ($accountId > 0) {
            $acc = UserAccount::findById($accountId);
            if (!$acc || !PermissionService::isSystemStaffRole($acc['role_code'] ?? '')) {
                $this->respondStaffJson(false, 'Tài khoản liên kết không hợp lệ hoặc không thuộc nhóm nhân viên nội bộ!', [], 400, 'staffs');
            }
        }

        $avatarUrl = $this->uploadStaffAvatarIfPresent('avatar_file');

        $newId = UserStaff::create([
            'full_name'    => $fullName,
            'department'   => $department,
            'position'     => $position,
            'phone_number' => $phone,
            'work_status'  => $workStatus,
            'avatar_url'   => $avatarUrl,
            'account_id'   => $accountId > 0 ? $accountId : null
        ]);

        if ($newId) {
            $this->respondStaffJson(true, "Đã thêm nhân viên '{$fullName}' thành công!", ['staff_id' => $newId], 200, 'staffs');
        }
        $this->respondStaffJson(false, 'Không thể thêm nhân viên, vui lòng thử lại!', [], 500, 'staffs');
    }

    public function updateStaff($id) {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        PermissionService::ensureSchema();

        $staffId = intval($id);
        $staff = UserStaff::findById($staffId);
        if (!$staff) {
            $this->respondStaffJson(false, 'Không tìm thấy nhân viên cần cập nhật!', [], 404, 'staffs');
        }

        $fullName = trim($_POST['full_name'] ?? '');
        if ($fullName === '') {
            $this->respondStaffJson(false, 'Họ và tên nhân viên không được để trống!', [], 400, 'staffs');
        }

        $avatarUrl = $this->uploadStaffAvatarIfPresent('avatar_file');
        $ok = UserStaff::update($staffId, [
            'full_name'    => $fullName,
            'department'   => trim($_POST['department'] ?? ''),
            'position'     => trim($_POST['position'] ?? ''),
            'phone_number' => trim($_POST['phone_number'] ?? ''),
            'work_status'  => trim($_POST['work_status'] ?? ($staff['work_status'] ?? 'active')),
            'avatar_url'   => $avatarUrl
        ]);

        // Tùy chọn cập nhật tài khoản liên kết ngay trong form sửa nhân viên
        if ($ok && array_key_exists('account_id', $_POST)) {
            $newAccId = intval($_POST['account_id']);
            $oldAccId = intval($staff['account_id'] ?? 0);
            if ($newAccId !== $oldAccId) {
                if ($oldAccId > 0) {
                    UserStaff::unlinkAccount($oldAccId);
                }
                if ($newAccId > 0) {
                    $acc = UserAccount::findById($newAccId);
                    if ($acc && PermissionService::isSystemStaffRole($acc['role_code'] ?? '')) {
                        UserStaff::linkAccountToStaff($newAccId, $staffId);
                    }
                }
            }
        }

        if ($ok) {
            $this->respondStaffJson(true, "Đã cập nhật thông tin nhân viên '{$fullName}'!", [], 200, 'staffs');
        }
        $this->respondStaffJson(false, 'Không thể cập nhật thông tin nhân viên!', [], 500, 'staffs');
    }

    public function deleteStaff($id) {
        $admin = self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        PermissionService::ensureSchema();

        $staffId = intval($id);
        $deleteLinkedAccount = !empty($_POST['delete_account']) && $_POST['delete_account'] == '1';
        $res = UserStaff::delete($staffId, $deleteLinkedAccount, intval($admin['account_id'] ?? 0));
        $this->respondStaffJson($res['success'], $res['message'], [], $res['success'] ? 200 : 400, 'staffs');
    }

    public function createStaffAccount() {
        $admin = self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        PermissionService::ensureSchema();

        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $roleId = intval($_POST['user_role_id'] ?? 3);
        $accountStatus = in_array($_POST['account_status'] ?? 'active', ['active', 'banned'], true) ? $_POST['account_status'] : 'active';
        $staffId = intval($_POST['staff_id'] ?? 0);
        $useCustomPerms = !empty($_POST['use_custom_permissions']) && $_POST['use_custom_permissions'] == '1';
        $permissions = isset($_POST['permissions']) && is_array($_POST['permissions']) ? $_POST['permissions'] : [];

        if (!preg_match('/^[a-zA-Z0-9_.-]{3,40}$/', $username)) {
            $this->respondStaffJson(false, 'Tên đăng nhập chỉ gồm chữ cái, số, dấu chấm, gạch ngang, gạch dưới (3-40 ký tự)!', [], 400, 'accounts');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->respondStaffJson(false, 'Địa chỉ email không hợp lệ!', [], 400, 'accounts');
        }
        if (mb_strlen($password) < 6) {
            $this->respondStaffJson(false, 'Mật khẩu phải có tối thiểu 6 ký tự!', [], 400, 'accounts');
        }
        if (!in_array($roleId, [1, 2, 3], true)) {
            $this->respondStaffJson(false, 'Vai trò tài khoản nhân viên không hợp lệ!', [], 400, 'accounts');
        }
        if (UserAccount::isUsernameExists($username)) {
            $this->respondStaffJson(false, "Tên đăng nhập '{$username}' đã tồn tại trong hệ thống!", [], 400, 'accounts');
        }
        if (UserAccount::isEmailExists($email)) {
            $this->respondStaffJson(false, "Email '{$email}' đã được sử dụng bởi tài khoản khác!", [], 400, 'accounts');
        }

        $newAccountId = UserAccount::create($username, $email, $password, $roleId);
        if (!$newAccountId) {
            $this->respondStaffJson(false, 'Không thể tạo tài khoản nhân viên, vui lòng thử lại!', [], 500, 'accounts');
        }
        $newAccountId = intval($newAccountId);

        if ($accountStatus !== 'active') {
            UserAccount::updateStatus($newAccountId, $accountStatus);
        }

        // Gắn nhân viên liên kết nếu có chọn
        if ($staffId > 0) {
            UserStaff::linkAccountToStaff($newAccountId, $staffId);
        }

        // Thiết lập quyền tùy chỉnh nếu admin có chỉnh sửa quyền khi tạo
        if ($useCustomPerms) {
            PermissionService::setAccountPermissions($newAccountId, $permissions, intval($admin['account_id'] ?? 0));
        }

        $this->respondStaffJson(true, "Đã tạo tài khoản nhân viên '@{$username}' thành công!", ['account_id' => $newAccountId], 200, 'accounts');
    }

    public function updateStaffAccount($id) {
        $admin = self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        PermissionService::ensureSchema();

        $accountId = intval($id);
        $acc = UserAccount::findById($accountId);
        if (!$acc || !PermissionService::isSystemStaffRole($acc['role_code'] ?? '')) {
            $this->respondStaffJson(false, 'Không tìm thấy tài khoản nhân viên cần sửa!', [], 404, 'accounts');
        }

        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $newPassword = trim($_POST['password'] ?? '');
        $roleId = intval($_POST['user_role_id'] ?? $acc['user_role_id']);
        $accountStatus = in_array($_POST['account_status'] ?? $acc['account_status'], ['active', 'banned'], true)
            ? $_POST['account_status']
            : $acc['account_status'];

        if (!preg_match('/^[a-zA-Z0-9_.-]{3,40}$/', $username)) {
            $this->respondStaffJson(false, 'Tên đăng nhập không hợp lệ (3-40 ký tự chữ, số, _, ., -)!', [], 400, 'accounts');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->respondStaffJson(false, 'Địa chỉ email không hợp lệ!', [], 400, 'accounts');
        }
        if ($newPassword !== '' && mb_strlen($newPassword) < 6) {
            $this->respondStaffJson(false, 'Mật khẩu mới phải có tối thiểu 6 ký tự!', [], 400, 'accounts');
        }
        if (!in_array($roleId, [1, 2, 3], true)) {
            $this->respondStaffJson(false, 'Vai trò nhân viên không hợp lệ!', [], 400, 'accounts');
        }
        if ($accountId === 1) {
            $roleId = 1;
            $accountStatus = 'active';
        }
        if ($accountId === intval($admin['account_id'] ?? 0) && $accountStatus === 'banned') {
            $this->respondStaffJson(false, 'Không thể tự khóa tài khoản đang đăng nhập của chính bạn!', [], 400, 'accounts');
        }

        try {
            $updateData = [
                'username'       => $username,
                'email'          => $email,
                'user_role_id'   => $roleId,
                'account_status' => $accountStatus
            ];
            if ($newPassword !== '') {
                $updateData['new_password'] = $newPassword;
            }
            UserAccount::updateAccountInfo($accountId, $updateData);

            if (array_key_exists('staff_id', $_POST)) {
                UserStaff::linkAccountToStaff($accountId, intval($_POST['staff_id']));
            }

            if (!empty($_POST['update_permissions']) && $_POST['update_permissions'] == '1') {
                $perms = isset($_POST['permissions']) && is_array($_POST['permissions']) ? $_POST['permissions'] : [];
                PermissionService::setAccountPermissions($accountId, $perms, intval($admin['account_id'] ?? 0));
            }

            PermissionService::clearCache($accountId);
            $this->respondStaffJson(true, "Đã cập nhật tài khoản '@{$username}' thành công!", [], 200, 'accounts');
        } catch (Exception $e) {
            $this->respondStaffJson(false, $e->getMessage() ?: 'Không thể cập nhật tài khoản!', [], 400, 'accounts');
        }
    }

    public function deleteStaffAccount($id) {
        $admin = self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        PermissionService::ensureSchema();

        $accountId = intval($id);
        if ($accountId === intval($admin['account_id'] ?? 0)) {
            $this->respondStaffJson(false, 'Bạn không thể tự xóa tài khoản đang đăng nhập của chính mình!', [], 400, 'accounts');
        }
        if ($accountId === 1) {
            $this->respondStaffJson(false, 'Không thể xóa tài khoản Super Admin gốc của hệ thống!', [], 400, 'accounts');
        }

        $acc = UserAccount::findById($accountId);
        if (!$acc || !PermissionService::isSystemStaffRole($acc['role_code'] ?? '')) {
            $this->respondStaffJson(false, 'Không tìm thấy tài khoản nhân viên để xóa!', [], 404, 'accounts');
        }

        // Gỡ liên kết nhân viên trước để giữ nguyên hồ sơ nhân sự trong danh sách nhân viên
        UserStaff::unlinkAccount($accountId);
        $deleted = UserAccount::deleteAccountWithProfiles($accountId);
        if ($deleted) {
            PermissionService::clearCache($accountId);
            $this->respondStaffJson(true, "Đã xóa tài khoản '@{$acc['username']}' thành công! Hồ sơ nhân viên (nếu có) vẫn được giữ nguyên.", [], 200, 'accounts');
        }
        $this->respondStaffJson(false, 'Không thể xóa tài khoản nhân viên, vui lòng thử lại!', [], 500, 'accounts');
    }

    public function toggleStaffAccountStatus($id) {
        $admin = self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        PermissionService::ensureSchema();

        $accountId = intval($id);
        if ($accountId === intval($admin['account_id'] ?? 0)) {
            $this->respondStaffJson(false, 'Không thể tự khóa tài khoản đang đăng nhập!', [], 400, 'accounts');
        }
        if ($accountId === 1) {
            $this->respondStaffJson(false, 'Không thể khóa tài khoản Super Admin gốc!', [], 400, 'accounts');
        }

        $acc = UserAccount::findById($accountId);
        if (!$acc || !PermissionService::isSystemStaffRole($acc['role_code'] ?? '')) {
            $this->respondStaffJson(false, 'Không tìm thấy tài khoản nhân viên!', [], 404, 'accounts');
        }

        $newStatus = ($acc['account_status'] === 'active') ? 'banned' : 'active';
        if (UserAccount::updateStatus($accountId, $newStatus)) {
            $label = $newStatus === 'active' ? 'mở khóa' : 'tạm khóa';
            $this->respondStaffJson(true, "Đã {$label} tài khoản '@{$acc['username']}'!", ['account_status' => $newStatus], 200, 'accounts');
        }
        $this->respondStaffJson(false, 'Không thể thay đổi trạng thái tài khoản!', [], 500, 'accounts');
    }

    public function changeStaffAccountLink($id) {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        PermissionService::ensureSchema();

        $accountId = intval($id);
        $staffId = intval($_POST['staff_id'] ?? 0);

        $acc = UserAccount::findById($accountId);
        if (!$acc || !PermissionService::isSystemStaffRole($acc['role_code'] ?? '')) {
            $this->respondStaffJson(false, 'Không tìm thấy tài khoản nhân viên!', [], 404, 'accounts');
        }

        if ($staffId > 0) {
            $staff = UserStaff::findById($staffId);
            if (!$staff) {
                $this->respondStaffJson(false, 'Nhân viên được chọn không tồn tại!', [], 404, 'accounts');
            }
        }

        if (UserStaff::linkAccountToStaff($accountId, $staffId)) {
            $msg = $staffId > 0
                ? "Đã liên kết tài khoản '@{$acc['username']}' với nhân viên '{$staff['full_name']}'!"
                : "Đã gỡ liên kết nhân viên khỏi tài khoản '@{$acc['username']}'!";
            $this->respondStaffJson(true, $msg, [], 200, 'accounts');
        }
        $this->respondStaffJson(false, 'Không thể thay đổi nhân viên liên kết!', [], 500, 'accounts');
    }

    public function updateStaffAccountPermissions($id) {
        $admin = self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        PermissionService::ensureSchema();

        $accountId = intval($id);
        $acc = UserAccount::findById($accountId);
        if (!$acc || !PermissionService::isSystemStaffRole($acc['role_code'] ?? '')) {
            $this->respondStaffJson(false, 'Không tìm thấy tài khoản nhân viên!', [], 404, 'accounts');
        }

        $action = trim($_POST['action'] ?? 'set');
        $grantedBy = intval($admin['account_id'] ?? 0);

        if ($accountId === 1 && in_array($action, ['remove', 'set'], true)) {
            $this->respondStaffJson(false, 'Tài khoản Super Admin gốc luôn giữ toàn quyền hệ thống!', [], 400, 'accounts');
        }

        $ok = false;
        $msg = 'Đã cập nhật quyền thành công!';
        if ($action === 'add') {
            $permKey = trim($_POST['permission_key'] ?? '');
            $catalog = PermissionService::getCatalog();
            if (!isset($catalog[$permKey])) {
                $this->respondStaffJson(false, 'Mã quyền không hợp lệ!', [], 400, 'accounts');
            }
            $ok = PermissionService::addAccountPermission($accountId, $permKey, $grantedBy);
            $msg = "Đã thêm quyền '{$catalog[$permKey]['label']}' cho '@{$acc['username']}'!";
        } elseif ($action === 'remove') {
            $permKey = trim($_POST['permission_key'] ?? '');
            $catalog = PermissionService::getCatalog();
            $label = $catalog[$permKey]['label'] ?? $permKey;
            $ok = PermissionService::removeAccountPermission($accountId, $permKey, $grantedBy);
            $msg = "Đã gỡ quyền '{$label}' khỏi '@{$acc['username']}'!";
        } elseif ($action === 'reset') {
            $ok = PermissionService::resetToRoleDefaults($accountId);
            $msg = "Đã đặt lại quyền của '@{$acc['username']}' về mặc định theo vai trò '{$acc['role_name']}'!";
        } else {
            $perms = isset($_POST['permissions']) && is_array($_POST['permissions']) ? $_POST['permissions'] : [];
            $ok = PermissionService::setAccountPermissions($accountId, $perms, $grantedBy);
            $msg = "Đã lưu bộ phân quyền mới (" . count(PermissionService::getAccountPermissions($accountId, $acc['role_code'])) . " quyền) cho '@{$acc['username']}'!";
        }

        if ($ok) {
            $freshPerms = PermissionService::getAccountPermissions($accountId, $acc['role_code']);
            $this->respondStaffJson(true, $msg, ['permissions' => $freshPerms], 200, 'accounts');
        }
        $this->respondStaffJson(false, 'Không thể cập nhật phân quyền cho tài khoản này!', [], 500, 'accounts');
    }

    public function adminEmployers() {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        $employers = UserEmployer::all();
        // Sắp xếp ưu tiên các doanh nghiệp đang chờ duyệt (pending) lên đầu danh sách để admin thấy ngay
        usort($employers, function($a, $b) {
            $isPendingA = ($a['verification_status'] ?? '') === 'pending' ? 1 : 0;
            $isPendingB = ($b['verification_status'] ?? '') === 'pending' ? 1 : 0;
            if ($isPendingA !== $isPendingB) {
                return $isPendingB - $isPendingA;
            }
            return ($b['employer_id'] ?? 0) - ($a['employer_id'] ?? 0);
        });
        $pageTitle = 'Xác minh doanh nghiệp và GPKD - JobLink Admin';
        require_once __DIR__ . '/../admin/admin_employers.php';
    }

    public function verifyEmployer($id) {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        $status = $_POST['status'] ?? 'verified';
        $reason = trim($_POST['rejection_reason'] ?? '');
        UserEmployer::updateVerification($id, $status);

        if ($status === 'verified') {
            $_SESSION['flash_msg'] = 'Đã xác minh doanh nghiệp thành công!';
            $_SESSION['flash_type'] = 'success';
        } elseif ($status === 'failed') {
            $_SESSION['flash_msg'] = 'Đã từ chối xác minh doanh nghiệp!' . ($reason ? " (Lý do: {$reason})" : '');
            $_SESSION['flash_type'] = 'warning';
        } else {
            $_SESSION['flash_msg'] = 'Đã hủy trạng thái xác minh doanh nghiệp!' . ($reason ? " (Lý do: {$reason})" : '');
            $_SESSION['flash_type'] = 'info';
        }

        header('Location: ' . url('/admin/employers'));
        exit();
    }

    public function adminNotifications() {
        $user = self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        $db = Database::getConnection();

        // 1. Tin tuyển dụng chờ duyệt
        $pendingJobs = [];
        try {
            $stmtJobs = $db->query("
                SELECT p.job_post_id, p.job_title, p.posted_at, p.employment_type, p.salary_range, p.location,
                       e.employer_name, e.business_license_number, e.avatar_url as employer_avatar
                FROM job_posts p
                JOIN user_employers e ON p.employer_id = e.employer_id
                WHERE p.post_status = 'pending'
                ORDER BY p.posted_at DESC
            ");
            if ($stmtJobs) {
                $pendingJobs = $stmtJobs->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (Exception $e) {}

        // 2. Doanh nghiệp và GPKD chờ xác minh
        $pendingEmployers = [];
        try {
            $stmtEmp = $db->query("
                SELECT e.employer_id, e.employer_name, e.business_license_number, e.industry, e.created_at, e.phone_number, e.avatar_url,
                       a.email, a.username
                FROM user_employers e
                JOIN user_accounts a ON e.account_id = a.account_id
                WHERE e.verification_status = 'unverified' OR e.verification_status = 'pending'
                ORDER BY e.employer_id DESC
            ");
            if ($stmtEmp) {
                $pendingEmployers = $stmtEmp->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (Exception $e) {}

        // 3. Tin nhắn thông báo hệ thống gần nhất
        $systemMessages = [];
        try {
            $stmtMsg = $db->prepare("
                SELECT m.*, a.username as sender_username
                FROM messages m
                LEFT JOIN user_accounts a ON m.sender_account_id = a.account_id
                WHERE m.receiver_account_id = :acc OR m.message_type = 'notification'
                ORDER BY m.sent_at DESC LIMIT 15
            ");
            $stmtMsg->execute([':acc' => $user['account_id']]);
            $systemMessages = $stmtMsg->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {}

        $aiSummary = getAiNotiSummary($user);
        $pageTitle = 'Tất cả thông báo và hoạt động - JobLink Admin';
        require_once __DIR__ . '/../admin/admin_notifications.php';
    }

    public function markAllNotificationsRead() {
        header('Content-Type: application/json; charset=UTF-8');
        if (empty($_SESSION['user'])) {
            echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập!']);
            exit();
        }

        $user = $_SESSION['user'];
        $accountId = (int)($user['account_id'] ?? 0);
        if ($accountId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Tài khoản không hợp lệ!']);
            exit();
        }

        $now = date('Y-m-d H:i:s');
        $_SESSION['noti_last_read_at'] = $now;

        $db = Database::getConnection();
        if ($db) {
            try {
                $settingKey = 'noti_read_at_' . $accountId;
                $stmt = $db->prepare("
                    INSERT INTO system_settings (setting_key, setting_value, setting_group, updated_at)
                    VALUES (:k, :v, 'notification', NOW())
                    ON DUPLICATE KEY UPDATE setting_value = :v2, updated_at = NOW()
                ");
                $stmt->execute([':k' => $settingKey, ':v' => $now, ':v2' => $now]);
            } catch (Exception $e) {
                error_log("[markAllNotificationsRead Error] " . $e->getMessage());
            }
        }

        echo json_encode([
            'success' => true,
            'message' => 'Đã đánh dấu tất cả thông báo là đã đọc!',
            'read_at' => $now
        ]);
        exit();
    }

    public function adminAiStudio() {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        $pageTitle = 'Quản lý API - JobLink Admin';
        require_once __DIR__ . '/../admin/admin_ai_studio.php';
    }

    public function adminAiSettings() {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        header('Location: ' . url('/admin/ai-studio'));
        exit();
    }

    public function updateAiSettings() {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        $_SESSION['flash_msg'] = 'API Key và Model Gemini được cấu hình tự động trong mã nguồn (chọn phiên bản lớn nhất khả dụng).';
        $_SESSION['flash_type'] = 'info';
        header('Location: ' . url('/admin/ai-studio'));
        exit();
    }

    public function testAiConnection() {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        header('Content-Type: application/json; charset=UTF-8');

        $result = AIService::testApiKey(AIConfig::getApiKey(), null);

        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit();
    }

    public function getAvailableModels() {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        header('Content-Type: application/json; charset=UTF-8');

        $result = AIService::fetchModelsFromApiKey(AIConfig::getApiKey());
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit();
    }

    public function adminAiAnalytics() {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        $pageTitle = 'Báo cáo dữ liệu huấn luyện - JobLink Admin';
        require_once __DIR__ . '/../admin/admin_ai_analytics.php';
    }

    public function exportAiTrainingData() {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="joblink_ai_training_dataset_' . date('Ymd_His') . '.json"');
        $dataset = AIService::getExportableTrainingDataset();
        echo json_encode($dataset, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit();
    }

    public function syncAiKnowledge() {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        $_SESSION['flash_msg'] = 'Đồng bộ toàn bộ tri thức thống kê thực tế vào Ngữ cảnh Gemini AI thành công!';
        $_SESSION['flash_type'] = 'success';
        header('Location: ' . url('/admin/ai-analytics'));
        exit();
    }


    public function getRedirectUrlByRole($roleCode) {
        switch ($roleCode) {
            case 'SUPER_ADMIN':
            case 'SUB_ADMIN':
            case 'CSKH_STAFF':
                return url('/admin/dashboard');
            case 'EMPLOYER_ADMIN':
                return url('/employer/dashboard');
            case 'JOB_SEEKER':
                return url('/seeker/dashboard');
            default:
                return url('/');
        }
    }

    private function redirectByRole($roleCode) {
        header('Location: ' . $this->getRedirectUrlByRole($roleCode));
        exit();
    }

    // =========================================================================
    // 8. ADMIN: HỢP ĐỒNG ĐIỆN TỬ VÀ CÀI ĐẶT HỆ THỐNG
    // =========================================================================

    public function adminContracts() {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN']);
        $contracts = PlatformContract::all();
        $employers = UserEmployer::all();
        $pageTitle = 'Hợp đồng điện tử sàn và chữ ký số - JobLink Admin';
        require_once __DIR__ . '/../admin/admin_contracts.php';
    }

    public function createContract() {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $created = PlatformContract::create($_POST);
            if ($created) {
                $_SESSION['flash_msg'] = 'Tạo dự thảo Hợp đồng điện tử thành công!';
                $_SESSION['flash_type'] = 'success';
            } else {
                $_SESSION['flash_msg'] = 'Lỗi tạo hợp đồng. Vui lòng kiểm tra lại thông tin!';
                $_SESSION['flash_type'] = 'error';
            }
        }
        header('Location: ' . url('/admin/contracts'));
        exit();
    }

    public function adminSignContract($id) {
        $user = self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN']);
        $signerName = $user['display_name'] ?? 'Ban quản trị JobLink Root CA';
        $res = DigitalSignatureService::signContract(intval($id), 'admin', $signerName);
        $_SESSION['flash_msg'] = $res['message'];
        $_SESSION['flash_type'] = $res['success'] ? 'success' : 'error';
        header('Location: ' . url('/admin/contracts'));
        exit();
    }

    public function adminSettings() {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN']);
        $db = Database::getConnection();
        $settings = [];
        if ($db) {
            $rows = $db->query("SELECT setting_key, setting_value FROM system_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
            $settings = $rows;
        }
        require_once __DIR__ . '/../admin/UserStaff.php';
        $currentStaff = UserStaff::findByAccountId($_SESSION['user']['account_id']);
        if (!$currentStaff) {
            UserStaff::createDefault($_SESSION['user']['account_id'], $_SESSION['user']['display_name'] ?? $_SESSION['user']['username'], '');
            $currentStaff = UserStaff::findByAccountId($_SESSION['user']['account_id']);
        }
        $pageTitle = 'Thiết lập hệ thống và Cấu hình Sàn - JobLink Admin';
        require_once __DIR__ . '/../admin/admin_settings.php';
    }

    public function updateAdminProfile() {
        $admin = self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN', 'CSKH_STAFF']);
        $accountId = intval($admin['account_id']);

        require_once __DIR__ . '/../admin/UserStaff.php';
        require_once __DIR__ . '/../../../services/ProfileHistoryService.php';
        require_once __DIR__ . '/../../../helpers/functions.php';

        $staff = UserStaff::findByAccountId($accountId);
        if (!$staff) {
            UserStaff::createDefault($accountId, $admin['display_name'] ?? $admin['username'], '');
            $staff = UserStaff::findByAccountId($accountId);
        }
        $oldStaffData = $staff;

        // Cập nhật Email nếu có thay đổi
        $newEmail = trim($_POST['email'] ?? '');
        if (!empty($newEmail) && $newEmail !== ($admin['email'] ?? '')) {
            if (UserAccount::isEmailExists($newEmail, $accountId)) {
                $_SESSION['flash_msg'] = 'Địa chỉ email này đã tồn tại trên hệ thống!';
                $_SESSION['flash_type'] = 'danger';
                header('Location: ' . url('/admin/settings?tab=profile'));
                exit();
            }
            UserAccount::updateAccountInfo($accountId, ['email' => $newEmail]);
            $_SESSION['user']['email'] = $newEmail;
        }

        $fullName = trim($_POST['full_name'] ?? ($staff['full_name'] ?? $admin['username']));
        $phone = trim($_POST['phone_number'] ?? ($staff['phone_number'] ?? ''));
        $dept = trim($_POST['department'] ?? ($staff['department'] ?? ''));
        $pos = trim($_POST['position'] ?? ($staff['position'] ?? ''));

        $staffData = [
            'full_name' => $fullName,
            'phone_number' => $phone,
            'department' => $dept,
            'position' => $pos
        ];

        if (!empty($_FILES['avatar_file']['name'])) {
            $uploadRes = uploadAvatarFile('avatar_file', 'staffs', $accountId);
            if ($uploadRes['success']) {
                $staffData['avatar_url'] = $uploadRes['url'];
                $_SESSION['user']['avatar_url'] = $uploadRes['url'];
            }
        }

        UserStaff::update($staff['staff_id'], $staffData);
        $newStaffData = UserStaff::findById($staff['staff_id']);
        ProfileHistoryService::logChanges('STAFF', $staff['staff_id'], $accountId, $oldStaffData, $newStaffData, $admin);

        $_SESSION['user']['display_name'] = $fullName;
        $_SESSION['flash_msg'] = 'Cập nhật thông tin cá nhân quản trị viên thành công!';
        $_SESSION['flash_type'] = 'success';
        header('Location: ' . url('/admin/settings?tab=profile'));
        exit();
    }

    public function testMail() {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN']);
        header('Content-Type: application/json; charset=UTF-8');

        $toEmail = trim($_POST['test_email'] ?? '');
        if (empty($toEmail)) {
            echo json_encode(['success' => false, 'message' => 'Vui lòng nhập địa chỉ email nhận thư thử nghiệm!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $customConfig = [
            'mail_host'         => trim($_POST['mail_host'] ?? 'smtp.gmail.com'),
            'mail_port'         => intval($_POST['mail_port'] ?? 587),
            'mail_username'     => trim($_POST['mail_username'] ?? ''),
            'mail_password'     => trim($_POST['mail_password'] ?? ''),
            'mail_encryption'   => trim($_POST['mail_encryption'] ?? 'tls'),
            'mail_from_address' => trim($_POST['mail_from_address'] ?? ''),
            'mail_from_name'    => trim($_POST['mail_from_name'] ?? 'JobLink System'),
            'mail_enabled'      => '1'
        ];

        $subject = '[JobLink] Thử nghiệm kết nối máy chủ SMTP Gmail';
        $body = "
        <div style='font-family:sans-serif; padding:20px; border:1px solid #0d9488; border-radius:8px;'>
            <h2 style='color:#0d9488;'>Xin chúc mừng! Kết nối SMTP Gmail đã hoạt động hoàn hảo!</h2>
            <p>Email này được gửi thử nghiệm từ Bảng quản trị hệ thống JobLink vào lúc: <strong>" . date('H:i:s d/m/Y') . "</strong>.</p>
            <p>Hệ thống thông báo tin nhắn, duyệt hồ sơ và phỏng vấn qua Gmail của bạn đã sẵn sàng phục vụ người dùng.</p>
        </div>";

        $res = MailService::send($toEmail, 'Quản trị viên JobLink', $subject, $body, $customConfig);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit();
    }

    public function updateMailSettings() {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $db = Database::getConnection();
            $keys = ['mail_host', 'mail_port', 'mail_username', 'mail_password', 'mail_encryption', 'mail_from_address', 'mail_from_name', 'mail_enabled'];
            $stmt = $db->prepare("INSERT INTO system_settings (setting_key, setting_value, setting_group, updated_at) VALUES (:k, :v, 'email', NOW()) ON DUPLICATE KEY UPDATE setting_value = :v2, updated_at = NOW()");
            foreach ($keys as $k) {
                $val = trim($_POST[$k] ?? '');
                $stmt->execute([':k' => $k, ':v' => $val, ':v2' => $val]);
            }
            $_SESSION['flash_msg'] = 'Lưu thông số cấu hình SMTP Gmail thành công!';
            $_SESSION['flash_type'] = 'success';
        }
        header('Location: ' . url('/admin/settings?tab=mail'));
        exit();
    }

    public function updateCaSettings() {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $db = Database::getConnection();
            $keys = ['platform_ca_name', 'platform_tax_code', 'platform_ca_serial'];
            $stmt = $db->prepare("INSERT INTO system_settings (setting_key, setting_value, setting_group, updated_at) VALUES (:k, :v, 'security', NOW()) ON DUPLICATE KEY UPDATE setting_value = :v2, updated_at = NOW()");
            foreach ($keys as $k) {
                $val = trim($_POST[$k] ?? '');
                $stmt->execute([':k' => $k, ':v' => $val, ':v2' => $val]);
            }
            $_SESSION['flash_msg'] = 'Lưu thông tin chứng thư số gốc sàn JobLink thành công!';
            $_SESSION['flash_type'] = 'success';
        }
        header('Location: ' . url('/admin/settings?tab=ca'));
        exit();
    }

    public function updateBindingSettings() {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $db = Database::getConnection();
            $keys = ['seeker_min_trust', 'seeker_penalty_no_show'];
            $stmt = $db->prepare("INSERT INTO system_settings (setting_key, setting_value, setting_group, updated_at) VALUES (:k, :v, 'binding', NOW()) ON DUPLICATE KEY UPDATE setting_value = :v2, updated_at = NOW()");
            foreach ($keys as $k) {
                $val = trim($_POST[$k] ?? '');
                $stmt->execute([':k' => $k, ':v' => $val, ':v2' => $val]);
            }
            $_SESSION['flash_msg'] = 'Lưu thông số quy chế ràng buộc và điểm uy tín người lao động thành công!';
            $_SESSION['flash_type'] = 'success';
        }
        header('Location: ' . url('/admin/settings?tab=binding'));
        exit();
    }

    // =========================================================================
    // 9. EMPLOYER: THIẾT LẬP, CHỮ KÝ SỐ VÀ HỢP ĐỒNG
    // =========================================================================

    public function employerSettings() {
        $user = self::checkRole(['EMPLOYER_ADMIN']);
        $employer = UserEmployer::findByAccountId($user['account_id']);
        $certificate = $employer ? DigitalSignatureService::getEmployerCertificate($employer['employer_id']) : null;
        $platformCertificate = DigitalSignatureService::getPlatformCertificate();
        $contracts = $employer ? PlatformContract::getByEmployerId($employer['employer_id']) : [];
        require_once __DIR__ . '/../../../services/ProfileHistoryService.php';
        $historyLogs = $employer ? ProfileHistoryService::getHistoryForTarget('EMPLOYER', $employer['employer_id'], 50) : [];
        $pageTitle = 'Chữ ký số và hợp đồng - JobLink';
        require_once __DIR__ . '/../profiles/employer_settings.php';
    }

    public function registerDigitalSignature() {
        $user = self::checkRole(['EMPLOYER_ADMIN']);
        $employer = UserEmployer::findByAccountId($user['account_id']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $employer) {
            $res = DigitalSignatureService::registerCertificate($user['account_id'], $employer['employer_id'], $_POST);
            $_SESSION['flash_msg'] = $res['message'];
            $_SESSION['flash_type'] = $res['success'] ? 'success' : 'error';
        }
        $emb = (!empty($_POST['embedded']) || !empty($_GET['embedded'])) ? '&embedded=1' : '';
        header('Location: ' . url('/employer/settings?tab=cert' . $emb));
        exit();
    }

    public function employerSignContract($id) {
        $user = self::checkRole(['EMPLOYER_ADMIN']);
        $employer = UserEmployer::findByAccountId($user['account_id']);

        if ($employer) {
            $res = DigitalSignatureService::signContract(intval($id), 'employer', $employer['employer_name']);
            $_SESSION['flash_msg'] = $res['message'];
            $_SESSION['flash_type'] = $res['success'] ? 'success' : 'error';
        }
        $emb = (!empty($_POST['embedded']) || !empty($_GET['embedded'])) ? '&embedded=1' : '';
        header('Location: ' . url('/employer/settings?tab=contracts' . $emb));
        exit();
    }

    // =========================================================================
    // 10. JOB SEEKER: ĐIỂM UY TÍN, CAM KẾT RÀNG BUỘC và THIẾT LẬP
    // =========================================================================

    public function seekerSettings() {
        $user = self::checkRole(['JOB_SEEKER']);
        $seeker = UserSeeker::findByAccountId($user['account_id']);
        require_once __DIR__ . '/../../../services/ProfileHistoryService.php';
        $historyLogs = $seeker ? ProfileHistoryService::getHistoryForTarget('SEEKER', $seeker['seeker_id'], 50) : [];
        $pageTitle = 'Thiết lập Tài khoản và Điểm uy tín - JobLink';
        require_once __DIR__ . '/../profiles/seeker_settings.php';
    }

    public function signSeekerAgreement() {
        $user = self::checkRole(['JOB_SEEKER']);
        $seeker = UserSeeker::findByAccountId($user['account_id']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $seeker) {
            $oldData = UserSeeker::findById($seeker['seeker_id']);

            UserSeeker::signAgreement($seeker['seeker_id']);
            if (!empty($_POST['id_card_number'])) {
                UserSeeker::updateIdCard($seeker['seeker_id'], trim($_POST['id_card_number']));
            }

            $newData = UserSeeker::findById($seeker['seeker_id']);
            require_once __DIR__ . '/../../../services/ProfileHistoryService.php';
            ProfileHistoryService::logChanges('SEEKER', $seeker['seeker_id'], $seeker['account_id'], $oldData, $newData, $user);

            $_SESSION['flash_msg'] = 'Ký cam kết điện tử người lao động thành công! Bạn được cộng +5 Điểm uy tín khởi đầu.';
            $_SESSION['flash_type'] = 'success';
        }
        header('Location: ' . url('/seeker/settings'));
        exit();
    }

    public function deleteAiChatLog($id) {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN']);
        $deleted = AIService::deleteChatLog($id);
        if ($deleted) {
            $_SESSION['flash_msg'] = 'Xóa nhật ký hội thoại AI thành công!';
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_msg'] = 'Không thể xóa nhật ký hội thoại.';
            $_SESSION['flash_type'] = 'error';
        }
        header('Location: ' . url('/admin/ai-analytics'));
        exit();
    }

    public function purgeAiChatLogs() {
        self::checkRole(['SUPER_ADMIN', 'SUB_ADMIN']);
        $purged = AIService::purgeAllChatLogs();
        if ($purged) {
            $_SESSION['flash_msg'] = 'Đã xóa sạch toàn bộ nhật ký hội thoại AI trên hệ thống!';
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_msg'] = 'Không thể dọn sạch nhật ký hội thoại.';
            $_SESSION['flash_type'] = 'error';
        }
        header('Location: ' . url('/admin/ai-analytics'));
        exit();
    }

    // =========================================================================
    // 12. CHATBOT AI ASSISTANT API
    // =========================================================================

    public function aiChatbot() {
        if (!ob_get_level()) {
            ob_start();
        }
        header('Content-Type: application/json; charset=UTF-8');

        try {
            $rawInput = file_get_contents('php://input');
            $data = json_decode($rawInput, true) ?: $_POST;

            $message = trim($data['message'] ?? '');
            $history = $data['history'] ?? [];
            $pageContext = $data['page_context'] ?? [];
            $userSession = $_SESSION['user'] ?? null;
            $userRole = $userSession['role_code'] ?? 'GUEST';
            $accountId = $userSession['account_id'] ?? null;
            $sessionId = session_id();

            if (empty($message)) {
                if (ob_get_length()) ob_clean();
                echo json_encode([
                    'success' => false,
                    'message' => 'Nội dung tin nhắn không được để trống!'
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }

            // Chống spam AI Joby (bảo vệ quota Gemini API)
            $clientIp = RateLimitService::getClientIp();
            if (!empty($accountId)) {
                $aiLimit = RateLimitService::hit('ai_chat_user', 'acc_' . $accountId, 20, 60, 60, 'gửi câu hỏi tới Joby AI');
            } else {
                $aiLimit = RateLimitService::hit('ai_chat_guest_min', $clientIp, 10, 60, 60, 'gửi câu hỏi tới Joby AI');
                if ($aiLimit['allowed']) {
                    $aiLimit = RateLimitService::hit('ai_chat_guest_hr', $clientIp, 40, 3600, 1800, 'trò chuyện cùng Joby AI (khách chưa đăng nhập)');
                }
            }
            if (!$aiLimit['allowed']) {
                if (ob_get_length()) ob_clean();
                http_response_code(429);
                header('Retry-After: ' . (int)$aiLimit['retry_after']);
                echo json_encode([
                    'success'     => false,
                    'rate_limited'=> true,
                    'retry_after' => (int)$aiLimit['retry_after'],
                    'message'     => $aiLimit['message'],
                    'reply'       => $aiLimit['message'],
                    'suggestions' => empty($userSession)
                        ? ['Đăng nhập ngay', 'Đăng ký tài khoản', 'Tìm việc làm mới nhất']
                        : ['Tìm việc làm mới nhất', 'Xem đơn ứng tuyển của tôi'],
                    'is_guest'    => empty($userSession),
                    'role'        => $userRole,
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }

            $res = AIService::handleChatbotAssistant($message, $userRole, $history, $accountId, $sessionId, $pageContext);
            if (ob_get_length()) ob_clean();
            echo json_encode([
                'success' => true,
                'reply' => $res['reply'] ?? '',
                'suggestions' => $res['suggestions'] ?? [],
                'is_guest' => $res['is_guest'] ?? empty($userSession),
                'role' => $res['role'] ?? $userRole
            ], JSON_UNESCAPED_UNICODE);
            exit();
        } catch (Throwable $e) {
            if (ob_get_length()) ob_clean();
            error_log("[AuthController::aiChatbot Exception] " . $e->getMessage());
            echo json_encode([
                'success' => true,
                'reply' => "Joby đã sẵn sàng hỗ trợ bạn. Bạn cần tìm kiếm việc làm, xem hồ sơ ứng viên hay tham khảo mức lương tại khu vực nào nè?",
                'suggestions' => ['Tìm việc làm mới nhất', 'Mức lương cơ bản thị trường', 'Doanh nghiệp tuyển dụng'],
                'is_guest' => empty($_SESSION['user']),
                'role' => $_SESSION['user']['role_code'] ?? 'GUEST'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }
    }

    public function aiChatHistory() {
        header('Content-Type: application/json; charset=UTF-8');
        $userSession = $_SESSION['user'] ?? null;
        $accountId = $userSession['account_id'] ?? null;
        $sessionId = session_id();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $history = AIService::getRecentChatHistory($accountId, $sessionId, 30);
        echo json_encode([
            'success' => true,
            'history' => $history,
            'account_id' => $accountId,
            'role' => $userSession['role_code'] ?? 'GUEST'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    public function aiChatClear() {
        header('Content-Type: application/json; charset=UTF-8');
        $userSession = $_SESSION['user'] ?? null;
        $accountId = $userSession['account_id'] ?? null;
        $deleted = false;
        $db = Database::getConnection();
        if ($db) {
            try {
                if (!empty($accountId)) {
                    $stmt = $db->prepare("DELETE FROM ai_chat_logs WHERE account_id = :account_id");
                    $stmt->execute([':account_id' => (int)$accountId]);
                    $sessionId = session_id();
                    $sessionStmt = $db->prepare("DELETE FROM ai_chat_logs WHERE session_id = :session_id");
                    $sessionStmt->execute([':session_id' => $sessionId]);
                } else {
                    $sessionId = session_id();
                    $stmt = $db->prepare("DELETE FROM ai_chat_logs WHERE session_id = :session_id");
                    $stmt->execute([':session_id' => $sessionId]);
                }
                $deleted = true;
            } catch (Throwable $e) {
                error_log("[aiChatClear Error] " . $e->getMessage());
            }
        }
        echo json_encode([
            'success' => $deleted,
            'message' => $deleted ? 'Đã khởi tạo lại cuộc trò chuyện.' : 'Không thể xóa lịch sử trò chuyện lúc này.'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
}

class Auth extends AuthController {}

