<?php
$meetingsList = array_values($meetings ?? []);
$preselectedMeetingId = isset($_GET['meeting_id']) ? intval($_GET['meeting_id']) : 0;

$openMeetingOfferIds = [];
if (class_exists('JobRequest') && !empty($seeker['seeker_id'])) {
    foreach (JobRequest::getBySeeker($seeker['seeker_id']) as $jrItem) {
        $jrDec = $jrItem['seeker_decision'] ?? 'pending_confirm';
        if (!in_array($jrItem['request_status'] ?? '', ['accepted', 'invitation_accepted'], true)) continue;
        $jrOnb = !empty($jrItem['onboarding_details']) ? json_decode($jrItem['onboarding_details'], true) : null;
        $jrPast = (($jrItem['employment_type'] ?? 'full_time') !== 'full_time')
            && !empty($jrOnb['end_date'])
            && strtotime($jrOnb['end_date']) < strtotime(date('Y-m-d'));
        if ($jrDec === 'pending_confirm' || ($jrDec === 'confirmed' && !$jrPast)) {
            $openMeetingOfferIds[] = intval($jrItem['request_id']);
        }
    }
}
ob_start();
?>
<link rel="stylesheet" href="<?= asset('css/meetings/meetings.css?v=' . (file_exists(__DIR__ . '/../../css/meetings/meetings.css') ? filemtime(__DIR__ . '/../../css/meetings/meetings.css') : time())) ?>">

<style>
.sm-page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
    margin-bottom: 1rem;
}

.sm-page-title {
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--dark, #0f172a);
    margin: 0 0 0.2rem 0;
}

.sm-page-sub {
    color: var(--slate-500, #64748b);
    font-size: 0.9rem;
    margin: 0;
}

.sm-total-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.35rem 0.8rem;
    border-radius: 999px;
    background: #f0fdfa;
    border: 1px solid #99f6e4;
    color: #0f766e;
    font-weight: 700;
    font-size: 0.84rem;
    white-space: nowrap;
}

.sm-master-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    margin-bottom: 1.25rem;
    overflow: hidden;
}

.sm-master-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.85rem 1.15rem;
    border-bottom: 1px solid #e2e8f0;
    background: linear-gradient(135deg, #f8fafc 0%, #f0fdfa 100%);
    flex-wrap: wrap;
}

.sm-master-bar h2 {
    margin: 0;
    font-size: 1.02rem;
    font-weight: 800;
    color: #0f172a;
    display: flex;
    align-items: center;
    gap: 0.45rem;
}

.sm-master-hint {
    font-size: 0.8rem;
    color: #64748b;
}

.sm-table-wrap {
    overflow-y: auto;
    overflow-x: auto;
    max-height: 340px;
    position: relative;
}

.sm-list-table {
    width: 100%;
    table-layout: fixed;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 0.82rem;
}

.sm-list-table .sm-w-stt { width: 42px; }
.sm-list-table .sm-w-job { width: auto; }
.sm-list-table .sm-w-emp { width: 19%; }
.sm-list-table .sm-w-date { width: 88px; }
.sm-list-table .sm-w-time { width: 66px; }
.sm-list-table .sm-w-format { width: 86px; }
.sm-list-table .sm-w-status { width: 150px; }
.sm-list-table .sm-w-action { width: 90px; }

.sm-list-table thead th {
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

.sm-list-table tbody td {
    padding: 0.68rem 0.5rem;
    border-bottom: 1px solid #f1f5f9;
    color: #334155;
    vertical-align: middle;
    overflow-wrap: break-word;
    word-break: break-word;
    line-height: 1.38;
}

.sm-list-table tbody tr:last-child td {
    border-bottom: none;
}

.meeting-list-row {
    cursor: pointer;
    transition: background-color 0.15s ease, box-shadow 0.15s ease;
}

.meeting-list-row:hover {
    background: #f8fafc;
}

.meeting-list-row:focus-visible {
    outline: 2px solid #0d9488;
    outline-offset: -2px;
}

.meeting-list-row.is-selected {
    background: #f0fdfa;
    box-shadow: inset 4px 0 0 #0d9488;
}

.meeting-list-row.is-selected td {
    color: #0f172a;
}

.sm-col-center {
    text-align: center !important;
}

.sm-col-nowrap {
    white-space: nowrap;
}

.sm-row-action-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.25rem 0.6rem;
    border-radius: 6px;
    font-size: 0.76rem;
    font-weight: 700;
    background: #f1f5f9;
    border: 1px solid #cbd5e1;
    color: #334155;
    white-space: nowrap;
}

.meeting-list-row:hover .sm-row-action-chip {
    background: #e2e8f0;
}

.meeting-list-row.is-selected .sm-row-action-chip {
    background: #0d9488;
    border-color: #0d9488;
    color: #ffffff;
}

/* Bottom Detail Panel */
.sm-detail-panel {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    overflow: hidden;
}

.sm-detail-placeholder {
    padding: 2.4rem 1.5rem;
    text-align: center;
    color: #64748b;
    background: #f8fafc;
}

.sm-detail-placeholder-icon {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: #f0fdfa;
    border: 1px solid #ccfbf1;
    color: #0f766e;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 0.75rem auto;
}

.sm-detail-placeholder h3 {
    margin: 0 0 0.3rem 0;
    font-size: 1rem;
    font-weight: 700;
    color: #0f172a;
}

.sm-detail-placeholder p {
    margin: 0 auto;
    max-width: 520px;
    font-size: 0.85rem;
    color: #64748b;
    line-height: 1.5;
}

.sm-detail-loaded {
    padding: 1.25rem;
    animation: smDetailFadeIn 0.16s ease-out;
}

@keyframes smDetailFadeIn {
    from { opacity: 0; transform: translateY(4px); }
    to { opacity: 1; transform: translateY(0); }
}

.sm-detail-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 1rem;
    padding-bottom: 1rem;
    margin-bottom: 1rem;
    border-bottom: 1px solid #f1f5f9;
}

.sm-detail-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 0.9rem;
    margin-bottom: 1rem;
}

.sm-detail-card {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 0.9rem 1rem;
}

.sm-detail-card-label {
    font-size: 0.77rem;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.02em;
    display: flex;
    align-items: center;
    gap: 0.35rem;
    margin-bottom: 0.45rem;
}

