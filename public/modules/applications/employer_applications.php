<?php
$extraCss = ['css/applications/employer_applications.css', 'css/jobs/ai_matching.css'];
$extraJs = 'js/applications/applications.js';

// Danh sách các tin tuyển dụng của NTD để làm bộ lọc
$employerJobsList = [];
if (!empty($employer['employer_id'])) {
    $employerJobsList = JobPost::getByEmployer($employer['employer_id']);
}

$filterJobId = intval($_GET['job_id'] ?? 0);
$filterStatus = trim($_GET['status'] ?? 'all');

$filteredApplications = array_filter($applications, function($app) use ($filterJobId, $filterStatus) {
    if ($filterJobId > 0 && intval($app['job_post_id']) !== $filterJobId) {
        return false;
    }
    if ($filterStatus !== 'all') {
        if ($filterStatus === 'pending' && $app['request_status'] !== 'pending') return false;
        if ($filterStatus === 'accepted' && !in_array($app['request_status'], ['accepted', 'invitation_accepted'])) return false;
        if ($filterStatus === 'invited' && $app['request_status'] !== 'invited') return false;
        if ($filterStatus === 'rejected' && !in_array($app['request_status'], ['rejected', 'invitation_rejected'])) return false;
    }
    return true;
});

ob_start();
?>

