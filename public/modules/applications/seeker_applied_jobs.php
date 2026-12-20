<?php
// Phân loại lời mời từ NTD vs Hồ sơ chủ động nộp
$invitations = [];
$selfApplied = [];

foreach ($appliedJobs as $jobApp) {
    if (in_array($jobApp['request_status'], ['invited', 'invitation_accepted', 'invitation_rejected'])) {
        $invitations[] = $jobApp;
    } else {
        $selfApplied[] = $jobApp;
    }
}

$pendingInvitationsCount = count(array_filter($invitations, function($inv) {
    return ($inv['request_status'] ?? '') === 'invited';
}));

$requestedTab = trim($_GET['tab'] ?? '');
if (in_array($requestedTab, ['applied', 'invitations'], true)) {
    $activeTab = $requestedTab;
} elseif (empty($selfApplied) && !empty($invitations)) {
    $activeTab = 'invitations';
} else {
    $activeTab = 'applied';
}

/**
 * Hàm phân tích tiến độ hồ sơ tuyển dụng
 */
function evaluateAppProgress($app) {
    $status = $app['request_status'] ?? 'pending';
    $meetingDate = !empty($app['meeting_date']) ? $app['meeting_date'] : null;
    $meetingStatus = $app['meeting_status'] ?? null;
    $deadline = !empty($app['response_deadline']) ? strtotime($app['response_deadline']) : null;
    $today = strtotime(date('Y-m-d'));

    // 1. Nếu đã qua phỏng vấn / được duyệt trúng tuyển -> xét quyết định của Người lao động
    if (in_array($status, ['accepted', 'invitation_accepted'])) {
        $decision = $app['seeker_decision'] ?? 'pending_confirm';
        if ($decision === 'declined') {
            return [
                'percent' => 100,
                'step' => 4,
                'label' => 'Đã từ chối nhận việc',
                'badge_class' => 'badge-danger',
                'color' => '#ef4444',
                'state_type' => 'offer_declined'
            ];
        }
        if ($decision === 'pending_confirm') {
            return [
                'percent' => 90,
                'step' => 3,
                'label' => 'Đậu PV - Chờ bạn xác nhận đi làm',
                'badge_class' => 'badge-primary',
                'color' => '#0284c7',
                'state_type' => 'offer_pending'
            ];
        }
        return [
            'percent' => 100,
            'step' => 4,
            'label' => 'Đã chốt đi làm chính thức (100%)',
            'badge_class' => 'badge-success',
            'color' => '#10b981',
            'state_type' => 'accepted'
        ];
    }

    // 2. Nếu đã Reject
    if (in_array($status, ['rejected', 'invitation_rejected'])) {
        return [
            'percent' => 100,
            'step' => 4,
            'label' => 'Đã hoàn tất xét duyệt (Chưa phù hợp)',
            'badge_class' => 'badge-danger',
            'color' => '#ef4444',
            'state_type' => 'rejected'
        ];
    }

    // 3. Nếu đã có lịch hẹn phỏng vấn
    if (!empty($meetingDate)) {
        $mTime = strtotime($meetingDate);
        $isPastMeeting = ($mTime < $today) || ($meetingStatus === 'completed');

        // Nếu đã qua ngày phỏng vấn hoặc hoàn thành phỏng vấn -> Tiến độ 75%
        if ($isPastMeeting) {
            $isOverdue = false;
            $daysLeft = null;
            if (!$deadline) {
                // Mặc định 3 ngày sau ngày PV
                $deadline = strtotime($meetingDate . ' +3 days 23:59:59');
            }
            $now = time();
            if ($now > $deadline) {
                $isOverdue = true;
            } else {
                $daysLeft = ceil(($deadline - $now) / 86400);
            }

            return [
                'percent' => 75,
                'step' => 3,
                'label' => 'Đã phỏng vấn xong (75%) - Chờ kết quả',
                'badge_class' => 'badge-primary',
                'color' => '#0d9488',
                'state_type' => 'interview_completed',
                'deadline' => $deadline,
                'is_overdue' => $isOverdue,
                'days_left' => $daysLeft
            ];
        } else {
            // Đã lên lịch phỏng vấn sắp tới -> Tiến độ 50%
            $daysToPrep = ceil(($mTime - $today) / 86400);
            return [
                'percent' => 50,
                'step' => 2,
                'label' => 'Đã lên lịch PV (50%) - Đang chuẩn bị',
                'badge_class' => 'badge-warning',
                'color' => '#f59e0b',
                'state_type' => 'interview_scheduled',
                'days_to_prep' => $daysToPrep
            ];
        }
    }

    // 4. Mới nộp hồ sơ, chờ duyệt -> Tiến độ 25%
    return [
        'percent' => 25,
        'step' => 1,
        'label' => 'Đã nộp hồ sơ (25%) - Chờ xét duyệt',
        'badge_class' => 'badge-slate',
        'color' => '#64748b',
        'state_type' => 'pending'
    ];
}

ob_start();
?>

