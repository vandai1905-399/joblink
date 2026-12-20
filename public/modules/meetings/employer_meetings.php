<?php ob_start(); ?>
<link rel="stylesheet" href="<?= asset('css/meetings/meetings.css?v=' . (file_exists(__DIR__ . '/../../css/meetings/meetings.css') ? filemtime(__DIR__ . '/../../css/meetings/meetings.css') : time())) ?>">

<style>
.btn-table-action {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 0.3rem !important;
    padding: 0.28rem 0.58rem !important;
    font-size: 0.76rem !important;
    font-weight: 600 !important;
    border-radius: 7px !important;
    white-space: nowrap !important;
    border: 1px solid #0d9488 !important;
    color: #0d9488 !important;
    background: #ffffff !important;
    text-decoration: none !important;
    transition: all 0.15s ease !important;
    line-height: 1.2 !important;
    cursor: pointer !important;
    font-family: inherit !important;
}
.btn-table-action:hover {
    background: #f0fdfa !important;
    border-color: #0f766e !important;
    color: #0f766e !important;
}
.btn-table-action.btn-table-result {
    background: #ecfdf5 !important;
    border-color: #6ee7b7 !important;
    color: #047857 !important;
}
.btn-table-action.btn-table-result:hover {
    background: #d1fae5 !important;
    border-color: #10b981 !important;
    color: #065f46 !important;
}
.btn-table-action.btn-table-review {
    background: #fffbeb !important;
    border-color: #fcd34d !important;
    color: #b45309 !important;
}
.btn-table-action.btn-table-review:hover {
    background: #fef3c7 !important;
    border-color: #f59e0b !important;
    color: #92400e !important;
}
.btn-table-action.btn-table-chat {
    background: #f0f9ff !important;
    border-color: #7dd3fc !important;
    color: #0369a1 !important;
}
.btn-table-action.btn-table-chat:hover {
    background: #e0f2fe !important;
    border-color: #0284c7 !important;
    color: #075985 !important;
}
.btn-table-action.btn-table-reinvite {
    background: #faf5ff !important;
    border-color: #d8b4fe !important;
    color: #7e22ce !important;
}
.btn-table-action.btn-table-reinvite:hover {
    background: #f3e8ff !important;
    border-color: #a855f7 !important;
    color: #6b21a8 !important;
}
.result-choice-card {
    transition: all 0.2s ease !important;
}
.result-choice-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}
.em-filter-bar {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    flex-wrap: wrap;
    margin-bottom: 0.85rem;
}
.em-search-wrap {
    position: relative;
    flex: 1 1 240px;
    min-width: 210px;
}
.em-search-icon {
    position: absolute;
    left: 0.72rem;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    pointer-events: none;
    display: inline-flex;
    align-items: center;
}
.em-filter-input,
.em-filter-select {
    height: 38px;
    padding: 0 0.75rem;
    font-size: 0.85rem;
    line-height: 1.4;
    color: #0f172a;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 9px;
    outline: none;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
    font-family: inherit;
    box-sizing: border-box;
}
.em-filter-input {
    width: 100%;
    padding-left: 2.2rem;
}
.em-filter-select {
    min-width: 156px;
    cursor: pointer;
}
.em-filter-input:focus,
.em-filter-select:focus {
    border-color: #0d9488;
    box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.12);
}
.em-reset-btn {
    height: 38px;
    padding: 0 0.85rem;
    border-radius: 9px;
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    color: #475569;
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    white-space: nowrap;
    transition: all 0.15s ease;
    font-family: inherit;
}
.em-reset-btn:hover {
    border-color: #94a3b8;
    background: #f1f5f9;
    color: #0f172a;
}
.em-result-count {
    font-size: 0.8rem;
    font-weight: 600;
    color: #64748b;
    white-space: nowrap;
    margin-left: auto;
}
.employer-meetings-table-wrap {
    width: 100%;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    overflow-x: clip !important;
    overflow-y: visible !important;
}
.employer-meetings-table {
    width: 100%;
    margin: 0;
    table-layout: fixed;
    border-collapse: separate;
    border-spacing: 0;
}
.employer-meetings-table .em-col-stt { width: 50px; }
.employer-meetings-table .em-col-person { width: 21%; }
.employer-meetings-table .em-col-time { width: 14%; }
.employer-meetings-table .em-col-place { width: auto; }
.employer-meetings-table .em-col-status { width: 128px; }
.employer-meetings-table .em-col-action { width: 19%; }
.employer-meetings-table th,
.employer-meetings-table td {
    padding: 0.7rem 0.55rem;
    vertical-align: middle;
    white-space: normal;
    overflow-wrap: anywhere;
    word-break: break-word;
}
.employer-meetings-table tbody td {
    border-bottom: 1px solid #f1f5f9;
}
.employer-meetings-table tbody tr.em-meeting-row:hover td {
    background: #f8fafc;
}
.employer-meetings-table tbody tr:last-child td,
.employer-meetings-table tbody tr.is-last-visible td {
    border-bottom: none;
}
.employer-meetings-table tbody tr.is-last-visible td:first-child {
    border-bottom-left-radius: 11px;
}
.employer-meetings-table tbody tr.is-last-visible td:last-child {
    border-bottom-right-radius: 11px;
}
.employer-meetings-table thead th {
    position: -webkit-sticky;
    position: sticky;
    top: var(--em-sticky-top, 58px);
    z-index: 40;
    background: #f8fafc;
    border-bottom: 2px solid #e2e8f0;
    box-shadow: 0 2px 5px rgba(15, 23, 42, 0.05);
    font-size: 0.78rem;
    font-weight: 700;
    color: #334155;
    text-align: center !important;
}
.employer-meetings-table thead th:first-child {
    border-top-left-radius: 11px;
}
.employer-meetings-table thead th:last-child {
    border-top-right-radius: 11px;
}
.employer-meetings-table .em-stt-cell {
    text-align: center;
    font-weight: 700;
    color: #64748b;
    font-size: 0.82rem;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}