<style>
    .ea-unified-card {
        width: 100%;
        max-width: 100%;
        overflow: hidden;
    }

    .app-compact-table.ea-apps-table {
        width: 100%;
        max-width: 100%;
        min-width: 0 !important;
        table-layout: fixed;
    }

    .ea-apps-table .ea-col-stt { width: 50px; }
    .ea-apps-table .ea-col-candidate { width: 17.5%; }
    .ea-apps-table .ea-col-job { width: auto; }
    .ea-apps-table .ea-col-ai { width: 138px; }
    .ea-apps-table .ea-col-contact { width: 15%; }
    .ea-apps-table .ea-col-date { width: 88px; }
    .ea-apps-table .ea-col-status { width: 138px; }
    .ea-apps-table .ea-col-action { width: 124px; }

    .app-compact-table.ea-apps-table thead th {
        padding: 0.62rem 0.42rem;
        font-size: 0.72rem;
        white-space: normal;
        line-height: 1.25;
        text-align: center !important;
    }

    .app-compact-table.ea-apps-table tbody td {
        padding: 0.58rem 0.42rem;
        min-width: 0;
        overflow-wrap: break-word;
    }

    .app-compact-table.ea-apps-table thead th:first-child,
    .app-compact-table.ea-apps-table tbody td:first-child {
        padding-left: 0.75rem;
    }

    .app-compact-table.ea-apps-table thead th:last-child,
    .app-compact-table.ea-apps-table tbody td:last-child {
        padding-right: 0.95rem;
    }

    .ea-cell-val {
        min-width: 0;
        max-width: 100%;
    }

    .ea-apps-table .ea-date-cell,
    .ea-apps-table .ea-status-cell,
    .ea-apps-table .ea-action-cell {
        text-align: center;
    }

    .ea-apps-table .em-menustrip-wrap {
        max-width: 100%;
        justify-content: center;
    }

    .ea-apps-table .em-menustrip-trigger {
        height: 31px;
        padding: 0 0.62rem;
        font-size: 0.77rem;
        gap: 0.28rem;
    }

    @media (max-width: 1120px) {
        .ea-unified-card .app-table-header-bar {
            padding: 0.7rem 0.95rem;
        }

        .ea-unified-card .app-unified-filter-bar {
            padding: 0.8rem 0.95rem;
        }

        .ea-apps-table .ea-col-stt { width: 44px; }
        .ea-apps-table .ea-col-candidate { width: 17.5%; }
        .ea-apps-table .ea-col-ai { width: 122px; }
        .ea-apps-table .ea-col-contact { width: 14.5%; }
        .ea-apps-table .ea-col-date { width: 78px; }
        .ea-apps-table .ea-col-status { width: 122px; }
        .ea-apps-table .ea-col-action { width: 110px; }

        .app-compact-table.ea-apps-table thead th {
            padding: 0.56rem 0.32rem;
            font-size: 0.69rem;
        }

        .app-compact-table.ea-apps-table tbody td {
            padding: 0.52rem 0.32rem;
        }

        .app-compact-table.ea-apps-table thead th:first-child,
        .app-compact-table.ea-apps-table tbody td:first-child {
            padding-left: 0.6rem;
        }

        .app-compact-table.ea-apps-table thead th:last-child,
        .app-compact-table.ea-apps-table tbody td:last-child {
            padding-right: 0.75rem;
        }

        .ea-apps-table .em-menustrip-trigger {
            height: 29px;
            padding: 0 0.5rem;
            font-size: 0.74rem;
            gap: 0.22rem;
        }
    }

    @media (max-width: 860px) {
        .app-compact-table.ea-apps-table,
        .app-compact-table.ea-apps-table tbody,
        .app-compact-table.ea-apps-table tr,
        .app-compact-table.ea-apps-table td {
            display: block;
            width: 100%;
        }

        .app-compact-table.ea-apps-table colgroup,
        .app-compact-table.ea-apps-table thead {
            display: none;
        }

        .app-compact-table.ea-apps-table tbody tr {
            padding: 0.85rem 1rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .app-compact-table.ea-apps-table tbody tr:last-child {
            border-bottom: none;
        }

        .app-compact-table.ea-apps-table tbody td {
            padding: 0.28rem 0 !important;
            border-bottom: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            text-align: right;
        }

        .app-compact-table.ea-apps-table tbody td::before {
            content: attr(data-label);
            font-size: 0.73rem;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            text-align: left;
            flex-shrink: 0;
        }

        .app-compact-table.ea-apps-table tbody td.ea-candidate-td {
            display: block;
            text-align: left;
            padding-bottom: 0.45rem !important;
            margin-bottom: 0.25rem;
            border-bottom: 1px dashed #e2e8f0;
        }

        .app-compact-table.ea-apps-table tbody td.ea-candidate-td::before,
        .app-compact-table.ea-apps-table tbody td[colspan]::before {
            content: none;
        }

        .app-compact-table.ea-apps-table tbody td[colspan] {
            display: block;
            text-align: center;
            padding: 1.5rem 1rem !important;
        }

        .ea-cell-val {
            min-width: 0;
            max-width: 68%;
            text-align: right;
        }

        .ea-apps-table .app-ai-top {
            justify-content: flex-end;
        }
    }
</style>

<div class="app-fixed-viewport-page">
<div class="workspace-zone-header applications-page-header">
    <div class="workspace-header-title-box">
        <h1 class="workspace-page-title">Quản lý hồ sơ ứng tuyển</h1>
    </div>
    <div>
        <a href="<?= url('/employer/jobs') ?>" class="app-header-nav-btn workspace-nav-link" data-title="Danh sách tin đăng">
            <?= icon('list', '', 15) ?>
            <span>Xem theo từng tin tuyển dụng</span>
        </a>
    </div>
</div>

<div class="app-fixed-viewport-body">
<!-- KHUNG LIỀN MẠCH: BỘ LỌC + DANH SÁCH HỒ SƠ -->
<div class="app-table-card ea-unified-card app-sticky-table-card">
    <div class="app-unified-filter-bar">
        <form method="GET" action="<?= url('/employer/applications') ?>" class="app-filter-form">
            <div class="app-filter-field" style="flex: 1 1 200px;">
                <label class="app-filter-label" for="appJobSearchInput">Tìm nhanh vị trí</label>
                <div class="app-search-wrap">
                    <span class="app-search-icon"><?= icon('search', '', 14) ?></span>
                    <input type="text" id="appJobSearchInput" placeholder="Nhập tên vị trí tuyển dụng..." class="app-filter-control">
                </div>
            </div>

            <div class="app-filter-field" style="flex: 1.5 1 240px;">
                <label class="app-filter-label" for="appJobSelect">Vị trí công việc</label>
                <select name="job_id" id="appJobSelect" class="app-filter-control" onchange="this.form.submit()">
                    <option value="0">-- Tất cả vị trí công việc (<?= count($applications) ?>) --</option>
                    <?php foreach ($employerJobsList as $j): ?>
                        <option value="<?= $j['job_post_id'] ?>" data-search="<?= htmlspecialchars(mb_strtolower($j['job_title'])) ?>" <?= $filterJobId === intval($j['job_post_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($j['job_title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="app-filter-field" style="flex: 0.9 1 170px;">
                <label class="app-filter-label" for="appStatusSelect">Trạng thái hồ sơ</label>
                <select name="status" id="appStatusSelect" class="app-filter-control" onchange="this.form.submit()">
                    <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>>Tất cả trạng thái</option>
                    <option value="pending" <?= $filterStatus === 'pending' ? 'selected' : '' ?>>Chờ duyệt</option>
                    <option value="accepted" <?= $filterStatus === 'accepted' ? 'selected' : '' ?>>Đã duyệt nhận</option>
                    <option value="invited" <?= $filterStatus === 'invited' ? 'selected' : '' ?>>Lời mời từ NTD</option>
                    <option value="rejected" <?= $filterStatus === 'rejected' ? 'selected' : '' ?>>Đã từ chối</option>
                </select>
            </div>

            <?php if ($filterJobId > 0 || $filterStatus !== 'all'): ?>
                <a href="<?= url('/employer/applications') ?>" class="app-filter-reset-btn">
                    Xóa bộ lọc
                </a>
            <?php endif; ?>
        </form>
    </div>

    <div class="app-table-wrap">
        <table class="app-compact-table ea-apps-table">
            <colgroup>
                <col class="ea-col-stt">
                <col class="ea-col-candidate">
                <col class="ea-col-job">
                <col class="ea-col-ai">
                <col class="ea-col-contact">
                <col class="ea-col-date">
                <col class="ea-col-status">
                <col class="ea-col-action">
            </colgroup>
            <thead>
                <tr>
                    <th>STT</th>
                    <th>Người lao động</th>
                    <th>Vị trí ứng tuyển</th>
                    <th>Độ phù hợp AI</th>
                    <th>Email và SĐT</th>
                    <th>Ngày nộp</th>
                    <th>Trạng thái</th>
                    <th>Xử lý</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($filteredApplications)): ?>
                    <tr><td colspan="8" style="text-align: center; color: var(--slate-400); padding: 2.5rem;">Không tìm thấy hồ sơ nào phù hợp với bộ lọc.</td></tr>
                <?php else: ?>
                    <?php foreach (array_values($filteredApplications) as $rowIdx => $app):
                        $partnerAccountId = intval($app['seeker_account_id'] ?? ($app['account_id'] ?? 0));
                    ?>
                        <tr>
                            <td class="app-stt-cell" data-label="STT"><?= $rowIdx + 1 ?></td>
                            <td class="ea-candidate-td" data-label="Người lao động">
                                <div class="app-candidate-cell">
                                    <img src="<?= htmlspecialchars(getAvatarUrl($app['seeker_avatar'] ?? '', 'JOB_SEEKER')) ?>" alt="avatar" class="app-candidate-avatar" onerror="this.onerror=null; this.src='<?= getAvatarUrl('', 'JOB_SEEKER') ?>';">
                                    <div class="app-candidate-meta">
                                        <a href="<?= url('/employer/candidates/' . $app['seeker_id'] . '?job_id=' . $app['job_post_id']) ?>" class="workspace-nav-link app-candidate-name" data-title="Hồ sơ: <?= htmlspecialchars($app['seeker_name']) ?>" title="<?= htmlspecialchars($app['seeker_name']) ?>">
                                            <?= htmlspecialchars($app['seeker_name']) ?>
                                        </a>
                                        <span class="app-candidate-id">Mã: <?= formatId('seeker', $app['seeker_id']) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Vị trí ứng tuyển">
                                <div class="ea-cell-val">
                                    <a href="<?= url('/employer/jobs/' . $app['job_post_id'] . '/candidates') ?>" class="workspace-nav-link app-job-title-link" data-title="Người lao động: <?= htmlspecialchars($app['job_title']) ?>" title="<?= htmlspecialchars($app['job_title']) ?>">
                                        <?= htmlspecialchars($app['job_title']) ?>
                                    </a>
                                    <?php if (!empty($app['available_work_dates'])): ?>
                                        <div class="app-available-chip" title="<?= htmlspecialchars($app['available_work_dates']) ?>">
                                            <?= icon('calendar', '', 11) ?>
                                            <span><?= htmlspecialchars($app['available_work_dates']) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td data-label="Độ phù hợp AI">
                                <div class="ea-cell-val">
                                    <?php if (isset($app['ai_match_score'])): ?>
                                        <div class="app-ai-top">
                                            <span class="ai-match-badge btn-candidate-score-info <?= $app['ai_match_level'] ?? 'medium' ?>"
                                                  data-score="<?= $app['ai_match_score'] ?>"
                                                  data-level="<?= htmlspecialchars($app['ai_match_label'] ?? 'Phù hợp') ?>"
                                                  data-name="<?= htmlspecialchars($app['seeker_name']) ?>"
                                                  data-job="<?= htmlspecialchars($app['job_title']) ?>"
                                                  data-matched="<?= htmlspecialchars(json_encode($app['ai_matched_skills'] ?? [])) ?>"
                                                  data-missing="<?= htmlspecialchars(json_encode($app['ai_missing_skills'] ?? [])) ?>"
                                                  data-reasons="<?= htmlspecialchars(json_encode($app['ai_reasons'] ?? [])) ?>"
                                                  data-exp="<?= intval($app['years_of_experience'] ?? 0) ?>"
                                                  data-edu="<?= htmlspecialchars($app['education_level'] ?? 'Phổ thông') ?>"
                                                  data-address="<?= htmlspecialchars($app['address'] ?? 'Bình Dương') ?>"
                                                  onclick="showScoreModalFromCard(this)"
                                                  style="font-size: 0.72rem; padding: 0.16rem 0.48rem; display: inline-flex; align-items: center; gap: 0.2rem; cursor: pointer;"
                                                  title="Bấm xem lý do điểm tương thích">
                                                <?= icon('sparkle', '', 11) ?> <?= $app['ai_match_score'] ?>%
                                            </span>
                                            <span class="app-ai-reason-link" onclick="showScoreModalFromCard(this.closest('td').querySelector('.btn-candidate-score-info'))">
                                                Chi tiết
                                            </span>
                                        </div>
                                        <?php if (!empty($app['ai_matched_skills'])): ?>
                                            <div class="app-ai-skills-line" title="Đạt: <?= htmlspecialchars(implode(', ', $app['ai_matched_skills'])) ?>">
                                                ✓ <?= htmlspecialchars(implode(', ', array_slice($app['ai_matched_skills'], 0, 2))) ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="font-size: 0.78rem; color: #94a3b8;">--</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td data-label="Email & SĐT">
                                <div class="ea-cell-val">
                                    <div class="app-contact-phone"><?= htmlspecialchars($app['phone_number']) ?></div>
                                    <div class="app-contact-email" title="<?= htmlspecialchars($app['email']) ?>"><?= htmlspecialchars($app['email']) ?></div>
                                </div>
                            </td>
                            <td class="ea-date-cell" data-label="Ngày nộp" style="color: #475569; font-size: 0.76rem; line-height: 1.3;">
                                <div class="ea-cell-val">
                                    <div><?= date('d/m/Y', strtotime($app['applied_at'])) ?></div>
                                    <div style="color: #94a3b8;"><?= date('H:i', strtotime($app['applied_at'])) ?></div>
                                </div>
                            </td>
                            <td class="ea-status-cell" data-label="Trạng thái">
                                <div class="ea-cell-val">
                                <?php
                                    $isAccepted = in_array($app['request_status'], ['accepted', 'invitation_accepted']);
                                    $isRejected = in_array($app['request_status'], ['rejected', 'invitation_rejected']);
                                    $hasMeeting = !empty($app['meeting_id']);
                                    $isPastMeeting = $hasMeeting && ((!empty($app['meeting_date']) && strtotime($app['meeting_date']) <= strtotime(date('Y-m-d'))) || ($app['meeting_status'] === 'completed'));
                                    $isOverdue = false;
                                    $daysLeft = null;
                                    if (!empty($app['response_deadline']) && !$isAccepted && !$isRejected) {
                                        $deadlineTs = strtotime($app['response_deadline']);
                                        $diffSec = $deadlineTs - time();
                                        $daysLeft = ceil($diffSec / 86400);
                                        if ($diffSec < 0) {
                                            $isOverdue = true;
                                        }
                                    }
                                ?>
                                <?php if ($isAccepted): ?>
                                    <?php $sDecision = $app['seeker_decision'] ?? 'pending_confirm'; ?>
                                    <?php if ($sDecision === 'declined'): ?>
                                        <span class="badge badge-danger app-status-badge">
                                            <?= icon('x', '', 12) ?> <span>UV từ chối việc</span>
                                        </span>
                                    <?php elseif ($sDecision === 'pending_confirm'): ?>
                                        <span class="badge badge-primary app-status-badge">
                                            <?= icon('clock', '', 12) ?> <span>Chờ UV xác nhận</span>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-success app-status-badge">
                                            <?= icon('check', '', 12) ?> <span>Đã chốt đi làm</span>
                                        </span>
                                    <?php endif; ?>
                                <?php elseif ($isRejected): ?>
                                    <span class="badge badge-danger app-status-badge">
                                        <span>Từ chối (Hẹn sau)</span>
                                    </span>
                                <?php elseif ($isPastMeeting): ?>
                                    <span class="badge app-status-badge" style="background: #e0e7ff; color: #3730a3; font-weight: 700;">
                                        <?= icon('target', '', 12) ?> <span>75% Chờ KQ PV</span>
                                    </span>
                                    <?php if ($isOverdue): ?>
                                        <div class="app-status-sub" style="color: #b91c1c; font-weight: 700;">Quá hạn (&gt;3 ngày)</div>
                                    <?php elseif ($daysLeft !== null): ?>
                                        <div class="app-status-sub" style="color: #d97706; font-weight: 600;">Còn <?= $daysLeft > 0 ? $daysLeft . ' ngày' : 'hôm nay' ?></div>
                                    <?php endif; ?>
                                <?php elseif ($hasMeeting): ?>
                                    <span class="badge badge-primary app-status-badge">
                                        <?= icon('calendar', '', 12) ?> <span>50% PV (<?= date('d/m', strtotime($app['meeting_date'])) ?>)</span>
                                    </span>
                                    <?php if (!empty($app['interview_range'])): ?>
                                        <div class="app-status-sub" style="color: #0d9488;">Khung: <?= htmlspecialchars($app['interview_range']) ?></div>
                                    <?php endif; ?>
                                <?php elseif ($app['request_status'] === 'invited'): ?>
                                    <span class="badge app-status-badge" style="background:#e0f2fe; color:#0369a1; font-weight:600;">Đã gửi lời mời</span>
                                <?php else: ?>
                                    <span class="badge badge-warning app-status-badge"><span>25% Chờ duyệt</span></span>
                                <?php endif; ?>
                                </div>
                            </td>
                            <td class="ea-action-cell" data-label="Xử lý">
                                <div class="em-menustrip-wrap">
                                    <button type="button" class="em-menustrip-trigger js-menustrip-btn" aria-haspopup="menu" aria-expanded="false">
                                        <span>Thao tác</span>
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                    </button>
                                    <div class="em-menustrip-menu" role="menu">
                                        <a href="<?= url('/employer/candidates/' . $app['seeker_id'] . '?job_id=' . $app['job_post_id']) ?>" class="em-menustrip-item is-info workspace-nav-link" data-title="Hồ sơ: <?= htmlspecialchars($app['seeker_name']) ?>" role="menuitem">
                                            <?= icon('user', '', 14) ?> <span>Xem hồ sơ chi tiết (%)</span>
                                        </a>

                                        <?php if ($isAccepted): ?>
                                            <a href="<?= url('/employer/messages?partner_id=' . $partnerAccountId) ?>" class="em-menustrip-item is-primary" role="menuitem">
                                                <?= icon('chat', '', 14) ?> <span>Nhắn tin trao đổi</span>
                                            </a>
                                            <?php if (!empty($app['onboarding_details'])): ?>
                                                <button type="button" class="em-menustrip-item is-indigo btn-view-onboarding"
                                                        data-details='<?= htmlspecialchars($app['onboarding_details'], ENT_QUOTES, 'UTF-8') ?>'
                                                        data-seeker-name="<?= htmlspecialchars($app['seeker_name']) ?>"
                                                        role="menuitem">
                                                    <?= icon('file_text', '', 14) ?> <span>Xem hành trang đã gửi</span>
                                                </button>
                                            <?php endif; ?>
                                            <div class="em-menustrip-divider"></div>
                                            <form action="<?= url('/employer/applications/update/' . $app['request_id']) ?>" method="POST">
                                                <input type="hidden" name="status" value="pending">
                                                <button type="button" class="em-menustrip-item is-warning" data-reject-prompt="lý do Hủy duyệt hồ sơ ứng tuyển" role="menuitem">
                                                    <?= icon('refresh', '', 14) ?> <span>Hủy duyệt hồ sơ</span>
                                                </button>
                                            </form>
                                        <?php elseif ($isRejected): ?>
                                            <button type="button" class="em-menustrip-item is-success btn-open-accept-modal"
                                                    data-request-id="<?= $app['request_id'] ?>"
                                                    data-seeker-name="<?= htmlspecialchars($app['seeker_name']) ?>"
                                                    data-job-title="<?= htmlspecialchars($app['job_title']) ?>"
                                                    data-workplace="<?= htmlspecialchars($app['workplace_address'] ?? '') ?>"
                                                    role="menuitem">
                                                <?= icon('check', '', 14) ?> <span>Duyệt lại nhận việc</span>
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="em-menustrip-item is-success btn-open-accept-modal"
                                                    data-request-id="<?= $app['request_id'] ?>"
                                                    data-seeker-name="<?= htmlspecialchars($app['seeker_name']) ?>"
                                                    data-job-title="<?= htmlspecialchars($app['job_title']) ?>"
                                                    data-workplace="<?= htmlspecialchars($app['workplace_address'] ?? '') ?>"
                                                    role="menuitem">
                                                <?= icon('check', '', 14) ?> <span>Duyệt nhận việc</span>
                                            </button>

                                            <?php if (!$hasMeeting): ?>
                                                <a href="<?= url('/employer/messages?partner_id=' . $partnerAccountId . '&seeker_id=' . ($app['seeker_id'] ?? 0) . '&request_id=' . $app['request_id'] . '&job_id=' . $app['job_post_id'] . '&open_meeting_modal=1') ?>" class="em-menustrip-item is-violet" role="menuitem">
                                                    <?= icon('calendar', '', 14) ?> <span>Hẹn lịch phỏng vấn</span>
                                                </a>
                                            <?php endif; ?>

                                            <a href="<?= url('/employer/messages?partner_id=' . $partnerAccountId) ?>" class="em-menustrip-item is-primary" role="menuitem">
                                                <?= icon('chat', '', 14) ?> <span>Nhắn tin trao đổi</span>
                                            </a>

                                            <div class="em-menustrip-divider"></div>
                                            <form action="<?= url('/employer/applications/update/' . $app['request_id']) ?>" method="POST">
                                                <input type="hidden" name="status" value="rejected">
                                                <button type="button" class="em-menustrip-item is-danger" data-reject-prompt="lý do Từ chối hồ sơ (Hệ thống sẽ gửi thư cảm ơn và lưu hồ sơ hẹn dịp sau)" role="menuitem">
                                                    <?= icon('x', '', 14) ?> <span>Từ chối hồ sơ</span>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</div>
</div>

<!-- ========================================================================= -->
<!-- MODAL DUYỆT NHẬN VIỆC và THIẾT LẬP HÀNH TRANG BUỔI ĐẦU ĐI LÀM (ONBOARDING) -->
<!-- ========================================================================= -->
<div id="acceptOnboardingModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); z-index: 9999; justify-content: center; align-items: center; padding: 1rem; backdrop-filter: blur(4px);">
    <div style="background: #ffffff; border-radius: 12px; width: 100%; max-width: 650px; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2); padding: 1.5rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 0.75rem;">
            <h3 style="margin: 0; font-size: 1.2rem; color: #065f46; display: flex; align-items: center; gap: 0.4rem; font-weight: 800;">
                <?= icon('award', '', 18) ?> Quyết định tiếp nhận và Cẩm nang Buổi đầu đi làm
            </h3>
            <button type="button" id="closeAcceptModalBtn" style="background: none; border: none; font-size: 1.35rem; cursor: pointer; color: #94a3b8;">&times;</button>
        </div>

        <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 8px; padding: 0.75rem 1rem; margin-bottom: 1.25rem; font-size: 0.88rem; color: #065f46;">
            Người lao động: <strong id="acceptSeekerName" style="color: #047857;"></strong> — Vị trí: <strong id="acceptJobTitle"></strong><br>
            <span style="font-size: 0.8rem; color: #059669;">Hệ thống sẽ gửi thông báo chúc mừng trúng tuyển (tiến độ 100%) kèm danh sách hành trang này đến người lao động qua web và email.</span>
        </div>

        <form method="POST" id="acceptOnboardingForm">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 0.85rem;">
                <div>
                    <label style="font-size: 0.82rem; font-weight: 700; color: #334155; display: block; margin-bottom: 0.25rem;">Ngày bắt đầu đi làm (First day) *</label>
                    <input type="date" name="start_date" id="acceptStartDate" class="form-control" required value="<?= date('Y-m-d', strtotime('+3 days')) ?>" style="width: 100%; padding: 0.5rem; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.88rem;">
                </div>
                <div>
                    <label style="font-size: 0.82rem; font-weight: 700; color: #334155; display: block; margin-bottom: 0.25rem;">Giờ có mặt buổi sáng *</label>
                    <input type="time" name="start_time" id="acceptStartTime" class="form-control" required value="08:30" style="width: 100%; padding: 0.5rem; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.88rem;">
                </div>
            </div>

            <div style="margin-bottom: 0.85rem;">
                <label style="font-size: 0.82rem; font-weight: 700; color: #334155; display: block; margin-bottom: 0.25rem;">Địa điểm tiếp đón / Nơi làm việc *</label>
                <input type="text" name="workplace" id="acceptWorkplace" class="form-control" required placeholder="Địa chỉ cơ sở làm việc, tầng, phòng tiếp nhận..." style="width: 100%; padding: 0.5rem; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.88rem;">
            </div>

            <div style="margin-bottom: 0.85rem;">
                <label style="font-size: 0.82rem; font-weight: 700; color: #334155; display: block; margin-bottom: 0.25rem;">Người liên hệ tiếp đón / Quản lý trực tiếp *</label>
                <input type="text" name="contact_person" id="acceptContactPerson" class="form-control" required value="<?= htmlspecialchars($employer['employer_name'] ?? 'Phòng nhân sự') ?> (<?= htmlspecialchars($employer['phone_number'] ?? '') ?>)" placeholder="Họ tên người liên hệ, số điện thoại..." style="width: 100%; padding: 0.5rem; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.88rem;">
            </div>

            <!-- CHECKLIST HÀNH TRANG CẦN CHUẨN BỊ -->
            <div style="margin-bottom: 1rem;">
                <label style="font-size: 0.85rem; font-weight: 700; color: #1e293b; display: block; margin-bottom: 0.4rem;">
                    Hành trang và Giấy tờ yêu cầu mang theo ngày đầu tiên:
                </label>
                <div style="display: flex; flex-direction: column; gap: 0.45rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.75rem;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.84rem; color: #334155; cursor: pointer;">
                        <input type="checkbox" name="checklist[]" value="Căn cước công dân (CCCD/VNeID) bản gốc để đối chiếu và 01 bản photo" checked>
                        <span>Căn cước công dân (CCCD/VNeID) bản gốc và 01 bản photo</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.84rem; color: #334155; cursor: pointer;">
                        <input type="checkbox" name="checklist[]" value="Hồ sơ cá nhân trên JobLink đã được cập nhật" checked>
                        <span>Hồ sơ cá nhân trên JobLink đã được cập nhật</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.84rem; color: #334155; cursor: pointer;">
                        <input type="checkbox" name="checklist[]" value="Giấy khám sức khỏe còn hạn trong 6 tháng gần nhất" checked>
                        <span>Giấy khám sức khỏe còn hạn trong 6 tháng</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.84rem; color: #334155; cursor: pointer;">
                        <input type="checkbox" name="checklist[]" value="02 ảnh thẻ 3x4 chụp trong vòng 6 tháng để làm thẻ nhân viên" checked>
                        <span>02 ảnh thẻ 3x4 để làm thẻ nhân viên</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.84rem; color: #334155; cursor: pointer;">
                        <input type="checkbox" name="checklist[]" value="Số tài khoản ngân hàng chính chủ để nhận chi trả lương" checked>
                        <span>Số tài khoản ngân hàng chính chủ để nhận chi trả lương</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.84rem; color: #334155; cursor: pointer;">
                        <input type="checkbox" name="checklist[]" value="Bằng cấp hoặc chứng chỉ nghề nghiệp liên quan (bản photo)" checked>
                        <span>Bằng cấp hoặc chứng chỉ nghề nghiệp liên quan (bản photo)</span>
                    </label>
                </div>
            </div>

            <div style="margin-bottom: 1.25rem;">
                <label style="font-size: 0.82rem; font-weight: 700; color: #334155; display: block; margin-bottom: 0.25rem;">Quy định trang phục và Lưu ý thêm ngày đầu:</label>
                <textarea name="notes" rows="2" class="form-control" placeholder="Trang phục lịch sự: Áo sơ mi có cổ/đồng phục, quần sẫm màu, đi giày. Có mặt sớm 15 phút tại sảnh lễ tân..." style="width: 100%; padding: 0.5rem; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.85rem;">Trang phục lịch sự: Áo sơ mi có cổ/đồng phục cơ sở, mang giày kín mũi. Vui lòng có mặt sớm 10-15 phút để làm thủ tục tiếp nhận.</textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 0.5rem; border-top: 1px solid #e2e8f0; padding-top: 1rem;">
                <button type="button" id="cancelAcceptModalBtn" class="btn btn-outline btn-sm" style="background: #64748b; color: #ffffff; border-color: #64748b;">Hủy bỏ</button>
                <button type="submit" class="btn btn-success btn-sm" style="font-weight: 700; background: #059669; border-color: #059669; padding: 0.5rem 1.25rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                    <?= icon('check_circle', '', 14) ?> Xác nhận nhận việc và Gửi cẩm nang (100%)
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL XEM CHI TIẾT ONBOARDING ĐÃ GỬI                                      -->
<!-- ========================================================================= -->
<div id="viewOnboardingModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); z-index: 9999; justify-content: center; align-items: center; padding: 1rem; backdrop-filter: blur(4px);">
    <div style="background: #ffffff; border-radius: 12px; width: 100%; max-width: 550px; max-height: 85vh; overflow-y: auto; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2); padding: 1.5rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 0.75rem;">
            <h3 style="margin: 0; font-size: 1.15rem; color: #0f172a; font-weight: 700; display: flex; align-items: center; gap: 0.35rem;">
                <?= icon('file_text', '', 16) ?> Cẩm nang ngày đầu Đã gửi người lao động
            </h3>
            <button type="button" id="closeViewOnboardingBtn" style="background: none; border: none; font-size: 1.35rem; cursor: pointer; color: #94a3b8;">&times;</button>
        </div>
        <div id="viewOnboardingBody" style="font-size: 0.88rem; line-height: 1.6; color: #334155;"></div>
        <div style="text-align: right; margin-top: 1.25rem;">
            <button type="button" id="dismissViewOnboardingBtn" class="btn btn-outline btn-sm" style="background: #64748b; color: #ffffff; border-color: #64748b;">Đóng</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 0. MENUSTRIP XỬ LÝ DẠNG DROPDOWN NỔI (TRÁNH CLIPPING TRONG BẢNG)
    let activeMenu = null;
    let activeTrigger = null;
    let activeOriginWrap = null;

    function closeActiveMenuStrip() {
        if (activeMenu) {
            activeMenu.classList.remove('is-open');
            activeMenu.style.top = '';
            activeMenu.style.left = '';
            if (activeOriginWrap && activeMenu.parentElement === document.body) {
                activeOriginWrap.appendChild(activeMenu);
            }
        }
        if (activeTrigger) {
            activeTrigger.classList.remove('is-open');
            activeTrigger.setAttribute('aria-expanded', 'false');
        }
        activeMenu = null;
        activeTrigger = null;
        activeOriginWrap = null;
    }

    function openMenuStrip(triggerBtn) {
        const wrap = triggerBtn.closest('.em-menustrip-wrap');
        if (!wrap) return;
        const menu = (activeTrigger === triggerBtn && activeMenu) ? activeMenu : wrap.querySelector('.em-menustrip-menu');
        if (!menu) return;

        const wasSameOpen = (activeTrigger === triggerBtn && menu.classList.contains('is-open'));
        closeActiveMenuStrip();
        if (wasSameOpen) return;

        activeOriginWrap = wrap;
        activeTrigger = triggerBtn;
        activeMenu = menu;

        document.body.appendChild(menu);
        menu.classList.add('is-open');
        triggerBtn.classList.add('is-open');
        triggerBtn.setAttribute('aria-expanded', 'true');

        const rect = triggerBtn.getBoundingClientRect();
        const menuRect = menu.getBoundingClientRect();
        const vw = window.innerWidth;
        const vh = window.innerHeight;

        let left = rect.right - menuRect.width;
        if (left < 8) left = 8;
        if (left + menuRect.width > vw - 8) left = vw - menuRect.width - 8;

        let top = rect.bottom + 6;
        if (top + menuRect.height > vh - 10 && rect.top - menuRect.height - 6 >= 8) {
            top = rect.top - menuRect.height - 6;
        }

        menu.style.left = left + 'px';
        menu.style.top = top + 'px';
    }

    document.addEventListener('click', function(e) {
        const trigger = e.target.closest('.js-menustrip-btn');
        if (trigger) {
            e.stopPropagation();
            openMenuStrip(trigger);
            return;
        }
        if (e.target.closest('.em-menustrip-menu a, .em-menustrip-menu [data-reject-prompt]')) {
            setTimeout(closeActiveMenuStrip, 0);
            return;
        }
        if (activeMenu && !e.target.closest('.em-menustrip-menu')) {
            closeActiveMenuStrip();
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeActiveMenuStrip();
        }
    });

    window.addEventListener('scroll', closeActiveMenuStrip, true);
    window.addEventListener('resize', closeActiveMenuStrip);

    // 1. MODAL DUYỆT NHẬN VIỆC (ONBOARDING) - DELEGATION CHO MENUSTRIP
    const acceptModal = document.getElementById('acceptOnboardingModal');
    const acceptForm = document.getElementById('acceptOnboardingForm');
    const closeAcceptBtn = document.getElementById('closeAcceptModalBtn');
    const cancelAcceptBtn = document.getElementById('cancelAcceptModalBtn');

    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-open-accept-modal');
        if (!btn) return;
        closeActiveMenuStrip();
        const reqId = btn.getAttribute('data-request-id');
        const seekerName = btn.getAttribute('data-seeker-name') || '';
        const jobTitle = btn.getAttribute('data-job-title') || '';
        const workplace = btn.getAttribute('data-workplace') || '';

        document.getElementById('acceptSeekerName').textContent = seekerName;
        document.getElementById('acceptJobTitle').textContent = jobTitle;
        if (workplace) {
            document.getElementById('acceptWorkplace').value = workplace;
        }
        acceptForm.action = '<?= url('/employer/applications/accept-onboarding/') ?>' + reqId;
        acceptModal.style.display = 'flex';
    });

    if (closeAcceptBtn) closeAcceptBtn.addEventListener('click', () => acceptModal.style.display = 'none');
    if (cancelAcceptBtn) cancelAcceptBtn.addEventListener('click', () => acceptModal.style.display = 'none');

    // 2. MODAL XEM HÀNH TRANG ONBOARDING ĐÃ GỬI - DELEGATION CHO MENUSTRIP
    const viewModal = document.getElementById('viewOnboardingModal');
    const viewBody = document.getElementById('viewOnboardingBody');
    const closeViewBtn = document.getElementById('closeViewOnboardingBtn');
    const dismissViewBtn = document.getElementById('dismissViewOnboardingBtn');

    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-view-onboarding');
        if (!btn) return;
        closeActiveMenuStrip();
        try {
            const details = JSON.parse(btn.getAttribute('data-details'));
            const seekerName = btn.getAttribute('data-seeker-name') || '';
            let html = `
                <div style="margin-bottom: 0.75rem;"><strong>Người lao động:</strong> ${seekerName}</div>
                <div style="margin-bottom: 0.5rem;"><strong>Ngày bắt đầu:</strong> ${details.start_date || 'Chưa xác định'} lúc <strong>${details.start_time || '08:30'}</strong></div>
                <div style="margin-bottom: 0.5rem;"><strong>Địa điểm làm việc:</strong> ${details.workplace || 'Tại văn phòng công ty'}</div>
                <div style="margin-bottom: 0.75rem;"><strong>Người tiếp đón:</strong> ${details.contact_person || 'Phòng nhân sự'}</div>
            `;

            if (details.checklist && details.checklist.length > 0) {
                html += `<div style="font-weight: 700; margin-top: 0.75rem; margin-bottom: 0.35rem;">Danh sách hành trang yêu cầu:</div><ul style="margin: 0; padding-left: 1.25rem;">`;
                details.checklist.forEach(item => {
                    html += `<li>${item}</li>`;
                });
                html += `</ul>`;
            }

            if (details.notes) {
                html += `<div style="margin-top: 0.75rem; background: #f8fafc; padding: 0.6rem; border-radius: 6px; border: 1px solid #e2e8f0;"><strong>Ghi chú và Trang phục:</strong> ${details.notes}</div>`;
            }

            viewBody.innerHTML = html;
            viewModal.style.display = 'flex';
        } catch (err) {
            console.error(err);
        }
    });

    if (closeViewBtn) closeViewBtn.addEventListener('click', () => viewModal.style.display = 'none');
    if (dismissViewBtn) dismissViewBtn.addEventListener('click', () => viewModal.style.display = 'none');

    // Tìm kiếm nhanh vị trí công việc
    const appJobSearchInput = document.getElementById('appJobSearchInput');
    const appJobSelect = document.getElementById('appJobSelect');
    if (appJobSearchInput && appJobSelect) {
        appJobSearchInput.addEventListener('input', function() {
            const q = this.value.toLowerCase().trim();
            const options = appJobSelect.querySelectorAll('option');
            let firstMatch = null;
            options.forEach(opt => {
                if (opt.value === '0') return;
                const str = (opt.getAttribute('data-search') || opt.textContent).toLowerCase();
                if (!q || str.includes(q)) {
                    opt.style.display = '';
                    if (!firstMatch) firstMatch = opt.value;
                } else {
                    opt.style.display = 'none';
                }
            });
            if (q && firstMatch && options[appJobSelect.selectedIndex].style.display === 'none') {
                appJobSelect.value = firstMatch;
            }
        });
        appJobSearchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                appJobSelect.form.submit();
            }
        });
    }
});

