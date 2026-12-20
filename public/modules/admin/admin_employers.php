<?php
ob_start();
$employers = $employers ?? [];
$verifiedCaCount = count(array_filter($employers, fn($e) => ($e['digital_signature_status'] ?? '') === 'verified'));
$pendingVerifyCount = count(array_filter($employers, fn($e) => ($e['verification_status'] ?? '') === 'pending'));
$totalEmpCount = count($employers);
?>

<style>
.emp-mini-kpi-bar {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    flex-wrap: wrap;
}
.emp-kpi-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.36rem 0.72rem;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-left-width: 3px;
    border-radius: 7px;
    font-size: 0.8rem;
    font-weight: 600;
    color: #334155;
    cursor: pointer;
    font-family: inherit;
    white-space: nowrap;
    transition: all 0.15s ease;
}
.emp-kpi-pill strong {
    font-size: 0.9rem;
    font-weight: 800;
}
.emp-kpi-pill:hover {
    background: #f8fafc;
    transform: translateY(-1px);
    box-shadow: 0 3px 8px rgba(15, 23, 42, 0.06);
}
.emp-kpi-pill.is-verified { border-left-color: #10b981; }
.emp-kpi-pill.is-pending  { border-left-color: #f59e0b; }
.emp-kpi-pill.is-all      { border-left-color: #6366f1; }

.emp-kpi-pill.is-verified.is-active {
    background: #ecfdf5;
    border-color: #10b981;
    color: #065f46;
    box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.16);
}
.emp-kpi-pill.is-pending.is-active {
    background: #fffbeb;
    border-color: #f59e0b;
    color: #92400e;
    box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.18);
}
.emp-kpi-pill.is-all.is-active {
    background: #eef2ff;
    border-color: #6366f1;
    color: #3730a3;
    box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.16);
}

