<?php
ob_start();
$criteria = $criteria ?? [];
$totalCriteria = count($criteria);
$employerCritCount = 0;
$candidateCritCount = 0;
$nextOrderByType = ['employer' => 1, 'candidate' => 1];
foreach ($criteria as $c) {
    $t = $c['target_type'] ?? 'employer';
    if ($t === 'employer') $employerCritCount++;
    else $candidateCritCount++;
    $ord = intval($c['display_order'] ?? 0);
    if (isset($nextOrderByType[$t]) && $ord >= $nextOrderByType[$t]) {
        $nextOrderByType[$t] = $ord + 1;
    }
}
?>

<style>
.crit-page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    margin-bottom: 1.25rem;
}
.crit-page-header h1 {
    font-size: 1.5rem;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 0.2rem 0;
}
.crit-page-header p {
    color: #64748b;
    font-size: 0.9rem;
    margin: 0;
}
.crit-kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 0.9rem;
    margin-bottom: 1.25rem;
}
.crit-kpi-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 0.95rem 1.15rem;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
}
.crit-kpi-label {
    font-size: 0.8rem;
    font-weight: 700;
    color: #64748b;
}
.crit-kpi-num {
    font-size: 1.6rem;
    font-weight: 800;
    color: #0f172a;
    margin-top: 0.15rem;
    line-height: 1.15;
}
.crit-filter-bar {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    flex-wrap: wrap;
    padding: 0.75rem 0.9rem;
    margin-bottom: 0.9rem;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
}
.crit-search-wrap {
    position: relative;
    flex: 1 1 240px;
    min-width: 200px;
}
.crit-search-wrap input {
    width: 100%;
    height: 36px;
    padding: 0.35rem 0.7rem 0.35rem 2rem;
    font-size: 0.85rem;
    border-radius: 8px;
}
.crit-search-ico {
    position: absolute;
    left: 0.65rem;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    pointer-events: none;
    display: inline-flex;
}
.crit-filter-select {
    height: 36px !important;
    padding: 0.32rem 0.65rem !important;
    font-size: 0.84rem !important;
    border-radius: 8px !important;
    min-width: 175px;
    flex: 0 1 200px;
}
.btn-crit-search {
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
.btn-crit-search:hover {
    background: #0f766e;
    border-color: #0f766e;
}
.btn-crit-search svg { stroke: #ffffff; }
.btn-crit-reset {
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
.btn-crit-reset:hover { background: #f1f5f9; color: #0f172a; }
.crit-actions-row {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 0.35rem;
    white-space: nowrap;
}
.btn-crit-act {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.28rem;
    padding: 0.32rem 0.65rem;
    font-size: 0.78rem;
    font-weight: 600;
    border-radius: 6px;
    cursor: pointer;
    line-height: 1.15;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #334155;
    font-family: inherit;
    white-space: nowrap;
    transition: all 0.15s ease;
}
.btn-crit-edit { color: #0284c7; }
.btn-crit-edit:hover { background: #f0f9ff; border-color: #7dd3fc; color: #0369a1; }
.btn-crit-del { color: #e11d48; }
.btn-crit-del:hover { background: #fff1f2; border-color: #fda4af; color: #be123c; }

/* Modal Thêm / Sửa / Xoá tiêu chí */
.crit-modal-backdrop {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.6);
    backdrop-filter: blur(4px);
    z-index: 10000;
    align-items: center;
    justify-content: center;
    padding: 1rem;
}
.crit-modal-backdrop.is-open { display: flex; }
.crit-modal-box {
    background: #ffffff;
    border-radius: 16px;
    width: 100%;
    max-width: 500px;
    max-height: 92vh;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    border: 1px solid #e2e8f0;
    box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.28);
}
.crit-modal-box > form {
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
    min-height: 0;
    overflow: hidden;
    margin: 0;
}
.crit-modal-header {
    flex-shrink: 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.95rem 1.25rem;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}
.crit-modal-header h3 {
    margin: 0;
    font-size: 1.05rem;
    font-weight: 800;
    color: #0f172a;
    display: flex;
    align-items: center;
    gap: 0.45rem;
}
.crit-modal-close {
    border: none;
    background: transparent;
    font-size: 1.4rem;
    color: #64748b;
    cursor: pointer;
    line-height: 1;
    padding: 0 4px;
}
.crit-modal-close:hover { color: #0f172a; }
.crit-modal-body {
    flex: 1 1 auto;
    min-height: 0;
    padding: 1.1rem 1.25rem;
    overflow-y: auto;
}
.crit-modal-footer {
    flex-shrink: 0;
    padding: 0.85rem 1.25rem;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 0.55rem;
}
.crit-inline-err {
    display: none;
    background: #fff1f2;
    border: 1px solid #fecdd3;
    color: #be123c;
    border-radius: 8px;
    padding: 0.55rem 0.8rem;
    font-size: 0.82rem;
    font-weight: 600;
    margin-bottom: 0.85rem;
}
</style>

<div class="crit-page-header">
    <div>
        <h1 style="margin: 0;">Cấu hình tiêu chí đánh giá ca làm việc</h1>
    </div>
    <button type="button" class="btn btn-primary btn-sm" onclick="openCriteriaModal()" style="padding: 0.52rem 1rem; font-size: 0.86rem; font-weight: 700; border-radius: 8px; display: inline-flex; align-items: center; gap: 0.35rem;">
        <?= icon('plus', '', 14) ?> <span>Thêm tiêu chí mới</span>
    </button>
</div>

<!-- THỐNG KÊ NHANH -->
<div class="crit-kpi-grid">
    <div class="crit-kpi-card" style="border-left: 4px solid #0d9488;">
        <div class="crit-kpi-label">Tổng số tiêu chí</div>
        <div class="crit-kpi-num"><?= $totalCriteria ?></div>
    </div>
    <div class="crit-kpi-card" style="border-left: 4px solid #0284c7;">
        <div class="crit-kpi-label">Đánh giá nơi làm việc</div>
        <div class="crit-kpi-num" style="color: #0284c7;"><?= $employerCritCount ?></div>
    </div>
    <div class="crit-kpi-card" style="border-left: 4px solid #d97706;">
        <div class="crit-kpi-label">Đánh giá người lao động</div>
        <div class="crit-kpi-num" style="color: #d97706;"><?= $candidateCritCount ?></div>
    </div>
</div>

<!-- THANH TÌM KIẾM, LỌC VÀ SẮP XẾP -->
<form class="crit-filter-bar" onsubmit="event.preventDefault(); applyCriteriaFiltersAndSort();">
    <div class="crit-search-wrap">
        <span class="crit-search-ico"><?= icon('search', '', 14) ?></span>
        <input type="text" id="critSearchInput" class="form-control" placeholder="Tìm theo tên tiêu chí hoặc mã #ID..." oninput="applyCriteriaFiltersAndSort()">
    </div>

    <select id="critTargetFilter" class="form-control crit-filter-select" onchange="applyCriteriaFiltersAndSort()">
        <option value="">-- Tất cả đối tượng --</option>
        <option value="employer">Đánh giá nơi làm việc</option>
        <option value="candidate">Đánh giá người lao động</option>
    </select>

    <select id="critSortSelect" class="form-control crit-filter-select" onchange="applyCriteriaFiltersAndSort()">
        <option value="default">Sắp xếp: Mặc định</option>
        <option value="order_asc">Thứ tự (Tăng dần)</option>
        <option value="order_desc">Thứ tự (Giảm dần)</option>
        <option value="newest">Mới nhất (#ID giảm)</option>
        <option value="oldest">Cũ nhất (#ID tăng)</option>
        <option value="name_asc">Tên tiêu chí (A → Z)</option>
        <option value="name_desc">Tên tiêu chí (Z → A)</option>
        <option value="usage_desc">Dùng nhiều nhất</option>
    </select>

    <button type="submit" class="btn-crit-search">
        <?= icon('search', '', 13) ?> <span>Tìm kiếm</span>
    </button>
    <button type="button" id="critResetBtn" class="btn-crit-reset" onclick="resetCriteriaFilters()">
        Đặt lại
    </button>
</form>

<div class="table-responsive adm-fullheight-table">
        <table class="table" style="margin: 0;">
            <thead>
                <tr>
                    <th style="width: 72px; white-space: nowrap;">ID</th>
                    <th style="width: 220px; white-space: nowrap;">Đối tượng áp dụng</th>
                    <th>Tên tiêu chí nhận xét</th>
                    <th style="width: 130px; white-space: nowrap;">Thứ tự hiển thị</th>
                    <th style="width: 115px; white-space: nowrap; text-align: center;">Lượt dùng</th>
                    <th style="width: 150px; white-space: nowrap; text-align: right;">Thao tác</th>
                </tr>
            </thead>
            <tbody id="criteriaTableBody">
                <?php if (empty($criteria)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 2rem; color: #64748b;">
                            Chưa có tiêu chí đánh giá nào. Hãy bấm <strong>Thêm tiêu chí mới</strong> để khởi tạo!
                        </td>
                    </tr>
                <?php else: ?>
                    <?php
                    $criteriaJsMap = [];
                    foreach ($criteria as $crit):
                        $cid = intval($crit['criteria_id']);
                        $targetType = $crit['target_type'] ?? 'employer';
                        $usageCount = intval($crit['usage_count'] ?? 0);
                        $dispOrder = intval($crit['display_order'] ?? 0);
                        $targetText = ($targetType === 'employer') ? 'Đánh giá nơi làm việc' : 'Đánh giá người lao động';
                        $searchBlob = mb_strtolower('#' . $cid . ' ' . $crit['criteria_name'] . ' ' . $targetText, 'UTF-8');

                        $criteriaJsMap[$cid] = [
                            'criteria_id'   => $cid,
                            'target_type'   => $targetType,
                            'criteria_name' => $crit['criteria_name'] ?? '',
                            'display_order' => $dispOrder,
                            'usage_count'   => $usageCount
                        ];
                    ?>
                        <tr class="crit-data-row"
                            data-id="<?= $cid ?>"
                            data-target="<?= htmlspecialchars($targetType) ?>"
                            data-name="<?= htmlspecialchars(mb_strtolower($crit['criteria_name'] ?? '', 'UTF-8')) ?>"
                            data-order="<?= $dispOrder ?>"
                            data-usage="<?= $usageCount ?>"
                            data-search="<?= htmlspecialchars($searchBlob) ?>">
                            <td style="font-weight: 700; color: #64748b; white-space: nowrap;">#<?= $cid ?></td>
                            <td style="white-space: nowrap;">
                                <span class="badge <?= $targetType === 'employer' ? 'badge-primary' : 'badge-warning' ?>" style="display: inline-flex; align-items: center; gap: 0.3rem;">
                                    <?= $targetType === 'employer' ? icon('building', '', 13) . ' <span>Đánh giá nơi làm việc</span>' : icon('user', '', 13) . ' <span>Đánh giá người lao động</span>' ?>
                                </span>
                            </td>
                            <td><strong style="color: #0f172a;"><?= htmlspecialchars($crit['criteria_name']) ?></strong></td>
                            <td style="white-space: nowrap; color: #475569; font-weight: 600;">Thứ tự: <?= $dispOrder ?></td>
                            <td style="text-align: center; white-space: nowrap;">
                                <span style="display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 0.76rem; font-weight: 700; background: #f1f5f9; color: #334155;">
                                    <?= $usageCount ?> lượt
                                </span>
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                <div class="crit-actions-row">
                                    <button type="button" class="btn-crit-act btn-crit-edit" onclick="openCriteriaModal(<?= $cid ?>)">
                                        <?= icon('edit', '', 13) ?> <span>Sửa</span>
                                    </button>
                                    <button type="button" class="btn-crit-act btn-crit-del" onclick="openCriteriaDeleteModal(<?= $cid ?>)">
                                        <?= icon('trash', '', 13) ?> <span>Xoá</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr id="critEmptyFilterRow" style="display: none;">
                        <td colspan="6" style="text-align: center; padding: 2rem; color: #64748b;">
                            Không tìm thấy tiêu chí nào phù hợp với điều kiện lọc hiện tại.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
    </table>
</div>

<!-- MODAL THÊM / SỬA TIÊU CHÍ ĐÁNH GIÁ -->
<div class="crit-modal-backdrop" id="criteriaFormModal">
    <div class="crit-modal-box">
        <div class="crit-modal-header">
            <h3 id="critModalTitle"><?= icon('plus', '', 16) ?> <span>Thêm tiêu chí đánh giá mới</span></h3>
            <button type="button" class="crit-modal-close" onclick="closeCriteriaModal('criteriaFormModal')">&times;</button>
        </div>
        <form id="criteriaForm" onsubmit="submitCriteriaForm(event)">
            <div class="crit-modal-body">
                <div class="crit-inline-err" id="critFormErr"></div>
                <input type="hidden" id="cf_criteria_id" value="">

                <div class="form-group" style="margin-bottom: 0.9rem;">
                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Đối tượng áp dụng *</label>
                    <select name="target_type" id="cf_target_type" class="form-control" required onchange="onCriteriaTargetChange()">
                        <option value="employer">Đánh giá nơi làm việc (Người lao động đánh giá Doanh nghiệp)</option>
                        <option value="candidate">Đánh giá người lao động (Doanh nghiệp đánh giá Người lao động)</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 0.9rem;">
                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Tên tiêu chí nhận xét *</label>
                    <input type="text" name="criteria_name" id="cf_criteria_name" class="form-control" maxlength="150" required placeholder="VD: Môi trường làm việc &amp; Đồng nghiệp">
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Thứ tự hiển thị *</label>
                    <input type="number" name="display_order" id="cf_display_order" class="form-control" min="1" max="999" required value="1">
                </div>
            </div>
            <div class="crit-modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" onclick="closeCriteriaModal('criteriaFormModal')" style="padding: 0.48rem 1rem;">Hủy bỏ</button>
                <button type="submit" id="cf_submit_btn" class="btn btn-primary btn-sm" style="padding: 0.48rem 1.2rem; font-weight: 700;">Lưu tiêu chí</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL XÁC NHẬN XOÁ TIÊU CHÍ -->
<div class="crit-modal-backdrop" id="criteriaDeleteModal">
    <div class="crit-modal-box" style="max-width: 440px;">
        <div class="crit-modal-header" style="background: #fff1f2; border-bottom-color: #fecdd3;">
            <h3 style="color: #be123c;"><?= icon('alert_triangle', '', 17) ?> <span>Xác nhận xoá tiêu chí</span></h3>
            <button type="button" class="crit-modal-close" onclick="closeCriteriaModal('criteriaDeleteModal')">&times;</button>
        </div>
        <div class="crit-modal-body">
            <div class="crit-inline-err" id="critDelErr"></div>
            <input type="hidden" id="cd_criteria_id" value="">
            <p style="font-size: 0.9rem; color: #334155; margin: 0 0 0.7rem;">
                Bạn có chắc chắn muốn xoá tiêu chí <strong id="cd_criteria_name" style="color: #0f172a;">—</strong>?
            </p>
            <div id="cd_usage_warn" style="display: none; background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 0.65rem 0.85rem; font-size: 0.82rem; color: #92400e;">
                Tiêu chí này đang được gắn với <strong id="cd_usage_count">0</strong> bài đánh giá cũ. Khi xoá, các bài đánh giá cũ vẫn được giữ nguyên nội dung và chỉ gỡ liên kết tới tiêu chí này.
            </div>
        </div>
        <div class="crit-modal-footer">
            <button type="button" class="btn btn-secondary btn-sm" onclick="closeCriteriaModal('criteriaDeleteModal')" style="padding: 0.48rem 1rem;">Hủy bỏ</button>
            <button type="button" id="cd_confirm_btn" class="btn btn-danger btn-sm" onclick="confirmDeleteCriteria()" style="padding: 0.48rem 1.15rem; font-weight: 700;">Xác nhận xoá</button>
        </div>
    </div>
</div>

<script>
const CRITERIA_MAP = <?= json_encode($criteriaJsMap ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const CRITERIA_NEXT_ORDER = <?= json_encode($nextOrderByType, JSON_UNESCAPED_UNICODE) ?>;
const CRITERIA_API = {
    create: '<?= url('/admin/review-criteria/create') ?>',
    update: '<?= url('/admin/review-criteria/update/') ?>',
    delete: '<?= url('/admin/review-criteria/delete/') ?>'
};

function showCriteriaToast(msg, type) {
    if (window.Toast && typeof window.Toast.show === 'function') {
        window.Toast.show(msg, type || 'success');
        return;
    }
    alert(msg);
}

function openCriteriaModal(criteriaId) {
    const errEl = document.getElementById('critFormErr');
    if (errEl) { errEl.style.display = 'none'; errEl.textContent = ''; }

    const item = criteriaId ? (CRITERIA_MAP[criteriaId] || CRITERIA_MAP[String(criteriaId)]) : null;
    const isEdit = !!item;

    document.getElementById('cf_criteria_id').value = isEdit ? item.criteria_id : '';
    document.getElementById('cf_target_type').value = isEdit ? item.target_type : 'employer';
    document.getElementById('cf_criteria_name').value = isEdit ? item.criteria_name : '';
    document.getElementById('cf_display_order').value = isEdit ? item.display_order : (CRITERIA_NEXT_ORDER['employer'] || 1);

    document.getElementById('critModalTitle').innerHTML = isEdit
        ? '<span>Chỉnh sửa tiêu chí #' + item.criteria_id + '</span>'
        : '<span>Thêm tiêu chí đánh giá mới</span>';
    document.getElementById('cf_submit_btn').textContent = isEdit ? 'Lưu thay đổi' : 'Thêm tiêu chí';

    document.getElementById('criteriaFormModal')?.classList.add('is-open');
    setTimeout(() => document.getElementById('cf_criteria_name')?.focus(), 50);
}

function onCriteriaTargetChange() {
    const isEdit = !!document.getElementById('cf_criteria_id').value;
    if (!isEdit) {
        const t = document.getElementById('cf_target_type').value;
        document.getElementById('cf_display_order').value = CRITERIA_NEXT_ORDER[t] || 1;
    }
}

function openCriteriaDeleteModal(criteriaId) {
    const item = CRITERIA_MAP[criteriaId] || CRITERIA_MAP[String(criteriaId)];
    if (!item) return;

    const errEl = document.getElementById('critDelErr');
    if (errEl) { errEl.style.display = 'none'; errEl.textContent = ''; }

    document.getElementById('cd_criteria_id').value = item.criteria_id;
    document.getElementById('cd_criteria_name').textContent = '#' + item.criteria_id + ' — ' + item.criteria_name;

    const warnBox = document.getElementById('cd_usage_warn');
    if (item.usage_count > 0) {
        document.getElementById('cd_usage_count').textContent = String(item.usage_count);
        warnBox.style.display = 'block';
    } else {
        warnBox.style.display = 'none';
    }

    document.getElementById('criteriaDeleteModal')?.classList.add('is-open');
}

function closeCriteriaModal(modalId) {
    document.getElementById(modalId)?.classList.remove('is-open');
}

async function submitCriteriaForm(e) {
    e.preventDefault();
    const errEl = document.getElementById('critFormErr');
    const btn = document.getElementById('cf_submit_btn');
    const origText = btn.textContent;
    const cid = document.getElementById('cf_criteria_id').value;

    errEl.style.display = 'none';
    btn.disabled = true;
    btn.textContent = 'Đang lưu...';

    try {
        const fd = new FormData(document.getElementById('criteriaForm'));
        const endpoint = cid ? (CRITERIA_API.update + cid) : CRITERIA_API.create;
        const res = await fetch(endpoint, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (res.ok && data.success) {
            closeCriteriaModal('criteriaFormModal');
            showCriteriaToast(data.message || 'Đã lưu tiêu chí thành công!', 'success');
            setTimeout(() => window.location.reload(), 350);
        } else {
            errEl.textContent = data.message || 'Không thể lưu tiêu chí!';
            errEl.style.display = 'block';
            btn.disabled = false;
            btn.textContent = origText;
        }
    } catch (err) {
        errEl.textContent = 'Lỗi kết nối máy chủ, vui lòng thử lại!';
        errEl.style.display = 'block';
        btn.disabled = false;
        btn.textContent = origText;
    }
}

async function confirmDeleteCriteria() {
    const cid = document.getElementById('cd_criteria_id').value;
    if (!cid) return;
    const errEl = document.getElementById('critDelErr');
    const btn = document.getElementById('cd_confirm_btn');
    const origText = btn.textContent;

    errEl.style.display = 'none';
    btn.disabled = true;
    btn.textContent = 'Đang xoá...';

    try {
        const res = await fetch(CRITERIA_API.delete + cid, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (res.ok && data.success) {
            closeCriteriaModal('criteriaDeleteModal');
            showCriteriaToast(data.message || 'Đã xoá tiêu chí thành công!', 'success');
            setTimeout(() => window.location.reload(), 350);
        } else {
            errEl.textContent = data.message || 'Không thể xoá tiêu chí!';
            errEl.style.display = 'block';
            btn.disabled = false;
            btn.textContent = origText;
        }
    } catch (err) {
        errEl.textContent = 'Lỗi kết nối máy chủ, vui lòng thử lại!';
        errEl.style.display = 'block';
        btn.disabled = false;
        btn.textContent = origText;
    }
}

function applyCriteriaFiltersAndSort() {
    const tbody = document.getElementById('criteriaTableBody');
    if (!tbody) return;

    const q = (document.getElementById('critSearchInput')?.value || '').toLowerCase().trim();
    const targetFilter = document.getElementById('critTargetFilter')?.value || '';
    const sortBy = document.getElementById('critSortSelect')?.value || 'default';
    const resetBtn = document.getElementById('critResetBtn');
    const emptyRow = document.getElementById('critEmptyFilterRow');
    const countEl = document.getElementById('critVisibleCount');

    const rows = Array.from(tbody.querySelectorAll('tr.crit-data-row'));
    let visible = 0;

    rows.forEach(row => {
        const blob = (row.getAttribute('data-search') || '').toLowerCase();
        const t = row.getAttribute('data-target') || '';
        const show = (!q || blob.indexOf(q) !== -1) && (!targetFilter || t === targetFilter);
        row.style.display = show ? '' : 'none';
        if (show) visible++;
    });

    rows.sort((a, b) => {
        const idA = parseInt(a.getAttribute('data-id') || '0', 10);
        const idB = parseInt(b.getAttribute('data-id') || '0', 10);
        const ordA = parseInt(a.getAttribute('data-order') || '0', 10);
        const ordB = parseInt(b.getAttribute('data-order') || '0', 10);
        const useA = parseInt(a.getAttribute('data-usage') || '0', 10);
        const useB = parseInt(b.getAttribute('data-usage') || '0', 10);
        const nameA = a.getAttribute('data-name') || '';
        const nameB = b.getAttribute('data-name') || '';
        const tA = a.getAttribute('data-target') || '';
        const tB = b.getAttribute('data-target') || '';

        switch (sortBy) {
            case 'order_asc':  return (ordA - ordB) || (idA - idB);
            case 'order_desc': return (ordB - ordA) || (idB - idA);
            case 'newest':     return idB - idA;
            case 'oldest':     return idA - idB;
            case 'name_asc':   return nameA.localeCompare(nameB, 'vi');
            case 'name_desc':  return nameB.localeCompare(nameA, 'vi');
            case 'usage_desc': return (useB - useA) || (idA - idB);
            case 'default':
            default:           return tA.localeCompare(tB) || (ordA - ordB) || (idA - idB);
        }
    });

    rows.forEach(row => tbody.appendChild(row));
    if (emptyRow) {
        tbody.appendChild(emptyRow);
        emptyRow.style.display = (rows.length > 0 && visible === 0) ? '' : 'none';
    }
    if (countEl) countEl.textContent = String(visible);
    if (resetBtn) {
        resetBtn.style.display = (q || targetFilter || sortBy !== 'default') ? 'inline-flex' : 'none';
    }
}

function resetCriteriaFilters() {
    document.getElementById('critSearchInput').value = '';
    document.getElementById('critTargetFilter').value = '';
    document.getElementById('critSortSelect').value = 'default';
    applyCriteriaFiltersAndSort();
}

['criteriaFormModal', 'criteriaDeleteModal'].forEach(id => {
    document.getElementById(id)?.addEventListener('click', function(e) {
        if (e.target === this) closeCriteriaModal(id);
    });
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeCriteriaModal('criteriaFormModal');
        closeCriteriaModal('criteriaDeleteModal');
    }
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/admin_layout.php';
?>
