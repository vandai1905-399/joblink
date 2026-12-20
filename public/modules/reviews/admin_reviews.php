<?php
ob_start();
$reviews = $reviews ?? [];

$seekerToEmpCount = 0;
$empToSeekerCount = 0;
foreach ($reviews as $rv) {
    if (($rv['review_type'] ?? 'employer_review') === 'employer_review') {
        $seekerToEmpCount++;
    } else {
        $empToSeekerCount++;
    }
}
$totalReviewsCount = count($reviews);
?>

<style>
.rev-page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
    margin-bottom: 0.9rem;
}
.rev-page-title {
    font-size: 1.45rem;
    font-weight: 800;
    color: var(--dark);
    margin: 0;
}
.rev-summary-pills {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    flex-wrap: wrap;
}
.rev-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    height: 32px;
    padding: 0 0.72rem;
    border-radius: 999px;
    font-size: 0.78rem;
    font-weight: 600;
    background: #ffffff;
    border: 1.5px solid #e2e8f0;
    color: #334155;
    cursor: pointer;
    font-family: inherit;
    white-space: nowrap;
    transition: all 0.15s ease;
}
.rev-pill:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.07);
}
.rev-pill-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    flex-shrink: 0;
}
.rev-pill-seeker {
    border-color: #99f6e4;
    color: #0f766e;
    background: #f0fdfa;
}
.rev-pill-seeker .rev-pill-dot { background: #0d9488; }
.rev-pill-seeker.is-active {
    background: #0d9488;
    border-color: #0d9488;
    color: #ffffff;
}
.rev-pill-seeker.is-active .rev-pill-dot { background: #ffffff; }

.rev-pill-employer {
    border-color: #fde68a;
    color: #b45309;
    background: #fffbeb;
}
.rev-pill-employer .rev-pill-dot { background: #d97706; }
.rev-pill-employer.is-active {
    background: #d97706;
    border-color: #d97706;
    color: #ffffff;
}
.rev-pill-employer.is-active .rev-pill-dot { background: #ffffff; }

.rev-pill-all {
    border-color: #c7d2fe;
    color: #4338ca;
    background: #eef2ff;
}
.rev-pill-all.is-active {
    background: #4f46e5;
    border-color: #4f46e5;
    color: #ffffff;
}

.rev-filter-bar {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    flex-wrap: wrap;
    padding: 0.72rem 0.9rem;
    margin-bottom: 0.9rem;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
}
.rev-search-wrap {
    position: relative;
    flex: 1 1 220px;
    min-width: 190px;
}
.rev-search-wrap input {
    width: 100%;
    height: 36px;
    padding: 0.35rem 0.7rem 0.35rem 2rem;
    font-size: 0.84rem;
    border-radius: 8px;
}
.rev-search-ico {
    position: absolute;
    left: 0.65rem;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    pointer-events: none;
    display: inline-flex;
}
.rev-filter-select {
    height: 36px !important;
    padding: 0.32rem 0.6rem !important;
    font-size: 0.82rem !important;
    border-radius: 8px !important;
    min-width: 138px;
    flex: 0 1 175px;
}
.btn-rev-search {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    height: 36px;
    padding: 0 0.95rem;
    font-size: 0.82rem;
    font-weight: 700;
    color: #ffffff;
    background: #0d9488;
    border: 1px solid #0d9488;
    border-radius: 8px;
    cursor: pointer;
    white-space: nowrap;
    font-family: inherit;
    transition: background-color 0.15s ease;
}
.btn-rev-search:hover { background: #0f766e; border-color: #0f766e; }
.btn-rev-search svg { stroke: #ffffff; }
.btn-rev-reset {
    display: none;
    align-items: center;
    justify-content: center;
    height: 36px;
    padding: 0 0.8rem;
    font-size: 0.8rem;
    font-weight: 600;
    color: #475569;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    cursor: pointer;
    white-space: nowrap;
    font-family: inherit;
}
.btn-rev-reset:hover { background: #f1f5f9; color: #0f172a; }

/* Bảng nhận xét gọn gàng, tối ưu độ rộng */
.rev-table {
    width: 100%;
    table-layout: fixed;
    border-collapse: collapse;
}
.rev-table th,
.rev-table td {
    box-sizing: border-box;
    vertical-align: middle;
}
.rev-col-type     { width: 108px; }
.rev-col-emp      { width: 18%; }
.rev-col-seeker   { width: 14%; }
.rev-col-criteria { width: 17%; }
.rev-col-content  { width: auto; }
.rev-col-action   { width: 142px; text-align: center; }

/* Nhãn loại nhận xét siêu gọn, dễ phân biệt ngay lập tức */
.rev-type-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.28rem;
    padding: 0.24rem 0.52rem;
    border-radius: 999px;
    font-size: 0.74rem;
    font-weight: 700;
    letter-spacing: 0.01em;
    white-space: nowrap;
    border: 1px solid transparent;
    line-height: 1.25;
}
.rev-type-seeker {
    background: #f0fdfa;
    color: #0f766e;
    border-color: #99f6e4;
}
.rev-type-employer {
    background: #fffbeb;
    color: #b45309;
    border-color: #fde68a;
}

/* Nội dung nhận xét giới hạn tối đa 2 dòng + dấu ... */
.rev-content-clamp {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-overflow: ellipsis;
    line-height: 1.45;
    max-height: calc(1.45em * 2);
    word-break: break-word;
    font-size: 0.85rem;
    color: #334155;
    cursor: pointer;
    transition: color 0.14s ease;
}
.rev-content-clamp:hover {
    color: #0d9488;
}
.rev-cell-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-overflow: ellipsis;
    line-height: 1.38;
}
.rev-star-score {
    display: inline-flex;
    align-items: center;
    gap: 0.22rem;
    font-size: 0.84rem;
    font-weight: 800;
    color: #0f172a;
}
.rev-star-score svg {
    color: #f59e0b;
    fill: #f59e0b;
}

/* Nút hành động đồng đều kích thước */
.rev-action-group {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    white-space: nowrap;
}
.btn-rev-act {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.25rem;
    width: 60px;
    height: 30px;
    padding: 0;
    border-radius: 7px;
    font-size: 0.78rem;
    font-weight: 700;
    cursor: pointer;
    border: 1px solid transparent;
    font-family: inherit;
    white-space: nowrap;
    transition: background-color 0.15s ease, transform 0.1s ease;
}
.btn-rev-view {
    background: #0d9488;
    border-color: #0d9488;
    color: #ffffff;
}
.btn-rev-view:hover {
    background: #0f766e;
    border-color: #0f766e;
}
.btn-rev-delete {
    background: #dc2626;
    border-color: #dc2626;
    color: #ffffff;
}
.btn-rev-delete:hover {
    background: #b91c1c;
    border-color: #b91c1c;
}

/* Modal chi tiết nhận xét */
.rev-modal-backdrop {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.5);
    backdrop-filter: blur(2px);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    padding: 1rem;
}
.rev-modal-backdrop.is-open {
    display: flex;
}
.rev-modal-box {
    width: 100%;
    max-width: 560px;
    background: #ffffff;
    border-radius: 14px;
    box-shadow: 0 24px 55px rgba(15, 23, 42, 0.24);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    max-height: 90vh;
}
.rev-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.95rem 1.25rem;
    border-bottom: 1px solid #e2e8f0;
    background: #f8fafc;
}
.rev-modal-header h3 {
    margin: 0;
    font-size: 1.05rem;
    font-weight: 800;
    color: #0f172a;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
}
.rev-modal-close {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    border: none;
    background: transparent;
    color: #64748b;
    font-size: 1.35rem;
    line-height: 1;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.rev-modal-close:hover {
    background: #e2e8f0;
    color: #0f172a;
}
.rev-modal-body {
    padding: 1.15rem 1.25rem;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 0.9rem;
}
.rev-modal-badges {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.6rem;
    flex-wrap: wrap;
}
.rev-modal-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.65rem 1rem;
    padding: 0.8rem 0.95rem;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
}
.rev-modal-item-label {
    font-size: 0.74rem;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    margin-bottom: 0.2rem;
}
.rev-modal-item-val {
    font-size: 0.88rem;
    font-weight: 700;
    color: #0f172a;
    word-break: break-word;
}
.rev-modal-content-box {
    padding: 0.9rem 1rem;
    background: #ffffff;
    border: 1.5px solid #e2e8f0;
    border-radius: 10px;
    font-size: 0.92rem;
    line-height: 1.62;
    color: #1e293b;
    white-space: pre-wrap;
    word-break: break-word;
    max-height: 260px;
    overflow-y: auto;
}
.rev-modal-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.6rem;
    padding: 0.85rem 1.25rem;
    border-top: 1px solid #e2e8f0;
    background: #f8fafc;
}
.btn-rev-modal-close {
    height: 34px;
    padding: 0 1rem;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    font-size: 0.84rem;
    font-weight: 700;
    cursor: pointer;
    font-family: inherit;
}
.btn-rev-modal-close:hover {
    background: #f1f5f9;
    color: #0f172a;
}
.btn-rev-modal-delete {
    height: 34px;
    padding: 0 1rem;
    border-radius: 8px;
    border: 1px solid #dc2626;
    background: #dc2626;
    color: #ffffff;
    font-size: 0.84rem;
    font-weight: 700;
    cursor: pointer;
    font-family: inherit;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
}
.btn-rev-modal-delete:hover {
    background: #b91c1c;
    border-color: #b91c1c;
}
</style>

<div class="rev-page-header">
    <h1 class="rev-page-title">Quản lý đánh giá ca làm việc</h1>
    <div class="rev-summary-pills" role="group" aria-label="Lọc nhanh loại nhận xét">
        <button type="button" class="rev-pill rev-pill-seeker" data-pill-type="employer_review" onclick="quickFilterReviewType('employer_review')" title="Người lao động đánh giá Doanh nghiệp">
            <span class="rev-pill-dot"></span>
            <span>NLĐ → DN: <strong><?= $seekerToEmpCount ?></strong></span>
        </button>
        <button type="button" class="rev-pill rev-pill-employer" data-pill-type="candidate_review" onclick="quickFilterReviewType('candidate_review')" title="Doanh nghiệp đánh giá Người lao động">
            <span class="rev-pill-dot"></span>
            <span>DN → NLĐ: <strong><?= $empToSeekerCount ?></strong></span>
        </button>
        <button type="button" class="rev-pill rev-pill-all is-active" data-pill-type="" onclick="quickFilterReviewType('')" title="Hiển thị tất cả nhận xét">
            <span>Tất cả: <strong id="revVisibleCount"><?= $totalReviewsCount ?></strong></span>
        </button>
    </div>
</div>

<!-- THANH TÌM KIẾM, LỌC VÀ SẮP XẾP -->
<form class="rev-filter-bar" onsubmit="event.preventDefault(); applyReviewFiltersAndSort();">
    <div class="rev-search-wrap">
        <span class="rev-search-ico"><?= icon('search', '', 14) ?></span>
        <input type="text" id="revSearchInput" class="form-control" placeholder="Tìm doanh nghiệp, người lao động, tiêu chí, nội dung..." oninput="applyReviewFiltersAndSort()">
    </div>

    <select id="revTypeFilter" class="form-control rev-filter-select" onchange="applyReviewFiltersAndSort()">
        <option value="">-- Loại nhận xét --</option>
        <option value="employer_review">NLĐ → DN (Lao động đánh giá)</option>
        <option value="candidate_review">DN → NLĐ (Doanh nghiệp đánh giá)</option>
    </select>

    <select id="revRatingFilter" class="form-control rev-filter-select" onchange="applyReviewFiltersAndSort()">
        <option value="">-- Mức sao --</option>
        <option value="5">5 sao</option>
        <option value="4">4 sao</option>
        <option value="3">3 sao</option>
        <option value="2">2 sao</option>
        <option value="1">1 sao</option>
    </select>

    <select id="revSortSelect" class="form-control rev-filter-select" onchange="applyReviewFiltersAndSort()">
        <option value="newest">Sắp xếp: Mới nhất</option>
        <option value="oldest">Cũ nhất</option>
        <option value="rating_desc">Điểm cao → thấp</option>
        <option value="rating_asc">Điểm thấp → cao</option>
        <option value="employer_asc">Doanh nghiệp (A → Z)</option>
        <option value="seeker_asc">Người lao động (A → Z)</option>
    </select>

    <button type="submit" class="btn-rev-search">
        <?= icon('search', '', 13) ?> <span>Tìm kiếm</span>
    </button>
    <button type="button" id="revResetBtn" class="btn-rev-reset" onclick="resetReviewFilters()">
        Đặt lại
    </button>
</form>

<div class="table-responsive adm-fullheight-table">
        <table class="table rev-table">
            <colgroup>
                <col class="rev-col-type">
                <col class="rev-col-emp">
                <col class="rev-col-seeker">
                <col class="rev-col-criteria">
                <col class="rev-col-content">
                <col class="rev-col-action">
            </colgroup>
            <thead>
                <tr>
                    <th>Loại</th>
                    <th>Doanh nghiệp</th>
                    <th>Người lao động</th>
                    <th>Tiêu chí và Điểm</th>
                    <th>Nội dung nhận xét</th>
                    <th style="text-align: center;">Hành động</th>
                </tr>
            </thead>
            <tbody id="adminReviewsTableBody">
                <?php if (empty($reviews)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 2rem; color: #64748b;">
                            Chưa có bài đánh giá nào trong hệ thống.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($reviews as $rev):
                        $revId = intval($rev['review_id']);
                        $revType = $rev['review_type'] ?? 'employer_review';
                        $isSeekerToEmp = ($revType === 'employer_review');
                        $revRating = intval($rev['overall_rating'] ?? 5);
                        $revTypeShort = $isSeekerToEmp ? 'NLĐ → DN' : 'DN → NLĐ';
                        $revTypeFull = $isSeekerToEmp ? 'Người lao động đánh giá Doanh nghiệp' : 'Doanh nghiệp đánh giá Người lao động';
                        $revCreatedDisplay = !empty($rev['created_at']) ? date('d/m/Y H:i', strtotime($rev['created_at'])) : '—';
                        $revContentRaw = trim((string)($rev['review_content'] ?? ''));
                        $revSearchBlob = mb_strtolower(implode(' ', [
                            $rev['employer_name'] ?? '',
                            $rev['seeker_name'] ?? '',
                            $rev['criteria_name'] ?? '',
                            $revContentRaw,
                            $revTypeShort,
                            $revTypeFull
                        ]), 'UTF-8');
                        $revPayload = [
                            'id'            => $revId,
                            'type'          => $revType,
                            'type_full'     => $revTypeFull,
                            'employer_name' => (string)($rev['employer_name'] ?? ''),
                            'seeker_name'   => (string)($rev['seeker_name'] ?? ''),
                            'criteria_name' => (string)($rev['criteria_name'] ?? 'Ca làm'),
                            'rating'        => $revRating,
                            'content'       => $revContentRaw,
                            'created_at'    => $revCreatedDisplay,
                            'delete_url'    => url('/admin/reviews/delete/' . $revId)
                        ];
                    ?>
                        <tr class="rev-data-row"
                            data-id="<?= $revId ?>"
                            data-type="<?= htmlspecialchars($revType) ?>"
                            data-rating="<?= $revRating ?>"
                            data-employer="<?= htmlspecialchars(mb_strtolower($rev['employer_name'] ?? '', 'UTF-8')) ?>"
                            data-seeker="<?= htmlspecialchars(mb_strtolower($rev['seeker_name'] ?? '', 'UTF-8')) ?>"
                            data-created="<?= htmlspecialchars($rev['created_at'] ?? '') ?>"
                            data-search="<?= htmlspecialchars($revSearchBlob) ?>"
                            data-review-json="<?= htmlspecialchars(json_encode($revPayload, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">
                            <td style="white-space: nowrap;">
                                <span class="rev-type-badge <?= $isSeekerToEmp ? 'rev-type-seeker' : 'rev-type-employer' ?>" title="<?= htmlspecialchars($revTypeFull) ?>">
                                    <?= icon($isSeekerToEmp ? 'user' : 'building', '', 11) ?>
                                    <span><?= $revTypeShort ?></span>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($rev['employer_id'])): ?>
                                    <a href="<?= url('/employers/' . $rev['employer_id']) ?>" class="workspace-nav-link rev-cell-clamp-2" data-title="DN: <?= htmlspecialchars($rev['employer_name']) ?>" style="color: #0d9488; font-weight: 700; text-decoration: none; font-size: 0.87rem;" title="Bấm mở tab xem hồ sơ doanh nghiệp">
                                        <?= htmlspecialchars($rev['employer_name']) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="rev-cell-clamp-2" style="font-size: 0.87rem;"><?= htmlspecialchars($rev['employer_name']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($rev['seeker_id'])): ?>
                                    <a href="<?= url('/employer/candidates/' . $rev['seeker_id']) ?>" class="workspace-nav-link rev-cell-clamp-2" data-title="NLĐ: <?= htmlspecialchars($rev['seeker_name']) ?>" style="color: #0f172a; font-weight: 700; text-decoration: none; font-size: 0.87rem;" title="Bấm mở tab xem hồ sơ người lao động">
                                        <?= htmlspecialchars($rev['seeker_name']) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="rev-cell-clamp-2" style="font-size: 0.87rem;"><?= htmlspecialchars($rev['seeker_name']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="rev-star-score"><?= icon('star_fill', '', 13) ?> <span><?= $revRating ?>/5</span></div>
                                <div class="rev-cell-clamp-2" style="font-size: 0.78rem; color: #64748b; margin-top: 0.15rem;" title="<?= htmlspecialchars($rev['criteria_name'] ?? 'Ca làm') ?>">
                                    <?= htmlspecialchars($rev['criteria_name'] ?? 'Ca làm') ?>
                                </div>
                            </td>
                            <td>
                                <div class="rev-content-clamp"
                                     onclick="openReviewDetailFromRow(this.closest('tr'))"
                                     title="<?= htmlspecialchars($revContentRaw !== '' ? $revContentRaw : '(Không có nội dung)') ?>">
                                    <?= htmlspecialchars($revContentRaw !== '' ? $revContentRaw : '—') ?>
                                </div>
                            </td>
                            <td style="text-align: center;">
                                <div class="rev-action-group">
                                    <button type="button" class="btn-rev-act btn-rev-view" onclick="openReviewDetailFromRow(this.closest('tr'))">
                                        Xem
                                    </button>
                                    <form action="<?= url('/admin/reviews/delete/' . $revId) ?>" method="POST" style="display:inline;">
                                        <button type="button" class="btn-rev-act btn-rev-delete joblink-btn-danger" data-confirm="Bạn có chắc chắn muốn xóa vĩnh viễn nhận xét này? Nhận xét sẽ bị gỡ khỏi hệ thống ngay lập tức.">
                                            Xóa
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr id="revEmptyFilterRow" style="display: none;">
                        <td colspan="6" style="text-align: center; padding: 2rem; color: #64748b;">
                            Không tìm thấy bài đánh giá nào phù hợp với điều kiện lọc hiện tại.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
    </table>
</div>

<!-- MODAL XEM CHI TIẾT NỘI DUNG NHẬN XÉT -->
<div id="reviewDetailModal" class="rev-modal-backdrop" onclick="if (event.target === this) closeReviewDetailModal();">
    <div class="rev-modal-box" role="dialog" aria-modal="true" aria-labelledby="revModalTitle">
        <div class="rev-modal-header">
            <h3 id="revModalTitle"><?= icon('eye', '', 17) ?> <span>Chi tiết nhận xét</span></h3>
            <button type="button" class="rev-modal-close" onclick="closeReviewDetailModal()" aria-label="Đóng">&times;</button>
        </div>
        <div class="rev-modal-body">
            <div class="rev-modal-badges">
                <span id="rd_type_badge" class="rev-type-badge rev-type-seeker">—</span>
                <span class="rev-star-score" style="font-size: 0.92rem;"><?= icon('star_fill', '', 15) ?> <span id="rd_rating">5/5</span></span>
            </div>
            <div class="rev-modal-grid">
                <div>
                    <div class="rev-modal-item-label">Doanh nghiệp</div>
                    <div class="rev-modal-item-val" id="rd_employer">—</div>
                </div>
                <div>
                    <div class="rev-modal-item-label">Người lao động</div>
                    <div class="rev-modal-item-val" id="rd_seeker">—</div>
                </div>
                <div>
                    <div class="rev-modal-item-label">Tiêu chí đánh giá</div>
                    <div class="rev-modal-item-val" id="rd_criteria">—</div>
                </div>
                <div>
                    <div class="rev-modal-item-label">Thời gian gửi</div>
                    <div class="rev-modal-item-val" id="rd_created">—</div>
                </div>
            </div>
            <div>
                <div class="rev-modal-item-label" style="margin-bottom: 0.35rem;">Nội dung nhận xét đầy đủ</div>
                <div class="rev-modal-content-box" id="rd_content">—</div>
            </div>
        </div>
        <div class="rev-modal-footer">
            <form id="rd_delete_form" action="" method="POST" style="display:inline;">
                <button type="button" class="btn-rev-modal-delete joblink-btn-danger" data-confirm="Bạn có chắc chắn muốn xóa vĩnh viễn nhận xét này? Nhận xét sẽ bị gỡ khỏi hệ thống ngay lập tức.">
                    <?= icon('trash', '', 14) ?> <span>Xóa nhận xét</span>
                </button>
            </form>
            <button type="button" class="btn-rev-modal-close" onclick="closeReviewDetailModal()">Đóng</button>
        </div>
    </div>
</div>

<script>
const REV_TOTAL_COUNT = <?= $totalReviewsCount ?>;

function syncReviewTypePills(selectedType) {
    document.querySelectorAll('.rev-summary-pills .rev-pill').forEach(btn => {
        const pt = btn.getAttribute('data-pill-type') || '';
        btn.classList.toggle('is-active', pt === selectedType);
    });
}

function quickFilterReviewType(typeVal) {
    const typeSelect = document.getElementById('revTypeFilter');
    if (typeSelect) {
        typeSelect.value = typeVal;
    }
    applyReviewFiltersAndSort();
}

function applyReviewFiltersAndSort() {
    const tbody = document.getElementById('adminReviewsTableBody');
    if (!tbody) return;

    const q = (document.getElementById('revSearchInput')?.value || '').toLowerCase().trim();
    const typeFilter = document.getElementById('revTypeFilter')?.value || '';
    const ratingFilter = document.getElementById('revRatingFilter')?.value || '';
    const sortBy = document.getElementById('revSortSelect')?.value || 'newest';
    const resetBtn = document.getElementById('revResetBtn');
    const emptyRow = document.getElementById('revEmptyFilterRow');
    const countEl = document.getElementById('revVisibleCount');

    syncReviewTypePills(typeFilter);

    const rows = Array.from(tbody.querySelectorAll('tr.rev-data-row'));
    let visible = 0;

    rows.forEach(row => {
        const blob = (row.getAttribute('data-search') || '').toLowerCase();
        const tp = row.getAttribute('data-type') || '';
        const rt = row.getAttribute('data-rating') || '';
        const show = (!q || blob.indexOf(q) !== -1)
            && (!typeFilter || tp === typeFilter)
            && (!ratingFilter || rt === ratingFilter);
        row.style.display = show ? '' : 'none';
        if (show) visible++;
    });

    rows.sort((a, b) => {
        const idA = parseInt(a.getAttribute('data-id') || '0', 10);
        const idB = parseInt(b.getAttribute('data-id') || '0', 10);
        const rtA = parseInt(a.getAttribute('data-rating') || '0', 10);
        const rtB = parseInt(b.getAttribute('data-rating') || '0', 10);
        const empA = a.getAttribute('data-employer') || '';
        const empB = b.getAttribute('data-employer') || '';
        const skA = a.getAttribute('data-seeker') || '';
        const skB = b.getAttribute('data-seeker') || '';

        switch (sortBy) {
            case 'oldest':       return idA - idB;
            case 'rating_desc':  return (rtB - rtA) || (idB - idA);
            case 'rating_asc':   return (rtA - rtB) || (idB - idA);
            case 'employer_asc': return empA.localeCompare(empB, 'vi');
            case 'seeker_asc':   return skA.localeCompare(skB, 'vi');
            case 'newest':
            default:             return idB - idA;
        }
    });

    rows.forEach(row => tbody.appendChild(row));
    if (emptyRow) {
        tbody.appendChild(emptyRow);
        emptyRow.style.display = (rows.length > 0 && visible === 0) ? '' : 'none';
    }
    if (countEl) {
        countEl.textContent = (q || typeFilter || ratingFilter) ? (visible + '/' + REV_TOTAL_COUNT) : String(REV_TOTAL_COUNT);
    }
    if (resetBtn) {
        resetBtn.style.display = (q || typeFilter || ratingFilter || sortBy !== 'newest') ? 'inline-flex' : 'none';
    }
}

function resetReviewFilters() {
    document.getElementById('revSearchInput').value = '';
    document.getElementById('revTypeFilter').value = '';
    document.getElementById('revRatingFilter').value = '';
    document.getElementById('revSortSelect').value = 'newest';
    applyReviewFiltersAndSort();
}

function openReviewDetailFromRow(row) {
    if (!row) return;
    let payload = null;
    try {
        payload = JSON.parse(row.getAttribute('data-review-json') || '{}');
    } catch (e) {
        return;
    }

    const typeBadge = document.getElementById('rd_type_badge');
    const isSeekerToEmp = payload.type === 'employer_review';
    if (typeBadge) {
        typeBadge.className = 'rev-type-badge ' + (isSeekerToEmp ? 'rev-type-seeker' : 'rev-type-employer');
        typeBadge.textContent = payload.type_full || (isSeekerToEmp ? 'Người lao động đánh giá Doanh nghiệp' : 'Doanh nghiệp đánh giá Người lao động');
    }

    const setTxt = (id, val) => {
        const el = document.getElementById(id);
        if (el) el.textContent = val || '—';
    };

    setTxt('rd_rating', (payload.rating || 5) + '/5');
    setTxt('rd_employer', payload.employer_name);
    setTxt('rd_seeker', payload.seeker_name);
    setTxt('rd_criteria', payload.criteria_name);
    setTxt('rd_created', payload.created_at);
    setTxt('rd_content', payload.content || '(Không có nội dung nhận xét)');

    const delForm = document.getElementById('rd_delete_form');
    if (delForm && payload.delete_url) {
        delForm.action = payload.delete_url;
    }

    const modal = document.getElementById('reviewDetailModal');
    if (modal) modal.classList.add('is-open');
}

function closeReviewDetailModal() {
    const modal = document.getElementById('reviewDetailModal');
    if (modal) modal.classList.remove('is-open');
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeReviewDetailModal();
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/admin_layout.php';
?>