.emp-filter-bar {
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
.emp-search-wrap {
    position: relative;
    flex: 1 1 220px;
    min-width: 190px;
}
.emp-search-wrap input {
    width: 100%;
    height: 36px;
    padding: 0.35rem 0.7rem 0.35rem 2rem;
    font-size: 0.84rem;
    border-radius: 8px;
}
.emp-search-ico {
    position: absolute;
    left: 0.65rem;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    pointer-events: none;
    display: inline-flex;
}
.emp-filter-select {
    height: 36px !important;
    padding: 0.32rem 0.65rem !important;
    font-size: 0.83rem !important;
    border-radius: 8px !important;
    min-width: 155px;
    flex: 0 1 180px;
}
.btn-emp-search {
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
.btn-emp-search:hover { background: #0f766e; border-color: #0f766e; }
.btn-emp-search svg { stroke: #ffffff; }
.btn-emp-reset {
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
.btn-emp-reset:hover { background: #f1f5f9; color: #0f172a; }
</style>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.2rem; flex-wrap: wrap; gap: 0.75rem;">
    <div>
        <h1 style="font-size: 1.35rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.45rem;">
            <?= icon('certificate', 'text-primary', 21) ?> Xác minh chữ ký số doanh nghiệp
        </h1>
    </div>

    <!-- CỤM THỐNG KÊ NHANH (BẤM ĐỂ LỌC) & NÚT QUẢN LÝ HỢP ĐỒNG -->
    <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
        <div class="emp-mini-kpi-bar" role="group" aria-label="Lọc nhanh doanh nghiệp">
            <button type="button" class="emp-kpi-pill is-verified" data-quick="ca_verified" onclick="quickFilterEmployers('ca_verified')" title="Lọc doanh nghiệp đã xác thực chữ ký số">
                <span style="color: #10b981;">●</span>
                <span>Đã xác thực:</span>
                <strong style="color: #10b981;"><?= $verifiedCaCount ?></strong>
            </button>
            <button type="button" class="emp-kpi-pill is-pending" data-quick="pending" onclick="quickFilterEmployers('pending')" title="Lọc doanh nghiệp đang chờ duyệt">
                <span style="color: #f59e0b;">●</span>
                <span>Chờ duyệt:</span>
                <strong style="color: #f59e0b;"><?= $pendingVerifyCount ?></strong>
            </button>
            <button type="button" class="emp-kpi-pill is-all is-active" data-quick="all" onclick="quickFilterEmployers('all')" title="Hiển thị tất cả doanh nghiệp">
                <span style="color: #6366f1;">●</span>
                <span>Tất cả:</span>
                <strong style="color: #6366f1;"><?= $totalEmpCount ?></strong>
            </button>
        </div>

        <a href="<?= url('/admin/contracts') ?>" class="btn btn-primary btn-sm workspace-nav-link" data-title="Hợp đồng điện tử sàn" style="display: inline-flex; align-items: center; gap: 0.4rem;">
            <?= icon('file_signature', '', 15) ?> <span>Quản lý hợp đồng điện tử (<?= $totalEmpCount ?>)</span>
        </a>
    </div>
</div>

<!-- THANH TÌM KIẾM, LỌC VÀ SẮP XẾP -->
<form class="emp-filter-bar" onsubmit="event.preventDefault(); applyEmployerFiltersAndSort();">
    <div class="emp-search-wrap">
        <span class="emp-search-ico"><?= icon('search', '', 14) ?></span>
        <input type="text" id="empSearchInput" class="form-control" placeholder="Tìm mã DN, tên doanh nghiệp, mã số thuế..." oninput="applyEmployerFiltersAndSort()">
    </div>

    <select id="empVerifyFilter" class="form-control emp-filter-select" onchange="applyEmployerFiltersAndSort()">
        <option value="">-- Trạng thái --</option>
        <option value="pending">Chờ duyệt</option>
        <option value="verified">Đã phê duyệt</option>
        <option value="failed">Từ chối</option>
    </select>

    <select id="empCaFilter" class="form-control emp-filter-select" onchange="applyEmployerFiltersAndSort()">
        <option value="">-- Chứng thư số --</option>
        <option value="verified">Đã xác thực CA</option>
        <option value="pending">Chờ thẩm định CA</option>
        <option value="unverified">Chưa đăng ký CA</option>
    </select>

    <select id="empSortSelect" class="form-control emp-filter-select" onchange="applyEmployerFiltersAndSort()">
        <option value="default">Sắp xếp: Mặc định</option>
        <option value="newest">Mới nhất (Mã DN giảm)</option>
        <option value="oldest">Cũ nhất (Mã DN tăng)</option>
        <option value="name_asc">Tên DN (A → Z)</option>
        <option value="name_desc">Tên DN (Z → A)</option>
        <option value="mst_asc">Mã số thuế (A → Z)</option>
    </select>

    <button type="submit" class="btn-emp-search">
        <?= icon('search', '', 13) ?> <span>Tìm kiếm</span>
    </button>
    <button type="button" id="empResetBtn" class="btn-emp-reset" onclick="resetEmployerFilters()">
        Đặt lại
    </button>
</form>

<div class="table-responsive adm-fullheight-table">
        <table class="table">
            <thead>
                <tr>
                    <th style="white-space: nowrap;">Mã DN</th>
                    <th>Doanh nghiệp</th>
                    <th style="white-space: nowrap;">Mã số thuế</th>
                    <th style="white-space: nowrap;">Chứng thư số (CA)</th>
                    <th style="white-space: nowrap;">Trạng thái pháp lý</th>
                    <th style="text-align: right; white-space: nowrap;">Thao tác quản trị</th>
                </tr>
            </thead>
            <tbody id="employersTableBody">
                <?php foreach ($employers as $idx => $emp):
                    $isPending = ($emp['verification_status'] ?? '') === 'pending';
                    $verifyStatus = $emp['verification_status'] ?? 'pending';
                    $caStatus = $emp['digital_signature_status'] ?? 'unverified';
                    if (!in_array($caStatus, ['verified', 'pending'], true)) {
                        $caStatus = 'unverified';
                    }
                    $empCode = formatId('employer', $emp['employer_id']);
                    $empSearchBlob = mb_strtolower(implode(' ', [
                        $empCode,
                        $emp['employer_name'] ?? '',
                        $emp['business_license_number'] ?? '',
                        $emp['contact_email'] ?? '',
                        $emp['phone_number'] ?? '',
                        $emp['representative_name'] ?? ''
                    ]), 'UTF-8');
                ?>
                    <tr class="emp-data-row"
                        style="<?= $isPending ? 'background: #fffbeb;' : '' ?>"
                        data-idx="<?= $idx ?>"
                        data-id="<?= intval($emp['employer_id']) ?>"
                        data-name="<?= htmlspecialchars(mb_strtolower($emp['employer_name'] ?? '', 'UTF-8')) ?>"
                        data-mst="<?= htmlspecialchars(mb_strtolower($emp['business_license_number'] ?? '', 'UTF-8')) ?>"
                        data-verify="<?= htmlspecialchars($verifyStatus) ?>"
                        data-ca="<?= htmlspecialchars($caStatus) ?>"
                        data-search="<?= htmlspecialchars($empSearchBlob) ?>">
                        <td style="white-space: nowrap;"><strong><?= formatId('employer', $emp['employer_id']) ?></strong></td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 0.75rem;">
                                <a href="<?= url('/employers/' . $emp['employer_id']) ?>" class="workspace-nav-link" data-title="DN: <?= htmlspecialchars($emp['employer_name']) ?>" title="Xem trang doanh nghiệp <?= htmlspecialchars($emp['employer_name']) ?>" style="display: block; flex-shrink: 0; text-decoration: none;">
                                    <img src="<?= htmlspecialchars(getAvatarUrl($emp['avatar_url'] ?? '', 'EMPLOYER')) ?>" alt="logo" style="width: 36px; height: 36px; border-radius: 8px; object-fit: cover; border: 1px solid #e2e8f0; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.08)'" onmouseout="this.style.transform='scale(1)'" onerror="this.onerror=null; this.src='<?= getAvatarUrl('', 'EMPLOYER') ?>';">
                                </a>
                                <a href="<?= url('/employers/' . $emp['employer_id']) ?>" class="workspace-nav-link" data-title="DN: <?= htmlspecialchars($emp['employer_name']) ?>" title="Xem trang doanh nghiệp <?= htmlspecialchars($emp['employer_name']) ?>" style="color: #0f172a; font-size: 0.94rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center;" onmouseover="this.style.color='var(--primary)'; this.style.textDecoration='underline';" onmouseout="this.style.color='#0f172a'; this.style.textDecoration='none';">
                                    <span><?= htmlspecialchars($emp['employer_name']) ?></span>
                                </a>
                            </div>
                        </td>
                        <td style="white-space: nowrap;">
                            <code style="background: #f1f5f9; padding: 3px 8px; border-radius: 5px; font-weight: 700; color: #0f172a; font-size: 0.84rem;"><?= htmlspecialchars(!empty($emp['business_license_number']) ? $emp['business_license_number'] : 'Chưa nộp') ?></code>
                        </td>
                        <td>
                            <?php if (($emp['digital_signature_status'] ?? '') === 'verified'): ?>
                                <span class="badge badge-success" style="font-size: 0.78rem; display: inline-flex; align-items: center; gap: 0.3rem;">
                                    <?= icon('certificate', '', 13) ?> <span><?= htmlspecialchars($emp['digital_cert_ca'] ?? 'VNPT-CA') ?> (Đã ký số)</span>
                                </span>
                                <div style="font-size: 0.72rem; color: #059669; margin-top: 0.2rem; font-family: monospace;">
                                    SN: <?= htmlspecialchars(substr($emp['digital_cert_serial'] ?? 'VNPT-CA-001', 0, 16)) ?>...
                                </div>
                            <?php elseif (($emp['digital_signature_status'] ?? '') === 'pending'): ?>
                                <span class="badge badge-warning" style="font-size: 0.78rem;">Chờ thẩm định CA</span>
                            <?php else: ?>
                                <span class="badge" style="background: #f1f5f9; color: #64748b; font-size: 0.75rem;">Chưa đăng ký chữ ký số</span>
                            <?php endif; ?>
                        </td>
                        <td style="white-space: nowrap;">
                            <?php if ($emp['verification_status'] === 'verified'): ?>
                                <span class="badge badge-success"><?= icon('check_circle', '', 13) ?> <span>Đã phê duyệt</span></span>
                            <?php elseif ($emp['verification_status'] === 'failed'): ?>
                                <span class="badge badge-danger"><?= icon('x_circle', '', 13) ?> <span>Từ chối</span></span>
                            <?php else: ?>
                                <span class="badge badge-warning"><?= icon('clock', '', 13) ?> <span>Chờ duyệt</span></span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: right;">
                            <div class="adm-menustrip-wrap">
                                <button type="button" class="adm-menustrip-trigger js-adm-menustrip-btn" aria-haspopup="menu" aria-expanded="false">
                                    <span>Thao tác</span>
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                </button>
                                <div class="adm-menustrip-menu" role="menu">
                                    <a href="<?= url('/employers/' . $emp['employer_id']) ?>" class="adm-menustrip-item is-info workspace-nav-link" data-title="DN: <?= htmlspecialchars($emp['employer_name']) ?>" role="menuitem">
                                        <?= icon('building', '', 14) ?> <span>Xem trang doanh nghiệp</span>
                                    </a>
                                    <button type="button" class="adm-menustrip-item is-violet js-open-secured-modal" data-emp='<?= htmlspecialchars(json_encode($emp), ENT_QUOTES, 'UTF-8') ?>' role="menuitem">
                                        <?= icon('shield_check', '', 14) ?> <span>Chi tiết pháp lý</span>
                                    </button>

                                    <div class="adm-menustrip-divider"></div>

                                    <?php if ($emp['verification_status'] === 'verified'): ?>
                                        <form action="<?= url('/admin/employers/verify/' . $emp['employer_id']) ?>" method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn thu hồi xác thực của doanh nghiệp này?');">
                                            <input type="hidden" name="status" value="failed">
                                            <button type="submit" class="adm-menustrip-item is-danger" role="menuitem">
                                                <?= icon('x_circle', '', 14) ?> <span>Thu hồi xác thực</span>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form action="<?= url('/admin/employers/verify/' . $emp['employer_id']) ?>" method="POST">
                                            <input type="hidden" name="status" value="verified">
                                            <button type="submit" class="adm-menustrip-item is-success" role="menuitem">
                                                <?= icon('check_circle', '', 14) ?> <span>Xác minh doanh nghiệp</span>
                                            </button>
                                        </form>
                                        <?php if ($emp['verification_status'] !== 'failed'): ?>
                                            <form action="<?= url('/admin/employers/verify/' . $emp['employer_id']) ?>" method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn từ chối xác minh doanh nghiệp này?');">
                                                <input type="hidden" name="status" value="failed">
                                                <button type="submit" class="adm-menustrip-item is-danger" role="menuitem">
                                                    <?= icon('x_circle', '', 14) ?> <span>Từ chối xác minh</span>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr id="empEmptyFilterRow" style="display: none;">
                    <td colspan="6" style="text-align: center; padding: 2rem; color: #64748b;">
                        Không tìm thấy doanh nghiệp nào phù hợp với điều kiện lọc hiện tại.
                    </td>
                </tr>
            </tbody>
    </table>
</div>

<!-- MODAL CHI TIẾT BẢO MẬT PHÁP LÝ VÀ CHỨNG THƯ SỐ (CHỈ ADMIN THẤY) -->
<div id="securedModal" onclick="if (event.target === this) closeSecuredModal();" style="display:none; position:fixed; z-index:9999; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; backdrop-filter:blur(4px);">
    <div style="background:#fff; border-radius:12px; width:95%; max-width:650px; padding:2rem; box-shadow:0 20px 25px -5px rgba(0,0,0,0.2); position:relative; max-height:90vh; overflow-y:auto;">
        <button type="button" onclick="closeSecuredModal()" style="position:absolute; top:1.2rem; right:1.2rem; border:none; background:transparent; font-size:1.5rem; cursor:pointer; color:#64748b;">&times;</button>

        <div style="display:flex; align-items:center; gap:0.6rem; margin-bottom:1.25rem; border-bottom:1px solid #e2e8f0; padding-bottom:0.75rem;">
            <?= icon('shield_check', 'text-primary', 24) ?>
            <div>
                <h3 style="margin:0; font-size:1.2rem; color:#0f172a;" id="modalEmpName">Hồ sơ pháp lý doanh nghiệp</h3>
                <span style="font-size:0.75rem; color:#dc2626; font-weight:700;">[CHẾ ĐỘ BẢO MẬT: CHỈ ADMIN QUẢN TRỊ ĐƯỢC PHÉP TRUY CẬP]</span>
            </div>
        </div>

        <div id="modalBody" style="font-size:0.88rem; color:#334155; line-height:1.7;">
            <!-- Render JS -->
        </div>

        <div style="margin-top:1.5rem; text-align:right; border-top:1px solid #e2e8f0; padding-top:1rem; display:flex; justify-content:flex-end; gap:0.5rem;">
            <a href="<?= url('/admin/contracts') ?>" class="btn btn-primary btn-sm workspace-nav-link" data-title="Hợp đồng điện tử sàn">
                <?= icon('file_signature', '', 14) ?> Đi đến quản lý hợp đồng điện tử
            </a>
            <button type="button" class="btn btn-outline btn-sm" onclick="closeSecuredModal()">Đóng</button>
        </div>
    </div>
</div>

<script>
function escHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function showSecuredModal(emp) {
    document.getElementById('modalEmpName').textContent = emp.employer_name || 'Hồ sơ pháp lý doanh nghiệp';
    var html = `
        <table style="width:100%; border-collapse:collapse; margin-bottom:1rem;">
            <tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:6px 0; font-weight:700; width:38%;">Mã doanh nghiệp:</td><td><code>EM${escHtml(emp.employer_id)}</code></td></tr>
            <tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:6px 0; font-weight:700;">Mã số thuế / GPKD:</td><td><strong style="color:#0d9488;">${escHtml(emp.business_license_number) || 'Chưa cung cấp'}</strong></td></tr>
            <tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:6px 0; font-weight:700;">Người đại diện pháp luật:</td><td>${escHtml(emp.representative_name) || 'Chưa cập nhật'}</td></tr>
            <tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:6px 0; font-weight:700;">Email liên hệ pháp lý:</td><td>${escHtml(emp.contact_email) || '—'}</td></tr>
            <tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:6px 0; font-weight:700;">Số điện thoại trụ sở:</td><td>${escHtml(emp.phone_number) || '—'}</td></tr>
            <tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:6px 0; font-weight:700;">Địa chỉ đăng ký kinh doanh:</td><td>${escHtml(emp.address) || '—'}</td></tr>
            <tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:6px 0; font-weight:700;">Nhà cung cấp chữ ký số:</td><td><strong>${escHtml(emp.digital_cert_ca) || 'VNPT-CA / Viettel-CA'}</strong></td></tr>
            <tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:6px 0; font-weight:700;">Số serial chứng thư số:</td><td><code style="font-size:0.75rem; word-break:break-all;">${escHtml(emp.digital_cert_serial) || 'Chưa liên kết token'}</code></td></tr>
            <tr style="border-bottom:1px solid #f1f5f9;"><td style="padding:6px 0; font-weight:700;">Mã băm SHA-256 Fingerprint:</td><td><code style="font-size:0.72rem; word-break:break-all; color:#6366f1;">${escHtml(emp.digital_cert_fp) || 'Chưa khởi tạo mã băm'}</code></td></tr>
        </table>
        <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:12px; font-size:0.82rem; color:#166534;">
            <strong style="display:inline-flex; align-items:center; gap:4px;"><svg class="icon-svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;display:inline-block;"><polyline points="20 6 9 17 4 12"></polyline></svg> Thẩm định pháp lý:</strong> Doanh nghiệp này đã được xác thực mã số thuế và chữ ký số. Người tìm việc trên nền tảng chỉ xem được các thông tin công khai (Tên DN, Địa chỉ làm việc, Huy hiệu đã ký số).
        </div>
    `;
    document.getElementById('modalBody').innerHTML = html;
    document.getElementById('securedModal').style.display = 'flex';
}
function closeSecuredModal() {
    document.getElementById('securedModal').style.display = 'none';
}

function syncEmployerKpiPills() {
    const verifyVal = document.getElementById('empVerifyFilter')?.value || '';
    const caVal = document.getElementById('empCaFilter')?.value || '';
    let activeKey = '';
    if (caVal === 'verified' && verifyVal === '') activeKey = 'ca_verified';
    else if (verifyVal === 'pending' && caVal === '') activeKey = 'pending';
    else if (verifyVal === '' && caVal === '') activeKey = 'all';

    document.querySelectorAll('.emp-kpi-pill').forEach(btn => {
        btn.classList.toggle('is-active', btn.getAttribute('data-quick') === activeKey);
    });
}

function quickFilterEmployers(mode) {
    const verifyEl = document.getElementById('empVerifyFilter');
    const caEl = document.getElementById('empCaFilter');
    if (!verifyEl || !caEl) return;

    if (mode === 'ca_verified') {
        caEl.value = 'verified';
        verifyEl.value = '';
    } else if (mode === 'pending') {
        verifyEl.value = 'pending';
        caEl.value = '';
    } else {
        verifyEl.value = '';
        caEl.value = '';
    }
    applyEmployerFiltersAndSort();
}

function applyEmployerFiltersAndSort() {
    const tbody = document.getElementById('employersTableBody');
    if (!tbody) return;

    const q = (document.getElementById('empSearchInput')?.value || '').toLowerCase().trim();
    const verifyFilter = document.getElementById('empVerifyFilter')?.value || '';
    const caFilter = document.getElementById('empCaFilter')?.value || '';
    const sortBy = document.getElementById('empSortSelect')?.value || 'default';
    const resetBtn = document.getElementById('empResetBtn');
    const emptyRow = document.getElementById('empEmptyFilterRow');
    const countEl = document.getElementById('empVisibleCount');

    const rows = Array.from(tbody.querySelectorAll('tr.emp-data-row'));
    let visible = 0;

    rows.forEach(row => {
        const blob = (row.getAttribute('data-search') || '').toLowerCase();
        const v = row.getAttribute('data-verify') || '';
        const ca = row.getAttribute('data-ca') || '';
        const show = (!q || blob.indexOf(q) !== -1)
            && (!verifyFilter || v === verifyFilter)
            && (!caFilter || ca === caFilter);
        row.style.display = show ? '' : 'none';
        if (show) visible++;
    });

    rows.sort((a, b) => {
        const idxA = parseInt(a.getAttribute('data-idx') || '0', 10);
        const idxB = parseInt(b.getAttribute('data-idx') || '0', 10);
        const idA = parseInt(a.getAttribute('data-id') || '0', 10);
        const idB = parseInt(b.getAttribute('data-id') || '0', 10);
        const nameA = a.getAttribute('data-name') || '';
        const nameB = b.getAttribute('data-name') || '';
        const mstA = a.getAttribute('data-mst') || '';
        const mstB = b.getAttribute('data-mst') || '';

        switch (sortBy) {
            case 'newest':    return idB - idA;
            case 'oldest':    return idA - idB;
            case 'name_asc':  return nameA.localeCompare(nameB, 'vi');
            case 'name_desc': return nameB.localeCompare(nameA, 'vi');
            case 'mst_asc':   return mstA.localeCompare(mstB, 'vi');
            case 'default':
            default:          return idxA - idxB;
        }
    });

    rows.forEach(row => tbody.appendChild(row));
    if (emptyRow) {
        tbody.appendChild(emptyRow);
        emptyRow.style.display = (rows.length > 0 && visible === 0) ? '' : 'none';
    }
    if (countEl) countEl.textContent = String(visible);
    if (resetBtn) {
        resetBtn.style.display = (q || verifyFilter || caFilter || sortBy !== 'default') ? 'inline-flex' : 'none';
    }
    syncEmployerKpiPills();
}

function resetEmployerFilters() {
    document.getElementById('empSearchInput').value = '';
    document.getElementById('empVerifyFilter').value = '';
    document.getElementById('empCaFilter').value = '';
    document.getElementById('empSortSelect').value = 'default';
    applyEmployerFiltersAndSort();
}

document.addEventListener('DOMContentLoaded', function() {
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
        const wrap = triggerBtn.closest('.adm-menustrip-wrap');
        if (!wrap) return;
        const menu = (activeTrigger === triggerBtn && activeMenu) ? activeMenu : wrap.querySelector('.adm-menustrip-menu');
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
        const trigger = e.target.closest('.js-adm-menustrip-btn');
        if (trigger) {
            e.stopPropagation();
            openMenuStrip(trigger);
            return;
        }

        const detailBtn = e.target.closest('.js-open-secured-modal');
        if (detailBtn) {
            closeActiveMenuStrip();
            try {
                const emp = JSON.parse(detailBtn.getAttribute('data-emp') || '{}');
                showSecuredModal(emp);
            } catch (err) {}
            return;
        }

        if (e.target.closest('.adm-menustrip-menu a')) {
            setTimeout(closeActiveMenuStrip, 0);
            return;
        }

        if (activeMenu && !e.target.closest('.adm-menustrip-menu')) {
            closeActiveMenuStrip();
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeActiveMenuStrip();
            closeSecuredModal();
        }
    });

    window.addEventListener('resize', closeActiveMenuStrip);
    window.addEventListener('scroll', closeActiveMenuStrip, true);
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/admin_layout.php';
?>
