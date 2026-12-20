<?php
ob_start();

$currentAdminId = intval($_SESSION['user']['account_id'] ?? 0);
$activeTab = $activeTab ?? 'staffs';
$staffFilters = $staffFilters ?? [];
$accFilters = $accFilters ?? [];
$allStaffs = $allStaffs ?? $staffs;
$allStaffAccounts = $allStaffAccounts ?? $staffAccounts;
$departments = $departments ?? [];
$systemRoles = $systemRoles ?? [];
$permissionCatalog = $permissionCatalog ?? PermissionService::getCatalog();
$permissionGroups = $permissionGroups ?? PermissionService::getGroupedCatalog();
$roleDefaultPerms = $roleDefaultPerms ?? [];

// Thống kê nhanh
$totalStaffCount = count($allStaffs);
$workingStaffCount = 0;
$unlinkedStaffCount = 0;
foreach ($allStaffs as $s) {
    if (($s['work_status'] ?? 'active') === 'active') $workingStaffCount++;
    if (empty($s['account_id'])) $unlinkedStaffCount++;
}
$totalAccCount = count($allStaffAccounts);
$activeAccCount = 0;
$bannedAccCount = 0;
foreach ($allStaffAccounts as $a) {
    if (($a['account_status'] ?? 'active') === 'active') $activeAccCount++;
    else $bannedAccCount++;
}

$workStatusLabels = [
    'active'   => ['label' => 'Đang làm việc', 'class' => 'badge-success'],
    'inactive' => ['label' => 'Tạm nghỉ', 'class' => 'badge-warning'],
    'resigned' => ['label' => 'Đã nghỉ việc', 'class' => 'badge-danger']
];

$roleBadgeStyles = [
    'SUPER_ADMIN' => 'background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;',
    'SUB_ADMIN'   => 'background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;',
    'CSKH_STAFF'  => 'background:#f0fdfa;color:#0f766e;border:1px solid #99f6e4;'
];
?>

