<?php
if (!headers_sent()) {
    header("Cache-Control: no-cache, no-store, must-revalidate");
    header("Pragma: no-cache");
    header("Expires: 0");
}
// 1. KIỂM TRA CHẾ ĐỘ NHÚNG TAB (EMBEDDED VIEWPORT)
$isEmbedded = (isset($_GET['embedded']) && $_GET['embedded'] == '1')
    || (isset($_SERVER['HTTP_SEC_FETCH_DEST']) && $_SERVER['HTTP_SEC_FETCH_DEST'] === 'iframe');
if ($isEmbedded):
?>
<!DOCTYPE html>
<html lang="vi" style="height: 100%;">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'JobLink' ?></title>
    <link rel="icon" type="image/png" href="<?= getSystemLogo() ?>">
    <link rel="shortcut icon" type="image/png" href="<?= getSystemLogo() ?>">
    <link rel="apple-touch-icon" href="<?= getSystemLogo() ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/style.css?v=' . filemtime(__DIR__ . '/../../css/style.css')) ?>">
    <link rel="stylesheet" href="<?= asset('css/dialog.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/ai_chatbox.css?v=' . (file_exists(__DIR__ . '/../../css/ai_chatbox.css') ? filemtime(__DIR__ . '/../../css/ai_chatbox.css') : time())) ?>">
    <link rel="stylesheet" href="<?= asset('css/mobile.css?v=' . (file_exists(__DIR__ . '/../../css/mobile.css') ? filemtime(__DIR__ . '/../../css/mobile.css') : time())) ?>">
    <link rel="stylesheet" href="<?= asset('css/meetings/meetings.css?v=' . (file_exists(__DIR__ . '/../../css/meetings/meetings.css') ? filemtime(__DIR__ . '/../../css/meetings/meetings.css') : time())) ?>">
    <?php if (!empty($extraCss)): ?>
        <?php foreach ((array)$extraCss as $cssFile): ?>
            <?php
                $cssFsPath = __DIR__ . '/../../' . ltrim($cssFile, '/');
                $cssVer = file_exists($cssFsPath) ? filemtime($cssFsPath) : time();
            ?>
            <link rel="stylesheet" href="<?= asset($cssFile . '?v=' . $cssVer) ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    <script>window.APP_URL = '<?= url('') ?>';</script>
</head>
<?php
    $hasZone = strpos($content ?? '', 'workspace-zone') !== false;
    $hasMsg = strpos($content ?? '', 'messenger-container') !== false;
    $bodyZoneClass = $hasZone ? ' has-workspace-zone' : ($hasMsg ? ' has-messenger' : ' scrollable-page');
?>
<body class="embedded-body<?= $bodyZoneClass ?>">
    <div class="embedded-content-wrapper<?= $bodyZoneClass ?>">
        <?= $content ?? '' ?>
    </div>
    <script>
        // Tự động nhận diện cấu trúc trang để kích hoạt cuộn mượt mà
        (function() {
            function detectScrollLayout() {
                var hasZone = !!document.querySelector('.workspace-zone-body');
                var hasMsg = !!document.querySelector('.messenger-container');
                var wrapper = document.querySelector('.embedded-content-wrapper');
                if (hasZone) {
                    document.body.classList.add('has-workspace-zone');
                    document.body.classList.remove('scrollable-page');
                    if (wrapper) {
                        wrapper.classList.add('has-workspace-zone');
                        wrapper.classList.remove('scrollable-page');
                    }
                } else if (hasMsg) {
                    document.body.classList.add('has-messenger');
                    document.body.classList.remove('scrollable-page');
                    if (wrapper) {
                        wrapper.classList.add('has-messenger');
                        wrapper.classList.remove('scrollable-page');
                    }
                } else {
                    document.body.classList.add('scrollable-page');
                    document.body.classList.remove('has-workspace-zone', 'has-messenger');
                    if (wrapper) {
                        wrapper.classList.add('scrollable-page');
                        wrapper.classList.remove('has-workspace-zone', 'has-messenger');
                    }
                }
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', detectScrollLayout);
            } else {
                detectScrollLayout();
            }
        })();
    </script>
    <script src="<?= asset('js/dialog.js') ?>"></script>
    <script src="<?= asset('js/app.js?v=' . (file_exists(__DIR__ . '/../../js/app.js') ? filemtime(__DIR__ . '/../../js/app.js') : time())) ?>"></script>
    <script src="<?= asset('js/unsaved_changes_bar.js?v=' . (file_exists(__DIR__ . '/../../js/unsaved_changes_bar.js') ? filemtime(__DIR__ . '/../../js/unsaved_changes_bar.js') : time())) ?>"></script>
    <?php if (!empty($extraJs)): ?>
        <?php foreach ((array)$extraJs as $jsFile): ?>
            <?php
                $jsFsPath = __DIR__ . '/../../' . ltrim($jsFile, '/');
                $jsVer = file_exists($jsFsPath) ? filemtime($jsFsPath) : time();
            ?>
            <script src="<?= asset($jsFile . '?v=' . $jsVer) ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    <?= class_exists('DialogHelper') ? DialogHelper::renderFlashScript() : '' ?>
    <script>
        // 1. Luôn giữ mọi liên kết mở trực tiếp trong trang trắng, bỏ target="_blank"
        document.addEventListener('click', function(e) {
            var link = e.target.closest('a');
            if (link) {
                var href = link.getAttribute('href');
                if (!href || href.startsWith('javascript:') || href.startsWith('#')) return;

                // Nếu click Đăng xuất -> Xóa sạch toàn bộ tab con của workspace
                if (href.includes('logout')) {
                    try {
                        sessionStorage.removeItem('user_workspace_persistent_tabs');
                        sessionStorage.removeItem('user_workspace_restore_tabs');
                        sessionStorage.removeItem('admin_workspace_persistent_tabs');
                        sessionStorage.removeItem('master_restore_tabs');
                        localStorage.removeItem('user_workspace_persistent_tabs');
                        localStorage.removeItem('admin_workspace_persistent_tabs');
                        if (window.parent && window.parent !== window && window.parent.MasterWorkspace) {
                            window.parent.MasterWorkspace.clearAllWorkspaceTabs();
                        }
                    } catch(err) {}
                    return;
                }

                if (link.hasAttribute('download')) return;

                // Nếu đang nằm trong iframe con của MasterWorkspace, mở như một tab con mới trên thanh tab mẹ
                if (window.parent && window.parent !== window) {
                    try {
                        var targetUrl = new URL(link.href, window.location.origin);
                        if (targetUrl.origin === window.location.origin) {
                            e.preventDefault();
                            link.removeAttribute('target');
                            var title = link.getAttribute('data-title') || link.innerText.trim() || 'chi tiết';
                            title = title.replace(/(?:[→←]|&rarr;|&larr;)/g, '').trim();
                            if (title.length > 25) title = title.substring(0, 22) + '...';

                            if (window.parent.MasterWorkspace && typeof window.parent.MasterWorkspace.openTab === 'function') {
                                window.parent.MasterWorkspace.openTab(link.href, title);
                            } else {
                                window.parent.postMessage({
                                    action: 'openTab',
                                    url: link.href,
                                    title: title
                                }, '*');
                            }
                        }
                    } catch(err) {}
                }
            }
        });

        // 2. Tự động kèm cờ embedded=1 khi submit form để luôn giữ nguyên trong trang trắng
        document.addEventListener('submit', function(e) {
            var form = e.target;
            if (form && !form.querySelector('input[name="embedded"]')) {
                var hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'embedded';
                hidden.value = '1';
                form.appendChild(hidden);
            }
        });
        // 3. Bắt phím tắt bên trong iframe:
        // - F5 / Ctrl+R: Chỉ tải lại riêng iframe này
        // - Ctrl+W / Alt+W / Ctrl+Q / Ctrl+F4: Tắt tab con hiện hành trong Dashboard
        document.addEventListener('keydown', function(e) {
            if (e.key === 'F5' || (e.ctrlKey && e.key.toLowerCase() === 'r')) {
                e.preventDefault();
                window.location.reload();
                return;
            }

            var isCloseTab = (
                ((e.ctrlKey || e.metaKey) && (e.key === 'w' || e.key === 'W' || e.code === 'KeyW')) ||
                (e.altKey && (e.key === 'w' || e.key === 'W' || e.code === 'KeyW')) ||
                ((e.ctrlKey || e.metaKey) && (e.key === 'q' || e.key === 'Q' || e.code === 'KeyQ')) ||
                (e.ctrlKey && e.key === 'F4')
            );

            if (isCloseTab) {
                e.preventDefault();
                e.stopPropagation();
                if (window.parent && window.parent !== window) {
                    try {
                        if (window.parent.MasterWorkspace && typeof window.parent.MasterWorkspace.closeActiveTab === 'function') {
                            window.parent.MasterWorkspace.closeActiveTab();
                        } else {
                            window.parent.postMessage({ action: 'closeActiveTab' }, '*');
                        }
                    } catch (err) {
                        window.parent.postMessage({ action: 'closeActiveTab' }, '*');
                    }
                }
            }
        });
    </script>