// MODAL GIẢI THÍCH CHI TIẾT ĐỘ TƯƠNG THÍCH % KHI CLICK VÀO %
function showScoreModalFromCard(el) {
    if (!el) return;
    const score = el.getAttribute('data-score') || '0';
    const name = el.getAttribute('data-name') || 'Người lao động';
    const job = el.getAttribute('data-job') || 'Vị trí tuyển dụng';
    let matched = [];
    let missing = [];
    let reasons = [];
    try { matched = JSON.parse(el.getAttribute('data-matched') || '[]'); } catch(e){}
    try { missing = JSON.parse(el.getAttribute('data-missing') || '[]'); } catch(e){}
    try { reasons = JSON.parse(el.getAttribute('data-reasons') || '[]'); } catch(e){}

    const exp = el.getAttribute('data-exp') || '0';
    const edu = el.getAttribute('data-edu') || '';
    const address = el.getAttribute('data-address') || '';

    const modalScoreVal = document.getElementById('modalScoreVal');
    if (modalScoreVal) modalScoreVal.textContent = score + '%';
    const modalCandidateName = document.getElementById('modalCandidateName');
    if (modalCandidateName) modalCandidateName.textContent = name;
    const modalJobTitle = document.getElementById('modalJobTitle');
    if (modalJobTitle) modalJobTitle.textContent = job;

    let matchedHtml = '• Trùng khớp ' + (matched.length > 0 ? ('<b>' + matched.length + ' kỹ năng</b>: ' + matched.join(', ')) : 'các tiêu chí cơ bản') + '<br>';
    matchedHtml += '• Kinh nghiệm thực tế: <b>' + exp + ' năm KN</b> đáp ứng điều kiện tuyển dụng<br>';
    if (address) matchedHtml += '• Khu vực cư trú: ' + address + ' thuận tiện di chuyển';
    const modalMatchedText = document.getElementById('modalMatchedText');
    if (modalMatchedText) modalMatchedText.innerHTML = matchedHtml;

    let missingHtml = '';
    if (missing.length > 0) {
        missingHtml += '• Còn thiếu kỹ năng: <b>' + missing.join(', ') + '</b><br>';
    }
    if (reasons.length > 0) {
        missingHtml += '• Đánh giá thêm: ' + reasons[reasons.length - 1];
    } else {
        missingHtml = 'Không có thiếu sót lớn. Người lao động đáp ứng trọn vẹn tiêu chuẩn!';
    }
    const modalMissingText = document.getElementById('modalMissingText');
    if (modalMissingText) modalMissingText.innerHTML = missingHtml;

    let resultHtml = 'Độ tương thích thực tế: <b>' + score + '%</b>. ';
    if (parseInt(score) >= 85) {
        resultHtml += 'Người lao động thuộc nhóm <b>Rất phù hợp (Hạng xuất sắc)</b>. Đề xuất gửi lời mời phỏng vấn và tiếp nhận ngay!';
    } else if (parseInt(score) >= 70) {
        resultHtml += 'Người lao động thuộc nhóm <b>Phù hợp cao</b>. Đạt chuẩn tiêu chí doanh nghiệp, có thể đào tạo thêm trong 1-2 tuần.';
    } else {
        resultHtml += 'Người lao động thuộc nhóm <b>Tiềm năng (Dưới hạn mức yêu cầu)</b>. Cân nhắc đào tạo bổ sung nếu tuyển dụng.';
    }
    const modalResultText = document.getElementById('modalResultText');
    if (modalResultText) modalResultText.innerHTML = resultHtml;

    const modal = document.getElementById('cardScoreReasonModal');
    if (modal) modal.style.display = 'flex';
}
</script>