.sm-onboarding-box {
    background: #f0fdfa;
    border: 1px solid #99f6e4;
    border-left: 4px solid #0d9488;
    border-radius: 10px;
    padding: 1rem 1.15rem;
}

@media (max-width: 768px) {
    .sm-detail-loaded {
        padding: 1rem;
    }
}
</style>

<div class="sm-page-header">
    <div>
        <h1 class="sm-page-title">Lịch phỏng vấn và cuộc hẹn</h1>
    </div>
    <span class="sm-total-badge">
        <?= icon('calendar', '', 14) ?> <?= count($meetingsList) ?> cuộc phỏng vấn
    </span>
</div>

<!-- BẢNG DANH SÁCH CÁC CUỘC PHỎNG VẤN NGAY ĐẦU TRANG -->
<section class="sm-master-card" aria-labelledby="meetings-table-title">
    <div class="sm-master-bar">
        <h2 id="meetings-table-title">
            <?= icon('calendar', '', 17) ?>
            <span>Danh sách các cuộc phỏng vấn</span>
        </h2>
        <span class="sm-master-hint">Bấm vào một dòng trong bảng để tải nội dung chi tiết bên dưới</span>
    </div>

    <div class="sm-table-wrap">
        <table class="sm-list-table" data-no-sticky="1">
            <colgroup>
                <col class="sm-w-stt">
                <col class="sm-w-job">
                <col class="sm-w-emp">
                <col class="sm-w-date">
                <col class="sm-w-time">
                <col class="sm-w-time">
                <col class="sm-w-format">
                <col class="sm-w-status">
                <col class="sm-w-action">
            </colgroup>
            <thead>
                <tr>
                    <th class="sm-col-center">STT</th>
                    <th>Vị trí phỏng vấn</th>
                    <th>Nhà tuyển dụng</th>
                    <th class="sm-col-nowrap">Ngày hẹn</th>
                    <th class="sm-col-center sm-col-nowrap">Bắt đầu</th>
                    <th class="sm-col-center sm-col-nowrap">Kết thúc</th>
                    <th class="sm-col-center sm-col-nowrap">Hình thức</th>
                    <th class="sm-col-nowrap">Trạng thái</th>
                    <th class="sm-col-center">Chi tiết</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($meetingsList)): ?>
                    <tr>
                        <td colspan="9" style="text-align: center; color: var(--slate-400); padding: 2rem;">
                            Chưa có cuộc hẹn phỏng vấn nào.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($meetingsList as $idx => $m):
                        $meetingId = intval($m['meeting_id']);
                        $mTime = !empty($m['meeting_date']) ? strtotime($m['meeting_date']) : 0;
                        $today = strtotime(date('Y-m-d'));
                        $isCompleted = ($m['meeting_status'] === 'completed') || ($mTime > 0 && $mTime < $today);
                        $startTimeText = !empty($m['start_time']) ? substr($m['start_time'], 0, 5) : '—';
                        $endTimeText = !empty($m['end_time']) ? substr($m['end_time'], 0, 5) : '—';
                        $meetingDateText = !empty($m['meeting_date']) ? date('d/m/Y', strtotime($m['meeting_date'])) : 'Chưa có';

                        $reqStatus = $m['request_status'] ?? '';
                        $decision = $m['seeker_decision'] ?? 'pending_confirm';
                        if (in_array($reqStatus, ['accepted', 'invitation_accepted'], true)) {
                            if ($decision === 'declined') {
                                $statusLabel = 'Từ chối nhận việc';
                                $statusClass = 'badge-danger';
                            } elseif ($decision === 'pending_confirm') {
                                $statusLabel = 'Đậu PV · Chờ xác nhận';
                                $statusClass = 'badge-primary';
                            } else {
                                $statusLabel = 'Đã chốt đi làm';
                                $statusClass = 'badge-success';
                            }
                        } elseif ($reqStatus === 'rejected') {
                            $statusLabel = 'Chưa phù hợp';
                            $statusClass = 'badge-danger';
                        } elseif ($isCompleted) {
                            $statusLabel = '75% phỏng vấn xong';
                            $statusClass = 'badge-primary';
                        } elseif (($m['meeting_status'] ?? '') === 'rescheduled') {
                            $statusLabel = 'Đang xin đổi lịch';
                            $statusClass = 'badge-warning';
                        } else {
                            $statusLabel = 'Đã lên lịch';
                            $statusClass = 'badge-warning';
                        }

                        $isOnline = ($m['meeting_format'] ?? '') === 'online';
                    ?>
                        <tr
                            class="meeting-list-row"
                            tabindex="0"
                            role="button"
                            aria-selected="false"
                            data-meeting-id="<?= $meetingId ?>"
                        >
                            <td class="sm-col-center" style="font-weight: 700; color: #64748b;"><?= $idx + 1 ?></td>
                            <td style="font-weight: 700; color: #0f172a;">
                                <?= htmlspecialchars(formatJobTitle($m['job_title'] ?? 'Cuộc hẹn phỏng vấn')) ?>
                            </td>
                            <td style="color: #0f766e; font-weight: 600;">
                                <?= htmlspecialchars($m['employer_name'] ?? '—') ?>
                            </td>
                            <td class="sm-col-nowrap" style="font-weight: 600;">
                                <?= htmlspecialchars($meetingDateText) ?>
                            </td>
                            <td class="sm-col-center sm-col-nowrap" style="font-weight: 800; color: #0d9488;">
                                <?= htmlspecialchars($startTimeText) ?>
                            </td>
                            <td class="sm-col-center sm-col-nowrap" style="color: #475569; font-weight: 600;">
                                <?= htmlspecialchars($endTimeText) ?>
                            </td>
                            <td class="sm-col-center sm-col-nowrap">
                                <span class="badge <?= $isOnline ? 'badge-primary' : 'badge-slate' ?>" style="font-size: 0.72rem; padding: 0.18rem 0.45rem;">
                                    <?= $isOnline ? 'Trực tuyến' : 'Trực tiếp' ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= $statusClass ?>" style="font-size: 0.72rem; padding: 0.2rem 0.48rem; white-space: normal; line-height: 1.25;">
                                    <?= htmlspecialchars($statusLabel) ?>
                                </span>
                            </td>
                            <td class="sm-col-center">
                                <span class="sm-row-action-chip">Xem</span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- KHUNG NỘI DUNG CHI TIẾT BÊN DƯỚI (MẶC ĐỊNH CHỜ BẤM CHỌN TRONG BẢNG) -->