</body>
</html>
<?php
    exit;
endif;

// 2. TỰ ĐỘNG CHUYỂN HƯỚNG CÁC TRANG CON VỀ TRANG GỐC DASHBOARD ĐỂ mở DẠNG TAB CON
$userSession = $_SESSION['user'] ?? [];
$uRole = $userSession['role_code'] ?? '';
$targetDashUrl = url('/seeker/dashboard');
$targetDashPath = '/seeker/dashboard';
if ($uRole === 'EMPLOYER_ADMIN') {
    $targetDashUrl = url('/employer/dashboard');
    $targetDashPath = '/employer/dashboard';
}

$reqUri = $_SERVER['REQUEST_URI'] ?? '/';
$reqPath = parse_url($reqUri, PHP_URL_PATH) ?? '/';
$scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
$cleanPath = str_replace('\\', '/', $scriptDir);
if ($cleanPath !== '/' && $cleanPath !== '' && strpos($reqPath, $cleanPath) === 0) {
    $reqPath = substr($reqPath, strlen($cleanPath));
}
$reqPath = preg_replace('#^/(Joblink|public|Joblink/public)#i', '', $reqPath);
$cleanReq = '/' . trim($reqPath, '/');

$shouldRedirectToDash = (
    strpos($cleanReq, '/employer') === 0 ||
    strpos($cleanReq, '/seeker') === 0 ||
    strpos($cleanReq, '/auth/change-password') === 0 ||
    strpos($cleanReq, '/employers') === 0 ||
    strpos($cleanReq, '/jobs') === 0 ||
    strpos($cleanReq, '/messages') === 0 ||
    strpos($cleanReq, '/notifications') === 0 ||
    strpos($cleanReq, '/reviews') === 0
);

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $cleanReq !== $targetDashPath && $shouldRedirectToDash) {
    header('Location: ' . $targetDashUrl . '?open=' . urlencode($reqUri));
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'JobLink - Quản trị người dùng' ?></title>
    <link rel="icon" type="image/png" href="<?= getSystemLogo() ?>">
    <link rel="shortcut icon" type="image/png" href="<?= getSystemLogo() ?>">
    <link rel="apple-touch-icon" href="<?= getSystemLogo() ?>">
    <script>
        // Tự động nhận diện nếu chạy trong iframe để tránh lồng layout 2 lần
        if (window.self !== window.top && !window.location.search.includes('embedded=1')) {
            var sep = window.location.href.indexOf('?') !== -1 ? '&' : '?';
            window.location.replace(window.location.href + sep + 'embedded=1');
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/style.css?v=' . filemtime(__DIR__ . '/../../css/style.css')) ?>">
    <link rel="stylesheet" href="<?= asset('css/dialog.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/ai_chatbox.css?v=' . (file_exists(__DIR__ . '/../../css/ai_chatbox.css') ? filemtime(__DIR__ . '/../../css/ai_chatbox.css') : time())) ?>">
    <link rel="stylesheet" href="<?= asset('css/mobile.css?v=' . (file_exists(__DIR__ . '/../../css/mobile.css') ? filemtime(__DIR__ . '/../../css/mobile.css') : time())) ?>">
    <link rel="stylesheet" href="<?= asset('css/meetings/meetings.css?v=' . (file_exists(__DIR__ . '/../../css/meetings/meetings.css') ? filemtime(__DIR__ . '/../../css/meetings/meetings.css') : time())) ?>">
    <?php if (!empty($extraCss)): ?>
        <?php foreach ((array)$extraCss as $cssFile): ?>
            <?php
                $cssFsPath = __DIR__ . '/../../' . ltrim($cssFile, '/');
                $cssVer = file_exists($cssFsPath) ? filemtime($cssFsPath) : time();
            ?>
            <link rel="stylesheet" href="<?= asset($cssFile . '?v=' . $cssVer) ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    <script>window.APP_URL = '<?= url('') ?>';</script>
</head>
<body class="<?= ($uRole === 'JOB_SEEKER') ? 'role-job-seeker' : '' ?>">
    <?php require_once __DIR__ . '/mobile_nav.php'; ?>
    <?php
        $userDisplayName = $userSession['display_name'] ?? ($userSession['username'] ?? 'Người dùng');
        $userUsername = $userSession['username'] ?? 'user';
        $userEmail = $userSession['email'] ?? '';

        $dashUrl = url('/seeker/dashboard');
        $roleFullName = 'Người lao động';
        if ($uRole === 'EMPLOYER_ADMIN') {
            $dashUrl = url('/employer/dashboard');
            $roleFullName = 'Nhà tuyển dụng';
        }
        $roleBadge = getSidebarRoleBadge($uRole, $roleFullName);

        // Lấy thông tin hồ sơ chi tiết để hiển thị trên Profile card dropdown
        $accId = $userSession['account_id'] ?? 0;
        $profile = $userSession['profile'] ?? null;
        if (!$profile && $accId > 0) {
            if ($uRole === 'JOB_SEEKER' && class_exists('UserSeeker')) {
                $profile = UserSeeker::findByAccountId($accId);
                $_SESSION['user']['profile'] = $profile;
            } elseif ($uRole === 'EMPLOYER_ADMIN' && class_exists('UserEmployer')) {
                $profile = UserEmployer::findByAccountId($accId);
                $_SESSION['user']['profile'] = $profile;
            }
        }
        $currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
    ?>

    <div class="dashboard-layout">
        <!-- THANH DỌC BÊN TRÁI CHỨA MENU CHÍNH và TIỆN ÍCH -->
        <aside class="sidebar">
            <?php
                $rawUserAvatar = !empty($userSession['avatar_url']) ? $userSession['avatar_url'] : ($profile['avatar_url'] ?? '');
                $userAvatar = getAvatarUrl($rawUserAvatar, $uRole, $profile['gender'] ?? '');

                $userProfileUrl = url('/seeker/profile');
                $userProfileTitle = 'Hồ sơ năng lực';
                if ($uRole === 'EMPLOYER_ADMIN') {
                    $userProfileUrl = url('/employer/company-profile');
                    $userProfileTitle = 'Thông tin doanh nghiệp';
                }
            ?>
            <!-- 1. ĐẦU THANH DỌC: LOGO VÀ CỤM CHUÔNG, CHAT, AVATAR -->
            <div class="sidebar-header">
                <div class="sidebar-brand-row">
                    <a href="<?= $dashUrl ?>" class="sidebar-brand-box">
                        <span class="sidebar-brand-title">
                            <span class="sidebar-brand-icon">
                                <img src="<?= getSystemLogo() ?>" alt="JobLink" class="sidebar-brand-logo-img">
                            </span>
                            <span class="sidebar-brand-text">JobLink</span>
                        </span>
                        <span class="sidebar-brand-badge" title="<?= htmlspecialchars($roleFullName) ?>"><?= htmlspecialchars($roleBadge) ?></span>
                    </a>
                    <button type="button" class="sidebar-collapse-btn" id="sidebarCollapseBtn" title="Thu gọn menu (Ctrl+B)" aria-label="Thu gọn hoặc mở rộng thanh menu">
                        <span class="collapse-icon-left"><?= icon('sidebar_toggle_collapse', '', 18) ?></span>
                        <span class="collapse-icon-right"><?= icon('sidebar_toggle_expand', '', 18) ?></span>
                    </button>
                </div>

                <!-- CỤM NHƯ HÌNH: CHUÔNG 3 + CHAT + AVATAR KÈM DROPDOWN -->
                <div class="sidebar-user-cluster">
                    <div class="sidebar-cluster-row">
                        <!-- Thông tin tóm tắt người dùng - Bấm vào tự mở hồ sơ Năng lực trong tab dashboard -->
                        <a href="<?= $userProfileUrl ?>" class="sidebar-user-meta workspace-nav-link" data-title="<?= htmlspecialchars($userProfileTitle) ?>" title="Xem <?= htmlspecialchars($userProfileTitle) ?>" style="text-decoration: none; cursor: pointer;">
                            <span class="sidebar-user-name" title="<?= htmlspecialchars($userDisplayName) ?>"><?= htmlspecialchars($userDisplayName) ?></span>
                            <span class="sidebar-user-sub"><?= htmlspecialchars($roleFullName) ?> • @<?= htmlspecialchars($userUsername) ?></span>
                        </a>

                        <!-- Cụm 3 nút icon -->
                        <div class="sidebar-cluster-icons">
                            <!-- 1 và 2. Nút chuông và Nút chat -->
                            <div class="sidebar-aux-icons">
                                <?= renderHeaderIcons($userSession) ?>
                            </div>

                            <!-- 3. Avatar tròn hiển thị danh tính - Bấm vào tự mở hồ sơ Năng lực trong tab dashboard -->
                            <a href="<?= $userProfileUrl ?>" class="sidebar-avatar-item workspace-nav-link" data-title="<?= htmlspecialchars($userProfileTitle) ?>" title="Xem <?= htmlspecialchars($userProfileTitle) ?>" style="text-decoration: none; cursor: pointer; display: flex; align-items: center; justify-content: center;">
                                <img src="<?= htmlspecialchars($userAvatar) ?>" alt="avatar" class="fb-nav-avatar" onerror="this.src='<?= getSystemLogo() ?>'">
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. THÂN THANH DỌC: MENU CHỨC NĂNG (CUỘN ĐỘC LẬP) -->
            <div class="sidebar-nav-scroll">
                <?php if ($uRole === 'JOB_SEEKER'): ?>
                    <div class="sidebar-heading" title="Khám phá việc làm"><span>Khám phá việc làm</span></div>
                    <ul class="sidebar-menu">
                        <li><a href="<?= url('/seeker/dashboard') ?>" class="sidebar-link workspace-nav-link" data-title="Bảng điều khiển">
                            <span class="nav-avatar-box nav-avatar-dashboard">
                                <?= icon('dashboard', '', 17) ?>
                            </span>
                            <span class="nav-link-text">Bảng điều khiển</span>
                        </a></li>
                        <li><a href="<?= url('/jobs') ?>" class="sidebar-link workspace-nav-link" data-title="Tìm việc và gợi ý AI">
                            <span class="nav-avatar-box nav-avatar-ai-analytics">
                                <?= icon('search', '', 17) ?>
                            </span>
                            <span class="nav-link-text">Tìm việc và gợi ý AI</span>
                            <span class="nav-sub-badge" style="font-size: 0.65rem; font-weight: 800; background: linear-gradient(135deg, #0d9488, #0284c7); color: #ffffff; padding: 0.1rem 0.4rem; border-radius: 4px; margin-left: auto;">AI</span>
                        </a></li>
                        <li><a href="<?= url('/seeker/saved-jobs') ?>" class="sidebar-link workspace-nav-link" data-title="Việc làm đã lưu">
                            <span class="nav-avatar-box nav-avatar-contracts">
                                <?= icon('saved', '', 17) ?>
                            </span>
                            <span class="nav-link-text">Việc làm đã lưu</span>
                        </a></li>
                    </ul>

                    <div class="sidebar-heading" title="Tiến độ tuyển dụng"><span>Tiến độ tuyển dụng</span></div>
                    <ul class="sidebar-menu">
                        <li><a href="<?= url('/seeker/applied-jobs') ?>" class="sidebar-link workspace-nav-link" data-title="Hồ sơ đã ứng tuyển">
                            <span class="nav-avatar-box nav-avatar-employers">
                                <?= icon('applied', '', 17) ?>
                            </span>
                            <span class="nav-link-text">Hồ sơ đã ứng tuyển</span>
                        </a></li>
                        <li><a href="<?= url('/seeker/meetings') ?>" class="sidebar-link workspace-nav-link" data-title="Lịch hẹn và phỏng vấn">
                            <span class="nav-avatar-box nav-avatar-meetings">
                                <?= icon('meetings', '', 17) ?>
                            </span>
                            <span class="nav-link-text">Lịch hẹn và phỏng vấn</span>
                        </a></li>
                        <li><a href="<?= url('/seeker/messages') ?>" class="sidebar-link workspace-nav-link" data-title="Tin nhắn trao đổi">
                            <span class="nav-avatar-box nav-avatar-messages">
                                <?= icon('chat', '', 17) ?>
                            </span>
                            <span class="nav-link-text">Tin nhắn trao đổi</span>
                        </a></li>
                    </ul>

                    <div class="sidebar-heading" title="Đánh giá và phản hồi"><span>Đánh giá và phản hồi</span></div>
                    <ul class="sidebar-menu">
                        <li><a href="<?= url('/seeker/reviews') ?>" class="sidebar-link workspace-nav-link" data-title="Đánh giá ca làm (Part-time)">
                            <span class="nav-avatar-box nav-avatar-reviews">
                                <?= icon('reviews', '', 17) ?>
                            </span>
                            <span class="nav-link-text">Đánh giá ca làm</span>
                            <span class="nav-sub-badge" style="font-size: 0.65rem; font-weight: 700; background: #e0f2fe; color: #0284c7; padding: 0.1rem 0.35rem; border-radius: 4px; margin-left: auto;">Part-time</span>
                        </a></li>
                    </ul>

                    <div class="sidebar-heading" title="Tài khoản và cá nhân"><span>Tài khoản và cá nhân</span></div>
                    <ul class="sidebar-menu">
                        <li><a href="<?= url('/seeker/profile') ?>" class="sidebar-link workspace-nav-link" data-title="Hồ sơ năng lực">
                            <span class="nav-avatar-box nav-avatar-accounts">
                                <?= icon('user', '', 17) ?>
                            </span>
                            <span class="nav-link-text">Hồ sơ năng lực</span>
                        </a></li>
                        <li><a href="<?= url('/auth/change-password') ?>" class="sidebar-link workspace-nav-link" data-title="Đổi mật khẩu">
                            <span class="nav-avatar-box nav-avatar-password">
                                <?= icon('lock', '', 17) ?>
                            </span>
                            <span class="nav-link-text">Đổi mật khẩu</span>
                        </a></li>
                    </ul>

                <?php else: ?>
                    <div class="sidebar-heading" title="Tổng quan"><span>Tổng quan</span></div>
                    <ul class="sidebar-menu">
                        <li><a href="<?= url('/employer/dashboard') ?>" class="sidebar-link workspace-nav-link" data-title="Tổng quan tuyển dụng">
                            <span class="nav-avatar-box nav-avatar-dashboard">
                                <?= icon('dashboard', '', 17) ?>
                            </span>
                            <span class="nav-link-text">Tổng quan tuyển dụng</span>
                        </a></li>
                    </ul>

                    <div class="sidebar-heading" title="Quản lý tin tuyển dụng"><span>Quản lý tin tuyển dụng</span></div>
                    <ul class="sidebar-menu">
                        <li><a href="<?= url('/employer/jobs/create') ?>" class="sidebar-link workspace-nav-link" data-title="Đăng tin mới">
                            <span class="nav-avatar-box nav-avatar-job-posts">
                                <?= icon('posts', '', 17) ?>
                            </span>
                            <span class="nav-link-text" style="color: #0d9488; font-weight: 700;">+ Đăng tin mới</span>
                        </a></li>
                        <li><a href="<?= url('/employer/jobs') ?>" class="sidebar-link workspace-nav-link" data-title="Danh sách tin đăng">
                            <span class="nav-avatar-box nav-avatar-contracts">
                                <?= icon('list', '', 17) ?>
                            </span>
                            <span class="nav-link-text">Danh sách tin đăng</span>
                        </a></li>
                    </ul>

                    <div class="sidebar-heading" title="Tiếp nhận và phỏng vấn"><span>Tiếp nhận và phỏng vấn</span></div>
                    <ul class="sidebar-menu">
                        <li><a href="<?= url('/employer/applications') ?>" class="sidebar-link workspace-nav-link" data-title="Hồ sơ người lao động">
                            <span class="nav-avatar-box nav-avatar-employers">
                                <?= icon('applications', '', 17) ?>
                            </span>
                            <span class="nav-link-text">Hồ sơ người lao động</span>
                        </a></li>
                        <li><a href="<?= url('/employer/candidates/recommended') ?>" class="sidebar-link workspace-nav-link" data-title="Quản lý NLĐ đề xuất">
                            <span class="nav-avatar-box nav-avatar-ai-analytics">
                                <?= icon('zap', '', 17) ?>
                            </span>
                            <span class="nav-link-text">Quản lý NLĐ đề xuất</span>
                        </a></li>
                        <li><a href="<?= url('/employer/meetings') ?>" class="sidebar-link workspace-nav-link" data-title="Lịch hẹn và phỏng vấn">
                            <span class="nav-avatar-box nav-avatar-meetings">
                                <?= icon('meetings', '', 17) ?>
                            </span>
                            <span class="nav-link-text">Lịch hẹn và phỏng vấn</span>
                        </a></li>
                    </ul>

                    <div class="sidebar-heading" title="Trao đổi và đánh giá 2 chiều"><span>Trao đổi và đánh giá 2 chiều</span></div>
                    <ul class="sidebar-menu">
                        <li><a href="<?= url('/employer/messages') ?>" class="sidebar-link workspace-nav-link" data-title="Tin nhắn trao đổi">
                            <span class="nav-avatar-box nav-avatar-messages">
                                <?= icon('chat', '', 17) ?>
                            </span>
                            <span class="nav-link-text">Tin nhắn trao đổi</span>
                        </a></li>
                        <li><a href="<?= url('/employer/candidate-reviews') ?>" class="sidebar-link workspace-nav-link" data-title="Đánh giá sau ca (Part-time)">
                            <span class="nav-avatar-box nav-avatar-reviews">
                                <?= icon('reviews', '', 17) ?>
                            </span>
                            <span class="nav-link-text">Đánh giá sau ca</span>
                            <span class="nav-sub-badge" style="font-size: 0.65rem; font-weight: 700; background: #e0f2fe; color: #0284c7; padding: 0.1rem 0.35rem; border-radius: 4px; margin-left: auto;">Part-time</span>
                        </a></li>
                    </ul>

                    <div class="sidebar-heading" title="Tài khoản và doanh nghiệp"><span>Tài khoản và doanh nghiệp</span></div>
                    <ul class="sidebar-menu">
                        <li><a href="<?= url('/employer/company-profile') ?>" class="sidebar-link workspace-nav-link" data-title="Thông tin doanh nghiệp">
                            <span class="nav-avatar-box nav-avatar-accounts">
                                <?= icon('employers', '', 17) ?>
                            </span>
                            <span class="nav-link-text">Thông tin doanh nghiệp</span>
                        </a></li>
                        <li><a href="<?= url('/employer/settings') ?>" class="sidebar-link workspace-nav-link" data-title="Chữ ký số và hợp đồng">
                            <span class="nav-avatar-box nav-avatar-contracts">
                                <?= icon('certificate', '', 17) ?>
                            </span>
                            <span class="nav-link-text">Chữ ký số &amp; Hợp đồng</span>
                        </a></li>
                        <li><a href="<?= url('/auth/change-password') ?>" class="sidebar-link workspace-nav-link" data-title="Đổi mật khẩu">
                            <span class="nav-avatar-box nav-avatar-password">
                                <?= icon('lock', '', 17) ?>
                            </span>
                            <span class="nav-link-text">Đổi mật khẩu</span>
                        </a></li>
                    </ul>
                <?php endif; ?>
            </div>

            <!-- 3. ĐÁY THANH DỌC: PHIÊN BẢN và ĐĂNG XUẤT NHANH -->
            <div class="sidebar-footer">
                <span class="sidebar-version-text">JobLink Portal</span>
                <a href="<?= url('/auth/logout') ?>" class="sidebar-logout-btn" title="Đăng xuất" data-title="Đăng xuất">
                    <span class="nav-avatar-box nav-avatar-logout">
                        <?= icon('logout', '', 15) ?>
                    </span>
                    <span class="sidebar-logout-text">Đăng xuất</span>
                </a>
            </div>
        </aside>

        <!-- VÙNG LÀM VIỆC CHÍNH (MASTER WORKSPACE CANVAS WITH CHROME TABS) -->
        <main class="workspace-main-area">
            <!-- Thanh chỉ báo tải trang siêu mỏng -->
            <div class="workspace-loading-bar" id="workspaceLoadingBar"></div>

            <!-- 1. THANH GOOGLE CHROME TABS STRIP TRÊN CÙNG CỦA TRANG GỐC -->
            <div class="chrome-workspace-header" id="masterChromeHeader">
                <div class="chrome-tabs-strip-container">
                    <div class="chrome-tabs-strip" id="masterChromeTabsStrip">
                        <!-- TAB MẸ (ROOT PARENT TAB): TRANG CHỦ - CHỈ HIỂN THỊ LOGO WEBSITE CỐ ĐỊNH NHỎ GỌN -->
                        <div class="chrome-tab active chrome-tab-root" id="mtab-root" onclick="MasterWorkspace.switchTab('root')" title="Trang chủ">
                            <span class="chrome-tab-icon">
                                <img src="<?= getSystemLogo() ?>" alt="Trang chủ" class="chrome-root-logo">
                            </span>
                            <span class="chrome-tab-reload" onclick="event.stopPropagation(); MasterWorkspace.reloadTab('root');" title="Tải lại Trang chủ">
                                <?= icon('refresh', '', 11) ?>
                            </span>
                        </div>
                        <!-- CÁC TAB CON (CHILD TABS) SẼ ĐƯỢC TẠO ĐỘNG TẠI ĐÂY -->
                    </div>
                    <div class="chrome-tab-actions">
                        <button type="button" class="chrome-action-btn danger" id="masterCloseAllBtn" onclick="MasterWorkspace.closeAllChildTabs()" style="display:none;" title="Đóng hết các tab con khác (giữ lại tab đang mở)">
                            <svg class="icon-svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                            <span>Đóng hết tab con</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- 2. VÙNG CHỨA CÁC NỘI DUNG PANEL (GIỮ NGUYÊN TRẠNG THÁI CỦA TỪNG TAB) -->
            <div class="master-panels-container" id="masterPanelsContainer">
                <!-- PANEL MẸ: HIỂN THỊ NỘI DUNG BẢNG ĐIỀU KHIỂN GỐC -->
                <?php
                    $hasRootZone = strpos($content ?? '', 'workspace-zone') !== false;
                    $hasRootMsg = strpos($content ?? '', 'messenger-container') !== false;
                    $rootPanelZoneClass = $hasRootZone ? ' has-workspace-zone' : ($hasRootMsg ? ' has-messenger' : ' scrollable-page');
                ?>
                <div class="master-tab-panel-root<?= $rootPanelZoneClass ?>" id="mpanel-root">
                    <div class="embedded-content-wrapper<?= $rootPanelZoneClass ?>">
                        <?= $content ?? '' ?>
                    </div>
                </div>

                <!-- CÁC PANEL CON CHỨA IFRAME ĐỘC LẬP SẼ ĐƯỢC CHÈN ĐỘNG VÀO ĐÂY -->
            </div>
        </main>
    </div>

    <script src="<?= asset('js/dialog.js') ?>"></script>
    <script src="<?= asset('js/app.js?v=' . (file_exists(__DIR__ . '/../../js/app.js') ? filemtime(__DIR__ . '/../../js/app.js') : time())) ?>"></script>
    <script src="<?= asset('js/unsaved_changes_bar.js?v=' . (file_exists(__DIR__ . '/../../js/unsaved_changes_bar.js') ? filemtime(__DIR__ . '/../../js/unsaved_changes_bar.js') : time())) ?>"></script>
    <script>
        window.APP_URL = '<?= url('') ?>';
        window.JOBY_GREETING = <?= json_encode(getAiGreeting(), JSON_UNESCAPED_UNICODE) ?>;
        window.JOBY_BUBBLE_DATA = <?= json_encode(getAiProactiveSummary(), JSON_UNESCAPED_UNICODE) ?>;
        window.JOBY_USER_ROLE = <?= json_encode($_SESSION['user']['role_code'] ?? 'GUEST') ?>;
        window.JOBY_USER_ID = <?= json_encode($_SESSION['user']['account_id'] ?? null) ?>;
        window.JOBY_IS_GUEST = <?= empty($_SESSION['user']) ? 'true' : 'false' ?>;
        window.JOBY_DEFAULT_SUGGESTIONS = <?= json_encode(AIService::generateSuggestionsByContext('', $_SESSION['user']['role_code'] ?? 'GUEST'), JSON_UNESCAPED_UNICODE) ?>;
        window.JOBY_AVATAR_URL = '<?= getJobyAvatar() ?>';
        window.JOBY_LOGIN_URL = '<?= url('/auth/login') ?>';
        window.JOBY_REGISTER_URL = '<?= url('/auth/register') ?>';
        window.JOBY_JOBS_URL = '<?= url('/jobs') ?>';

        // ====================================================================
        // GOOGLE CHROME MULTI-TAB WORKSPACE HUB (MÔ HÌNH TAB MẸ và TAB CON)
        // ====================================================================
        const MasterWorkspace = window.MasterWorkspace = {
            rootTabKey: 'root',
            currentActiveTab: 'root',
            openedTabs: new Map(), // tabKey -> { url, title, icon, tabEl, panelEl, iframeEl }
            loadingBar: null,

            init() {
                this.loadingBar = document.getElementById('workspaceLoadingBar');

                // Tự động nhận diện cấu trúc root panel để đảm bảo cuộn mượt
                const rootPanel = document.getElementById('mpanel-root');
                if (rootPanel) {
                    const hasZone = !!rootPanel.querySelector('.workspace-zone-body');
                    const hasMsg = !!rootPanel.querySelector('.messenger-container');
                    const wrapper = rootPanel.querySelector('.embedded-content-wrapper');
                    if (hasZone) {
                        rootPanel.classList.add('has-workspace-zone');
                        if (wrapper) wrapper.classList.add('has-workspace-zone');
                    } else if (hasMsg) {
                        rootPanel.classList.add('has-messenger');
                        if (wrapper) wrapper.classList.add('has-messenger');
                    } else {
                        rootPanel.classList.add('scrollable-page');
                        if (wrapper) wrapper.classList.add('scrollable-page');
                    }
                }

                // Cơ chế cuộn chuột toàn diện cho Master workspace hub (đảm bảo cuộn mượt mà ở mọi vị trí trên màn hình)
                window.addEventListener('wheel', (e) => {
                    const t = e.target;
                    if (t && (t.closest('.sidebar-nav-scroll') ||
                              t.closest('.chat-messages-container') ||
                              t.closest('.chat-messenger') ||
                              t.closest('.messenger-container') ||
                              t.closest('#seekerScoreReasonModal') ||
                              t.closest('.modal-body') ||
                              t.closest('textarea') ||
                              t.closest('iframe') ||
                              t.closest('select'))) {
                        return;
                    }

                    const activePanel = document.querySelector('.master-tab-panel-root:not(.hidden), .master-tab-panel.active, #mpanel-root');
                    if (!activePanel) return;

                    if (t.closest('.workspace-zone-header') || t.closest('#masterChromeHeader') || t.closest('.chrome-workspace-header') || t.closest('.workspace-page-sticky-header') || !activePanel.contains(t)) {
                        activePanel.scrollTop += e.deltaY;
                    }
                }, { passive: true });

                // 1. Phục hồi các tab đang mở nếu trang mẹ vừa được reload (F5) trong cùng phiên của tài khoản này
                try {
                    const currentUserId = <?= json_encode($_SESSION['user']['account_id'] ?? null) ?>;
                    const savedState = sessionStorage.getItem('user_workspace_persistent_tabs') || sessionStorage.getItem('user_workspace_restore_tabs');
                    if (savedState) {
                        const parsed = JSON.parse(savedState);
                        // Nếu userId không khớp (đã đăng xuất hoặc chuyển sang tài khoản khác) -> Xóa sạch, không mở lại tab cũ!
                        if (parsed && parsed.userId && parsed.userId !== currentUserId) {
                            sessionStorage.removeItem('user_workspace_persistent_tabs');
                            sessionStorage.removeItem('user_workspace_restore_tabs');
                        } else if (parsed && Array.isArray(parsed.tabs)) {
                            // Khi reload trang bằng nút trình duyệt: chỉ giữ lại duy nhất tab đang mở, xóa hết các tab còn lại
                            const activeKey = parsed.activeTab || 'root';
                            if (activeKey !== 'root') {
                                const activeEntry = parsed.tabs.find(t =>
                                    t && (t.key === activeKey || (t.url && this.getTabKeyFromUrl(t.url) === activeKey))
                                );
                                if (activeEntry && activeEntry.url) {
                                    let restoredTitle = activeEntry.title;
                                    const normTabPath = activeEntry.url.replace(window.location.origin, '').split('?')[0].replace(/\/+$/, '');
                                    document.querySelectorAll('.sidebar .sidebar-link').forEach(l => {
                                        const rawH = l.getAttribute('href') || '';
                                        const normLinkPath = rawH.replace(window.location.origin, '').split('?')[0].replace(/\/+$/, '');
                                        if (normLinkPath && normLinkPath === normTabPath) {
                                            restoredTitle = l.getAttribute('data-title') || restoredTitle;
                                        }
                                    });
                                    this.openTab(activeEntry.url, restoredTitle, activeEntry.icon);
                                }
                            }
                            this.saveTabsState();
                        }
                    }
                } catch(e) {}

                // 2. Global link delegation: Bắt toàn bộ click thẻ <a> nội bộ để mở tab con tức thì, không bị khựng / reload trang mẹ
                document.addEventListener('click', (e) => {
                    const link = e.target.closest('a');
                    if (!link) return;

                    const rawHref = link.getAttribute('href');
                    if (!rawHref || rawHref.startsWith('javascript:') || rawHref.startsWith('#')) return;

                    // Nếu click Đăng xuất -> Xóa sạch toàn bộ tab con ngay lập tức
                    if (rawHref.includes('logout')) {
                        window.isNavigatingAway = true;
                        MasterWorkspace.clearAllWorkspaceTabs();
                        return;
                    }
                    if (link.getAttribute('download') !== null) return;

                    try {
                        const targetUrl = new URL(link.href, window.location.origin);
                        if (targetUrl.origin !== window.location.origin) return;

                        let cleanPath = targetUrl.pathname || '';
                        while (true) {
                            let prev = cleanPath;
                            cleanPath = cleanPath.replace(/^\/(Joblink|public)/i, '');
                            if (cleanPath === prev) break;
                        }
                        if (!cleanPath.startsWith('/')) cleanPath = '/' + cleanPath;

                        const roleDashboards = ['/employer/dashboard', '/seeker/dashboard', '/admin/dashboard', '/', ''];
                        const isRootDashboard = (cleanPath === '<?= $targetDashPath ?>' || roleDashboards.includes(cleanPath));

                        // Kiểm tra xem có phải link thuộc nghiệp vụ hệ thống không
                        const isInternalModule = cleanPath.startsWith('/seeker')
                                              || cleanPath.startsWith('/employer')
                                              || cleanPath.startsWith('/employers')
                                              || cleanPath.startsWith('/messages')
                                              || cleanPath.startsWith('/notifications')
                                              || cleanPath.startsWith('/jobs')
                                              || cleanPath.startsWith('/contracts')
                                              || cleanPath.startsWith('/evaluations')
                                              || cleanPath.startsWith('/reviews')
                                              || cleanPath.startsWith('/auth/change-password');

                        if (isInternalModule && !isRootDashboard) {
                            e.preventDefault();

                            // Tự động đóng dropdown nếu có
                            document.querySelectorAll('.header-icon-container.is-open, .user-dropdown-container.is-open').forEach(c => c.classList.remove('is-open'));

                            let rawTitle = link.getAttribute('data-title')
                                        || link.querySelector('.kpi-title')?.innerText?.trim()
                                        || link.querySelector('.nav-link-text')?.innerText?.trim()
                                        || link.querySelector('span')?.innerText?.trim()
                                        || link.innerText?.trim()
                                        || 'Chức năng';

                            rawTitle = rawTitle.replace(/(?:[→←]|&rarr;|&larr;)/g, '').trim();

                            let iconSvg = link.querySelector('.icon-svg')?.outerHTML || '';
                            MasterWorkspace.openTab(link.href, rawTitle, iconSvg, link);
                        } else if (isRootDashboard) {
                            e.preventDefault();
                            MasterWorkspace.switchTab('root');
                        }
                    } catch(err) {}
                });

                // 3. Lắng nghe thông điệp từ các iframe con (khi người dùng bấm link hoặc phím tắt trong iframe con)
                window.addEventListener('message', (e) => {
                    if (e.data && e.data.action === 'closeActiveTab') {
                        MasterWorkspace.closeActiveTab();
                        return;
                    }
                    if (e.data && e.data.action === 'openTab' && e.data.url) {
                        MasterWorkspace.openTab(e.data.url, e.data.title || 'chi tiết', e.data.icon || '');
                        return;
                    }
                    if (e.data && e.data.action === 'syncUserHeader') {
                        if (e.data.avatarUrl) {
                            document.querySelectorAll('.fb-nav-avatar, .jmd-avatar, .jmh-avatar').forEach(img => {
                                img.src = e.data.avatarUrl;
                            });
                        }
                        if (e.data.displayName) {
                            document.querySelectorAll('.sidebar-user-name, .jmd-user-name').forEach(el => {
                                el.textContent = e.data.displayName;
                                el.title = e.data.displayName;
                            });
                        }
                    }
                });

                // 4. Kiểm tra tham số ?open= trên URL để tự động mở tab con ban đầu
                const urlParams = new URLSearchParams(window.location.search);
                const initialOpenUrl = urlParams.get('open');
                if (initialOpenUrl) {
                    // Xóa param ?open= ngay lập tức để giữ URL luôn sạch là URL dashboard gốc
                    const cleanUrl = window.location.pathname;
                    window.history.replaceState(null, '', cleanUrl);

                    // Tìm sidebar tương ứng để lấy tiêu đề và icon
                    let matchedTitle = 'Chức năng';
                    let matchedIcon = '';

                    if (initialOpenUrl.includes('/messages')) {
                        matchedTitle = 'Tin nhắn và hỗ trợ';
                        matchedIcon = '<svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>';
                    } else if (initialOpenUrl.includes('/notifications')) {
                        matchedTitle = 'Tất cả thông báo';
                        matchedIcon = '<svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>';
                    } else if (initialOpenUrl.includes('/auth/change-password')) {
                        matchedTitle = 'Đổi mật khẩu';
                        matchedIcon = '<svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>';
                    } else if (initialOpenUrl.includes('/employers/')) {
                        matchedTitle = 'hồ sơ doanh nghiệp';
                        matchedIcon = '<svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>';
                    } else if (initialOpenUrl.includes('/jobs/')) {
                        matchedTitle = 'chi tiết việc làm';
                        matchedIcon = '<svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>';
                    } else {
                        document.querySelectorAll('.sidebar .sidebar-link').forEach(l => {
                            const h = l.getAttribute('href');
                            if (h && initialOpenUrl.includes(h.replace(/[\?&]embedded=1/g, ''))) {
                                matchedTitle = l.getAttribute('data-title') || l.querySelector('span')?.innerText?.trim() || matchedTitle;
                                matchedIcon = l.querySelector('.icon-svg')?.outerHTML || '';
                            }
                        });
                    }

                    // Mở tab con
                    this.openTab(initialOpenUrl, matchedTitle, matchedIcon);
                }

                this.updateJobyLauncher(window.location.href);
            },

            formatTabTitle(rawTitle) {
                if (!rawTitle) return 'Tab';
                let t = rawTitle.trim();
                t = t.replace(/\s*-\s*JobLink.*$/i, '').replace(/\s*\|\s*JobLink.*$/i, '').trim();

                const lower = t.toLowerCase();
                const map = {
                    'bảng điều khiển': 'Trang chủ',
                    'bảng điều khiển quản trị': 'Trang chủ',
                    'tổng quan': 'Trang chủ',
                    'trang chủ': 'Trang chủ',
                    'tất cả thông báo': 'Thông báo',
                    'thông báo hệ thống': 'Thông báo',
                    'tin nhắn và hỗ trợ': 'Tin nhắn',
                    'tin nhắn trao đổi': 'Tin nhắn',
                    'tin nhắn và phỏng vấn': 'Tin nhắn',
                    'đăng tin tuyển dụng': 'Đăng tin',
                    'đăng tin mới': 'Đăng tin',
                    'danh sách tin đăng': 'Danh sách tin',
                    'dnh sách tin đăng': 'Danh sách tin',
                    'quản lý tin tuyển dụng': 'Quản lý tin',
                    'tin tuyển dụng': 'Quản lý tin',
                    'hồ sơ người lao động': 'Hồ sơ',
                    'quản lý nlđ đề xuất': 'NLĐ đề xuất',
                    'quản ý nlđ đề xuất': 'NLĐ đề xuất',
                    'đánh giá sau ca (part-time)': 'Đánh giá ca',
                    'hồ sơ ứng tuyển': 'Ứng tuyển',
                    'hồ sơ đã ứng tuyển': 'Ứng tuyển',
                    'danh sách ứng tuyển': 'Ứng tuyển',
                    'danh sách người lao động': 'Người lao động',
                    'tìm kiếm người lao động': 'Tìm lao động',
                    'hồ sơ cá nhân': 'Hồ sơ',
                    'quản lý hồ sơ': 'Hồ sơ',
                    'hồ sơ năng lực': 'Hồ sơ',
                    'hồ sơ': 'Hồ sơ',
                    'tạo hồ sơ mới': 'Tạo hồ sơ',
                    'việc làm đã lưu': 'Việc đã lưu',
                    'tìm việc làm': 'Tìm việc',
                    'tìm việc và gợi ý ai': 'Tìm việc AI',
                    'tra cứu việc làm sàn': 'Tìm việc',
                    'đã ứng tuyển': 'Ứng tuyển',
                    'lịch phỏng vấn': 'Lịch hẹn',
                    'lịch hẹn và phỏng vấn': 'Lịch hẹn',
                    'lịch hẹn phỏng vấn': 'Lịch hẹn',
                    'hợp đồng điện tử': 'Hợp đồng',
                    'hợp đồng của tôi': 'Hợp đồng',
                    'quản lý hợp đồng': 'Hợp đồng',
                    'hợp đồng điện tử sàn': 'Hợp đồng',
                    'chữ ký số và hợp đồng': 'Chữ ký số',
                    'chữ ký số & hợp đồng': 'Chữ ký số',
                    'thiết lập doanh nghiệp và chữ ký số': 'Chữ ký số',
                    'xác minh doanh nghiệp': 'Xác minh DN',
                    'thông tin doanh nghiệp': 'Hồ sơ cty',
                    'thông tin công ty': 'Hồ sơ cty',
                    'đánh giá của tôi': 'Đánh giá',
                    'đánh giá 2 chiều': 'Đánh giá',
                    'đánh giá ca làm (part-time)': 'Đánh giá',
                    'kiểm duyệt đánh giá': 'Duyệt ĐG',
                    'đổi mật khẩu': 'Đổi mật khẩu',
                    'cài đặt tài khoản': 'Cài đặt',
                    'hỗ trợ và cskh': 'CSKH'
                };

                if (map[lower]) return map[lower];

                if (lower.includes('danh sách tin') || lower.includes('dnh sách tin')) return 'Danh sách tin';
                if (lower.includes('đăng tin')) return 'Đăng tin';
                if (lower.includes('tin tuyển dụng')) return 'Quản lý tin';
                if (lower.includes('ứng tuyển')) return 'Ứng tuyển';
                if (lower.includes('người lao động')) return 'Người lao động';
                if (lower.includes('hồ sơ')) return 'Hồ sơ';
                if (lower.includes('tìm việc')) return 'Tìm việc AI';
                if (lower.includes('việc làm')) return 'Tìm việc';
                if (lower.includes('phỏng vấn') || lower.includes('lịch hẹn')) return 'Lịch hẹn';
                if (lower.includes('chữ ký số')) return 'Chữ ký số';
                if (lower.includes('hợp đồng')) return 'Hợp đồng';
                if (lower.includes('xác minh')) return 'Xác minh DN';
                if (lower.includes('thông báo')) return 'Thông báo';
                if (lower.includes('tin nhắn')) return 'Tin nhắn';
                if (lower.includes('đánh giá')) return 'Đánh giá';
                if (lower.includes('công ty') || lower.includes('doanh nghiệp')) return 'Hồ sơ cty';
                if (lower.includes('cài đặt')) return 'Cài đặt';

                if (t.length > 13) {
                    return t.substring(0, 12) + '…';
                }
                return t;
            },

            getTabKeyFromUrl(url) {
                try {
                    const u = new URL(url, window.location.origin);
                    let p = u.pathname || '';
                    while (true) {
                        let prev = p;
                        p = p.replace(/^\/(Joblink|public)/i, '');
                        if (p === prev) break;
                    }
                    p = p.replace(/[^a-zA-Z0-9_-]/g, '_').replace(/^_+|_+$/g, '').toLowerCase();
                    if (u.search && u.search.length > 1) {
                        let q = u.search.replace(/[\?&]embedded=1/g, '').replace(/[^a-zA-Z0-9_-]/g, '_').replace(/^_+|_+$/g, '');
                        if (q) p += '_' + q;
                    }
                    return p || 'page';
                } catch(e) {
                    return 'tab_' + Math.random().toString(36).substr(2, 6);
                }
            },

            openTab(url, title, iconSvg = '', linkElement = null) {
                if (!url) return;

                // Nếu bấm về chính trang Dashboard / Trang gốc -> chuyển về tab mẹ
                const rootUrls = ['<?= $targetDashPath ?>', '/employer/dashboard', '/seeker/dashboard', '/', ''];
                let cleanPath = url.replace(window.location.origin, '').split('?')[0];
                while (true) {
                    let prev = cleanPath;
                    cleanPath = cleanPath.replace(/^\/(Joblink|public)/i, '');
                    if (cleanPath === prev) break;
                }
                if (!cleanPath.startsWith('/')) cleanPath = '/' + cleanPath;

                if (rootUrls.includes(cleanPath)) {
                    this.switchTab('root');
                    return;
                }

                const tabKey = this.getTabKeyFromUrl(url);

                // Nếu tab con này đã mở rồi -> chỉ cần chuyển tab, không tải lại
                if (this.openedTabs.has(tabKey)) {
                    const existing = this.openedTabs.get(tabKey);
                    if (url && existing && existing.url !== url && url.includes('?')) {
                        existing.url = url;
                        const sep = url.includes('?') ? '&' : '?';
                        if (existing.iframeEl) {
                            existing.iframeEl.src = url.replace(/[\?&]embedded=1/g, '') + sep + 'embedded=1';
                        }
                    }
                    this.switchTab(tabKey);
                    return;
                }

                this.startLoading();

                // Chuẩn bị URL nhúng (kèm cờ embedded=1)
                const cleanUrl = url.replace(/[\?&]embedded=1/g, '');
                const sep = cleanUrl.includes('?') ? '&' : '?';
                const embeddedUrl = cleanUrl + sep + 'embedded=1';

                let currentIcon = iconSvg;
                if (!currentIcon) {
                    if (url.includes('/messages')) {
                        currentIcon = '<svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>';
                    } else if (url.includes('/notifications')) {
                        currentIcon = '<svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>';
                    } else if (url.includes('/auth/change-password')) {
                        currentIcon = '<svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>';
                    } else if (url.includes('/employers')) {
                        currentIcon = '<svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>';
                    } else if (url.includes('/jobs')) {
                        currentIcon = '<svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>';
                    } else {
                        document.querySelectorAll('.sidebar .sidebar-link').forEach(l => {
                            const h = l.getAttribute('href');
                            if (h && url.includes(h.replace(/[\?&]embedded=1/g, ''))) {
                                currentIcon = l.querySelector('.icon-svg')?.outerHTML || '';
                            }
                        });
                    }
                }

                const shortTitle = this.formatTabTitle(title);

                // 1. Tạo thẻ Chrome tab con trên thanh tab
                const tabEl = document.createElement('div');
                tabEl.className = 'chrome-tab';
                tabEl.id = 'mtab-' + tabKey;
                tabEl.title = title; // Hiển thị đầy đủ tiêu đề khi hover chuột
                tabEl.innerHTML = `
                    <span class="chrome-tab-icon">${currentIcon || '<svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>'}</span>
                    <span class="chrome-tab-title">${shortTitle}</span>
                    <span class="chrome-tab-reload" title="Tải lại tab này">
                        <svg class="icon-svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"></polyline><polyline points="1 20 1 14 7 14"></polyline><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path></svg>
                    </span>
                    <span class="chrome-tab-close" title="Đóng tab này (Ctrl+W / Alt+W / Ctrl+Q)">✕</span>
                `;

                // Bắt sự kiện chuyển tab khi click
                tabEl.addEventListener('click', (e) => {
                    if (e.target.classList.contains('chrome-tab-close') || e.target.closest('.chrome-tab-reload')) return;
                    MasterWorkspace.switchTab(tabKey);
                });

                // Bắt sự kiện click nút tải lại riêng tab này
                const tabReloadBtn = tabEl.querySelector('.chrome-tab-reload');
                if (tabReloadBtn) {
                    tabReloadBtn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        MasterWorkspace.reloadTab(tabKey);
                    });
                }

                // Bắt sự kiện click nút đóng tab ✕
                const closeBtn = tabEl.querySelector('.chrome-tab-close');
                closeBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    MasterWorkspace.closeTab(tabKey);
                });

                document.getElementById('masterChromeTabsStrip').appendChild(tabEl);

                // 2. Tạo panel chứa Iframe độc lập (kèm skeleton placeholder chống chớp trắng / khựng)
                const panelEl = document.createElement('div');
                panelEl.className = 'master-tab-panel';
                panelEl.id = 'mpanel-' + tabKey;

                // Skeleton placeholder nhẹ nhàng hiển thị ngay lập tức
                const skeletonEl = document.createElement('div');
                skeletonEl.className = 'tab-panel-skeleton';
                skeletonEl.innerHTML = `
                    <div class="tab-skeleton-spinner"></div>
                    <span class="tab-skeleton-label">Đang mở ${shortTitle}...</span>
                `;
                panelEl.appendChild(skeletonEl);

                const iframeEl = document.createElement('iframe');
                iframeEl.className = 'workspace-tab-iframe';
                iframeEl.id = 'mframe-' + tabKey;
                iframeEl.style.opacity = '0';
                iframeEl.style.transition = 'opacity 0.15s ease';
                iframeEl.src = embeddedUrl;

                const onTabIframeLoad = () => {
                    skeletonEl.style.opacity = '0';
                    setTimeout(() => skeletonEl.remove(), 160);
                    iframeEl.style.opacity = '1';
                    MasterWorkspace.stopLoading();
                    iframeEl.removeEventListener('load', onTabIframeLoad);
                };
                iframeEl.addEventListener('load', onTabIframeLoad);

                panelEl.appendChild(iframeEl);
                document.getElementById('masterPanelsContainer').appendChild(panelEl);

                // Lưu vào danh bạ tab đang mở
                this.openedTabs.set(tabKey, {
                    url: url,
                    title: title,
                    icon: currentIcon,
                    tabEl: tabEl,
                    panelEl: panelEl,
                    iframeEl: iframeEl
                });

                this.updateCloseAllBtn();
                this.switchTab(tabKey);
                this.saveTabsState();
            },

            saveTabsState() {
                try {
                    const tabsToSave = [];
                    this.openedTabs.forEach((data, key) => {
                        tabsToSave.push({
                            key: key,
                            url: data.url,
                            title: data.title,
                            icon: data.icon
                        });
                    });
                    sessionStorage.setItem('user_workspace_persistent_tabs', JSON.stringify({
                        userId: <?= json_encode($_SESSION['user']['account_id'] ?? null) ?>,
                        activeTab: this.currentActiveTab,
                        tabs: tabsToSave
                    }));
                } catch(e) {}
            },

            clearAllWorkspaceTabs() {
                window.isNavigatingAway = true;
                try {
                    sessionStorage.removeItem('user_workspace_persistent_tabs');
                    sessionStorage.removeItem('user_workspace_restore_tabs');
                    sessionStorage.removeItem('admin_workspace_persistent_tabs');
                    sessionStorage.removeItem('master_restore_tabs');
                    localStorage.removeItem('user_workspace_persistent_tabs');
                    localStorage.removeItem('admin_workspace_persistent_tabs');
                } catch(e) {}

                if (typeof this.closeAllChildTabs === 'function') {
                    this.closeAllChildTabs(false);
                }
            },

            switchTab(tabKey) {
                this.currentActiveTab = tabKey;
                this.saveTabsState();

                // Bỏ active tất cả các tab trên thanh Chrome
                document.querySelectorAll('#masterChromeTabsStrip .chrome-tab').forEach(t => t.classList.remove('active'));

                // Ẩn tất cả các panel
                const rootPanel = document.getElementById('mpanel-root');
                if (rootPanel) {
                    rootPanel.style.display = 'none';
                    rootPanel.classList.add('hidden');
                    rootPanel.classList.remove('active');
                }
                document.querySelectorAll('.master-tab-panel').forEach(p => p.classList.remove('active'));

                let currentUrl = '';
                if (tabKey === 'root') {
                    document.getElementById('mtab-root').classList.add('active');
                    if (rootPanel) {
                        rootPanel.style.display = 'flex';
                        rootPanel.classList.remove('hidden');
                        rootPanel.classList.add('active');
                    }

                    // Đồng bộ highlight menu Dashboard trên sidebar
                    document.querySelectorAll('.sidebar .sidebar-link').forEach(l => l.classList.remove('active'));
                    const dashLink = document.querySelector('.sidebar .sidebar-link[href*="dashboard"]');
                    if (dashLink) dashLink.classList.add('active');
                    currentUrl = window.location.href;
                } else {
                    const tabData = this.openedTabs.get(tabKey);
                    if (tabData) {
                        tabData.tabEl.classList.add('active');
                        tabData.panelEl.classList.add('active');

                        // Đồng bộ highlight đúng 1 mục menu khớp nhất trên sidebar (ưu tiên khớp chính xác / đường dẫn dài nhất)
                        const normalizeNavPath = (rawUrl) => {
                            try {
                                return new URL(rawUrl, window.location.origin).pathname.replace(/\/+$/, '').toLowerCase();
                            } catch (e) {
                                return String(rawUrl || '').split('?')[0].split('#')[0].replace(/\/+$/, '').toLowerCase();
                            }
                        };
                        const activePath = normalizeNavPath(tabData.url);
                        let bestMatchLink = null;
                        let bestMatchLen = -1;

                        document.querySelectorAll('.sidebar .sidebar-link').forEach(l => {
                            l.classList.remove('active');
                            const h = l.getAttribute('href');
                            if (!h) return;
                            const linkPath = normalizeNavPath(h);
                            if (!linkPath) return;
                            if ((activePath === linkPath || activePath.startsWith(linkPath + '/')) && linkPath.length > bestMatchLen) {
                                bestMatchLink = l;
                                bestMatchLen = linkPath.length;
                            }
                        });
                        if (bestMatchLink) {
                            bestMatchLink.classList.add('active');
                        }
                        currentUrl = tabData.url;
                    }
                }

                this.updateCloseAllBtn();
                // Ẩn nút Joby lơ lửng nếu tab hiện tại là trang Tin nhắn (nơi đã có sẵn khung chat Joby AI trực tiếp)
                // và tự động hiện lại khi chuyển sang các tab khác hoặc về Dashboard
                this.updateJobyLauncher(currentUrl);
            },

            updateJobyLauncher(url) {
                const isMessages = (url && url.includes('/messages'))
                    || window.location.pathname.includes('/messages')
                    || window.location.href.includes('/messages');
                if (typeof window.setJobyLauncherVisible === 'function') {
                    window.setJobyLauncherVisible(!isMessages);
                } else {
                    const launcher = document.getElementById('joblink-ai-launcher');
                    if (launcher) launcher.style.display = isMessages ? 'none' : '';
                }
            },

            reloadTab(tabKey) {
                if (!tabKey) tabKey = this.currentActiveTab;
                this.startLoading();

                if (tabKey === 'root') {
                    const rootReloadIcon = document.querySelector('#mtab-root .chrome-tab-reload .icon-svg');
                    if (rootReloadIcon) rootReloadIcon.classList.add('tab-spin-anim');

                    // Lưu danh sách các tab đang mở vào sessionStorage để phục hồi lại sau khi root reload
                    try {
                        const tabsToSave = [];
                        this.openedTabs.forEach((data, key) => {
                            tabsToSave.push({
                                url: data.url,
                                title: data.title,
                                icon: data.icon
                            });
                        });
                        sessionStorage.setItem('user_workspace_restore_tabs', JSON.stringify({
                            activeTab: this.currentActiveTab,
                            tabs: tabsToSave
                        }));
                    } catch(e) {}

                    window.location.reload();
                    return;
                }

                const tabData = this.openedTabs.get(tabKey);
                if (tabData && tabData.iframeEl) {
                    const tabReloadIcon = tabData.tabEl.querySelector('.chrome-tab-reload .icon-svg');
                    if (tabReloadIcon) {
                        tabReloadIcon.classList.add('tab-spin-anim');
                    }

                    const onReloadFinished = () => {
                        this.stopLoading();
                        if (tabReloadIcon) tabReloadIcon.classList.remove('tab-spin-anim');
                        tabData.iframeEl.removeEventListener('load', onReloadFinished);
                    };
                    tabData.iframeEl.addEventListener('load', onReloadFinished);

                    try {
                        tabData.iframeEl.contentWindow.location.reload();
                    } catch(e) {
                        tabData.iframeEl.src = tabData.iframeEl.src;
                    }
                } else {
                    this.stopLoading();
                }
            },

            reloadActiveTab() {
                this.reloadTab(this.currentActiveTab);
            },

            closeActiveTab() {
                if (this.currentActiveTab && this.currentActiveTab !== 'root') {
                    this.closeTab(this.currentActiveTab);
                }
            },

            closeTab(tabKey) {
                const tabData = this.openedTabs.get(tabKey);
                if (!tabData) return;

                // Kiểm tra cảnh báo nếu có thay đổi chưa lưu trong tab con
                try {
                    if (tabData.iframeEl && tabData.iframeEl.contentWindow) {
                        const iframeDoc = tabData.iframeEl.contentDocument || tabData.iframeEl.contentWindow.document;
                        const unsavedBar = iframeDoc ? iframeDoc.getElementById('discord-unsaved-notice-bar') : null;
                        if (unsavedBar && unsavedBar.classList.contains('is-visible')) {
                            if (!confirm('Bạn có thay đổi chưa lưu trong tab này. Bạn có chắc chắn muốn đóng tab?')) {
                                return;
                            }
                        }
                    }
                } catch(e) {}

                tabData.tabEl.remove();
                tabData.panelEl.remove();
                this.openedTabs.delete(tabKey);

                this.updateCloseAllBtn();
                this.saveTabsState();

                // Nếu tab vừa đóng đang hiển thị, tự động chuyển về tab con gần nhất hoặc về Trang mẹ
                if (this.currentActiveTab === tabKey) {
                    if (this.openedTabs.size > 0) {
                        const lastKey = Array.from(this.openedTabs.keys())[this.openedTabs.size - 1];
                        this.switchTab(lastKey);
                    } else {
                        this.switchTab('root');
                    }
                }
            },

            closeAllChildTabs(keepActive = true) {
                const activeKey = (keepActive && this.currentActiveTab && this.currentActiveTab !== 'root' && this.openedTabs.has(this.currentActiveTab))
                    ? this.currentActiveTab
                    : null;

                Array.from(this.openedTabs.entries()).forEach(([key, tabData]) => {
                    if (activeKey && key === activeKey) return;
                    tabData.tabEl.remove();
                    tabData.panelEl.remove();
                    this.openedTabs.delete(key);
                });

                this.updateCloseAllBtn();
                this.saveTabsState();
                this.switchTab(activeKey || 'root');
            },

            updateCloseAllBtn() {
                const btn = document.getElementById('masterCloseAllBtn');
                if (!btn) return;
                const hasOtherChildTabs = (this.currentActiveTab === 'root')
                    ? (this.openedTabs.size >= 1)
                    : (this.openedTabs.size >= 2);
                btn.style.display = hasOtherChildTabs ? 'inline-flex' : 'none';
            },

            startLoading() {
                if (this.loadingBar) {
                    this.loadingBar.style.width = '35%';
                    this.loadingBar.style.opacity = '1';
                }
            },

            stopLoading() {
                if (this.loadingBar) {
                    this.loadingBar.style.width = '100%';
                    setTimeout(() => {
                        this.loadingBar.style.opacity = '0';
                        this.loadingBar.style.width = '0%';
                    }, 200);
                }
            }
        };

        // ====================================================================
        // QUẢN LÝ THU GỌN / MỞ RỘNG THANH MENU USER / DOANH NGHIỆP SIDEBAR (~56px)
        // ====================================================================
        const UserSidebarManager = {
            init() {
                const toggleBtn = document.getElementById('sidebarCollapseBtn');
                const isStoredCollapsed = localStorage.getItem('joblink_sidebar_collapsed') === '1';

                if (isStoredCollapsed) {
                    this.setCollapsed(true);
                }

                if (toggleBtn) {
                    toggleBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        const isCollapsed = document.body.classList.contains('sidebar-collapsed') || document.documentElement.classList.contains('sidebar-collapsed');
                        this.setCollapsed(!isCollapsed);
                    });
                }

                // Phím tắt Ctrl + B
                document.addEventListener('keydown', (e) => {
                    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') {
                        e.preventDefault();
                        const isCollapsed = document.body.classList.contains('sidebar-collapsed') || document.documentElement.classList.contains('sidebar-collapsed');
                        this.setCollapsed(!isCollapsed);
                    }
                });
            },

            setCollapsed(collapsed) {
                const toggleBtn = document.getElementById('sidebarCollapseBtn');
                if (collapsed) {
                    document.documentElement.classList.add('sidebar-collapsed');
                    document.body.classList.add('sidebar-collapsed');
                    localStorage.setItem('joblink_sidebar_collapsed', '1');
                    if (toggleBtn) toggleBtn.setAttribute('title', 'Mở rộng menu (Ctrl+B)');
                } else {
                    document.documentElement.classList.remove('sidebar-collapsed');
                    document.body.classList.remove('sidebar-collapsed');
                    localStorage.setItem('joblink_sidebar_collapsed', '0');
                    if (toggleBtn) toggleBtn.setAttribute('title', 'Thu gọn menu (Ctrl+B)');
                }
            }
        };

        // Lắng nghe phím tắt toàn cục:
        // - F5 / Ctrl+R: Chỉ tải lại tab hiện hành thay vì tải lại toàn bộ trang
        // - Ctrl+W / Alt+W / Ctrl+Q / Ctrl+F4: Đóng tab con hiện hành trong Dashboard
        window.addEventListener('keydown', (e) => {
            if (e.key === 'F5' || (e.ctrlKey && e.key.toLowerCase() === 'r')) {
                e.preventDefault();
                MasterWorkspace.reloadActiveTab();
                return;
            }

            const isCloseTab = (
                ((e.ctrlKey || e.metaKey) && (e.key === 'w' || e.key === 'W' || e.code === 'KeyW')) ||
                (e.altKey && (e.key === 'w' || e.key === 'W' || e.code === 'KeyW')) ||
                ((e.ctrlKey || e.metaKey) && (e.key === 'q' || e.key === 'Q' || e.code === 'KeyQ')) ||
                (e.ctrlKey && e.key === 'F4')
            );

            if (isCloseTab) {
                if (MasterWorkspace.currentActiveTab && MasterWorkspace.currentActiveTab !== 'root') {
                    e.preventDefault();
                    e.stopPropagation();
                    MasterWorkspace.closeActiveTab();
                }
            }
        });

        // Tự động kích hoạt Keyboard lock API khi ở chế độ toàn màn hình (Fullscreen / F11)
        // giúp Chrome cho phép bắt phím tắt Ctrl+W trực tiếp mà không tắt tab trình duyệt
        if ('keyboard' in navigator && typeof navigator.keyboard.lock === 'function') {
            const handleKeyLock = async () => {
                if (document.fullscreenElement) {
                    try {
                        await navigator.keyboard.lock(['KeyW', 'KeyR']);
                    } catch(err) {}
                }
            };
            document.addEventListener('fullscreenchange', handleKeyLock);
            document.addEventListener('webkitfullscreenchange', handleKeyLock);
        }

        // Bảo vệ chống vô tình đóng mất toàn bộ tab trình duyệt khi đang mở nhiều tab công việc trong Dashboard
        window.addEventListener('beforeunload', (e) => {
            if (window.isNavigatingAway) return;
            if (window.MasterWorkspace && window.MasterWorkspace.openedTabs && window.MasterWorkspace.openedTabs.size > 0) {
                e.preventDefault();
                e.returnValue = '';
                return '';
            }
        });

        window.MasterWorkspace = MasterWorkspace;

        document.addEventListener('DOMContentLoaded', () => {
            MasterWorkspace.init();
            UserSidebarManager.init();
        });
    </script>
    <script src="<?= asset('js/ai_chatbox.js?v=' . (file_exists(__DIR__ . '/../../js/ai_chatbox.js') ? filemtime(__DIR__ . '/../../js/ai_chatbox.js') : time())) ?>"></script>
    <script src="<?= asset('js/mobile.js') ?>"></script>
    <?php if (!empty($extraJs)): ?>
        <?php foreach ((array)$extraJs as $jsFile): ?>
            <?php
                $jsFsPath = __DIR__ . '/../../' . ltrim($jsFile, '/');
                $jsVer = file_exists($jsFsPath) ? filemtime($jsFsPath) : time();
            ?>
            <script src="<?= asset($jsFile . '?v=' . $jsVer) ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    <?= class_exists('DialogHelper') ? DialogHelper::renderFlashScript() : '' ?>
</body>
</html>
