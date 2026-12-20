<?php
$extraCss = ['css/applications/employer_applications.css', 'css/jobs/ai_matching.css'];
$activeSubTab = (($_GET['tab'] ?? 'applicants') === 'ai_recommendations') ? 'ai_recommendations' : 'applicants';

// Chỉ hiển thị ghi chú địa chỉ khi tin tuyển dụng dùng địa chỉ phụ / chi nhánh khác trụ sở chính
$mainAddress = trim((string)($employer['address'] ?? ''));
$jobAddress = trim((string)($job['workplace_address'] ?? ''));
$employerBranches = !empty($employer['branches']) ? json_decode($employer['branches'], true) : [];
if (!is_array($employerBranches)) {
    $employerBranches = [];
}
$normalizeAddress = function ($val) {
    return mb_strtolower(preg_replace('/\s+/u', ' ', trim((string)$val)), 'UTF-8');
};
$secondaryAddressNote = '';
if ($jobAddress !== '' && $mainAddress !== '' && $normalizeAddress($jobAddress) !== $normalizeAddress($mainAddress)) {
    $matchedBranchName = '';
    foreach ($employerBranches as $br) {
        if (!empty($br['address']) && $normalizeAddress($br['address']) === $normalizeAddress($jobAddress)) {
            $matchedBranchName = trim((string)($br['name'] ?? ''));
            break;
        }
    }
    $secondaryAddressNote = $matchedBranchName !== '' ? ($matchedBranchName . ' — ' . $jobAddress) : $jobAddress;
}

ob_start();
?>

