<?php
$formatReviewDate = static function ($rawDate) {
    $raw = trim((string)($rawDate ?? ''));
    if ($raw === '' || strpos($raw, '0000-00-00') === 0) {
        return '—';
    }
    $ts = strtotime($raw);
    return $ts ? date('d/m/Y', $ts) : '—';
};

$ratingLabels = [
    1 => '1 sao — Kém, vi phạm cam kết',
    2 => '2 sao — Chưa hài lòng',
    3 => '3 sao — Bình thường',
    4 => '4 sao — Hài lòng',
    5 => '5 sao — Rất hài lòng, thù lao đúng hạn',
];

ob_start();
?>

<style>
.reviews-page-shell {
    display: flex;
    flex-direction: column;
    background: var(--bg-main, #f8fafc);
}

.reviews-zone-header {
    padding: 0.7rem 1.25rem 0.6rem !important;
    background: #ffffff;
    border-bottom: 1px solid var(--slate-200, #e2e8f0);
    flex: 0 0 auto;
}

.reviews-header-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
}

.reviews-header-title {
    font-size: 1.32rem;
    font-weight: 800;
    color: var(--dark, #0f172a);
    margin: 0 0 0.15rem 0;
    line-height: 1.25;
}

.reviews-header-sub {
    color: var(--slate-500, #64748b);
    font-size: 0.84rem;
    margin: 0;
    line-height: 1.35;
}

.reviews-scope-badge {
    background: linear-gradient(135deg, #ecfdf5, #f0fdfa);
    color: #047857;
    border: 1px solid #6ee7b7;
    font-weight: 700;
    font-size: 0.74rem;
    padding: 0.28rem 0.65rem;
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    border-radius: 999px;
    white-space: nowrap;
}

.reviews-workspace-body {
    padding: 0.85rem 1.25rem 0.95rem !important;
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
    min-height: 0;
}

.reviews-grid {
    display: grid;
    grid-template-columns: 320px minmax(0, 1fr);
    gap: 1rem;
    align-items: stretch;
    flex: 1 1 auto;
    min-height: 0;
}

.reviews-card {
    background: #ffffff;
    border: 1px solid var(--slate-200, #e2e8f0);
    border-radius: 12px;
    padding: 1rem 1.1rem;
    margin-bottom: 0 !important;
    display: flex;
    flex-direction: column;
    min-height: 0;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}

.reviews-card-title {
    font-size: 1.02rem;
    font-weight: 700;
    color: var(--dark, #0f172a);
    margin: 0 0 0.8rem 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    flex: 0 0 auto;
}

.reviews-card-title-main {
    display: inline-flex;
    align-items: center;
    gap: 0.42rem;
}

.reviews-count-pill {
    font-size: 0.74rem;
    font-weight: 700;
    color: #0f766e;
    background: #f0fdfa;
    border: 1px solid #99f6e4;
    border-radius: 999px;
    padding: 0.16rem 0.55rem;
}

.reviews-form {
    display: flex;
    flex-direction: column;
    gap: 0.65rem;
    flex: 1 1 auto;
    min-height: 0;
}

.reviews-form .form-group {
    margin-bottom: 0;
}

.reviews-form .form-label {
    font-size: 0.81rem;
    font-weight: 700;
    color: #334155;
    margin-bottom: 0.28rem;
    display: block;
}

.reviews-form .form-control {
    font-size: 0.84rem;
    padding: 0.48rem 0.7rem;
}

.reviews-form textarea.form-control {
    min-height: 74px;
    max-height: 112px;
    resize: vertical;
    line-height: 1.45;
}

.reviews-form-hint {
    color: #64748b;
    font-size: 0.73rem;
    margin-top: 0.25rem;
    display: flex;
    align-items: flex-start;
    gap: 0.3rem;
    line-height: 1.38;
}
.reviews-form-hint svg {
    margin-top: 2px;
    flex-shrink: 0;
}

/* 5-star ascending picker (left -> right: 1 -> 5 stars) */
.star-rating-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    padding: 0.5rem 0.7rem;
}

.star-rating-picker {
    display: flex;
    align-items: flex-end;
    gap: 0.5rem;
}

.star-btn {
    border: none;
    background: transparent;
    padding: 0.15rem 0.22rem;
    cursor: pointer;
    color: #cbd5e1;
    display: inline-flex;
    flex-direction: column;
    align-items: center;
    gap: 2px;
    line-height: 1;
    border-radius: 6px;
    transition: transform 0.14s ease, color 0.14s ease, background-color 0.14s ease;
}

.star-btn:hover {
    transform: translateY(-2px);
    background: rgba(245, 158, 11, 0.08);
}

.star-btn:focus-visible {
    outline: 2px solid #0d9488;
    outline-offset: 2px;
}

.star-btn.is-active {
    color: #f59e0b;
}

.star-btn-num {
    font-size: 0.68rem;
    font-weight: 700;
    color: #94a3b8;
}

.star-btn.is-active .star-btn-num {
    color: #b45309;
}

.star-rating-caption {
    margin-top: 0.35rem;
    font-size: 0.77rem;
    font-weight: 600;
    color: #b45309;
}

/* Table section */
.reviews-table-wrap {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    overflow-x: auto;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    background: #ffffff;
    position: relative;
}

.reviews-history-table {
    width: 100%;
    table-layout: fixed;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 0.78rem;
    color: #334155;
}

.reviews-history-table .rev-col-stt { width: 38px; }
.reviews-history-table .rev-col-job { width: auto; }
.reviews-history-table .rev-col-place { width: 17%; }
.reviews-history-table .rev-col-date { width: 76px; }
.reviews-history-table .rev-col-salary { width: 112px; }
.reviews-history-table .rev-col-score { width: 68px; }
.reviews-history-table .rev-col-content { width: 66px; }

.reviews-history-table thead th {
    position: sticky !important;
    top: 0 !important;
    z-index: 10 !important;
    background: #f8fafc !important;
    color: #475569;
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.015em;
    padding: 0.58rem 0.42rem;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
    white-space: normal;
    line-height: 1.25;
}

.reviews-history-table tbody td {
    padding: 0.6rem 0.42rem;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
    overflow-wrap: break-word;
    word-break: break-word;
}

.reviews-history-table tbody tr:hover {
    background: #f8fafc;
}

.reviews-history-table tbody tr:last-child td {
    border-bottom: none;
}

.rev-col-center {
    text-align: center !important;
}

.rev-col-nowrap {
    white-space: nowrap;
}

.rev-job-title {
    font-weight: 700;
    color: #0f172a;
    line-height: 1.35;
}

.rev-workplace {
    color: #475569;
    line-height: 1.35;
}

.rev-workplace a {
    color: #0f766e;
    font-weight: 600;
    text-decoration: none;
}

.rev-workplace a:hover {
    text-decoration: underline;
}

.rev-salary-text {
    font-weight: 600;
    color: #047857;
    font-size: 0.76rem;
    line-height: 1.3;
    white-space: normal;
    overflow-wrap: break-word;
}

.rev-score-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.22rem;
    padding: 0.2rem 0.48rem;
    border-radius: 999px;
    background: #fffbeb;
    border: 1px solid #fde68a;
    color: #b45309;
    font-weight: 700;
    font-size: 0.74rem;
    white-space: nowrap;
}

.btn-view-review {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.25rem;
    padding: 0.28rem 0.62rem;
    font-size: 0.75rem;
    font-weight: 700;
    color: #0f766e;
    background: #f0fdfa;
    border: 1px solid #99f6e4;
    border-radius: 6px;
    cursor: pointer;
    white-space: nowrap;
    transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}

.btn-view-review:hover {
    background: #0d9488;
    border-color: #0d9488;
    color: #ffffff;
}

.reviews-empty-history {
    flex: 1 1 auto;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 2rem 1rem;
    color: var(--slate-400, #94a3b8);
    border: 1px dashed #cbd5e1;
    border-radius: 9px;
    background: #f8fafc;
}

/* Review detail modal */
.review-detail-modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 99990;
    background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(2px);
    display: none;
    align-items: center;
    justify-content: center;
    padding: 1rem;
}

.review-detail-modal-backdrop.is-open {
    display: flex;
}

.review-detail-modal-dialog {
    width: 100%;
    max-width: 580px;
    max-height: 88vh;
    background: #ffffff;
    border-radius: 14px;
    box-shadow: 0 20px 50px rgba(15, 23, 42, 0.24);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    animation: revModalIn 0.16s ease-out;
}

@keyframes revModalIn {
    from { opacity: 0; transform: translateY(8px) scale(0.98); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}

.review-detail-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.9rem 1.15rem;
    border-bottom: 1px solid #e2e8f0;
    background: #f8fafc;
}

.review-detail-modal-title {
    margin: 0;
    font-size: 1rem;
    font-weight: 800;
    color: #0f172a;
    display: flex;
    align-items: center;
    gap: 0.45rem;
}

.review-detail-modal-close {
    width: 30px;
    height: 30px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #64748b;
    border-radius: 8px;
    font-size: 1.15rem;
    line-height: 1;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.review-detail-modal-close:hover {
    background: #f1f5f9;
    color: #0f172a;
}

.review-detail-modal-body {
    padding: 1rem 1.15rem;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 0.9rem;
}

.review-modal-summary {
    background: linear-gradient(135deg, #f0fdfa, #f8fafc);
    border: 1px solid #ccfbf1;
    border-radius: 10px;
    padding: 0.8rem 0.95rem;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 0.75rem;
}

.review-modal-job {
    font-size: 0.98rem;
    font-weight: 800;
    color: #0f172a;
    margin-bottom: 0.2rem;
}

.review-modal-employer {
    font-size: 0.84rem;
    font-weight: 600;
    color: #0f766e;
}

.review-modal-address {
    font-size: 0.78rem;
    color: #64748b;
    margin-top: 0.2rem;
}

.review-modal-meta-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.55rem 0.9rem;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 0.75rem 0.9rem;
    font-size: 0.82rem;
}

.review-modal-meta-item {
    display: flex;
    flex-direction: column;
    gap: 0.1rem;
}

.review-modal-meta-label {
    font-size: 0.72rem;
    color: #64748b;
    font-weight: 600;
}

.review-modal-meta-val {
    font-weight: 700;
    color: #0f172a;
}

.review-modal-content-box {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 0.8rem 0.95rem;
}

.review-modal-content-label {
    font-size: 0.75rem;
    font-weight: 700;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: 0.02em;
    margin-bottom: 0.4rem;
}

.review-modal-content-text {
    font-size: 0.9rem;
    color: #1e293b;
    line-height: 1.6;
    white-space: pre-wrap;
    word-break: break-word;
    margin: 0;
}

.review-modal-reply-box {
    background: #f0fdfa;
    border: 1px solid #99f6e4;
    border-radius: 10px;
    padding: 0.75rem 0.95rem;
    font-size: 0.84rem;
    color: #115e59;
    white-space: pre-wrap;
    word-break: break-word;
}

.review-detail-modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 0.6rem;
    padding: 0.75rem 1.15rem;
    border-top: 1px solid #e2e8f0;
    background: #f8fafc;
}

@media (min-width: 1025px) {
    .main-content:has(.reviews-page-shell),
    .embedded-content-wrapper:has(.reviews-page-shell) {
        padding: 0 !important;
        overflow: hidden !important;
    }

    .reviews-page-shell {
        height: 100vh;
        overflow: hidden;
    }

    .reviews-form-card {
        overflow-y: auto;
    }
}

@media (max-width: 1024px) {
    .reviews-workspace-body {
        padding: 0.85rem 1rem 1.5rem !important;
    }

    .reviews-grid {
        grid-template-columns: 1fr;
    }

    .reviews-table-wrap {
        max-height: 460px;
    }
}

@media (max-width: 560px) {
    .review-modal-meta-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="reviews-page-shell">
    <div class="workspace-zone-header reviews-zone-header">
        <div class="reviews-header-row">
            <div>
                <h1 class="reviews-header-title">Đánh giá nơi làm việc sau ca</h1>
            </div>
            <span class="reviews-scope-badge">
                <?= icon('sparkle', '', 12) ?> Dành riêng cho Part-time và Thời vụ
            </span>
        </div>
    </div>

    <div class="workspace-zone-body reviews-workspace-body">
        <div class="reviews-grid">
            <!-- Cột trái: Form gửi đánh giá -->
            <div class="reviews-card reviews-form-card">
                <h3 class="reviews-card-title">
                    <span class="reviews-card-title-main"><?= icon('reviews', '', 17) ?> Viết đánh giá mới</span>
                </h3>

                <?php if (!empty($eligibleShifts)): ?>
                    <form action="<?= url('/seeker/reviews/create') ?>" method="POST" class="reviews-form">
                        <div class="form-group">
                            <label class="form-label" for="reviewShiftSelect">Chọn ca làm / nơi làm việc *</label>
                            <select id="reviewShiftSelect" name="request_id" class="form-control" required>
                                <option value="">-- Chọn ca làm đã nhận việc --</option>
                                <?php foreach ($eligibleShifts as $shift): ?>
                                    <?php
                                        $typeName = ($shift['employment_type'] === 'part_time') ? 'Part-time' : 'Thời vụ';
                                        $shiftText = !empty($shift['work_shift']) ? ' (' . $shift['work_shift'] . ')' : '';
                                    ?>
                                    <option value="<?= intval($shift['request_id']) ?>">
                                        [<?= $typeName ?>] <?= htmlspecialchars($shift['employer_name']) ?> — <?= htmlspecialchars($shift['job_title']) ?><?= htmlspecialchars($shiftText) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="reviews-form-hint">
                                <?= icon('check', '', 11) ?> Chỉ liệt kê ca Part-time / Thời vụ đã xác nhận nhận việc.
                            </small>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="reviewCriteriaSelect">Tiêu chí nhận xét *</label>
                            <select id="reviewCriteriaSelect" name="criteria_id" class="form-control" required>
                                <?php foreach ($criteriaList as $crit): ?>
                                    <option value="<?= intval($crit['criteria_id']) ?>"><?= htmlspecialchars($crit['criteria_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Điểm đánh giá ca làm (1 - 5 sao) *</label>
                            <input type="hidden" name="overall_rating" id="overall_rating_input" value="5">
                            <div class="star-rating-box">
                                <div class="star-rating-picker" id="starRatingPicker" role="radiogroup" aria-label="Chọn điểm đánh giá từ 1 đến 5 sao">
                                    <?php
                                        $starSizes = [1 => 15, 2 => 18, 3 => 21, 4 => 24, 5 => 27];
                                        for ($s = 1; $s <= 5; $s++):
                                            $size = $starSizes[$s];
                                    ?>
                                        <button
                                            type="button"
                                            class="star-btn is-active"
                                            data-rating="<?= $s ?>"
                                            role="radio"
                                            aria-checked="<?= $s === 5 ? 'true' : 'false' ?>"
                                            aria-label="<?= $s ?> sao"
                                            title="<?= htmlspecialchars($ratingLabels[$s]) ?>"
                                        >
                                            <svg width="<?= $size ?>" height="<?= $size ?>" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                <path d="M12 2.25l2.92 5.91 6.53.95-4.72 4.6 1.11 6.5L12 17.14l-5.84 3.07 1.11-6.5-4.72-4.6 6.53-.95L12 2.25z"/>
                                            </svg>
                                            <span class="star-btn-num"><?= $s ?></span>
                                        </button>
                                    <?php endfor; ?>
                                </div>
                                <div class="star-rating-caption" id="starRatingCaption">
                                    <?= htmlspecialchars($ratingLabels[5]) ?>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="reviewContentInput">Nội dung nhận xét chi tiết *</label>
                            <textarea id="reviewContentInput" name="review_content" class="form-control" rows="3" required placeholder="Chia sẻ về thù lao ca làm, quản lý ca, đồng nghiệp, môi trường..."></textarea>
                        </div>

                        <div class="form-group">
                            <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.82rem; color: #334155;">
                                <input type="checkbox" name="is_anonymous" value="1">
                                <span>Đánh giá ẩn danh (không hiển thị tên của bạn)</span>
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%; font-weight: 700; padding: 0.56rem 0.9rem;">
                            Gửi đánh giá ca làm việc
                        </button>
                    </form>
                <?php else: ?>
                    <div style="text-align: center; padding: 1.5rem 1rem; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 10px; margin: auto 0;">
                        <div style="width: 44px; height: 44px; background: #ecfdf5; color: #059669; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 0.65rem auto;">
                            <?= icon('briefcase', '', 22) ?>
                        </div>
                        <h4 style="font-size: 0.98rem; font-weight: 700; color: #0f172a; margin-bottom: 0.3rem;">
                            Chưa có ca làm Part-time hoặc thời vụ nào
                        </h4>
                        <p style="font-size: 0.81rem; color: #64748b; line-height: 1.45; margin: 0 auto 1rem auto;">
                            Chỉ áp dụng cho các ca làm <strong>Part-time</strong> hoặc <strong>Thời vụ</strong> đã được xác nhận nhận việc.
                        </p>
                        <a href="<?= url('/jobs?employment_type=part_time') ?>" class="btn btn-primary btn-sm" style="font-weight: 700; display: inline-flex; align-items: center; gap: 0.3rem;">
                            <?= icon('search', '', 13) ?> <span>Tìm việc Part-time và Thời vụ</span>
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Cột phải: Khung lịch sử đánh giá kéo giãn vừa hết chiều cao màn hình -->
            <div class="reviews-card reviews-history-card">
                <h3 class="reviews-card-title">
                    <span class="reviews-card-title-main">Lịch sử đánh giá của bạn</span>
                    <span class="reviews-count-pill"><?= count($myReviews) ?> đánh giá</span>
                </h3>

                <?php if (empty($myReviews)): ?>
                    <div class="reviews-empty-history">
                        <div style="margin-bottom: 0.45rem; color: #94a3b8;"><?= icon('reviews', '', 28) ?></div>
                        <p style="margin: 0; font-size: 0.88rem;">Bạn chưa gửi đánh giá nào.</p>
                    </div>
                <?php else: ?>
                    <div class="reviews-table-wrap">
                        <table class="reviews-history-table" data-no-sticky="1">
                            <colgroup>
                                <col class="rev-col-stt">
                                <col class="rev-col-job">
                                <col class="rev-col-place">
                                <col class="rev-col-date">
                                <col class="rev-col-date">
                                <col class="rev-col-date">
                                <col class="rev-col-salary">
                                <col class="rev-col-score">
                                <col class="rev-col-content">
                            </colgroup>
                            <thead>
                                <tr>
                                    <th class="rev-col-center">STT</th>
                                    <th>Tên công việc</th>
                                    <th>Nơi làm việc</th>
                                    <th class="rev-col-center">Bắt đầu</th>
                                    <th class="rev-col-center">Kết thúc</th>
                                    <th class="rev-col-center">Ngày ĐG</th>
                                    <th>Mức lương</th>
                                    <th class="rev-col-center">Số điểm</th>
                                    <th class="rev-col-center">Nội dung</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($myReviews as $idx => $rev): ?>
                                    <?php
                                        $onboarding = [];
                                        if (!empty($rev['onboarding_details'])) {
                                            $decoded = json_decode($rev['onboarding_details'], true);
                                            if (is_array($decoded)) {
                                                $onboarding = $decoded;
                                            }
                                        }

                                        $jobTitle = trim((string)($rev['job_title'] ?? ''));
                                        if ($jobTitle === '') {
                                            $jobTitle = 'Ca làm Part-time / Thời vụ';
                                        }

                                        $workplaceName = trim((string)($rev['employer_name'] ?? '—'));
                                        $workplaceAddr = trim((string)($onboarding['workplace'] ?? $rev['workplace_address'] ?? ''));

                                        $startDateRaw = $onboarding['start_date'] ?? $rev['applied_at'] ?? '';
                                        $endDateRaw = $onboarding['end_date'] ?? $rev['status_updated_at'] ?? $rev['application_deadline'] ?? '';

                                        $startDate = $formatReviewDate($startDateRaw);
                                        $endDate = $formatReviewDate($endDateRaw);
                                        $reviewDate = $formatReviewDate($rev['created_at'] ?? '');

                                        $salaryText = !empty($rev['salary_amount'])
                                            ? formatSalary($rev['salary_amount'], $rev['employment_type'] ?? 'part_time')
                                            : 'Thỏa thuận';

                                        $ratingInt = max(1, min(5, intval($rev['overall_rating'] ?? 0)));

                                        $modalPayload = [
                                            'job_title' => $jobTitle,
                                            'employer_name' => $workplaceName,
                                            'employer_url' => !empty($rev['employer_id']) ? url('/employers/' . intval($rev['employer_id'])) : '',
                                            'workplace_address' => $workplaceAddr,
                                            'start_date' => $startDate,
                                            'end_date' => $endDate,
                                            'review_date' => $reviewDate,
                                            'salary' => $salaryText,
                                            'rating' => $ratingInt,
                                            'criteria_name' => trim((string)($rev['criteria_name'] ?? 'Ca làm')),
                                            'is_anonymous' => !empty($rev['is_anonymous']),
                                            'review_content' => (string)($rev['review_content'] ?? ''),
                                            'reply_content' => (string)($rev['reply_content'] ?? ''),
                                        ];
                                    ?>
                                    <tr>
                                        <td class="rev-col-center" style="font-weight: 700; color: #64748b;"><?= $idx + 1 ?></td>
                                        <td>
                                            <div class="rev-job-title"><?= htmlspecialchars($jobTitle) ?></div>
                                        </td>
                                        <td>
                                            <div class="rev-workplace">
                                                <?php if (!empty($rev['employer_id'])): ?>
                                                    <a href="<?= url('/employers/' . intval($rev['employer_id'])) ?>" data-title="<?= htmlspecialchars($workplaceName) ?>" title="Xem hồ sơ doanh nghiệp">
                                                        <?= htmlspecialchars($workplaceName) ?>
                                                    </a>
                                                <?php else: ?>
                                                    <?= htmlspecialchars($workplaceName) ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="rev-col-nowrap"><?= htmlspecialchars($startDate) ?></td>
                                        <td class="rev-col-nowrap"><?= htmlspecialchars($endDate) ?></td>
                                        <td class="rev-col-nowrap"><?= htmlspecialchars($reviewDate) ?></td>
                                        <td class="rev-salary-text"><?= htmlspecialchars($salaryText) ?></td>
                                        <td class="rev-col-center">
                                            <span class="rev-score-pill">
                                                <?= icon('star_fill', '', 11) ?> <?= $ratingInt ?>/5
                                            </span>
                                        </td>
                                        <td class="rev-col-center">
                                            <button
                                                type="button"
                                                class="btn-view-review js-open-review-modal"
                                                data-review="<?= htmlspecialchars(json_encode($modalPayload, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>"
                                            >
                                                Xem
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Dialog hiển thị đầy đủ nội dung đánh giá -->
<div class="review-detail-modal-backdrop" id="reviewDetailModal" role="dialog" aria-modal="true" aria-labelledby="reviewModalHeading">
    <div class="review-detail-modal-dialog">
        <div class="review-detail-modal-header">
            <h4 class="review-detail-modal-title" id="reviewModalHeading">
                <?= icon('reviews', '', 17) ?>
                <span>Chi tiết đánh giá ca làm</span>
            </h4>
            <button type="button" class="review-detail-modal-close" id="reviewModalCloseBtn" aria-label="Đóng">&times;</button>
        </div>
        <div class="review-detail-modal-body">
            <div class="review-modal-summary">
                <div>
                    <div class="review-modal-job" id="modalJobTitle">—</div>
                    <div class="review-modal-employer" id="modalEmployerName">—</div>
                    <div class="review-modal-address" id="modalWorkplaceAddr" style="display: none;"></div>
                </div>
                <span class="rev-score-pill" id="modalRatingBadge" style="font-size: 0.84rem; padding: 0.3rem 0.68rem;">
                    ★ 5/5
                </span>
            </div>

            <div class="review-modal-meta-grid">
                <div class="review-modal-meta-item">
                    <span class="review-modal-meta-label">Ngày bắt đầu</span>
                    <span class="review-modal-meta-val" id="modalStartDate">—</span>
                </div>
                <div class="review-modal-meta-item">
                    <span class="review-modal-meta-label">Ngày kết thúc</span>
                    <span class="review-modal-meta-val" id="modalEndDate">—</span>
                </div>
                <div class="review-modal-meta-item">
                    <span class="review-modal-meta-label">Mức lương</span>
                    <span class="review-modal-meta-val" id="modalSalary" style="color: #047857;">—</span>
                </div>
                <div class="review-modal-meta-item">
                    <span class="review-modal-meta-label">Ngày đánh giá</span>
                    <span class="review-modal-meta-val" id="modalReviewDate">—</span>
                </div>
                <div class="review-modal-meta-item">
                    <span class="review-modal-meta-label">Tiêu chí nhận xét</span>
                    <span class="review-modal-meta-val" id="modalCriteriaName">—</span>
                </div>
                <div class="review-modal-meta-item">
                    <span class="review-modal-meta-label">Chế độ hiển thị</span>
                    <span class="review-modal-meta-val" id="modalVisibility">—</span>
                </div>
            </div>

            <div class="review-modal-content-box">
                <div class="review-modal-content-label">Nội dung đánh giá đầy đủ</div>
                <p class="review-modal-content-text" id="modalReviewContent"></p>
            </div>

            <div class="review-modal-reply-box" id="modalReplyBox" style="display: none;">
                <strong>Phản hồi từ nhà tuyển dụng:</strong>
                <div id="modalReplyContent" style="margin-top: 0.25rem;"></div>
            </div>
        </div>
        <div class="review-detail-modal-footer">
            <a href="#" id="modalEmployerLink" class="btn btn-outline btn-sm" style="display: none;">Xem doanh nghiệp</a>
            <button type="button" class="btn btn-primary btn-sm" id="reviewModalDoneBtn" style="font-weight: 700;">Đóng</button>
        </div>
    </div>
</div>

<script>
(function () {
    // 1. 5-star ascending picker (left 1 -> right 5)
    var ratingInput = document.getElementById('overall_rating_input');
    var picker = document.getElementById('starRatingPicker');
    var caption = document.getElementById('starRatingCaption');
    var ratingTexts = <?= json_encode($ratingLabels, JSON_UNESCAPED_UNICODE) ?>;

    if (ratingInput && picker) {
        var stars = Array.prototype.slice.call(picker.querySelectorAll('.star-btn'));

        function paintStars(value) {
            stars.forEach(function (btn) {
                var r = parseInt(btn.getAttribute('data-rating'), 10);
                btn.classList.toggle('is-active', r <= value);
            });
            if (caption) {
                caption.textContent = ratingTexts[value] || (value + ' sao');
            }
        }

        function commitRating(value) {
            var next = Math.max(1, Math.min(5, parseInt(value, 10) || 5));
            ratingInput.value = String(next);
            stars.forEach(function (btn) {
                var r = parseInt(btn.getAttribute('data-rating'), 10);
                btn.setAttribute('aria-checked', r === next ? 'true' : 'false');
            });
            paintStars(next);
        }

        stars.forEach(function (btn) {
            btn.addEventListener('mouseenter', function () {
                paintStars(parseInt(btn.getAttribute('data-rating'), 10));
            });
            btn.addEventListener('click', function () {
                commitRating(btn.getAttribute('data-rating'));
            });
            btn.addEventListener('keydown', function (e) {
                var cur = parseInt(ratingInput.value, 10) || 5;
                if (e.key === 'ArrowRight' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    var up = Math.min(5, cur + 1);
                    commitRating(up);
                    stars[up - 1].focus();
                } else if (e.key === 'ArrowLeft' || e.key === 'ArrowDown') {
                    e.preventDefault();
                    var down = Math.max(1, cur - 1);
                    commitRating(down);
                    stars[down - 1].focus();
                }
            });
        });

        picker.addEventListener('mouseleave', function () {
            paintStars(parseInt(ratingInput.value, 10) || 5);
        });

        commitRating(ratingInput.value);
    }

    // 2. Review detail dialog
    var modal = document.getElementById('reviewDetailModal');
    var closeBtn = document.getElementById('reviewModalCloseBtn');
    var doneBtn = document.getElementById('reviewModalDoneBtn');

    function closeReviewModal() {
        if (modal) {
            modal.classList.remove('is-open');
        }
    }

    function openReviewModal(data) {
        if (!modal || !data) return;

        document.getElementById('modalJobTitle').textContent = data.job_title || '—';
        document.getElementById('modalEmployerName').textContent = data.employer_name || '—';

        var addrEl = document.getElementById('modalWorkplaceAddr');
        if (data.workplace_address) {
            addrEl.textContent = 'Địa chỉ: ' + data.workplace_address;
            addrEl.style.display = 'block';
        } else {
            addrEl.style.display = 'none';
        }

        var ratingVal = parseInt(data.rating, 10) || 5;
        document.getElementById('modalRatingBadge').textContent = '★ ' + ratingVal + '/5 sao';
        document.getElementById('modalStartDate').textContent = data.start_date || '—';
        document.getElementById('modalEndDate').textContent = data.end_date || '—';
        document.getElementById('modalSalary').textContent = data.salary || 'Thỏa thuận';
        document.getElementById('modalReviewDate').textContent = data.review_date || '—';
        document.getElementById('modalCriteriaName').textContent = data.criteria_name || 'Ca làm';
        document.getElementById('modalVisibility').textContent = data.is_anonymous ? 'Đánh giá ẩn danh' : 'Hiển thị tên của bạn';
        document.getElementById('modalReviewContent').textContent = data.review_content || '';

        var replyBox = document.getElementById('modalReplyBox');
        if (data.reply_content && data.reply_content.trim() !== '') {
            document.getElementById('modalReplyContent').textContent = data.reply_content;
            replyBox.style.display = 'block';
        } else {
            replyBox.style.display = 'none';
        }

        var empLink = document.getElementById('modalEmployerLink');
        if (data.employer_url) {
            empLink.setAttribute('href', data.employer_url);
            empLink.setAttribute('data-title', data.employer_name || 'Hồ sơ doanh nghiệp');
            empLink.style.display = 'inline-flex';
        } else {
            empLink.style.display = 'none';
        }

        modal.classList.add('is-open');
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-open-review-modal');
        if (!btn) return;
        try {
            var payload = JSON.parse(btn.getAttribute('data-review') || '{}');
            openReviewModal(payload);
        } catch (err) {
            console.error('Review modal parse error:', err);
        }
    });

    if (closeBtn) closeBtn.addEventListener('click', closeReviewModal);
    if (doneBtn) doneBtn.addEventListener('click', closeReviewModal);
    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) {
                closeReviewModal();
            }
        });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal && modal.classList.contains('is-open')) {
            closeReviewModal();
        }
    });
})();
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/user_layout.php';
?>
