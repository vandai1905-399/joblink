<?php
ob_start();

if (!isset($employer) && isset($_SESSION['user']['account_id'])) {
    $employer = UserEmployer::findByAccountId($_SESSION['user']['account_id']);
}
$branches = !empty($employer['branches']) ? json_decode($employer['branches'], true) : [];
if (!is_array($branches)) $branches = [];
$workShifts = !empty($employer['work_shifts']) ? json_decode($employer['work_shifts'], true) : [];
if (!is_array($workShifts)) $workShifts = [];

if (!function_exists('parseJobShiftHours')) {
    function parseJobShiftHours($str) {
        $start = ''; $end = ''; $name = '';
        $str = trim((string)$str);
        if (preg_match('/^(.*?)\((.*?)\)$/u', $str, $m)) {
            $name = trim($m[1]);
            $timePart = trim($m[2]);
        } else {
            $name = '';
            $timePart = $str;
        }
        if (preg_match('/^[\d\s:hH\-–\.\/]+$/u', $name)) {
            $name = '';
        }
        if (preg_match_all('/(\d{1,2})(?:[h:H:](\d{1,2})?)?/u', $timePart, $matches, PREG_SET_ORDER)) {
            if (isset($matches[0])) {
                $h = str_pad($matches[0][1], 2, '0', STR_PAD_LEFT);
                $m = !empty($matches[0][2]) ? str_pad($matches[0][2], 2, '0', STR_PAD_LEFT) : '00';
                $start = "$h:$m";
            }
            if (isset($matches[1])) {
                $h = str_pad($matches[1][1], 2, '0', STR_PAD_LEFT);
                $m = !empty($matches[1][2]) ? str_pad($matches[1][2], 2, '0', STR_PAD_LEFT) : '00';
                $end = "$h:$m";
            }
        }
        return [
            'name' => $name,
            'start' => !empty($start) ? $start : '08:00',
            'end' => !empty($end) ? $end : '17:00'
        ];
    }
}

$formatShiftDisplayName = function ($name) {
    $name = trim((string)$name);
    if ($name === '') return '';
    return mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($name, 1, null, 'UTF-8');
};

$currentShiftParsed = parseJobShiftHours($job['work_shift'] ?? '');

$isNoAgeLimit = (isset($job) && empty($job['min_age']) && empty($job['max_age']));
$currentGenderReq = $job['gender_requirement'] ?? 'all';
$currentEduLevel = $job['education_level'] ?? 'none';
$currentExpReq = $job['experience_required'] ?? 'none';
$currentOtherReq = [];
if (!empty($job['other_requirements'])) {
    if (is_array($job['other_requirements'])) {
        $currentOtherReq = $job['other_requirements'];
    } else {
        $decoded = json_decode($job['other_requirements'], true);
        $currentOtherReq = is_array($decoded) ? $decoded : explode(',', $job['other_requirements']);
    }
}
$currentOtherReq = array_map('trim', $currentOtherReq);

$currentMatchingCriteria = [];
if (!empty($job['matching_criteria'])) {
    if (is_array($job['matching_criteria'])) {
        $currentMatchingCriteria = $job['matching_criteria'];
    } else {
        $decoded = json_decode($job['matching_criteria'], true);
        $currentMatchingCriteria = is_array($decoded) ? $decoded : [];
    }
}
$currentPriorityFocus = $currentMatchingCriteria['priority_focus'] ?? 'auto';
$isStrictGender = !empty($currentMatchingCriteria['strict_gender']);
$isStrictAge = !empty($currentMatchingCriteria['strict_age']);
$isStrictEdu = !empty($currentMatchingCriteria['strict_education']);
$isStrictExp = !empty($currentMatchingCriteria['strict_experience']);
$customMatchingNotes = $currentMatchingCriteria['custom_notes'] ?? '';
?>

<style>
    .job-form-shell {
        width: 100%;
        max-width: 1320px;
        margin: 0 auto;
        padding-bottom: 0.75rem;
    }

    .job-form-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.75rem;
        margin-bottom: 0.85rem;
    }

    .job-form-header h1 {
        font-size: 1.45rem;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        line-height: 1.25;
    }

    .job-form-header p {
        color: #64748b;
        font-size: 0.88rem;
        margin: 0.2rem 0 0;
    }

    .job-form-tabs-bar {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.35rem;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        margin-bottom: 0.95rem;
        overflow-x: auto;
    }

    .job-form-tab-btn {
        flex: 1;
        min-width: 185px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        padding: 0.58rem 0.9rem;
        border-radius: 8px;
        border: 1px solid transparent;
        background: transparent;
        color: #475569;
        font-size: 0.85rem;
        font-weight: 700;
        font-family: inherit;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
    }

    .job-form-tab-btn:hover {
        color: #0f766e;
        background: rgba(255, 255, 255, 0.7);
    }

    .job-form-tab-btn.active {
        background: #ffffff;
        color: #0d9488;
        border-color: #ccfbf1;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.06);
    }

    .job-tab-step-num {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.74rem;
        font-weight: 800;
        background: #cbd5e1;
        color: #ffffff;
        flex-shrink: 0;
    }

    .job-form-tab-btn.active .job-tab-step-num {
        background: #0d9488;
    }

    .job-form-tab-panel[hidden] {
        display: none !important;
    }

    .job-form-two-col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
        align-items: stretch;
    }

    .job-form-two-col.schedule-cols {
        grid-template-columns: 0.95fr 1.15fr;
    }

    @media (max-width: 1024px) {
        .job-form-two-col,
        .job-form-two-col.schedule-cols {
            grid-template-columns: 1fr;
        }
    }

    .form-box-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 1.05rem 1.2rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        display: flex;
        flex-direction: column;
    }

    .form-box-title {
        font-weight: 700;
        color: #0f172a;
        font-size: 0.95rem;
        margin-bottom: 0.8rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.45rem;
        border-bottom: 1px solid #f1f5f9;
        padding-bottom: 0.55rem;
    }

    .form-box-title-left {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
    }

    .job-compact-group {
        margin-bottom: 0.78rem;
    }

    .job-compact-group:last-child {
        margin-bottom: 0;
    }

    .job-compact-group .form-label {
        font-size: 0.83rem;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 0.3rem;
        display: block;
    }

    .job-three-row {
        display: grid;
        grid-template-columns: 1.35fr 0.7fr 1fr;
        gap: 0.65rem;
        margin-bottom: 0.78rem;
    }

    @media (max-width: 720px) {
        .job-three-row {
            grid-template-columns: 1fr;
        }
    }

    .job-form-footer-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.75rem;
        margin-top: 0.95rem;
        padding: 0.75rem 1rem;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
    }

    /* Full-time 7-Day và Perk checkbox styling */
    .btn-ft-day {
        padding: 0.5rem 0.2rem;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.15rem;
        cursor: pointer;
        transition: all 0.15s ease;
        user-select: none;
        font-family: inherit;
    }

    .btn-ft-day:hover {
        border-color: #0d9488;
        background: #f0fdfa;
        color: #0d9488;
    }

    .btn-ft-day.active {
        background: #0d9488;
        border-color: #0d9488;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(13, 148, 136, 0.22);
    }

    .btn-ft-day .ft-day-title {
        font-weight: 700;
        font-size: 0.82rem;
    }

    .btn-ft-day .ft-day-sub {
        font-size: 0.68rem;
        color: #64748b;
    }

    .btn-ft-day.active .ft-day-title {
        color: #ffffff;
    }

    .btn-ft-day.active .ft-day-sub {
        color: #ccfbf1;
        font-weight: 600;
    }

    .ft-perk-card {
        display: flex;
        align-items: flex-start;
        gap: 0.5rem;
        padding: 0.5rem 0.65rem;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        cursor: pointer;
        transition: all 0.15s ease;
        user-select: none;
        margin-bottom: 0;
    }

    .ft-perk-card:hover,
    .ft-perk-card.active {
        border-color: #0d9488;
        background: #f0fdfa;
    }

    .ft-perk-card input[type="checkbox"] {
        accent-color: #0d9488;
        width: 15px;
        height: 15px;
        margin-top: 2px;
        cursor: pointer;
    }

    .ft-perk-icon {
        display: inline-flex;
        align-items: center;
        color: #0d9488;
        margin-right: 0.2rem;
    }

    .ft-perk-card:not(.active) .ft-perk-icon {
        color: #64748b;
    }

    .req-trait-card {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.48rem 0.65rem;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        cursor: pointer;
        transition: all 0.15s ease;
        user-select: none;
        margin-bottom: 0;
    }

    .req-trait-card:hover,
    .req-trait-card.active {
        border-color: #0d9488;
        background: #f0fdfa;
    }

    .req-trait-card input[type="checkbox"] {
        accent-color: #0d9488;
        width: 15px;
        height: 15px;
        cursor: pointer;
        flex-shrink: 0;
    }

    .req-trait-icon {
        display: inline-flex;
        align-items: center;
        color: #0d9488;
    }

    .req-trait-card:not(.active) .req-trait-icon {
        color: #64748b;
    }

    .gender-pill-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.35rem;
        padding: 0.48rem 0.5rem;
        border-radius: 8px;
        border: 1.5px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        cursor: pointer;
        font-size: 0.82rem;
        font-weight: 700;
        font-family: inherit;
        transition: all 0.15s ease;
        user-select: none;
    }

    .gender-pill-btn:hover {
        border-color: #99f6e4;
        background: #f8fafc;
    }

    .gender-pill-btn.active {
        border-color: #0d9488 !important;
        background: #f0fdfa !important;
        color: #0d9488 !important;
    }

    .btn-age-preset {
        padding: 3px 8px;
        font-size: 0.73rem;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        cursor: pointer;
        font-weight: 600;
        font-family: inherit;
        transition: all 0.15s ease;
    }

    .btn-age-preset:hover {
        border-color: #94a3b8;
        background: #e2e8f0;
    }

    .btn-age-preset.active {
        border-color: #0d9488 !important;
        background: #0d9488 !important;
        color: #ffffff !important;
        font-weight: 700 !important;
    }

    /* Gợi ý mức lương gọn 1 hàng */
    .salary-presets-row {
        margin-top: 0.45rem;
        display: flex;
        align-items: center;
        gap: 0.35rem;
        flex-wrap: wrap;
    }

    .btn-preset-salary {
        padding: 3px 9px;
        font-size: 0.73rem;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        font-weight: 600;
        font-family: inherit;
        cursor: pointer;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        white-space: nowrap;
        height: 26px;
    }

    .btn-preset-salary:hover {
        background: #e2e8f0;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .btn-preset-salary.recommended {
        background: #f0fdfa;
        border-color: #5eead4;
        color: #0f766e;
        font-weight: 700;
    }

    .btn-preset-salary.recommended:hover {
        background: #ccfbf1;
        border-color: #0d9488;
    }

    /* Tooltip nổi giải trình ngắn gọn nguồn gốc mức lương gợi ý */
    .salary-source-tooltip {
        position: fixed;
        z-index: 99999;
        width: 340px;
        max-width: calc(100vw - 24px);
        background: #0f172a;
        color: #f8fafc;
        border: 1px solid rgba(148, 163, 184, 0.25);
        border-radius: 10px;
        padding: 0.65rem 0.8rem;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.26);
        pointer-events: none;
        opacity: 0;
        transform: translateY(4px);
        transition: opacity 0.14s ease, transform 0.14s ease;
        font-size: 0.75rem;
        line-height: 1.45;
    }
    .salary-source-tooltip.is-visible {
        opacity: 1;
        transform: translateY(0);
    }
    .sst-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.3rem 0.5rem;
        margin-bottom: 0.42rem;
        padding-bottom: 0.36rem;
        border-bottom: 1px solid rgba(148, 163, 184, 0.18);
    }
    .sst-title {
        font-weight: 800;
        font-size: 0.78rem;
        color: #ffffff;
        white-space: nowrap;
    }
    .sst-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.1rem 0.45rem;
        border-radius: 999px;
        font-size: 0.67rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .sst-badge-db {
        background: rgba(16, 185, 129, 0.18);
        color: #6ee7b7;
        border: 1px solid rgba(52, 211, 153, 0.32);
    }
    .sst-badge-cat {
        background: rgba(56, 189, 248, 0.18);
        color: #7dd3fc;
        border: 1px solid rgba(56, 189, 248, 0.32);
    }
    .sst-badge-def {
        background: rgba(251, 191, 36, 0.18);
        color: #fcd34d;
        border: 1px solid rgba(251, 191, 36, 0.32);
    }
    .sst-headline {
        color: #e2e8f0;
        margin-bottom: 0.36rem;
    }
    .sst-headline:last-child {
        margin-bottom: 0;
    }
    .sst-ref-job {
        background: rgba(30, 41, 59, 0.9);
        border: 1px solid rgba(148, 163, 184, 0.2);
        border-left: 3px solid #2dd4bf;
        border-radius: 6px;
        padding: 0.38rem 0.52rem;
        margin-bottom: 0.38rem;
    }
    .sst-ref-job:last-child {
        margin-bottom: 0;
    }
    .sst-ref-job-title {
        font-weight: 700;
        color: #5eead4;
        font-size: 0.74rem;
    }
    .sst-ref-job-meta {
        color: #cbd5e1;
        font-size: 0.71rem;
        margin-top: 0.1rem;
    }
    .sst-calc {
        color: #cbd5e1;
        font-size: 0.72rem;
        padding-top: 0.32rem;
        border-top: 1px dashed rgba(148, 163, 184, 0.2);
    }

    .btn-dyn-zero {
        padding: 2px 8px;
        font-size: 0.74rem;
        border-radius: 6px;
        border: 1px solid #7dd3fc;
        background: #f0f9ff;
        color: #0369a1;
        font-weight: 700;
        font-family: inherit;
        cursor: pointer;
        height: 24px;
        display: inline-flex;
        align-items: center;
    }

    .btn-dyn-zero:hover {
        background: #e0f2fe;
        border-color: #0284c7;
    }

    .btn-salary-view-similar {
        padding: 3px 9px;
        font-size: 0.73rem;
        border-radius: 6px;
        border: 1px solid #7dd3fc;
        background: #f0f9ff;
        color: #0369a1;
        font-weight: 700;
        font-family: inherit;
        cursor: pointer;
        height: 26px;
        display: inline-flex;
        align-items: center;
    }

    .btn-salary-view-similar:hover {
        background: #e0f2fe;
        border-color: #0284c7;
    }

    .btn-salary-action {
        padding: 3px 9px;
        font-size: 0.73rem;
        border-radius: 6px;
        border: 1px solid #fecaca;
        background: #fef2f2;
        color: #dc2626;
        font-weight: 700;
        font-family: inherit;
        cursor: pointer;
        height: 26px;
        display: inline-flex;
        align-items: center;
    }

    .btn-salary-action:hover {
        background: #fee2e2;
        border-color: #f87171;
    }

    /* Part-time và Temporary calendar widget */
    #joblink_calendar_widget {
        user-select: none;
    }
    .cal-day-cell {
        display: flex;
        align-items: center;
        justify-content: center;
        height: 36px;
    }
    .cal-day-circle {
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        cursor: pointer;
        font-size: 0.85rem;
        user-select: none;
        transition: all 0.15s ease;
        font-weight: 500;
    }
    .cal-day-circle.adjacent-month {
        color: #94a3b8;
        font-weight: 400;
    }
    .cal-day-circle.current-month {
        color: #0f172a;
    }
    .cal-day-circle:hover {
        background: #f0fdfa;
        color: #0d9488;
    }
    .cal-day-circle.is-today:not(.selected) {
        border: 1.5px solid #0d9488;
        color: #0d9488;
        font-weight: 700;
    }
    .cal-day-circle.selected {
        background: #0d9488 !important;
        color: #ffffff !important;
        font-weight: 700;
        box-shadow: 0 2px 6px rgba(13, 148, 136, 0.35);
    }
    .cal-chip-item {
        font-size: 0.74rem;
        padding: 0.15rem 0.5rem;
        border-radius: 12px;
        background: #f0fdfa;
        color: #0f766e;
        border: 1px solid #99f6e4;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
    }
    .cal-chip-remove {
        cursor: pointer;
        font-weight: 700;
        color: #0d9488;
    }
    .cal-chip-remove:hover {
        color: #b91c1c;
    }
    #btn_cal_prev_month:hover, #btn_cal_next_month:hover {
        background: #f0fdfa !important;
        color: #0d9488 !important;
    }