<section class="sm-detail-panel" id="meetingDetailPanel" aria-live="polite">
    <div class="sm-detail-placeholder" id="meetingDetailPlaceholder">
        <div class="sm-detail-placeholder-icon">
            <?= icon('calendar', '', 22) ?>
        </div>
        <?php if (empty($meetingsList)): ?>
            <h3>Chưa có lịch phỏng vấn</h3>
            <p>Khi nhà tuyển dụng gửi lời mời phỏng vấn, lịch hẹn sẽ hiển thị trong bảng phía trên để bạn bấm xem chi tiết.</p>
        <?php else: ?>
            <h3>Chọn một cuộc phỏng vấn để xem nội dung</h3>
            <p>Bấm vào bất kỳ cuộc phỏng vấn nào trong bảng phía trên để tải thời gian chi tiết, địa điểm / link phòng họp, hướng dẫn chuẩn bị và thông báo ngày đi làm (nếu đã trúng tuyển).</p>
        <?php endif; ?>
    </div>
    <div id="meetingDetailBody" style="display: none;"></div>
</section>

<?php foreach ($meetingsList as $m):
    $meetingId = intval($m['meeting_id']);
    $mTime = !empty($m['meeting_date']) ? strtotime($m['meeting_date']) : 0;
    $today = strtotime(date('Y-m-d'));
    $isCompleted = ($m['meeting_status'] === 'completed') || ($mTime > 0 && $mTime < $today);

    $deadline = !empty($m['response_deadline'])
        ? strtotime($m['response_deadline'])
        : (!empty($m['meeting_date']) ? strtotime($m['meeting_date'] . ' +3 days 23:59:59') : time());
    $isOverdue = (time() > $deadline) && (($m['request_status'] ?? 'pending') === 'pending' || empty($m['request_status']));
    $daysLeft = (int)ceil(($deadline - time()) / 86400);
    $daysToPrep = $mTime > 0 ? (int)ceil(($mTime - $today) / 86400) : -1;
    $mOnboarding = !empty($m['onboarding_details']) ? json_decode($m['onboarding_details'], true) : null;
    $isOnline = ($m['meeting_format'] ?? '') === 'online';
    $startTimeStr = !empty($m['start_time']) ? substr($m['start_time'], 0, 5) : '—';
    $endTimeStr = !empty($m['end_time']) ? substr($m['end_time'], 0, 5) : '';
    $locText = !empty($m['location_or_meeting_link']) ? $m['location_or_meeting_link'] : ($m['workplace_address'] ?? 'Tại văn phòng');
    $locMapUrl = getGoogleMapsUrl($locText, $m['workplace_map_url'] ?? '');