.employer-meetings-table .em-status-badge {
    white-space: normal !important;
    line-height: 1.25;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.25rem;
    text-align: center;
    max-width: 100%;
}
.employer-meetings-actions {
    display: flex;
    gap: 0.35rem;
    justify-content: flex-end;
    align-items: center;
    flex-wrap: wrap;
}
.em-detail-btn {
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    color: #475569;
    font-size: 0.72rem;
    font-weight: 600;
    padding: 0.16rem 0.45rem;
    border-radius: 6px;
    cursor: pointer;
    white-space: nowrap;
    flex-shrink: 0;
    transition: all 0.15s ease;
}
.em-detail-btn:hover {
    border-color: #0d9488;
    color: #0d9488;
    background: #f0fdfa;
}
@media (max-width: 960px) {
    .employer-meetings-table-wrap {
        overflow-x: auto !important;
    }
    .employer-meetings-table {
        min-width: 780px;
    }
    .employer-meetings-table thead th {
        top: 0;
    }
}
</style>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 1rem;">
    <h1 style="font-size: 1.55rem; font-weight: 800; color: var(--dark); margin: 0;">Quản lý lịch phỏng vấn</h1>
    <div>
        <button type="button" class="btn btn-primary" id="toggleCreateMeetingBtn" style="font-weight: 700;">
            <?= icon('meetings', '', 16) ?> <span style="margin-left: 4px;">+ Tạo lịch hẹn</span>
        </button>
    </div>
</div>

<?php
$overviewMeetings = array_values($meetings ?? []);
usort($overviewMeetings, function ($a, $b) {
    return strcmp(($a['meeting_date'] ?? '') . ' ' . ($a['start_time'] ?? ''), ($b['meeting_date'] ?? '') . ' ' . ($b['start_time'] ?? ''));
});
$overviewMeetings = array_slice($overviewMeetings, 0, 6);
?>
<section class="meetings-overview" aria-labelledby="meetings-overview-title">
    <div class="meetings-overview-header">
        <h2 id="meetings-overview-title">Tổng quan lịch phỏng vấn</h2>
        <strong style="color: #0f766e; font-size: 0.9rem;"><?= count($meetings ?? []) ?> lịch</strong>
    </div>
    <div class="meeting-overview-grid">
        <?php if (empty($overviewMeetings)): ?>
            <div class="meeting-overview-empty">Chưa có lịch phỏng vấn nào.</div>
        <?php else: ?>
            <?php foreach ($overviewMeetings as $overview): ?>
                <button type="button" class="meeting-overview-item"
                    data-title="<?= htmlspecialchars($overview['job_title'] ?? 'Cuộc hẹn phỏng vấn') ?>"
                    data-person="<?= htmlspecialchars($overview['seeker_name'] ?? '') ?>"
                    data-date="<?= !empty($overview['meeting_date']) ? date('d/m/Y', strtotime($overview['meeting_date'])) : '' ?>"
                    data-time="<?= htmlspecialchars(substr($overview['start_time'] ?? '', 0, 5) . (!empty($overview['end_time']) ? ' - ' . substr($overview['end_time'], 0, 5) : '')) ?>"
                    data-range="<?= htmlspecialchars($overview['interview_range'] ?? '') ?>"
                    data-format="<?= ($overview['meeting_format'] ?? '') === 'online' ? 'Trực tuyến' : 'Trực tiếp' ?>"
                    data-location="<?= htmlspecialchars($overview['location_or_meeting_link'] ?? ($overview['workplace_address'] ?? '')) ?>"
                    data-status="<?= htmlspecialchars($overview['meeting_status'] ?? '') ?>"
                    data-prep="<?= htmlspecialchars($overview['prep_guide'] ?? '') ?>"
                    data-note="<?= htmlspecialchars($overview['meeting_note'] ?? '') ?>"
                    onclick="openMeetingDetail(this)">
                    <span class="meeting-overview-date"><?= icon('calendar', '', 13) ?> <?= !empty($overview['meeting_date']) ? date('d/m/Y', strtotime($overview['meeting_date'])) : 'Chưa có ngày' ?></span>
                    <span class="meeting-overview-title"><?= htmlspecialchars($overview['seeker_name'] ?? 'Người lao động') ?></span>
                    <span class="meeting-overview-meta"><?= htmlspecialchars($overview['job_title'] ?? '') ?> · <?= htmlspecialchars(substr($overview['start_time'] ?? '', 0, 5)) ?></span>
                </button>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<div class="meeting-detail-modal" id="meetingDetailModal" aria-hidden="true">
    <div class="meeting-detail-dialog" role="dialog" aria-modal="true" aria-labelledby="meeting-detail-title">
        <header>
            <h2 id="meeting-detail-title" data-detail-title>Chi tiết cuộc hẹn</h2>
            <button type="button" class="meeting-detail-close" onclick="closeMeetingDetail()" aria-label="Đóng">&times;</button>
        </header>
        <dl class="meeting-detail-list">
            <div><dt>Người lao động</dt><dd data-detail-field="person"></dd></div>
            <div><dt>Ngày</dt><dd data-detail-field="date"></dd></div>
            <div><dt>Thời gian</dt><dd data-detail-field="time"></dd></div>
            <div><dt>Khung dự kiến</dt><dd data-detail-field="range"></dd></div>
            <div><dt>Hình thức</dt><dd data-detail-field="format"></dd></div>
            <div><dt>Địa điểm / đường dẫn</dt><dd data-detail-field="location"></dd></div>
            <div><dt>Trạng thái</dt><dd data-detail-field="status"></dd></div>
            <div><dt>Hướng dẫn chuẩn bị</dt><dd data-detail-field="prep"></dd></div>
            <div><dt>Ghi chú</dt><dd data-detail-field="note"></dd></div>
        </dl>
    </div>
</div>