<!-- MODAL GIẢI THÍCH CHI TIẾT: CLICK VÔ % TẠI SAO CÓ GIÁ TRỊ ĐÓ -->
<div id="cardScoreReasonModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.65); z-index: 10003; justify-content: center; align-items: center; padding: 1rem; backdrop-filter: blur(4px);">
    <div style="background: #ffffff; border-radius: 14px; width: 100%; max-width: 650px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); padding: 1.5rem;">

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 0.75rem;">
            <h3 style="margin: 0; font-size: 1.2rem; color: #0f172a; display: flex; align-items: center; gap: 0.4rem; font-weight: 800;">
                <span style="color: #0d9488;"><?= icon('sparkle', '', 18) ?></span>
                <span>Tại sao hồ sơ Đạt <span id="modalScoreVal" style="color: #0d9488;">--%</span> Tương thích?</span>
            </h3>
            <button type="button" onclick="document.getElementById('cardScoreReasonModal').style.display='none'" style="border: none; background: #f1f5f9; color: #64748b; font-size: 1.2rem; cursor: pointer; width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; line-height: 1;">
                ✕
            </button>
        </div>

        <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.85rem; margin-bottom: 1rem; font-size: 0.84rem; color: #475569;">
            <div>Người lao động: <strong id="modalCandidateName" style="color: #0f172a;"></strong></div>
            <div style="margin-top: 2px;">Vị trí đối chiếu: <strong id="modalJobTitle" style="color: #0d9488;"></strong></div>
        </div>

        <!-- 3 KHỐI: ĐẠT ĐƯỢC - KHÔNG ĐẠT ĐƯỢC -> KẾT QUẢ -->
        <div style="display: flex; flex-direction: column; gap: 0.85rem; margin-bottom: 1.25rem;">
            <div style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 8px; padding: 0.85rem;">
                <strong style="color: #166534; font-size: 0.85rem; display: flex; align-items: center; gap: 4px; margin-bottom: 0.35rem;">
                    ✓ 1. Tiêu chí đạt được (Cộng điểm):
                </strong>
                <div id="modalMatchedText" style="font-size: 0.82rem; color: #14532d; line-height: 1.45;"></div>
            </div>

            <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 0.85rem;">
                <strong style="color: #92400e; font-size: 0.85rem; display: flex; align-items: center; gap: 4px; margin-bottom: 0.35rem;">
                    ✕ 2. Tiêu chí chưa đạt hoặc cần đào tạo thêm:
                </strong>
                <div id="modalMissingText" style="font-size: 0.82rem; color: #78350f; line-height: 1.45;"></div>
            </div>

            <div style="background: #f0fdfa; border: 1px solid #99f6e4; border-radius: 8px; padding: 0.85rem;">
                <strong style="color: #0f766e; font-size: 0.85rem; display: flex; align-items: center; gap: 4px; margin-bottom: 0.35rem;">
                    ➔ 3. Kết quả đánh giá và Khuyến nghị hành động:
                </strong>
                <div id="modalResultText" style="font-size: 0.82rem; color: #115e59; line-height: 1.45;"></div>
            </div>
        </div>

        <div style="text-align: right;">
            <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('cardScoreReasonModal').style.display='none'" style="font-weight: 700;">
                Đã hiểu
            </button>
        </div>

    </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/user_layout.php';
?>