?>
<template id="meeting-detail-tpl-<?= $meetingId ?>">
    <div class="sm-detail-loaded">
        <div class="sm-detail-top">
            <div style="display: flex; align-items: flex-start; gap: 0.75rem;">
                <div style="width: 42px; height: 42px; border-radius: 10px; background: #f0fdfa; border: 1px solid #ccfbf1; display: flex; align-items: center; justify-content: center; color: #0f766e; flex-shrink: 0;">
                    <?= icon(($m['request_status'] ?? '') === 'accepted' ? 'award' : 'calendar', '', 20) ?>
                </div>
                <div>
                    <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap; margin-bottom: 0.25rem;">
                        <?php
                            $mDecision = $m['seeker_decision'] ?? 'pending_confirm';
                            $isAcceptedOffer = in_array($m['request_status'] ?? '', ['accepted', 'invitation_accepted'], true);
                            $isOfferConfirmed = $isAcceptedOffer && ($mDecision === 'confirmed');
                            $isOfferPending = $isAcceptedOffer && ($mDecision === 'pending_confirm');
                            $isOfferDeclined = $isAcceptedOffer && ($mDecision === 'declined');
                        ?>
                        <?php if ($isOfferConfirmed): ?>
                            <span class="badge badge-success" style="font-size: 0.75rem; font-weight: 800; padding: 0.2rem 0.6rem;">
                                <?= icon('check_circle', '', 12) ?> Đã chốt đi làm (100%)
                            </span>
                        <?php elseif ($isOfferPending): ?>
                            <span class="badge badge-primary" style="font-size: 0.75rem; font-weight: 800; padding: 0.2rem 0.6rem;">
                                <?= icon('clock', '', 12) ?> Đậu PV · Chờ bạn xác nhận
                            </span>
                        <?php elseif ($isOfferDeclined): ?>
                            <span class="badge badge-danger" style="font-size: 0.75rem; padding: 0.2rem 0.6rem;">
                                Đã từ chối nhận việc
                            </span>
                        <?php elseif (($m['request_status'] ?? '') === 'rejected'): ?>
                            <span class="badge badge-danger" style="font-size: 0.75rem; padding: 0.2rem 0.6rem;">
                                Chưa phù hợp (Hẹn dịp sau)
                            </span>
                        <?php elseif ($isCompleted): ?>
                            <span class="badge badge-primary" style="font-size: 0.75rem; padding: 0.2rem 0.6rem;">
                                75% phỏng vấn xong
                            </span>
                        <?php elseif (($m['meeting_status'] ?? '') === 'rescheduled'): ?>
                            <span class="badge badge-warning" style="font-size: 0.75rem; padding: 0.2rem 0.6rem;">
                                Đang xin đổi lịch
                            </span>
                        <?php else: ?>
                            <span class="badge badge-warning" style="font-size: 0.75rem; padding: 0.2rem 0.6rem;">
                                Đã lên lịch (50%)
                            </span>
                        <?php endif; ?>

                        <?php if ($isCompleted && !$isAcceptedOffer && ($m['request_status'] ?? '') !== 'rejected'): ?>
                            <?php if ($isOverdue): ?>
                                <span style="font-size: 0.76rem; color: #ea580c; font-weight: 700;">Quá hạn phản hồi (3 ngày)</span>
                            <?php else: ?>
                                <span style="font-size: 0.76rem; color: #0d9488; font-weight: 600;">Chờ kết quả (còn <?= $daysLeft ?> ngày)</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <h3 style="margin: 0 0 0.2rem 0; font-size: 1.12rem; font-weight: 800; color: #0f172a; line-height: 1.35;">
                        <?= htmlspecialchars(formatJobTitle($m['job_title'] ?? 'Cuộc hẹn phỏng vấn')) ?>
                    </h3>

                    <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; font-size: 0.85rem;">
                        <span style="font-weight: 600; color: #0d9488; display: inline-flex; align-items: center; gap: 0.3rem;">
                            <?= icon('building', '', 13) ?>
                            <?php if (!empty($m['employer_id'])): ?>
                                <a href="<?= url('/employers/' . $m['employer_id']) ?>" data-title="<?= htmlspecialchars($m['employer_name']) ?>" style="color: #0d9488; font-weight: 700; text-decoration: underline;" title="Xem trang doanh nghiệp">
                                    <?= htmlspecialchars($m['employer_name']) ?>
                                </a>
                            <?php else: ?>
                                <span><?= htmlspecialchars($m['employer_name'] ?? '—') ?></span>
                            <?php endif; ?>
                        </span>
                        <?php if (!empty($m['employer_phone'])): ?>
                            <a href="tel:<?= htmlspecialchars($m['employer_phone']) ?>" style="color: #475569; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 0.25rem;">
                                <?= icon('phone', '', 12) ?> <?= htmlspecialchars($m['employer_phone']) ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div style="display: flex; flex-wrap: wrap; gap: 0.45rem; align-items: center;">
                <?php if ($isOfferConfirmed): ?>
                    <button type="button" class="btn btn-success btn-sm btn-open-seeker-onboarding"
                            data-job="<?= htmlspecialchars($m['job_title']) ?>"
                            data-emp="<?= htmlspecialchars($m['employer_name']) ?>"
                            data-empid="<?= $m['employer_id'] ?? '' ?>"
                            data-date="<?= !empty($mOnboarding['start_date']) ? date('d/m/Y', strtotime($mOnboarding['start_date'])) : 'Theo trao đổi trực tiếp' ?>"
                            data-time="<?= htmlspecialchars($mOnboarding['start_time'] ?? '08:00') ?>"
                            data-workplace="<?= htmlspecialchars($mOnboarding['workplace'] ?? ($m['workplace_address'] ?? 'Tại văn phòng công ty')) ?>"
                            data-mapurl="<?= htmlspecialchars($m['workplace_map_url'] ?? '') ?>"
                            data-contact="<?= htmlspecialchars($mOnboarding['contact_person'] ?? ($m['employer_name'] ?? 'Phòng nhân sự')) ?>"
                            data-phone="<?= htmlspecialchars($m['employer_phone'] ?? '') ?>"
                            data-notes="<?= htmlspecialchars($mOnboarding['notes'] ?? '') ?>"
                            data-checklist="<?= htmlspecialchars(json_encode($mOnboarding['checklist'] ?? [])) ?>"
                            style="font-size: 0.78rem; padding: 0.35rem 0.68rem; font-weight: 700; background: #059669; border-color: #059669; display: inline-flex; align-items: center; gap: 0.3rem;">
                        <?= icon('file_text', '', 13) ?> Cẩm nang ngày đầu
                    </button>
                    <a href="<?= url('/seeker/messages?partner_id=' . ($m['employer_account_id'] ?? 0)) ?>" class="btn btn-outline btn-sm" style="font-size: 0.78rem; padding: 0.35rem 0.68rem; display: inline-flex; align-items: center; gap: 0.3rem;">
                        <?= icon('chat', '', 13) ?> Nhắn tin NTD
                    </a>
                <?php elseif ($isOfferPending):
                    $otherMeetOffersCount = count(array_filter($openMeetingOfferIds, fn($oid) => $oid !== intval($m['request_id'])));
                    $meetConfirmDateTxt = !empty($mOnboarding['start_date']) ? date('d/m/Y', strtotime($mOnboarding['start_date'])) : 'theo lịch hẹn';
                ?>
                    <form action="<?= url('/seeker/applications/confirm-offer/' . intval($m['request_id'])) ?>" method="POST" style="margin:0;">
                        <input type="hidden" name="action" value="confirm">
                        <input type="hidden" name="redirect_to" value="/seeker/meetings?meeting_id=<?= $meetingId ?>">
                        <button type="submit" class="btn btn-success btn-sm" style="font-size: 0.78rem; padding: 0.35rem 0.68rem; font-weight: 700; background: #059669; border-color: #059669;"<?= $otherMeetOffersCount > 0 ? ' onclick="return confirm(\'Xác nhận đi làm tại ' . htmlspecialchars($m['employer_name'] ?? '', ENT_QUOTES) . ' vào ngày ' . $meetConfirmDateTxt . '? Các lời mời nhận việc khác sẽ tự động từ chối và thông báo cho doanh nghiệp.\')"' : '' ?>>
                            <?= icon('check', '', 13) ?> Xác nhận đi làm
                        </button>
                    </form>
                    <form action="<?= url('/seeker/applications/confirm-offer/' . intval($m['request_id'])) ?>" method="POST" style="margin:0;">
                        <input type="hidden" name="action" value="decline">
                        <input type="hidden" name="redirect_to" value="/seeker/meetings?meeting_id=<?= $meetingId ?>">
                        <button type="submit" class="btn btn-outline btn-sm" style="font-size: 0.78rem; padding: 0.35rem 0.68rem; color: #dc2626; border-color: #fca5a5; font-weight: 700;" onclick="return confirm('Xác nhận từ chối nhận việc vị trí này? Hệ thống sẽ gửi tin nhắn thông báo tới công ty.')">
                            Từ chối nhận việc
                        </button>
                    </form>
                    <a href="<?= url('/seeker/messages?partner_id=' . ($m['employer_account_id'] ?? 0)) ?>" class="btn btn-outline btn-sm" style="font-size: 0.78rem; padding: 0.35rem 0.68rem; display: inline-flex; align-items: center; gap: 0.3rem;">
                        <?= icon('chat', '', 13) ?> Nhắn tin NTD
                    </a>
                <?php elseif ($isOfferDeclined): ?>
                    <a href="<?= url('/jobs') ?>" class="btn btn-primary btn-sm" style="font-size: 0.78rem; padding: 0.35rem 0.68rem;">Tìm việc khác</a>
                <?php elseif ($isCompleted && $isOverdue && (($m['request_status'] ?? 'pending') === 'pending' || empty($m['request_status']))): ?>
                    <form action="<?= url('/seeker/applications/remind/' . $m['request_id']) ?>" method="POST" style="margin:0;">
                        <button type="submit" class="btn btn-warning btn-sm" style="font-size: 0.78rem; padding: 0.35rem 0.68rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.3rem;">
                            <?= icon('bell', '', 13) ?> Nhắc phản hồi
                        </button>
                    </form>
                <?php elseif (!$isCompleted && ($m['meeting_status'] ?? '') === 'scheduled'): ?>
                    <button type="button" class="btn btn-outline btn-sm btn-open-reschedule"
                            data-meeting-id="<?= $meetingId ?>"
                            data-job-title="<?= htmlspecialchars($m['job_title']) ?>"
                            data-range="<?= htmlspecialchars($m['interview_range'] ?? '') ?>"
                            style="font-size: 0.78rem; padding: 0.35rem 0.68rem; color: #b45309; border-color: #fcd34d;">
                        Đổi lịch hẹn
                    </button>
                <?php endif; ?>

                <a href="<?= url('/seeker/applied-jobs') ?>" style="display: inline-flex; align-items: center; gap: 0.3rem; font-size: 0.78rem; font-weight: 700; padding: 0.38rem 0.75rem; border-radius: 8px; background: #f0fdfa; color: #0f766e; border: 1px solid #99f6e4; text-decoration: none; white-space: nowrap;">
                    Xem tiến độ
                </a>
            </div>
        </div>

        <div class="sm-detail-grid">
            <div class="sm-detail-card">
                <div class="sm-detail-card-label">
                    <?= icon('clock', '', 13) ?> Thời gian &amp; Đợt phỏng vấn
                </div>
                <div style="font-size: 0.95rem; font-weight: 800; color: #0f172a;">
                    Ngày <?= !empty($m['meeting_date']) ? date('d/m/Y', strtotime($m['meeting_date'])) : 'Chưa xác định' ?>
                </div>
                <div style="font-size: 0.85rem; color: #0f766e; font-weight: 700; margin-top: 0.25rem;">
                    Bắt đầu: <?= htmlspecialchars($startTimeStr) ?><?= $endTimeStr !== '' ? ' · Kết thúc: ' . htmlspecialchars($endTimeStr) : '' ?>
                </div>
                <?php if (!empty($m['interview_range'])): ?>
                    <div style="font-size: 0.78rem; color: #475569; background: #ffffff; border: 1px solid #e2e8f0; padding: 0.28rem 0.5rem; border-radius: 6px; margin-top: 0.45rem; display: inline-flex; align-items: center; gap: 0.3rem;">
                        <?= icon('calendar', '', 12) ?> Đợt PV: <?= htmlspecialchars($m['interview_range']) ?>
                    </div>
                <?php endif; ?>
                <?php if (!$isCompleted && $daysToPrep >= 0): ?>
                    <div style="font-size: 0.78rem; color: #b45309; font-weight: 700; margin-top: 0.35rem;">
                        <?= ($daysToPrep === 0) ? 'Diễn ra hôm nay!' : "Còn $daysToPrep ngày chuẩn bị" ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="sm-detail-card">
                <div class="sm-detail-card-label">
                    <?= icon($isOnline ? 'globe' : 'map_pin', '', 13) ?> Hình thức &amp; Địa điểm
                </div>
                <div style="margin-bottom: 0.4rem;">
                    <span class="badge <?= $isOnline ? 'badge-primary' : 'badge-slate' ?>" style="font-size: 0.76rem; padding: 0.2rem 0.55rem;">
                        <?= $isOnline ? icon('globe', '', 12) . ' <span>Trực tuyến (Online)</span>' : icon('building', '', 12) . ' <span>Trực tiếp</span>' ?>
                    </span>
                </div>
                <?php if ($isOnline): ?>
                    <a href="<?= htmlspecialchars($m['location_or_meeting_link']) ?>" target="_blank" rel="noopener noreferrer" style="color: #0d9488; word-break: break-all; font-weight: 600; display: inline-flex; align-items: center; gap: 0.3rem; font-size: 0.84rem;">
                        <?= icon('link', '', 13) ?> <span>Vào phòng họp</span>
                    </a>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($locMapUrl) ?>" target="_blank" rel="noopener noreferrer" style="font-size: 0.84rem; color: #0d9488; text-decoration: underline; font-weight: 600; display: inline-flex; align-items: center; gap: 0.25rem;" title="Mở vị trí trên Google Maps">
                        <span><?= htmlspecialchars($locText) ?></span>
                        <svg class="icon-svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                    </a>
                <?php endif; ?>
            </div>

            <div class="sm-detail-card">
                <div class="sm-detail-card-label">
                    <?= icon('file_text', '', 13) ?> Chuẩn bị trước buổi phỏng vấn
                </div>
                <?php if (!empty($m['prep_guide'])): ?>
                    <div style="background: #fefce8; border: 1px solid #fef08a; padding: 0.5rem 0.65rem; border-radius: 6px; font-size: 0.82rem; color: #78350f; line-height: 1.45;">
                        <?= nl2br(htmlspecialchars($m['prep_guide'])) ?>
                    </div>
                <?php else: ?>
                    <div style="font-size: 0.82rem; color: #475569; line-height: 1.45;">
                        • Mang theo CCCD/VNeID và thông tin hồ sơ cá nhân trên JobLink<br>
                        • Trang phục gọn gàng, có mặt trước 10 phút
                    </div>
                <?php endif; ?>
                <?php if (!empty($m['meeting_note'])): ?>
                    <div style="font-size: 0.78rem; color: #475569; margin-top: 0.4rem; display: flex; align-items: flex-start; gap: 0.25rem;">
                        <?= icon('chat', '', 12) ?> <em><?= htmlspecialchars($m['meeting_note']) ?></em>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($isOfferConfirmed || $isOfferPending):
            $chk = !empty($mOnboarding['checklist']) ? $mOnboarding['checklist'] : [
                'Căn cước công dân (CCCD / VNeID) bản gốc và 01 bản photo',
                'Hồ sơ cá nhân trên JobLink và giấy khám sức khỏe (trong 6 tháng)',
                '02 ảnh thẻ 3x4 làm thẻ nhân viên và thủ tục công ty',
                'Thông tin số tài khoản ngân hàng chính chủ để nhận lương',
                'Trang phục: Quần dài lịch sự, áo có cổ, giày bít mũi'
            ];
            $chkCount = count($chk);
            $accWorkplace = $mOnboarding['workplace'] ?? ($m['workplace_address'] ?? 'Tại văn phòng công ty');
            $accMapUrl = getGoogleMapsUrl($accWorkplace, $m['workplace_map_url'] ?? '');
        ?>
            <div class="sm-onboarding-box" style="<?= $isOfferPending ? 'background: #fffbeb; border-color: #fde68a; border-left-color: #f59e0b;' : '' ?>">
                <h4 style="margin: 0 0 0.75rem 0; font-size: 0.94rem; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 0.4rem;">
                    <span style="color: <?= $isOfferPending ? '#b45309' : '#0f766e' ?>; display: inline-flex; align-items: center;"><?= icon('calendar', '', 15) ?></span>
                    <span><?= $isOfferPending ? 'Thông tin dự kiến nhận việc (Chờ bạn xác nhận đi làm)' : 'Thông báo ngày làm việc đầu tiên' ?></span>
                </h4>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.85rem; font-size: 0.85rem; margin-bottom: 0.85rem; padding-bottom: 0.85rem; border-bottom: 1px dashed #99f6e4;">
                    <div>
                        <span style="color: #64748b; font-size: 0.78rem; display: flex; align-items: center; gap: 0.25rem;"><?= icon('calendar', '', 13) ?> Ngày và giờ bắt đầu</span>
                        <strong style="color: #0f172a; font-size: 0.92rem; display: block; margin-top: 0.15rem;">
                            <?= !empty($mOnboarding['start_date']) ? date('d/m/Y', strtotime($mOnboarding['start_date'])) : 'Theo trao đổi trực tiếp' ?>
                        </strong>
                        <span style="color: #0f766e; font-weight: 700; font-size: 0.82rem;">lúc <?= htmlspecialchars($mOnboarding['start_time'] ?? '08:00') ?></span>
                    </div>
                    <div>
                        <span style="color: #64748b; font-size: 0.78rem; display: flex; align-items: center; gap: 0.25rem;"><?= icon('map_pin', '', 13) ?> Địa điểm tiếp đón</span>
                        <a href="<?= htmlspecialchars($accMapUrl) ?>" target="_blank" rel="noopener noreferrer" style="color: #0f766e; font-weight: 600; text-decoration: underline; display: inline-flex; align-items: center; gap: 0.25rem; margin-top: 0.15rem;" title="Mở chỉ đường trên Google Maps">
                            <span><?= htmlspecialchars($accWorkplace) ?></span>
                            <svg class="icon-svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                        </a>
                    </div>
                    <div>
                        <span style="color: #64748b; font-size: 0.78rem; display: flex; align-items: center; gap: 0.25rem;"><?= icon('user', '', 13) ?> Người đón tiếp</span>
                        <strong style="color: #0f172a; display: block; margin-top: 0.15rem;">
                            <?= htmlspecialchars($mOnboarding['contact_person'] ?? ($m['employer_name'] ?? 'Phòng nhân sự')) ?>
                        </strong>
                        <?php if (!empty($m['employer_phone'])): ?>
                            <div style="margin-top: 0.15rem;">
                                <a href="tel:<?= htmlspecialchars($m['employer_phone']) ?>" style="color: #0f766e; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 0.2rem; font-size: 0.82rem;"><?= icon('phone', '', 12) ?> <?= htmlspecialchars($m['employer_phone']) ?></a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div style="font-size: 0.84rem; color: #334155;">
                    <div role="button" tabindex="0"
                         onclick="toggleMeetingChecklist('<?= $meetingId ?>')"
                         onkeydown="handleMeetingChecklistKey(event, '<?= $meetingId ?>')"
                         style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.55rem 0.85rem; cursor: pointer;">
                        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                            <span style="color: #64748b; display: inline-flex; align-items: center;"><?= icon('file_text', '', 15) ?></span>
                            <strong style="color: #0f172a; font-size: 0.85rem;">Giấy tờ cần chuẩn bị</strong>
                            <span style="font-size: 0.74rem; background: #f1f5f9; color: #475569; font-weight: 700; padding: 0.12rem 0.5rem; border-radius: 9999px; border: 1px solid #e2e8f0;">
                                <?= $chkCount ?> mục
                            </span>
                        </div>
                        <div id="btn-toggle-meeting-chk-<?= $meetingId ?>" style="background: #ffffff; border: 1px solid #cbd5e1; color: #334155; font-weight: 700; font-size: 0.78rem; padding: 0.25rem 0.6rem; border-radius: 6px; display: inline-flex; align-items: center; gap: 0.35rem;">
                            <span class="toggle-text">Xem thêm</span>
                            <svg class="toggle-arrow" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="transition: transform 0.2s;"><polyline points="6 9 12 15 18 9"></polyline></svg>
                        </div>
                    </div>

                    <div id="meeting-checklist-panel-<?= $meetingId ?>" style="display: none; margin-top: 0.55rem; padding: 0.85rem; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px;">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.45rem;">
                            <?php foreach ($chk as $ci): ?>
                                <label style="display: flex; align-items: center; gap: 0.5rem; background: #f8fafc; padding: 0.45rem 0.65rem; border-radius: 6px; border: 1px solid #f1f5f9; cursor: pointer;">
                                    <input type="checkbox" checked style="accent-color: #0d9488; width: 15px; height: 15px; flex-shrink: 0; cursor: pointer;">
                                    <span style="font-size: 0.83rem; color: #1e293b; line-height: 1.35;"><?= htmlspecialchars($ci) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <?php if (!empty($mOnboarding['notes'])): ?>
                    <div style="margin-top: 0.75rem; background: #ffffff; border: 1px solid #e2e8f0; border-left: 3px solid #0d9488; padding: 0.55rem 0.85rem; border-radius: 6px; font-size: 0.83rem; color: #334155; display: flex; align-items: center; gap: 0.35rem;">
                        <span style="color: #0f766e;"><?= icon('chat', '', 14) ?></span> <strong>Ghi chú:</strong> <?= htmlspecialchars($mOnboarding['notes']) ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</template>