<style>
.applied-section-tabs {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    border-bottom: 2px solid #e2e8f0;
    margin-bottom: 1.35rem;
    overflow-x: auto;
    scrollbar-width: none;
}
.applied-section-tabs::-webkit-scrollbar {
    display: none;
}
.applied-section-tab {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.7rem 1.1rem;
    border: none;
    border-bottom: 3px solid transparent;
    border-radius: 8px 8px 0 0;
    margin-bottom: -2px;
    background: transparent;
    color: #64748b;
    font: inherit;
    font-size: 0.9rem;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
    flex-shrink: 0;
    transition: background 0.16s ease, color 0.16s ease, border-color 0.16s ease;
}
.applied-section-tab:hover {
    color: #0f172a;
    background: #f8fafc;
}
.applied-section-tab.active {
    color: #0d9488;
    background: #f0fdfa;
    border-bottom-color: #0d9488;
}
.applied-tab-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 22px;
    height: 22px;
    padding: 0 0.45rem;
    border-radius: 9999px;
    font-size: 0.76rem;
    font-weight: 800;
    background: #e2e8f0;
    color: #475569;
    transition: background 0.16s ease, color 0.16s ease;
}
.applied-section-tab.active .applied-tab-count {
    background: #0d9488;
    color: #ffffff;
}
.applied-tab-alert {
    display: inline-flex;
    align-items: center;
    padding: 0.12rem 0.45rem;
    border-radius: 9999px;
    font-size: 0.7rem;
    font-weight: 800;
    background: #fef3c7;
    color: #b45309;
    border: 1px solid #fde68a;
}
.applied-section-panel[hidden] {
    display: none !important;
}
.applied-table-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    overflow: hidden;
}
.applied-table-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.8rem 1.15rem;
    border-bottom: 1px solid #e2e8f0;
    background: linear-gradient(135deg, #f8fafc 0%, #f0fdfa 100%);
    flex-wrap: wrap;
}
.applied-table-bar-title {
    margin: 0;
    font-size: 0.96rem;
    font-weight: 800;
    color: #0f172a;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
}
.applied-table-bar-hint {
    font-size: 0.8rem;
    color: #64748b;
}
.applied-table-wrap {
    overflow-y: auto;
    overflow-x: auto;
    max-height: 360px;
    position: relative;
}
.applied-list-table {
    width: 100%;
    table-layout: fixed;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 0.82rem;
}
.applied-list-table .app-w-stt { width: 42px; }
.applied-list-table .app-w-code { width: 64px; }
.applied-list-table .app-w-job { width: auto; }
.applied-list-table .app-w-emp { width: 18%; }
.applied-list-table .app-w-salary { width: 118px; }
.applied-list-table .app-w-date { width: 86px; }
.applied-list-table .app-w-status { width: 178px; }
.applied-list-table .app-w-action { width: 68px; }
.applied-list-table thead th {
    position: sticky !important;
    top: 0 !important;
    z-index: 10 !important;
    background: #f8fafc !important;
    color: #475569;
    font-size: 0.71rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.015em;
    padding: 0.62rem 0.5rem;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
    white-space: nowrap;
}
.applied-list-table tbody td {
    padding: 0.68rem 0.5rem;
    border-bottom: 1px solid #f1f5f9;
    color: #334155;
    vertical-align: middle;
    overflow-wrap: break-word;
    word-break: break-word;
    line-height: 1.38;
}
.applied-list-table tbody tr:last-child td {
    border-bottom: none;
}
.applied-list-row {
    cursor: pointer;
    transition: background-color 0.15s ease;
}
.applied-list-row:hover {
    background: #f0fdfa;
}
.applied-list-row:focus-visible {
    outline: 2px solid #0d9488;
    outline-offset: -2px;
}
.app-col-center {
    text-align: center !important;
}
.app-col-nowrap {
    white-space: nowrap;
}
.app-progress-cell {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    flex-wrap: wrap;
}
.app-btn-view {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.25rem;
    padding: 0.3rem 0.68rem;
    border-radius: 6px;
    font-size: 0.77rem;
    font-weight: 700;
    background: #f0fdfa;
    border: 1px solid #99f6e4;
    color: #0f766e;
    cursor: pointer;
    white-space: nowrap;
    transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
}
.applied-list-row:hover .app-btn-view,
.app-btn-view:hover {
    background: #0d9488;
    border-color: #0d9488;
    color: #ffffff;
}
/* Dialog chi tiết tiến độ hồ sơ */
.applied-detail-modal {
    position: fixed;
    inset: 0;
    z-index: 9990;
    background: rgba(15, 23, 42, 0.56);
    backdrop-filter: blur(2px);
    display: none;
    align-items: center;
    justify-content: center;
    padding: 1rem;
}
.applied-detail-modal.is-open {
    display: flex;
}
.applied-detail-dialog {
    width: 100%;
    max-width: 780px;
    max-height: 90vh;
    background: #ffffff;
    border-radius: 14px;
    box-shadow: 0 24px 55px rgba(15, 23, 42, 0.25);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    animation: appliedModalIn 0.16s ease-out;
}
@keyframes appliedModalIn {
    from { opacity: 0; transform: translateY(8px) scale(0.985); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}
.applied-detail-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 0.9rem 1.25rem;
    border-bottom: 1px solid #e2e8f0;
    background: #f8fafc;
}
.applied-detail-modal-title {
    margin: 0;
    font-size: 1.02rem;
    font-weight: 800;
    color: #0f172a;
    display: flex;
    align-items: center;
    gap: 0.45rem;
}
.applied-detail-modal-close {
    width: 32px;
    height: 32px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #64748b;
    border-radius: 8px;
    font-size: 1.25rem;
    line-height: 1;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.applied-detail-modal-close:hover {
    background: #f1f5f9;
    color: #0f172a;
}
.applied-detail-modal-body {
    padding: 1.25rem;
    overflow-y: auto;
    flex: 1 1 auto;
}
.applied-detail-modal-footer {
    display: flex;
    justify-content: flex-end;
    padding: 0.8rem 1.25rem;
    border-top: 1px solid #e2e8f0;
    background: #f8fafc;
}
@media (max-width: 640px) {
    .applied-section-tab {
        padding: 0.6rem 0.85rem;
        font-size: 0.84rem;
    }
    .applied-detail-modal-body {
        padding: 1rem;
    }
}
</style>

<div style="margin-bottom: 1rem;">
    <h1 style="font-size: 1.5rem; font-weight: 800; color: var(--dark); margin: 0;">Tiến độ ứng tuyển và lời mời việc làm</h1>
</div>

<!-- THANH NGANG CHUYỂN ĐỔI PHÂN MỤC -->
<div class="applied-section-tabs" role="tablist" aria-label="Phân mục tiến độ ứng tuyển">
    <button type="button"
            class="applied-section-tab <?= $activeTab === 'applied' ? 'active' : '' ?>"
            id="tab-btn-applied"
            role="tab"
            aria-selected="<?= $activeTab === 'applied' ? 'true' : 'false' ?>"
            aria-controls="tab-panel-applied"
            data-tab="applied"
            onclick="switchAppliedSection('applied')">
        <?= icon('chart', '', 16) ?>
        <span>Hồ sơ đã nộp</span>
        <span class="applied-tab-count"><?= count($selfApplied) ?></span>
    </button>

    <button type="button"
            class="applied-section-tab <?= $activeTab === 'invitations' ? 'active' : '' ?>"
            id="tab-btn-invitations"
            role="tab"
            aria-selected="<?= $activeTab === 'invitations' ? 'true' : 'false' ?>"
            aria-controls="tab-panel-invitations"
            data-tab="invitations"
            onclick="switchAppliedSection('invitations')">
        <?= icon('target', '', 16) ?>
        <span>Lời mời việc làm từ doanh nghiệp</span>
        <span class="applied-tab-count"><?= count($invitations) ?></span>
        <?php if ($pendingInvitationsCount > 0): ?>
            <span class="applied-tab-alert"><?= $pendingInvitationsCount ?> chờ phản hồi</span>
        <?php endif; ?>
    </button>
</div>

<!-- ========================================================================= -->
<!-- 1. KHU VỰC LỜI MỜI NHẬN VIỆC TRỰC TIẾP TỪ NHÀ TUYỂN DỤNG (2 CHIỀU)         -->
<!-- ========================================================================= -->
<div id="tab-panel-invitations" class="applied-section-panel" role="tabpanel" aria-labelledby="tab-btn-invitations" <?= $activeTab !== 'invitations' ? 'hidden' : '' ?>>
<div class="card" style="margin-bottom: 2rem; border: 1px solid #99f6e4; background: #fafdfc;">

    <?php if (empty($invitations)): ?>
        <div style="text-align: center; padding: 2rem; color: #64748b; font-size: 0.88rem;">
            Chưa có lời mời trực tiếp nào. Khi nhà tuyển dụng gửi lời mời, bạn sẽ nhận được thông báo tại đây!
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 1rem;">
            <?php foreach ($invitations as $inv): ?>
                <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                    <div style="flex: 1; min-width: 250px;">
                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem;">
                            <span class="badge badge-primary" style="font-size: 0.75rem;">Doanh nghiệp mời trực tiếp</span>
                            <span style="font-size: 0.78rem; color: #64748b;"><?= date('d/m/Y H:i', strtotime($inv['applied_at'])) ?></span>
                        </div>
                        <h4 style="margin: 0 0 0.25rem 0; font-size: 1.05rem;">
                            <a href="<?= url('/jobs/' . $inv['job_post_id']) ?>" class="workspace-nav-link" data-title="Tin: <?= htmlspecialchars(formatJobTitle($inv['job_title'])) ?>" style="color: #0d9488; text-decoration: none; font-weight: 700;">
                                <?= htmlspecialchars(formatJobTitle($inv['job_title'])) ?>
                            </a>
                        </h4>
                        <div style="font-size: 0.88rem; color: #334155; margin-bottom: 0.35rem; display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                            <?= icon('building', '', 14) ?>
                            <?php if (!empty($inv['employer_id'])): ?>
                                <a href="<?= url('/employers/' . $inv['employer_id']) ?>" class="workspace-nav-link" data-title="DN: <?= htmlspecialchars($inv['employer_name']) ?>" style="color: #0f172a; font-weight: 700; text-decoration: underline;" title="Xem trang doanh nghiệp">
                                    <?= htmlspecialchars($inv['employer_name']) ?>
                                </a>
                            <?php else: ?>
                                <strong><?= htmlspecialchars($inv['employer_name']) ?></strong>
                            <?php endif; ?>
                            · <?= icon('map_pin', '', 14) ?>
                            <?php
                                $invAddr = $inv['workplace_address'] ?? 'Bình Dương';
                                $invMapUrl = getGoogleMapsUrl($invAddr, $inv['workplace_map_url'] ?? '');
                            ?>
                            <a href="<?= htmlspecialchars($invMapUrl) ?>" target="_blank" rel="noopener noreferrer" style="color: #475569; text-decoration: underline;" title="Mở vị trí trên Google Maps">
                                <?= htmlspecialchars($invAddr) ?>
                            </a>
                            · <?= icon('dollar', '', 14) ?> <span style="color: #0d9488; font-weight: 700;"><?= formatSalary($inv['salary_amount'], $inv['employment_type']) ?></span>
                        </div>
                        <?php if (!empty($inv['available_work_dates'])): ?>
                            <div style="background: #f8fafc; border-left: 3px solid #0d9488; padding: 0.4rem 0.75rem; border-radius: 0 4px 4px 0; font-size: 0.82rem; color: #475569; margin-top: 0.4rem; display: flex; align-items: center; gap: 0.3rem;">
                                <?= icon('chat', '', 13) ?> <em>"<?= htmlspecialchars($inv['available_work_dates']) ?>"</em>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div>
                        <?php if ($inv['request_status'] === 'invited'): ?>
                            <div style="display: flex; gap: 0.5rem;">
                                <form action="<?= url('/seeker/invitation/respond/' . $inv['request_id']) ?>" method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="accept">
                                    <button type="submit" class="btn btn-success" style="font-weight: 700; padding: 0.5rem 1rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                                        <?= icon('check', '', 14) ?> Đồng ý lời mời
                                    </button>
                                </form>
                                <form action="<?= url('/seeker/invitation/respond/' . $inv['request_id']) ?>" method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="btn btn-outline" style="color: #dc2626; border-color: #fca5a5; padding: 0.5rem 0.85rem;" onclick="return confirm('Bạn có chắc muốn từ chối lời mời này?')">
                                        Từ chối
                                    </button>
                                </form>
                            </div>
                        <?php elseif ($inv['request_status'] === 'invitation_accepted'): ?>
                            <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.35rem;">
                                <span class="badge badge-success" style="font-size: 0.82rem; display: inline-flex; align-items: center; gap: 0.25rem;"><?= icon('check', '', 12) ?> Đã đồng ý nhận lời mời</span>
                                <div style="display: flex; gap: 0.35rem; margin-top: 0.25rem;">
                                    <a href="<?= url('/seeker/messages') ?>" class="btn btn-outline btn-sm" style="color: #0d9488; border-color: #0d9488; display: inline-flex; align-items: center; gap: 0.25rem;">
                                        <?= icon('chat', '', 12) ?> Nhắn tin với NTD
                                    </a>
                                    <a href="<?= url('/seeker/meetings') ?>" class="btn btn-primary btn-sm" style="display: inline-flex; align-items: center; gap: 0.25rem;">
                                        <?= icon('calendar', '', 12) ?> Xem lịch hẹn
                                    </a>
                                </div>
                            </div>
                        <?php else: ?>
                            <span class="badge badge-danger">Đã từ chối lời mời</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
</div>

<!-- ========================================================================= -->
<!-- 2. DANH SÁCH TIẾN ĐỘ HỒ SƠ BẠN ĐÃ ỨNG TUYỂN (DẠNG BẢNG + DIALOG CHI TIẾT) -->
<!-- ========================================================================= -->
<div id="tab-panel-applied" class="applied-section-panel" role="tabpanel" aria-labelledby="tab-btn-applied" <?= $activeTab !== 'applied' ? 'hidden' : '' ?>>

<?php if (empty($selfApplied)): ?>
    <div class="card" style="text-align: center; color: var(--slate-400); padding: 3rem 1rem;">
        <div style="margin-bottom: 0.5rem; color: #94a3b8;"><?= icon('file_text', '', 40) ?></div>
        <div style="font-weight: 600; color: #475569; margin-bottom: 0.25rem;">Bạn chưa nộp đơn vào vị trí nào</div>
        <p style="font-size: 0.88rem; color: #94a3b8; margin-bottom: 1rem;">Hãy khám phá hàng trăm việc làm lương tốt tại Bình Dương ngay hôm nay!</p>
        <a href="<?= url('/jobs') ?>" class="btn btn-primary btn-sm">Tìm việc làm ngay</a>
    </div>
<?php else:
    $openAppliedOfferIds = [];
    foreach ($selfApplied as $saItem) {
        if (!in_array($saItem['request_status'] ?? '', ['accepted', 'invitation_accepted'], true)) continue;
        $saDec = $saItem['seeker_decision'] ?? 'pending_confirm';
        $saOnb = !empty($saItem['onboarding_details']) ? json_decode($saItem['onboarding_details'], true) : null;
        $saPast = (($saItem['employment_type'] ?? 'full_time') !== 'full_time')
            && !empty($saOnb['end_date'])
            && strtotime($saOnb['end_date']) < strtotime(date('Y-m-d'));
        if ($saDec === 'pending_confirm' || ($saDec === 'confirmed' && !$saPast)) {
            $openAppliedOfferIds[] = intval($saItem['request_id']);
        }
    }
?>
    <div class="applied-table-card">
        <div class="applied-table-bar">
            <h2 class="applied-table-bar-title">
                <?= icon('file_text', '', 16) ?>
                <span>Danh sách hồ sơ đã nộp (<?= count($selfApplied) ?>)</span>
            </h2>
            <span class="applied-table-bar-hint">Bấm vào một dòng để xem đầy đủ tiến trình và chi tiết hồ sơ</span>
        </div>

        <div class="applied-table-wrap">
            <table class="applied-list-table" data-no-sticky="1">
                <colgroup>
                    <col class="app-w-stt">
                    <col class="app-w-code">
                    <col class="app-w-job">
                    <col class="app-w-emp">
                    <col class="app-w-salary">
                    <col class="app-w-date">
                    <col class="app-w-status">
                    <col class="app-w-action">
                </colgroup>
                <thead>
                    <tr>
                        <th class="app-col-center">STT</th>
                        <th class="app-col-nowrap">Mã đơn</th>
                        <th>Vị trí ứng tuyển</th>
                        <th>Nhà tuyển dụng</th>
                        <th class="app-col-nowrap">Mức lương</th>
                        <th class="app-col-nowrap">Ngày nộp</th>
                        <th class="app-col-nowrap">Tiến độ &amp; Trạng thái</th>
                        <th class="app-col-center">Chi tiết</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($selfApplied as $idx => $app):
                        $prog = evaluateAppProgress($app);
                        $reqId = intval($app['request_id']);
                        $shortStatusMap = [
                            'accepted' => 'Đã chốt đi làm',
                            'offer_pending' => 'Đậu PV · Chờ xác nhận',
                            'offer_declined' => 'Từ chối nhận việc',
                            'rejected' => 'Chưa phù hợp',
                            'interview_completed' => 'Chờ kết quả PV',
                            'interview_scheduled' => 'Đã lên lịch PV',
                            'pending' => 'Chờ xét duyệt',
                        ];
                        $shortStatus = $shortStatusMap[$prog['state_type']] ?? 'Đang xử lý';
                    ?>
                        <tr
                            class="applied-list-row"
                            tabindex="0"
                            role="button"
                            data-request-id="<?= $reqId ?>"
                        >
                            <td class="app-col-center" style="font-weight: 700; color: #64748b;"><?= $idx + 1 ?></td>
                            <td class="app-col-nowrap">
                                <span class="badge badge-slate" style="font-size: 0.74rem;">#<?= $reqId ?></span>
                            </td>
                            <td style="font-weight: 700; color: #0f172a;">
                                <?= htmlspecialchars(formatJobTitle($app['job_title'])) ?>
                            </td>
                            <td style="font-weight: 600; color: #0f766e;">
                                <?= htmlspecialchars($app['employer_name'] ?? '—') ?>
                            </td>
                            <td style="font-weight: 700; color: #047857; font-size: 0.78rem;">
                                <?= htmlspecialchars(formatSalary($app['salary_amount'], $app['employment_type'] ?? 'full_time')) ?>
                            </td>
                            <td class="app-col-nowrap" style="color: #475569; font-weight: 600;">
                                <?= !empty($app['applied_at']) ? date('d/m/Y', strtotime($app['applied_at'])) : '—' ?>
                            </td>
                            <td>
                                <div class="app-progress-cell">
                                    <span class="badge <?= $prog['badge_class'] ?>" style="font-size: 0.72rem; padding: 0.2rem 0.48rem; white-space: normal; line-height: 1.25;">
                                        <?= $prog['percent'] ?>% · <?= htmlspecialchars($shortStatus) ?>
                                    </span>
                                    <?php if (!empty($prog['is_overdue'])): ?>
                                        <span style="font-size: 0.72rem; font-weight: 700; color: #c2410c;">(Quá hạn PH)</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="app-col-center">
                                <button type="button" class="app-btn-view" data-request-id="<?= $reqId ?>">Xem</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php foreach ($selfApplied as $app):
        $prog = evaluateAppProgress($app);
        $onboarding = !empty($app['onboarding_details']) ? json_decode($app['onboarding_details'], true) : null;
        $reqId = intval($app['request_id']);
    ?>
        <template id="applied-detail-tpl-<?= $reqId ?>">
            <div style="border: 1px solid <?= ($prog['percent'] === 100 && $prog['state_type'] === 'accepted') ? '#6ee7b7' : '#e2e8f0' ?>; border-radius: 12px; padding: 1.25rem; background: #ffffff;">

                <!-- HEADER THẺ NGƯỜI LAO ĐỘNG: TÊN VIỆC LÀM, NTD, MỨC LƯƠNG và TIẾN ĐỘ -->
                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.25rem; border-bottom: 1px solid #f1f5f9; padding-bottom: 1rem;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem;">
                            <span class="badge badge-slate" style="font-size: 0.75rem;">Mã đơn: #<?= $app['request_id'] ?></span>
                            <span style="font-size: 0.78rem; color: #64748b;">Nộp lúc: <?= date('d/m/Y H:i', strtotime($app['applied_at'])) ?></span>
                        </div>
                        <h3 style="margin: 0 0 0.35rem 0; font-size: 1.2rem; font-weight: 800;">
                            <a href="<?= url('/jobs/' . $app['job_post_id']) ?>" class="workspace-nav-link" data-title="Tin: <?= htmlspecialchars(formatJobTitle($app['job_title'])) ?>" style="color: #0f172a; text-decoration: none;">
                                <?= htmlspecialchars(formatJobTitle($app['job_title'])) ?>
                            </a>
                        </h3>
                        <div style="font-size: 0.9rem; color: #475569; display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                            <span style="display: inline-flex; align-items: center; gap: 0.25rem;">
                                <?= icon('building', '', 14) ?>
                                <?php if (!empty($app['employer_id'])): ?>
                                    <a href="<?= url('/employers/' . $app['employer_id']) ?>" class="workspace-nav-link" data-title="DN: <?= htmlspecialchars($app['employer_name']) ?>" style="color: #0d9488; font-weight: 700; text-decoration: underline;" title="Xem trang doanh nghiệp">
                                        <?= htmlspecialchars($app['employer_name']) ?>
                                    </a>
                                <?php else: ?>
                                    <strong><?= htmlspecialchars($app['employer_name']) ?></strong>
                                <?php endif; ?>
                            </span>
                            <span>•</span>
                            <span style="color: #0d9488; font-weight: 700;"><?= formatSalary($app['salary_amount'], $app['employment_type'] ?? 'full_time') ?></span>
                            <span>•</span>
                            <?php
                                $appAddr = $app['workplace_address'] ?? 'Bình Dương';
                                $appMapUrl = getGoogleMapsUrl($appAddr, $app['workplace_map_url'] ?? '');
                            ?>
                            <span style="display: inline-flex; align-items: center; gap: 0.25rem;">
                                <?= icon('map_pin', '', 14) ?>
                                <a href="<?= htmlspecialchars($appMapUrl) ?>" target="_blank" rel="noopener noreferrer" style="color: #475569; text-decoration: underline;" title="Mở vị trí trên Google Maps">
                                    <?= htmlspecialchars($appAddr) ?>
                                </a>
                            </span>
                        </div>
                    </div>

                    <!-- BADGE % TIẾN ĐỘ -->
                    <div style="text-align: right;">
                        <div style="display: inline-flex; align-items: center; gap: 0.4rem; background: <?= ($prog['percent'] === 100 && $prog['state_type'] === 'accepted') ? '#ecfdf5' : (($prog['percent'] === 75) ? '#f0fdfa' : '#f8fafc') ?>; border: 1px solid <?= $prog['color'] ?>; padding: 0.4rem 0.85rem; border-radius: 9999px;">
                            <span style="font-weight: 800; font-size: 1rem; color: <?= $prog['color'] ?>;"><?= $prog['percent'] ?>%</span>
                            <span style="font-size: 0.8rem; font-weight: 700; color: #0f172a;"><?= $prog['label'] ?></span>
                        </div>
                    </div>
                </div>

                <!-- THANH TIẾN TRÌNH TRỰC QUAN (VISUAL PROGRESS STEPPER 4 BƯỚC) -->
                <div style="margin-bottom: 1.5rem; padding: 0.5rem 0;">
                    <div style="position: relative; margin-bottom: 1.5rem;">
                        <!-- Đường line nền -->
                        <div style="position: absolute; top: 14px; left: 5%; right: 5%; height: 4px; background: #e2e8f0; z-index: 1;"></div>
                        <!-- Đường line đã đi qua -->
                        <div style="position: absolute; top: 14px; left: 5%; width: <?= ($prog['step'] === 1 ? '15%' : ($prog['step'] === 2 ? '45%' : ($prog['step'] === 3 ? '75%' : '90%'))) ?>; height: 4px; background: <?= $prog['color'] ?>; z-index: 2; transition: width 0.3s;"></div>

                        <!-- 4 Mốc bước -->
                        <div style="position: relative; display: flex; justify-content: space-between; z-index: 3;">

                            <!-- Bước 1: Nộp hồ sơ -->
                            <div style="display: flex; flex-direction: column; align-items: center; text-align: center; width: 110px;">
                                <div style="width: 30px; height: 30px; border-radius: 50%; background: <?= ($prog['step'] >= 1) ? '#0d9488' : '#cbd5e1' ?>; color: #fff; font-weight: 700; font-size: 0.8rem; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                    <?= icon('check', '', 14) ?>
                                </div>
                                <span style="font-size: 0.78rem; font-weight: 700; color: #0f172a; margin-top: 0.35rem;">1. Nộp hồ sơ</span>
                                <span style="font-size: 0.7rem; color: #64748b;">(25%)</span>
                            </div>

                            <!-- Bước 2: Lên lịch phỏng vấn -->
                            <div style="display: flex; flex-direction: column; align-items: center; text-align: center; width: 120px;">
                                <div style="width: 30px; height: 30px; border-radius: 50%; background: <?= ($prog['step'] >= 2) ? '#0d9488' : '#cbd5e1' ?>; color: #fff; font-weight: 700; font-size: 0.8rem; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                    <?= ($prog['step'] >= 2) ? icon('check', '', 14) : '2' ?>
                                </div>
                                <span style="font-size: 0.78rem; font-weight: 700; color: #0f172a; margin-top: 0.35rem;">2. Lên lịch PV</span>
                                <span style="font-size: 0.7rem; color: #64748b;">(50%)</span>
                            </div>

                            <!-- Bước 3: Hoàn thành PV và Chờ kết quả -->
                            <div style="display: flex; flex-direction: column; align-items: center; text-align: center; width: 140px;">
                                <div style="width: 30px; height: 30px; border-radius: 50%; background: <?= ($prog['step'] >= 3) ? '#0d9488' : '#cbd5e1' ?>; color: #fff; font-weight: 700; font-size: 0.8rem; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                    <?= ($prog['step'] >= 3) ? icon('check', '', 14) : '3' ?>
                                </div>
                                <span style="font-size: 0.78rem; font-weight: 700; color: #0f172a; margin-top: 0.35rem;">3. Hoàn thành PV</span>
                                <span style="font-size: 0.7rem; color: #64748b;">(75% Chờ kết quả)</span>
                            </div>

                            <!-- Bước 4: Xác nhận / Bắt đầu đi làm -->
                            <div style="display: flex; flex-direction: column; align-items: center; text-align: center; width: 130px;">
                                <?php
                                    $step4Bg = '#cbd5e1';
                                    $step4Icon = '4';
                                    $step4Title = '4. Kết quả PV';
                                    $step4Sub = '(Chờ kết quả)';
                                    if ($prog['state_type'] === 'accepted') {
                                        $step4Bg = '#10b981';
                                        $step4Icon = icon('check', '', 14);
                                        $step4Title = '4. Bắt đầu đi làm';
                                        $step4Sub = '(Đã chốt đi làm)';
                                    } elseif ($prog['state_type'] === 'offer_pending') {
                                        $step4Bg = '#0284c7';
                                        $step4Icon = icon('clock', '', 14);
                                        $step4Title = '4. Xác nhận đi làm';
                                        $step4Sub = '(Chờ bạn quyết định)';
                                    } elseif ($prog['state_type'] === 'offer_declined') {
                                        $step4Bg = '#ef4444';
                                        $step4Icon = icon('x', '', 14);
                                        $step4Title = '4. Từ chối offer';
                                        $step4Sub = '(Không nhận việc)';
                                    } elseif ($prog['step'] >= 4) {
                                        $step4Bg = '#ef4444';
                                        $step4Icon = icon('x', '', 14);
                                        $step4Title = '4. Kết quả PV';
                                        $step4Sub = '(Chưa phù hợp)';
                                    }
                                ?>
                                <div style="width: 30px; height: 30px; border-radius: 50%; background: <?= $step4Bg ?>; color: #fff; font-weight: 700; font-size: 0.8rem; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                    <?= $step4Icon ?>
                                </div>
                                <span style="font-size: 0.78rem; font-weight: 700; color: #0f172a; margin-top: 0.35rem;"><?= $step4Title ?></span>
                                <span style="font-size: 0.7rem; color: #64748b;"><?= $step4Sub ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- NỘI DUNG CHI TIẾT TỪNG TRẠNG THÁI -->

                <!-- ========================================================= -->
                <!-- TRƯỜNG HỢP 1: ĐẬU PHỎNG VẤN (CHỜ XÁC NHẬN HOẶC ĐÃ CHỐT ĐI LÀM) -->
                <!-- ========================================================= -->
                <?php if (in_array($prog['state_type'], ['accepted', 'offer_pending'], true)):
                    $isOfferConfirmed = ($prog['state_type'] === 'accepted');
                    $otherAppliedCount = count(array_filter($openAppliedOfferIds, fn($oid) => $oid !== intval($app['request_id'])));
                    $appConfirmDateTxt = !empty($onboarding['start_date']) ? date('d/m/Y', strtotime($onboarding['start_date'])) : 'theo lịch hẹn';
                ?>
                    <div style="background: <?= $isOfferConfirmed ? 'linear-gradient(135deg, #f0fdf4 0%, #f0f9ff 48%, #faf5ff 100%)' : 'linear-gradient(135deg, #f0f9ff 0%, #fffbeb 100%)' ?>; border: 1.5px solid <?= $isOfferConfirmed ? '#a5f3fc' : '#bae6fd' ?>; border-radius: 14px; padding: 1.35rem; margin-bottom: 1rem; box-shadow: 0 8px 24px rgba(14, 165, 233, 0.08);">
                        <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.85rem;">
                            <div style="width: 44px; height: 44px; border-radius: 12px; background: <?= $isOfferConfirmed ? 'linear-gradient(135deg, #10b981 0%, #06b6d4 100%)' : 'linear-gradient(135deg, #0284c7 0%, #0d9488 100%)' ?>; display: flex; align-items: center; justify-content: center; color: #ffffff; box-shadow: 0 4px 12px rgba(6, 182, 212, 0.28); flex-shrink: 0;">
                                <?= icon('award', '', 24) ?>
                            </div>
                            <div>
                                <h4 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #0f172a;">
                                    <?= $isOfferConfirmed ? 'Đã xác nhận chốt đi làm chính thức!' : 'Chúc mừng bạn đã phỏng vấn thành công!' ?>
                                </h4>
                                <p style="margin: 0.2rem 0 0 0; font-size: 0.85rem; color: #475569;">
                                    <?php if ($isOfferConfirmed): ?>
                                        Bạn đã xác nhận nhận việc. Hãy chuẩn bị đầy đủ các giấy tờ cần thiết theo thông báo bên dưới.
                                    <?php else: ?>
                                        Doanh nghiệp đã duyệt bạn trúng tuyển. Bạn có thể tiếp tục phỏng vấn các nơi khác trước khi bấm <strong>Xác nhận đi làm</strong> hoặc <strong>Từ chối nhận việc</strong>.
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>

                        <?php if (!$isOfferConfirmed): ?>
                            <div style="background: #ffffff; border: 1px solid #bae6fd; border-radius: 10px; padding: 0.85rem 1rem; margin-bottom: 0.85rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
                                <div style="font-size: 0.84rem; color: #0f172a; flex: 1; min-width: 220px;">
                                    <strong>Quyết định của bạn:</strong> Bấm <strong>Xác nhận đi làm</strong> để gửi thông báo ngày đi làm tới công ty<?= $otherAppliedCount > 0 ? ' (các lời mời nhận việc khác sẽ tự động từ chối)' : '' ?>, hoặc bấm <strong>Từ chối nhận việc</strong>.
                                </div>
                                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                    <form action="<?= url('/seeker/applications/confirm-offer/' . intval($app['request_id'])) ?>" method="POST" style="margin: 0;">
                                        <input type="hidden" name="action" value="confirm">
                                        <input type="hidden" name="redirect_to" value="/seeker/applied-jobs?tab=applied">
                                        <button type="submit" class="btn btn-success btn-sm" style="font-weight: 700; background: #059669; border-color: #059669;"<?= $otherAppliedCount > 0 ? ' onclick="return confirm(\'Xác nhận đi làm tại ' . htmlspecialchars($app['employer_name'], ENT_QUOTES) . ' vào ngày ' . $appConfirmDateTxt . '? Các lời mời nhận việc khác sẽ tự động từ chối và thông báo cho doanh nghiệp.\')"' : '' ?>>
                                            <?= icon('check', '', 13) ?> Xác nhận đi làm
                                        </button>
                                    </form>
                                    <form action="<?= url('/seeker/applications/confirm-offer/' . intval($app['request_id'])) ?>" method="POST" style="margin: 0;">
                                        <input type="hidden" name="action" value="decline">
                                        <input type="hidden" name="redirect_to" value="/seeker/applied-jobs?tab=applied">
                                        <button type="submit" class="btn btn-outline btn-sm" style="color: #dc2626; border-color: #fca5a5; font-weight: 700;" onclick="return confirm('Xác nhận từ chối nhận việc tại <?= htmlspecialchars($app['employer_name'], ENT_QUOTES) ?>? Hệ thống sẽ gửi tin nhắn thông báo tới công ty.')">
                                            Từ chối nhận việc
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- HÀNH TRANG và YÊU CẦU BUỔI ĐẦU ĐI LÀM -->
                        <div style="background: #ffffff; border-radius: 12px; padding: 1.15rem; border: 1px solid #e2e8f0; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03); margin-top: 0.75rem;">
                            <h5 style="margin: 0 0 0.75rem 0; font-size: 0.95rem; font-weight: 800; color: #1e293b; display: flex; align-items: center; gap: 0.4rem;">
                                <span style="color: #0284c7; display: inline-flex; align-items: center;"><?= icon('file_text', '', 16) ?></span> Hướng dẫn và hành trang buổi đầu đi làm:
                            </h5>

                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.75rem; font-size: 0.88rem; margin-bottom: 0.85rem; padding-bottom: 0.85rem; border-bottom: 1px dashed #e2e8f0;">
                                <div>
                                    <span style="color: #64748b;"><?= icon('calendar', '', 13) ?> Ngày bắt đầu nhận việc:</span><br>
                                    <strong style="color: #0f172a; font-size: 0.95rem;"><?= !empty($onboarding['start_date']) ? date('d/m/Y', strtotime($onboarding['start_date'])) : 'Theo trao đổi trực tiếp' ?></strong>
                                    <span style="color: #0284c7; font-weight: 700;">(lúc <?= htmlspecialchars($onboarding['start_time'] ?? '08:00') ?>)</span>
                                </div>
                                <div>
                                    <span style="color: #64748b;"><?= icon('map_pin', '', 13) ?> Địa điểm làm việc:</span><br>
                                    <?php
                                        $workplaceText = $onboarding['workplace'] ?? ($app['workplace_address'] ?? 'Văn phòng Công ty');
                                        $workplaceMap = getGoogleMapsUrl($workplaceText, $app['workplace_map_url'] ?? '');
                                    ?>
                                    <a href="<?= htmlspecialchars($workplaceMap) ?>" target="_blank" rel="noopener noreferrer" style="color: #0284c7; text-decoration: underline; font-weight: 700; display: inline-flex; align-items: center; gap: 0.25rem;" title="Mở chỉ đường trên Google Maps">
                                        <span><?= htmlspecialchars($workplaceText) ?></span>
                                        <svg class="icon-svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                                    </a>
                                </div>
                                <div>
                                    <span style="color: #64748b;"><?= icon('user', '', 13) ?> Người đón tiếp / Liên hệ:</span><br>
                                    <strong style="color: #0f172a;"><?= htmlspecialchars($onboarding['contact_person'] ?? ($app['employer_name'] ?? 'Phòng nhân sự')) ?></strong>
                                    <?php if (!empty($app['employer_phone'])): ?>
                                        · <a href="tel:<?= htmlspecialchars($app['employer_phone']) ?>" style="color: #0284c7; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.2rem;"><?= icon('phone', '', 13) ?> <?= htmlspecialchars($app['employer_phone']) ?></a>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- CHECKLIST NHỮNG THỨ CẦN MANG THEO (ẨN MẶC ĐỊNH - BẤM XEM THÊM ĐỂ mở) -->
                            <div style="font-size: 0.85rem; color: #334155; margin-top: 0.4rem;">
                                <?php
                                    $checklist = !empty($onboarding['checklist']) ? $onboarding['checklist'] : [
                                        'Căn cước công dân (CCCD / VNeID) bản gốc và 01 bản photo công chứng',
                                        'Hồ sơ cá nhân trên JobLink và giấy khám sức khỏe (trong vòng 6 tháng)',
                                        'Bằng cấp, chứng chỉ chuyên môn hoặc giấy phép lái xe liên quan (nếu có)',
                                        '02 ảnh thẻ 3x4 để làm thẻ nhân viên và thủ tục bảo hiểm',
                                        'Thông tin số tài khoản ngân hàng chính chủ để làm thủ tục nhận lương',
                                        'Trang phục: Đồng phục công ty hoặc quần tây / áo sơ mi lịch sự, giày bít mũi'
                                    ];
                                    $checklistCount = count($checklist);
                                    $cardReqId = (int)($app['request_id'] ?? rand(1000, 9999));
                                ?>
                                <div role="button" tabindex="0"
                                     onclick="toggleOnboardingChecklist('<?= $cardReqId ?>')"
                                     onkeydown="handleChecklistKey(event, '<?= $cardReqId ?>')"
                                     style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.6rem 0.85rem; cursor: pointer; transition: all 0.15s ease;"
                                     onmouseover="this.style.background='#f1f5f9'; this.style.borderColor='#cbd5e1';"
                                     onmouseout="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0';"
                                     title="Bấm để xem chi tiết danh sách giấy tờ cần chuẩn bị">
                                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                        <span style="color: #0284c7; display: inline-flex; align-items: center;"><?= icon('file_text', '', 15) ?></span>
                                        <strong style="color: #0f172a; font-size: 0.88rem;">Giấy tờ và trang phục cần chuẩn bị:</strong>
                                        <span style="font-size: 0.75rem; background: linear-gradient(135deg, #eff6ff 0%, #f0fdf4 100%); color: #0369a1; font-weight: 700; padding: 0.15rem 0.55rem; border-radius: 9999px; border: 1px solid #bfdbfe;">
                                            <?= $checklistCount ?> mục
                                        </span>
                                    </div>
                                    <div id="btn-toggle-chk-<?= $cardReqId ?>" style="background: #ffffff; border: 1px solid #cbd5e1; color: #0284c7; font-weight: 700; font-size: 0.8rem; padding: 0.3rem 0.7rem; border-radius: 6px; display: inline-flex; align-items: center; gap: 0.35rem; box-shadow: 0 1px 2px rgba(0,0,0,0.04); transition: all 0.15s ease;">
                                        <span class="toggle-text">Xem thêm</span>
                                        <svg class="toggle-arrow" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="transition: transform 0.2s;"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                    </div>
                                </div>

                                <div id="checklist-panel-<?= $cardReqId ?>" style="display: none; margin-top: 0.6rem; padding: 0.85rem; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: inset 0 1px 2px rgba(0,0,0,0.02);">
                                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.6rem;">
                                        <span style="font-size: 0.8rem; color: #64748b; font-weight: 600;">
                                            Vui lòng chuẩn bị các giấy tờ sau cho ngày đầu tiên nhận việc:
                                        </span>
                                    </div>
                                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 0.45rem;">
                                        <?php foreach ($checklist as $idx => $item): ?>
                                            <label style="display: flex; align-items: center; gap: 0.5rem; background: #f8fafc; padding: 0.45rem 0.65rem; border-radius: 6px; border: 1px solid #f1f5f9; cursor: pointer; transition: background 0.15s;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='#f8fafc'">
                                                <input type="checkbox" checked style="accent-color: #0284c7; width: 15px; height: 15px; flex-shrink: 0; cursor: pointer;">
                                                <span style="font-size: 0.84rem; color: #1e293b; line-height: 1.35;"><?= htmlspecialchars($item) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <?php if (!empty($onboarding['notes'])): ?>
                                <div style="margin-top: 0.75rem; background: linear-gradient(135deg, #f8fafc 0%, #f0f9ff 100%); border-left: 3px solid #0284c7; padding: 0.6rem 0.85rem; border-radius: 0 4px 4px 0; font-size: 0.85rem; color: #334155; display: flex; align-items: center; gap: 0.35rem;">
                                    <span style="color: #0284c7;"><?= icon('chat', '', 13) ?></span> <strong>Dặn dò thêm từ công ty:</strong> <?= htmlspecialchars($onboarding['notes']) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1rem; flex-wrap: wrap; gap: 0.5rem;">
                            <span style="font-size: 0.84rem; color: #0284c7; font-weight: 600; display: inline-flex; align-items: center; gap: 0.3rem;">
                                <?= icon('check', '', 14) ?> Hãy đến đúng giờ trong ngày nhận việc đầu tiên!
                            </span>
                            <div style="display: flex; gap: 0.5rem;">
                                <a href="<?= url('/seeker/messages') ?>" class="btn btn-sm" style="background: linear-gradient(135deg, #0d9488 0%, #0284c7 100%); color: #ffffff; font-weight: 700; display: inline-flex; align-items: center; gap: 0.35rem; border: none; border-radius: 8px; padding: 0.45rem 0.95rem; box-shadow: 0 3px 8px rgba(13, 148, 136, 0.25); text-decoration: none; transition: opacity 0.15s;" onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                                    <?= icon('chat', '', 13) ?> Nhắn tin với NTD
                                </a>
                                <button type="button" class="btn btn-sm" style="background: #ffffff; color: #1e293b; border: 1px solid #cbd5e1; font-weight: 700; border-radius: 8px; padding: 0.45rem 0.95rem; box-shadow: 0 1px 3px rgba(0,0,0,0.04); display: inline-flex; align-items: center; gap: 0.35rem;" onclick="alert('Cảm ơn bạn! Hệ thống đã ghi nhận bạn đã sẵn sàng nhận việc.')">
                                    <span style="color: #059669;"><?= icon('check_circle', '', 14) ?></span> Tôi đã nắm rõ thông tin
                                </button>
                            </div>
                        </div>
                    </div>

                <!-- ========================================================= -->
                <!-- TRƯỜNG HỢP 1B: OFFER DECLINED (NGƯỜI LAO ĐỘNG ĐÃ TỪ CHỐI NHẬN VIỆC) -->
                <!-- ========================================================= -->
                <?php elseif ($prog['state_type'] === 'offer_declined'): ?>
                    <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px; padding: 1.15rem; margin-bottom: 1rem;">
                        <h4 style="margin: 0 0 0.35rem 0; font-size: 1rem; font-weight: 800; color: #991b1b; display: flex; align-items: center; gap: 0.4rem;">
                            <?= icon('x', '', 16) ?> Bạn đã từ chối nhận việc ở vị trí này
                        </h4>
                        <p style="margin: 0 0 0.75rem 0; font-size: 0.86rem; color: #7f1d1d; line-height: 1.5;">
                            Bạn đã gửi phản hồi không nhận việc tới <strong><?= htmlspecialchars($app['employer_name']) ?></strong> để ưu tiên công việc phù hợp hơn. Bạn vẫn có thể tiếp tục tìm kiếm hoặc ứng tuyển vị trí khác trên JobLink.
                        </p>
                        <a href="<?= url('/jobs') ?>" class="btn btn-primary btn-sm" style="font-weight: 700; display: inline-flex; align-items: center; gap: 0.25rem;">
                            <?= icon('search', '', 14) ?> Tìm việc làm khác
                        </a>
                    </div>

                <!-- ========================================================= -->
                <!-- TRƯỜNG HỢP 2: REJECT (TỪ CHỐI LỊCH SỰ và HẸN DỊP PHỎNG VẤN SAU) -->
                <!-- ========================================================= -->
                <?php elseif ($prog['state_type'] === 'rejected'): ?>
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.25rem; margin-bottom: 1rem;">
                        <div style="display: flex; align-items: flex-start; gap: 0.75rem;">
                            <span style="color: #64748b;"><?= icon('mail', '', 28) ?></span>
                            <div style="flex: 1;">
                                <h4 style="margin: 0 0 0.35rem 0; font-size: 1rem; font-weight: 800; color: #0f172a;">
                                    Thư cảm ơn từ <?php if (!empty($app['employer_id'])): ?><a href="<?= url('/employers/' . $app['employer_id']) ?>" data-title="<?= htmlspecialchars($app['employer_name']) ?>" style="color: #0f172a; text-decoration: underline;" title="Xem trang doanh nghiệp"><?= htmlspecialchars($app['employer_name']) ?></a><?php else: ?><?= htmlspecialchars($app['employer_name']) ?><?php endif; ?>
                                </h4>
                                <p style="margin: 0 0 0.5rem 0; font-size: 0.88rem; color: #475569; line-height: 1.55;">
                                    Cảm ơn bạn đã dành thời gian và sự quan tâm tham gia phỏng vấn vị trí <strong><?= htmlspecialchars($app['job_title']) ?></strong>. Dù ở thời điểm này hồ sơ chưa thực sự phù hợp nhất với yêu cầu hiện tại của dự án, doanh nghiệp đánh giá rất cao năng lực và tác phong của bạn.
                                </p>
                                <?php if (!empty($app['rejection_reason'])): ?>
                                    <div style="background: #fff; border: 1px solid #fed7aa; padding: 0.5rem 0.75rem; border-radius: 6px; font-size: 0.82rem; color: #9a3412; margin-bottom: 0.65rem; display: flex; align-items: center; gap: 0.25rem;">
                                        <?= icon('lightbulb', '', 14) ?> <strong>Góp ý từ nhà tuyển dụng:</strong> <?= htmlspecialchars($app['rejection_reason']) ?>
                                    </div>
                                <?php endif; ?>
                                <div style="background: #f0fdfa; border: 1px solid #ccfbf1; padding: 0.65rem 0.85rem; border-radius: 6px; font-size: 0.82rem; color: #0f766e; display: flex; align-items: center; gap: 0.25rem;">
                                    <?= icon('sparkle', '', 14) ?> <strong>Hồ sơ của bạn đã được lưu:</strong> Thông tin của bạn đã được lưu giữ trong danh sách nhân tài tiềm năng của công ty trên hệ thống JobLink. Doanh nghiệp sẽ ưu tiên liên hệ lại với bạn cho các đợt tuyển dụng hoặc vị trí phù hợp hơn tiếp theo!
                                </div>
                            </div>
                        </div>

                        <div style="display: flex; justify-content: flex-end; gap: 0.5rem; margin-top: 0.85rem; border-top: 1px solid #e2e8f0; padding-top: 0.75rem;">
                            <a href="<?= url('/jobs') ?>" class="btn btn-primary btn-sm" style="font-weight: 700; display: inline-flex; align-items: center; gap: 0.25rem;">
                                <?= icon('search', '', 14) ?> Khám phá việc làm Tương tự khác
                            </a>
                        </div>
                    </div>

                <!-- ========================================================= -->
                <!-- TRƯỜNG HỢP 3: ĐÃ PHỎNG VẤN XONG (75% - CHỜ KẾT QUẢ và SLA) -->
                <!-- ========================================================= -->
                <?php elseif ($prog['state_type'] === 'interview_completed'): ?>
                    <div style="background: #f0fdfa; border: 1px solid #99f6e4; border-radius: 10px; padding: 1.25rem; margin-bottom: 1rem;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.75rem;">
                            <div>
                                <h4 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #0f766e; display: flex; align-items: center; gap: 0.35rem;">
                                    <?= icon('target', '', 16) ?> Buổi phỏng vấn Đã hoàn thành - Đang đánh giá Kết quả
                                </h4>
                                <p style="margin: 0.25rem 0 0 0; font-size: 0.85rem; color: #115e59;">
                                    Bạn đã tham gia phỏng vấn vào ngày <strong><?= date('d/m/Y', strtotime($app['meeting_date'])) ?></strong>. Doanh nghiệp đang tổng hợp đánh giá và chuẩn bị công bố kết quả tuyển dụng.
                                </p>
                            </div>
                            <span class="badge badge-primary" style="font-size: 0.82rem; padding: 0.3rem 0.65rem;">
                                75% Đã phỏng vấn Xong
                            </span>
                        </div>

                        <!-- THỜI GIAN PHẢN HỒI (SLA 3 NGÀY) và CẢNH BÁO QUÁ HẠN -->
                        <div style="background: #ffffff; border-radius: 8px; padding: 1rem; border: 1px solid <?= ($prog['is_overdue'] ? '#fdba74' : '#ccfbf1') ?>; margin-top: 0.5rem;">
                            <?php if ($prog['is_overdue']): ?>
                                <div style="display: flex; align-items: flex-start; gap: 0.65rem;">
                                    <span style="color: #c2410c;"><?= icon('alert_triangle', '', 24) ?></span>
                                    <div style="flex: 1;">
                                        <strong style="color: #c2410c; font-size: 0.92rem; display: block; margin-bottom: 0.2rem;">
                                            ĐÃ QUÁ THỜI GIAN CAM KẾT PHẢN HỒI KẾT QUẢ TỪ NHÀ TUYỂN DỤNG!
                                        </strong>
                                        <p style="margin: 0 0 0.65rem 0; font-size: 0.84rem; color: #9a3412;">
                                            Đã qua hơn 3 ngày làm việc kể từ ngày phỏng vấn (<?= date('d/m/Y', strtotime($app['meeting_date'])) ?>) mà doanh nghiệp chưa cập nhật kết quả chính thức. Bạn có thể sử dụng các hình thức bên dưới để chủ động liên lạc và hỏi thăm tiến độ:
                                        </p>
                                        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                            <form action="<?= url('/seeker/applications/remind/' . $app['request_id']) ?>" method="POST" style="display:inline;">
                                                <button type="submit" class="btn btn-warning btn-sm" style="font-weight: 700; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 0.25rem;">
                                                    <?= icon('bell', '', 14) ?> Gửi tin nhắn Nhắc NTD phản hồi Kết quả
                                                </button>
                                            </form>
                                            <?php if (!empty($app['employer_phone'])): ?>
                                                <a href="tel:<?= htmlspecialchars($app['employer_phone']) ?>" class="btn btn-outline btn-sm" style="color: #0f172a; border-color: #cbd5e1; font-weight: 700; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 0.25rem;">
                                                    <?= icon('phone', '', 13) ?> Gọi hotline NTD: <?= htmlspecialchars($app['employer_phone']) ?>
                                                </a>
                                            <?php endif; ?>
                                            <a href="<?= url('/seeker/messages') ?>" class="btn btn-outline btn-sm" style="color: #0d9488; border-color: #0d9488; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 0.25rem;">
                                                <?= icon('chat', '', 13) ?> Mở chat riêng
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                                    <div style="font-size: 0.85rem; color: #065f46; display: flex; align-items: center; gap: 0.3rem;">
                                        <strong><?= icon('clock', '', 13) ?> Thời gian phản hồi cam kết:</strong> Trong vòng 3 ngày làm việc (dự kiến trước <strong><?= date('d/m/Y', $prog['deadline']) ?></strong>).
                                        <span style="color: #0d9488; font-weight: 700;">(Còn khoảng <?= $prog['days_left'] ?> ngày)</span>
                                    </div>
                                    <span class="badge badge-success" style="font-size: 0.75rem;">Đang trong hạn phản hồi</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                <!-- ========================================================= -->
                <!-- TRƯỜNG HỢP 4: ĐÃ LÊN LỊCH PV (50% - ĐANG CHUẨN BỊ BUỔI PV) -->
                <!-- ========================================================= -->
                <?php elseif ($prog['state_type'] === 'interview_scheduled'): ?>
                    <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 10px; padding: 1.25rem; margin-bottom: 1rem;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.75rem;">
                            <div>
                                <h4 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #92400e; display: flex; align-items: center; gap: 0.35rem;">
                                    <?= icon('calendar', '', 16) ?> Lịch phỏng vấn Đã được xếp - Hãy chuẩn bị thật tốt!
                                </h4>
                                <div style="font-size: 0.85rem; color: #b45309; margin-top: 0.25rem;">
                                    <?php if ($prog['days_to_prep'] > 0): ?>
                                        <?= icon('clock', '', 13) ?> Còn <strong><?= $prog['days_to_prep'] ?> ngày</strong> để bạn chuẩn bị kiến thức và hành trang phỏng vấn.
                                    <?php else: ?>
                                        <?= icon('bell', '', 13) ?> Buổi phỏng vấn diễn ra vào <strong>Hôm nay</strong>! Vui lòng chuẩn bị sẵn sàng.
                                    <?php endif; ?>
                                </div>
                            </div>
                            <span class="badge badge-warning" style="font-size: 0.82rem; padding: 0.3rem 0.65rem;">
                                50% Đã có Lịch hẹn
                            </span>
                        </div>

                        <!-- CHI TIẾT LỊCH HẸN và KHOẢNG NGÀY và HƯỚNG DẪN CHUẨN BỊ -->
                        <div style="background: #ffffff; border-radius: 8px; padding: 1rem; border: 1px solid #fcd34d; font-size: 0.88rem;">
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.75rem; margin-bottom: 0.75rem; padding-bottom: 0.75rem; border-bottom: 1px dashed #e2e8f0;">
                                <div>
                                    <span style="color: #64748b; display: inline-flex; align-items: center; gap: 0.25rem;"><?= icon('clock', '', 13) ?> Giờ phỏng vấn chính thức:</span><br>
                                    <strong style="color: #0f172a; font-size: 0.95rem;"><?= date('d/m/Y', strtotime($app['meeting_date'])) ?></strong>
                                    <span style="color: #0d9488; font-weight: 700;">lúc <?= substr($app['start_time'], 0, 5) ?><?= !empty($app['end_time']) ? ' - ' . substr($app['end_time'], 0, 5) : '' ?></span>
                                </div>
                                <?php if (!empty($app['interview_range'])): ?>
                                    <div>
                                        <span style="color: #64748b; display: inline-flex; align-items: center; gap: 0.25rem;"><?= icon('calendar', '', 13) ?> Khoảng ngày dự kiến của đợt PV:</span><br>
                                        <strong style="color: #0d9488;"><?= htmlspecialchars($app['interview_range']) ?></strong>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <span style="color: #64748b; display: inline-flex; align-items: center; gap: 0.25rem;"><?= icon('globe', '', 13) ?> Hình thức phỏng vấn:</span><br>
                                    <span class="badge <?= ($app['meeting_format'] === 'online') ? 'badge-primary' : 'badge-slate' ?>" style="font-size: 0.75rem; display: inline-flex; align-items: center; gap: 0.25rem;">
                                        <?= ($app['meeting_format'] === 'online') ? (icon('globe', '', 12) . ' Trực tuyến (Online)') : (icon('building', '', 12) . ' Trực tiếp tại cơ sở') ?>
                                    </span>
                                </div>
                                <div style="grid-column: 1 / -1;">
                                    <span style="color: #64748b; display: inline-flex; align-items: center; gap: 0.25rem;"><?= icon('map_pin', '', 13) ?> Địa điểm / Link phòng họp:</span><br>
                                    <?php if ($app['meeting_format'] === 'online' && strpos($app['location_or_meeting_link'], 'http') === 0): ?>
                                        <a href="<?= htmlspecialchars($app['location_or_meeting_link']) ?>" target="_blank" style="color: #0d9488; font-weight: 700; text-decoration: underline; display: inline-flex; align-items: center; gap: 0.25rem;">
                                            <?= icon('link', '', 13) ?> <?= htmlspecialchars($app['location_or_meeting_link']) ?> (Bấm để vào phòng họp)
                                        </a>
                                    <?php else: ?>
                                        <strong style="color: #0f172a;"><?= htmlspecialchars($app['location_or_meeting_link'] ?? 'Văn phòng Công ty') ?></strong>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- CẨM NANG CHUẨN BỊ PHỎNG VẤN -->
                            <div style="background: #fefce8; padding: 0.65rem 0.85rem; border-radius: 6px; border-left: 3px solid #f59e0b; font-size: 0.82rem; color: #78350f;">
                                <strong style="display: inline-flex; align-items: center; gap: 0.25rem;"><?= icon('file_text', '', 14) ?> Hướng dẫn và Dặn dò chuẩn bị cho buổi phỏng vấn:</strong><br>
                                <?= !empty($app['prep_guide']) ? nl2br(htmlspecialchars($app['prep_guide'])) : '• Mang theo CCCD/VNeID bản gốc và thông tin hồ sơ cá nhân trên JobLink.<br>• Trang phục lịch sự, tác phong đúng giờ (nên đến trước 10 phút hoặc kiểm tra đường truyền mic/camera nếu phỏng vấn online).' ?>
                            </div>
                        </div>

                        <!-- NÚT HÀNH ĐỘNG CHO LỊCH HẸN -->
                        <div style="display: flex; justify-content: flex-end; gap: 0.5rem; margin-top: 0.85rem;">
                            <button type="button" class="btn btn-outline btn-sm btn-open-reschedule"
                                    data-meeting-id="<?= $app['meeting_id'] ?>"
                                    data-job-title="<?= htmlspecialchars($app['job_title']) ?>"
                                    data-meeting-date="<?= $app['meeting_date'] ?>"
                                    data-start-time="<?= $app['start_time'] ?>"
                                    data-range="<?= htmlspecialchars($app['interview_range'] ?? '') ?>"
                                    style="color: #b45309; border-color: #fcd34d; font-size: 0.78rem; display: inline-flex; align-items: center; gap: 0.25rem;">
                                <?= icon('calendar', '', 13) ?> Đề xuất Đổi lịch trong khoảng cho phép
                            </button>
                            <a href="<?= url('/seeker/meetings') ?>" class="btn btn-primary btn-sm" style="font-weight: 700; font-size: 0.78rem;">
                                Xem chi tiết cuộc hẹn
                            </a>
                        </div>
                    </div>

                <!-- ========================================================= -->
                <!-- TRƯỜNG HỢP 5: CHỜ DUYỆT (25% - MỚI NỘP HỒ sơ)             -->
                <!-- ========================================================= -->
                <?php else: ?>
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1rem; margin-bottom: 0.75rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
                        <div>
                            <div style="font-weight: 700; color: #334155; font-size: 0.9rem; margin-bottom: 0.2rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                                <?= icon('clock', '', 14) ?> Hồ sơ đang chờ Nhà tuyển dụng tiếp nhận và xét duyệt
                            </div>
                            <div style="font-size: 0.82rem; color: #64748b;">
                                Doanh nghiệp sẽ đối chiếu hồ sơ và liên hệ đặt lịch phỏng vấn trong khoảng ngày phù hợp.
                            </div>
                        </div>
                        <div style="display: flex; gap: 0.35rem;">
                            <a href="<?= url('/jobs/' . $app['job_post_id']) ?>" class="btn btn-outline btn-sm workspace-nav-link" data-title="Tin: <?= htmlspecialchars($app['job_title']) ?>" style="font-size: 0.78rem;">
                                Xem tin tuyển dụng
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </template>
    <?php endforeach; ?>
<?php endif; ?>
</div>

<!-- DIALOG HIỂN THỊ ĐẦY ĐỦ THÔNG TIN HỒ SƠ ĐÃ NỘP -->
<div id="appliedDetailModal" class="applied-detail-modal" role="dialog" aria-modal="true" aria-labelledby="appliedDetailModalTitle">
    <div class="applied-detail-dialog">
        <div class="applied-detail-modal-header">
            <h3 class="applied-detail-modal-title" id="appliedDetailModalTitle">
                <?= icon('file_text', '', 17) ?>
                <span>Chi tiết tiến độ hồ sơ ứng tuyển</span>
            </h3>
            <button type="button" class="applied-detail-modal-close" id="closeAppliedDetailBtn" aria-label="Đóng">&times;</button>
        </div>
        <div class="applied-detail-modal-body" id="appliedDetailModalBody"></div>
        <div class="applied-detail-modal-footer">
            <button type="button" class="btn btn-primary btn-sm" id="doneAppliedDetailBtn" style="font-weight: 700;">Đóng</button>
        </div>
    </div>
</div>

<!-- MODAL ĐỀ XUẤT ĐỔI LỊCH PHỎNG VẤN (SEEKER RESCHEDULE MODAL) -->
<div id="rescheduleModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 10010; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #fff; border-radius: 12px; max-width: 480px; width: 100%; padding: 1.5rem; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 0.75rem;">
            <h3 style="margin: 0; font-size: 1.15rem; color: #0f172a; display: flex; align-items: center; gap: 0.4rem;">
                <?= icon('calendar', '', 18) ?> Đề xuất Đổi lịch phỏng vấn
            </h3>
            <button type="button" id="closeRescheduleBtn" style="background: none; border: none; font-size: 1.25rem; cursor: pointer; color: #94a3b8;">&times;</button>
        </div>

        <form id="rescheduleForm" action="" method="POST">
            <div style="margin-bottom: 0.75rem; font-size: 0.88rem; color: #475569;">
                Vị trí: <strong id="reschedJobTitle" style="color: #0d9488;"></strong>
            </div>

            <div id="reschedRangeAlert" style="display: none; background: #f0fdfa; border: 1px solid #99f6e4; padding: 0.5rem 0.75rem; border-radius: 6px; font-size: 0.82rem; color: #0f766e; margin-bottom: 0.85rem;">
                <span style="display: inline-flex; align-items: center; gap: 0.25rem;"><?= icon('calendar', '', 13) ?> <strong>Khoảng ngày phỏng vấn của đợt này:</strong></span> <span id="reschedRangeText"></span>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 0.85rem;">
                <div>
                    <label style="font-size: 0.82rem; font-weight: 700; color: #334155; display: block; margin-bottom: 0.25rem;">Ngày mới mong muốn *</label>
                    <input type="date" name="proposed_date" class="form-control" required style="width: 100%; padding: 0.5rem; border-radius: 6px; border: 1px solid #cbd5e1;">
                </div>
                <div>
                    <label style="font-size: 0.82rem; font-weight: 700; color: #334155; display: block; margin-bottom: 0.25rem;">Giờ đề xuất *</label>
                    <input type="time" name="proposed_time" value="09:00" class="form-control" required style="width: 100%; padding: 0.5rem; border-radius: 6px; border: 1px solid #cbd5e1;">
                </div>
            </div>

            <div style="margin-bottom: 1.25rem;">
                <label style="font-size: 0.82rem; font-weight: 700; color: #334155; display: block; margin-bottom: 0.25rem;">Lý do đề xuất dời lịch *</label>
                <textarea name="reschedule_reason" rows="2" class="form-control" required placeholder="Ví dụ: Em bị trùng lịch học/ca làm việc cũ, kính xin dời sang ngày trên..." style="width: 100%; padding: 0.5rem; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.85rem;"></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                <button type="button" id="cancelRescheduleBtn" class="btn btn-outline btn-sm">Hủy bỏ</button>
                <button type="submit" class="btn btn-primary btn-sm" style="font-weight: 700;">Gửi đề xuất đến NTD</button>
            </div>
        </form>
    </div>
</div>

<script>
function switchAppliedSection(tabKey) {
    if (tabKey !== 'applied' && tabKey !== 'invitations') return;

    document.querySelectorAll('.applied-section-tab').forEach(btn => {
        const isActive = btn.getAttribute('data-tab') === tabKey;
        btn.classList.toggle('active', isActive);
        btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
    });

    document.querySelectorAll('.applied-section-panel').forEach(panel => {
        const targetId = 'tab-panel-' + tabKey;
        if (panel.id === targetId) {
            panel.removeAttribute('hidden');
        } else {
            panel.setAttribute('hidden', '');
        }
    });

    try {
        const nextUrl = new URL(window.location.href);
        nextUrl.searchParams.set('tab', tabKey);
        window.history.replaceState(null, '', nextUrl.toString());
    } catch (err) {}
}

function toggleOnboardingChecklist(id) {
    const panel = document.getElementById('checklist-panel-' + id);
    const btn = document.getElementById('btn-toggle-chk-' + id);
    if (!panel || !btn) return;

    const isHidden = panel.style.display === 'none' || panel.style.display === '';
    const textSpan = btn.querySelector('.toggle-text');
    const arrowSvg = btn.querySelector('.toggle-arrow');

    if (isHidden) {
        panel.style.display = 'block';
        if (textSpan) textSpan.textContent = 'Thu gọn';
        if (arrowSvg) arrowSvg.style.transform = 'rotate(180deg)';
        btn.style.borderColor = '#94a3b8';
        btn.style.color = '#64748b';
        btn.style.background = '#f1f5f9';
    } else {
        panel.style.display = 'none';
        if (textSpan) textSpan.textContent = 'Xem thêm';
        if (arrowSvg) arrowSvg.style.transform = 'rotate(0deg)';
        btn.style.borderColor = '#cbd5e1';
        btn.style.color = '#0d9488';
        btn.style.background = '#ffffff';
    }
}

function handleChecklistKey(e, id) {
    if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        toggleOnboardingChecklist(id);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const appliedModal = document.getElementById('appliedDetailModal');
    const appliedModalBody = document.getElementById('appliedDetailModalBody');
    const closeAppliedBtn = document.getElementById('closeAppliedDetailBtn');
    const doneAppliedBtn = document.getElementById('doneAppliedDetailBtn');

    function closeAppliedDetailModal() {
        if (appliedModal) {
            appliedModal.classList.remove('is-open');
        }
    }

    function openAppliedDetailModal(reqId) {
        if (!appliedModal || !appliedModalBody) return;
        const tpl = document.getElementById('applied-detail-tpl-' + reqId);
        if (!tpl) return;

        appliedModalBody.innerHTML = '';
        appliedModalBody.appendChild(tpl.content.cloneNode(true));
        appliedModalBody.scrollTop = 0;
        appliedModal.classList.add('is-open');
    }

    document.querySelectorAll('.applied-list-row').forEach(function(row) {
        row.addEventListener('click', function() {
            const reqId = this.getAttribute('data-request-id');
            if (reqId) openAppliedDetailModal(reqId);
        });
        row.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                const reqId = this.getAttribute('data-request-id');
                if (reqId) openAppliedDetailModal(reqId);
            }
        });
    });

    if (closeAppliedBtn) closeAppliedBtn.addEventListener('click', closeAppliedDetailModal);
    if (doneAppliedBtn) doneAppliedBtn.addEventListener('click', closeAppliedDetailModal);
    if (appliedModal) {
        appliedModal.addEventListener('click', function(e) {
            if (e.target === appliedModal) closeAppliedDetailModal();
        });
    }

    const modal = document.getElementById('rescheduleModal');
    const closeBtn = document.getElementById('closeRescheduleBtn');
    const cancelBtn = document.getElementById('cancelRescheduleBtn');
    const form = document.getElementById('rescheduleForm');

    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-open-reschedule');
        if (!btn || !modal || !form) return;

        const meetingId = btn.getAttribute('data-meeting-id');
        const jobTitle = btn.getAttribute('data-job-title');
        const range = btn.getAttribute('data-range');

        form.action = '<?= url('/seeker/meetings/reschedule/') ?>' + meetingId;
        document.getElementById('reschedJobTitle').textContent = jobTitle;

        const rangeBox = document.getElementById('reschedRangeAlert');
        if (range && range.trim() !== '') {
            document.getElementById('reschedRangeText').textContent = range;
            rangeBox.style.display = 'block';
        } else {
            rangeBox.style.display = 'none';
        }

        modal.style.display = 'flex';
    });

    if (closeBtn) closeBtn.addEventListener('click', () => modal.style.display = 'none');
    if (cancelBtn) cancelBtn.addEventListener('click', () => modal.style.display = 'none');
    if (modal) modal.addEventListener('click', (e) => { if (e.target === modal) modal.style.display = 'none'; });

    document.addEventListener('keydown', function(e) {
        if (e.key !== 'Escape') return;
        if (modal && modal.style.display === 'flex') {
            modal.style.display = 'none';
        } else if (appliedModal && appliedModal.classList.contains('is-open')) {
            closeAppliedDetailModal();
        }
    });

    const tabButtons = Array.from(document.querySelectorAll('.applied-section-tab'));
    tabButtons.forEach((btn, idx) => {
        btn.addEventListener('keydown', function(e) {
            if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
                e.preventDefault();
                const nextIdx = e.key === 'ArrowRight'
                    ? (idx + 1) % tabButtons.length
                    : (idx - 1 + tabButtons.length) % tabButtons.length;
                const nextBtn = tabButtons[nextIdx];
                if (nextBtn) {
                    switchAppliedSection(nextBtn.getAttribute('data-tab'));
                    nextBtn.focus();
                }
            }
        });
    });
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/user_layout.php';
?>