<style>
.ejc-page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1.1rem;
    flex-wrap: wrap;
    gap: 0.85rem;
}
.ejc-page-title {
    font-size: 1.48rem;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 0.35rem 0;
    line-height: 1.28;
}
.ejc-meta-row {
    color: #475569;
    font-size: 0.88rem;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.55rem 0.9rem;
    flex-wrap: wrap;
}
.ejc-meta-item {
    display: inline-flex;
    align-items: center;
    gap: 0.32rem;
    font-weight: 600;
    color: #334155;
}
.ejc-meta-item svg {
    color: #0d9488;
    flex-shrink: 0;
}
.ejc-secondary-addr-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.16rem 0.58rem;
    border-radius: 999px;
    background: #fffbeb;
    border: 1px solid #fde68a;
    color: #92400e;
    font-size: 0.78rem;
    font-weight: 600;
}
.ejc-header-actions {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}
/* Thanh tab riêng biệt (không dùng .btn để tránh bị ghi đè chữ trắng từ style.css) */
.ejc-tabs-bar {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    border-bottom: 1px solid #e2e8f0;
    margin-bottom: 1rem;
    flex-wrap: wrap;
}
.ejc-tab-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.48rem;
    padding: 0.68rem 1rem;
    background: transparent;
    border: none;
    border-bottom: 2.5px solid transparent;
    margin-bottom: -1px;
    color: #475569;
    font-size: 0.88rem;
    font-weight: 700;
    font-family: inherit;
    cursor: pointer;
    text-decoration: none;
    transition: color 0.15s ease, background-color 0.15s ease, border-color 0.15s ease;
    border-radius: 8px 8px 0 0;
    white-space: nowrap;
}
.ejc-tab-btn svg {
    color: #64748b;
    flex-shrink: 0;
}
.ejc-tab-btn:hover {
    color: #0f766e;
    background: #f8fafc;
}
.ejc-tab-btn:hover svg {
    color: #0d9488;
}
.ejc-tab-btn.is-active {
    color: #0f766e;
    background: #f0fdfa;
    border-bottom-color: #0d9488;
}
.ejc-tab-btn.is-active svg {
    color: #0d9488;
}
.ejc-tab-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 22px;
    height: 20px;
    padding: 0 0.42rem;
    border-radius: 999px;
    font-size: 0.74rem;
    font-weight: 800;
    background: #f1f5f9;
    color: #475569;
    font-variant-numeric: tabular-nums;
}
.ejc-tab-btn.is-active .ejc-tab-count {
    background: #0d9488;
    color: #ffffff;
}
/* Thanh tìm kiếm, lọc và sắp xếp */
.ejc-filter-bar {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    flex-wrap: wrap;
    margin-bottom: 0.85rem;
}
.ejc-search-wrap {
    position: relative;
    flex: 1 1 250px;
    min-width: 210px;
}
.ejc-search-icon {
    position: absolute;
    left: 0.72rem;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    pointer-events: none;
    display: inline-flex;
    align-items: center;
}
.ejc-filter-input,
.ejc-filter-select {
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
.ejc-filter-input {
    width: 100%;
    padding-left: 2.2rem;
}
.ejc-filter-select {
    min-width: 165px;
    cursor: pointer;
}
.ejc-filter-input:focus,
.ejc-filter-select:focus {
    border-color: #0d9488;
    box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.12);
}
.ejc-reset-btn {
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
.ejc-reset-btn:hover {
    border-color: #94a3b8;
    background: #f1f5f9;
    color: #0f172a;
}
.ejc-result-count {
    font-size: 0.8rem;
    font-weight: 600;
    color: #64748b;
    white-space: nowrap;
    margin-left: auto;
}
/* Bảng hiển thị trực tiếp, không bọc card ngoài */
.ejc-table-wrap {
    width: 100%;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    overflow-x: clip !important;
    overflow-y: visible !important;
}
.ejc-table {
    width: 100%;
    margin: 0;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 0.85rem;
}
.ejc-table thead th {
    position: -webkit-sticky;
    position: sticky;
    top: var(--ejc-sticky-top, 0px);
    z-index: 35;
    background: #f8fafc;
    color: #334155;
    font-size: 0.78rem;
    font-weight: 700;
    padding: 0.72rem 0.65rem;
    border-bottom: 2px solid #e2e8f0;
    box-shadow: 0 2px 5px rgba(15, 23, 42, 0.04);
    white-space: nowrap;
}
.ejc-table thead th:first-child {
    border-top-left-radius: 11px;
}
.ejc-table thead th:last-child {
    border-top-right-radius: 11px;
    text-align: right;
}
.ejc-table tbody td {
    padding: 0.72rem 0.65rem;
    vertical-align: middle;
    border-bottom: 1px solid #f1f5f9;
}
.ejc-table tbody tr.ejc-applicant-row:hover td {
    background: #f8fafc;
}
.ejc-table tbody tr:last-child td,
.ejc-table tbody tr.is-last-visible td {
    border-bottom: none;
}
.ejc-table tbody tr.is-last-visible td:first-child {
    border-bottom-left-radius: 11px;
}
.ejc-table tbody tr.is-last-visible td:last-child {
    border-bottom-right-radius: 11px;
}
.ejc-action-td {
    text-align: right;
    white-space: nowrap;
}
/* Gọn hóa thẻ đánh giá AI ở Tab 2 */
.ejc-ai-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 1rem;
}
.ejc-ai-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1rem 1.05rem;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.ejc-ai-card:hover {
    border-color: #99f6e4;
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.06);
}
.ejc-ai-card.is-high {
    border-color: #99f6e4;
}
.ejc-ai-summary-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    padding: 0.62rem 0.75rem;
    margin-bottom: 0.75rem;
    font-size: 0.78rem;
    display: flex;
    flex-direction: column;
    gap: 0.4rem;
}
.ejc-ai-line {
    display: flex;
    align-items: flex-start;
    gap: 0.42rem;
    line-height: 1.4;
    color: #334155;
}
.ejc-ai-dot {
    width: 7px;
    height: 7px;
    border-radius: 999px;
    margin-top: 0.36rem;
    flex-shrink: 0;
}
.ejc-ai-dot.is-pass { background: #10b981; }
.ejc-ai-dot.is-warn { background: #f59e0b; }
@media (max-width: 960px) {
    .ejc-table-wrap {
        overflow-x: auto !important;
    }
    .ejc-table {
        min-width: 820px;
    }
}
</style>

<!-- HEADER THÔNG TIN TIN TUYỂN DỤNG (GỌN GÀNG: LƯƠNG, HẠN NỘP, ĐỊA CHỈ PHỤ NẾU CÓ) -->
<div class="ejc-page-header">
    <div>
        <h1 class="ejc-page-title"><?= htmlspecialchars($job['job_title']) ?></h1>
        <p class="ejc-meta-row">
            <span class="ejc-meta-item">
                <?= icon('dollar', '', 14) ?>
                <span><?= formatSalary($job['salary_amount'], $job['employment_type']) ?></span>
            </span>
            <span style="color: #cbd5e1;">·</span>
            <span class="ejc-meta-item">
                <?= icon('calendar', '', 14) ?>
                <span>Hạn: <?= date('d/m/Y', strtotime($job['application_deadline'])) ?></span>
            </span>
            <?php if ($secondaryAddressNote !== ''): ?>
                <span class="ejc-secondary-addr-pill" title="Tin tuyển dụng này áp dụng tại địa chỉ phụ / chi nhánh">
                    <?= icon('map_pin', '', 12) ?>
                    <span>Địa chỉ phụ: <?= htmlspecialchars($secondaryAddressNote) ?></span>
                </span>
            <?php endif; ?>
        </p>
    </div>
    <div class="ejc-header-actions">
        <a href="<?= url('/jobs/' . $job['job_post_id']) ?>" class="btn btn-outline btn-sm workspace-nav-link" data-title="Tin: <?= htmlspecialchars($job['job_title']) ?>">
            <?= icon('search', '', 14) ?> Xem tin ngoài sàn
        </a>
        <a href="<?= url('/employer/jobs/edit/' . $job['job_post_id']) ?>" class="btn btn-outline btn-sm">
            <?= icon('sliders', '', 14) ?> Chỉnh sửa tin
        </a>
    </div>
</div>

<!-- TAB NAVIGATION: NGƯỜI LAO ĐỘNG ĐÃ NỘP vs GỢI Ý NGƯỜI LAO ĐỘNG TỪ AI -->
<div class="ejc-tabs-bar" role="tablist" aria-label="Danh sách ứng viên cho tin tuyển dụng">
    <button type="button"
            class="ejc-tab-btn<?= $activeSubTab === 'applicants' ? ' is-active' : '' ?>"
            id="ejcTabBtnApplicants"
            data-ejc-tab="applicants"
            role="tab"
            aria-selected="<?= $activeSubTab === 'applicants' ? 'true' : 'false' ?>"
            aria-controls="ejcPanelApplicants">
        <?= icon('applications', '', 15) ?>
        <span>Người lao động đã nộp hồ sơ</span>
        <span class="ejc-tab-count"><?= count($applications) ?></span>
    </button>
    <button type="button"
            class="ejc-tab-btn<?= $activeSubTab === 'ai_recommendations' ? ' is-active' : '' ?>"
            id="ejcTabBtnAi"
            data-ejc-tab="ai_recommendations"
            role="tab"
            aria-selected="<?= $activeSubTab === 'ai_recommendations' ? 'true' : 'false' ?>"
            aria-controls="ejcPanelAi">
        <?= icon('zap', '', 15) ?>
        <span>Người lao động do AI đề xuất</span>
        <span class="ejc-tab-count"><?= count($aiRecommendations) ?></span>
    </button>
</div>

<!-- ========================================================================= -->
<!-- TAB 1: NGƯỜI LAO ĐỘNG ĐÃ NỘP HỒ SƠ CHO TIN NÀY                           -->
<!-- ========================================================================= -->
<div id="ejcPanelApplicants" role="tabpanel" aria-labelledby="ejcTabBtnApplicants"<?= $activeSubTab !== 'applicants' ? ' style="display: none;"' : '' ?>>
    <div class="ejc-filter-bar" role="search" aria-label="Tìm kiếm và sắp xếp ứng viên đã nộp">
        <div class="ejc-search-wrap">
            <span class="ejc-search-icon" aria-hidden="true">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </span>
            <input type="text" id="ejcSearchInput" class="ejc-filter-input" placeholder="Tìm ứng viên, SĐT, email, kỹ năng..." autocomplete="off">
        </div>

        <select id="ejcStatusFilter" class="ejc-filter-select" aria-label="Lọc theo trạng thái">
            <option value="all">Tất cả trạng thái</option>
            <option value="pending">Chờ duyệt</option>
            <option value="scheduled">Đã hẹn PV</option>
            <option value="awaiting_result">Chờ kết quả PV</option>
            <option value="accepted">Đã duyệt / Đậu PV</option>
            <option value="invited">Đã gửi lời mời</option>
            <option value="rejected">Đã từ chối</option>
        </select>

        <select id="ejcSortSelect" class="ejc-filter-select" aria-label="Sắp xếp ứng viên">
            <option value="date_desc">Sắp xếp: Mới nộp nhất</option>
            <option value="date_asc">Nộp sớm nhất</option>
            <option value="score_desc">Độ phù hợp AI (Cao → Thấp)</option>
            <option value="score_asc">Độ phù hợp AI (Thấp → Cao)</option>
            <option value="exp_desc">Kinh nghiệm (Nhiều → Ít)</option>
            <option value="name_asc">Tên ứng viên (A → Z)</option>
        </select>

        <button type="button" id="ejcResetBtn" class="ejc-reset-btn" style="display: none;">Đặt lại</button>
        <span id="ejcResultCount" class="ejc-result-count" style="display: none;"></span>
    </div>

    <div class="table-responsive ejc-table-wrap" id="ejcApplicantsTableWrap">
        <table class="table ejc-table">
            <thead>
                <tr>
                    <th>Người lao động</th>
                    <th>Độ phù hợp AI</th>
                    <th>Kinh nghiệm &amp; Kỹ năng</th>
                    <th>Email &amp; SĐT</th>
                    <th>Ngày nộp</th>
                    <th>Trạng thái</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody id="ejcApplicantsTbody">
                <?php if (empty($applications)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: var(--slate-400); padding: 3rem 1rem;">
                            <div style="margin-bottom: 0.5rem; color: var(--slate-400);"><?= icon('inbox', '', 36) ?></div>
                            <div style="font-weight: 600; color: #475569; margin-bottom: 0.25rem;">Chưa có người lao động nào nộp hồ sơ vào tin này</div>
                            <div style="font-size: 0.85rem; color: #94a3b8; margin-bottom: 1rem;">Bạn có thể chuyển qua tab <strong>"Người lao động do AI đề xuất"</strong> để chủ động gửi lời mời làm việc ngay!</div>
                            <button type="button" class="btn btn-primary btn-sm js-switch-to-ai-tab">Xem danh sách AI đề xuất</button>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php
                        $appsList = array_values($applications);
                        $totalApps = count($appsList);
                    ?>
                    <?php foreach ($appsList as $aIdx => $app): ?>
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
                            if ($isAccepted) {
                                $filterStatusKey = 'accepted';
                            } elseif ($isRejected) {
                                $filterStatusKey = 'rejected';
                            } elseif ($isPastMeeting) {
                                $filterStatusKey = 'awaiting_result';
                            } elseif ($hasMeeting) {
                                $filterStatusKey = 'scheduled';
                            } elseif (($app['request_status'] ?? '') === 'invited') {
                                $filterStatusKey = 'invited';
                            } else {
                                $filterStatusKey = 'pending';
                            }
                            $partnerAccountId = intval($app['seeker_account_id'] ?? ($app['account_id'] ?? 0));
                            $expYears = intval($app['years_of_experience'] ?? 0);
                            $aiScore = isset($app['ai_match_score']) ? intval($app['ai_match_score']) : -1;
                            $appliedTs = !empty($app['applied_at']) ? strtotime($app['applied_at']) : 0;
                            $searchBlob = implode(' ', array_filter([
                                $app['seeker_name'] ?? '',
                                $app['phone_number'] ?? '',
                                $app['email'] ?? '',
                                $app['skills'] ?? '',
                                implode(' ', $app['ai_matched_skills'] ?? []),
                                $expYears > 0 ? ($expYears . ' năm kinh nghiệm') : 'chưa có kinh nghiệm',
                            ]));
                        ?>
                        <tr class="ejc-applicant-row<?= $aIdx === $totalApps - 1 ? ' is-last-visible' : '' ?>"
                            data-orig-index="<?= $aIdx ?>"
                            data-search="<?= htmlspecialchars($searchBlob) ?>"
                            data-name="<?= htmlspecialchars($app['seeker_name'] ?? '') ?>"
                            data-status="<?= $filterStatusKey ?>"
                            data-score="<?= $aiScore ?>"
                            data-exp="<?= $expYears ?>"
                            data-applied-ts="<?= $appliedTs ?>">
                            <td style="min-width: 185px;">
                                <div style="display: flex; align-items: center; gap: 0.7rem;">
                                    <img src="<?= htmlspecialchars(getAvatarUrl($app['seeker_avatar'] ?? '', 'JOB_SEEKER', $app['gender'] ?? '')) ?>" alt="avatar" style="width: 38px; height: 38px; border-radius: 50%; object-fit: cover; border: 1px solid #e2e8f0; flex-shrink: 0;" onerror="this.onerror=null; this.src='<?= getAvatarUrl('', 'JOB_SEEKER', $app['gender'] ?? '') ?>';">
                                    <div>
                                        <a href="<?= url('/employer/candidates/' . $app['seeker_id'] . '?job_id=' . $job['job_post_id']) ?>" class="workspace-nav-link" data-title="Hồ sơ: <?= htmlspecialchars($app['seeker_name']) ?>" style="font-weight: 700; color: #0d9488; text-decoration: none;" title="Xem hồ sơ và thông tin % tương thích">
                                            <span><?= htmlspecialchars($app['seeker_name']) ?></span>
                                        </a>
                                        <div style="font-size: 0.75rem; color: #64748b;">
                                            <?= htmlspecialchars($app['gender'] ?? 'Nam/Nữ') ?> · <?= !empty($app['date_of_birth']) ? (date('Y') - date('Y', strtotime($app['date_of_birth']))) . ' tuổi' : '' ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if (isset($app['ai_match_score'])): ?>
                                    <span class="ai-match-badge <?= $app['ai_match_level'] ?? 'medium' ?>"
                                          onclick="showCandidateMatchBreakdown(<?= $app['ai_match_score'] ?>, '<?= htmlspecialchars($app['seeker_name']) ?>', '<?= htmlspecialchars($job['job_title']) ?>', <?= htmlspecialchars(json_encode($app['ai_matched_skills'] ?? [])) ?>)"
                                          style="cursor: pointer; font-size: 0.75rem; padding: 0.25rem 0.55rem; display: inline-flex; align-items: center; gap: 0.25rem;"
                                          title="Bấm vào % để xem lý do đánh giá tương thích">
                                        <?= icon('ai', '', 12) ?> <?= $app['ai_match_score'] ?>%
                                    </span>
                                    <?php if (!empty($app['ai_matched_skills'])): ?>
                                        <div style="font-size: 0.72rem; color: #059669; margin-top: 0.25rem; max-width: 140px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: flex; align-items: center; gap: 0.2rem;" title="<?= htmlspecialchars(implode(', ', $app['ai_matched_skills'])) ?>">
                                            <?= icon('check', '', 10) ?> <?= htmlspecialchars(implode(', ', array_slice($app['ai_matched_skills'], 0, 2))) ?>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span style="font-size: 0.8rem; color: #94a3b8;">--</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span style="font-size: 0.82rem; font-weight: 600; color: #334155;">
                                    <?= $expYears > 0 ? ($expYears . ' năm kinh nghiệm') : 'Chưa có kinh nghiệm' ?>
                                </span>
                                <?php if (!empty($app['skills'])): ?>
                                    <div style="font-size: 0.75rem; color: #64748b; margin-top: 0.2rem; max-width: 185px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($app['skills']) ?>">
                                        <?= htmlspecialchars($app['skills']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span style="font-weight: 600; color: #0f172a; font-size: 0.85rem;"><?= htmlspecialchars($app['phone_number']) ?></span><br>
                                <span style="font-size: 0.78rem; color: #64748b;"><?= htmlspecialchars($app['email']) ?></span>
                            </td>
                            <td style="color: #475569; font-size: 0.82rem; white-space: nowrap;">
                                <?= date('d/m/Y H:i', strtotime($app['applied_at'])) ?>
                            </td>
                            <td>
                                <?php if ($isAccepted): ?>
                                    <?php $jcDec = $app['seeker_decision'] ?? 'pending_confirm'; ?>
                                    <?php if ($jcDec === 'declined'): ?>
                                        <span class="badge badge-danger" style="font-size: 0.75rem;">UV đã từ chối nhận việc</span>
                                    <?php elseif ($jcDec === 'pending_confirm'): ?>
                                        <span class="badge badge-primary" style="font-size: 0.75rem;"><?= icon('clock', '', 12) ?> Đậu PV · Chờ UV xác nhận</span>
                                    <?php else: ?>
                                        <span class="badge badge-success" style="font-size: 0.75rem;"><?= icon('check', '', 12) ?> Đã chốt đi làm (100%)</span>
                                    <?php endif; ?>
                                <?php elseif ($isRejected): ?>
                                    <span class="badge badge-danger" style="font-size: 0.75rem;">Đã từ chối (Hẹn dịp sau)</span>
                                <?php elseif ($isPastMeeting): ?>
                                    <span class="badge" style="background: #e0e7ff; color: #3730a3; font-size: 0.75rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.2rem;">
                                        <?= icon('target', '', 12) ?> 75% Chờ kết quả PV
                                    </span>
                                    <?php if ($isOverdue): ?>
                                        <div style="font-size: 0.7rem; color: #b91c1c; font-weight: 700; margin-top: 0.2rem; background: #fef2f2; border: 1px solid #fecaca; padding: 0.1rem 0.35rem; border-radius: 4px; display: inline-flex; align-items: center; gap: 0.2rem;">
                                            <?= icon('alert_triangle', '', 11) ?> Quá hạn phản hồi (&gt;3 ngày)
                                        </div>
                                    <?php elseif ($daysLeft !== null): ?>
                                        <div style="font-size: 0.7rem; color: #d97706; font-weight: 600; margin-top: 0.2rem; background: #fffbeb; border: 1px solid #fde68a; padding: 0.1rem 0.35rem; border-radius: 4px; display: inline-flex; align-items: center; gap: 0.2rem;">
                                            <?= icon('clock', '', 11) ?> Còn <?= $daysLeft > 0 ? $daysLeft . ' ngày' : 'hôm nay' ?>
                                        </div>
                                    <?php endif; ?>
                                <?php elseif ($hasMeeting): ?>
                                    <span class="badge badge-primary" style="font-size: 0.75rem; display: inline-flex; align-items: center; gap: 0.2rem;">
                                        <?= icon('calendar', '', 12) ?> 50% Đã hẹn PV (<?= date('d/m/Y', strtotime($app['meeting_date'])) ?>)
                                    </span>
                                <?php elseif ($app['request_status'] === 'invited'): ?>
                                    <span class="badge" style="background:#e0f2fe; color:#0369a1; font-weight:600; font-size:0.75rem;">Đã gửi lời mời</span>
                                <?php else: ?>
                                    <span class="badge badge-warning" style="font-size: 0.75rem;">25% Chờ duyệt</span>
                                <?php endif; ?>
                            </td>
                            <td class="ejc-action-td">
                                <div class="em-menustrip-wrap">
                                    <button type="button" class="em-menustrip-trigger js-menustrip-btn" aria-haspopup="menu" aria-expanded="false">
                                        <span>Thao tác</span>
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                    </button>
                                    <div class="em-menustrip-menu" role="menu">
                                        <a href="<?= url('/employer/candidates/' . $app['seeker_id'] . '?job_id=' . $job['job_post_id']) ?>" class="em-menustrip-item is-info workspace-nav-link" data-title="Hồ sơ: <?= htmlspecialchars($app['seeker_name']) ?>" role="menuitem">
                                            <?= icon('user', '', 14) ?> <span>Xem hồ sơ chi tiết (%)</span>
                                        </a>

                                        <?php if ($isAccepted): ?>
                                            <a href="<?= url('/employer/messages?partner_id=' . $partnerAccountId) ?>" class="em-menustrip-item is-primary" role="menuitem">
                                                <?= icon('chat', '', 14) ?> <span>Nhắn tin trao đổi</span>
                                            </a>
                                            <button type="button" class="em-menustrip-item is-violet btn-open-schedule-modal"
                                                    data-request-id="<?= $app['request_id'] ?>"
                                                    data-seeker-id="<?= $app['seeker_id'] ?>"
                                                    data-seeker-name="<?= htmlspecialchars($app['seeker_name']) ?>"
                                                    data-seeker-account-id="<?= $partnerAccountId ?>"
                                                    role="menuitem">
                                                <?= icon('calendar', '', 14) ?> <span>Chốt lịch phỏng vấn (AI)</span>
                                            </button>
                                        <?php elseif ($isRejected): ?>
                                            <button type="button" class="em-menustrip-item is-success btn-open-accept-modal"
                                                    data-request-id="<?= $app['request_id'] ?>"
                                                    data-seeker-name="<?= htmlspecialchars($app['seeker_name']) ?>"
                                                    data-job-title="<?= htmlspecialchars($job['job_title']) ?>"
                                                    data-workplace="<?= htmlspecialchars($job['workplace_address'] ?? '') ?>"
                                                    role="menuitem">
                                                <?= icon('check', '', 14) ?> <span>Duyệt lại nhận việc</span>
                                            </button>
                                            <a href="<?= url('/employer/messages?partner_id=' . $partnerAccountId) ?>" class="em-menustrip-item is-primary" role="menuitem">
                                                <?= icon('chat', '', 14) ?> <span>Nhắn tin trao đổi</span>
                                            </a>
                                        <?php else: ?>
                                            <button type="button" class="em-menustrip-item is-success btn-open-accept-modal"
                                                    data-request-id="<?= $app['request_id'] ?>"
                                                    data-seeker-name="<?= htmlspecialchars($app['seeker_name']) ?>"
                                                    data-job-title="<?= htmlspecialchars($job['job_title']) ?>"
                                                    data-workplace="<?= htmlspecialchars($job['workplace_address'] ?? '') ?>"
                                                    role="menuitem">
                                                <?= icon('check', '', 14) ?> <span>Duyệt nhận việc</span>
                                            </button>

                                            <a href="<?= url('/employer/messages?partner_id=' . $partnerAccountId . '&seeker_id=' . ($app['seeker_id'] ?? 0) . '&request_id=' . $app['request_id'] . '&job_id=' . $job['job_post_id'] . '&open_meeting_modal=1') ?>" class="em-menustrip-item is-violet" role="menuitem">
                                                <?= icon('calendar', '', 14) ?> <span>Hẹn lịch phỏng vấn</span>
                                            </a>

                                            <a href="<?= url('/employer/messages?partner_id=' . $partnerAccountId) ?>" class="em-menustrip-item is-primary" role="menuitem">
                                                <?= icon('chat', '', 14) ?> <span>Nhắn tin trao đổi</span>
                                            </a>

                                            <div class="em-menustrip-divider"></div>
                                            <form action="<?= url('/employer/applications/update/' . $app['request_id']) ?>" method="POST">
                                                <input type="hidden" name="status" value="rejected">
                                                <button type="button" class="em-menustrip-item is-danger" data-reject-prompt="lý do Từ chối Người lao động (JobLink sẽ gửi thư cảm ơn và lưu hồ sơ hẹn dịp sau)" role="menuitem">
                                                    <?= icon('x', '', 14) ?> <span>Từ chối hồ sơ</span>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr id="ejcEmptyFilterRow" style="display: none;">
                        <td colspan="7" style="text-align: center; color: #64748b; padding: 2.5rem 1rem; font-size: 0.9rem;">
                            Không tìm thấy ứng viên nào phù hợp với điều kiện lọc.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ========================================================================= -->
<!-- TAB 2: AI ĐỀ XUẤT NGƯỜI LAO ĐỘNG PHÙ HỢP (2 CHIỀU)                       -->
<!-- ========================================================================= -->
<div id="ejcPanelAi" role="tabpanel" aria-labelledby="ejcTabBtnAi"<?= $activeSubTab !== 'ai_recommendations' ? ' style="display: none;"' : '' ?>>
    <div class="ejc-filter-bar" role="search" aria-label="Tìm kiếm và sắp xếp ứng viên do AI đề xuất">
        <div class="ejc-search-wrap">
            <span class="ejc-search-icon" aria-hidden="true">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </span>
            <input type="text" id="ejcAiSearchInput" class="ejc-filter-input" placeholder="Tìm ứng viên theo tên, kỹ năng, khu vực..." autocomplete="off">
        </div>

        <select id="ejcAiSortSelect" class="ejc-filter-select" aria-label="Sắp xếp ứng viên gợi ý">
            <option value="score_desc">Sắp xếp: Độ phù hợp AI cao nhất</option>
            <option value="exp_desc">Kinh nghiệm (Nhiều → Ít)</option>
            <option value="trust_desc">Điểm uy tín cao nhất</option>
            <option value="name_asc">Tên ứng viên (A → Z)</option>
        </select>

        <button type="button" id="ejcAiResetBtn" class="ejc-reset-btn" style="display: none;">Đặt lại</button>
        <span id="ejcAiResultCount" class="ejc-result-count" style="display: none;"></span>
    </div>

    <div class="ejc-ai-grid" id="ejcAiGrid">
        <?php if (empty($aiRecommendations)): ?>
            <div style="grid-column: 1 / -1; text-align: center; padding: 3rem 1rem; color: #64748b; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px;">
                Chưa có dữ liệu người lao động phù hợp trong hệ thống.
            </div>
        <?php else: ?>
            <?php foreach (array_values($aiRecommendations) as $rIdx => $rec): ?>
                <?php
                    $recExp = intval($rec['years_of_experience'] ?? 0);
                    $recScore = intval($rec['ai_match_score'] ?? 0);
                    $recTrust = intval($rec['trust_score'] ?? 80);
                    $recSearchBlob = implode(' ', array_filter([
                        $rec['full_name'] ?? '',
                        $rec['address'] ?? '',
                        implode(' ', $rec['ai_matched_skills'] ?? []),
                        $rec['skills'] ?? '',
                    ]));
                ?>
                <div class="ejc-ai-card candidate-eval-card<?= $recScore >= 85 ? ' is-high' : '' ?>"
                     data-orig-index="<?= $rIdx ?>"
                     data-search="<?= htmlspecialchars($recSearchBlob) ?>"
                     data-name="<?= htmlspecialchars($rec['full_name'] ?? '') ?>"
                     data-score="<?= $recScore ?>"
                     data-exp="<?= $recExp ?>"
                     data-trust="<?= $recTrust ?>">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.7rem; gap: 0.5rem;">
                            <div style="display: flex; gap: 0.7rem; align-items: center; min-width: 0;">
                                <img src="<?= htmlspecialchars(getAvatarUrl($rec['avatar_url'] ?? '', 'JOB_SEEKER', $rec['gender'] ?? '')) ?>" alt="avatar" style="width: 44px; height: 44px; border-radius: 50%; object-fit: cover; border: 1.5px solid #0d9488; flex-shrink: 0;" onerror="this.onerror=null; this.src='<?= getAvatarUrl('', 'JOB_SEEKER', $rec['gender'] ?? '') ?>';">
                                <div style="min-width: 0;">
                                    <a href="<?= url('/employer/candidates/' . $rec['seeker_id'] . '?job_id=' . $job['job_post_id']) ?>" class="workspace-nav-link" data-title="Hồ sơ: <?= htmlspecialchars($rec['full_name']) ?>" style="font-weight: 700; font-size: 0.96rem; color: #0f172a; text-decoration: none; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="Xem hồ sơ ứng viên">
                                        <?= htmlspecialchars($rec['full_name']) ?>
                                    </a>
                                    <div style="font-size: 0.76rem; color: #64748b;">
                                        <?= htmlspecialchars($rec['gender'] ?? 'Nam/Nữ') ?> · <?= !empty($rec['date_of_birth']) ? (date('Y') - date('Y', strtotime($rec['date_of_birth']))) . ' tuổi' : '' ?> · <?= $recExp ?> năm KN
                                    </div>
                                </div>
                            </div>
                            <span class="ai-match-badge <?= $rec['ai_match_level'] ?? 'medium' ?> btn-candidate-score-info"
                                  data-score="<?= $recScore ?>"
                                  data-level="<?= htmlspecialchars($rec['ai_match_label'] ?? 'Phù hợp') ?>"
                                  data-name="<?= htmlspecialchars($rec['full_name']) ?>"
                                  data-job="<?= htmlspecialchars($job['job_title']) ?>"
                                  data-matched="<?= htmlspecialchars(json_encode($rec['ai_matched_skills'] ?? [])) ?>"
                                  data-missing="<?= htmlspecialchars(json_encode($rec['ai_missing_skills'] ?? [])) ?>"
                                  data-breakdown="<?= htmlspecialchars(json_encode($rec['ai_breakdown'] ?? [])) ?>"
                                  data-reasons="<?= htmlspecialchars(json_encode($rec['ai_reasons'] ?? [])) ?>"
                                  data-exp="<?= $recExp ?>"
                                  data-edu="<?= htmlspecialchars($rec['education_level'] ?? 'Phổ thông') ?>"
                                  data-address="<?= htmlspecialchars($rec['address'] ?? 'Bình Dương') ?>"
                                  onclick="showScoreModalFromCard(this)"
                                  style="font-size: 0.78rem; padding: 0.28rem 0.56rem; display: inline-flex; align-items: center; gap: 0.25rem; cursor: pointer; flex-shrink: 0;"
                                  title="Bấm vào % để xem lý do tương thích">
                                <?= icon('ai', '', 12) ?> <?= $recScore ?>%
                            </span>
                        </div>

                        <div style="display: flex; gap: 0.45rem; flex-wrap: wrap; margin-bottom: 0.7rem;">
                            <span class="badge" style="background: #f1f5f9; color: #334155; font-size: 0.74rem; display: inline-flex; align-items: center; gap: 0.25rem;">
                                <?= icon('star', '', 12) ?> Uy tín: <strong><?= $recTrust ?>/100</strong>
                            </span>
                            <?php if (!empty($rec['address'])): ?>
                                <span class="badge" style="background: #f8fafc; color: #64748b; font-size: 0.74rem; display: inline-flex; align-items: center; gap: 0.25rem; max-width: 100%; overflow: hidden; text-overflow: ellipsis;">
                                    <?= icon('map_pin', '', 12) ?> <?= htmlspecialchars($rec['address']) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="ejc-ai-summary-box">
                            <div class="ejc-ai-line">
                                <span class="ejc-ai-dot is-pass"></span>
                                <span>
                                    <strong style="color: #0f172a;">Điểm mạnh:</strong>
                                    <?= !empty($rec['ai_matched_skills']) ? htmlspecialchars(implode(', ', array_slice($rec['ai_matched_skills'], 0, 3))) : 'Tiêu chí chung phù hợp' ?> · <?= $recExp ?> năm KN
                                </span>
                            </div>
                            <div class="ejc-ai-line">
                                <span class="ejc-ai-dot is-warn"></span>
                                <span>
                                    <strong style="color: #0f172a;">Lưu ý:</strong>
                                    <?= !empty($rec['ai_missing_skills']) ? htmlspecialchars(implode(', ', array_slice($rec['ai_missing_skills'], 0, 3))) : (!empty($rec['ai_reasons']) ? htmlspecialchars($rec['ai_reasons'][count($rec['ai_reasons']) - 1]) : 'Không có thiếu sót lớn') ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div style="border-top: 1px solid #f1f5f9; padding-top: 0.65rem; display: flex; justify-content: flex-end; align-items: center; gap: 0.5rem;">
                        <?php if (($rec['request_status'] ?? '') === 'invited'): ?>
                            <span class="badge" style="background: #e0f2fe; color: #0369a1; font-weight: 600; font-size: 0.76rem; display: inline-flex; align-items: center; gap: 0.25rem;">
                                <?= icon('clock', '', 12) ?> Đã gửi lời mời
                            </span>
                        <?php elseif (($rec['request_status'] ?? '') === 'accepted' || ($rec['request_status'] ?? '') === 'invitation_accepted'): ?>
                            <span class="badge badge-success" style="font-size: 0.76rem; display: inline-flex; align-items: center; gap: 0.25rem;">
                                <?= icon('check', '', 12) ?> Đã kết nối
                            </span>
                        <?php elseif (($rec['request_status'] ?? '') === 'pending'): ?>
                            <span class="badge badge-warning" style="font-size: 0.76rem; display: inline-flex; align-items: center; gap: 0.25rem;">
                                <?= icon('mail', '', 12) ?> Đã nộp hồ sơ
                            </span>
                        <?php else: ?>
                            <button type="button" class="btn btn-primary btn-sm btn-open-invite-modal"
                                    data-seeker-id="<?= $rec['seeker_id'] ?>"
                                    data-seeker-name="<?= htmlspecialchars($rec['full_name']) ?>"
                                    data-job-id="<?= $job['job_post_id'] ?>"
                                    data-job-title="<?= htmlspecialchars($job['job_title']) ?>"
                                    style="padding: 0.34rem 0.75rem; font-size: 0.8rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.25rem;">
                                <?= icon('target', '', 13) ?> Mời nhận việc
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <div id="ejcAiEmptyFilter" style="display: none; grid-column: 1 / -1; text-align: center; padding: 2.5rem 1rem; color: #64748b; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px;">
                Không tìm thấy người lao động gợi ý nào phù hợp.
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- MODAL GỬI LỜI MỜI NHẬN VIỆC (EMPLOYER INVITE CANDIDATE) -->
<div id="inviteCandidateModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #fff; border-radius: 12px; max-width: 500px; width: 100%; padding: 1.5rem; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 0.75rem;">
            <h3 style="margin: 0; font-size: 1.15rem; color: #0f172a; display: flex; align-items: center; gap: 0.4rem;">
                <?= icon('target', '', 18) ?> Gửi lời mời nhận việc
            </h3>
            <button type="button" id="closeInviteModalBtn" style="background: none; border: none; font-size: 1.25rem; cursor: pointer; color: #94a3b8;">&times;</button>
        </div>

        <form action="<?= url('/employer/candidates/invite') ?>" method="POST">
            <input type="hidden" name="seeker_id" id="modalSeekerId">
            <input type="hidden" name="job_post_id" id="modalJobId">

            <div style="margin-bottom: 1rem;">
                <label style="font-size: 0.85rem; font-weight: 700; color: #334155; display: block; margin-bottom: 0.35rem;">Người lao động được mời:</label>
                <div id="modalSeekerName" style="font-weight: 700; color: #0d9488; font-size: 1rem;"></div>
            </div>

            <div style="margin-bottom: 1rem;">
                <label style="font-size: 0.85rem; font-weight: 700; color: #334155; display: block; margin-bottom: 0.35rem;">Vị trí công việc:</label>
                <div id="modalJobTitle" style="color: #0f172a; font-weight: 600; font-size: 0.92rem;"></div>
            </div>

            <div style="margin-bottom: 1.25rem;">
                <label style="font-size: 0.85rem; font-weight: 700; color: #334155; display: block; margin-bottom: 0.35rem;">Lời nhắn từ nhà tuyển dụng (tùy chọn):</label>
                <textarea name="invitation_note" rows="3" class="form-control" placeholder="Ví dụ: Công ty Becamex rất ấn tượng với hồ sơ của bạn và muốn mời bạn vào phỏng vấn ca làm việc..." style="width: 100%; padding: 0.6rem; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.88rem;"></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                <button type="button" id="cancelInviteModalBtn" class="btn btn-outline">Hủy bỏ</button>
                <button type="submit" class="btn btn-primary" style="font-weight: 700;">Gửi lời mời ngay</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL CHỐT LỊCH PHỎNG VẤN VỚI AI GỢI Ý NGÀY/GIỜ RẢNH (SMART SCHEDULE) -->
<div id="smartScheduleModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #fff; border-radius: 12px; max-width: 580px; width: 100%; padding: 1.5rem; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2); max-height: 90vh; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 0.75rem;">
            <h3 style="margin: 0; font-size: 1.15rem; color: #0f172a; display: flex; align-items: center; gap: 0.4rem;">
                <?= icon('ai', '', 18) ?> AI Gợi Ý Khung giờ phỏng vấn Rảnh
            </h3>
            <button type="button" id="closeScheduleModalBtn" style="background: none; border: none; font-size: 1.25rem; cursor: pointer; color: #94a3b8;">&times;</button>
        </div>

        <div style="font-size: 0.88rem; color: #475569; margin-bottom: 1rem;">
            Người lao động: <strong id="schedSeekerName" style="color: #0d9488;"></strong>
        </div>

        <!-- KHU VỰC SLOT AI GỢI Ý TRỐNG LỊCH CHỐNG TRÙNG (THANH NGANG TIMELINE) -->
        <div style="margin-bottom: 1.25rem;">
            <div style="font-size: 0.82rem; font-weight: 700; color: #334155; margin-bottom: 0.5rem; display: flex; align-items: center; justify-content: space-between;">
                <span style="display: flex; align-items: center; gap: 0.35rem;">
                    <?= icon('calendar', '', 15) ?>
                    <span>Khung giờ AI đề xuất trống lịch (Bấm mốc để chọn):</span>
                </span>
                <span style="font-size: 0.72rem; color: #0d9488; background: #f0fdfa; border: 1px solid #99f6e4; padding: 2px 8px; border-radius: 999px; font-weight: 600;">
                    Chống trùng lịch
                </span>
            </div>

            <div id="aiSlotsLoading" style="text-align: center; padding: 1.25rem; color: #64748b; font-size: 0.85rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                Đang phân tích lịch phỏng vấn của 2 bên qua AI...
            </div>

            <div id="aiTimelineWrapper" style="display: none; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 0.85rem 0.75rem; box-shadow: inset 0 1px 2px rgba(0,0,0,0.02);">
                <!-- Khung thanh ngang timeline -->
                <div style="position: relative; padding: 0 0.5rem;">
                    <!-- Đường ray ngang xám -->
                    <div id="aiTimelineBgBar" style="position: absolute; height: 3px; background: #cbd5e1; top: 38px; z-index: 1; border-radius: 2px;"></div>
                    <!-- Đường ray tiến trình đang chọn (active fill) -->
                    <div id="aiTimelineActiveBar" style="position: absolute; height: 3px; background: #0d9488; top: 38px; z-index: 2; border-radius: 2px; transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);"></div>
                    <!-- Các mốc timeline -->
                    <div id="aiTimelineNodes" style="position: relative; z-index: 3; display: flex; justify-content: space-between; align-items: flex-start;"></div>
                </div>

                <!-- Thẻ thông tin chi tiết mốc đang chọn -->
                <div id="aiActiveSlotDetail" style="margin-top: 0.75rem; padding: 0.6rem 0.85rem; background: #ffffff; border: 1px solid #ccfbf1; border-left: 4px solid #0d9488; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                    <div style="flex: 1; min-width: 0;">
                        <div style="font-size: 0.84rem; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                            <span style="color: #0d9488; font-weight: 800; display: inline-flex; align-items: center; gap: 0.25rem;"><?= icon('check', '', 13) ?> Mốc đang chọn:</span>
                            <span id="aiActiveSlotLabel" style="color: #0f172a;"></span>
                        </div>
                        <div id="aiActiveSlotReason" style="font-size: 0.75rem; color: #059669; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"></div>
                    </div>
                    <span style="font-size: 0.72rem; color: #0f766e; background: #f0fdfa; border: 1px solid #99f6e4; padding: 0.25rem 0.55rem; border-radius: 6px; white-space: nowrap; font-weight: 600; flex-shrink: 0;">
                        Đã tự điền form
                    </span>
                </div>
            </div>

            <!-- Fallback khi không có slot -->
            <div id="aiSlotsEmpty" style="display: none; color: #64748b; font-size: 0.82rem; padding: 0.85rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; text-align: center;">
                Không có khung giờ rảnh đối chiếu tự động. Vui lòng chọn ngày giờ thủ công bên dưới.
            </div>
        </div>

        <!-- FORM LÊN LỊCH CHÍNH THỨC -->
        <form action="<?= url('/employer/meetings/store') ?>" method="POST" id="scheduleMeetingForm">
            <input type="hidden" name="request_id" id="schedRequestId">

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 0.75rem;">
                <div>
                    <label style="font-size: 0.82rem; font-weight: 700; color: #334155; display: block; margin-bottom: 0.25rem;">Ngày phỏng vấn *</label>
                    <input type="date" name="meeting_date" id="schedDateInput" class="form-control" required style="width: 100%; padding: 0.5rem; border-radius: 6px; border: 1px solid #cbd5e1;">
                </div>
                <div>
                    <label style="font-size: 0.82rem; font-weight: 700; color: #334155; display: block; margin-bottom: 0.25rem;">Giờ bắt đầu *</label>
                    <input type="time" name="start_time" id="schedStartTimeInput" class="form-control" required style="width: 100%; padding: 0.5rem; border-radius: 6px; border: 1px solid #cbd5e1;">
                </div>
            </div>

            <div style="margin-bottom: 0.75rem;">
                <label style="font-size: 0.82rem; font-weight: 700; color: #334155; display: block; margin-bottom: 0.25rem;">
                    Khoảng ngày dự kiến phỏng vấn (để người lao động chủ động thời gian chuẩn bị và dời lịch nếu bận)
                </label>
                <input type="text" name="interview_range" class="form-control" placeholder="Ví dụ: <?= date('d/m/Y', strtotime('+1 day')) ?> - <?= date('d/m/Y', strtotime('+4 days')) ?>" value="<?= date('d/m/Y', strtotime('+1 day')) ?> - <?= date('d/m/Y', strtotime('+4 days')) ?>" style="width: 100%; padding: 0.5rem; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.85rem;">
            </div>

            <div style="margin-bottom: 0.75rem;">
                <label style="font-size: 0.82rem; font-weight: 700; color: #334155; display: block; margin-bottom: 0.25rem;">Hình thức phỏng vấn *</label>
                <select name="meeting_format" class="form-control" style="width: 100%; padding: 0.5rem; border-radius: 6px; border: 1px solid #cbd5e1;">
                    <option value="offline">Trực tiếp tại văn phòng / cơ sở</option>
                    <option value="online">Trực tuyến (Google Meet / Zoom / Zalo)</option>
                </select>
            </div>

            <div style="margin-bottom: 0.75rem;">
                <label style="font-size: 0.82rem; font-weight: 700; color: #334155; display: block; margin-bottom: 0.25rem;">Địa điểm hoặc Link meeting *</label>
                <input type="text" name="location_or_meeting_link" class="form-control" required value="<?= htmlspecialchars($job['workplace_address'] ?? 'Văn phòng Công ty') ?>" style="width: 100%; padding: 0.5rem; border-radius: 6px; border: 1px solid #cbd5e1;">
            </div>

            <div style="margin-bottom: 0.75rem;">
                <label style="font-size: 0.82rem; font-weight: 700; color: #334155; display: block; margin-bottom: 0.25rem;">
                    Cẩm nang hướng dẫn người lao động chuẩn bị trước buổi phỏng vấn:
                </label>
                <textarea name="prep_guide" rows="2" class="form-control" placeholder="Ví dụ: Tìm hiểu thông tin công ty, chuẩn bị phần tự giới thiệu bản thân, cập nhật hồ sơ cá nhân..." style="width: 100%; padding: 0.5rem; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.85rem;">Tìm hiểu thông tin công ty và vị trí tuyển dụng. Chuẩn bị phần giới thiệu kinh nghiệm bản thân và mang theo CCCD/bản in thông tin đến phỏng vấn.</textarea>
            </div>

            <div style="margin-bottom: 1.25rem;">
                <label style="font-size: 0.82rem; font-weight: 700; color: #334155; display: block; margin-bottom: 0.25rem;">Ghi chú thêm:</label>
                <textarea name="meeting_note" rows="2" class="form-control" placeholder="Mang theo CCCD/VNeID, trang phục lịch sự..." style="width: 100%; padding: 0.5rem; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.85rem;"></textarea>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center;">
                <a href="#" id="directChatLink" target="_blank" class="btn btn-outline btn-sm" style="color: #0d9488; border-color: #0d9488; display: inline-flex; align-items: center; gap: 0.25rem;">
                    <?= icon('chat', '', 14) ?> Nhắn tin riêng
                </a>
                <div style="display: flex; gap: 0.5rem;">
                    <button type="button" id="cancelScheduleModalBtn" class="btn btn-outline btn-sm">Đóng</button>
                    <button type="submit" class="btn btn-primary btn-sm" style="font-weight: 700;">Xác nhận lên lịch</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL DUYỆT NHẬN VIỆC và THIẾT LẬP HÀNH TRANG BUỔI ĐẦU ĐI LÀM (ONBOARDING) -->
<!-- ========================================================================= -->
<div id="acceptOnboardingModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); z-index: 10001; justify-content: center; align-items: center; padding: 1rem; backdrop-filter: blur(4px);">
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
                <input type="text" name="workplace" id="acceptWorkplace" class="form-control" required value="<?= htmlspecialchars($job['workplace_address'] ?? '') ?>" placeholder="Địa chỉ cơ sở làm việc, tầng, phòng tiếp nhận..." style="width: 100%; padding: 0.5rem; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.88rem;">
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
                <button type="button" id="cancelAcceptModalBtn" class="btn btn-outline btn-sm">Hủy bỏ</button>
                <button type="submit" class="btn btn-success btn-sm" style="font-weight: 700; background: #059669; border-color: #059669; padding: 0.5rem 1.25rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                    <?= icon('check_circle', '', 14) ?> Xác nhận nhận việc và Gửi cẩm nang (100%)
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 0A. CHUYỂN TAB TỨC THÌ GIỮA ỨNG VIÊN ĐÃ NỘP & AI ĐỀ XUẤT
    const tabBtns = document.querySelectorAll('.ejc-tab-btn');
    const panelApplicants = document.getElementById('ejcPanelApplicants');
    const panelAi = document.getElementById('ejcPanelAi');

    function switchEjcTab(tabKey) {
        const isAi = (tabKey === 'ai_recommendations');
        tabBtns.forEach(btn => {
            const active = btn.getAttribute('data-ejc-tab') === (isAi ? 'ai_recommendations' : 'applicants');
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        if (panelApplicants) panelApplicants.style.display = isAi ? 'none' : '';
        if (panelAi) panelAi.style.display = isAi ? '' : 'none';
        closeActiveMenuStrip();

        try {
            const u = new URL(window.location.href);
            u.searchParams.set('tab', isAi ? 'ai_recommendations' : 'applicants');
            window.history.replaceState({}, '', u.toString());
        } catch (e) {}
    }

    tabBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            switchEjcTab(this.getAttribute('data-ejc-tab'));
        });
    });

    document.querySelectorAll('.js-switch-to-ai-tab').forEach(btn => {
        btn.addEventListener('click', () => switchEjcTab('ai_recommendations'));
    });

    // 0B. MENUSTRIP DROPDOWN NỔI CHO CỘT HÀNH ĐỘNG (TRÁNH CLIPPING)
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

    document.addEventListener('click', function (e) {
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

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeActiveMenuStrip();
    });
    window.addEventListener('scroll', closeActiveMenuStrip, true);
    window.addEventListener('resize', closeActiveMenuStrip);

    // 0C. TÌM KIẾM, LỌC VÀ SẮP XẾP CHO CẢ 2 TAB
    function normalizeVi(str) {
        return (str || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/đ/g, 'd')
            .trim();
    }

    // Tab 1: Ứng viên đã nộp
    const ejcSearchInput = document.getElementById('ejcSearchInput');
    const ejcStatusFilter = document.getElementById('ejcStatusFilter');
    const ejcSortSelect = document.getElementById('ejcSortSelect');
    const ejcResetBtn = document.getElementById('ejcResetBtn');
    const ejcResultCount = document.getElementById('ejcResultCount');
    const ejcTbody = document.getElementById('ejcApplicantsTbody');
    const ejcEmptyFilterRow = document.getElementById('ejcEmptyFilterRow');

    if (ejcTbody) {
        const appRows = Array.from(ejcTbody.querySelectorAll('tr.ejc-applicant-row'));
        const totalAppRows = appRows.length;

        function applyApplicantsFilterSort() {
            closeActiveMenuStrip();
            const q = normalizeVi(ejcSearchInput?.value || '');
            const statusVal = ejcStatusFilter?.value || 'all';
            const sortVal = ejcSortSelect?.value || 'date_desc';
            const isFiltered = q !== '' || statusVal !== 'all';
            const isActive = isFiltered || sortVal !== 'date_desc';

            if (ejcResetBtn) ejcResetBtn.style.display = isActive ? 'inline-flex' : 'none';

            const matched = [];
            const hidden = [];
            appRows.forEach(row => {
                const hay = normalizeVi(row.getAttribute('data-search') || '');
                const st = row.getAttribute('data-status') || '';
                const ok = (!q || hay.includes(q)) && (statusVal === 'all' || st === statusVal);
                row.classList.remove('is-last-visible');
                if (ok) {
                    row.style.display = '';
                    matched.push(row);
                } else {
                    row.style.display = 'none';
                    hidden.push(row);
                }
            });

            matched.sort((a, b) => {
                const tsA = parseInt(a.getAttribute('data-applied-ts') || '0', 10);
                const tsB = parseInt(b.getAttribute('data-applied-ts') || '0', 10);
                const scA = parseInt(a.getAttribute('data-score') || '-1', 10);
                const scB = parseInt(b.getAttribute('data-score') || '-1', 10);
                const exA = parseInt(a.getAttribute('data-exp') || '0', 10);
                const exB = parseInt(b.getAttribute('data-exp') || '0', 10);
                const nmA = a.getAttribute('data-name') || '';
                const nmB = b.getAttribute('data-name') || '';
                const ixA = parseInt(a.getAttribute('data-orig-index') || '0', 10);
                const ixB = parseInt(b.getAttribute('data-orig-index') || '0', 10);

                if (sortVal === 'date_asc') return (tsA - tsB) || (ixA - ixB);
                if (sortVal === 'score_desc') return (scB - scA) || (tsB - tsA);
                if (sortVal === 'score_asc') return (scA - scB) || (tsB - tsA);
                if (sortVal === 'exp_desc') return (exB - exA) || (scB - scA);
                if (sortVal === 'name_asc') return nmA.localeCompare(nmB, 'vi');
                return (tsB - tsA) || (ixA - ixB);
            });

            const frag = document.createDocumentFragment();
            matched.forEach((row, idx) => {
                if (idx === matched.length - 1) row.classList.add('is-last-visible');
                frag.appendChild(row);
            });
            hidden.forEach(row => frag.appendChild(row));
            if (ejcEmptyFilterRow) {
                ejcEmptyFilterRow.style.display = (totalAppRows > 0 && matched.length === 0) ? '' : 'none';
                frag.appendChild(ejcEmptyFilterRow);
            }
            ejcTbody.appendChild(frag);

            if (ejcResultCount) {
                if (isFiltered) {
                    ejcResultCount.textContent = matched.length + '/' + totalAppRows + ' hồ sơ';
                    ejcResultCount.style.display = 'inline';
                } else {
                    ejcResultCount.style.display = 'none';
                }
            }
        }

        if (ejcSearchInput) ejcSearchInput.addEventListener('input', applyApplicantsFilterSort);
        if (ejcStatusFilter) ejcStatusFilter.addEventListener('change', applyApplicantsFilterSort);
        if (ejcSortSelect) ejcSortSelect.addEventListener('change', applyApplicantsFilterSort);
        if (ejcResetBtn) {
            ejcResetBtn.addEventListener('click', function () {
                if (ejcSearchInput) ejcSearchInput.value = '';
                if (ejcStatusFilter) ejcStatusFilter.value = 'all';
                if (ejcSortSelect) ejcSortSelect.value = 'date_desc';
                applyApplicantsFilterSort();
            });
        }
    }

    // Tab 2: Người lao động do AI đề xuất
    const ejcAiSearchInput = document.getElementById('ejcAiSearchInput');
    const ejcAiSortSelect = document.getElementById('ejcAiSortSelect');
    const ejcAiResetBtn = document.getElementById('ejcAiResetBtn');
    const ejcAiResultCount = document.getElementById('ejcAiResultCount');
    const ejcAiGrid = document.getElementById('ejcAiGrid');
    const ejcAiEmptyFilter = document.getElementById('ejcAiEmptyFilter');

    if (ejcAiGrid) {
        const aiCards = Array.from(ejcAiGrid.querySelectorAll('.ejc-ai-card'));
        const totalAiCards = aiCards.length;

        function applyAiFilterSort() {
            const q = normalizeVi(ejcAiSearchInput?.value || '');
            const sortVal = ejcAiSortSelect?.value || 'score_desc';
            const isFiltered = q !== '';
            const isActive = isFiltered || sortVal !== 'score_desc';

            if (ejcAiResetBtn) ejcAiResetBtn.style.display = isActive ? 'inline-flex' : 'none';

            const matched = [];
            const hidden = [];
            aiCards.forEach(card => {
                const hay = normalizeVi(card.getAttribute('data-search') || '');
                if (!q || hay.includes(q)) {
                    card.style.display = '';
                    matched.push(card);
                } else {
                    card.style.display = 'none';
                    hidden.push(card);
                }
            });

            matched.sort((a, b) => {
                const scA = parseInt(a.getAttribute('data-score') || '0', 10);
                const scB = parseInt(b.getAttribute('data-score') || '0', 10);
                const exA = parseInt(a.getAttribute('data-exp') || '0', 10);
                const exB = parseInt(b.getAttribute('data-exp') || '0', 10);
                const trA = parseInt(a.getAttribute('data-trust') || '0', 10);
                const trB = parseInt(b.getAttribute('data-trust') || '0', 10);
                const nmA = a.getAttribute('data-name') || '';
                const nmB = b.getAttribute('data-name') || '';
                const ixA = parseInt(a.getAttribute('data-orig-index') || '0', 10);
                const ixB = parseInt(b.getAttribute('data-orig-index') || '0', 10);

                if (sortVal === 'exp_desc') return (exB - exA) || (scB - scA);
                if (sortVal === 'trust_desc') return (trB - trA) || (scB - scA);
                if (sortVal === 'name_asc') return nmA.localeCompare(nmB, 'vi');
                return (scB - scA) || (ixA - ixB);
            });

            const frag = document.createDocumentFragment();
            matched.forEach(card => frag.appendChild(card));
            hidden.forEach(card => frag.appendChild(card));
            if (ejcAiEmptyFilter) {
                ejcAiEmptyFilter.style.display = (totalAiCards > 0 && matched.length === 0) ? '' : 'none';
                frag.appendChild(ejcAiEmptyFilter);
            }
            ejcAiGrid.appendChild(frag);

            if (ejcAiResultCount) {
                if (isFiltered) {
                    ejcAiResultCount.textContent = matched.length + '/' + totalAiCards + ' ứng viên';
                    ejcAiResultCount.style.display = 'inline';
                } else {
                    ejcAiResultCount.style.display = 'none';
                }
            }
        }

        if (ejcAiSearchInput) ejcAiSearchInput.addEventListener('input', applyAiFilterSort);
        if (ejcAiSortSelect) ejcAiSortSelect.addEventListener('change', applyAiFilterSort);
        if (ejcAiResetBtn) {
            ejcAiResetBtn.addEventListener('click', function () {
                if (ejcAiSearchInput) ejcAiSearchInput.value = '';
                if (ejcAiSortSelect) ejcAiSortSelect.value = 'score_desc';
                applyAiFilterSort();
            });
        }
    }

    // 1. MODAL GỬI LỜI MỜI (EVENT DELEGATION)
    const inviteModal = document.getElementById('inviteCandidateModal');
    const closeInviteBtn = document.getElementById('closeInviteModalBtn');
    const cancelInviteBtn = document.getElementById('cancelInviteModalBtn');

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-open-invite-modal');
        if (!btn) return;
        document.getElementById('modalSeekerId').value = btn.getAttribute('data-seeker-id');
        document.getElementById('modalJobId').value = btn.getAttribute('data-job-id');
        document.getElementById('modalSeekerName').textContent = btn.getAttribute('data-seeker-name');
        document.getElementById('modalJobTitle').textContent = btn.getAttribute('data-job-title');
        inviteModal.style.display = 'flex';
    });

    if (closeInviteBtn) closeInviteBtn.addEventListener('click', () => inviteModal.style.display = 'none');
    if (cancelInviteBtn) cancelInviteBtn.addEventListener('click', () => inviteModal.style.display = 'none');

    // 2. MODAL CHỐT LỊCH PHỎNG VẤN và AI GỢI Ý SLOT (THANH NGANG TIMELINE)
    const schedModal = document.getElementById('smartScheduleModal');
    const closeSchedBtn = document.getElementById('closeScheduleModalBtn');
    const cancelSchedBtn = document.getElementById('cancelScheduleModalBtn');
    const aiTimelineWrapper = document.getElementById('aiTimelineWrapper');
    const aiSlotsLoading = document.getElementById('aiSlotsLoading');
    const aiSlotsEmpty = document.getElementById('aiSlotsEmpty');

    function renderAiTimeline(slots) {
        const nodesContainer = document.getElementById('aiTimelineNodes');
        const bgBar = document.getElementById('aiTimelineBgBar');
        const activeBar = document.getElementById('aiTimelineActiveBar');
        const activeLabel = document.getElementById('aiActiveSlotLabel');
        const activeReason = document.getElementById('aiActiveSlotReason');
        const dateInput = document.getElementById('schedDateInput');
        const timeInput = document.getElementById('schedStartTimeInput');

        if (!aiTimelineWrapper || !nodesContainer) return;

        aiTimelineWrapper.style.display = 'block';
        if (aiSlotsEmpty) aiSlotsEmpty.style.display = 'none';
        nodesContainer.innerHTML = '';

        const total = slots.length;
        const halfCol = (100 / total) / 2;
        const trackWidth = 100 - (halfCol * 2);

        if (bgBar) {
            bgBar.style.left = halfCol + '%';
            bgBar.style.width = trackWidth + '%';
        }
        if (activeBar) {
            activeBar.style.left = halfCol + '%';
        }

        let activeIndex = 0;

        function selectMilestone(idx) {
            activeIndex = idx;
            const curSlot = slots[idx];

            if (activeBar) {
                const activeWidth = total > 1 ? (idx / (total - 1)) * trackWidth : 0;
                activeBar.style.width = activeWidth + '%';
            }

            if (activeLabel) activeLabel.textContent = curSlot.label;
            if (activeReason) activeReason.textContent = curSlot.ai_reason || 'Hoàn toàn trống lịch cho cả NTD và Người lao động';

            if (dateInput) dateInput.value = curSlot.date;
            if (timeInput) timeInput.value = curSlot.start_time;

            const nodeEls = nodesContainer.querySelectorAll('.ai-milestone-node');
            nodeEls.forEach((node, i) => {
                const isSel = (i === idx);
                const circle = node.querySelector('.ai-milestone-circle');
                const timeText = node.querySelector('.ai-milestone-time');
                const badge = node.querySelector('.ai-milestone-badge');

                if (isSel) {
                    circle.style.background = '#0d9488';
                    circle.style.borderColor = '#0d9488';
                    circle.style.color = '#ffffff';
                    circle.style.boxShadow = '0 0 0 4px rgba(13, 148, 136, 0.25)';
                    circle.innerHTML = `<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>`;
                    timeText.style.color = '#0d9488';
                    timeText.style.fontWeight = '800';
                    if (badge) {
                        badge.style.background = '#0d9488';
                        badge.style.color = '#ffffff';
                    }
                } else {
                    circle.style.background = '#ffffff';
                    circle.style.borderColor = '#cbd5e1';
                    circle.style.color = '#475569';
                    circle.style.boxShadow = 'none';
                    circle.textContent = (i + 1);
                    timeText.style.color = '#334155';
                    timeText.style.fontWeight = '700';
                    if (badge) {
                        badge.style.background = '#e2e8f0';
                        badge.style.color = '#475569';
                    }
                }
            });
        }

        slots.forEach((slot, index) => {
            const node = document.createElement('div');
            node.className = 'ai-milestone-node';
            node.style.cssText = 'flex: 1; display: flex; flex-direction: column; align-items: center; cursor: pointer; text-align: center; user-select: none; padding: 0 4px;';

            let dayConcise = slot.day_title || '';
            if (dayConcise.includes('Ngày mai')) {
                dayConcise = slot.session + ' mai';
            } else {
                const m = dayConcise.match(/^(Thứ\s+[^\s(]+)/i);
                dayConcise = slot.session + (m ? ' · ' + m[1] : '');
            }

            node.innerHTML = `
                <div class="ai-milestone-time" style="font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 6px; white-space: nowrap; transition: all 0.2s;">
                    ${slot.start_time} - ${slot.end_time}
                </div>
                <div class="ai-milestone-circle" style="width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 700; border: 2px solid #cbd5e1; background: #ffffff; color: #475569; z-index: 4; transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1); margin-bottom: 6px;">
                    ${index + 1}
                </div>
                <div style="font-size: 0.74rem; font-weight: 600; color: #475569; line-height: 1.2; white-space: nowrap;">
                    ${dayConcise}
                </div>
                <span class="ai-milestone-badge" style="display: inline-block; margin-top: 4px; font-size: 0.67rem; font-weight: 600; padding: 1px 6px; border-radius: 999px; background: #e2e8f0; color: #475569; transition: all 0.2s;">
                    Mốc ${index + 1}
                </span>
            `;

            node.addEventListener('mouseenter', () => {
                if (activeIndex !== index) {
                    const c = node.querySelector('.ai-milestone-circle');
                    c.style.borderColor = '#0d9488';
                    c.style.transform = 'scale(1.08)';
                }
            });

            node.addEventListener('mouseleave', () => {
                if (activeIndex !== index) {
                    const c = node.querySelector('.ai-milestone-circle');
                    c.style.borderColor = '#cbd5e1';
                    c.style.transform = 'scale(1)';
                }
            });

            node.addEventListener('click', () => {
                selectMilestone(index);
            });

            nodesContainer.appendChild(node);
        });

        // Tự động chọn mốc đầu tiên
        selectMilestone(0);
    }

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-open-schedule-modal');
        if (!btn) return;
        closeActiveMenuStrip();
        const reqId = btn.getAttribute('data-request-id');
        const seekerId = btn.getAttribute('data-seeker-id');
        const seekerName = btn.getAttribute('data-seeker-name');

        document.getElementById('schedRequestId').value = reqId;
        document.getElementById('schedSeekerName').textContent = seekerName;
        document.getElementById('directChatLink').href = '<?= url('/employer/messages') ?>';

        schedModal.style.display = 'flex';
        if (aiSlotsLoading) aiSlotsLoading.style.display = 'block';
        if (aiTimelineWrapper) aiTimelineWrapper.style.display = 'none';
        if (aiSlotsEmpty) aiSlotsEmpty.style.display = 'none';

        // Gọi API lấy các slot rảnh AI
        fetch('<?= url('/api/ai/suggest-meeting-slots') ?>?request_id=' + reqId + '&seeker_id=' + seekerId)
            .then(res => res.json())
            .then(data => {
                if (aiSlotsLoading) aiSlotsLoading.style.display = 'none';
                if (data.slots && data.slots.length > 0) {
                    renderAiTimeline(data.slots);
                } else {
                    if (aiSlotsEmpty) aiSlotsEmpty.style.display = 'block';
                }
            })
            .catch(err => {
                if (aiSlotsLoading) aiSlotsLoading.style.display = 'none';
                if (aiSlotsEmpty) {
                    aiSlotsEmpty.style.display = 'block';
                    aiSlotsEmpty.textContent = 'Không thể tải gợi ý AI lúc này. Vui lòng chọn ngày giờ thủ công.';
                }
            });
    });

    if (closeSchedBtn) closeSchedBtn.addEventListener('click', () => schedModal.style.display = 'none');
    if (cancelSchedBtn) cancelSchedBtn.addEventListener('click', () => schedModal.style.display = 'none');

    // 3. MODAL DUYỆT NHẬN VIỆC (ONBOARDING) - EVENT DELEGATION CHO MENUSTRIP
    const acceptModal = document.getElementById('acceptOnboardingModal');
    const acceptForm = document.getElementById('acceptOnboardingForm');
    const closeAcceptBtn = document.getElementById('closeAcceptModalBtn');
    const cancelAcceptBtn = document.getElementById('cancelAcceptModalBtn');

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-open-accept-modal');
        if (!btn) return;
        closeActiveMenuStrip();
        const reqId = btn.getAttribute('data-request-id');
        const seekerName = btn.getAttribute('data-seeker-name');
        const jobTitle = btn.getAttribute('data-job-title');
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

    // Đồng bộ sticky offset tiêu đề bảng
    const tableWrap = document.getElementById('ejcApplicantsTableWrap');
    function syncEjcStickyOffset() {
        if (!tableWrap) return;
        const pageHeader = document.querySelector('.workspace-page-sticky-header, .workspace-zone-header');
        if (!pageHeader) {
            tableWrap.style.setProperty('--ejc-sticky-top', '0px');
            return;
        }
        const computedTop = parseFloat(window.getComputedStyle(pageHeader).top) || 0;
        const offset = Math.max(0, Math.round(computedTop + pageHeader.getBoundingClientRect().height) - 1);
        tableWrap.style.setProperty('--ejc-sticky-top', offset + 'px');
    }
    syncEjcStickyOffset();
    window.addEventListener('resize', syncEjcStickyOffset);
});

</script>

<?php require_once __DIR__ . '/../applications/_score_reason_modal.php'; ?>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/user_layout.php';
?>