<?php endforeach; ?>

<!-- MODAL ĐỔI LỊCH PHỎNG VẤN -->
<div id="rescheduleModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center; padding: 1rem;">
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
                <textarea name="reschedule_reason" rows="2" class="form-control" required placeholder="Ví dụ: Em bị trùng lịch bận đột xuất, xin phép dời sang ngày trên..." style="width: 100%; padding: 0.5rem; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.85rem;"></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                <button type="button" id="cancelRescheduleBtn" class="btn btn-outline btn-sm">Hủy bỏ</button>
                <button type="submit" class="btn btn-primary btn-sm" style="font-weight: 700;">Gửi đề xuất đến NTD</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL XEM CHI TIẾT CẨM NANG NGÀY ĐẦU ĐI LÀM -->
<div id="seekerOnboardingModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #fff; border-radius: 14px; max-width: 580px; width: 100%; overflow: hidden; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2); max-height: 90vh; display: flex; flex-direction: column;">
        <div style="background: linear-gradient(135deg, #059669 0%, #0d9488 100%); color: #ffffff; padding: 1.25rem 1.5rem; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 style="margin: 0; font-size: 1.2rem; font-weight: 800; color: #ffffff; display: flex; align-items: center; gap: 0.35rem;" id="sobModalJobTitle">
                    <?= icon('award', '', 20) ?> Thông báo ngày đầu đi làm
                </h3>
                <p style="margin: 0.25rem 0 0 0; font-size: 0.85rem; color: #d1fae5;" id="sobModalEmployer">
                    Doanh nghiệp tuyển dụng
                </p>
            </div>
            <button type="button" onclick="document.getElementById('seekerOnboardingModal').style.display='none'" style="background: none; border: none; color: #ffffff; font-size: 1.5rem; cursor: pointer;">&times;</button>
        </div>

        <div style="padding: 1.5rem; overflow-y: auto; display: flex; flex-direction: column; gap: 1rem;">
            <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 0.85rem 1rem; font-size: 0.88rem; color: #166534;">
                Chúc mừng bạn đã hoàn thành xuất sắc buổi phỏng vấn và trúng tuyển! Dưới đây là thông tin đón tiếp và danh sách hành trang chuẩn bị.
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; font-size: 0.9rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1rem;">
                <div>
                    <span style="color: #64748b; font-size: 0.8rem; display: flex; align-items: center; gap: 0.25rem;"><?= icon('calendar', '', 12) ?> Ngày giờ có mặt:</span>
                    <strong style="color: #0f172a;" id="sobModalDateTime"></strong>
                </div>
                <div>
                    <span style="color: #64748b; font-size: 0.8rem; display: flex; align-items: center; gap: 0.25rem;"><?= icon('map_pin', '', 12) ?> Địa điểm đón tiếp:</span>
                    <strong style="color: #0f172a;" id="sobModalWorkplace"></strong>
                </div>
                <div style="grid-column: 1 / -1;">
                    <span style="color: #64748b; font-size: 0.8rem; display: flex; align-items: center; gap: 0.25rem;"><?= icon('user', '', 12) ?> Người tiếp đón và Liên hệ:</span>
                    <strong style="color: #0f172a;" id="sobModalContact"></strong>
                </div>
            </div>

            <div>
                <strong style="color: #0f172a; font-size: 0.9rem; display: flex; align-items: center; gap: 0.3rem; margin-bottom: 0.45rem;">
                    <?= icon('file_text', '', 14) ?> Danh sách hồ sơ và trang phục cần mang theo:
                </strong>
                <div id="sobModalChecklist" style="display: flex; flex-direction: column; gap: 0.4rem; font-size: 0.85rem;">
                </div>
            </div>

            <div id="sobModalNotesBox" style="display: none; background: #fffbeb; border-left: 3px solid #f59e0b; padding: 0.65rem 0.85rem; border-radius: 0 6px 6px 0; font-size: 0.85rem; color: #92400e;">
                <span style="display: inline-flex; align-items: center; gap: 0.25rem;"><?= icon('chat', '', 12) ?> <strong>Dặn dò thêm:</strong></span> <span id="sobModalNotes"></span>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 0.5rem; margin-top: 0.5rem;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('seekerOnboardingModal').style.display='none'">Đóng</button>
                <button type="button" class="btn btn-success" style="font-weight: 700; background: #059669; border-color: #059669;" onclick="alert('Chúc mừng bạn! Chúc bạn có một khởi đầu công việc thật thuận lợi và thành công!'); document.getElementById('seekerOnboardingModal').style.display='none';">
                    Tôi đã nắm rõ và Sẵn sàng đi làm
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function toggleMeetingChecklist(id) {
    const panel = document.getElementById('meeting-checklist-panel-' + id);
    const btn = document.getElementById('btn-toggle-meeting-chk-' + id);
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
        btn.style.color = '#334155';
        btn.style.background = '#ffffff';
    }
}