<style>
.staff-page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
    margin-bottom: 1.15rem;
}
.staff-page-header h1 {
    font-size: 1.5rem;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 0.2rem 0;
}
.staff-page-header p {
    color: #64748b;
    font-size: 0.9rem;
    margin: 0;
}
.staff-header-actions {
    display: flex;
    gap: 0.55rem;
    flex-wrap: wrap;
}
.staff-kpi-strip {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0.85rem;
    margin-bottom: 1.15rem;
}
.staff-kpi-box {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 0.9rem 1.05rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
}
.staff-kpi-label {
    font-size: 0.76rem;
    font-weight: 700;
    color: #64748b;
    margin-bottom: 0.2rem;
}
.staff-kpi-num {
    font-size: 1.45rem;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.1;
}
.staff-kpi-sub {
    font-size: 0.73rem;
    color: #64748b;
    margin-top: 0.2rem;
}
.staff-kpi-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.staff-tabs-card {
    background: transparent;
    border: none;
    border-radius: 0;
    box-shadow: none;
    overflow: visible;
    flex: 1 0 auto;
    display: flex;
    flex-direction: column;
}
.staff-tabs-nav {
    display: flex;
    align-items: stretch;
    gap: 0.25rem;
    padding: 0 0.75rem;
    margin-bottom: 0.85rem;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
    overflow-x: auto;
}
.staff-tab-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.85rem 1.1rem;
    border: none;
    border-bottom: 2.5px solid transparent;
    background: transparent;
    color: #475569;
    font-size: 0.88rem;
    font-weight: 700;
    font-family: inherit;
    cursor: pointer;
    white-space: nowrap;
    transition: all 0.15s ease;
}
.staff-tab-btn:hover {
    color: #0f766e;
    background: rgba(240, 253, 250, 0.7);
}
.staff-tab-btn.is-active {
    color: #0f766e;
    background: #ffffff;
    border-bottom-color: #0d9488;
}
.staff-tab-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 22px;
    height: 20px;
    padding: 0 6px;
    border-radius: 999px;
    font-size: 0.72rem;
    font-weight: 800;
    background: #e2e8f0;
    color: #475569;
}
.staff-tab-btn.is-active .staff-tab-count {
    background: #ccfbf1;
    color: #0f766e;
}
.staff-tab-panel {
    padding: 0;
    flex: 1 0 auto;
    display: flex;
    flex-direction: column;
}
.staff-tab-panel[hidden] {
    display: none !important;
}
.staff-filter-bar {
    display: flex;
    gap: 0.45rem;
    flex-wrap: wrap;
    align-items: center;
    margin-bottom: 0.9rem;
    padding: 0.72rem 0.85rem;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
    border-radius: 10px;
}
.staff-filter-search {
    flex: 1.8;
    min-width: 185px;
    position: relative;
}
.staff-filter-search input {
    padding-left: 2rem;
    height: 36px;
    font-size: 0.84rem;
    border-radius: 8px;
}
.staff-filter-search .search-ico {
    position: absolute;
    left: 0.65rem;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    pointer-events: none;
    display: inline-flex;
}
.staff-filter-select {
    flex: 1;
    min-width: 118px;
    height: 36px !important;
    font-size: 0.82rem !important;
    border-radius: 8px !important;
    padding: 0.32rem 0.55rem !important;
}
.staff-actions-row {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 0.32rem;
    flex-wrap: nowrap;
    white-space: nowrap;
}
.btn-st-act {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.28rem;
    padding: 0.32rem 0.6rem;
    font-size: 0.77rem;
    font-weight: 600;
    border-radius: 6px;
    cursor: pointer;
    line-height: 1.1;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #334155;
    font-family: inherit;
    transition: all 0.15s ease;
    white-space: nowrap;
}
.btn-st-act:hover { background: #f1f5f9; border-color: #94a3b8; color: #0f172a; }
.btn-st-edit { color: #0284c7; }
.btn-st-edit:hover { background: #f0f9ff; border-color: #7dd3fc; color: #0369a1; }
.btn-st-perm { color: #0f766e; }
.btn-st-perm:hover { background: #f0fdfa; border-color: #5eead4; color: #115e59; }
.btn-st-link { color: #6d28d9; }
.btn-st-link:hover { background: #f5f3ff; border-color: #c4b5fd; color: #5b21b6; }
.btn-st-lock,
.btn-st-unlock {
    min-width: 72px;
}
.btn-st-lock { color: #b45309; }
.btn-st-lock:hover { background: #fffbeb; border-color: #fcd34d; color: #92400e; }
.btn-st-unlock { color: #15803d; }
.btn-st-unlock:hover { background: #f0fdf4; border-color: #86efac; color: #166534; }
.btn-st-del { color: #e11d48; }
.btn-st-del:hover { background: #fff1f2; border-color: #fda4af; color: #be123c; }

.perm-chips-wrap {
    display: flex;
    flex-wrap: wrap;
    gap: 0.3rem;
    align-items: center;
    max-width: 380px;
}
.perm-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.16rem 0.48rem;
    border-radius: 999px;
    font-size: 0.72rem;
    font-weight: 600;
    background: #f0fdfa;
    color: #0f766e;
    border: 1px solid #99f6e4;
    line-height: 1.25;
}
.perm-chip-remove {
    border: none;
    background: transparent;
    color: #0f766e;
    font-size: 0.85rem;
    font-weight: 800;
    line-height: 1;
    padding: 0 1px;
    cursor: pointer;
    border-radius: 50%;
    transition: all 0.12s ease;
}
.perm-chip-remove:hover {
    background: #fee2e2;
    color: #dc2626;
}
.perm-chip-add-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.15rem;
    padding: 0.15rem 0.5rem;
    border-radius: 999px;
    font-size: 0.72rem;
    font-weight: 700;
    background: #ffffff;
    color: #0284c7;
    border: 1px dashed #7dd3fc;
    cursor: pointer;
    font-family: inherit;
    transition: all 0.15s ease;
}
.perm-chip-add-btn:hover {
    background: #e0f2fe;
    border-color: #0284c7;
}
.perm-count-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.28rem 0.68rem;
    border-radius: 999px;
    font-size: 0.8rem;
    font-weight: 700;
    background: #f0fdfa;
    border: 1px solid #99f6e4;
    color: #0f766e;
    cursor: pointer;
    font-family: inherit;
    white-space: nowrap;
    transition: background-color 0.15s ease, border-color 0.15s ease;
}
.perm-count-pill:hover {
    background: #ccfbf1;
    border-color: #0d9488;
}
.perm-count-pill.is-empty {
    background: #fef2f2;
    border-color: #fecaca;
    color: #dc2626;
}
.perm-count-pill.is-empty:hover {
    background: #fee2e2;
    border-color: #f87171;
}
.staff-role-pill {
    display: inline-flex;
    align-items: center;
    padding: 0.14rem 0.5rem;
    border-radius: 999px;
    font-size: 0.72rem;
    font-weight: 700;
    white-space: nowrap;
}
.staff-modal-backdrop {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.65);
    backdrop-filter: blur(4px);
    z-index: 10000;
    align-items: center;
    justify-content: center;
    padding: 1rem;
}
.staff-modal-backdrop.is-open {
    display: flex;
}
.staff-modal-box {
    background: #ffffff;
    border-radius: 16px;
    width: 100%;
    max-width: 580px;
    max-height: 92vh;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    border: 1px solid #e2e8f0;
    box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.3);
}
.staff-modal-box.is-wide {
    max-width: 760px;
}
.staff-modal-box > form {
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
    min-height: 0;
    overflow: hidden;
    margin: 0;
}
.staff-modal-header {
    flex-shrink: 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.85rem 1.25rem;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}
.staff-modal-header h3 {
    margin: 0;
    font-size: 1.02rem;
    font-weight: 800;
    color: #0f172a;
    display: flex;
    align-items: center;
    gap: 0.45rem;
}
.staff-modal-close {
    border: none;
    background: transparent;
    font-size: 1.4rem;
    color: #64748b;
    cursor: pointer;
    line-height: 1;
    padding: 0 4px;
}
.staff-modal-close:hover { color: #0f172a; }
.staff-modal-body {
    flex: 1 1 auto;
    min-height: 0;
    padding: 0.95rem 1.25rem;
    overflow-y: auto;
}
.staff-modal-body .form-group {
    margin-bottom: 0.65rem;
}
.staff-modal-body .form-label {
    margin-bottom: 0.25rem;
    font-size: 0.82rem;
}
.staff-modal-body .form-control {
    height: 36px;
    padding: 0.35rem 0.7rem;
    font-size: 0.86rem;
}
.staff-modal-footer {
    flex-shrink: 0;
    padding: 0.75rem 1.25rem;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 0.6rem;
}
.modal-grid-2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.65rem 0.85rem;
}
.perm-groups-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.6rem;
}
.perm-group-block {
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 0.6rem 0.75rem;
    background: #fcfdfe;
    display: flex;
    flex-direction: column;
}
.perm-group-title {
    font-size: 0.72rem;
    font-weight: 800;
    color: #0f766e;
    margin-bottom: 0.42rem;
    text-transform: uppercase;
    letter-spacing: 0.02em;
}
.perm-group-list {
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
}
.perm-check-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.38rem 0.55rem;
}
.perm-check-item {
    display: flex;
    align-items: center;
    gap: 0.48rem;
    padding: 0.4rem 0.65rem;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    cursor: pointer;
    transition: all 0.15s ease;
    user-select: none;
    min-width: 0;
}
.perm-check-item:hover {
    border-color: #99f6e4;
    background: #f0fdfa;
}
.perm-check-item:has(input:checked) {
    border-color: #0d9488;
    background: #f0fdfa;
}
.perm-check-item input[type="checkbox"] {
    width: 15px;
    height: 15px;
    margin: 0;
    accent-color: #0d9488;
    flex-shrink: 0;
}
.perm-check-name {
    font-size: 0.81rem;
    font-weight: 600;
    color: #0f172a;
    line-height: 1.25;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.modal-inline-error {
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
@media (max-width: 1024px) {
    .staff-kpi-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 680px) {
    .staff-kpi-strip,
    .modal-grid-2,
    .perm-groups-grid,
    .perm-check-grid { grid-template-columns: 1fr; }
}
</style>

<!-- 1. TIÊU ĐỀ TRANG & NÚT THAO TÁC NHANH -->
<div class="staff-page-header">
    <div>
        <h1 style="margin: 0;">Quản lý nhân viên nội bộ</h1>
    </div>
    <div class="staff-header-actions">
        <button type="button" class="btn btn-primary btn-sm" onclick="openStaffModal()" style="padding: 0.55rem 1rem; font-size: 0.86rem; border-radius: 8px;">
            + Thêm nhân viên
        </button>
        <button type="button" class="btn btn-secondary btn-sm" onclick="openAccountModal()" style="padding: 0.55rem 1rem; font-size: 0.86rem; border-radius: 8px;">
            + Tạo tài khoản NV
        </button>
    </div>
</div>

<!-- 2. THỐNG KÊ TỔNG QUAN -->
<div class="staff-kpi-strip">
    <div class="staff-kpi-box">
        <div>
            <div class="staff-kpi-label">Tổng nhân viên</div>
            <div class="staff-kpi-num"><?= $totalStaffCount ?></div>
            <div class="staff-kpi-sub"><?= count($departments) ?> bộ phận</div>
        </div>
        <div class="staff-kpi-icon" style="background: #f0fdfa; color: #0d9488;"><?= icon('user', '', 20) ?></div>
    </div>
    <div class="staff-kpi-box">
        <div>
            <div class="staff-kpi-label">Đang làm việc</div>
            <div class="staff-kpi-num" style="color: #059669;"><?= $workingStaffCount ?></div>
            <div class="staff-kpi-sub"><?= max(0, $totalStaffCount - $workingStaffCount) ?> tạm nghỉ / đã nghỉ</div>
        </div>
        <div class="staff-kpi-icon" style="background: #ecfdf5; color: #059669;"><?= icon('check', '', 20) ?></div>
    </div>
    <div class="staff-kpi-box">
        <div>
            <div class="staff-kpi-label">Tài khoản đăng nhập</div>
            <div class="staff-kpi-num" style="color: #0284c7;"><?= $totalAccCount ?></div>
            <div class="staff-kpi-sub"><?= $activeAccCount ?> hoạt động • <?= $bannedAccCount ?> khóa</div>
        </div>
        <div class="staff-kpi-icon" style="background: #eff6ff; color: #0284c7;"><?= icon('shield_check', '', 20) ?></div>
    </div>
    <div class="staff-kpi-box">
        <div>
            <div class="staff-kpi-label">NV chưa cấp tài khoản</div>
            <div class="staff-kpi-num" style="color: <?= $unlinkedStaffCount > 0 ? '#d97706' : '#0f172a' ?>;"><?= $unlinkedStaffCount ?></div>
            <div class="staff-kpi-sub"><?= $totalStaffCount - $unlinkedStaffCount ?> NV đã có tài khoản</div>
        </div>
        <div class="staff-kpi-icon" style="background: #fffbeb; color: #d97706;"><?= icon('lock', '', 20) ?></div>
    </div>
</div>

<!-- 3. KHUNG 2 TAB CHÍNH: NHÂN VIÊN & TÀI KHOẢN / PHÂN QUYỀN -->
<div class="staff-tabs-card">
    <div class="staff-tabs-nav" role="tablist">
        <button type="button" class="staff-tab-btn <?= $activeTab === 'staffs' ? 'is-active' : '' ?>" id="tabBtnStaffs" onclick="switchStaffTab('staffs')">
            <?= icon('user', '', 15) ?>
            <span>Danh sách nhân viên</span>
            <span class="staff-tab-count"><?= count($staffs) ?></span>
        </button>
        <button type="button" class="staff-tab-btn <?= $activeTab === 'accounts' ? 'is-active' : '' ?>" id="tabBtnAccounts" onclick="switchStaffTab('accounts')">
            <?= icon('shield_check', '', 15) ?>
            <span>Tài khoản đăng nhập & Phân quyền</span>
            <span class="staff-tab-count"><?= count($staffAccounts) ?></span>
        </button>
    </div>

    <!-- ===================================================================== -->
    <!-- TAB 1: DANH SÁCH NHÂN VIÊN NỘI BỘ (THÊM / SỬA / XOÁ / TÌM / SẮP XẾP)  -->
    <!-- ===================================================================== -->
    <div class="staff-tab-panel" id="tabPanelStaffs" <?= $activeTab !== 'staffs' ? 'hidden' : '' ?>>
        <form method="GET" action="<?= url('/admin/staffs') ?>" class="staff-filter-bar" id="staffFilterForm">
            <input type="hidden" name="tab" value="staffs">
            <div class="staff-filter-search">
                <span class="search-ico"><?= icon('search', '', 14) ?></span>
                <input type="text" name="q" id="staffLiveSearch" class="form-control"
                       value="<?= htmlspecialchars($staffFilters['q'] ?? '') ?>"
                       placeholder="Tìm theo mã NV, họ tên, bộ phận, chức vụ, SĐT, @username...">
            </div>
            <select name="department" class="form-control staff-filter-select" onchange="this.form.submit()">
                <option value="">-- Tất cả bộ phận --</option>
                <?php foreach ($departments as $dept): ?>
                    <option value="<?= htmlspecialchars($dept) ?>" <?= ($staffFilters['department'] ?? '') === $dept ? 'selected' : '' ?>>
                        <?= htmlspecialchars($dept) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="work_status" class="form-control staff-filter-select" onchange="this.form.submit()">
                <option value="">-- Trạng thái NV --</option>
                <option value="active" <?= ($staffFilters['work_status'] ?? '') === 'active' ? 'selected' : '' ?>>Đang làm việc</option>
                <option value="inactive" <?= ($staffFilters['work_status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Tạm nghỉ</option>
                <option value="resigned" <?= ($staffFilters['work_status'] ?? '') === 'resigned' ? 'selected' : '' ?>>Đã nghỉ việc</option>
            </select>
            <select name="link_status" class="form-control staff-filter-select" onchange="this.form.submit()">
                <option value="">-- Liên kết TK --</option>
                <option value="linked" <?= ($staffFilters['link_status'] ?? '') === 'linked' ? 'selected' : '' ?>>Đã cấp tài khoản</option>
                <option value="unlinked" <?= ($staffFilters['link_status'] ?? '') === 'unlinked' ? 'selected' : '' ?>>Chưa cấp tài khoản</option>
            </select>
            <select name="sort" class="form-control staff-filter-select" onchange="this.form.submit()">
                <option value="id_asc" <?= ($staffFilters['sort'] ?? 'id_asc') === 'id_asc' ? 'selected' : '' ?>>Sắp xếp: Mã NV ↑</option>
                <option value="id_desc" <?= ($staffFilters['sort'] ?? '') === 'id_desc' ? 'selected' : '' ?>>Mã NV giảm dần</option>
                <option value="name_asc" <?= ($staffFilters['sort'] ?? '') === 'name_asc' ? 'selected' : '' ?>>Họ tên (A → Z)</option>
                <option value="name_desc" <?= ($staffFilters['sort'] ?? '') === 'name_desc' ? 'selected' : '' ?>>Họ tên (Z → A)</option>
                <option value="dept_asc" <?= ($staffFilters['sort'] ?? '') === 'dept_asc' ? 'selected' : '' ?>>Bộ phận (A → Z)</option>
                <option value="newest" <?= ($staffFilters['sort'] ?? '') === 'newest' ? 'selected' : '' ?>>Mới thêm nhất</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm" style="height: 36px; padding: 0 0.9rem; border-radius: 8px;">Lọc</button>
            <?php if (!empty($staffFilters['q']) || !empty($staffFilters['department']) || !empty($staffFilters['work_status']) || !empty($staffFilters['link_status']) || ($staffFilters['sort'] ?? 'id_asc') !== 'id_asc'): ?>
                <a href="<?= url('/admin/staffs?tab=staffs') ?>" class="btn btn-secondary btn-sm" style="height: 36px; padding: 0 0.8rem; border-radius: 8px;">Đặt lại</a>
            <?php endif; ?>
        </form>

        <div class="table-responsive adm-fullheight-table">
            <table class="table" id="staffsTable">
                <thead>
                    <tr>
                        <th style="white-space: nowrap;">Mã NV</th>
                        <th>Họ và Tên</th>
                        <th>Bộ phận</th>
                        <th>Vai trò đảm nhiệm</th>
                        <th>Số điện thoại</th>
                        <th>Tài khoản liên kết</th>
                        <th>Trạng thái</th>
                        <th style="text-align: right;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($staffs)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 2rem; color: #64748b;">
                                Không tìm thấy nhân viên nào khớp với bộ lọc hiện tại.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($staffs as $st):
                            $wStatusKey = $st['work_status'] ?? 'active';
                            $wMeta = $workStatusLabels[$wStatusKey] ?? $workStatusLabels['active'];
                            $searchBlob = mb_strtolower(implode(' ', [
                                formatId('staff', $st['staff_id']),
                                $st['full_name'] ?? '',
                                $st['department'] ?? '',
                                $st['position'] ?? '',
                                $st['phone_number'] ?? '',
                                $st['username'] ?? '',
                                $st['email'] ?? ''
                            ]), 'UTF-8');
                            $stJson = htmlspecialchars(json_encode([
                                'staff_id'     => intval($st['staff_id']),
                                'full_name'    => $st['full_name'] ?? '',
                                'department'   => $st['department'] ?? '',
                                'position'     => $st['position'] ?? '',
                                'phone_number' => $st['phone_number'] ?? '',
                                'work_status'  => $wStatusKey,
                                'account_id'   => !empty($st['account_id']) ? intval($st['account_id']) : 0,
                                'username'     => $st['username'] ?? ''
                            ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                        ?>
                            <tr class="staff-data-row" data-search="<?= htmlspecialchars($searchBlob) ?>">
                                <td><strong><?= formatId('staff', $st['staff_id']) ?></strong></td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.65rem;">
                                        <img src="<?= htmlspecialchars(getAvatarUrl($st['avatar_url'] ?? '', 'STAFF')) ?>"
                                             alt="avatar"
                                             style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover; border: 1.5px solid #e2e8f0; flex-shrink: 0;"
                                             onerror="this.onerror=null; this.src='<?= getAvatarUrl('', 'STAFF') ?>';">
                                        <strong><?= htmlspecialchars($st['full_name']) ?></strong>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($st['department'] ?: '—') ?></td>
                                <td><?= htmlspecialchars($st['position'] ?: '—') ?></td>
                                <td><?= htmlspecialchars($st['phone_number'] ?: '—') ?></td>
                                <td>
                                    <?php if (!empty($st['account_id']) && !empty($st['username'])): ?>
                                        <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                            <span style="font-weight: 700; color: #0f172a; font-size: 0.84rem;">@<?= htmlspecialchars($st['username']) ?></span>
                                            <span class="staff-role-pill" style="<?= $roleBadgeStyles[$st['role_code'] ?? ''] ?? 'background:#f1f5f9;color:#475569;' ?>">
                                                <?= htmlspecialchars($st['role_name'] ?? $st['role_code']) ?>
                                            </span>
                                            <?php if (($st['account_status'] ?? 'active') !== 'active'): ?>
                                                <span class="badge badge-danger" style="font-size: 0.68rem;">Khóa</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <div style="display: flex; align-items: center; gap: 0.4rem;">
                                            <span style="font-size: 0.78rem; color: #94a3b8; font-weight: 600;">Chưa cấp TK</span>
                                            <button type="button" class="perm-chip-add-btn" onclick="openAccountModal(null, <?= intval($st['staff_id']) ?>)" title="Tạo tài khoản đăng nhập cho nhân viên này">
                                                + Cấp TK
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge <?= $wMeta['class'] ?>"><?= $wMeta['label'] ?></span></td>
                                <td style="text-align: right;">
                                    <div class="staff-actions-row">
                                        <button type="button" class="btn-st-act btn-st-edit" onclick='openStaffModal(<?= $stJson ?>)' title="Chỉnh sửa thông tin nhân viên">
                                            <?= icon('edit', '', 13) ?> <span>Sửa</span>
                                        </button>
                                        <?php if (!empty($st['account_id'])): ?>
                                            <button type="button" class="btn-st-act btn-st-perm" onclick="jumpToAccountPerm(<?= intval($st['account_id']) ?>)" title="Quản lý quyền tài khoản liên kết">
                                                <?= icon('shield_check', '', 13) ?> <span>Quyền</span>
                                            </button>
                                        <?php endif; ?>
                                        <?php if (intval($st['account_id'] ?? 0) !== 1 && intval($st['account_id'] ?? 0) !== $currentAdminId): ?>
                                            <button type="button" class="btn-st-act btn-st-del" onclick='openDeleteStaffModal(<?= $stJson ?>)' title="Xoá nhân viên">
                                                <?= icon('trash', '', 13) ?> <span>Xoá</span>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- TAB 2: QUẢN LÝ TÀI KHOẢN ĐĂNG NHẬP & PHÂN QUYỀN NHÂN VIÊN             -->
    <!-- ===================================================================== -->
    <div class="staff-tab-panel" id="tabPanelAccounts" <?= $activeTab !== 'accounts' ? 'hidden' : '' ?>>
        <form method="GET" action="<?= url('/admin/staffs') ?>" class="staff-filter-bar" id="accountFilterForm">
            <input type="hidden" name="tab" value="accounts">
            <div class="staff-filter-search">
                <span class="search-ico"><?= icon('search', '', 14) ?></span>
                <input type="text" name="aq" id="accountLiveSearch" class="form-control"
                       value="<?= htmlspecialchars($accFilters['q'] ?? '') ?>"
                       placeholder="Tìm theo @username, email, tên nhân viên liên kết, mã NV...">
            </div>
            <select name="arole" class="form-control staff-filter-select" onchange="this.form.submit()">
                <option value="">-- Vai trò --</option>
                <?php foreach ($systemRoles as $sr): ?>
                    <option value="<?= htmlspecialchars($sr['role_code']) ?>" <?= ($accFilters['role_code'] ?? '') === $sr['role_code'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($sr['role_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="astatus" class="form-control staff-filter-select" onchange="this.form.submit()">
                <option value="">-- Trạng thái --</option>
                <option value="active" <?= ($accFilters['account_status'] ?? '') === 'active' ? 'selected' : '' ?>>Hoạt động</option>
                <option value="banned" <?= ($accFilters['account_status'] ?? '') === 'banned' ? 'selected' : '' ?>>Bị khóa</option>
            </select>
            <select name="aperm" class="form-control staff-filter-select" onchange="this.form.submit()">
                <option value="">-- Quyền --</option>
                <?php foreach ($permissionCatalog as $pk => $pItem): ?>
                    <option value="<?= htmlspecialchars($pk) ?>" <?= ($accFilters['permission'] ?? '') === $pk ? 'selected' : '' ?>>
                        <?= htmlspecialchars($pItem['label']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="alink" class="form-control staff-filter-select" onchange="this.form.submit()">
                <option value="">-- Liên kết NV --</option>
                <option value="linked" <?= ($accFilters['link_status'] ?? '') === 'linked' ? 'selected' : '' ?>>Đã gắn NV</option>
                <option value="unlinked" <?= ($accFilters['link_status'] ?? '') === 'unlinked' ? 'selected' : '' ?>>Chưa gắn NV</option>
            </select>
            <select name="asort" class="form-control staff-filter-select" onchange="this.form.submit()">
                <option value="oldest" <?= ($accFilters['sort'] ?? 'oldest') === 'oldest' ? 'selected' : '' ?>>Sắp xếp: Cũ nhất</option>
                <option value="newest" <?= ($accFilters['sort'] ?? '') === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                <option value="username_asc" <?= ($accFilters['sort'] ?? '') === 'username_asc' ? 'selected' : '' ?>>Username (A → Z)</option>
                <option value="username_desc" <?= ($accFilters['sort'] ?? '') === 'username_desc' ? 'selected' : '' ?>>Username (Z → A)</option>
                <option value="role" <?= ($accFilters['sort'] ?? '') === 'role' ? 'selected' : '' ?>>Theo vai trò</option>
                <option value="perm_desc" <?= ($accFilters['sort'] ?? '') === 'perm_desc' ? 'selected' : '' ?>>Nhiều quyền → Ít</option>
                <option value="perm_asc" <?= ($accFilters['sort'] ?? '') === 'perm_asc' ? 'selected' : '' ?>>Ít quyền → Nhiều</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm" style="height: 36px; padding: 0 0.9rem; border-radius: 8px;">Lọc</button>
            <?php if (!empty($accFilters['q']) || !empty($accFilters['role_code']) || !empty($accFilters['account_status']) || !empty($accFilters['permission']) || !empty($accFilters['link_status']) || ($accFilters['sort'] ?? 'oldest') !== 'oldest'): ?>
                <a href="<?= url('/admin/staffs?tab=accounts') ?>" class="btn btn-secondary btn-sm" style="height: 36px; padding: 0 0.8rem; border-radius: 8px;">Đặt lại</a>
            <?php endif; ?>
        </form>

        <div class="table-responsive adm-fullheight-table">
            <table class="table" id="staffAccountsTable">
                <thead>
                    <tr>
                        <th style="white-space: nowrap; width: 68px;">Mã NV</th>
                        <th>Tài khoản đăng nhập</th>
                        <th style="min-width: 220px;">Nhân viên liên kết</th>
                        <th style="white-space: nowrap;">Quyền sử dụng chức năng</th>
                        <th style="white-space: nowrap;">Trạng thái</th>
                        <th style="text-align: right; white-space: nowrap;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($staffAccounts)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 2rem; color: #64748b;">
                                Không có tài khoản nhân viên nào khớp với tiêu chí tìm kiếm.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($staffAccounts as $acc):
                            $aid = intval($acc['account_id']);
                            $isRootAdmin = ($aid === 1);
                            $isSelf = ($aid === $currentAdminId);
                            $isActiveAcc = ($acc['account_status'] ?? 'active') === 'active';
                            $perms = $acc['permissions'] ?? [];
                            $isCustomPerm = intval($acc['has_custom_permissions'] ?? 0) === 1;
                            $accSearchBlob = mb_strtolower(implode(' ', [
                                $acc['username'] ?? '',
                                $acc['email'] ?? '',
                                $acc['role_name'] ?? '',
                                $acc['staff_name'] ?? '',
                                $acc['staff_department'] ?? '',
                                !empty($acc['staff_id']) ? formatId('staff', $acc['staff_id']) : ''
                            ]), 'UTF-8');

                            $accJson = htmlspecialchars(json_encode([
                                'account_id'             => $aid,
                                'username'               => $acc['username'] ?? '',
                                'email'                  => $acc['email'] ?? '',
                                'user_role_id'           => intval($acc['user_role_id']),
                                'role_code'              => $acc['role_code'] ?? '',
                                'role_name'              => $acc['role_name'] ?? '',
                                'account_status'         => $acc['account_status'] ?? 'active',
                                'staff_id'               => !empty($acc['staff_id']) ? intval($acc['staff_id']) : 0,
                                'staff_name'             => $acc['staff_name'] ?? '',
                                'permissions'            => $perms,
                                'has_custom_permissions' => $isCustomPerm
                            ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                        ?>
                            <tr class="account-data-row" id="staff-acc-row-<?= $aid ?>" data-search="<?= htmlspecialchars($accSearchBlob) ?>">
                                <td style="white-space: nowrap;">
                                    <?php if (!empty($acc['staff_id'])): ?>
                                        <strong style="color: #0f172a;"><?= formatId('staff', $acc['staff_id']) ?></strong>
                                    <?php else: ?>
                                        <span style="color: #94a3b8;">—</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                                        <strong style="color: #0f172a; font-size: 0.92rem;">@<?= htmlspecialchars($acc['username']) ?></strong>
                                        <span class="staff-role-pill" style="<?= $roleBadgeStyles[$acc['role_code'] ?? ''] ?? 'background:#f1f5f9;color:#475569;' ?>">
                                            <?= htmlspecialchars($acc['role_name'] ?? $acc['role_code']) ?>
                                        </span>
                                        <?php if ($isSelf): ?>
                                            <span class="badge badge-primary" style="font-size: 0.66rem;">Bạn</span>
                                        <?php endif; ?>
                                    </div>
                                    <div style="font-size: 0.78rem; color: #64748b; margin-top: 2px;"><?= htmlspecialchars($acc['email']) ?></div>
                                </td>

                                <td>
                                    <?php if (!empty($acc['staff_id'])): ?>
                                        <div style="display: flex; align-items: center; gap: 0.55rem;">
                                            <img src="<?= htmlspecialchars(getAvatarUrl($acc['staff_avatar'] ?? '', 'STAFF')) ?>"
                                                 alt="avatar"
                                                 style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover; border: 1px solid #cbd5e1; flex-shrink: 0;"
                                                 onerror="this.onerror=null; this.src='<?= getAvatarUrl('', 'STAFF') ?>';">
                                            <div style="min-width: 0;">
                                                <div style="font-weight: 700; font-size: 0.84rem; color: #0f172a;">
                                                    <?= htmlspecialchars($acc['staff_name']) ?>
                                                </div>
                                                <div style="font-size: 0.74rem; color: #64748b;"><?= htmlspecialchars($acc['staff_department'] ?: 'Chưa phân bộ phận') ?></div>
                                            </div>
                                            <button type="button" class="btn-st-act btn-st-link" style="margin-left: auto; padding: 0.22rem 0.5rem; font-size: 0.72rem;" onclick='openChangeLinkModal(<?= $accJson ?>)' title="Đổi nhân viên liên kết">
                                                Đổi NV
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                                            <span style="font-size: 0.8rem; color: #94a3b8; font-style: italic;">Chưa liên kết nhân viên</span>
                                            <button type="button" class="btn-st-act btn-st-link" style="padding: 0.22rem 0.5rem; font-size: 0.72rem;" onclick='openChangeLinkModal(<?= $accJson ?>)'>
                                                + Gắn NV
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td style="white-space: nowrap;">
                                    <button type="button"
                                            class="perm-count-pill <?= count($perms) === 0 ? 'is-empty' : '' ?>"
                                            onclick='openPermissionsModal(<?= $accJson ?>)'
                                            title="Bấm để xem hoặc chỉnh sửa chi tiết phân quyền">
                                        <span><?= count($perms) ?>/<?= count($permissionCatalog) ?> quyền</span>
                                    </button>
                                </td>

                                <td>
                                    <?php if ($isActiveAcc): ?>
                                        <span class="badge badge-success">Hoạt động</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Bị khóa</span>
                                    <?php endif; ?>
                                </td>

                                <td style="text-align: right;">
                                    <div class="staff-actions-row">
                                        <button type="button" class="btn-st-act btn-st-edit" onclick='openAccountModal(<?= $accJson ?>)' title="Sửa tài khoản đăng nhập">
                                            <?= icon('edit', '', 13) ?> <span>Sửa</span>
                                        </button>
                                        <button type="button" class="btn-st-act btn-st-perm" onclick='openPermissionsModal(<?= $accJson ?>)' title="Thay đổi, thêm hoặc xoá quyền tài khoản">
                                            <?= icon('shield_check', '', 13) ?> <span>Quyền</span>
                                        </button>
                                        <?php if (!$isRootAdmin && !$isSelf): ?>
                                            <button type="button" class="btn-st-act <?= $isActiveAcc ? 'btn-st-lock' : 'btn-st-unlock' ?>"
                                                    onclick="toggleStaffAccStatus(<?= $aid ?>, '<?= htmlspecialchars(addslashes($acc['username'])) ?>', <?= $isActiveAcc ? 'true' : 'false' ?>)"
                                                    title="<?= $isActiveAcc ? 'Tạm khóa tài khoản' : 'Mở khóa tài khoản' ?>">
                                                <?= icon($isActiveAcc ? 'lock' : 'unlock', '', 13) ?>
                                                <span><?= $isActiveAcc ? 'Khóa' : 'Mở' ?></span>
                                            </button>
                                            <button type="button" class="btn-st-act btn-st-del" onclick='openDeleteAccountModal(<?= $accJson ?>)' title="Xoá tài khoản đăng nhập">
                                                <?= icon('trash', '', 13) ?> <span>Xoá</span>
                                            </button>
                                        <?php endif; ?>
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

<!-- ========================================================================= -->
<!-- MODAL 1: THÊM / SỬA NHÂN VIÊN NỘI BỘ                                      -->
<!-- ========================================================================= -->
<div class="staff-modal-backdrop" id="staffFormModal">
    <div class="staff-modal-box">
        <div class="staff-modal-header">
            <h3 id="staffModalTitle"><?= icon('user', '', 17) ?> <span>Thêm nhân viên nội bộ</span></h3>
            <button type="button" class="staff-modal-close" onclick="closeModal('staffFormModal')">&times;</button>
        </div>
        <form id="staffForm" enctype="multipart/form-data" onsubmit="submitStaffForm(event)">
            <div class="staff-modal-body">
                <div class="modal-inline-error" id="staffModalErr"></div>
                <input type="hidden" id="sf_staff_id" value="">

                <div class="modal-grid-2">
                    <div class="form-group">
                        <label class="form-label">Họ và Tên *</label>
                        <input type="text" name="full_name" id="sf_full_name" class="form-control" required placeholder="VD: Nguyễn Minh Anh">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Số điện thoại</label>
                        <input type="text" name="phone_number" id="sf_phone" class="form-control" placeholder="0901234567">
                    </div>
                </div>

                <div class="modal-grid-2">
                    <div class="form-group">
                        <label class="form-label">Bộ phận</label>
                        <input type="text" name="department" id="sf_department" list="deptSuggestionsList" class="form-control" placeholder="VD: Chăm Sóc Khách Hàng">
                        <datalist id="deptSuggestionsList">
                            <?php foreach ($departments as $d): ?>
                                <option value="<?= htmlspecialchars($d) ?>"></option>
                            <?php endforeach; ?>
                            <option value="Ban Quản Trị Hệ Thống"></option>
                            <option value="Chăm Sóc Khách Hàng"></option>
                            <option value="Kiểm Duyệt Nội Dung"></option>
                            <option value="Vận Hành & Kỹ Thuật"></option>
                        </datalist>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Vai trò đảm nhiệm / Chức vụ</label>
                        <input type="text" name="position" id="sf_position" class="form-control" placeholder="VD: Chuyên Viên Duyệt Tin">
                    </div>
                </div>

                <div class="modal-grid-2">
                    <div class="form-group">
                        <label class="form-label">Trạng thái làm việc</label>
                        <select name="work_status" id="sf_work_status" class="form-control">
                            <option value="active">Đang làm việc</option>
                            <option value="inactive">Tạm nghỉ</option>
                            <option value="resigned">Đã nghỉ việc</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tài khoản đăng nhập liên kết</label>
                        <select name="account_id" id="sf_account_id" class="form-control">
                            <option value="0">-- Chưa liên kết tài khoản --</option>
                            <?php foreach ($allStaffAccounts as $a): ?>
                                <option value="<?= intval($a['account_id']) ?>">
                                    @<?= htmlspecialchars($a['username']) ?> (<?= htmlspecialchars($a['role_name']) ?>)<?= !empty($a['staff_name']) ? ' — Đang gắn: ' . htmlspecialchars($a['staff_name']) : ' — Chưa gắn NV' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Ảnh đại diện (tùy chọn)</label>
                    <input type="file" name="avatar_file" id="sf_avatar_file" accept="image/png,image/jpeg,image/webp" class="form-control" style="padding: 0.4rem 0.65rem;">
                </div>
            </div>
            <div class="staff-modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('staffFormModal')" style="padding: 0.5rem 1rem;">Hủy bỏ</button>
                <button type="submit" id="sf_submit_btn" class="btn btn-primary btn-sm" style="padding: 0.5rem 1.25rem;">Lưu nhân viên</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL 2: THÊM / SỬA TÀI KHOẢN ĐĂNG NHẬP NHÂN VIÊN                         -->
<!-- ========================================================================= -->
<div class="staff-modal-backdrop" id="accountFormModal">
    <div class="staff-modal-box is-wide">
        <div class="staff-modal-header">
            <h3 id="accountModalTitle"><?= icon('shield_check', '', 17) ?> <span>Tạo tài khoản nhân viên</span></h3>
            <button type="button" class="staff-modal-close" onclick="closeModal('accountFormModal')">&times;</button>
        </div>
        <form id="accountForm" onsubmit="submitAccountForm(event)">
            <div class="staff-modal-body">
                <div class="modal-inline-error" id="accountModalErr"></div>
                <input type="hidden" id="af_account_id" value="">

                <div class="modal-grid-2">
                    <div class="form-group">
                        <label class="form-label">Tên đăng nhập (Username) *</label>
                        <input type="text" name="username" id="af_username" class="form-control" required placeholder="VD: nv_kiemduyet01" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email tài khoản *</label>
                        <input type="email" name="email" id="af_email" class="form-control" required placeholder="nv@joblink.io.vn" autocomplete="off">
                    </div>
                </div>

                <div class="modal-grid-2">
                    <div class="form-group">
                        <label class="form-label" id="af_password_label">Mật khẩu đăng nhập *</label>
                        <input type="password" name="password" id="af_password" class="form-control" placeholder="Tối thiểu 6 ký tự" autocomplete="new-password">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Vai trò hệ thống *</label>
                        <select name="user_role_id" id="af_role_id" class="form-control" onchange="applyCreateModalRoleDefaults()">
                            <?php foreach ($systemRoles as $sr): ?>
                                <option value="<?= intval($sr['user_role_id']) ?>" data-role-code="<?= htmlspecialchars($sr['role_code']) ?>">
                                    <?= htmlspecialchars($sr['role_name']) ?> (<?= htmlspecialchars($sr['role_code']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="modal-grid-2">
                    <div class="form-group">
                        <label class="form-label">Nhân viên liên kết</label>
                        <select name="staff_id" id="af_staff_id" class="form-control">
                            <option value="0">-- Chưa liên kết nhân viên --</option>
                            <?php foreach ($allStaffs as $st): ?>
                                <option value="<?= intval($st['staff_id']) ?>">
                                    <?= formatId('staff', $st['staff_id']) ?> — <?= htmlspecialchars($st['full_name']) ?><?= !empty($st['username']) ? ' (Đang gắn @' . htmlspecialchars($st['username']) . ')' : ' (Chưa có TK)' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Trạng thái tài khoản</label>
                        <select name="account_status" id="af_status" class="form-control">
                            <option value="active">Hoạt động (Cho phép đăng nhập)</option>
                            <option value="banned">Tạm khóa (Chặn đăng nhập)</option>
                        </select>
                    </div>
                </div>

                <!-- Phần chọn quyền ngay khi tạo / sửa tài khoản -->
                <div style="border-top: 1px solid #e2e8f0; padding-top: 0.7rem; margin-top: 0.15rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.5rem;">
                        <label class="form-label" style="margin: 0; font-weight: 800; color: #0f172a;">
                            Phân quyền chức năng cho tài khoản (<span id="af_perm_count">0</span>/<?= count($permissionCatalog) ?>)
                        </label>
                        <div style="display: flex; gap: 0.35rem;">
                            <button type="button" class="btn-st-act btn-st-perm" onclick="toggleAllFormPerms('af', true)">Chọn tất cả</button>
                            <button type="button" class="btn-st-act" onclick="toggleAllFormPerms('af', false)">Bỏ chọn hết</button>
                            <button type="button" class="btn-st-act btn-st-edit" onclick="applyCreateModalRoleDefaults()">Mặc định vai trò</button>
                        </div>
                    </div>
                    <div class="perm-check-grid" id="af_perms_grid">
                        <?php foreach ($permissionCatalog as $pk => $pItem): ?>
                            <label class="perm-check-item" title="<?= htmlspecialchars($pItem['group'] . ': ' . $pItem['desc']) ?>">
                                <input type="checkbox" name="permissions[]" value="<?= htmlspecialchars($pk) ?>" class="af-perm-cb" onchange="updatePermCounter('af')">
                                <span class="perm-check-name"><?= htmlspecialchars($pItem['label']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="staff-modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('accountFormModal')" style="padding: 0.5rem 1rem;">Hủy bỏ</button>
                <button type="submit" id="af_submit_btn" class="btn btn-primary btn-sm" style="padding: 0.5rem 1.25rem;">Lưu tài khoản</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL 3: ĐỔI NHÂN VIÊN LIÊN KẾT CHO TÀI KHOẢN                             -->
<!-- ========================================================================= -->
<div class="staff-modal-backdrop" id="changeLinkModal">
    <div class="staff-modal-box" style="max-width: 490px;">
        <div class="staff-modal-header">
            <h3><?= icon('user', '', 17) ?> <span>Đổi nhân viên liên kết</span></h3>
            <button type="button" class="staff-modal-close" onclick="closeModal('changeLinkModal')">&times;</button>
        </div>
        <form onsubmit="submitChangeLink(event)">
            <div class="staff-modal-body">
                <div class="modal-inline-error" id="changeLinkErr"></div>
                <input type="hidden" id="cl_account_id" value="">

                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.8rem 1rem; margin-bottom: 1rem; font-size: 0.86rem;">
                    <div><strong>Tài khoản:</strong> <span id="cl_username" style="color: #0f766e; font-weight: 800;">—</span></div>
                    <div style="margin-top: 0.25rem;"><strong>Nhân viên hiện tại:</strong> <span id="cl_current_staff">—</span></div>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Chọn nhân viên liên kết mới</label>
                    <select id="cl_staff_id" class="form-control">
                        <option value="0">-- Bỏ liên kết nhân viên (để trống) --</option>
                        <?php foreach ($allStaffs as $st): ?>
                            <option value="<?= intval($st['staff_id']) ?>">
                                <?= formatId('staff', $st['staff_id']) ?> — <?= htmlspecialchars($st['full_name']) ?> (<?= htmlspecialchars($st['department'] ?: 'Chưa phân bộ phận') ?>)<?= !empty($st['username']) ? ' [Đang gắn @' . htmlspecialchars($st['username']) . ']' : ' [Chưa có TK]' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small style="display: block; margin-top: 0.4rem; font-size: 0.76rem; color: #64748b;">
                        Nếu chọn nhân viên đang gắn với tài khoản khác, hệ thống sẽ tự động chuyển liên kết sang tài khoản này.
                    </small>
                </div>
            </div>
            <div class="staff-modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('changeLinkModal')" style="padding: 0.5rem 1rem;">Hủy bỏ</button>
                <button type="submit" id="cl_submit_btn" class="btn btn-primary btn-sm" style="padding: 0.5rem 1.2rem;">Cập nhật liên kết</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL 4: QUẢN LÝ PHÂN QUYỀN CHI TIẾT TÀI KHOẢN                            -->
<!-- ========================================================================= -->
<div class="staff-modal-backdrop" id="permissionsModal">
    <div class="staff-modal-box is-wide">
        <div class="staff-modal-header">
            <h3><?= icon('shield_check', '', 17) ?> <span id="pm_title">Phân quyền tài khoản</span></h3>
            <button type="button" class="staff-modal-close" onclick="closeModal('permissionsModal')">&times;</button>
        </div>
        <form onsubmit="submitPermissionsModal(event)">
            <div class="staff-modal-body">
                <div class="modal-inline-error" id="pm_err"></div>
                <input type="hidden" id="pm_account_id" value="">
                <input type="hidden" id="pm_role_code" value="">

                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.7rem; padding: 0.58rem 0.85rem; background: #f0fdfa; border: 1px solid #99f6e4; border-radius: 10px;">
                    <div style="font-size: 0.84rem; color: #0f172a;">
                        Tài khoản: <strong id="pm_username_badge">@—</strong>
                        • Vai trò: <strong id="pm_role_badge">—</strong>
                        • Đã chọn: <strong style="color: #0d9488;" id="pm_perm_count">0</strong>/<?= count($permissionCatalog) ?> quyền
                    </div>
                    <div style="display: flex; gap: 0.35rem; flex-wrap: wrap;" id="pm_quick_btns">
                        <button type="button" class="btn-st-act btn-st-perm" onclick="toggleAllFormPerms('pm', true)">Chọn tất cả</button>
                        <button type="button" class="btn-st-act" onclick="toggleAllFormPerms('pm', false)">Bỏ chọn hết</button>
                        <button type="button" class="btn-st-act btn-st-edit" onclick="resetPermissionsToDefault()">Mặc định vai trò</button>
                    </div>
                </div>

                <div id="pm_root_notice" style="display: none; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 0.5rem 0.85rem; border-radius: 8px; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.7rem;">
                    Tài khoản Super Admin gốc luôn giữ toàn quyền hệ thống để đảm bảo an toàn vận hành.
                </div>

                <div class="perm-groups-grid">
                    <?php foreach ($permissionGroups as $groupName => $items): ?>
                        <div class="perm-group-block">
                            <div class="perm-group-title"><?= htmlspecialchars($groupName) ?></div>
                            <div class="perm-group-list">
                                <?php foreach ($items as $pk => $pItem): ?>
                                    <label class="perm-check-item" title="<?= htmlspecialchars($pItem['desc']) ?>">
                                        <input type="checkbox" class="pm-perm-cb" value="<?= htmlspecialchars($pk) ?>" onchange="updatePermCounter('pm')">
                                        <span class="perm-check-name"><?= htmlspecialchars($pItem['label']) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="staff-modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('permissionsModal')" style="padding: 0.5rem 1rem;">Đóng</button>
                <button type="submit" id="pm_submit_btn" class="btn btn-primary btn-sm" style="padding: 0.5rem 1.25rem;">Lưu phân quyền</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL 5: XÁC NHẬN XOÁ NHÂN VIÊN                                           -->
<!-- ========================================================================= -->
<div class="staff-modal-backdrop" id="deleteStaffModal">
    <div class="staff-modal-box" style="max-width: 460px;">
        <div class="staff-modal-header" style="background: #fff1f2; border-bottom-color: #fecdd3;">
            <h3 style="color: #be123c;"><?= icon('alert_triangle', '', 17) ?> <span>Xác nhận xoá nhân viên</span></h3>
            <button type="button" class="staff-modal-close" onclick="closeModal('deleteStaffModal')">&times;</button>
        </div>
        <div class="staff-modal-body">
            <div class="modal-inline-error" id="ds_err"></div>
            <input type="hidden" id="ds_staff_id" value="">
            <p style="font-size: 0.9rem; color: #334155; margin: 0 0 0.85rem;">
                Bạn có chắc chắn muốn xoá nhân viên <strong id="ds_staff_name" style="color: #0f172a;">—</strong> khỏi danh sách nhân sự nội bộ?
            </p>
            <div id="ds_linked_box" style="display: none; background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 0.75rem 0.9rem;">
                <label style="display: flex; align-items: flex-start; gap: 0.5rem; cursor: pointer; font-size: 0.84rem; color: #92400e; font-weight: 600;">
                    <input type="checkbox" id="ds_delete_account" style="margin-top: 2px; width: 16px; height: 16px; accent-color: #dc2626;">
                    <span>Xoá luôn tài khoản đăng nhập liên kết (<strong id="ds_linked_username">@—</strong>). Nếu bỏ tích, tài khoản vẫn được giữ lại ở trạng thái chưa gắn nhân viên.</span>
                </label>
            </div>
        </div>
        <div class="staff-modal-footer">
            <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('deleteStaffModal')" style="padding: 0.5rem 1rem;">Hủy bỏ</button>
            <button type="button" id="ds_confirm_btn" class="btn btn-danger btn-sm" onclick="confirmDeleteStaff()" style="padding: 0.5rem 1.15rem;">Xác nhận xoá</button>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL 6: XÁC NHẬN XOÁ TÀI KHOẢN NHÂN VIÊN                                 -->
<!-- ========================================================================= -->
<div class="staff-modal-backdrop" id="deleteAccountModal">
    <div class="staff-modal-box" style="max-width: 460px;">
        <div class="staff-modal-header" style="background: #fff1f2; border-bottom-color: #fecdd3;">
            <h3 style="color: #be123c;"><?= icon('alert_triangle', '', 17) ?> <span>Xác nhận xoá tài khoản nhân viên</span></h3>
            <button type="button" class="staff-modal-close" onclick="closeModal('deleteAccountModal')">&times;</button>
        </div>
        <div class="staff-modal-body">
            <div class="modal-inline-error" id="da_err"></div>
            <input type="hidden" id="da_account_id" value="">
            <p style="font-size: 0.9rem; color: #334155; margin: 0 0 0.65rem;">
                Bạn có chắc muốn xoá vĩnh viễn tài khoản đăng nhập <strong id="da_username" style="color: #be123c;">@—</strong> cùng toàn bộ phân quyền của tài khoản này?
            </p>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.65rem 0.85rem; font-size: 0.82rem; color: #475569;">
                Hồ sơ nhân viên liên kết (nếu có) sẽ được gỡ liên kết và vẫn giữ nguyên trong danh sách nhân viên.
            </div>
        </div>
        <div class="staff-modal-footer">
            <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('deleteAccountModal')" style="padding: 0.5rem 1rem;">Hủy bỏ</button>
            <button type="button" id="da_confirm_btn" class="btn btn-danger btn-sm" onclick="confirmDeleteAccount()" style="padding: 0.5rem 1.15rem;">Xoá tài khoản</button>
        </div>
    </div>
</div>

<script>
const STAFF_API = {
    staffCreate:  '<?= url('/admin/staffs/create') ?>',
    staffUpdate:  '<?= url('/admin/staffs/update/') ?>',
    staffDelete:  '<?= url('/admin/staffs/delete/') ?>',
    accCreate:    '<?= url('/admin/staffs/accounts/create') ?>',
    accUpdate:    '<?= url('/admin/staffs/accounts/update/') ?>',
    accDelete:    '<?= url('/admin/staffs/accounts/delete/') ?>',
    accToggle:    '<?= url('/admin/staffs/accounts/toggle-status/') ?>',
    accLink:      '<?= url('/admin/staffs/accounts/change-staff/') ?>',
    accPerms:     '<?= url('/admin/staffs/accounts/permissions/') ?>',
    pageBase:     '<?= url('/admin/staffs') ?>'
};
const ROLE_DEFAULT_PERMS = <?= json_encode($roleDefaultPerms, JSON_UNESCAPED_UNICODE) ?>;
const ALL_STAFF_ACCOUNTS = <?= json_encode(array_values(array_map(function($a) {
    return [
        'account_id'             => intval($a['account_id']),
        'username'               => $a['username'] ?? '',
        'email'                  => $a['email'] ?? '',
        'user_role_id'           => intval($a['user_role_id']),
        'role_code'              => $a['role_code'] ?? '',
        'role_name'              => $a['role_name'] ?? '',
        'account_status'         => $a['account_status'] ?? 'active',
        'staff_id'               => !empty($a['staff_id']) ? intval($a['staff_id']) : 0,
        'staff_name'             => $a['staff_name'] ?? '',
        'permissions'            => $a['permissions'] ?? [],
        'has_custom_permissions' => intval($a['has_custom_permissions'] ?? 0) === 1
    ];
}, $allStaffAccounts)), JSON_UNESCAPED_UNICODE) ?>;

let currentActiveTab = '<?= $activeTab ?>';

function switchStaffTab(tab) {
    currentActiveTab = (tab === 'accounts') ? 'accounts' : 'staffs';
    document.getElementById('tabBtnStaffs')?.classList.toggle('is-active', currentActiveTab === 'staffs');
    document.getElementById('tabBtnAccounts')?.classList.toggle('is-active', currentActiveTab === 'accounts');
    const p1 = document.getElementById('tabPanelStaffs');
    const p2 = document.getElementById('tabPanelAccounts');
    if (p1) p1.hidden = (currentActiveTab !== 'staffs');
    if (p2) p2.hidden = (currentActiveTab !== 'accounts');

    try {
        const u = new URL(window.location.href);
        u.searchParams.set('tab', currentActiveTab);
        window.history.replaceState({}, '', u.toString());
    } catch (e) {}
}

function reloadKeepingTab(targetTab) {
    const u = new URL(window.location.href);
    u.searchParams.set('tab', targetTab || currentActiveTab);
    window.location.href = u.toString();
}

function showStaffToast(msg, type) {
    if (typeof Toast !== 'undefined' && Toast.show) {
        Toast.show(msg, type || 'success');
    } else {
        alert(msg);
    }
}

function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('is-open');
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('is-open');
}

function showModalErr(id, msg) {
    const el = document.getElementById(id);
    if (!el) return;
    if (!msg) {
        el.style.display = 'none';
        el.textContent = '';
    } else {
        el.textContent = msg;
        el.style.display = 'block';
    }
}

async function postAjax(url, formData) {
    const res = await fetch(url, {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    });
    const text = await res.text();
    let data = null;
    try { data = JSON.parse(text); } catch (e) {}
    if (!data) {
        return { ok: false, message: 'Phản hồi máy chủ không hợp lệ (HTTP ' + res.status + ')' };
    }
    return { ok: res.ok && !!data.success, ...data };
}

// =========================================================================
// LIVE CLIENT-SIDE SEARCH CHO CẢ 2 TAB
// =========================================================================
document.getElementById('staffLiveSearch')?.addEventListener('input', function() {
    const q = this.value.trim().toLowerCase();
    document.querySelectorAll('#staffsTable .staff-data-row').forEach(tr => {
        const hay = tr.getAttribute('data-search') || '';
        tr.style.display = (!q || hay.includes(q)) ? '' : 'none';
    });
});

document.getElementById('accountLiveSearch')?.addEventListener('input', function() {
    const q = this.value.trim().toLowerCase();
    document.querySelectorAll('#staffAccountsTable .account-data-row').forEach(tr => {
        const hay = tr.getAttribute('data-search') || '';
        tr.style.display = (!q || hay.includes(q)) ? '' : 'none';
    });
});

// =========================================================================
// 1. MODAL THÊM / SỬA NHÂN VIÊN
// =========================================================================
function openStaffModal(staff) {
    showModalErr('staffModalErr', '');
    const form = document.getElementById('staffForm');
    if (form) form.reset();

    const isEdit = !!(staff && staff.staff_id);
    document.getElementById('sf_staff_id').value = isEdit ? staff.staff_id : '';
    document.getElementById('staffModalTitle').querySelector('span').textContent = isEdit
        ? ('Chỉnh sửa nhân viên — ' + staff.full_name)
        : 'Thêm nhân viên nội bộ mới';
    document.getElementById('sf_submit_btn').textContent = isEdit ? 'Lưu thay đổi' : 'Thêm nhân viên';

    document.getElementById('sf_full_name').value = isEdit ? (staff.full_name || '') : '';
    document.getElementById('sf_phone').value = isEdit ? (staff.phone_number || '') : '';
    document.getElementById('sf_department').value = isEdit ? (staff.department || '') : '';
    document.getElementById('sf_position').value = isEdit ? (staff.position || '') : '';
    document.getElementById('sf_work_status').value = isEdit ? (staff.work_status || 'active') : 'active';
    document.getElementById('sf_account_id').value = isEdit ? String(staff.account_id || 0) : '0';

    openModal('staffFormModal');
}

async function submitStaffForm(e) {
    e.preventDefault();
    showModalErr('staffModalErr', '');
    const btn = document.getElementById('sf_submit_btn');
    const orig = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Đang lưu...';

    const staffId = document.getElementById('sf_staff_id').value;
    const url = staffId ? (STAFF_API.staffUpdate + staffId) : STAFF_API.staffCreate;
    const fd = new FormData(document.getElementById('staffForm'));

    try {
        const res = await postAjax(url, fd);
        if (res.ok) {
            closeModal('staffFormModal');
            showStaffToast(res.message || 'Đã lưu thông tin nhân viên!', 'success');
            setTimeout(() => reloadKeepingTab('staffs'), 350);
        } else {
            showModalErr('staffModalErr', res.message || 'Không thể lưu thông tin nhân viên!');
            btn.disabled = false;
            btn.textContent = orig;
        }
    } catch (err) {
        showModalErr('staffModalErr', 'Lỗi kết nối máy chủ!');
        btn.disabled = false;
        btn.textContent = orig;
    }
}

function openDeleteStaffModal(staff) {
    showModalErr('ds_err', '');
    document.getElementById('ds_staff_id').value = staff.staff_id;
    document.getElementById('ds_staff_name').textContent = staff.full_name;
    const linkedBox = document.getElementById('ds_linked_box');
    const delAccCb = document.getElementById('ds_delete_account');
    delAccCb.checked = false;
    if (staff.account_id && staff.username) {
        document.getElementById('ds_linked_username').textContent = '@' + staff.username;
        linkedBox.style.display = 'block';
    } else {
        linkedBox.style.display = 'none';
    }
    openModal('deleteStaffModal');
}

async function confirmDeleteStaff() {
    const staffId = document.getElementById('ds_staff_id').value;
    const delAcc = document.getElementById('ds_delete_account').checked ? '1' : '0';
    const btn = document.getElementById('ds_confirm_btn');
    btn.disabled = true;
    btn.textContent = 'Đang xoá...';

    const fd = new FormData();
    fd.append('delete_account', delAcc);

    try {
        const res = await postAjax(STAFF_API.staffDelete + staffId, fd);
        if (res.ok) {
            closeModal('deleteStaffModal');
            showStaffToast(res.message || 'Đã xoá nhân viên!', 'success');
            setTimeout(() => reloadKeepingTab('staffs'), 350);
        } else {
            showModalErr('ds_err', res.message || 'Không thể xoá nhân viên!');
            btn.disabled = false;
            btn.textContent = 'Xác nhận xoá';
        }
    } catch (err) {
        showModalErr('ds_err', 'Lỗi kết nối máy chủ!');
        btn.disabled = false;
        btn.textContent = 'Xác nhận xoá';
    }
}

// =========================================================================
// 2. MODAL THÊM / SỬA TÀI KHOẢN NHÂN VIÊN
// =========================================================================
function updatePermCounter(prefix) {
    const checked = document.querySelectorAll('.' + prefix + '-perm-cb:checked').length;
    const el = document.getElementById(prefix + '_perm_count');
    if (el) el.textContent = String(checked);
}

function toggleAllFormPerms(prefix, state) {
    document.querySelectorAll('.' + prefix + '-perm-cb').forEach(cb => {
        if (!cb.disabled) cb.checked = !!state;
    });
    updatePermCounter(prefix);
}

function setFormPermsByList(prefix, list) {
    const set = new Set(Array.isArray(list) ? list : []);
    document.querySelectorAll('.' + prefix + '-perm-cb').forEach(cb => {
        cb.checked = set.has(cb.value);
    });
    updatePermCounter(prefix);
}

function applyCreateModalRoleDefaults() {
    const sel = document.getElementById('af_role_id');
    const opt = sel?.options[sel.selectedIndex];
    const roleCode = opt?.getAttribute('data-role-code') || 'CSKH_STAFF';
    setFormPermsByList('af', ROLE_DEFAULT_PERMS[roleCode] || []);
}

function openAccountModal(acc, preselectStaffId) {
    showModalErr('accountModalErr', '');
    const form = document.getElementById('accountForm');
    if (form) form.reset();

    const isEdit = !!(acc && acc.account_id);
    const isRoot = isEdit && acc.account_id === 1;

    document.getElementById('af_account_id').value = isEdit ? acc.account_id : '';
    document.getElementById('accountModalTitle').querySelector('span').textContent = isEdit
        ? ('Sửa tài khoản @' + acc.username)
        : 'Tạo tài khoản đăng nhập nhân viên';
    document.getElementById('af_submit_btn').textContent = isEdit ? 'Lưu thay đổi' : 'Tạo tài khoản';

    document.getElementById('af_username').value = isEdit ? (acc.username || '') : '';
    document.getElementById('af_email').value = isEdit ? (acc.email || '') : '';
    const pwdInput = document.getElementById('af_password');
    pwdInput.value = '';
    pwdInput.required = !isEdit;
    pwdInput.placeholder = isEdit ? 'Để trống nếu không đổi mật khẩu' : 'Tối thiểu 6 ký tự';
    document.getElementById('af_password_label').textContent = isEdit ? 'Mật khẩu mới (để trống nếu giữ nguyên)' : 'Mật khẩu đăng nhập *';

    const roleSel = document.getElementById('af_role_id');
    roleSel.value = isEdit ? String(acc.user_role_id) : '3';
    roleSel.disabled = isRoot;

    const statusSel = document.getElementById('af_status');
    statusSel.value = isEdit ? (acc.account_status || 'active') : 'active';
    statusSel.disabled = isRoot;

    const staffSel = document.getElementById('af_staff_id');
    staffSel.value = isEdit ? String(acc.staff_id || 0) : String(preselectStaffId || 0);

    document.querySelectorAll('.af-perm-cb').forEach(cb => { cb.disabled = isRoot; });
    if (isEdit) {
        setFormPermsByList('af', acc.permissions || []);
    } else {
        applyCreateModalRoleDefaults();
    }

    openModal('accountFormModal');
}

async function submitAccountForm(e) {
    e.preventDefault();
    showModalErr('accountModalErr', '');

    const btn = document.getElementById('af_submit_btn');
    const orig = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Đang lưu...';

    const aid = document.getElementById('af_account_id').value;
    const isEdit = !!aid;
    const url = isEdit ? (STAFF_API.accUpdate + aid) : STAFF_API.accCreate;
    const fd = new FormData(document.getElementById('accountForm'));

    // Luôn gửi bộ quyền đã tích chọn
    if (isEdit) {
        fd.append('update_permissions', '1');
    } else {
        fd.append('use_custom_permissions', '1');
    }

    try {
        const res = await postAjax(url, fd);
        if (res.ok) {
            closeModal('accountFormModal');
            showStaffToast(res.message || 'Đã lưu tài khoản nhân viên!', 'success');
            setTimeout(() => reloadKeepingTab('accounts'), 350);
        } else {
            showModalErr('accountModalErr', res.message || 'Không thể lưu tài khoản!');
            btn.disabled = false;
            btn.textContent = orig;
        }
    } catch (err) {
        showModalErr('accountModalErr', 'Lỗi kết nối máy chủ!');
        btn.disabled = false;
        btn.textContent = orig;
    }
}

// =========================================================================
// 3. ĐỔI NHÂN VIÊN LIÊN KẾT
// =========================================================================
function openChangeLinkModal(acc) {
    showModalErr('changeLinkErr', '');
    document.getElementById('cl_account_id').value = acc.account_id;
    document.getElementById('cl_username').textContent = '@' + acc.username;
    document.getElementById('cl_current_staff').textContent = acc.staff_name
        ? (acc.staff_name + ' (ST' + acc.staff_id + ')')
        : 'Chưa liên kết nhân viên';
    document.getElementById('cl_staff_id').value = String(acc.staff_id || 0);
    openModal('changeLinkModal');
}

async function submitChangeLink(e) {
    e.preventDefault();
    showModalErr('changeLinkErr', '');
    const aid = document.getElementById('cl_account_id').value;
    const sid = document.getElementById('cl_staff_id').value;
    const btn = document.getElementById('cl_submit_btn');
    btn.disabled = true;
    btn.textContent = 'Đang cập nhật...';

    const fd = new FormData();
    fd.append('staff_id', sid);

    try {
        const res = await postAjax(STAFF_API.accLink + aid, fd);
        if (res.ok) {
            closeModal('changeLinkModal');
            showStaffToast(res.message || 'Đã cập nhật nhân viên liên kết!', 'success');
            setTimeout(() => reloadKeepingTab('accounts'), 350);
        } else {
            showModalErr('changeLinkErr', res.message || 'Không thể đổi nhân viên liên kết!');
            btn.disabled = false;
            btn.textContent = 'Cập nhật liên kết';
        }
    } catch (err) {
        showModalErr('changeLinkErr', 'Lỗi kết nối máy chủ!');
        btn.disabled = false;
        btn.textContent = 'Cập nhật liên kết';
    }
}

// =========================================================================
// 4. QUẢN LÝ PHÂN QUYỀN CHI TIẾT (THÊM / XOÁ / THAY ĐỔI / MẶC ĐỊNH)
// =========================================================================
function jumpToAccountPerm(accountId) {
    const found = ALL_STAFF_ACCOUNTS.find(a => a.account_id === Number(accountId));
    if (found) {
        switchStaffTab('accounts');
        openPermissionsModal(found);
    } else {
        switchStaffTab('accounts');
    }
}

function openPermissionsModal(acc) {
    showModalErr('pm_err', '');
    const isRoot = Number(acc.account_id) === 1;
    document.getElementById('pm_account_id').value = acc.account_id;
    document.getElementById('pm_role_code').value = acc.role_code || '';
    document.getElementById('pm_title').textContent = 'Phân quyền tài khoản @' + acc.username;
    document.getElementById('pm_username_badge').textContent = '@' + acc.username;
    document.getElementById('pm_role_badge').textContent = acc.role_name || acc.role_code;

    document.getElementById('pm_root_notice').style.display = isRoot ? 'block' : 'none';
    document.getElementById('pm_quick_btns').style.display = isRoot ? 'none' : 'flex';
    document.getElementById('pm_submit_btn').style.display = isRoot ? 'none' : 'inline-flex';

    document.querySelectorAll('.pm-perm-cb').forEach(cb => { cb.disabled = isRoot; });
    setFormPermsByList('pm', acc.permissions || []);

    openModal('permissionsModal');
}

async function submitPermissionsModal(e) {
    e.preventDefault();
    showModalErr('pm_err', '');
    const aid = document.getElementById('pm_account_id').value;
    const btn = document.getElementById('pm_submit_btn');
    btn.disabled = true;
    btn.textContent = 'Đang lưu...';

    const fd = new FormData();
    fd.append('action', 'set');
    document.querySelectorAll('.pm-perm-cb:checked').forEach(cb => {
        fd.append('permissions[]', cb.value);
    });

    try {
        const res = await postAjax(STAFF_API.accPerms + aid, fd);
        if (res.ok) {
            closeModal('permissionsModal');
            showStaffToast(res.message || 'Đã cập nhật phân quyền!', 'success');
            setTimeout(() => reloadKeepingTab('accounts'), 350);
        } else {
            showModalErr('pm_err', res.message || 'Không thể lưu phân quyền!');
            btn.disabled = false;
            btn.textContent = 'Lưu phân quyền';
        }
    } catch (err) {
        showModalErr('pm_err', 'Lỗi kết nối máy chủ!');
        btn.disabled = false;
        btn.textContent = 'Lưu phân quyền';
    }
}

async function resetPermissionsToDefault() {
    const aid = document.getElementById('pm_account_id').value;
    const roleCode = document.getElementById('pm_role_code').value || 'CSKH_STAFF';
    const fd = new FormData();
    fd.append('action', 'reset');

    try {
        const res = await postAjax(STAFF_API.accPerms + aid, fd);
        if (res.ok) {
            setFormPermsByList('pm', ROLE_DEFAULT_PERMS[roleCode] || []);
            closeModal('permissionsModal');
            showStaffToast(res.message || 'Đã khôi phục quyền mặc định theo vai trò!', 'success');
            setTimeout(() => reloadKeepingTab('accounts'), 350);
        } else {
            showModalErr('pm_err', res.message || 'Không thể đặt lại quyền mặc định!');
        }
    } catch (err) {
        showModalErr('pm_err', 'Lỗi kết nối máy chủ!');
    }
}

async function quickRemovePermission(accountId, permKey, permLabel) {
    if (!confirm('Gỡ quyền "' + permLabel + '" khỏi tài khoản này?')) return;
    const fd = new FormData();
    fd.append('action', 'remove');
    fd.append('permission_key', permKey);
    try {
        const res = await postAjax(STAFF_API.accPerms + accountId, fd);
        if (res.ok) {
            showStaffToast(res.message || 'Đã gỡ quyền!', 'success');
            setTimeout(() => reloadKeepingTab('accounts'), 300);
        } else {
            showStaffToast(res.message || 'Không thể gỡ quyền!', 'error');
        }
    } catch (err) {
        showStaffToast('Lỗi kết nối máy chủ!', 'error');
    }
}

// =========================================================================
// 5. KHÓA / MỞ KHÓA & XOÁ TÀI KHOẢN NHÂN VIÊN
// =========================================================================
async function toggleStaffAccStatus(accountId, username, isCurrentlyActive) {
    const actionText = isCurrentlyActive ? 'TẠM KHÓA' : 'MỞ KHÓA';
    if (!confirm('Bạn có chắc muốn ' + actionText + ' tài khoản @' + username + '?')) return;
    try {
        const res = await postAjax(STAFF_API.accToggle + accountId, new FormData());
        if (res.ok) {
            showStaffToast(res.message || 'Đã cập nhật trạng thái tài khoản!', 'success');
            setTimeout(() => reloadKeepingTab('accounts'), 300);
        } else {
            showStaffToast(res.message || 'Không thể cập nhật trạng thái!', 'error');
        }
    } catch (err) {
        showStaffToast('Lỗi kết nối máy chủ!', 'error');
    }
}

function openDeleteAccountModal(acc) {
    showModalErr('da_err', '');
    document.getElementById('da_account_id').value = acc.account_id;
    document.getElementById('da_username').textContent = '@' + acc.username;
    openModal('deleteAccountModal');
}

async function confirmDeleteAccount() {
    const aid = document.getElementById('da_account_id').value;
    const btn = document.getElementById('da_confirm_btn');
    btn.disabled = true;
    btn.textContent = 'Đang xoá...';

    try {
        const res = await postAjax(STAFF_API.accDelete + aid, new FormData());
        if (res.ok) {
            closeModal('deleteAccountModal');
            showStaffToast(res.message || 'Đã xoá tài khoản nhân viên!', 'success');
            setTimeout(() => reloadKeepingTab('accounts'), 350);
        } else {
            showModalErr('da_err', res.message || 'Không thể xoá tài khoản!');
            btn.disabled = false;
            btn.textContent = 'Xoá tài khoản';
        }
    } catch (err) {
        showModalErr('da_err', 'Lỗi kết nối máy chủ!');
        btn.disabled = false;
        btn.textContent = 'Xoá tài khoản';
    }
}

// Đóng modal khi bấm nền tối bên ngoài hoặc nhấn ESC
document.querySelectorAll('.staff-modal-backdrop').forEach(backdrop => {
    backdrop.addEventListener('click', function(e) {
        if (e.target === backdrop) backdrop.classList.remove('is-open');
    });
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.staff-modal-backdrop.is-open').forEach(el => el.classList.remove('is-open'));
    }
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/admin_layout.php';
?>