</style>

<div class="job-form-shell">
    <!-- Header trang gọn gàng -->
    <div class="job-form-header">
        <div>
            <h1 style="margin: 0;"><?= isset($job) ? 'Chỉnh sửa tin tuyển dụng' : 'Đăng tin tuyển dụng mới' ?></h1>
        </div>
        <div style="display: flex; gap: 0.6rem; align-items: center;">
            <a href="<?= url('/employer/jobs') ?>" class="btn btn-outline btn-sm" style="padding: 0.52rem 1.05rem; font-size: 0.86rem;">Hủy bỏ</a>
            <button type="submit" form="jobPostForm" class="btn btn-primary btn-sm" style="padding: 0.52rem 1.25rem; font-size: 0.86rem; font-weight: 700;">
                <?= isset($job) ? 'Lưu thay đổi' : 'Đăng tin tuyển dụng' ?>
            </button>
        </div>
    </div>

    <!-- Thanh Tab ngang giúp gọn màn hình, không dồn nhiều thông tin cùng lúc -->
    <div class="job-form-tabs-bar" role="tablist" aria-label="Các phần thông tin tin tuyển dụng">
        <button type="button" id="job-tab-btn-basic" class="job-form-tab-btn active" data-job-tab="basic" role="tab" aria-selected="true" aria-controls="job-tab-panel-basic">
            <span class="job-tab-step-num">1</span>
            <span>Thông tin cơ bản &amp; Mô tả</span>
        </button>
        <button type="button" id="job-tab-btn-schedule" class="job-form-tab-btn" data-job-tab="schedule" role="tab" aria-selected="false" aria-controls="job-tab-panel-schedule">
            <span class="job-tab-step-num">2</span>
            <span>Ca làm &amp; Lịch làm việc</span>
        </button>
        <button type="button" id="job-tab-btn-criteria" class="job-form-tab-btn" data-job-tab="criteria" role="tab" aria-selected="false" aria-controls="job-tab-panel-criteria">
            <span class="job-tab-step-num">3</span>
            <span>Tiêu chuẩn ứng viên &amp; AI</span>
        </button>
    </div>

    <form action="<?= isset($job) ? url('/employer/jobs/update/' . $job['job_post_id']) : url('/employer/jobs/store') ?>" method="POST" id="jobPostForm" novalidate>

        <!-- =============================================================== -->
        <!-- TAB 1: THÔNG TIN CƠ BẢN, THU NHẬP, ĐỊA ĐIỂM VÀ MÔ TẢ YÊU CẦU    -->
        <!-- =============================================================== -->
        <div id="job-tab-panel-basic" class="job-form-tab-panel" role="tabpanel" aria-labelledby="job-tab-btn-basic">
            <div class="job-form-two-col">
                <!-- Cột trái: Vị trí & Thu nhập -->
                <div class="form-box-card">
                    <div class="form-box-title">
                        <span class="form-box-title-left"><?= icon('briefcase', '', 16) ?> <span>Thông tin vị trí và thu nhập</span></span>
                    </div>

                    <div class="job-compact-group">
                        <label class="form-label" for="job_title_input">Chức danh công việc *</label>
                        <input type="text" name="job_title" id="job_title_input" value="<?= htmlspecialchars($job['job_title'] ?? '') ?>" class="form-control" required placeholder="VD: Nhân viên pha chế / Chuyên viên kỹ thuật">
                    </div>

                    <div class="job-three-row">
                        <div class="job-compact-group" style="margin-bottom: 0;">
                            <label class="form-label" for="employment_type_select">Hình thức làm việc *</label>
                            <select name="employment_type" id="employment_type_select" class="form-control" required>
                                <option value="full_time" <?= ($job['employment_type'] ?? '') === 'full_time' ? 'selected' : '' ?>>Toàn thời gian (Full-time)</option>
                                <option value="part_time" <?= ($job['employment_type'] ?? '') === 'part_time' ? 'selected' : '' ?>>Bán thời gian (Part-time)</option>
                                <option value="temporary" <?= ($job['employment_type'] ?? '') === 'temporary' ? 'selected' : '' ?>>Thời vụ (Temporary)</option>
                            </select>
                        </div>
                        <div class="job-compact-group" style="margin-bottom: 0;">
                            <label class="form-label" for="number_of_positions_input">Số lượng</label>
                            <input type="number" name="number_of_positions" id="number_of_positions_input" value="<?= htmlspecialchars($job['number_of_positions'] ?? 1) ?>" class="form-control" min="1">
                        </div>
                        <div class="job-compact-group" style="margin-bottom: 0;">
                            <label class="form-label" for="application_deadline_input">Hạn nộp hồ sơ *</label>
                            <input type="date" name="application_deadline" id="application_deadline_input" value="<?= htmlspecialchars($job['application_deadline'] ?? date('Y-m-d', strtotime('+30 days'))) ?>" class="form-control" required>
                        </div>
                    </div>

                    <div class="job-compact-group" style="margin-bottom: 0;">
                        <label class="form-label" id="salary_label" for="salary_input">Mức lương (VNĐ / 1 tháng) *</label>
                        <div style="display: flex; align-items: stretch;">
                            <input type="text" inputmode="numeric" name="salary_amount" id="salary_input"
                                   value="<?= !empty($job['salary_amount']) ? number_format((float)$job['salary_amount'], 0, ',', '.') : '' ?>"
                                   class="form-control" required placeholder="VD: 15.000.000"
                                   style="border-top-right-radius: 0; border-bottom-right-radius: 0; font-weight: 700; font-size: 0.98rem; color: #0f172a;">
                            <span id="salary_addon" style="background: #f1f5f9; border: 1px solid #cbd5e1; border-left: none; padding: 0.5rem 0.85rem; display: inline-flex; align-items: center; font-weight: 700; color: #0d9488; font-size: 0.84rem; border-top-right-radius: 8px; border-bottom-right-radius: 8px; white-space: nowrap; user-select: none;">
                                VNĐ / 1 tháng
                            </span>
                        </div>

                        <div id="salary_quick_wrapper" class="salary-presets-row">
                            <span style="font-size: 0.74rem; color: #64748b; font-weight: 600; display: inline-flex; align-items: center; gap: 0.2rem;">
                                <?= icon('sparkle', '', 12) ?> Gợi ý:
                            </span>
                            <div id="preset_buttons" style="display: inline-flex; gap: 0.35rem; align-items: center; flex-wrap: wrap;"></div>
                            <button type="button" id="btn_view_similar_jobs" class="btn-salary-view-similar" style="display: none;" title="Xem các tin có tiêu chí tương tự">
                                Xem thêm
                            </button>
                            <button type="button" id="btn_clear_salary" class="btn-salary-action" title="Xóa ô nhập mức lương">
                                Xóa
                            </button>
                        </div>

                        <div id="dynamic_zero_box" style="display: none; margin-top: 0.35rem; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                            <span style="font-size: 0.73rem; color: #475569; font-weight: 700;">Nhập nhanh:</span>
                            <div id="dynamic_zero_suggestions" style="display: inline-flex; gap: 0.3rem; flex-wrap: wrap;"></div>
                        </div>
                    </div>
                </div>

                <!-- Cột phải: Địa điểm & Yêu cầu mô tả -->
                <div class="form-box-card">
                    <div class="form-box-title">
                        <span class="form-box-title-left"><?= icon('building', '', 16) ?> <span>Địa điểm, yêu cầu và đãi ngộ</span></span>
                    </div>

                    <div class="job-compact-group">
                        <label class="form-label" for="workplace_select">Địa chỉ / cơ sở làm việc *</label>
                        <select id="workplace_select" class="form-control" style="margin-bottom: 0.45rem; background: #fff; font-weight: 600; color: #0f172a;">
                            <?php if (!empty($employer['address'])): ?>
                                <option value="<?= htmlspecialchars($employer['address']) ?>" data-map-url="<?= htmlspecialchars($employer['map_url'] ?? '') ?>" <?= (!isset($job) || ($job['workplace_address'] ?? '') === $employer['address']) ? 'selected' : '' ?>>
                                    [Trụ sở chính]: <?= htmlspecialchars($employer['address']) ?>
                                </option>
                            <?php endif; ?>
                            <?php foreach ($branches as $idx => $br): ?>
                                <?php if (!empty($br['address'])): ?>
                                    <option value="<?= htmlspecialchars($br['address']) ?>" data-map-url="<?= htmlspecialchars($br['map_url'] ?? '') ?>" <?= (isset($job) && ($job['workplace_address'] ?? '') === $br['address']) ? 'selected' : '' ?>>
                                        [<?= htmlspecialchars($br['name'] ?? ('Cơ sở ' . ($idx + 1))) ?>]: <?= htmlspecialchars($br['address']) ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <option value="custom" data-map-url="" <?= (isset($job) && !empty($job['workplace_address']) && ($job['workplace_address'] !== ($employer['address'] ?? '')) && !in_array($job['workplace_address'], array_column($branches, 'address'))) ? 'selected' : '' ?>>
                                Tự nhập địa chỉ khác...
                            </option>
                        </select>

                        <div style="display: flex; align-items: center; gap: 0.45rem;">
                            <input type="text" name="workplace_address" id="workplace_address_input" value="<?= htmlspecialchars($job['workplace_address'] ?? ($employer['address'] ?? '')) ?>" class="form-control" required placeholder="Địa chỉ chi nhánh hoặc cơ sở làm việc">
                            <?php
                                $initialMapUrl = !empty($job['workplace_map_url']) ? $job['workplace_map_url'] : (!empty($employer['map_url']) ? $employer['map_url'] : getGoogleMapsUrl($job['workplace_address'] ?? ($employer['address'] ?? '')));
                            ?>
                            <a id="btn_preview_map" href="<?= htmlspecialchars($initialMapUrl) ?>" target="_blank" class="btn btn-primary btn-sm" style="white-space: nowrap; display: inline-flex; align-items: center; gap: 0.3rem;" title="Xem vị trí trên Google Maps">
                                <?= icon('location', '', 14) ?> <span>Mở bản đồ</span>
                            </a>
                        </div>

                        <div id="custom_map_url_box" style="margin-top: 0.45rem; <?= (isset($job) && !empty($job['workplace_map_url']) && !in_array($job['workplace_address'], array_merge([$employer['address'] ?? ''], array_column($branches, 'address')))) ? 'display:block;' : 'display:none;' ?>">
                            <input type="url" name="workplace_map_url" id="workplace_map_url_input" value="<?= htmlspecialchars($job['workplace_map_url'] ?? ($employer['map_url'] ?? '')) ?>" class="form-control" placeholder="Dán link Google Maps vị trí làm việc (nếu có)" style="font-size: 0.84rem;">
                        </div>
                    </div>

                    <div class="job-compact-group">
                        <label class="form-label" for="job_requirements_input">Yêu cầu công việc và kỹ năng *</label>
                        <textarea name="job_requirements" id="job_requirements_input" class="form-control" rows="3" required placeholder="Mô tả trách nhiệm chính, kỹ năng chuyên môn hoặc yêu cầu tác phong..."><?= htmlspecialchars($job['job_requirements'] ?? '') ?></textarea>
                    </div>

                    <div class="job-compact-group" style="margin-bottom: 0;">
                        <label class="form-label" for="additional_requirements_input">Quyền lợi và yêu cầu bổ sung</label>
                        <textarea name="additional_requirements" id="additional_requirements_input" class="form-control" rows="2" placeholder="Ăn ca, phụ cấp, thưởng KPI, hỗ trợ chỗ ở..."><?= htmlspecialchars($job['additional_requirements'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <div class="job-form-footer-bar">
                <span style="font-size: 0.8rem; color: #64748b;">Bước 1/3 · Bạn có thể chuyển sang bước 2 để chỉnh ca làm &amp; lịch làm việc hoặc đăng tin ngay nếu dùng giờ hành chính mặc định.</span>
                <button type="button" class="btn btn-outline btn-sm js-job-tab-jump" data-target-tab="schedule" style="font-weight: 700;">
                    Tiếp theo: Ca làm &amp; Lịch làm việc →
                </button>
            </div>
        </div>

        <!-- =============================================================== -->
        <!-- TAB 2: CA LÀM VIỆC VÀ LỊCH LÀM VIỆC                             -->
        <!-- =============================================================== -->
        <div id="job-tab-panel-schedule" class="job-form-tab-panel" role="tabpanel" aria-labelledby="job-tab-btn-schedule" hidden>
            <div class="job-form-two-col schedule-cols">
                <!-- Cột trái: Ca làm việc -->
                <div class="form-box-card">
                    <div class="form-box-title">
                        <span class="form-box-title-left"><?= icon('clock', '', 16) ?> <span>Ca làm việc trong ngày *</span></span>
                        <div style="display: flex; gap: 0.45rem; align-items: center;">
                            <button type="button" id="btn_open_modal_shift" class="btn btn-primary btn-sm" style="font-size: 0.74rem; padding: 0.25rem 0.6rem; min-height: 28px;">
                                <?= icon('plus', '', 11) ?> <span>Thêm ca mới</span>
                            </button>
                            <a href="<?= url('/employer/company-profile') ?>#work_shifts_section" class="workspace-nav-link" data-title="Thông tin doanh nghiệp" style="font-size: 0.76rem; color: #0284c7; font-weight: 600; text-decoration: none;">
                                Cài đặt mẫu ca
                            </a>
                        </div>
                    </div>

                    <div class="job-compact-group">
                        <select id="work_shift_select" class="form-control" style="margin-bottom: 0.45rem; background: #fff; font-size: 0.86rem; font-weight: 600; color: #0f172a;">
                            <option value="">-- Chọn ca làm việc từ danh sách mẫu --</option>
                            <?php foreach ($workShifts as $s):
                                $dispShiftName = $formatShiftDisplayName($s['name'] ?? '');
                                $valStr = trim(($s['name'] ?? '') . (!empty($s['time']) ? ' (' . $s['time'] . ')' : ''));
                                $descStr = !empty($s['description']) ? ' - ' . $s['description'] : '';
                                $isSelected = (isset($job['work_shift']) && $job['work_shift'] === $valStr);
                            ?>
                                <option value="<?= htmlspecialchars($valStr) ?>"
                                        data-name="<?= htmlspecialchars($s['name'] ?? '') ?>"
                                        data-time="<?= htmlspecialchars($s['time'] ?? '') ?>"
                                        data-desc="<?= htmlspecialchars($s['description'] ?? '') ?>"
                                        <?= $isSelected ? 'selected' : '' ?>>
                                    [<?= htmlspecialchars($dispShiftName) ?>]: <?= htmlspecialchars($s['time'] ?? '') ?><?= htmlspecialchars($descStr) ?>
                                </option>
                            <?php endforeach; ?>
                            <option value="__custom__" <?= (isset($job['work_shift']) && !empty($job['work_shift']) && !in_array($job['work_shift'], array_map(function($s) { return trim(($s['name'] ?? '') . (!empty($s['time']) ? ' (' . $s['time'] . ')' : '')); }, $workShifts))) ? 'selected' : '' ?>>
                                Tự nhập ca làm việc khác...
                            </option>
                        </select>

                        <div id="quick_shifts_pills" style="display: flex; flex-wrap: wrap; gap: 0.35rem; margin-bottom: 0.65rem;">
                            <?php if (!empty($workShifts)): ?>
                                <?php foreach ($workShifts as $s):
                                    $dispShiftName = $formatShiftDisplayName($s['name'] ?? '');
                                    $valStr = trim(($s['name'] ?? '') . (!empty($s['time']) ? ' (' . $s['time'] . ')' : ''));
                                    $isActive = (isset($job['work_shift']) && $job['work_shift'] === $valStr);
                                ?>
                                    <button type="button" class="shift-pill-btn <?= $isActive ? 'active' : '' ?>"
                                            data-val="<?= htmlspecialchars($valStr) ?>"
                                            data-name="<?= htmlspecialchars($s['name'] ?? '') ?>"
                                            data-time="<?= htmlspecialchars($s['time'] ?? '') ?>"
                                            style="border: 1px solid <?= $isActive ? '#0d9488' : '#cbd5e1' ?>; background: <?= $isActive ? '#0d9488' : '#f8fafc' ?>; color: <?= $isActive ? '#ffffff' : '#334155' ?>; padding: 0.25rem 0.6rem; border-radius: 16px; font-size: 0.77rem; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 0.3rem; font-family: inherit;">
                                        <?= icon('clock', '', 11) ?>
                                        <span><?= htmlspecialchars($dispShiftName) ?><?= !empty($s['time']) ? ' (' . htmlspecialchars($s['time']) . ')' : '' ?></span>
                                    </button>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div id="no_shifts_hint" style="font-size: 0.78rem; color: #94a3b8; font-style: italic;">
                                    (Chưa có ca mẫu. Bấm "+ Thêm ca mới" để lưu nhanh)
                                </div>
                            <?php endif; ?>
                        </div>

                        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.85rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.55rem;">
                                <span style="font-weight: 700; color: #0f172a; font-size: 0.83rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                                    <?= icon('clock', '', 14) ?> Khung giờ làm việc trong ngày *
                                </span>
                                <span style="font-size: 0.71rem; color: #0f766e; font-weight: 700; background: #f0fdfa; padding: 2px 7px; border-radius: 10px; border: 1px solid #99f6e4;">Định dạng 24h (Giờ:Phút)</span>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr auto 1fr; gap: 0.65rem; align-items: center;">
                                <div>
                                    <label for="shift_start_time" style="display: block; font-size: 0.74rem; color: #475569; font-weight: 600; margin-bottom: 0.2rem;">
                                        Từ giờ (Bắt đầu):
                                    </label>
                                    <input type="time" name="shift_start_time" id="shift_start_time"
                                           value="<?= htmlspecialchars($currentShiftParsed['start']) ?>"
                                           class="form-control" required
                                           style="font-size: 0.94rem; font-weight: 700; color: #0f172a; text-align: center; background: #ffffff; cursor: pointer;">
                                </div>
                                <div style="padding-top: 1.1rem; font-weight: 700; color: #64748b; font-size: 0.86rem; text-align: center;">đến</div>
                                <div>
                                    <label for="shift_end_time" style="display: block; font-size: 0.74rem; color: #475569; font-weight: 600; margin-bottom: 0.2rem;">
                                        Đến giờ (Kết thúc):
                                    </label>
                                    <input type="time" name="shift_end_time" id="shift_end_time"
                                           value="<?= htmlspecialchars($currentShiftParsed['end']) ?>"
                                           class="form-control" required
                                           style="font-size: 0.94rem; font-weight: 700; color: #0f172a; text-align: center; background: #ffffff; cursor: pointer;">
                                </div>
                            </div>

                            <div style="margin-top: 0.65rem; display: flex; align-items: center; gap: 0.5rem;">
                                <label for="shift_custom_name" style="font-size: 0.76rem; color: #475569; font-weight: 700; white-space: nowrap; margin: 0;">
                                    Tên gọi ca:
                                </label>
                                <input type="text" name="shift_custom_name" id="shift_custom_name"
                                       value="<?= htmlspecialchars($currentShiftParsed['name']) ?>"
                                       class="form-control" placeholder="VD: Ca sáng, Hành chính, Ca tối... (hoặc để trống)"
                                       style="font-size: 0.82rem; padding: 0.38rem 0.6rem; background: #ffffff;">
                            </div>
                        </div>

                        <input type="hidden" name="work_shift" id="work_shift_input" value="<?= htmlspecialchars($job['work_shift'] ?? '') ?>">
                    </div>
                </div>

                <!-- Cột phải: Lịch và ngày làm việc -->
                <div class="form-box-card">
                    <div class="form-box-title">
                        <span class="form-box-title-left"><?= icon('calendar', '', 16) ?> <span>Lịch và ngày làm việc *</span></span>
                        <span id="schedule_mode_badge" class="badge badge-primary" style="font-size: 0.74rem;">Toàn thời gian (1 tháng)</span>
                    </div>

                    <input type="text" name="working_days" id="working_days_input" value="<?= htmlspecialchars($job['working_days'] ?? 'Thứ 2 - Thứ 7 (Nghỉ lễ; Làm lễ x3 lương)') ?>" class="form-control" required placeholder="VD: Thứ 2 - Thứ 7 (Nghỉ lễ; Làm lễ x3 lương)" style="background: #fff; font-weight: 600; color: #0f172a; margin-bottom: 0.75rem;">

                    <!-- Khối Full-time -->
                    <div id="fulltime_schedule_box" style="display: block;">
                        <div style="margin-bottom: 0.75rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.45rem; flex-wrap: wrap; gap: 0.4rem;">
                                <span style="font-size: 0.81rem; font-weight: 700; color: #0f172a;">1. Ngày làm việc trong tuần:</span>
                                <div style="display: flex; gap: 0.3rem; flex-wrap: wrap; align-items: center;">
                                    <button type="button" class="btn-ft-preset" data-preset="2-6" style="padding: 0.18rem 0.5rem; font-size: 0.72rem; border-radius: 6px; border: 1px solid #cbd5e1; background: #f8fafc; color: #334155; font-weight: 600; cursor: pointer;">T2 - T6</button>
                                    <button type="button" class="btn-ft-preset active" data-preset="2-7" style="padding: 0.18rem 0.5rem; font-size: 0.72rem; border-radius: 6px; border: 1px solid #0d9488; background: #0d9488; color: #ffffff; font-weight: 700; cursor: pointer;">T2 - T7 (Chuẩn)</button>
                                    <button type="button" class="btn-ft-preset" data-preset="all" style="padding: 0.18rem 0.5rem; font-size: 0.72rem; border-radius: 6px; border: 1px solid #6366f1; background: #eef2ff; color: #4338ca; font-weight: 600; cursor: pointer;">Cả tuần</button>
                                </div>
                            </div>

                            <div style="display: grid; grid-template-columns: repeat(7, 1fr); gap: 0.35rem;" id="fulltime_days_grid">
                                <?php foreach (['Thứ 2' => 'T2', 'Thứ 3' => 'T3', 'Thứ 4' => 'T4', 'Thứ 5' => 'T5', 'Thứ 6' => 'T6', 'Thứ 7' => 'T7', 'Chủ nhật' => 'CN'] as $fullDay => $shortDay):
                                    $isDefaultWork = ($fullDay !== 'Chủ nhật');
                                ?>
                                    <button type="button" class="btn-ft-day <?= $isDefaultWork ? 'active' : '' ?>" data-day="<?= $fullDay ?>">
                                        <span class="ft-day-title"><?= $shortDay ?></span>
                                        <span class="ft-day-sub"><?= $isDefaultWork ? 'Làm' : 'Nghỉ' ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div style="border-top: 1px dashed #cbd5e1; padding-top: 0.7rem;">
                            <div style="font-size: 0.81rem; font-weight: 700; color: #0f172a; margin-bottom: 0.45rem;">2. Chế độ nghỉ lễ và ưu đãi phúc lợi:</div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.45rem;" id="fulltime_perks_grid">
                                <label class="ft-perk-card active" data-label="Nghỉ lễ">
                                    <input type="checkbox" class="ft-perk-cb" value="Được nghỉ lễ theo quy định" checked>
                                    <span style="font-size: 0.79rem; font-weight: 600; color: #0f172a;"><span class="ft-perk-icon"><?= icon('calendar', '', 13) ?></span> Nghỉ lễ theo luật</span>
                                </label>
                                <label class="ft-perk-card active" data-label="Làm lễ x3 lương">
                                    <input type="checkbox" class="ft-perk-cb" value="Làm lễ tăng ca x3 lương" checked>
                                    <span style="font-size: 0.79rem; font-weight: 600; color: #0f172a;"><span class="ft-perk-icon"><?= icon('zap', '', 13) ?></span> Làm lễ x3 lương</span>
                                </label>
                                <label class="ft-perk-card" data-label="Phép năm 12 ngày">
                                    <input type="checkbox" class="ft-perk-cb" value="Nghỉ phép năm 12 ngày có lương">
                                    <span style="font-size: 0.79rem; font-weight: 600; color: #0f172a;"><span class="ft-perk-icon"><?= icon('clock', '', 13) ?></span> Phép năm có lương</span>
                                </label>
                                <label class="ft-perk-card" data-label="Thưởng chuyên cần">
                                    <input type="checkbox" class="ft-perk-cb" value="Thưởng chuyên cần">
                                    <span style="font-size: 0.79rem; font-weight: 600; color: #0f172a;"><span class="ft-perk-icon"><?= icon('award', '', 13) ?></span> Thưởng chuyên cần</span>
                                </label>
                                <label class="ft-perk-card" data-label="Phụ cấp ăn ca">
                                    <input type="checkbox" class="ft-perk-cb" value="Phụ cấp ăn ca / cơm trưa">
                                    <span style="font-size: 0.79rem; font-weight: 600; color: #0f172a;"><span class="ft-perk-icon"><?= icon('check_circle', '', 13) ?></span> Phụ cấp ăn ca</span>
                                </label>
                                <label class="ft-perk-card" data-label="Phụ cấp xăng xe">
                                    <input type="checkbox" class="ft-perk-cb" value="Phụ cấp xăng xe và đi lại">
                                    <span style="font-size: 0.79rem; font-weight: 600; color: #0f172a;"><span class="ft-perk-icon"><?= icon('map_pin', '', 13) ?></span> Phụ cấp xăng xe</span>
                                </label>
                                <label class="ft-perk-card" data-label="Thưởng tháng 13">
                                    <input type="checkbox" class="ft-perk-cb" value="Thưởng lương tháng 13 và lễ Tết">
                                    <span style="font-size: 0.79rem; font-weight: 600; color: #0f172a;"><span class="ft-perk-icon"><?= icon('dollar', '', 13) ?></span> Thưởng tháng 13 &amp; lễ Tết</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Khối Part-time / Thời vụ -->
                    <div id="parttime_schedule_box" style="display: none;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.55rem; flex-wrap: wrap; gap: 0.4rem;">
                            <span style="font-size: 0.82rem; font-weight: 700; color: #0f172a;">Chọn ngày làm việc theo lịch tháng:</span>
                            <div style="display: flex; align-items: center; gap: 0.35rem;">
                                <span id="cal_selected_counter_badge" style="font-size: 0.72rem; padding: 0.18rem 0.5rem; border-radius: 14px; background: #f0fdfa; color: #0d9488; border: 1px solid #99f6e4; font-weight: 700;">
                                    Chưa chọn ngày nào
                                </span>
                                <button type="button" id="btn_cal_clear_all" style="font-size: 0.72rem; color: #b91c1c; background: #fef2f2; border: 1px solid #fecaca; border-radius: 5px; padding: 0.16rem 0.45rem; cursor: pointer; font-weight: 600;">
                                    Xóa hết
                                </button>
                            </div>
                        </div>

                        <div style="display: flex; gap: 0.3rem; margin-bottom: 0.75rem; flex-wrap: wrap; align-items: center;">
                            <button type="button" class="btn-cal-quick-pick" data-pattern="2-4-6" style="padding: 0.18rem 0.5rem; font-size: 0.72rem; border-radius: 5px; border: 1px solid #99f6e4; background: #f0fdfa; color: #0f766e; font-weight: 700; cursor: pointer;">T2, T4, T6</button>
                            <button type="button" class="btn-cal-quick-pick" data-pattern="3-5-7" style="padding: 0.18rem 0.5rem; font-size: 0.72rem; border-radius: 5px; border: 1px solid #99f6e4; background: #f0fdfa; color: #0f766e; font-weight: 700; cursor: pointer;">T3, T5, T7</button>
                            <button type="button" class="btn-cal-quick-pick" data-pattern="weekend" style="padding: 0.18rem 0.5rem; font-size: 0.72rem; border-radius: 5px; border: 1px solid #99f6e4; background: #f0fdfa; color: #0f766e; font-weight: 700; cursor: pointer;">Cuối tuần</button>
                            <button type="button" class="btn-cal-quick-pick" data-pattern="all-month" style="padding: 0.18rem 0.5rem; font-size: 0.72rem; border-radius: 5px; border: 1px solid #99f6e4; background: #f0fdfa; color: #0f766e; font-weight: 700; cursor: pointer;">Cả tháng</button>
                            <button type="button" class="btn-cal-quick-pick" data-pattern="flexible" style="padding: 0.18rem 0.5rem; font-size: 0.72rem; border-radius: 5px; border: 1px solid #c7d2fe; background: #eef2ff; color: #4338ca; font-weight: 700; cursor: pointer;">Xoay ca</button>
                        </div>

                        <div style="display: flex; justify-content: center; margin-bottom: 0.65rem;">
                            <div id="joblink_calendar_widget" style="width: 100%; max-width: 340px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.75rem;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.65rem;">
                                    <div id="cal_header_title" style="font-size: 0.96rem; font-weight: 700; color: #0f172a;">Tháng 12 2026</div>
                                    <div style="display: flex; align-items: center; gap: 0.3rem;">
                                        <button type="button" id="btn_cal_prev_month" title="Tháng trước" style="background: none; border: none; cursor: pointer; color: #64748b; font-size: 0.85rem; padding: 3px 6px; border-radius: 5px;">▲</button>
                                        <button type="button" id="btn_cal_next_month" title="Tháng sau" style="background: none; border: none; cursor: pointer; color: #64748b; font-size: 0.85rem; padding: 3px 6px; border-radius: 5px;">▼</button>
                                    </div>
                                </div>
                                <div style="display: grid; grid-template-columns: repeat(7, 1fr); text-align: center; margin-bottom: 0.4rem; font-weight: 700; font-size: 0.76rem; color: #475569;">
                                    <div>CN</div><div>T2</div><div>T3</div><div>T4</div><div>T5</div><div>T6</div><div>T7</div>
                                </div>
                                <div id="cal_days_matrix" style="display: grid; grid-template-columns: repeat(7, 1fr); row-gap: 4px; text-align: center;"></div>
                            </div>
                        </div>

                        <div id="cal_chips_container" style="display: none; border-top: 1px dashed #cbd5e1; padding-top: 0.55rem;">
                            <div id="cal_chips_list" style="display: flex; flex-wrap: wrap; gap: 0.3rem; max-height: 70px; overflow-y: auto;"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="job-form-footer-bar">
                <button type="button" class="btn btn-outline btn-sm js-job-tab-jump" data-target-tab="basic">← Quay lại: Thông tin cơ bản</button>
                <button type="button" class="btn btn-outline btn-sm js-job-tab-jump" data-target-tab="criteria" style="font-weight: 700;">Tiếp theo: Tiêu chuẩn ứng viên &amp; AI →</button>
            </div>
        </div>

        <!-- =============================================================== -->
        <!-- TAB 3: TIÊU CHUẨN ỨNG VIÊN VÀ TIÊU CHÍ ĐỐI CHIẾU AI             -->
        <!-- =============================================================== -->
        <div id="job-tab-panel-criteria" class="job-form-tab-panel" role="tabpanel" aria-labelledby="job-tab-btn-criteria" hidden>
            <div class="job-form-two-col">
                <!-- Cột trái: Tiêu chuẩn ứng viên -->
                <div class="form-box-card">
                    <div class="form-box-title">
                        <span class="form-box-title-left"><?= icon('user_check', '', 16) ?> <span>Tiêu chuẩn và yêu cầu ứng viên</span></span>
                    </div>

                    <div class="job-compact-group">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem; flex-wrap: wrap; gap: 0.25rem;">
                            <label class="form-label" style="margin: 0;">Độ tuổi tuyển dụng</label>
                            <label style="font-size: 0.78rem; color: #475569; display: inline-flex; align-items: center; gap: 0.35rem; cursor: pointer; font-weight: 600;">
                                <input type="checkbox" name="no_age_limit" id="cb_no_age_limit" value="1" <?= $isNoAgeLimit ? 'checked' : '' ?> style="accent-color: #0d9488; width: 15px; height: 15px;">
                                <span>Không giới hạn độ tuổi</span>
                            </label>
                        </div>

                        <div id="age_inputs_box" style="display: flex; align-items: center; gap: 0.45rem; transition: opacity 0.2s; <?= $isNoAgeLimit ? 'opacity: 0.45; pointer-events: none;' : '' ?>">
                            <div style="display: flex; align-items: center; flex: 1;">
                                <span style="background: #f1f5f9; border: 1px solid #cbd5e1; border-right: none; padding: 0.42rem 0.6rem; font-size: 0.8rem; color: #64748b; font-weight: 600; border-top-left-radius: 8px; border-bottom-left-radius: 8px;">Từ</span>
                                <input type="number" name="min_age" id="min_age_input" min="15" max="75" placeholder="18" value="<?= !empty($job['min_age']) ? htmlspecialchars($job['min_age']) : ($isNoAgeLimit ? '' : '18') ?>" class="form-control" style="border-top-left-radius: 0; border-bottom-left-radius: 0; text-align: center; font-weight: 700; padding: 0.42rem;">
                            </div>
                            <span style="font-weight: 700; color: #94a3b8;">-</span>
                            <div style="display: flex; align-items: center; flex: 1;">
                                <span style="background: #f1f5f9; border: 1px solid #cbd5e1; border-right: none; padding: 0.42rem 0.6rem; font-size: 0.8rem; color: #64748b; font-weight: 600; border-top-left-radius: 8px; border-bottom-left-radius: 8px;">Đến</span>
                                <input type="number" name="max_age" id="max_age_input" min="15" max="75" placeholder="35" value="<?= !empty($job['max_age']) ? htmlspecialchars($job['max_age']) : ($isNoAgeLimit ? '' : '35') ?>" class="form-control" style="border-top-left-radius: 0; border-bottom-left-radius: 0; text-align: center; font-weight: 700; padding: 0.42rem;">
                            </div>
                            <span style="font-size: 0.82rem; color: #64748b; font-weight: 600;">tuổi</span>
                        </div>

                        <div style="display: flex; gap: 0.35rem; flex-wrap: wrap; align-items: center; margin-top: 0.45rem;">
                            <span style="font-size: 0.73rem; color: #64748b; font-weight: 600;">Chọn nhanh:</span>
                            <button type="button" class="btn-age-preset" data-min="18" data-max="25">18 - 25</button>
                            <button type="button" class="btn-age-preset <?= (!$isNoAgeLimit && ($job['min_age'] ?? '') == 18 && ($job['max_age'] ?? '') == 35) ? 'active' : '' ?>" data-min="18" data-max="35">18 - 35 (Chuẩn)</button>
                            <button type="button" class="btn-age-preset" data-min="20" data-max="45">20 - 45</button>
                            <button type="button" class="btn-age-preset" data-min="22" data-max="50">22 - 50</button>
                            <button type="button" class="btn-age-preset <?= $isNoAgeLimit ? 'active' : '' ?>" data-min="" data-max="" data-all="1">Mọi tuổi</button>
                        </div>
                    </div>

                    <div class="job-compact-group">
                        <label class="form-label">Yêu cầu giới tính</label>
                        <input type="hidden" name="gender_requirement" id="gender_requirement_input" value="<?= htmlspecialchars($currentGenderReq) ?>">
                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.45rem;">
                            <button type="button" class="gender-pill-btn <?= $currentGenderReq === 'all' ? 'active' : '' ?>" data-val="all"><?= icon('users', '', 15) ?><span>Tất cả</span></button>
                            <button type="button" class="gender-pill-btn <?= $currentGenderReq === 'male' ? 'active' : '' ?>" data-val="male"><?= icon('user', '', 15) ?><span>Nam</span></button>
                            <button type="button" class="gender-pill-btn <?= $currentGenderReq === 'female' ? 'active' : '' ?>" data-val="female"><?= icon('user', '', 15) ?><span>Nữ</span></button>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.65rem;" class="job-compact-group">
                        <div>
                            <label class="form-label" for="experience_required_select">Kinh nghiệm làm việc</label>
                            <select name="experience_required" id="experience_required_select" class="form-control" style="background: #fff; font-size: 0.85rem; font-weight: 600;">
                                <option value="none" <?= $currentExpReq === 'none' ? 'selected' : '' ?>>Không yêu cầu (Được đào tạo)</option>
                                <option value="under_1_year" <?= $currentExpReq === 'under_1_year' ? 'selected' : '' ?>>Dưới 1 năm kinh nghiệm</option>
                                <option value="1_to_2_years" <?= $currentExpReq === '1_to_2_years' ? 'selected' : '' ?>>1 - 2 năm kinh nghiệm</option>
                                <option value="3_to_5_years" <?= $currentExpReq === '3_to_5_years' ? 'selected' : '' ?>>3 - 5 năm kinh nghiệm</option>
                                <option value="over_5_years" <?= $currentExpReq === 'over_5_years' ? 'selected' : '' ?>>Trên 5 năm kinh nghiệm</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="education_level_select">Trình độ học vấn</label>
                            <select name="education_level" id="education_level_select" class="form-control" style="background: #fff; font-size: 0.85rem; font-weight: 600;">
                                <option value="none" <?= $currentEduLevel === 'none' ? 'selected' : '' ?>>Không yêu cầu bằng cấp</option>
                                <option value="high_school" <?= $currentEduLevel === 'high_school' ? 'selected' : '' ?>>Tốt nghiệp THPT / Cấp 3</option>
                                <option value="vocational" <?= $currentEduLevel === 'vocational' ? 'selected' : '' ?>>Trung cấp / Trường nghề</option>
                                <option value="college" <?= $currentEduLevel === 'college' ? 'selected' : '' ?>>Cao đẳng</option>
                                <option value="university" <?= $currentEduLevel === 'university' ? 'selected' : '' ?>>Đại học trở lên</option>
                            </select>
                        </div>
                    </div>

                    <div class="job-compact-group" style="margin-bottom: 0;">
                        <label class="form-label">Tiêu chí và kỹ năng bổ sung</label>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.45rem;">
                            <?php
                            $presetTraits = [
                                'vehicle'       => ['label' => 'Có phương tiện đi lại (Xe máy)', 'icon' => 'target'],
                                'honest'        => ['label' => 'Nhanh nhẹn, trung thực, chịu khó', 'icon' => 'check_circle'],
                                'healthy'       => ['label' => 'Sức khỏe tốt, dẻo dai', 'icon' => 'shield_check'],
                                'communication' => ['label' => 'Kỹ năng giao tiếp tốt', 'icon' => 'message_circle'],
                                'teamwork'      => ['label' => 'Khả năng làm việc nhóm', 'icon' => 'users'],
                                'shift_ready'   => ['label' => 'Sẵn sàng làm xoay ca / tăng ca', 'icon' => 'clock'],
                                'office_it'     => ['label' => 'Tin học văn phòng cơ bản', 'icon' => 'file_text'],
                                'english'       => ['label' => 'Tiếng Anh giao tiếp cơ bản', 'icon' => 'globe'],
                            ];
                            foreach ($presetTraits as $k => $item):
                                $isChecked = in_array($item['label'], $currentOtherReq, true);
                            ?>
                                <label class="req-trait-card <?= $isChecked ? 'active' : '' ?>">
                                    <input type="checkbox" name="other_requirements[]" value="<?= htmlspecialchars($item['label']) ?>" <?= $isChecked ? 'checked' : '' ?>>
                                    <span style="font-size: 0.8rem; font-weight: 600; color: #1e293b; display: inline-flex; align-items: center; gap: 0.3rem;">
                                        <span class="req-trait-icon"><?= icon($item['icon'], '', 13) ?></span>
                                        <span><?= htmlspecialchars($item['label']) ?></span>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Cột phải: Tiêu chí riêng đánh giá độ tương thích AI -->
                <div class="form-box-card" style="border-color: #99f6e4; background: linear-gradient(180deg, #f0fdfa 0%, #ffffff 100%);">
                    <div class="form-box-title" style="color: #0f766e; border-color: #ccfbf1;">
                        <span class="form-box-title-left"><?= icon('sparkle', '', 16) ?> <span>Tiêu chí riêng đánh giá độ tương thích AI</span></span>
                    </div>

                    <p style="font-size: 0.82rem; color: #475569; margin: 0 0 0.85rem; line-height: 1.45;">
                        Hệ thống AI sẽ chấm điểm độ phù hợp của ứng viên theo đúng các ưu tiên riêng bạn chọn cho vị trí này.
                    </p>

                    <div class="job-compact-group">
                        <label class="form-label" for="matching_priority_select">Trọng tâm ưu tiên của doanh nghiệp cho vị trí này</label>
                        <select name="matching_priority" id="matching_priority_select" class="form-control" style="font-weight: 600; font-size: 0.85rem;">
                            <option value="auto" <?= $currentPriorityFocus === 'auto' ? 'selected' : '' ?>>Tự động thông minh theo tính chất công việc (Khuyên dùng)</option>
                            <option value="skills_first" <?= $currentPriorityFocus === 'skills_first' ? 'selected' : '' ?>>Ưu tiên kỹ năng chuyên môn và chức danh</option>
                            <option value="experience_first" <?= $currentPriorityFocus === 'experience_first' ? 'selected' : '' ?>>Ưu tiên kinh nghiệm thực tế (Quản lý, trưởng ca)</option>
                            <option value="location_shifts" <?= $currentPriorityFocus === 'location_shifts' ? 'selected' : '' ?>>Ưu tiên gần nơi làm việc và ca làm</option>
                            <option value="attitude_traits" <?= $currentPriorityFocus === 'attitude_traits' ? 'selected' : '' ?>>Ưu tiên tác phong và tiêu chí bổ sung</option>
                            <option value="balanced" <?= $currentPriorityFocus === 'balanced' ? 'selected' : '' ?>>Đánh giá cân bằng tất cả tiêu chí</option>
                        </select>
                    </div>

                    <div class="job-compact-group">
                        <label class="form-label">Điều kiện bắt buộc tuyệt đối (Không đạt sẽ hạ điểm)</label>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.45rem;">
                            <label style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.81rem; color: #334155; cursor: pointer; background: #ffffff; padding: 0.48rem 0.65rem; border-radius: 8px; border: 1px solid #e2e8f0; margin: 0;">
                                <input type="checkbox" name="strict_gender" value="1" <?= $isStrictGender ? 'checked' : '' ?> style="accent-color: #0d9488;">
                                <span>Bắt buộc đúng giới tính</span>
                            </label>
                            <label style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.81rem; color: #334155; cursor: pointer; background: #ffffff; padding: 0.48rem 0.65rem; border-radius: 8px; border: 1px solid #e2e8f0; margin: 0;">
                                <input type="checkbox" name="strict_age" value="1" <?= $isStrictAge ? 'checked' : '' ?> style="accent-color: #0d9488;">
                                <span>Bắt buộc trong độ tuổi</span>
                            </label>
                            <label style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.81rem; color: #334155; cursor: pointer; background: #ffffff; padding: 0.48rem 0.65rem; border-radius: 8px; border: 1px solid #e2e8f0; margin: 0;">
                                <input type="checkbox" name="strict_education" value="1" <?= $isStrictEdu ? 'checked' : '' ?> style="accent-color: #0d9488;">
                                <span>Bắt buộc đạt học vấn</span>
                            </label>
                            <label style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.81rem; color: #334155; cursor: pointer; background: #ffffff; padding: 0.48rem 0.65rem; border-radius: 8px; border: 1px solid #e2e8f0; margin: 0;">
                                <input type="checkbox" name="strict_experience" value="1" <?= $isStrictExp ? 'checked' : '' ?> style="accent-color: #0d9488;">
                                <span>Bắt buộc đủ kinh nghiệm</span>
                            </label>
                        </div>
                    </div>

                    <div class="job-compact-group" style="margin-bottom: 0;">
                        <label class="form-label" for="matching_custom_notes_input">Ghi chú tiêu chí ưu tiên riêng (Tùy chọn)</label>
                        <textarea name="matching_custom_notes" id="matching_custom_notes_input" rows="3" class="form-control" placeholder="VD: Cần người nhanh nhẹn, ưu tiên sống gần Thủ Dầu Một, có xe máy..."><?= htmlspecialchars($customMatchingNotes) ?></textarea>
                    </div>
                </div>
            </div>

            <div class="job-form-footer-bar">
                <button type="button" class="btn btn-outline btn-sm js-job-tab-jump" data-target-tab="schedule">← Quay lại: Ca làm &amp; Lịch làm việc</button>
                <div style="display: flex; gap: 0.6rem;">
                    <a href="<?= url('/employer/jobs') ?>" class="btn btn-outline btn-sm">Hủy bỏ</a>
                    <button type="submit" class="btn btn-primary btn-sm" style="font-weight: 700;">
                        <?= isset($job) ? 'Lưu thay đổi' : 'Đăng tin tuyển dụng' ?>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Modal thêm ca làm mẫu mới cho doanh nghiệp -->
<div id="modal_add_shift" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(2px); align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #ffffff; width: 100%; max-width: 480px; border-radius: 12px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15); overflow: hidden; border: 1px solid #cbd5e1;">
        <div style="padding: 1rem 1.25rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
            <div style="font-weight: 700; color: #0f172a; font-size: 1rem; display: flex; align-items: center; gap: 0.4rem;">
                <?= icon('clock', '', 16) ?> <span>Thêm ca làm việc mẫu mới</span>
            </div>
            <button type="button" id="btn_close_modal_shift" style="background: none; border: none; font-size: 1.25rem; line-height: 1; color: #64748b; cursor: pointer; padding: 0.2rem;" title="Đóng">&times;</button>
        </div>
        <div style="padding: 1.25rem;">
            <p style="font-size: 0.83rem; color: #64748b; margin-top: 0; margin-bottom: 0.9rem; line-height: 1.45;">
                Ca làm việc này sẽ được lưu trực tiếp vào hồ sơ doanh nghiệp để bạn chọn lại nhanh cho các tin tuyển dụng sau.
            </p>
            <div class="form-group" style="margin-bottom: 0.75rem;">
                <label class="form-label" style="font-size: 0.83rem; font-weight: 700; margin-bottom: 0.25rem;">Tên ca làm việc *</label>
                <input type="text" id="modal_shift_name" class="form-control" placeholder="VD: Ca sáng, Ca tối, Ca gãy..." style="font-size: 0.88rem;">
            </div>
            <div class="form-group" style="margin-bottom: 0.75rem;">
                <label class="form-label" style="font-size: 0.83rem; font-weight: 700; margin-bottom: 0.25rem;">Khung giờ làm việc *</label>
                <div style="display: grid; grid-template-columns: 1fr auto 1fr; gap: 0.5rem; align-items: center;">
                    <div>
                        <label style="display: block; font-size: 0.72rem; color: #475569; margin-bottom: 0.15rem;">Từ giờ (Bắt đầu):</label>
                        <input type="time" id="modal_shift_start_time" class="form-control" value="08:00" required style="font-weight: 700; text-align: center; font-size: 0.92rem; background: #fff; cursor: pointer;">
                    </div>
                    <div style="padding-top: 1rem; font-weight: 700; color: #64748b; font-size: 0.85rem; text-align: center; user-select: none;">đến</div>
                    <div>
                        <label style="display: block; font-size: 0.72rem; color: #475569; margin-bottom: 0.15rem;">Đến giờ (Kết thúc):</label>
                        <input type="time" id="modal_shift_end_time" class="form-control" value="17:00" required style="font-weight: 700; text-align: center; font-size: 0.92rem; background: #fff; cursor: pointer;">
                    </div>
                </div>
            </div>
            <div class="form-group" style="margin-bottom: 1rem;">
                <label class="form-label" style="font-size: 0.83rem; font-weight: 700; margin-bottom: 0.25rem;">Ghi chú / chế độ ca (Không bắt buộc)</label>
                <input type="text" id="modal_shift_desc" class="form-control" placeholder="VD: Nghỉ trưa 1 tiếng, bao cơm trưa" style="font-size: 0.88rem;">
            </div>
            <div id="modal_shift_error" style="display: none; padding: 0.5rem 0.75rem; background: #fef2f2; border: 1px solid #fca5a5; border-radius: 6px; color: #b91c1c; font-size: 0.82rem; margin-bottom: 0.85rem;"></div>
            <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                <button type="button" id="btn_cancel_modal_shift" class="btn btn-outline btn-sm">Hủy bỏ</button>
                <button type="button" id="btn_submit_modal_shift" class="btn btn-primary btn-sm" style="display: inline-flex; align-items: center; gap: 0.35rem;">
                    <?= icon('check_circle', '', 14) ?> <span>Lưu và áp dụng ngay</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal các tin tương đồng gợi ý lương -->
<div id="similar_salary_jobs_modal" role="dialog" aria-modal="true" aria-labelledby="similar_salary_jobs_title" style="display: none; position: fixed; inset: 0; z-index: 10000; background: rgba(15, 23, 42, 0.5); align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #fff; width: min(760px, 100%); max-height: 85vh; overflow: hidden; border-radius: 12px; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25);">
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0;">
            <div>
                <h3 id="similar_salary_jobs_title" style="margin: 0; color: #0f172a; font-size: 1rem;">Các tin tuyển dụng có tiêu chí tương tự</h3>
                <p id="similar_salary_jobs_summary" style="margin: 0.25rem 0 0; color: #64748b; font-size: 0.78rem;"></p>
            </div>
            <button type="button" id="btn_close_similar_salary_jobs" aria-label="Đóng" style="border: 1px solid #cbd5e1; background: #f8fafc; color: #475569; border-radius: 7px; width: 30px; height: 30px; cursor: pointer; font-weight: 700; display: inline-flex; align-items: center; justify-content: center;">&times;</button>
        </div>
        <div id="similar_salary_jobs_list" style="padding: 1rem 1.25rem; max-height: calc(85vh - 90px); overflow-y: auto;"></div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 0. Điều hướng Tab ngang gọn gàng
    const tabBtns = document.querySelectorAll('.job-form-tab-btn');
    const tabPanels = document.querySelectorAll('.job-form-tab-panel');

    function activateJobTab(tabKey) {
        tabBtns.forEach(btn => {
            const isMatch = btn.getAttribute('data-job-tab') === tabKey;
            btn.classList.toggle('active', isMatch);
            btn.setAttribute('aria-selected', isMatch ? 'true' : 'false');
        });
        tabPanels.forEach(panel => {
            const isMatch = panel.id === 'job-tab-panel-' + tabKey;
            panel.hidden = !isMatch;
        });
    }

    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            activateJobTab(this.getAttribute('data-job-tab'));
        });
    });

    document.querySelectorAll('.js-job-tab-jump').forEach(btn => {
        btn.addEventListener('click', function() {
            activateJobTab(this.getAttribute('data-target-tab'));
        });
    });

    const jobPostForm = document.getElementById('jobPostForm');
    if (jobPostForm) {
        jobPostForm.addEventListener('submit', function(e) {
            const requiredEls = jobPostForm.querySelectorAll('[required]');
            for (const el of requiredEls) {
                if (!el.checkValidity()) {
                    e.preventDefault();
                    const panel = el.closest('.job-form-tab-panel');
                    if (panel && panel.id) {
                        activateJobTab(panel.id.replace('job-tab-panel-', ''));
                    }
                    setTimeout(() => {
                        el.focus();
                        el.reportValidity();
                    }, 40);
                    return;
                }
            }
        });
    }

    // 1. Elements
    const typeSelect = document.getElementById('employment_type_select');
    const salaryInput = document.getElementById('salary_input');
    const salaryLabel = document.getElementById('salary_label');
    const salaryAddon = document.getElementById('salary_addon');
    const presetContainer = document.getElementById('preset_buttons');
    const dynamicZeroContainer = document.getElementById('dynamic_zero_suggestions');
    const btnClear = document.getElementById('btn_clear_salary');
    const btnViewSimilarJobs = document.getElementById('btn_view_similar_jobs');
    const similarJobsModal = document.getElementById('similar_salary_jobs_modal');
    const btnCloseSimilarJobs = document.getElementById('btn_close_similar_salary_jobs');
    const similarJobsList = document.getElementById('similar_salary_jobs_list');
    const similarJobsSummary = document.getElementById('similar_salary_jobs_summary');
    let latestBenchmarkData = null;

    const jobTitleInput = document.getElementById('job_title_input');
    const jobReqInput = document.getElementById('job_requirements_input');
    const workShiftInput = document.getElementById('work_shift_input');
    const workShiftSelect = document.getElementById('work_shift_select');
    const quickShiftsPillsContainer = document.getElementById('quick_shifts_pills');
    const btnOpenModalShift = document.getElementById('btn_open_modal_shift');
    const modalAddShift = document.getElementById('modal_add_shift');
    const btnCloseModalShift = document.getElementById('btn_close_modal_shift');
    const btnCancelModalShift = document.getElementById('btn_cancel_modal_shift');
    const btnSubmitModalShift = document.getElementById('btn_submit_modal_shift');
    const shiftStartTimeInput = document.getElementById('shift_start_time');
    const shiftEndTimeInput = document.getElementById('shift_end_time');
    const shiftCustomNameInput = document.getElementById('shift_custom_name');
    const modalShiftName = document.getElementById('modal_shift_name');
    const modalShiftStartTime = document.getElementById('modal_shift_start_time');
    const modalShiftEndTime = document.getElementById('modal_shift_end_time');
    const modalShiftDesc = document.getElementById('modal_shift_desc');
    const modalShiftError = document.getElementById('modal_shift_error');

    let benchmarkDebounceTimer = null;

    const workplaceSelect = document.getElementById('workplace_select');
    const workplaceInput = document.getElementById('workplace_address_input');
    const btnPreviewMap = document.getElementById('btn_preview_map');
    const workplaceMapUrlInput = document.getElementById('workplace_map_url_input');
    const customMapBox = document.getElementById('custom_map_url_box');

    const scheduleModeBadge = document.getElementById('schedule_mode_badge');
    const workingDaysInput = document.getElementById('working_days_input');
    const fulltimeBox = document.getElementById('fulltime_schedule_box');
    const parttimeBox = document.getElementById('parttime_schedule_box');

    const calHeaderTitle = document.getElementById('cal_header_title');
    const btnCalPrev = document.getElementById('btn_cal_prev_month');
    const btnCalNext = document.getElementById('btn_cal_next_month');
    const calDaysMatrix = document.getElementById('cal_days_matrix');
    const calSelectedCounterBadge = document.getElementById('cal_selected_counter_badge');
    const btnCalClearAll = document.getElementById('btn_cal_clear_all');
    const calChipsContainer = document.getElementById('cal_chips_container');
    const calChipsList = document.getElementById('cal_chips_list');

    let calCurrentYear = new Date().getFullYear();
    let calCurrentMonth = new Date().getMonth();
    let selectedCalendarDates = [];

    const config = {
        'full_time': {
            unit: '1 tháng',
            label: 'Mức lương (VNĐ / 1 tháng) *',
            addon: 'VNĐ / 1 tháng',
            placeholder: 'VD: 15.000.000',
            presets: [
                { label: '8 triệu', value: 8000000 },
                { label: '10 triệu', value: 10000000 },
                { label: '12 triệu', value: 12000000 }
            ]
        },
        'part_time': {
            unit: '1 giờ',
            label: 'Mức lương (VNĐ / 1 giờ) *',
            addon: 'VNĐ / 1 giờ',
            placeholder: 'VD: 30.000',
            presets: [
                { label: '25k / giờ', value: 25000 },
                { label: '30k / giờ', value: 30000 },
                { label: '45k / giờ', value: 45000 }
            ]
        },
        'temporary': {
            unit: '1 ca',
            label: 'Mức lương (VNĐ / 1 ca) *',
            addon: 'VNĐ / 1 ca',
            placeholder: 'VD: 350.000',
            presets: [
                { label: '200k / ca', value: 200000 },
                { label: '300k / ca', value: 300000 },
                { label: '400k / ca', value: 400000 }
            ]
        }
    };

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function capitalizeFirst(str) {
        if (!str) return '';
        return str.charAt(0).toUpperCase() + str.slice(1);
    }

    function formatDots(numStr) {
        if (!numStr) return '';
        const clean = numStr.toString().replace(/\D/g, '');
        if (!clean) return '';
        return Number(clean).toLocaleString('vi-VN');
    }

    function updateDynamicZeroSuggestions(rawDigits) {
        if (!dynamicZeroContainer) return;
        dynamicZeroContainer.innerHTML = '';
        const zeroBox = document.getElementById('dynamic_zero_box');
        if (!rawDigits || rawDigits === '0') {
            if (zeroBox) zeroBox.style.display = 'none';
            return;
        }
        const num = parseInt(rawDigits, 10);
        if (isNaN(num) || num <= 0) {
            if (zeroBox) zeroBox.style.display = 'none';
            return;
        }

        const curType = typeSelect ? typeSelect.value : 'full_time';
        const sensibleMultipliers = curType === 'full_time'
            ? [100000, 1000000, 10000000]
            : (curType === 'part_time' ? [1000, 10000] : [10000, 100000]);

        let count = 0;
        sensibleMultipliers.forEach(mult => {
            const val = num * mult;
            if (val >= 10000 && val <= 500000000) {
                const formatted = val.toLocaleString('vi-VN');
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn-dyn-zero';
                btn.textContent = formatted + ' đ';
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    salaryInput.value = formatted;
                    handleSalaryInput();
                    salaryInput.focus();
                });
                dynamicZeroContainer.appendChild(btn);
                count++;
            }
        });
        if (zeroBox) zeroBox.style.display = count > 0 ? 'flex' : 'none';
    }

    function formatCompactPresetLabel(label) {
        if (!label) return '';
        return label
            .replace(/\s*triệu\s*đ/gi, ' tr')
            .replace(/\s*nghìn\s*đ/gi, 'k')
            .replace(/\s*đ\/h/gi, ' đ/h')
            .replace(/\s*đ\/ca/gi, ' đ/ca')
            .trim();
    }

    // Tooltip nổi giải trình nguồn gốc mức lương khi đưa chuột vào các nút Thấp nhất / Trung bình / Cao nhất
    let salarySourceTooltipEl = null;
    function getSalarySourceTooltip() {
        if (!salarySourceTooltipEl) {
            salarySourceTooltipEl = document.createElement('div');
            salarySourceTooltipEl.id = 'salarySourceTooltip';
            salarySourceTooltipEl.className = 'salary-source-tooltip';
            salarySourceTooltipEl.setAttribute('role', 'tooltip');
            document.body.appendChild(salarySourceTooltipEl);
        }
        return salarySourceTooltipEl;
    }

    function hideSalarySourceTooltip() {
        if (salarySourceTooltipEl) {
            salarySourceTooltipEl.classList.remove('is-visible');
        }
    }

    function showSalarySourceTooltip(anchorEl, presetTitle, rawLabel, sourceInfo) {
        if (!anchorEl || !sourceInfo) return;
        const tip = getSalarySourceTooltip();
        const kind = sourceInfo.kind || 'default_baseline';
        const badgeCls = kind === 'database'
            ? 'sst-badge-db'
            : (kind === 'category_baseline' ? 'sst-badge-cat' : 'sst-badge-def');
        const headingLabel = presetTitle ? ('Gợi ý ' + presetTitle.toLowerCase()) : 'Mức lương gợi ý';

        let html = `
            <div class="sst-header">
                <span class="sst-title">${escapeHtml(headingLabel)} · ${escapeHtml(rawLabel)}</span>
                <span class="sst-badge ${badgeCls}">${escapeHtml(sourceInfo.badge || 'Tham chiếu')}</span>
            </div>
            <div class="sst-headline">${escapeHtml(sourceInfo.headline || '')}</div>
        `;

        if (sourceInfo.reference_job && sourceInfo.reference_job.title) {
            html += `
                <div class="sst-ref-job">
                    <div class="sst-ref-job-title">${escapeHtml(sourceInfo.reference_job.title)}</div>
                    <div class="sst-ref-job-meta">${escapeHtml(sourceInfo.reference_job.employer || 'Doanh nghiệp')} · <strong>${escapeHtml(sourceInfo.reference_job.salary_formatted || '')}</strong></div>
                </div>
            `;
        }

        if (sourceInfo.calc_note) {
            html += `<div class="sst-calc">${escapeHtml(sourceInfo.calc_note)}</div>`;
        }

        tip.innerHTML = html;
        tip.style.left = '-9999px';
        tip.style.top = '-9999px';
        tip.classList.add('is-visible');

        const rect = anchorEl.getBoundingClientRect();
        const tipRect = tip.getBoundingClientRect();
        const margin = 10;

        let left = rect.left + (rect.width - tipRect.width) / 2;
        if (left < margin) left = margin;
        if (left + tipRect.width > window.innerWidth - margin) {
            left = window.innerWidth - tipRect.width - margin;
        }

        // Ưu tiên hiển thị phía trên nút; nếu không đủ chỗ thì hiển thị phía dưới
        let top = rect.top - tipRect.height - 8;
        if (top < margin) {
            top = rect.bottom + 8;
        }
        if (top + tipRect.height > window.innerHeight - margin) {
            top = Math.max(margin, window.innerHeight - tipRect.height - margin);
        }

        tip.style.left = Math.round(left) + 'px';
        tip.style.top = Math.round(top) + 'px';
    }

    function bindPresetHoverTooltip(btn, presetTitle, rawLabel, sourceInfo) {
        btn.addEventListener('mouseenter', () => showSalarySourceTooltip(btn, presetTitle, rawLabel, sourceInfo));
        btn.addEventListener('mouseleave', hideSalarySourceTooltip);
        btn.addEventListener('focus', () => showSalarySourceTooltip(btn, presetTitle, rawLabel, sourceInfo));
        btn.addEventListener('blur', hideSalarySourceTooltip);
    }

    window.addEventListener('scroll', hideSalarySourceTooltip, true);

    function renderFallbackPresets(type) {
        const cfg = config[type] || config['full_time'];
        if (!presetContainer) return;
        presetContainer.innerHTML = '';
        const typeLabel = type === 'part_time' ? 'Bán thời gian' : (type === 'temporary' ? 'Thời vụ' : 'Toàn thời gian');
        (cfg.presets || []).slice(0, 3).forEach((p, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            const isRec = (idx === 1);
            btn.className = 'btn-preset-salary' + (isRec ? ' recommended' : '');
            const shortLabel = formatCompactPresetLabel(p.label);
            const badgeTitle = idx === 0 ? 'Thấp nhất' : (isRec ? 'Trung bình' : 'Cao nhất');
            btn.innerHTML = `${isRec ? '<?= icon('check_circle', '', 11) ?> ' : ''}<span>${badgeTitle}: <b>${escapeHtml(shortLabel)}</b></span>`;
            const unitTxt = type === 'part_time' ? 'đ/giờ' : (type === 'temporary' ? 'đ/ca' : 'đ/tháng');
            const rawLabel = Number(p.value).toLocaleString('vi-VN') + ' ' + unitTxt;
            bindPresetHoverTooltip(btn, badgeTitle, rawLabel, {
                kind: 'default_baseline',
                badge: 'Mặc định · ' + typeLabel,
                headline: `Chưa có tin mẫu · Dùng mức ${badgeTitle.toLowerCase()} mặc định (${typeLabel}).`,
                calc_note: '',
                reference_job: null,
                factors: [],
                matched_count: 0
            });
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                hideSalarySourceTooltip();
                salaryInput.value = p.value.toLocaleString('vi-VN');
                handleSalaryInput();
                salaryInput.focus();
            });
            presetContainer.appendChild(btn);
        });
    }

    function renderBenchmarkPresets(data) {
        if (!presetContainer) return;
        presetContainer.innerHTML = '';
        if (!data || !Array.isArray(data.presets) || data.presets.length === 0) {
            renderFallbackPresets(typeSelect ? typeSelect.value : 'full_time');
            return;
        }
        data.presets.slice(0, 3).forEach(p => {
            const btn = document.createElement('button');
            btn.type = 'button';
            const isRec = p.is_recommended;
            btn.className = 'btn-preset-salary' + (isRec ? ' recommended' : '');
            const shortLabel = formatCompactPresetLabel(p.label);
            btn.innerHTML = `${isRec ? '<?= icon('check_circle', '', 11) ?> ' : ''}<span>${escapeHtml(p.badge || '')}: <b>${escapeHtml(shortLabel)}</b></span>`;
            const unitTxt = data.unit ? ('đ/' + data.unit) : '';
            const rawLabel = Number(p.value).toLocaleString('vi-VN') + (unitTxt ? ' ' + unitTxt : '');
            const sourceInfo = p.source_info || {
                kind: data.source_type === 'database' ? 'database' : 'default_baseline',
                badge: data.source_type === 'database' ? (`CSDL JobLink (${data.matched_count || 0} tin)`) : 'Khung tham chiếu JobLink',
                headline: p.description || 'Mức lương tham chiếu từ hệ thống JobLink.',
                calc_note: '',
                reference_job: null,
                factors: [],
                matched_count: data.matched_count || 0
            };
            bindPresetHoverTooltip(btn, p.badge || 'Gợi ý', rawLabel, sourceInfo);
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                hideSalarySourceTooltip();
                salaryInput.value = Number(p.value).toLocaleString('vi-VN');
                handleSalaryInput();
                salaryInput.focus();
            });
            presetContainer.appendChild(btn);
        });
    }

    function formatMoney(value) {
        return Number(value || 0).toLocaleString('vi-VN') + ' đ';
    }

    function renderSimilarJobs(data) {
        if (!btnViewSimilarJobs || !similarJobsList) return;
        latestBenchmarkData = data;
        const jobs = Array.isArray(data.matched_sample) ? data.matched_sample : [];
        btnViewSimilarJobs.style.display = jobs.length ? 'inline-flex' : 'none';
        if (!jobs.length) return;

        const stats = data.base_stats || {};
        const unit = data.unit || 'tháng';
        similarJobsSummary.textContent = `Đã tìm thấy ${data.matched_count || jobs.length} tin tương đồng · Thấp nhất ${formatMoney(stats.min)} · Trung bình ${formatMoney(stats.avg)} · Cao nhất ${formatMoney(stats.max)} / ${unit}`;
        similarJobsList.innerHTML = jobs.map(job => {
            const salary = Number(job.normalized_salary || 0);
            const requirements = job.job_requirements || 'Không có mô tả yêu cầu';
            const shift = job.work_shift || 'Chưa cập nhật ca làm';
            const address = job.workplace_address || 'Chưa cập nhật địa điểm';
            return `<div style="border: 1px solid #e2e8f0; border-radius: 9px; padding: 0.75rem; margin-bottom: 0.6rem; background: #fff;">
                <div style="display: flex; justify-content: space-between; gap: 0.75rem; align-items: flex-start;">
                    <div>
                        <div style="font-weight: 700; color: #0f766e; font-size: 0.88rem;">${escapeHtml(job.job_title || 'Tin tuyển dụng')}</div>
                        <div style="color: #64748b; font-size: 0.75rem; margin-top: 0.2rem;">${escapeHtml(job.employer_name || 'Doanh nghiệp')} · ${escapeHtml(job.employment_type || '')}</div>
                    </div>
                    <strong style="color: #0f172a; white-space: nowrap;">${formatMoney(salary)} / ${escapeHtml(unit)}</strong>
                </div>
                <div style="display: flex; flex-wrap: wrap; gap: 0.35rem; margin-top: 0.5rem; color: #475569; font-size: 0.74rem;">
                    <span style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 5px; padding: 0.2rem 0.4rem;">Ca: ${escapeHtml(shift)}</span>
                    <span style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 5px; padding: 0.2rem 0.4rem;">${escapeHtml(address)}</span>
                </div>
                <div style="color: #64748b; font-size: 0.76rem; margin-top: 0.45rem; line-height: 1.4;">${escapeHtml(requirements)}</div>
            </div>`;
        }).join('');
    }

    function openSimilarJobsModal() {
        if (similarJobsModal && latestBenchmarkData) similarJobsModal.style.display = 'flex';
    }
    function closeSimilarJobsModal() {
        if (similarJobsModal) similarJobsModal.style.display = 'none';
    }
    if (btnViewSimilarJobs) btnViewSimilarJobs.addEventListener('click', openSimilarJobsModal);
    if (btnCloseSimilarJobs) btnCloseSimilarJobs.addEventListener('click', closeSimilarJobsModal);
    if (similarJobsModal) {
        similarJobsModal.addEventListener('click', function(event) {
            if (event.target === similarJobsModal) closeSimilarJobsModal();
        });
    }

    function fetchSalaryBenchmark() {
        if (!presetContainer) return;
        const title = jobTitleInput ? jobTitleInput.value.trim() : '';
        const type = typeSelect ? typeSelect.value : 'full_time';
        const req = jobReqInput ? jobReqInput.value.trim() : '';
        const shift = workShiftInput ? workShiftInput.value.trim() : '';
        let baseUrl = (typeof window.APP_URL !== 'undefined' ? window.APP_URL : '');
        if (!baseUrl) {
            const segments = window.location.pathname.split('/').filter(Boolean);
            if (segments.length > 0 && segments[0].toLowerCase() === 'joblink') baseUrl = '/' + segments[0];
        }
        const apiUrl = (baseUrl ? baseUrl.replace(/\/+$/, '') : '') + '/api/jobs/salary-benchmark';
        const expSelect = document.getElementById('experience_required_select');
        const eduSelect = document.getElementById('education_level_select');

        const params = new URLSearchParams({
            job_title: title,
            employment_type: type,
            job_requirements: req,
            work_shift: shift,
            experience_required: expSelect ? expSelect.value : 'none',
            education_level: eduSelect ? eduSelect.value : 'none'
        });

        fetch(apiUrl + '?' + params.toString())
            .then(res => res.json())
            .then(data => {
                if (data && data.success && Array.isArray(data.presets)) {
                    renderSimilarJobs(data);
                    renderBenchmarkPresets(data);
                } else {
                    if (btnViewSimilarJobs) btnViewSimilarJobs.style.display = 'none';
                    renderFallbackPresets(type);
                }
            })
            .catch(() => {
                if (btnViewSimilarJobs) btnViewSimilarJobs.style.display = 'none';
                renderFallbackPresets(type);
            });
    }

    function handleSalaryInput() {
        const raw = salaryInput.value.replace(/\D/g, '');
        if (raw) {
            salaryInput.value = formatDots(raw);
            updateDynamicZeroSuggestions(raw);
        } else {
            dynamicZeroContainer.innerHTML = '';
            const zeroBox = document.getElementById('dynamic_zero_box');
            if (zeroBox) zeroBox.style.display = 'none';
        }
    }

    salaryInput.addEventListener('input', handleSalaryInput);
    if (btnClear) {
        btnClear.addEventListener('click', function(e) {
            e.preventDefault();
            salaryInput.value = '';
            dynamicZeroContainer.innerHTML = '';
            const zeroBox = document.getElementById('dynamic_zero_box');
            if (zeroBox) zeroBox.style.display = 'none';
            salaryInput.focus();
        });
    }

    function updateMapPreview(address, explicitMapUrl = null) {
        let finalUrl = explicitMapUrl || (workplaceMapUrlInput ? workplaceMapUrlInput.value : '');
        if (!finalUrl && address && address.trim()) {
            finalUrl = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(address.trim());
        }
        if (finalUrl) {
            btnPreviewMap.href = finalUrl;
            btnPreviewMap.style.display = 'inline-flex';
        } else {
            btnPreviewMap.style.display = 'none';
        }
    }

    if (workplaceSelect) {
        workplaceSelect.addEventListener('change', function() {
            if (this.value !== 'custom') {
                workplaceInput.value = this.value;
                const opt = this.options[this.selectedIndex];
                const mapUrl = opt ? (opt.getAttribute('data-map-url') || '') : '';
                if (workplaceMapUrlInput) workplaceMapUrlInput.value = mapUrl;
                if (customMapBox) customMapBox.style.display = 'none';
                updateMapPreview(this.value, mapUrl);
            } else {
                workplaceInput.value = '';
                if (workplaceMapUrlInput) workplaceMapUrlInput.value = '';
                if (customMapBox) customMapBox.style.display = 'block';
                workplaceInput.focus();
            }
        });
    }
    if (workplaceInput) workplaceInput.addEventListener('input', () => updateMapPreview(workplaceInput.value));
    if (workplaceMapUrlInput) {
        workplaceMapUrlInput.addEventListener('input', function() {
            if (this.value.trim()) btnPreviewMap.href = this.value.trim();
            else updateMapPreview(workplaceInput.value);
        });
    }

    function parseTimeFromStr(str) {
        if (!str) return { name: '', start: '08:00', end: '17:00' };
        let name = '';
        let timePart = str;
        const parenMatch = str.match(/^(.*?)\((.*?)\)$/);
        if (parenMatch) {
            name = parenMatch[1].trim();
            timePart = parenMatch[2].trim();
        }
        if (/^[\d\s:hH\-–\.\/]+$/.test(name)) name = '';
        const matches = [...timePart.matchAll(/(\d{1,2})(?:[h:H:](\d{1,2})?)?/g)];
        let start = '08:00';
        let end = '17:00';
        if (matches.length > 0 && matches[0][1]) {
            start = `${String(matches[0][1]).padStart(2, '0')}:${matches[0][2] ? String(matches[0][2]).padStart(2, '0') : '00'}`;
        }
        if (matches.length > 1 && matches[1][1]) {
            end = `${String(matches[1][1]).padStart(2, '0')}:${matches[1][2] ? String(matches[1][2]).padStart(2, '0') : '00'}`;
        }
        return { name, start, end };
    }

    function syncShiftActivePill(val) {
        if (!quickShiftsPillsContainer) return;
        quickShiftsPillsContainer.querySelectorAll('.shift-pill-btn').forEach(pill => {
            const pVal = pill.getAttribute('data-val');
            const match = (pVal && pVal.trim() === (val || '').trim());
            pill.classList.toggle('active', match);
            pill.style.borderColor = match ? '#0d9488' : '#cbd5e1';
            pill.style.backgroundColor = match ? '#0d9488' : '#f8fafc';
            pill.style.color = match ? '#ffffff' : '#334155';
        });
    }

    function syncShiftSelect(val) {
        if (!workShiftSelect) return;
        let matched = false;
        for (let i = 0; i < workShiftSelect.options.length; i++) {
            if (workShiftSelect.options[i].value && workShiftSelect.options[i].value === val) {
                workShiftSelect.selectedIndex = i;
                matched = true;
                break;
            }
        }
        if (!matched) {
            workShiftSelect.value = (val && val.trim()) ? '__custom__' : '';
        }
    }

    function syncCombinedWorkShift() {
        const start = shiftStartTimeInput ? shiftStartTimeInput.value : '08:00';
        const end = shiftEndTimeInput ? shiftEndTimeInput.value : '17:00';
        const name = shiftCustomNameInput ? shiftCustomNameInput.value.trim() : '';
        const combined = name ? `${name} (${start} - ${end})` : `${start} - ${end}`;
        if (workShiftInput) {
            workShiftInput.value = combined;
            clearTimeout(benchmarkDebounceTimer);
            benchmarkDebounceTimer = setTimeout(fetchSalaryBenchmark, 300);
        }
        syncShiftActivePill(combined);
        syncShiftSelect(combined);
    }

    if (quickShiftsPillsContainer) {
        quickShiftsPillsContainer.addEventListener('click', function(e) {
            const pill = e.target.closest('.shift-pill-btn');
            if (!pill) return;
            const parsed = parseTimeFromStr(pill.getAttribute('data-time') || pill.getAttribute('data-val') || '');
            if (shiftStartTimeInput) shiftStartTimeInput.value = parsed.start;
            if (shiftEndTimeInput) shiftEndTimeInput.value = parsed.end;
            if (shiftCustomNameInput) shiftCustomNameInput.value = pill.getAttribute('data-name') || parsed.name;
            syncCombinedWorkShift();
        });
    }

    if (workShiftSelect) {
        workShiftSelect.addEventListener('change', function() {
            if (this.value === '__custom__') {
                if (shiftStartTimeInput) shiftStartTimeInput.focus();
                syncShiftActivePill('');
            } else if (this.value) {
                const opt = this.options[this.selectedIndex];
                const parsed = parseTimeFromStr((opt ? opt.getAttribute('data-time') : '') || this.value);
                if (shiftStartTimeInput) shiftStartTimeInput.value = parsed.start;
                if (shiftEndTimeInput) shiftEndTimeInput.value = parsed.end;
                if (shiftCustomNameInput) shiftCustomNameInput.value = (opt ? opt.getAttribute('data-name') : '') || parsed.name;
                syncCombinedWorkShift();
            } else {
                syncShiftActivePill('');
            }
        });
    }

    if (shiftStartTimeInput) shiftStartTimeInput.addEventListener('change', syncCombinedWorkShift);
    if (shiftEndTimeInput) shiftEndTimeInput.addEventListener('change', syncCombinedWorkShift);
    if (shiftCustomNameInput) shiftCustomNameInput.addEventListener('input', syncCombinedWorkShift);

    function openShiftModal() {
        if (!modalAddShift) return;
        modalAddShift.style.display = 'flex';
        if (modalShiftError) modalShiftError.style.display = 'none';
        if (modalShiftName) { modalShiftName.value = ''; modalShiftName.focus(); }
        if (modalShiftStartTime) modalShiftStartTime.value = '08:00';
        if (modalShiftEndTime) modalShiftEndTime.value = '17:00';
        if (modalShiftDesc) modalShiftDesc.value = '';
    }
    function closeShiftModal() {
        if (modalAddShift) modalAddShift.style.display = 'none';
    }
    if (btnOpenModalShift) btnOpenModalShift.addEventListener('click', openShiftModal);
    if (btnCloseModalShift) btnCloseModalShift.addEventListener('click', closeShiftModal);
    if (btnCancelModalShift) btnCancelModalShift.addEventListener('click', closeShiftModal);
    if (modalAddShift) {
        modalAddShift.addEventListener('click', e => { if (e.target === modalAddShift) closeShiftModal(); });
    }

    if (btnSubmitModalShift) {
        btnSubmitModalShift.addEventListener('click', function() {
            const name = modalShiftName ? modalShiftName.value.trim() : '';
            const startTime = modalShiftStartTime ? modalShiftStartTime.value : '08:00';
            const endTime = modalShiftEndTime ? modalShiftEndTime.value : '17:00';
            const time = `${startTime} - ${endTime}`;
            const desc = modalShiftDesc ? modalShiftDesc.value.trim() : '';

            if (!name && !time) {
                if (modalShiftError) {
                    modalShiftError.textContent = 'Vui lòng nhập tên ca làm hoặc khung giờ làm việc!';
                    modalShiftError.style.display = 'block';
                }
                return;
            }

            btnSubmitModalShift.disabled = true;
            btnSubmitModalShift.innerHTML = '<span>Đang lưu...</span>';

            let baseUrl = (typeof window.APP_URL !== 'undefined' ? window.APP_URL : '');
            if (!baseUrl) {
                const segments = window.location.pathname.split('/').filter(Boolean);
                if (segments.length > 0 && segments[0].toLowerCase() === 'joblink') baseUrl = '/' + segments[0];
            }
            const saveUrl = (baseUrl ? baseUrl.replace(/\/+$/, '') : '') + '/api/employer/shifts/save';

            fetch(saveUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ action: 'add_single', name, start_time: startTime, end_time: endTime, time, description: desc })
            })
            .then(res => res.json())
            .then(data => {
                btnSubmitModalShift.disabled = false;
                btnSubmitModalShift.innerHTML = '<?= icon('check_circle', '', 14) ?> <span>Lưu và áp dụng ngay</span>';
                if (data && data.success) {
                    closeShiftModal();
                    const shiftVal = data.label || (name + (time ? ' (' + time + ')' : ''));
                    const dispName = capitalizeFirst(name || 'Ca mới');
                    const optText = '[' + dispName + ']: ' + time + (desc ? ' - ' + desc : '');

                    if (workShiftSelect) {
                        const customOpt = workShiftSelect.querySelector('option[value="__custom__"]');
                        const newOpt = document.createElement('option');
                        newOpt.value = shiftVal;
                        newOpt.setAttribute('data-name', name);
                        newOpt.setAttribute('data-time', time);
                        newOpt.setAttribute('data-desc', desc);
                        newOpt.textContent = optText;
                        if (customOpt) workShiftSelect.insertBefore(newOpt, customOpt);
                        else workShiftSelect.appendChild(newOpt);
                        workShiftSelect.value = shiftVal;
                    }

                    if (quickShiftsPillsContainer) {
                        const noShiftsHint = document.getElementById('no_shifts_hint');
                        if (noShiftsHint) noShiftsHint.remove();
                        const newPill = document.createElement('button');
                        newPill.type = 'button';
                        newPill.className = 'shift-pill-btn active';
                        newPill.setAttribute('data-val', shiftVal);
                        newPill.setAttribute('data-name', name);
                        newPill.setAttribute('data-time', time);
                        newPill.style.cssText = 'border: 1px solid #0d9488; background: #0d9488; color: #ffffff; padding: 0.25rem 0.6rem; border-radius: 16px; font-size: 0.77rem; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 0.3rem; font-family: inherit;';
                        newPill.innerHTML = `<?= icon('clock', '', 11) ?> <span>${escapeHtml(dispName)}${time ? ' (' + escapeHtml(time) + ')' : ''}</span>`;
                        quickShiftsPillsContainer.appendChild(newPill);
                    }

                    if (shiftStartTimeInput) shiftStartTimeInput.value = startTime;
                    if (shiftEndTimeInput) shiftEndTimeInput.value = endTime;
                    if (shiftCustomNameInput) shiftCustomNameInput.value = name;
                    syncCombinedWorkShift();
                } else if (modalShiftError) {
                    modalShiftError.textContent = (data && data.message) ? data.message : 'Có lỗi xảy ra khi lưu ca làm việc.';
                    modalShiftError.style.display = 'block';
                }
            })
            .catch(() => {
                btnSubmitModalShift.disabled = false;
                btnSubmitModalShift.innerHTML = '<?= icon('check_circle', '', 14) ?> <span>Lưu và áp dụng ngay</span>';
                if (modalShiftError) {
                    modalShiftError.textContent = 'Lỗi kết nối máy chủ. Vui lòng thử lại!';
                    modalShiftError.style.display = 'block';
                }
            });
        });
    }

    function syncFulltimeSchedule() {
        const activeDays = [];
        document.querySelectorAll('.btn-ft-day.active').forEach(b => activeDays.push(b.getAttribute('data-day')));
        const all7 = ['Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7', 'Chủ nhật'];
        const t2_t7 = ['Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7'];
        const t2_t6 = ['Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6'];
        const isMatch = (arr1, arr2) => arr1.length === arr2.length && arr1.every((v, i) => v === arr2[i]);

        let daysText = 'Linh hoạt theo thỏa thuận';
        if (isMatch(activeDays, all7)) daysText = 'Cả tuần (Thứ 2 - Chủ nhật)';
        else if (isMatch(activeDays, t2_t7)) daysText = 'Thứ 2 - Thứ 7';
        else if (isMatch(activeDays, t2_t6)) daysText = 'Thứ 2 - Thứ 6';
        else if (activeDays.length > 0) daysText = activeDays.join(', ');

        const perks = [];
        document.querySelectorAll('.ft-perk-card.active').forEach(card => {
            const cb = card.querySelector('.ft-perk-cb');
            if (cb && cb.checked) perks.push(card.getAttribute('data-label') || cb.value);
        });

        workingDaysInput.value = perks.length > 0 ? `${daysText} (${perks.join('; ')})` : daysText;

        document.querySelectorAll('.btn-ft-preset').forEach(b => {
            const preset = b.getAttribute('data-preset');
            const isCurrent = (preset === '2-6' && isMatch(activeDays, t2_t6))
                || (preset === '2-7' && isMatch(activeDays, t2_t7))
                || (preset === 'all' && isMatch(activeDays, all7));

            if (isCurrent) {
                b.style.background = '#0d9488';
                b.style.borderColor = '#0d9488';
                b.style.color = '#ffffff';
                b.style.fontWeight = '700';
            } else {
                b.style.background = preset === 'all' ? '#eef2ff' : '#f8fafc';
                b.style.borderColor = preset === 'all' ? '#c7d2fe' : '#cbd5e1';
                b.style.color = preset === 'all' ? '#4338ca' : '#334155';
                b.style.fontWeight = '600';
            }
        });
    }

    document.querySelectorAll('.btn-ft-day').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            this.classList.toggle('active');
            const sub = this.querySelector('.ft-day-sub');
            if (sub) sub.textContent = this.classList.contains('active') ? 'Làm' : 'Nghỉ';
            syncFulltimeSchedule();
        });
    });

    document.querySelectorAll('.btn-ft-preset').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const preset = this.getAttribute('data-preset');
            document.querySelectorAll('.btn-ft-day').forEach(b => {
                const day = b.getAttribute('data-day');
                const shouldActive = (preset === '2-6' && ['Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6'].includes(day))
                    || (preset === '2-7' && ['Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7'].includes(day))
                    || (preset === 'all');
                b.classList.toggle('active', shouldActive);
                const sub = b.querySelector('.ft-day-sub');
                if (sub) sub.textContent = shouldActive ? 'Làm' : 'Nghỉ';
            });
            syncFulltimeSchedule();
        });
    });

    document.querySelectorAll('.ft-perk-card').forEach(card => {
        const cb = card.querySelector('.ft-perk-cb');
        if (!cb) return;
        cb.addEventListener('change', () => {
            card.classList.toggle('active', cb.checked);
            syncFulltimeSchedule();
        });
    });

    function createCalendarCell(dayNum, dateStr, monthType, isToday = false) {
        const wrapper = document.createElement('div');
        wrapper.className = 'cal-day-cell';
        const circle = document.createElement('div');
        circle.className = `cal-day-circle ${monthType}` + (isToday ? ' is-today' : '');
        circle.textContent = dayNum;
        circle.setAttribute('data-date', dateStr);
        if (selectedCalendarDates.includes(dateStr)) circle.classList.add('selected');
        circle.addEventListener('click', function(e) {
            e.preventDefault();
            const d = this.getAttribute('data-date');
            if (selectedCalendarDates.includes(d)) {
                selectedCalendarDates = selectedCalendarDates.filter(x => x !== d);
                this.classList.remove('selected');
            } else {
                selectedCalendarDates.push(d);
                this.classList.add('selected');
            }
            updateCalChipsAndBadge();
            syncParttimeSchedule();
        });
        wrapper.appendChild(circle);
        calDaysMatrix.appendChild(wrapper);
    }

    function renderMonthCalendar() {
        if (!calDaysMatrix || !calHeaderTitle) return;
        calHeaderTitle.textContent = `Tháng ${calCurrentMonth + 1} ${calCurrentYear}`;
        calDaysMatrix.innerHTML = '';

        const firstDayIndex = new Date(calCurrentYear, calCurrentMonth, 1).getDay();
        const daysInCurrentMonth = new Date(calCurrentYear, calCurrentMonth + 1, 0).getDate();
        const daysInPrevMonth = new Date(calCurrentYear, calCurrentMonth, 0).getDate();
        const today = new Date();
        const todayStr = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;

        const prevYear = calCurrentMonth === 0 ? calCurrentYear - 1 : calCurrentYear;
        const prevMonth = calCurrentMonth === 0 ? 11 : calCurrentMonth - 1;
        for (let i = firstDayIndex - 1; i >= 0; i--) {
            const d = daysInPrevMonth - i;
            createCalendarCell(d, `${prevYear}-${String(prevMonth + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`, 'adjacent-month');
        }
        for (let d = 1; d <= daysInCurrentMonth; d++) {
            const dateStr = `${calCurrentYear}-${String(calCurrentMonth + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
            createCalendarCell(d, dateStr, 'current-month', dateStr === todayStr);
        }
        const remainingCells = 42 - (firstDayIndex + daysInCurrentMonth);
        const nextYear = calCurrentMonth === 11 ? calCurrentYear + 1 : calCurrentYear;
        const nextMonth = calCurrentMonth === 11 ? 0 : calCurrentMonth + 1;
        for (let d = 1; d <= remainingCells; d++) {
            createCalendarCell(d, `${nextYear}-${String(nextMonth + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`, 'adjacent-month');
        }
        updateCalChipsAndBadge();
    }

    function updateCalChipsAndBadge() {
        if (calSelectedCounterBadge) {
            if (selectedCalendarDates.length === 0) {
                calSelectedCounterBadge.textContent = 'Chưa chọn ngày nào';
                calSelectedCounterBadge.style.background = '#f1f5f9';
                calSelectedCounterBadge.style.color = '#64748b';
                calSelectedCounterBadge.style.borderColor = '#cbd5e1';
            } else {
                calSelectedCounterBadge.textContent = `Đã chọn: ${selectedCalendarDates.length} ngày`;
                calSelectedCounterBadge.style.background = '#f0fdfa';
                calSelectedCounterBadge.style.color = '#0d9488';
                calSelectedCounterBadge.style.borderColor = '#99f6e4';
            }
        }
        if (calChipsContainer && calChipsList) {
            if (selectedCalendarDates.length === 0) {
                calChipsContainer.style.display = 'none';
                calChipsList.innerHTML = '';
            } else {
                calChipsContainer.style.display = 'block';
                calChipsList.innerHTML = '';
                selectedCalendarDates.slice().sort().forEach(dStr => {
                    const p = dStr.split('-');
                    const chip = document.createElement('span');
                    chip.className = 'cal-chip-item';
                    chip.innerHTML = `<span>${p[2]}/${p[1]}/${p[0]}</span> <span class="cal-chip-remove" data-date="${dStr}" title="Bỏ chọn">&times;</span>`;
                    chip.querySelector('.cal-chip-remove').addEventListener('click', function(e) {
                        e.stopPropagation();
                        selectedCalendarDates = selectedCalendarDates.filter(x => x !== dStr);
                        renderMonthCalendar();
                        syncParttimeSchedule();
                    });
                    calChipsList.appendChild(chip);
                });
            }
        }
    }

    function syncParttimeSchedule() {
        if (selectedCalendarDates.length === 0) {
            if (!workingDaysInput.value || workingDaysInput.value.includes('Lịch ngày:')) {
                workingDaysInput.value = 'Xoay ca linh hoạt hàng tuần';
            }
            return;
        }
        const formattedDates = selectedCalendarDates.slice().sort().map(d => {
            const p = d.split('-');
            return `${p[2]}/${p[1]}`;
        });
        workingDaysInput.value = formattedDates.length <= 6
            ? `Lịch ngày: ${formattedDates.join(', ')} (${formattedDates.length} buổi)`
            : `Lịch ngày: ${formattedDates.slice(0, 5).join(', ')}... (Tổng ${formattedDates.length} buổi)`;
    }

    if (btnCalPrev) btnCalPrev.addEventListener('click', e => {
        e.preventDefault();
        calCurrentMonth--;
        if (calCurrentMonth < 0) { calCurrentMonth = 11; calCurrentYear--; }
        renderMonthCalendar();
    });
    if (btnCalNext) btnCalNext.addEventListener('click', e => {
        e.preventDefault();
        calCurrentMonth++;
        if (calCurrentMonth > 11) { calCurrentMonth = 0; calCurrentYear++; }
        renderMonthCalendar();
    });

    document.querySelectorAll('.btn-cal-quick-pick').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const pattern = this.getAttribute('data-pattern');
            const daysInMonth = new Date(calCurrentYear, calCurrentMonth + 1, 0).getDate();
            if (pattern === 'flexible') {
                selectedCalendarDates = [];
                workingDaysInput.value = 'Xoay ca linh hoạt hàng tuần';
                renderMonthCalendar();
                return;
            }
            for (let d = 1; d <= daysInMonth; d++) {
                const dayOfWeek = new Date(calCurrentYear, calCurrentMonth, d).getDay();
                const match = pattern === 'all-month'
                    || (pattern === '2-4-6' && [1, 3, 5].includes(dayOfWeek))
                    || (pattern === '3-5-7' && [2, 4, 6].includes(dayOfWeek))
                    || (pattern === 'weekend' && [0, 6].includes(dayOfWeek));
                if (match) {
                    const dStr = `${calCurrentYear}-${String(calCurrentMonth + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                    if (!selectedCalendarDates.includes(dStr)) selectedCalendarDates.push(dStr);
                }
            }
            renderMonthCalendar();
            syncParttimeSchedule();
        });
    });

    if (btnCalClearAll) {
        btnCalClearAll.addEventListener('click', function(e) {
            e.preventDefault();
            selectedCalendarDates = [];
            renderMonthCalendar();
            workingDaysInput.value = '';
            workingDaysInput.focus();
        });
    }

    function updateTypeDetails() {
        const val = typeSelect.value || 'full_time';
        const cfg = config[val] || config['full_time'];
        salaryLabel.textContent = cfg.label;
        salaryAddon.textContent = cfg.addon;
        if (!salaryInput.value) salaryInput.placeholder = cfg.placeholder;
        fetchSalaryBenchmark();
        handleSalaryInput();

        if (val === 'full_time') {
            scheduleModeBadge.textContent = 'Toàn thời gian (1 tháng)';
            scheduleModeBadge.className = 'badge badge-primary';
            fulltimeBox.style.display = 'block';
            parttimeBox.style.display = 'none';
            if (!workingDaysInput.value || workingDaysInput.value.includes('Lịch ngày:') || workingDaysInput.value.includes('Xoay ca')) {
                syncFulltimeSchedule();
            }
        } else {
            scheduleModeBadge.textContent = val === 'part_time' ? 'Bán thời gian (Tự chọn ngày)' : 'Thời vụ / Ca (Tự chọn ngày)';
            scheduleModeBadge.className = 'badge badge-warning';
            fulltimeBox.style.display = 'none';
            parttimeBox.style.display = 'block';
            renderMonthCalendar();
            if (!workingDaysInput.value || workingDaysInput.value.includes('Thứ 2 - Thứ 7')) {
                syncParttimeSchedule();
            }
        }
    }

    typeSelect.addEventListener('change', () => {
        updateTypeDetails();
        fetchSalaryBenchmark();
    });
    if (jobTitleInput) jobTitleInput.addEventListener('input', () => {
        clearTimeout(benchmarkDebounceTimer);
        benchmarkDebounceTimer = setTimeout(fetchSalaryBenchmark, 300);
    });
    if (jobReqInput) jobReqInput.addEventListener('input', () => {
        clearTimeout(benchmarkDebounceTimer);
        benchmarkDebounceTimer = setTimeout(fetchSalaryBenchmark, 300);
    });

    // Độ tuổi, Giới tính, Kỹ năng, Học vấn, Kinh nghiệm
    const cbNoAgeLimit = document.getElementById('cb_no_age_limit');
    const ageInputsBox = document.getElementById('age_inputs_box');
    const minAgeInput = document.getElementById('min_age_input');
    const maxAgeInput = document.getElementById('max_age_input');

    if (cbNoAgeLimit && ageInputsBox) {
        cbNoAgeLimit.addEventListener('change', function() {
            if (this.checked) {
                ageInputsBox.style.opacity = '0.45';
                ageInputsBox.style.pointerEvents = 'none';
                if (minAgeInput) minAgeInput.value = '';
                if (maxAgeInput) maxAgeInput.value = '';
            } else {
                ageInputsBox.style.opacity = '1';
                ageInputsBox.style.pointerEvents = 'auto';
                if (minAgeInput && !minAgeInput.value) minAgeInput.value = '18';
                if (maxAgeInput && !maxAgeInput.value) maxAgeInput.value = '35';
            }
        });
    }

    document.querySelectorAll('.btn-age-preset').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelectorAll('.btn-age-preset').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            const isAll = this.getAttribute('data-all') === '1';
            if (cbNoAgeLimit) cbNoAgeLimit.checked = isAll;
            if (ageInputsBox) {
                ageInputsBox.style.opacity = isAll ? '0.45' : '1';
                ageInputsBox.style.pointerEvents = isAll ? 'none' : 'auto';
            }
            if (minAgeInput) minAgeInput.value = isAll ? '' : (this.getAttribute('data-min') || '');
            if (maxAgeInput) maxAgeInput.value = isAll ? '' : (this.getAttribute('data-max') || '');
        });
    });

    [minAgeInput, maxAgeInput].forEach(inp => {
        if (inp) inp.addEventListener('input', () => {
            document.querySelectorAll('.btn-age-preset').forEach(b => b.classList.remove('active'));
        });
    });

    const genderInput = document.getElementById('gender_requirement_input');
    document.querySelectorAll('.gender-pill-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelectorAll('.gender-pill-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            if (genderInput) genderInput.value = this.getAttribute('data-val');
        });
    });

    document.querySelectorAll('.req-trait-card').forEach(card => {
        const cb = card.querySelector('input[type="checkbox"]');
        if (cb) cb.addEventListener('change', () => card.classList.toggle('active', cb.checked));
    });

    const expReqSelect = document.getElementById('experience_required_select');
    if (expReqSelect) expReqSelect.addEventListener('change', fetchSalaryBenchmark);
    const eduLevelSelect = document.getElementById('education_level_select');
    if (eduLevelSelect) eduLevelSelect.addEventListener('change', fetchSalaryBenchmark);

    // Khởi tạo giá trị lịch làm việc từ dữ liệu có sẵn
    const initialWorkingDays = workingDaysInput ? workingDaysInput.value : '';
    if (initialWorkingDays) {
        const curType = typeSelect ? typeSelect.value : 'full_time';
        if (curType === 'full_time') {
            if (initialWorkingDays.includes('Thứ 2 - Thứ 6')) {
                document.querySelectorAll('.btn-ft-day').forEach(b => {
                    const act = ['Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6'].includes(b.getAttribute('data-day'));
                    b.classList.toggle('active', act);
                    const sub = b.querySelector('.ft-day-sub');
                    if (sub) sub.textContent = act ? 'Làm' : 'Nghỉ';
                });
            } else if (initialWorkingDays.includes('Cả tuần')) {
                document.querySelectorAll('.btn-ft-day').forEach(b => {
                    b.classList.add('active');
                    const sub = b.querySelector('.ft-day-sub');
                    if (sub) sub.textContent = 'Làm';
                });
            }
            document.querySelectorAll('.ft-perk-card').forEach(card => {
                const cb = card.querySelector('.ft-perk-cb');
                const label = card.getAttribute('data-label') || '';
                if (cb && label) {
                    const isChecked = initialWorkingDays.toLowerCase().includes(label.toLowerCase());
                    cb.checked = isChecked;
                    card.classList.toggle('active', isChecked);
                }
            });
        } else {
            const matches = initialWorkingDays.match(/\b(\d{1,2})\/(\d{1,2})(?:\/(\d{4}))?\b/g);
            if (matches && matches.length > 0) {
                matches.forEach(m => {
                    const p = m.split('/');
                    const dateStr = `${p[2] || calCurrentYear}-${p[1].padStart(2, '0')}-${p[0].padStart(2, '0')}`;
                    if (!selectedCalendarDates.includes(dateStr)) selectedCalendarDates.push(dateStr);
                });
                const firstDateParts = selectedCalendarDates[0].split('-');
                calCurrentYear = parseInt(firstDateParts[0], 10);
                calCurrentMonth = parseInt(firstDateParts[1], 10) - 1;
            }
        }
    }

    renderMonthCalendar();
    updateTypeDetails();
    if (workplaceInput) updateMapPreview(workplaceInput.value);
    if (workShiftInput && workShiftInput.value) {
        const parsed = parseTimeFromStr(workShiftInput.value);
        if (shiftStartTimeInput && !shiftStartTimeInput.value) shiftStartTimeInput.value = parsed.start;
        if (shiftEndTimeInput && !shiftEndTimeInput.value) shiftEndTimeInput.value = parsed.end;
        if (shiftCustomNameInput && !shiftCustomNameInput.value) shiftCustomNameInput.value = parsed.name;
        syncShiftActivePill(workShiftInput.value);
        syncShiftSelect(workShiftInput.value);
    } else {
        syncCombinedWorkShift();
    }
    setTimeout(fetchSalaryBenchmark, 150);
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/user_layout.php';
?>