function handleMeetingChecklistKey(e, id) {
    if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        toggleMeetingChecklist(id);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const rows = Array.prototype.slice.call(document.querySelectorAll('.meeting-list-row'));
    const detailPanel = document.getElementById('meetingDetailPanel');
    const detailPlaceholder = document.getElementById('meetingDetailPlaceholder');
    const detailBody = document.getElementById('meetingDetailBody');

    function loadMeetingIntoPanel(meetingId, shouldScroll) {
        const tpl = document.getElementById('meeting-detail-tpl-' + meetingId);
        if (!tpl || !detailBody) return;

        rows.forEach(function (row) {
            const match = String(row.getAttribute('data-meeting-id')) === String(meetingId);
            row.classList.toggle('is-selected', match);
            row.setAttribute('aria-selected', match ? 'true' : 'false');
            const chip = row.querySelector('.sm-row-action-chip');
            if (chip) {
                chip.textContent = match ? 'Đang xem' : 'Xem';
            }
        });

        detailBody.innerHTML = '';
        detailBody.appendChild(tpl.content.cloneNode(true));
        if (detailPlaceholder) detailPlaceholder.style.display = 'none';
        detailBody.style.display = 'block';

        if (shouldScroll && detailPanel) {
            detailPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    rows.forEach(function (row) {
        row.addEventListener('click', function () {
            const id = this.getAttribute('data-meeting-id');
            if (id) loadMeetingIntoPanel(id, true);
        });
        row.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                const id = this.getAttribute('data-meeting-id');
                if (id) loadMeetingIntoPanel(id, true);
            }
        });
    });

    <?php if ($preselectedMeetingId > 0): ?>
    loadMeetingIntoPanel(<?= $preselectedMeetingId ?>, false);
    <?php endif; ?>

    const modal = document.getElementById('rescheduleModal');
    const closeBtn = document.getElementById('closeRescheduleBtn');
    const cancelBtn = document.getElementById('cancelRescheduleBtn');
    const form = document.getElementById('rescheduleForm');
    const sobModal = document.getElementById('seekerOnboardingModal');

    // Event delegation so dynamically loaded detail buttons work seamlessly
    document.addEventListener('click', function (e) {
        const reschedBtn = e.target.closest('.btn-open-reschedule');
        if (reschedBtn && modal && form) {
            const meetingId = reschedBtn.getAttribute('data-meeting-id');
            const jobTitle = reschedBtn.getAttribute('data-job-title') || '';
            const range = reschedBtn.getAttribute('data-range') || '';

            form.action = '<?= url('/seeker/meetings/reschedule/') ?>' + meetingId;
            document.getElementById('reschedJobTitle').textContent = jobTitle;

            const rangeBox = document.getElementById('reschedRangeAlert');
            if (range.trim() !== '') {
                document.getElementById('reschedRangeText').textContent = range;
                rangeBox.style.display = 'block';
            } else {
                rangeBox.style.display = 'none';
            }

            modal.style.display = 'flex';
            return;
        }

        const sobBtn = e.target.closest('.btn-open-seeker-onboarding');
        if (sobBtn && sobModal) {
            const job = sobBtn.getAttribute('data-job') || '';
            const emp = sobBtn.getAttribute('data-emp') || '';
            const date = sobBtn.getAttribute('data-date') || '';
            const time = sobBtn.getAttribute('data-time') || '';
            const workplace = sobBtn.getAttribute('data-workplace') || '';
            const contact = sobBtn.getAttribute('data-contact') || '';
            const phone = sobBtn.getAttribute('data-phone') || '';
            const notes = sobBtn.getAttribute('data-notes') || '';
            let checklist = [];
            try {
                checklist = JSON.parse(sobBtn.getAttribute('data-checklist') || '[]');
            } catch (err) {
                checklist = [];
            }

            if (!Array.isArray(checklist) || checklist.length === 0) {
                checklist = [
                    'Căn cước công dân (CCCD / VNeID) bản gốc và 01 bản photo',
                    'Hồ sơ cá nhân trên JobLink và giấy khám sức khỏe (trong 6 tháng)',
                    '02 ảnh thẻ 3x4 làm thẻ nhân viên và thủ tục công ty',
                    'Thông tin số tài khoản ngân hàng chính chủ để nhận lương',
                    'Trang phục: Quần dài lịch sự, áo có cổ, giày bít mũi'
                ];
            }

            const empId = sobBtn.getAttribute('data-empid') || '';
            const mapUrl = sobBtn.getAttribute('data-mapurl') || ('https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(workplace));

            const titleEl = document.getElementById('sobModalJobTitle');
            titleEl.textContent = '';
            const titleWrap = document.createElement('span');
            titleWrap.style.cssText = 'display:inline-flex;align-items:center;gap:0.35rem;';
            titleWrap.innerHTML = '<?= icon('award', '', 20) ?> ';
            titleWrap.appendChild(document.createTextNode(job));
            titleEl.appendChild(titleWrap);

            const empEl = document.getElementById('sobModalEmployer');
            empEl.textContent = 'Doanh nghiệp: ';
            if (empId) {
                const a = document.createElement('a');
                a.href = '<?= url('/employers') ?>/' + encodeURIComponent(empId);
                a.setAttribute('data-title', emp);
                a.style.cssText = 'color: #ffffff; font-weight: 700; text-decoration: underline;';
                a.title = 'Xem trang doanh nghiệp';
                a.textContent = emp;
                empEl.appendChild(a);
            } else {
                empEl.appendChild(document.createTextNode(emp));
            }

            document.getElementById('sobModalDateTime').textContent = date + ' (lúc ' + time + ')';

            const wpEl = document.getElementById('sobModalWorkplace');
            wpEl.textContent = '';
            const wpLink = document.createElement('a');
            wpLink.href = mapUrl;
            wpLink.target = '_blank';
            wpLink.rel = 'noopener noreferrer';
            wpLink.style.cssText = 'color: #0d9488; text-decoration: underline;';
            wpLink.title = 'Mở trên Google Maps';
            wpLink.textContent = workplace;
            wpEl.appendChild(wpLink);

            document.getElementById('sobModalContact').textContent = contact + (phone ? ' · SĐT: ' + phone : '');

            const chkContainer = document.getElementById('sobModalChecklist');
            chkContainer.textContent = '';
            checklist.forEach(function (item) {
                const lbl = document.createElement('label');
                lbl.style.cssText = 'display: flex; align-items: center; gap: 0.45rem; background: #f8fafc; padding: 0.4rem 0.65rem; border-radius: 6px; border: 1px solid #f1f5f9; cursor: pointer;';
                const cb = document.createElement('input');
                cb.type = 'checkbox';
                cb.checked = true;
                cb.style.accentColor = '#059669';
                const sp = document.createElement('span');
                sp.textContent = item;
                lbl.appendChild(cb);
                lbl.appendChild(sp);
                chkContainer.appendChild(lbl);
            });

            const notesBox = document.getElementById('sobModalNotesBox');
            if (notes.trim() !== '') {
                document.getElementById('sobModalNotes').textContent = notes;
                notesBox.style.display = 'block';
            } else {
                notesBox.style.display = 'none';
            }

            sobModal.style.display = 'flex';
        }
    });

    if (closeBtn) closeBtn.addEventListener('click', () => modal.style.display = 'none');
    if (cancelBtn) cancelBtn.addEventListener('click', () => modal.style.display = 'none');
    if (modal) modal.addEventListener('click', (e) => { if (e.target === modal) modal.style.display = 'none'; });
    if (sobModal) sobModal.addEventListener('click', (e) => { if (e.target === sobModal) sobModal.style.display = 'none'; });
});
</script>
<script src="<?= asset('js/meetings/meetings.js?v=' . (file_exists(__DIR__ . '/../../js/meetings/meetings.js') ? filemtime(__DIR__ . '/../../js/meetings/meetings.js') : time())) ?>"></script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/user_layout.php';
?>