<!-- FORM TẠO LỊCH HẸN MỚI (CÓ THỂ ĐÓNG/MỞ) -->
<div class="card" id="createMeetingCard" style="display: none; margin-bottom: 1.5rem; border: 1px solid #99f6e4; background: #fafdfc;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 1px solid #ccfbf1; padding-bottom: 0.75rem;">
        <h3 style="font-size: 1.15rem; font-weight: 700; margin: 0; color: var(--dark); display: flex; align-items: center; gap: 0.4rem;">
            <?= icon('calendar', '', 18) ?> Tạo lịch hẹn mới
        </h3>
        <button type="button" id="closeCreateMeetingBtn" style="background: none; border: none; font-size: 1.25rem; cursor: pointer; color: #94a3b8;">&times;</button>
    </div>

    <form action="<?= url('/employer/meetings/store') ?>" method="POST">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
            <div class="form-group" style="margin: 0;">
                <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Ứng viên & vị trí *</label>
                <select name="request_id" class="form-control" required style="padding: 0.55rem;">
                    <?php if (empty($applications)): ?>
                        <option value="">-- Chưa có người lao động nào được duyệt --</option>
                    <?php else: ?>
                        <?php foreach ($applications as $app): ?>
                            <option value="<?= $app['request_id'] ?>">
                                <?= htmlspecialchars($app['seeker_name'] ?? ($app['full_name'] ?? 'Người lao động #' . $app['request_id'])) ?> · <?= htmlspecialchars($app['job_title'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div class="form-group" style="margin: 0;">
                <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Hình thức *</label>
                <select name="meeting_format" class="form-control" style="padding: 0.55rem;">
                    <option value="offline">Trực tiếp</option>
                    <option value="online">Trực tuyến (Online)</option>
                </select>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
            <div class="form-group" style="margin: 0;">
                <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Ngày hẹn *</label>
                <input type="date" name="meeting_date" class="form-control" required value="<?= date('Y-m-d', strtotime('+1 day')) ?>" style="padding: 0.55rem;">
            </div>
            <div class="form-group" style="margin: 0;">
                <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Giờ bắt đầu *</label>
                <input type="time" name="start_time" class="form-control" required value="09:00" style="padding: 0.55rem;">
            </div>
            <div class="form-group" style="margin: 0;">
                <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Giờ kết thúc</label>
                <input type="time" name="end_time" class="form-control" value="10:00" style="padding: 0.55rem;">
            </div>
        </div>

        <div style="margin-bottom: 1rem;">
            <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Khoảng ngày dự kiến</label>
            <input type="text" name="interview_range" class="form-control" value="<?= date('d/m/Y', strtotime('+1 day')) ?> - <?= date('d/m/Y', strtotime('+4 days')) ?>" placeholder="VD: <?= date('d/m/Y', strtotime('+1 day')) ?> - <?= date('d/m/Y', strtotime('+4 days')) ?>" style="padding: 0.55rem;">
        </div>

        <div style="margin-bottom: 1rem;">
            <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Địa điểm / Link họp *</label>
            <input type="text" name="location_or_meeting_link" class="form-control" required placeholder="Địa chỉ cơ sở hoặc link Google Meet / Zoom" style="padding: 0.55rem;">
        </div>

        <div style="margin-bottom: 1rem;">
            <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Hướng dẫn chuẩn bị</label>
            <textarea name="prep_guide" class="form-control" rows="2" placeholder="Mang theo CCCD, hồ sơ hoặc nội dung cần chuẩn bị..." style="padding: 0.55rem;">Tìm hiểu thông tin công ty, chuẩn bị phần giới thiệu kinh nghiệm và mang theo CCCD khi đến phỏng vấn.</textarea>
        </div>

        <div style="margin-bottom: 1.25rem;">
            <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Ghi chú</label>
            <textarea name="meeting_note" class="form-control" rows="2" placeholder="Ghi chú thêm cho ứng viên (nếu có)..." style="padding: 0.55rem;"></textarea>
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
            <button type="button" id="cancelCreateMeetingBtn" class="btn btn-outline">Hủy</button>
            <button type="submit" class="btn btn-primary" style="font-weight: 700;">
                <?= icon('meetings', '', 16) ?> <span style="margin-left: 5px;">Tạo lịch hẹn</span>
            </button>
        </div>
    </form>
</div>

<!-- THANH TÌM KIẾM, LỌC & SẮP XẾP -->
<div class="em-filter-bar" role="search" aria-label="Tìm kiếm và lọc lịch phỏng vấn">
    <div class="em-search-wrap">
        <span class="em-search-icon" aria-hidden="true">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        </span>
        <input type="text" id="emSearchInput" class="em-filter-input" placeholder="Tìm ứng viên, vị trí, địa điểm..." autocomplete="off">
    </div>

    <select id="emFormatFilter" class="em-filter-select" aria-label="Lọc theo hình thức">
        <option value="all">Tất cả hình thức</option>
        <option value="offline">Trực tiếp</option>
        <option value="online">Online</option>
    </select>

    <select id="emStatusFilter" class="em-filter-select" aria-label="Lọc theo trạng thái">
        <option value="all">Tất cả trạng thái</option>
        <option value="upcoming">Sắp diễn ra</option>
        <option value="awaiting_result">Chờ kết quả</option>
        <option value="pending_confirm">Chờ xác nhận</option>
        <option value="confirmed">Đã nhận việc</option>
        <option value="completed">Đã xong</option>
        <option value="declined">Đã từ chối</option>
        <option value="cancelled">Đã hủy</option>
    </select>

    <select id="emSortSelect" class="em-filter-select" aria-label="Sắp xếp danh sách">
        <option value="date_desc">Sắp xếp: Mới nhất</option>
        <option value="date_asc">Sắp xếp: Cũ nhất</option>
        <option value="name_asc">Ứng viên (A → Z)</option>
        <option value="name_desc">Ứng viên (Z → A)</option>
        <option value="status">Theo trạng thái</option>
    </select>

    <button type="button" id="emResetFilterBtn" class="em-reset-btn" style="display: none;" title="Đặt lại bộ lọc">
        Đặt lại
    </button>

    <span id="emResultCount" class="em-result-count" style="display: none;"></span>
</div>

<!-- BẢNG LỊCH PHỎNG VẤN (TRỰC TIẾP, KHÔNG KHUNG CARD NGOÀI) -->
<div class="table-responsive employer-meetings-table-wrap" id="employerMeetingsCard">
    <table class="table employer-meetings-table">
        <colgroup>
            <col class="em-col-stt">
            <col class="em-col-person">
            <col class="em-col-time">
            <col class="em-col-place">
            <col class="em-col-status">
            <col class="em-col-action">
        </colgroup>
        <thead>
            <tr>
                <th>STT</th>
                <th>Người lao động</th>
                <th>Thời gian</th>
                <th>Hình thức &amp; Địa điểm</th>
                <th>Trạng thái</th>
                <th>Xử lý</th>
            </tr>
        </thead>
        <tbody id="emMeetingsTbody">
            <?php if (empty($meetings)): ?>
                <tr><td colspan="6" style="text-align: center; color: var(--slate-400); padding: 3rem 1rem;">Chưa có lịch hẹn nào.</td></tr>
            <?php else: ?>
                <?php
                    $meetingsList = array_values($meetings);
                    $totalMeetings = count($meetingsList);
                ?>
                <?php foreach ($meetingsList as $mIdx => $m): ?>
                    <?php
                        $isPast = (!empty($m['meeting_date']) && strtotime($m['meeting_date']) <= strtotime(date('Y-m-d'))) || ($m['meeting_status'] === 'completed');
                        $timeRange = substr($m['start_time'], 0, 5) . (!empty($m['end_time']) ? ' - ' . substr($m['end_time'], 0, 5) : '');
                        if (in_array($m['request_status'] ?? '', ['accepted', 'invitation_accepted'], true)) {
                            $emDec = $m['seeker_decision'] ?? 'pending_confirm';
                            if ($emDec === 'declined') {
                                $statusKey = 'declined';
                                $statusOrder = 6;
                                $statusLabel = 'Đã từ chối';
                                $statusBadge = '<span class="badge badge-danger em-status-badge" style="font-size: 0.75rem; padding: 0.25rem 0.55rem; font-weight: 700;">Đã từ chối</span>';
                            } elseif ($emDec === 'pending_confirm') {
                                $statusKey = 'pending_confirm';
                                $statusOrder = 3;
                                $statusLabel = 'Chờ xác nhận';
                                $statusBadge = '<span class="badge badge-primary em-status-badge" style="font-size: 0.75rem; padding: 0.25rem 0.55rem; font-weight: 700;">' . icon('clock', '', 12) . ' <span>Chờ xác nhận</span></span>';
                            } else {
                                $statusKey = 'confirmed';
                                $statusOrder = 4;
                                $statusLabel = 'Đã nhận việc';
                                $statusBadge = '<span class="badge badge-success em-status-badge" style="font-size: 0.75rem; padding: 0.25rem 0.55rem; font-weight: 700;">' . icon('check_circle', '', 12) . ' <span>Đã nhận việc</span></span>';
                            }
                        } elseif ($m['meeting_status'] === 'scheduled') {
                            if ($isPast) {
                                $statusKey = 'awaiting_result';
                                $statusOrder = 2;
                                $statusLabel = 'Chờ kết quả';
                                $statusBadge = '<span class="badge em-status-badge" style="background: #e0e7ff; color: #3730a3; font-size: 0.75rem; padding: 0.25rem 0.55rem; font-weight: 700;">Chờ kết quả</span>';
                            } else {
                                $statusKey = 'upcoming';
                                $statusOrder = 1;
                                $statusLabel = 'Sắp diễn ra';
                                $statusBadge = '<span class="badge badge-warning em-status-badge" style="font-size: 0.75rem; padding: 0.25rem 0.55rem; font-weight: 600;">Sắp diễn ra</span>';
                            }
                        } elseif ($m['meeting_status'] === 'completed') {
                            $statusKey = 'completed';
                            $statusOrder = 5;
                            $statusLabel = 'Đã xong';
                            $statusBadge = '<span class="badge badge-success em-status-badge" style="font-size: 0.75rem; padding: 0.25rem 0.55rem; font-weight: 700;">' . icon('check', '', 12) . ' <span>Đã xong</span></span>';
                        } else {
                            $statusKey = 'cancelled';
                            $statusOrder = 7;
                            $statusLabel = 'Đã hủy';
                            $statusBadge = '<span class="badge badge-danger em-status-badge" style="font-size: 0.75rem; padding: 0.25rem 0.55rem;">Đã hủy</span>';
                        }
                        $formatKey = ($m['meeting_format'] ?? '') === 'online' ? 'online' : 'offline';
                        $dateFormatted = !empty($m['meeting_date']) ? date('d/m/Y', strtotime($m['meeting_date'])) : '';
                        $dateSortKey = ($m['meeting_date'] ?? '') . ' ' . substr($m['start_time'] ?? '00:00', 0, 5);
                        $searchBlob = implode(' ', array_filter([
                            $m['seeker_name'] ?? '',
                            $m['job_title'] ?? '',
                            $m['location_or_meeting_link'] ?? '',
                            $dateFormatted,
                            $timeRange,
                            $statusLabel,
                            $formatKey === 'online' ? 'online trực tuyến' : 'trực tiếp offline',
                        ]));
                    ?>
                    <tr class="em-meeting-row<?= $mIdx === $totalMeetings - 1 ? ' is-last-visible' : '' ?>"
                        data-orig-index="<?= $mIdx ?>"
                        data-search="<?= htmlspecialchars($searchBlob) ?>"
                        data-name="<?= htmlspecialchars($m['seeker_name'] ?? '') ?>"
                        data-format="<?= $formatKey ?>"
                        data-status="<?= $statusKey ?>"
                        data-status-order="<?= $statusOrder ?>"
                        data-datetime="<?= htmlspecialchars($dateSortKey) ?>">
                        <td class="em-stt-cell"><?= $mIdx + 1 ?></td>
                        <td>
                            <a href="<?= url('/employer/candidates/' . ($m['seeker_id'] ?? '')) ?>" style="color: #0d9488; font-weight: 700; text-decoration: none; font-size: 0.92rem; line-height: 1.3; display: inline-block;" title="Xem hồ sơ">
                                <?= htmlspecialchars($m['seeker_name']) ?>
                            </a>
                            <div style="font-size: 0.77rem; color: #64748b; margin-top: 0.15rem; line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($m['job_title']) ?>">
                                <?= htmlspecialchars($m['job_title']) ?>
                            </div>
                        </td>
                        <td>
                            <div style="color: #0f172a; font-weight: 700; font-size: 0.88rem;">
                                <?= $dateFormatted ?>
                            </div>
                            <div style="font-size: 0.78rem; color: #0d9488; font-weight: 600; margin-top: 0.12rem; display: flex; align-items: center; gap: 0.2rem;">
                                <?= icon('clock', '', 12) ?> <span><?= $timeRange ?></span>
                            </div>
                        </td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 0.4rem; min-width: 0;">
                                <span class="badge <?= $formatKey === 'online' ? 'badge-primary' : 'badge-slate' ?>" style="font-size: 0.72rem; padding: 0.18rem 0.45rem; white-space: nowrap; flex-shrink: 0;">
                                    <?= $formatKey === 'online' ? 'Online' : 'Trực tiếp' ?>
                                </span>
                                <?php if ($formatKey === 'online'): ?>
                                    <a href="<?= htmlspecialchars($m['location_or_meeting_link']) ?>" target="_blank" rel="noopener noreferrer" style="font-size: 0.8rem; color: #0d9488; font-weight: 600; text-decoration: none; flex: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($m['location_or_meeting_link']) ?>">
                                        <?= htmlspecialchars($m['location_or_meeting_link']) ?>
                                    </a>
                                <?php else: ?>
                                    <span style="font-size: 0.8rem; color: #475569; flex: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($m['location_or_meeting_link']) ?>">
                                        <?= htmlspecialchars($m['location_or_meeting_link']) ?>
                                    </span>
                                <?php endif; ?>
                                <button type="button" class="em-detail-btn"
                                    data-title="<?= htmlspecialchars($m['job_title'] ?? 'Chi tiết cuộc hẹn') ?>"
                                    data-person="<?= htmlspecialchars($m['seeker_name'] ?? '') ?>"
                                    data-date="<?= $dateFormatted ?>"
                                    data-time="<?= htmlspecialchars($timeRange) ?>"
                                    data-range="<?= htmlspecialchars($m['interview_range'] ?? '') ?>"
                                    data-format="<?= $formatKey === 'online' ? 'Trực tuyến' : 'Trực tiếp' ?>"
                                    data-location="<?= htmlspecialchars($m['location_or_meeting_link'] ?? '') ?>"
                                    data-status="<?= htmlspecialchars($statusLabel) ?>"
                                    data-prep="<?= htmlspecialchars($m['prep_guide'] ?? '') ?>"
                                    data-note="<?= htmlspecialchars($m['meeting_note'] ?? '') ?>"
                                    onclick="openMeetingDetail(this)">Chi tiết</button>
                            </div>
                        </td>
                        <td style="text-align: center;">
                            <?= $statusBadge ?>
                        </td>
                        <td style="text-align: right;">
                            <div class="employer-meetings-actions">
                                <?php if (in_array($m['request_status'] ?? '', ['accepted', 'invitation_accepted'], true)): ?>
                                    <a href="<?= url('/employer/candidate-reviews') ?>" class="btn-table-action btn-table-review" title="Đánh giá người lao động">
                                        <?= icon('star', '', 13) ?> Đánh giá
                                    </a>
                                    <a href="<?= url('/employer/messages?partner_id=' . ($m['seeker_account_id'] ?? 0) . '&seeker_id=' . ($m['seeker_id'] ?? 0) . '&request_id=' . ($m['request_id'] ?? 0) . '&job_id=' . ($m['job_post_id'] ?? 0)) ?>"
                                       class="btn-table-action btn-table-chat"
                                       title="Nhắn tin trao đổi với người lao động">
                                        <?= icon('chat', '', 13) ?> Nhắn tin
                                    </a>
                                <?php else: ?>
                                    <?php if ($m['meeting_status'] === 'cancelled'): ?>
                                        <form action="<?= url('/employer/meetings/update/' . $m['meeting_id']) ?>" method="POST" style="display:inline;">
                                            <input type="hidden" name="status" value="scheduled">
                                            <button type="submit" class="btn-table-action btn-table-reinvite" title="Lên lại lịch phỏng vấn">
                                                <?= icon('refresh', '', 13) ?> Lên lại
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button type="button" class="btn-table-action btn-table-result btn-open-result-modal"
                                                data-meeting-id="<?= $m['meeting_id'] ?>"
                                                data-request-id="<?= $m['request_id'] ?>"
                                                data-seeker-name="<?= htmlspecialchars($m['seeker_name']) ?>"
                                                data-job-title="<?= htmlspecialchars($m['job_title']) ?>"
                                                data-workplace="<?= htmlspecialchars($m['workplace_address'] ?? '') ?>"
                                                title="Chọn kết quả phỏng vấn">
                                            <?= icon('check_circle', '', 13) ?> Kết quả
                                        </button>

                                        <?php if ($m['meeting_status'] === 'completed'): ?>
                                            <a href="<?= url('/employer/candidate-reviews') ?>" class="btn-table-action btn-table-review" title="Đánh giá người lao động">
                                                <?= icon('star', '', 13) ?> Đánh giá
                                            </a>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <a href="<?= url('/employer/messages?partner_id=' . ($m['seeker_account_id'] ?? 0) . '&seeker_id=' . ($m['seeker_id'] ?? 0) . '&request_id=' . ($m['request_id'] ?? 0) . '&job_id=' . ($m['job_post_id'] ?? 0)) ?>"
                                       class="btn-table-action btn-table-chat"
                                       title="Nhắn tin trao đổi với người lao động">
                                        <?= icon('chat', '', 13) ?> Nhắn tin
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr id="emEmptyFilterRow" style="display: none;">
                    <td colspan="6" style="text-align: center; color: #64748b; padding: 2.5rem 1rem; font-size: 0.9rem;">
                        Không tìm thấy lịch phỏng vấn phù hợp với điều kiện lọc.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- ========================================================================= -->
<!-- MODAL THIẾT LẬP NGÀY LÀM ĐẦU TIÊN KHI PHỎNG VẤN THÀNH CÔNG (ONBOARDING) -->
<!-- ========================================================================= -->
<div id="acceptCandidateModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #ffffff; border-radius: 14px; max-width: 600px; width: 100%; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); overflow: hidden; max-height: 90vh; display: flex; flex-direction: column;">
        <div style="background: linear-gradient(135deg, #059669 0%, #0d9488 100%); color: #ffffff; padding: 1.25rem 1.5rem; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 style="margin: 0; font-size: 1.2rem; font-weight: 800; color: #ffffff;">
                    <?= icon('check_circle', '', 20) ?> phỏng vấn thành công và Thiết lập Ngày làm đầu tiên
                </h3>
                <p style="margin: 0.25rem 0 0 0; font-size: 0.85rem; color: #d1fae5;" id="modalCandidateSubTitle">
                    Thông báo tiếp nhận và hành trang chuẩn bị sẽ gửi trực tiếp đến người lao động
                </p>
            </div>
            <button type="button" onclick="document.getElementById('acceptCandidateModal').style.display='none'" style="background: none; border: none; color: #ffffff; font-size: 1.5rem; cursor: pointer; line-height: 1;">&times;</button>
        </div>

        <form id="acceptCandidateForm" method="POST" style="overflow-y: auto; padding: 1.5rem; display: flex; flex-direction: column; gap: 1rem;">
            <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 0.85rem 1rem; font-size: 0.88rem; color: #166534;">
                Hệ thống sẽ cập nhật tiến độ <strong>100% (phỏng vấn thành công)</strong> và chuyển trạng thái lịch hẹn sang thông báo ngày làm bữa đầu tiên cho người lao động.
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div>
                    <label class="form-label" style="font-weight: 700; font-size: 0.88rem;">Ngày bắt đầu Làm việc *</label>
                    <input type="date" name="start_date" id="modal_start_date" class="form-control" required value="<?= date('Y-m-d', strtotime('+2 days')) ?>">
                </div>
                <div>
                    <label class="form-label" style="font-weight: 700; font-size: 0.88rem;">Giờ có mặt buổi đầu *</label>
                    <input type="time" name="start_time" id="modal_start_time" class="form-control" required value="08:00">
                </div>
            </div>

            <div>
                <label class="form-label" style="font-weight: 700; font-size: 0.88rem;">Địa điểm làm việc / Tiếp đón *</label>
                <input type="text" name="workplace" id="modal_workplace" class="form-control" required placeholder="Địa chỉ chi nhánh hoặc phòng ban tiếp nhận...">
            </div>

            <div>
                <label class="form-label" style="font-weight: 700; font-size: 0.88rem;">Người đón tiếp / Số điện thoại Liên hệ *</label>
                <input type="text" name="contact_person" id="modal_contact_person" class="form-control" required placeholder="Ví dụ: Chị lan (P. Nhân sự) - 0988.xxx.xxx">
            </div>

            <div>
                <label class="form-label" style="font-weight: 700; font-size: 0.88rem; margin-bottom: 0.4rem;">
                    Hồ sơ và trang phục cần chuẩn bị cho buổi đầu:
                </label>
                <div style="display: flex; flex-direction: column; gap: 0.4rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.85rem; font-size: 0.85rem;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                        <input type="checkbox" name="checklist[]" value="Căn cước công dân (CCCD / VNeID) bản gốc và photo" checked style="accent-color: #059669;">
                        <span>Căn cước công dân (CCCD / VNeID) bản gốc và photo</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                        <input type="checkbox" name="checklist[]" value="Hồ sơ cá nhân trên JobLink và giấy khám sức khỏe" checked style="accent-color: #059669;">
                        <span>Hồ sơ cá nhân trên JobLink và giấy khám sức khỏe</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                        <input type="checkbox" name="checklist[]" value="02 ảnh 3x4 làm thẻ nhân viên" checked style="accent-color: #059669;">
                        <span>02 ảnh 3x4 làm thẻ nhân viên</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                        <input type="checkbox" name="checklist[]" value="Thông tin tài khoản ngân hàng chính chủ nhận lương" checked style="accent-color: #059669;">
                        <span>Thông tin tài khoản ngân hàng chính chủ nhận lương</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                        <input type="checkbox" name="checklist[]" value="Trang phục: Quần dài lịch sự, áo sơ mi/áo thun có cổ, giày bít mũi" checked style="accent-color: #059669;">
                        <span>Trang phục: Quần dài lịch sự, áo sơ mi/áo thun có cổ, giày bít mũi</span>
                    </label>
                </div>
            </div>

            <div>
                <label class="form-label" style="font-weight: 700; font-size: 0.88rem;">Ghi chú / dặn dò Thêm (Nếu có):</label>
                <textarea name="notes" id="modal_notes" class="form-control" rows="2" placeholder="Gửi xe ở tầng hầm B1, bấm thang máy lên tầng 3 gặp lễ tân..."></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 0.5rem;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('acceptCandidateModal').style.display='none'">Đóng</button>
                <button type="submit" class="btn btn-success" style="font-weight: 700; background: #059669; border-color: #059669; padding: 0.6rem 1.25rem;">
                    Xác nhận nhận việc và Gửi thông báo
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL KẾT QUẢ PHỎNG VẤN (ĐẬU / TRƯỢT - 2 NÚT NẰM 2 BÊN)                  -->
<!-- ========================================================================= -->
<div id="resultModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #ffffff; border-radius: 16px; max-width: 480px; width: 100%; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.15); overflow: hidden;">
        <!-- Header -->
        <div style="background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%); color: #fff; padding: 1.15rem 1.4rem; display: flex; justify-content: space-between; align-items: center;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <span style="display: flex; align-items: center;"><?= icon('award', '', 20) ?></span>
                <h3 style="margin: 0; font-size: 1.1rem; font-weight: 800; color: #fff;">Kết quả phỏng vấn</h3>
            </div>
            <button type="button" onclick="document.getElementById('resultModal').style.display='none'" style="background: none; border: none; color: #fff; font-size: 1.5rem; cursor: pointer; line-height: 1;">&times;</button>
        </div>

        <!-- Body -->
        <div style="padding: 1.4rem; display: flex; flex-direction: column; gap: 1rem;">
            <div style="text-align: center; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.75rem;">
                <div style="font-size: 1rem; font-weight: 700; color: #1e293b;" id="resultModalCandidateName">Người lao động</div>
                <div style="font-size: 0.85rem; color: #64748b; margin-top: 0.2rem;" id="resultModalJobTitle">Vị trí ứng tuyển</div>
            </div>

            <p style="margin: 0; font-size: 0.88rem; color: #4b5563; text-align: center;">Chọn kết quả phỏng vấn để cập nhật tiến độ cho người lao động:</p>

            <!-- 2 Nút nằm 2 bên (Trái: Đậu / Phải: Trượt) -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem;">
                <!-- Bên trái: ĐẬU -->
                <button id="resultPassBtn" type="button" class="result-choice-card"
                        style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.6rem; padding: 1.25rem 0.75rem; background: #f0fdf4; border: 2px solid #059669; border-radius: 12px; cursor: pointer; text-align: center;">
                    <div style="width: 44px; height: 44px; border-radius: 50%; background: #059669; color: #ffffff; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 6px -1px rgba(5, 150, 105, 0.3);">
                        <?= icon('check_circle', '', 22) ?>
                    </div>
                    <div>
                        <div style="font-size: 1rem; font-weight: 800; color: #065f46;">ĐẠT (ĐẬU)</div>
                        <div style="font-size: 0.76rem; color: #047857; margin-top: 0.2rem; font-weight: 500;">Tiếp nhận và đi làm</div>
                    </div>
                </button>

                <!-- Bên phải: TRƯỢT -->
                <button id="resultFailToggleBtn" type="button" class="result-choice-card"
                        style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.6rem; padding: 1.25rem 0.75rem; background: #fef2f2; border: 2px solid #dc2626; border-radius: 12px; cursor: pointer; text-align: center;">
                    <div style="width: 44px; height: 44px; border-radius: 50%; background: #dc2626; color: #ffffff; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 6px -1px rgba(220, 38, 38, 0.3);">
                        <?= icon('x_circle', '', 22) ?>
                    </div>
                    <div>
                        <div style="font-size: 1rem; font-weight: 800; color: #991b1b;">KHÔNG ĐẠT (TRƯỢT)</div>
                        <div style="font-size: 0.76rem; color: #b91c1c; margin-top: 0.2rem; font-weight: 500;">Từ chối / Hủy lịch</div>
                    </div>
                </button>
            </div>

            <!-- Form xác nhận Không đạt (hiện khi bấm nút Trượt) -->
            <div id="resultFailForm" style="display: none; background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px; padding: 0.85rem; flex-direction: column; gap: 0.65rem;">
                <label style="font-size: 0.82rem; font-weight: 700; color: #991b1b;">Lý do không phù hợp (tùy chọn):</label>
                <textarea id="resultFailReason" rows="2" style="width: 100%; padding: 0.5rem 0.65rem; border: 1px solid #fca5a5; border-radius: 6px; font-size: 0.85rem; resize: vertical; box-sizing: border-box; background: #ffffff;" placeholder="Ví dụ: Chưa đáp ứng yêu cầu kinh nghiệm, kỹ năng phỏng vấn chưa phù hợp..."></textarea>
                <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                    <button id="resultFailCancelBtn" type="button" class="btn btn-outline btn-sm" style="font-size: 0.78rem; padding: 0.3rem 0.65rem;">
                        Hủy
                    </button>
                    <button id="resultFailConfirm" type="button" class="btn btn-danger btn-sm" style="font-size: 0.78rem; padding: 0.3rem 0.75rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.3rem;">
                        <?= icon('check', '', 13) ?> Xác nhận Không đạt
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.getElementById('toggleCreateMeetingBtn');
    const closeBtn = document.getElementById('closeCreateMeetingBtn');
    const cancelBtn = document.getElementById('cancelCreateMeetingBtn');
    const formCard = document.getElementById('createMeetingCard');

    if (toggleBtn && formCard) {
        toggleBtn.addEventListener('click', function() {
            formCard.style.display = (formCard.style.display === 'none') ? 'block' : 'none';
            if (formCard.style.display === 'block') {
                formCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    }
    if (closeBtn && formCard) {
        closeBtn.addEventListener('click', () => formCard.style.display = 'none');
    }
    if (cancelBtn && formCard) {
        cancelBtn.addEventListener('click', () => formCard.style.display = 'none');
    }

    // Xử lý modal phỏng vấn thành công (nhận việc)
    const acceptBtns = document.querySelectorAll('.btn-open-accept-modal');
    const acceptModal = document.getElementById('acceptCandidateModal');
    const acceptForm = document.getElementById('acceptCandidateForm');
    const modalSubtitle = document.getElementById('modalCandidateSubTitle');
    const modalWorkplace = document.getElementById('modal_workplace');

    acceptBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const reqId = this.getAttribute('data-request-id');
            const seekerName = this.getAttribute('data-seeker-name');
            const jobTitle = this.getAttribute('data-job-title');
            const workplace = this.getAttribute('data-workplace');

            acceptForm.action = '<?= url('/employer/applications/accept-onboarding/') ?>' + reqId;
            modalSubtitle.textContent = 'Gửi thông báo trúng tuyển và ngày đi làm cho ' + seekerName + ' (' + jobTitle + ')';
            if (workplace) {
                modalWorkplace.value = workplace;
            }
            acceptModal.style.display = 'flex';
        });
    });

    // Xử lý modal Kết quả phỏng vấn (Đậu / Trượt - 2 Nút 2 Bên)
    const resultModal = document.getElementById('resultModal');
    const resultModalTitle = document.getElementById('resultModalTitle');
    const resultModalCandidateName = document.getElementById('resultModalCandidateName');
    const resultModalJobTitle = document.getElementById('resultModalJobTitle');
    const resultPassBtn = document.getElementById('resultPassBtn');
    const resultFailForm = document.getElementById('resultFailForm');
    const resultFailConfirm = document.getElementById('resultFailConfirm');
    const resultFailCancelBtn = document.getElementById('resultFailCancelBtn');

    let _resultData = {};

    document.querySelectorAll('.btn-open-result-modal').forEach(btn => {
        btn.addEventListener('click', function() {
            _resultData = {
                meetingId: this.getAttribute('data-meeting-id'),
                requestId: this.getAttribute('data-request-id'),
                seekerName: this.getAttribute('data-seeker-name'),
                jobTitle: this.getAttribute('data-job-title'),
                workplace: this.getAttribute('data-workplace'),
            };
            if (resultModalCandidateName) {
                resultModalCandidateName.textContent = _resultData.seekerName;
            }
            if (resultModalJobTitle) {
                resultModalJobTitle.textContent = _resultData.jobTitle ? '(' + _resultData.jobTitle + ')' : '';
            }
            // Reset fail section
            if (resultFailForm) {
                resultFailForm.style.display = 'none';
            }
            const failReasonInput = document.getElementById('resultFailReason');
            if (failReasonInput) {
                failReasonInput.value = '';
            }
            resultModal.style.display = 'flex';
        });
    });

    // Nút đậu → mở acceptCandidateModal (onboarding flow)
    if (resultPassBtn) {
        resultPassBtn.addEventListener('click', function() {
            resultModal.style.display = 'none';
            acceptForm.action = '<?= url('/employer/applications/accept-onboarding/') ?>' + _resultData.requestId;
            modalSubtitle.textContent = 'Gửi thông báo trúng tuyển và ngày đi làm cho ' + _resultData.seekerName + ' (' + _resultData.jobTitle + ')';
            if (_resultData.workplace) {
                modalWorkplace.value = _resultData.workplace;
            }
            acceptModal.style.display = 'flex';
        });
    }

    // Nút trượt → toggle phần lý do và xác nhận
    const resultFailToggleBtn = document.getElementById('resultFailToggleBtn');
    if (resultFailToggleBtn && resultFailForm) {
        resultFailToggleBtn.addEventListener('click', function() {
            resultFailForm.style.display = (resultFailForm.style.display === 'none' || resultFailForm.style.display === '') ? 'flex' : 'none';
        });
    }

    // Hủy bỏ nhập lý do trượt
    if (resultFailCancelBtn && resultFailForm) {
        resultFailCancelBtn.addEventListener('click', function() {
            resultFailForm.style.display = 'none';
        });
    }

    // Submit trượt
    if (resultFailConfirm) {
        resultFailConfirm.addEventListener('click', function() {
            const reason = (document.getElementById('resultFailReason')?.value || '').trim();
            const url = '<?= url('/employer/meetings/update/') ?>' + _resultData.meetingId;
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = url;
            const statusInput = document.createElement('input');
            statusInput.type = 'hidden';
            statusInput.name = 'status';
            statusInput.value = 'cancelled';
            form.appendChild(statusInput);
            if (reason) {
                const reasonInput = document.createElement('input');
                reasonInput.type = 'hidden';
                reasonInput.name = 'reason';
                reasonInput.value = reason;
                form.appendChild(reasonInput);
            }
            document.body.appendChild(form);
            form.submit();
        });
    }

    // Đóng result modal khi click ngoài
    if (resultModal) {
        resultModal.addEventListener('click', function(e) {
            if (e.target === resultModal) resultModal.style.display = 'none';
        });
    }

    // Tìm kiếm, lọc và sắp xếp bảng lịch phỏng vấn
    const emSearchInput = document.getElementById('emSearchInput');
    const emFormatFilter = document.getElementById('emFormatFilter');
    const emStatusFilter = document.getElementById('emStatusFilter');
    const emSortSelect = document.getElementById('emSortSelect');
    const emResetFilterBtn = document.getElementById('emResetFilterBtn');
    const emResultCount = document.getElementById('emResultCount');
    const emTbody = document.getElementById('emMeetingsTbody');
    const emEmptyFilterRow = document.getElementById('emEmptyFilterRow');

    function normalizeVi(str) {
        return (str || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/đ/g, 'd')
            .trim();
    }

    if (emTbody) {
        const allRows = Array.from(emTbody.querySelectorAll('tr.em-meeting-row'));
        const totalRows = allRows.length;

        function applyMeetingFiltersAndSort() {
            const rawQuery = (emSearchInput?.value || '').trim();
            const query = normalizeVi(rawQuery);
            const formatVal = emFormatFilter?.value || 'all';
            const statusVal = emStatusFilter?.value || 'all';
            const sortVal = emSortSelect?.value || 'date_desc';

            const isFiltered = query !== '' || formatVal !== 'all' || statusVal !== 'all';
            const isActive = isFiltered || sortVal !== 'date_desc';

            if (emResetFilterBtn) {
                emResetFilterBtn.style.display = isActive ? 'inline-flex' : 'none';
            }

            const matched = [];
            const hidden = [];

            allRows.forEach(row => {
                const rowSearch = normalizeVi(row.getAttribute('data-search') || '');
                const rowFormat = row.getAttribute('data-format') || '';
                const rowStatus = row.getAttribute('data-status') || '';

                const passSearch = !query || rowSearch.includes(query);
                const passFormat = formatVal === 'all' || rowFormat === formatVal;
                const passStatus = statusVal === 'all' || rowStatus === statusVal;

                row.classList.remove('is-last-visible');
                if (passSearch && passFormat && passStatus) {
                    row.style.display = '';
                    matched.push(row);
                } else {
                    row.style.display = 'none';
                    hidden.push(row);
                }
            });

            matched.sort((a, b) => {
                const dtA = a.getAttribute('data-datetime') || '';
                const dtB = b.getAttribute('data-datetime') || '';
                const nameA = a.getAttribute('data-name') || '';
                const nameB = b.getAttribute('data-name') || '';
                const stA = parseInt(a.getAttribute('data-status-order') || '99', 10);
                const stB = parseInt(b.getAttribute('data-status-order') || '99', 10);
                const idxA = parseInt(a.getAttribute('data-orig-index') || '0', 10);
                const idxB = parseInt(b.getAttribute('data-orig-index') || '0', 10);

                if (sortVal === 'date_asc') {
                    return dtA.localeCompare(dtB) || (idxA - idxB);
                }
                if (sortVal === 'name_asc') {
                    return nameA.localeCompare(nameB, 'vi') || dtB.localeCompare(dtA);
                }
                if (sortVal === 'name_desc') {
                    return nameB.localeCompare(nameA, 'vi') || dtB.localeCompare(dtA);
                }
                if (sortVal === 'status') {
                    return (stA - stB) || dtB.localeCompare(dtA);
                }
                // date_desc (mặc định)
                return dtB.localeCompare(dtA) || (idxA - idxB);
            });

            const frag = document.createDocumentFragment();
            matched.forEach((row, i) => {
                const sttCell = row.querySelector('.em-stt-cell');
                if (sttCell) sttCell.textContent = String(i + 1);
                if (i === matched.length - 1) {
                    row.classList.add('is-last-visible');
                }
                frag.appendChild(row);
            });
            hidden.forEach(row => frag.appendChild(row));
            if (emEmptyFilterRow) {
                emEmptyFilterRow.style.display = (totalRows > 0 && matched.length === 0) ? '' : 'none';
                frag.appendChild(emEmptyFilterRow);
            }
            emTbody.appendChild(frag);

            if (emResultCount) {
                if (isFiltered) {
                    emResultCount.textContent = matched.length + '/' + totalRows + ' lịch';
                    emResultCount.style.display = 'inline';
                } else {
                    emResultCount.style.display = 'none';
                }
            }
        }

        if (emSearchInput) emSearchInput.addEventListener('input', applyMeetingFiltersAndSort);
        if (emFormatFilter) emFormatFilter.addEventListener('change', applyMeetingFiltersAndSort);
        if (emStatusFilter) emStatusFilter.addEventListener('change', applyMeetingFiltersAndSort);
        if (emSortSelect) emSortSelect.addEventListener('change', applyMeetingFiltersAndSort);
        if (emResetFilterBtn) {
            emResetFilterBtn.addEventListener('click', function() {
                if (emSearchInput) emSearchInput.value = '';
                if (emFormatFilter) emFormatFilter.value = 'all';
                if (emStatusFilter) emStatusFilter.value = 'all';
                if (emSortSelect) emSortSelect.value = 'date_desc';
                applyMeetingFiltersAndSort();
            });
        }
    }

    // Đồng bộ vị trí top của tiêu đề bảng sticky khớp sát mép dưới thanh tiêu đề trang
    const meetingsCard = document.getElementById('employerMeetingsCard');
    function syncMeetingsTableStickyOffset() {
        if (!meetingsCard) return;
        const pageHeader = document.querySelector('.workspace-page-sticky-header, .workspace-zone-header');
        if (!pageHeader) {
            meetingsCard.style.setProperty('--em-sticky-top', '0px');
            return;
        }
        const computedTop = parseFloat(window.getComputedStyle(pageHeader).top) || 0;
        const offset = Math.max(0, Math.round(computedTop + pageHeader.getBoundingClientRect().height) - 1);
        meetingsCard.style.setProperty('--em-sticky-top', offset + 'px');
    }

    syncMeetingsTableStickyOffset();
    requestAnimationFrame(syncMeetingsTableStickyOffset);
    setTimeout(syncMeetingsTableStickyOffset, 150);
    window.addEventListener('resize', syncMeetingsTableStickyOffset);
    window.addEventListener('load', syncMeetingsTableStickyOffset);
});
</script>
<script src="<?= asset('js/meetings/meetings.js?v=' . (file_exists(__DIR__ . '/../../js/meetings/meetings.js') ? filemtime(__DIR__ . '/../../js/meetings/meetings.js') : time())) ?>"></script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/user_layout.php';
?>
