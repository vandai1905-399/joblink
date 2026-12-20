<?php
ob_start();

// Đảm bảo dữ liệu danh sách hợp đồng và doanh nghiệp an toàn
$contracts = $contracts ?? [];
$employers = $employers ?? [];

// Nhóm danh sách hợp đồng theo từng doanh nghiệp
$contractsByEmployer = [];
foreach ($contracts as $c) {
    $contractsByEmployer[$c['employer_id']][] = $c;
}

// Chuẩn bị dữ liệu đầy đủ cho JavaScript
$employersJsonData = [];
foreach ($employers as $emp) {
    $eid = $emp['employer_id'];
    $empContracts = $contractsByEmployer[$eid] ?? [];
    $employersJsonData[$eid] = [
        'employer_id'               => $eid,
        'employer_name'             => $emp['employer_name'] ?? 'doanh nghiệp ' . $eid,
        'avatar_url'                => getAvatarUrl($emp['avatar_url'] ?? '', 'EMPLOYER'),
        'business_license_number'   => $emp['business_license_number'] ?? 'Chưa cập nhật',
        'representative_name'       => $emp['representative_name'] ?? 'Chưa cập nhật',
        'contact_email'             => $emp['contact_email'] ?? '—',
        'phone_number'              => $emp['phone_number'] ?? '—',
        'address'                   => $emp['address'] ?? 'Chưa cập nhật địa chỉ',
        'employer_type'             => $emp['employer_type'] ?? 'Doanh nghiệp',
        'business_field'            => $emp['business_field'] ?? 'Tuyển dụng',
        'verification_status'       => $emp['verification_status'] ?? 'pending',
        'digital_signature_status'  => $emp['digital_signature_status'] ?? 'unverified',
        'digital_cert_ca'           => $emp['digital_cert_ca'] ?? 'VNPT-CA',
        'digital_cert_serial'       => $emp['digital_cert_serial'] ?? 'VNPT-CA-001',
        'digital_cert_fp'           => $emp['digital_cert_fp'] ?? '',
        'contracts_count'           => count($empContracts),
        'contracts'                 => $empContracts,
        'profile_url'               => url('/employers/' . $eid),
    ];
}
?>

<style>
/* Kéo nền trắng bảng hợp đồng xuống hết chiều cao khung nhìn hiện tại */
body.embedded-body:has(#chromePanelsContainer) {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}
body.embedded-body:has(#chromePanelsContainer) .embedded-content-wrapper {
    flex: 1 0 auto;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    box-sizing: border-box;
    padding-bottom: 1rem !important;
}
#chromePanelsContainer {
    flex: 1 0 auto;
    display: flex;
    flex-direction: column;
}
/* Thẻ panel nội dung */
.chrome-tab-panel {
    display: none;
    animation: fadeInTab 0.18s ease-in-out;
}
.chrome-tab-panel.active {
    display: flex;
    flex-direction: column;
    flex: 1 0 auto;
}
@keyframes fadeInTab {
    from { opacity: 0; transform: translateY(2px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Thanh mini KPI gọn gàng (không chiếm diện tích) */
.mini-kpi-bar {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    flex-wrap: wrap;
}
.mini-kpi-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.3rem 0.65rem;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    font-size: 0.78rem;
    font-weight: 600;
    color: #334155;
}
.mini-kpi-pill strong {
    font-size: 0.9rem;
}

/* Thanh tìm kiếm, lọc và sắp xếp hợp đồng */
.contracts-filter-bar {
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
.contracts-search-wrap {
    position: relative;
    flex: 1 1 240px;
    min-width: 210px;
}
.contracts-search-wrap input {
    width: 100%;
    height: 36px;
    padding: 0.35rem 0.7rem 0.35rem 2rem;
    font-size: 0.84rem;
    border-radius: 8px;
}
.contracts-search-ico {
    position: absolute;
    left: 0.65rem;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    pointer-events: none;
    display: inline-flex;
}
.contracts-filter-select {
    height: 36px !important;
    padding: 0.32rem 0.65rem !important;
    font-size: 0.83rem !important;
    border-radius: 8px !important;
    min-width: 165px;
    flex: 0 1 185px;
}
.btn-contract-search {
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
.btn-contract-search:hover {
    background: #0f766e;
    border-color: #0f766e;
}
.btn-contract-search svg {
    stroke: #ffffff;
}
.btn-contract-reset {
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
    transition: all 0.15s ease;
}
.btn-contract-reset:hover {
    background: #f1f5f9;
    color: #0f172a;
    border-color: #94a3b8;
}

/* Bảng danh sách hợp đồng tối ưu độ rộng từng cột */
.contracts-table {
    width: 100%;
    min-width: 840px;
    table-layout: fixed;
    border-collapse: collapse;
    margin: 0;
}
.contracts-table th,
.contracts-table td {
    box-sizing: border-box;
}
.contracts-table th {
    padding: 0.62rem 0.4rem !important;
    font-size: 0.79rem;
    font-weight: 700;
    color: #334155;
    white-space: nowrap;
    vertical-align: middle;
}
.contracts-table td {
    padding: 0.68rem 0.4rem !important;
    vertical-align: middle;
}
.contracts-table th.col-code,
.contracts-table td.col-code {
    width: 128px;
    white-space: nowrap;
}
.contracts-table th.col-company,
.contracts-table td.col-company {
    width: auto;
}
.contracts-table th.col-validity,
.contracts-table td.col-validity {
    width: 134px;
    white-space: nowrap;
}
.contracts-table th.col-sign-admin,
.contracts-table td.col-sign-admin {
    width: 102px;
}
.contracts-table th.col-sign-emp,
.contracts-table td.col-sign-emp {
    width: 104px;
}
.contracts-table th.col-sign-admin,
.contracts-table th.col-sign-emp {
    white-space: normal;
    line-height: 1.25;
}
.contracts-table td.col-sign-admin,
.contracts-table td.col-sign-emp {
    white-space: nowrap;
}
.contracts-table th.col-status,
.contracts-table td.col-status {
    width: 100px;
    white-space: nowrap;
    text-align: center;
}
.contracts-table th.col-action,
.contracts-table td.col-action {
    width: 138px;
    white-space: nowrap;
    text-align: center;
}

.contract-code-btn {
    background: transparent;
    border: none;
    padding: 0;
    margin: 0;
    color: #0d9488;
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 0.86rem;
    font-weight: 800;
    white-space: nowrap;
    cursor: pointer;
    text-align: left;
    transition: color 0.15s ease;
}
.contract-code-btn:hover {
    color: #0f766e;
    text-decoration: underline;
}

.contract-company-cell {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    cursor: pointer;
    min-width: 0;
}
.contract-company-logo {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    object-fit: cover;
    border: 1px solid #e2e8f0;
    flex-shrink: 0;
    transition: transform 0.2s ease;
}
.contract-company-cell:hover .contract-company-logo {
    transform: scale(1.06);
}
.contract-company-meta {
    min-width: 0;
    flex: 1;
    overflow: hidden;
}
.contract-company-name {
    color: #0f172a;
    font-weight: 700;
    font-size: 0.9rem;
    line-height: 1.3;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    transition: color 0.15s ease;
}
.contract-company-cell:hover .contract-company-name {
    color: #0d9488;
    text-decoration: underline;
}
.contract-company-user {
    font-size: 0.76rem;
    font-weight: 600;
    color: #64748b;
    margin-top: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.validity-line {
    font-size: 0.78rem;
    line-height: 1.45;
    color: #475569;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}
.validity-line strong {
    color: #0f172a;
    font-weight: 700;
}

.btn-contract-view {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.28rem;
    padding: 0.38rem 0.62rem;
    font-size: 0.76rem;
    font-weight: 700;
    line-height: 1.2;
    color: #ffffff;
    background: #0d9488;
    border: 1px solid #0d9488;
    border-radius: 8px;
    cursor: pointer;
    white-space: nowrap;
    font-family: inherit;
    transition: background-color 0.15s ease, border-color 0.15s ease, transform 0.1s ease;
}
.btn-contract-view:hover {
    background: #0f766e;
    border-color: #0f766e;
    color: #ffffff;
}
.btn-contract-view svg {
    stroke: #ffffff;
}
</style>

<!-- ========================================================================================= -->
<!-- KHU VỰC CÁC PANELS NỘI DUNG (TAB SHELL DO MASTER WORKSPACE QUẢN LÝ)                       -->
<!-- ========================================================================================= -->
<div id="chromePanelsContainer">

    <!-- PANEL 0: TRANG GỐC (BẢNG HỢP ĐỒNG TỔNG HỢP và CÁC THẺ DOANH NGHIỆP NHỎ GỌN) -->
    <div class="chrome-tab-panel active" id="cpanel-root">

        <!-- HEADER NHỎ GỌN và CỤM NÚT THAO TÁC -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <h1 style="font-size: 1.25rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.45rem;">
                    <?= icon('file_signature', 'text-primary', 20) ?> Hợp đồng điện tử và Ký số doanh nghiệp
                </h1>
            </div>

            <!-- CỤM THAO TÁC và MINI KPI -->
            <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
                <button type="button" class="btn btn-outline btn-sm" onclick="location.reload()" title="Tải lại nội dung trang hợp đồng" style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 600;">
                    <?= icon('refresh', '', 12) ?> <span>Tải lại</span>
                </button>
                <button type="button" class="btn btn-primary btn-sm" onclick="showNewContractModal()" style="font-weight: 700; display: inline-flex; align-items: center; gap: 0.35rem;">
                    <?= icon('plus', '', 12) ?> <span>Lập HĐ mới</span>
                </button>
                <div class="mini-kpi-bar">
                    <div class="mini-kpi-pill" style="border-left: 3px solid #10b981;">
                        <span style="color: #10b981;">●</span> Hiệu lực: <strong style="color: #10b981;"><?= count(array_filter($contracts, fn($c) => $c['status'] === 'active')) ?></strong>
                    </div>
                    <div class="mini-kpi-pill" style="border-left: 3px solid #3b82f6;">
                        <span style="color: #3b82f6;">●</span> Chờ DN ký: <strong style="color: #3b82f6;"><?= count(array_filter($contracts, fn($c) => $c['status'] === 'admin_signed')) ?></strong>
                    </div>
                    <div class="mini-kpi-pill" style="border-left: 3px solid #f59e0b;">
                        <span style="color: #f59e0b;">●</span> Chờ Admin ký: <strong style="color: #f59e0b;"><?= count(array_filter($contracts, fn($c) => $c['status'] === 'draft' || $c['status'] === 'employer_signed')) ?></strong>
                    </div>
                    <div class="mini-kpi-pill" style="border-left: 3px solid #6366f1;">
                        <span style="color: #6366f1;">●</span> Tổng DN: <strong style="color: #6366f1;"><?= count($employers) ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- THANH TÌM KIẾM, LỌC TRẠNG THÁI VÀ SẮP XẾP -->
        <form class="contracts-filter-bar" onsubmit="event.preventDefault(); applyContractFiltersAndSort();">
            <div class="contracts-search-wrap">
                <span class="contracts-search-ico"><?= icon('search', '', 14) ?></span>
                <input type="text" id="contractSearchInput" class="form-control" placeholder="Tìm mã hợp đồng, tên doanh nghiệp, @username..." oninput="applyContractFiltersAndSort()">
            </div>

            <select id="contractStatusFilter" class="form-control contracts-filter-select" onchange="applyContractFiltersAndSort()">
                <option value="">-- Tất cả trạng thái --</option>
                <option value="active">Có hiệu lực</option>
                <option value="admin_signed">Chờ DN ký</option>
                <option value="pending_admin">Chờ Admin ký</option>
                <option value="draft">Bản dự thảo</option>
            </select>

            <select id="contractSortSelect" class="form-control contracts-filter-select" onchange="applyContractFiltersAndSort()">
                <option value="newest">Sắp xếp: Mới nhất</option>
                <option value="oldest">Cũ nhất</option>
                <option value="code_asc">Mã HĐ (A → Z)</option>
                <option value="code_desc">Mã HĐ (Z → A)</option>
                <option value="name_asc">Tên DN (A → Z)</option>
                <option value="name_desc">Tên DN (Z → A)</option>
                <option value="start_desc">Ngày bắt đầu mới nhất</option>
                <option value="end_asc">Ngày kết thúc gần nhất</option>
            </select>

            <button type="submit" class="btn-contract-search">
                <?= icon('search', '', 13) ?> <span>Tìm kiếm</span>
            </button>
            <button type="button" id="contractResetBtn" class="btn-contract-reset" onclick="resetContractFilters()">
                Đặt lại
            </button>
        </form>

        <div class="table-responsive adm-fullheight-table">
                <table class="table contracts-table">
                    <thead>
                        <tr>
                            <th class="col-code">Mã hợp đồng</th>
                            <th class="col-company">Doanh nghiệp</th>
                            <th class="col-validity">Thời hạn hiệu lực</th>
                            <th class="col-sign-admin">Chữ ký số<br>Admin</th>
                            <th class="col-sign-emp">Chữ ký số<br>doanh nghiệp</th>
                            <th class="col-status">Trạng thái</th>
                            <th class="col-action">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="contractTableBody">
                        <?php if (empty($contracts)): ?>
                            <tr id="contractEmptyInitRow">
                                <td colspan="7" style="text-align: center; padding: 2rem; color: #64748b;">
                                    Chưa có hợp đồng điện tử nào. Hãy tạo hợp đồng mới!
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($contracts as $c):
                                $empUser = trim((string)($c['employer_username'] ?? ''));
                                $empUserDisplay = $empUser !== '' ? ('@' . $empUser) : ('@dn' . intval($c['employer_id']));
                                $startRaw = !empty($c['start_date']) ? $c['start_date'] : '';
                                $endRaw = !empty($c['end_date']) ? $c['end_date'] : '';
                                $startFormatted = $startRaw ? date('d/m/Y', strtotime($startRaw)) : '—';
                                $endFormatted = $endRaw ? date('d/m/Y', strtotime($endRaw)) : 'Vô thời hạn';
                                $searchBlob = mb_strtolower(implode(' ', [
                                    $c['contract_code'] ?? '',
                                    $c['employer_name'] ?? '',
                                    $empUserDisplay,
                                    $c['business_license_number'] ?? '',
                                    $startFormatted,
                                    $endFormatted
                                ]), 'UTF-8');
                            ?>
                                <tr class="contract-data-row"
                                    data-id="<?= intval($c['contract_id']) ?>"
                                    data-code="<?= htmlspecialchars(mb_strtolower($c['contract_code'] ?? '', 'UTF-8')) ?>"
                                    data-company="<?= htmlspecialchars(mb_strtolower($c['employer_name'] ?? '', 'UTF-8')) ?>"
                                    data-status="<?= htmlspecialchars($c['status'] ?? 'draft') ?>"
                                    data-start="<?= htmlspecialchars($startRaw) ?>"
                                    data-end="<?= htmlspecialchars($endRaw ?: '9999-12-31') ?>"
                                    data-search="<?= htmlspecialchars($searchBlob) ?>">
                                    <td class="col-code">
                                        <button type="button" class="contract-code-btn" onclick="showContractDevelopingNotice()" title="Bấm để xem hợp đồng">
                                            <?= htmlspecialchars($c['contract_code']) ?>
                                        </button>
                                    </td>
                                    <td class="col-company">
                                        <div class="contract-company-cell" onclick="openEmployerInDashboard(<?= intval($c['employer_id']) ?>)" title="<?= htmlspecialchars($c['employer_name']) ?>">
                                            <img src="<?= htmlspecialchars(getAvatarUrl($c['avatar_url'] ?? '', 'EMPLOYER')) ?>" alt="logo" class="contract-company-logo" onerror="this.onerror=null; this.src='<?= getAvatarUrl('', 'EMPLOYER') ?>';">
                                            <div class="contract-company-meta">
                                                <div class="contract-company-name" title="<?= htmlspecialchars($c['employer_name']) ?>">
                                                    <?= htmlspecialchars($c['employer_name']) ?>
                                                </div>
                                                <div class="contract-company-user">
                                                    <?= htmlspecialchars($empUserDisplay) ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="col-validity">
                                        <div class="validity-line">Bắt đầu: <strong><?= $startFormatted ?></strong></div>
                                        <div class="validity-line">Kết thúc: <strong><?= $endFormatted ?></strong></div>
                                    </td>
                                    <td class="col-sign-admin">
                                        <?php if ($c['admin_signed']): ?>
                                            <div style="display: flex; align-items: center; gap: 0.25rem; color: #10b981; font-weight: 700; font-size: 0.78rem; white-space: nowrap;">
                                                <?= icon('check_circle', '', 13) ?> <span>Đã ký số</span>
                                            </div>
                                            <div style="font-size: 0.69rem; color: #64748b; font-family: monospace; white-space: nowrap;">
                                                <?= date('d/m/Y H:i', strtotime($c['admin_signed_at'])) ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="badge badge-warning" style="font-size: 0.71rem; white-space: nowrap;">Chưa ký</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="col-sign-emp">
                                        <?php if ($c['employer_signed']): ?>
                                            <div style="display: flex; align-items: center; gap: 0.25rem; color: #10b981; font-weight: 700; font-size: 0.78rem; white-space: nowrap;">
                                                <?= icon('check_circle', '', 13) ?> <span>Đã ký số</span>
                                            </div>
                                            <div style="font-size: 0.69rem; color: #64748b; font-family: monospace; white-space: nowrap;">
                                                <?= date('d/m/Y H:i', strtotime($c['employer_signed_at'])) ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="badge" style="background: #f1f5f9; color: #64748b; font-size: 0.71rem; white-space: nowrap;">Chờ DN ký</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="col-status">
                                        <?php if ($c['status'] === 'active'): ?>
                                            <span class="badge badge-success" style="white-space: nowrap; display: inline-flex; align-items: center; gap: 0.22rem; font-size: 0.73rem; padding: 0.22rem 0.5rem;"><?= icon('shield_check', '', 12) ?> Có hiệu lực</span>
                                        <?php elseif ($c['status'] === 'admin_signed'): ?>
                                            <span class="badge badge-primary" style="white-space: nowrap; font-size: 0.73rem; padding: 0.22rem 0.5rem;">Admin đã ký</span>
                                        <?php elseif ($c['status'] === 'employer_signed'): ?>
                                            <span class="badge badge-warning" style="white-space: nowrap; font-size: 0.73rem; padding: 0.22rem 0.5rem;">DN đã ký</span>
                                        <?php else: ?>
                                            <span class="badge" style="background: #e2e8f0; color: #475569; white-space: nowrap; font-size: 0.73rem; padding: 0.22rem 0.5rem;">Bản dự thảo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="col-action">
                                        <div style="display: inline-flex; gap: 0.3rem; align-items: center; justify-content: center; flex-wrap: nowrap;">
                                            <button type="button" class="btn-contract-view" onclick="showContractDevelopingNotice()">
                                                <?= icon('file_text', '', 13) ?> <span>Xem hợp đồng</span>
                                            </button>
                                            <?php if (!$c['admin_signed']): ?>
                                                <form action="<?= url('/admin/contracts/sign/' . $c['contract_id']) ?>" method="POST" style="display:inline;">
                                                    <button type="submit" class="btn btn-success btn-sm" style="font-size: 0.75rem; padding: 0.25rem 0.55rem; font-weight: 700; white-space: nowrap;">
                                                        <?= icon('file_signature', '', 13) ?> Ký số
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr id="contractEmptyFilterRow" style="display: none;">
                                <td colspan="7" style="text-align: center; padding: 2rem; color: #64748b;">
                                    Không tìm thấy hợp đồng nào phù hợp với điều kiện tìm kiếm / lọc hiện tại.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
        </div>
</div> <!-- /cpanel-root -->

<!-- KHU VỰC CHỨA CÁC PANEL TAB DOANH NGHIỆP ĐƯỢC MỞ ĐỘNG (Rendered via JS) -->
<div id="dynamicChromePanelsContainer"></div>

</div> <!-- /chromePanelsContainer -->

<!-- MODAL THÔNG BÁO CHỨC NĂNG ĐANG PHÁT TRIỂN -->
<div id="contractDevelopingModal" onclick="if(event.target === this) closeContractDevelopingNotice()" style="display:none; position:fixed; z-index:10000; inset:0; background:rgba(15,23,42,0.55); align-items:center; justify-content:center; backdrop-filter:blur(4px); padding:1rem;">
    <div style="background:#ffffff; border-radius:16px; width:100%; max-width:420px; overflow:hidden; box-shadow:0 24px 48px -12px rgba(15,23,42,0.28); border:1px solid #e2e8f0; text-align:center;">
        <div style="padding:1.75rem 1.5rem 1.25rem;">
            <div style="width:52px; height:52px; border-radius:50%; background:#f0fdfa; border:1px solid #99f6e4; color:#0d9488; display:inline-flex; align-items:center; justify-content:center; margin-bottom:0.85rem;">
                <?= icon('clock', '', 24) ?>
            </div>
            <h3 style="margin:0 0 0.45rem; font-size:1.12rem; font-weight:800; color:#0f172a;">Chức năng đang phát triển</h3>
            <p style="margin:0; font-size:0.88rem; color:#64748b; line-height:1.5;">
                Tính năng xem chi tiết hợp đồng đang được hoàn thiện và sẽ sớm khả dụng.
            </p>
        </div>
        <div style="padding:0.9rem 1.5rem 1.25rem; display:flex; justify-content:center;">
            <button type="button" class="btn-contract-view" onclick="closeContractDevelopingNotice()" style="min-width:110px; padding:0.5rem 1.25rem;">
                Đóng
            </button>
        </div>
    </div>
</div>

<!-- MODAL LẬP HỢP ĐỒNG MỚI -->
<div id="newContractModal" style="display:none; position:fixed; z-index:9999; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; backdrop-filter:blur(4px);">
    <div style="background:#fff; border-radius:12px; width:95%; max-width:680px; padding:2rem; box-shadow:0 20px 25px -5px rgba(0,0,0,0.2); position:relative; max-height:90vh; overflow-y:auto;">
        <button onclick="closeNewContractModal()" style="position:absolute; top:1.2rem; right:1.2rem; border:none; background:transparent; font-size:1.5rem; cursor:pointer; color:#64748b;">&times;</button>

        <h3 style="margin-top:0; font-size:1.3rem; color:#0f172a; display:flex; align-items:center; gap:0.5rem;">
            <?= icon('file_signature', 'text-primary', 22) ?> Lập dự thảo hợp đồng điện tử Sàn
        </h3>

        <form action="<?= url('/admin/contracts/create') ?>" method="POST" style="margin-top:1.25rem; display:flex; flex-direction:column; gap:1rem;">
            <div>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.35rem;">
                    <label style="font-weight:700; font-size:0.85rem; color:#334155; margin:0;">Chọn doanh nghiệp đối tác *</label>
                    <a href="#" id="newContractEmpLink" target="_blank" style="display:none; font-size:0.78rem; color:var(--primary); font-weight:700; text-decoration:none;" onmouseover="this.style.textDecoration='underline';" onmouseout="this.style.textDecoration='none';">
                        <?= icon('external_link', '', 12) ?> Xem trang doanh nghiệp này
                    </a>
                </div>
                <select name="employer_id" id="newContractEmployerSelect" class="form-control" required style="width:100%; padding:0.6rem; border-radius:6px; border:1px solid #cbd5e1;" onchange="updateNewContractEmpLink(this.value)">
                    <option value="">-- Chọn doanh nghiệp --</option>
                    <?php foreach ($employers as $emp): ?>
                        <option value="<?= $emp['employer_id'] ?>">
                            <?= htmlspecialchars($emp['employer_name']) ?> (MST: <?= htmlspecialchars($emp['business_license_number'] ?? 'Chưa có') ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label style="font-weight:700; font-size:0.85rem; color:#334155; margin-bottom:0.35rem; display:block;">Tiêu đề hợp đồng *</label>
                <input type="text" name="contract_title" class="form-control" required value="Hợp đồng cung cấp dịch vụ sàn giao dịch việc làm Điện tử JobLink" style="width:100%; padding:0.6rem; border-radius:6px; border:1px solid #cbd5e1;">
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
                <div>
                    <label style="font-weight:700; font-size:0.85rem; color:#334155; margin-bottom:0.35rem; display:block;">Ngày bắt đầu *</label>
                    <input type="date" name="start_date" class="form-control" required value="<?= date('Y-m-d') ?>" style="width:100%; padding:0.6rem; border-radius:6px; border:1px solid #cbd5e1;">
                </div>
                <div>
                    <label style="font-weight:700; font-size:0.85rem; color:#334155; margin-bottom:0.35rem; display:block;">Ngày kết thúc</label>
                    <input type="date" name="end_date" class="form-control" value="<?= date('Y-m-d', strtotime('+1 year')) ?>" style="width:100%; padding:0.6rem; border-radius:6px; border:1px solid #cbd5e1;">
                </div>
            </div>

            <div>
                <label style="font-weight:700; font-size:0.85rem; color:#334155; margin-bottom:0.35rem; display:block;">Nội dung Điều khoản hợp đồng điện tử *</label>
                <textarea name="contract_content" rows="6" class="form-control" required style="width:100%; padding:0.6rem; border-radius:6px; border:1px solid #cbd5e1; font-size:0.85rem; line-height:1.5;">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM
Độc lập - Tự do - Hạnh phúc

HỢP ĐỒNG ĐIỆN TỬ DỊCH VỤ TUYỂN DỤNG và XÁC THỰC SỐ căn cứ Luật giao dịch Điện tử và Bộ luật Dân sự Việt nam.

ĐIỀU 1: PHẠM VI HỢP TÁC
Bên A (Sàn JobLink) cung cấp hạ tầng tuyển dụng số hóa, thẩm định chữ ký số và kết nối nguồn lao động chất lượng cho Bên B (doanh nghiệp).

ĐIỀU 2: GIÁ TRỊ PHÁP LÝ CỦA CHỮ KÝ SỐ hai bên cam kết sử dụng chữ ký số Hợp lệ có giá trị chứng thực toàn vẹn theo quy định của pháp luật. Hợp đồng điện tử có giá trị pháp lý tương đương hợp đồng văn bản giấy.</textarea>
            </div>

            <div style="text-align:right; border-top:1px solid #e2e8f0; padding-top:1rem; display:flex; justify-content:flex-end; gap:0.5rem;">
                <button type="button" class="btn btn-outline btn-sm" onclick="closeNewContractModal()">Hủy</button>
                <button type="submit" class="btn btn-primary btn-sm" style="font-weight:700;">Tạo và Lưu dự thảo</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL XEM CHI TIẾT và CON DẤU CHỮ KÝ SỐ 2 BÊN -->
<div id="contractPreviewModal" style="display:none; position:fixed; z-index:9999; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; backdrop-filter:blur(4px);">
    <div style="background:#fff; border-radius:12px; width:95%; max-width:780px; padding:2rem; box-shadow:0 20px 25px -5px rgba(0,0,0,0.2); position:relative; max-height:90vh; overflow-y:auto;">
        <button onclick="closeContractPreview()" style="position:absolute; top:1.2rem; right:1.2rem; border:none; background:transparent; font-size:1.5rem; cursor:pointer; color:#64748b;">&times;</button>

        <div style="text-align:center; margin-bottom:1.25rem;">
            <span style="font-size:0.8rem; font-weight:700; color:#0d9488; text-transform:uppercase; letter-spacing:1px;">Cổng thông tin kết nối việc làm JobLink</span>
            <h2 style="margin:0.3rem 0; font-size:1.35rem; color:#0f172a;" id="prevTitle">Hợp đồng điện tử dịch vụ sàn</h2>
            <div style="font-size:0.85rem; color:#64748b;">Mã số: <strong id="prevCode" style="color:#0d9488;">HD-2026-JL-0001</strong></div>
        </div>

        <!-- KHU VỰC THÔNG TIN DOANH NGHIỆP KÈM LINK CHUYỂN TRỰC TIẾP -->
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.75rem 1.25rem; margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <span style="font-size: 0.78rem; color: #64748b; text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px; display: block;">doanh nghiệp đối tác:</span>
                <span id="prevEmpName" style="font-size: 1.05rem; font-weight: 800; color: #0f172a;"></span>
            </div>
            <a href="#" id="prevEmpDetailLink" target="_blank" class="btn btn-primary btn-sm" style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.8rem; font-weight: 700; padding: 0.4rem 0.85rem;">
                <?= icon('building', '', 14) ?> <span>Chuyển đến trang doanh nghiệp</span> <?= icon('external_link', '', 12) ?>
            </a>
        </div>

        <div id="prevContent" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:1.25rem; font-size:0.88rem; color:#1e293b; white-space:pre-wrap; line-height:1.6; max-height:300px; overflow-y:auto; font-family:inherit;"></div>

        <!-- KHU VỰC 2 CHỮ KÝ SỐ ĐIỆN TỬ -->
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem; margin-top:1.5rem; border-top:2px dashed #cbd5e1; padding-top:1.25rem;">
            <!-- CHỮ KÝ BÊN A (ADMIN ROOT CA) -->
            <div style="border:1px solid #bbf7d0; background:#f0fdf4; border-radius:8px; padding:1rem; text-align:center;">
                <div style="font-size:0.82rem; font-weight:700; color:#166534;">ĐẠI DIỆN SÀN JOBLINK (BÊN A)</div>
                <div id="prevAdminSeal" style="margin-top:0.75rem;">
                    <!-- Render JS -->
                </div>
            </div>

            <!-- CHỮ KÝ BÊN B (DOANH NGHIỆP) -->
            <div style="border:1px solid #bfdbfe; background:#eff6ff; border-radius:8px; padding:1rem; text-align:center;">
                <div style="font-size:0.82rem; font-weight:700; color:#1e40af;">ĐẠI DIỆN DOANH NGHIỆP (BÊN B)</div>
                <div id="prevEmpSeal" style="margin-top:0.75rem;">
                    <!-- Render JS -->
                </div>
            </div>
        </div>

        <div style="margin-top:1.5rem; text-align:right; border-top:1px solid #e2e8f0; padding-top:1rem; display:flex; justify-content:space-between; align-items:center;">
            <div style="font-size:0.75rem; color:#64748b; display:flex; align-items:center; gap:0.35rem;">
                <?= icon('shield_check', '', 14) ?> Chứng thực toàn vẹn bằng SHA-256 Digital fingerprint
            </div>
            <button type="button" class="btn btn-outline btn-sm" onclick="closeContractPreview()">Đóng</button>
        </div>
    </div>
</div>

<script>
// Dữ liệu doanh nghiệp và hợp đồng được chuẩn bị sẵn
const ALL_EMPLOYERS_DATA = <?= json_encode($employersJsonData, JSON_UNESCAPED_UNICODE) ?>;
const SIGN_CONTRACT_URL_BASE = '<?= url('/admin/contracts/sign/') ?>';
const APP_BASE_URL = '<?= url('') ?>';

// Trạng thái hiện tại
let currentActiveView = 'root';

/**
 * 1. Hiển thị chi tiết hợp đồng và hồ sơ của doanh nghiệp (Không tạo tab con thừa)
 */
function showEmployerDetail(empId) {
    empId = String(empId);
    const emp = ALL_EMPLOYERS_DATA[empId];
    if (!emp) {
        alert('Không tìm thấy thông tin doanh nghiệp!');
        return;
    }

    const tabKey = 'emp-' + empId;

    // Nếu panel chi tiết của doanh nghiệp này chưa được dựng, tạo mới
    if (!document.getElementById('cpanel-' + tabKey)) {
        createEmployerPanel(tabKey, emp);
    }

    currentActiveView = tabKey;

    // Ẩn tất cả panel, hiển thị panel của doanh nghiệp này
    document.querySelectorAll('.chrome-tab-panel').forEach(p => p.classList.remove('active'));
    const targetPanel = document.getElementById('cpanel-' + tabKey);
    if (targetPanel) targetPanel.classList.add('active');

    // Highlight thẻ chip tương ứng
    document.querySelectorAll('.compact-company-chip').forEach(el => el.classList.remove('active-chip'));
    const chip = document.getElementById('chip-card-' + empId);
    if (chip) chip.classList.add('active-chip');

    // Cuộn mượt lên đầu
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

/**
 * 2. Quay lại danh sách tổng hợp tất cả hợp đồng
 */
function showAllContracts() {
    currentActiveView = 'root';

    // Ẩn tất cả panel chi tiết, hiện panel gốc
    document.querySelectorAll('.chrome-tab-panel').forEach(p => p.classList.remove('active'));
    const rootPanel = document.getElementById('cpanel-root');
    if (rootPanel) rootPanel.classList.add('active');

    // Bỏ highlight chip
    document.querySelectorAll('.compact-company-chip').forEach(el => el.classList.remove('active-chip'));

    // Cuộn mượt lên đầu
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

/**
 * 3. Mở tab ngay tại Dashboard hiển thị toàn bộ thông tin chi tiết của doanh nghiệp
 */
function openEmployerInDashboard(empId) {
    empId = String(empId);
    const emp = ALL_EMPLOYERS_DATA[empId];
    const title = emp ? emp.employer_name : 'doanh nghiệp #' + empId;
    const url = '<?= url('/employers/') ?>' + empId;
    const iconSvg = '<svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>';

    if (window.parent && window.parent !== window && window.parent.MasterWorkspace) {
        window.parent.MasterWorkspace.openTab(url, title, iconSvg);
    } else if (window.MasterWorkspace) {
        window.MasterWorkspace.openTab(url, title, iconSvg);
    } else {
        window.location.href = url;
    }
}

function openEmployerInMasterTab(empId) {
    openEmployerInDashboard(empId);
}

/**
 * 4. Tạo panel nội dung chi tiết cho doanh nghiệp
 */
function createEmployerPanel(tabKey, emp) {
    const container = document.getElementById('dynamicChromePanelsContainer');
    const panel = document.createElement('div');
    panel.className = 'chrome-tab-panel';
    panel.id = 'cpanel-' + tabKey;

    let contractsHtml = '';
    if (emp.contracts && emp.contracts.length > 0) {
        contractsHtml = `
            <div class="table-responsive">
                <table class="table" style="margin-bottom: 0;">
                    <thead>
                        <tr style="background: #f8fafc;">
                            <th>Mã hợp đồng</th>
                            <th>Tiêu đề hợp đồng</th>
                            <th>Hiệu lực</th>
                            <th>Admin ký</th>
                            <th>DN ký</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
        `;

        function formatContractDateTime(dtStr) {
            if (!dtStr || dtStr === '0000-00-00' || dtStr === '0000-00-00 00:00:00') return '—';
            const parts = dtStr.split(/[- :]/);
            if (parts.length >= 3) {
                const d = parts[2].padStart(2, '0');
                const m = parts[1].padStart(2, '0');
                const y = parts[0];
                if (parts.length >= 5) {
                    return `${d}/${m}/${y} ${parts[3]}:${parts[4]}`;
                }
                return `${d}/${m}/${y}`;
            }
            return dtStr;
        }

        function formatContractDateOnly(dtStr) {
            if (!dtStr || dtStr === '0000-00-00') return '';
            const parts = dtStr.split(/[- :]/);
            if (parts.length >= 3) {
                const d = parts[2].padStart(2, '0');
                const m = parts[1].padStart(2, '0');
                const y = parts[0];
                return `${d}/${m}/${y}`;
            }
            return dtStr;
        }

        emp.contracts.forEach(c => {
            const adminSignedBadge = c.admin_signed
                ? `<span style="color: #10b981; font-weight:700; font-size:0.8rem; display:inline-flex; align-items:center; gap:3px;"><svg class="icon-svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg> Đã ký</span><div style="font-size:0.7rem; color:#64748b;">${formatContractDateTime(c.admin_signed_at)}</div>`
                : `<span class="badge badge-warning" style="font-size:0.72rem;">Chưa ký</span>`;

            const empSignedBadge = c.employer_signed
                ? `<span style="color: #10b981; font-weight:700; font-size:0.8rem; display:inline-flex; align-items:center; gap:3px;"><svg class="icon-svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg> Đã ký</span><div style="font-size:0.7rem; color:#64748b;">${formatContractDateTime(c.employer_signed_at)}</div>`
                : `<span class="badge" style="background:#f1f5f9; color:#64748b; font-size:0.72rem;">Chờ DN ký</span>`;

            let statusBadge = `<span class="badge" style="background:#e2e8f0; color:#475569; white-space:nowrap;">Bản dự thảo</span>`;
            if (c.status === 'active') statusBadge = `<span class="badge badge-success" style="white-space:nowrap;">Có hiệu lực</span>`;
            else if (c.status === 'admin_signed') statusBadge = `<span class="badge badge-primary" style="white-space:nowrap;">Admin đã ký</span>`;
            else if (c.status === 'employer_signed') statusBadge = `<span class="badge badge-warning" style="white-space:nowrap;">DN đã ký</span>`;

            const jsonC = JSON.stringify(c).replace(/"/g, '&quot;');

            let signBtn = '';
            if (!c.admin_signed) {
                signBtn = `
                    <form action="${SIGN_CONTRACT_URL_BASE}/${c.contract_id}" method="POST" style="display:inline;">
                        <button type="submit" class="btn btn-success btn-sm" style="font-size:0.75rem; padding:0.25rem 0.55rem; font-weight:700;">
                            Ký số
                        </button>
                    </form>
                `;
            }

            const rangeDates = `${formatContractDateOnly(c.start_date) || '—'} - ${formatContractDateOnly(c.end_date) || 'Vô thời hạn'}`;

            contractsHtml += `
                <tr>
                    <td><strong style="color: #0d9488; font-family: monospace;">${c.contract_code}</strong></td>
                    <td><strong>${c.contract_title}</strong></td>
                    <td style="font-size:0.78rem; color:#475569;">${rangeDates}</td>
                    <td>${adminSignedBadge}</td>
                    <td>${empSignedBadge}</td>
                    <td>${statusBadge}</td>
                    <td>
                        <div style="display:flex; gap:0.35rem; align-items:center;">
                            <button type="button" class="btn-contract-view" onclick="showContractDevelopingNotice()">
                                Xem hợp đồng
                            </button>
                            ${signBtn}
                        </div>
                    </td>
                </tr>
            `;
        });

        contractsHtml += `</tbody></table></div>`;
    } else {
        contractsHtml = `
            <div style="text-align: center; padding: 2rem; background: #f8fafc; border-radius: 8px; border: 1px dashed #cbd5e1;">
                <p style="color: #64748b; font-size: 0.9rem; margin: 0 0 1rem 0;">
                    Doanh nghiệp <strong>${emp.employer_name}</strong> chưa có hợp đồng điện tử nào với Sàn JobLink.
                </p>
                <button type="button" class="btn btn-primary btn-sm" onclick="showNewContractModal(${emp.employer_id})" style="font-weight:700;">
                    + Lập dự thảo hợp đồng cho doanh nghiệp này
                </button>
            </div>
        `;
    }

    panel.innerHTML = `
        <div class="card" style="border: 1px solid #e2e8f0; padding: 1.5rem; background: #ffffff;">
            <!-- THANH BREADCRUMB / QUAY LẠI TRÊN ĐẦU CHI TIẾT DOANH NGHIỆP -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; padding-bottom: 0.85rem; border-bottom: 1px solid #f1f5f9; flex-wrap: wrap; gap: 0.5rem;">
                <button type="button" class="btn btn-outline btn-sm" onclick="showAllContracts()" style="font-weight: 700; display: inline-flex; align-items: center; gap: 0.4rem;">
                    <svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                    <span>Quay lại danh sách tất cả Hợp đồng</span>
                </button>
                <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                    <button type="button" class="btn btn-outline btn-sm" onclick="openEmployerInDashboard(${emp.employer_id})" style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 600;" title="Mở tab hiển thị thông tin doanh nghiệp">
                        <?= icon('building', '', 13) ?>
                        <span>Xem trang doanh nghiệp</span>
                    </button>
                    <a href="${emp.profile_url}" target="_blank" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 600;">
                        <span>Trang DN Ngoài sàn</span>
                    </a>
                    <button type="button" class="btn btn-primary btn-sm" onclick="showNewContractModal(${emp.employer_id})" style="font-weight: 700;">
                        + Lập hđ mới cho DN Này
                    </button>
                </div>
            </div>

            <!-- HEADER THÔNG TIN DOANH NGHIỆP -->
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 1.25rem; margin-bottom: 1.5rem;">
                <div style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
                    <img src="${emp.avatar_url}" alt="logo" style="width: 54px; height: 54px; border-radius: 10px; object-fit: cover; border: 1px solid #e2e8f0; box-shadow: 0 2px 4px rgba(0,0,0,0.05);" onerror="this.onerror=null; this.src='<?= getAvatarUrl('', 'EMPLOYER') ?>';">
                    <div>
                        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                            <h2 style="margin: 0; font-size: 1.25rem; font-weight: 800; color: #0f172a;">
                                ${emp.employer_name}
                            </h2>
                            ${emp.digital_signature_status === 'verified'
                                ? `<span class="badge badge-success"><svg class="icon-svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"></rect><line x1="7" y1="8" x2="17" y2="8"></line><line x1="7" y1="12" x2="17" y2="12"></line><polyline points="7 16 9 16 11 16"></polyline><circle cx="15" cy="16" r="2"></circle></svg> Đã xác thực chữ ký số</span>`
                                : `<span class="badge badge-warning">Chưa thẩm định chữ ký số</span>`}
                        </div>
                        <div style="font-size: 0.82rem; color: #64748b; margin-top: 0.25rem; display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                            <span>Mã DN: <strong>#DN-${emp.employer_id}</strong></span>
                            <span>&bull; MST: <strong>${emp.business_license_number}</strong></span>
                            <span>&bull; Lĩnh vực: <strong>${emp.business_field}</strong></span>
                            <span>&bull; Người đại diện: <strong>${emp.representative_name}</strong></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- THÔNG TIN PHÁP LÝ và CHỨNG THƯ SỐ CA -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1rem;">
                    <div style="font-size: 0.8rem; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 0.5rem;">
                        Thông tin liên hệ và trụ sở:
                    </div>
                    <div style="font-size: 0.85rem; line-height: 1.6; color: #1e293b;">
                        <div><strong>Hotline:</strong> ${emp.phone_number}</div>
                        <div><strong>Email:</strong> ${emp.contact_email}</div>
                        <div><strong>Trụ sở chính:</strong> ${emp.address}</div>
                    </div>
                </div>

                <div style="background: #f0fdfa; border: 1px solid #ccfbf1; border-radius: 8px; padding: 1rem;">
                    <div style="font-size: 0.8rem; font-weight: 700; color: #0d9488; text-transform: uppercase; margin-bottom: 0.5rem;">
                        Chứng thư chữ ký số doanh nghiệp:
                    </div>
                    <div style="font-size: 0.82rem; line-height: 1.6; color: #0f172a;">
                        <div><strong>Nhà cung cấp:</strong> ${emp.digital_cert_ca}</div>
                        <div><strong>Mã serial:</strong> <code style="font-size: 0.75rem;">${emp.digital_cert_serial}</code></div>
                        <div style="word-break: break-all;"><strong>SHA-256 Fingerprint:</strong> <code style="font-size: 0.72rem; color: #0d9488;">${emp.digital_cert_fp ? emp.digital_cert_fp.substring(0, 32) + '...' : 'Đã tích hợp chuẩn SHA-256'}</code></div>
                    </div>
                </div>
            </div>

            <!-- DANH SÁCH HỢP ĐỒNG CỦA RIÊNG DOANH NGHIỆP NÀY -->
            <div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                    <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 0.4rem;">
                        <svg class="icon-svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                        <span>Hợp đồng điện tử giữa doanh nghiệp và Sàn JobLink (${emp.contracts_count})</span>
                    </h3>
                </div>
                ${contractsHtml}
            </div>
        </div>
    `;

    container.appendChild(panel);
}

// Các hàm tương thích ngược (aliases)
function openEmployerChromeTab(empId) { openEmployerInDashboard(empId); }
function switchChromeTab(tabKey) {
    if (tabKey === 'root') showAllContracts();
    else if (tabKey.startsWith('emp-')) showEmployerDetail(tabKey.replace('emp-', ''));
}
function closeEmployerChromeTab(tabKey) { showAllContracts(); }
function closeAllChromeTabs() { showAllContracts(); }
function createChromePanel(tabKey, emp) { createEmployerPanel(tabKey, emp); }

<?php if (!empty($_GET['emp_id'])): ?>
document.addEventListener('DOMContentLoaded', () => {
    showEmployerDetail(<?= (int)$_GET['emp_id'] ?>);
});
<?php endif; ?>

/**
 * 7. Tìm kiếm, lọc trạng thái và sắp xếp bảng hợp đồng
 */
function applyContractFiltersAndSort() {
    const tbody = document.getElementById('contractTableBody');
    if (!tbody) return;

    const q = (document.getElementById('contractSearchInput')?.value || '').toLowerCase().trim();
    const statusFilter = document.getElementById('contractStatusFilter')?.value || '';
    const sortBy = document.getElementById('contractSortSelect')?.value || 'newest';
    const resetBtn = document.getElementById('contractResetBtn');
    const emptyRow = document.getElementById('contractEmptyFilterRow');
    const countEl = document.getElementById('contractVisibleCount');

    const rows = Array.from(tbody.querySelectorAll('tr.contract-data-row'));
    let visibleCount = 0;

    rows.forEach(row => {
        const blob = (row.getAttribute('data-search') || '').toLowerCase();
        const st = row.getAttribute('data-status') || '';

        const matchQ = !q || blob.indexOf(q) !== -1;
        let matchStatus = true;
        if (statusFilter === 'pending_admin') {
            matchStatus = (st === 'draft' || st === 'employer_signed');
        } else if (statusFilter) {
            matchStatus = (st === statusFilter);
        }

        const show = matchQ && matchStatus;
        row.style.display = show ? '' : 'none';
        if (show) visibleCount++;
    });

    rows.sort((a, b) => {
        const idA = parseInt(a.getAttribute('data-id') || '0', 10);
        const idB = parseInt(b.getAttribute('data-id') || '0', 10);
        const codeA = a.getAttribute('data-code') || '';
        const codeB = b.getAttribute('data-code') || '';
        const nameA = a.getAttribute('data-company') || '';
        const nameB = b.getAttribute('data-company') || '';
        const startA = a.getAttribute('data-start') || '';
        const startB = b.getAttribute('data-start') || '';
        const endA = a.getAttribute('data-end') || '9999-12-31';
        const endB = b.getAttribute('data-end') || '9999-12-31';

        switch (sortBy) {
            case 'oldest':     return idA - idB;
            case 'code_asc':   return codeA.localeCompare(codeB, 'vi');
            case 'code_desc':  return codeB.localeCompare(codeA, 'vi');
            case 'name_asc':   return nameA.localeCompare(nameB, 'vi');
            case 'name_desc':  return nameB.localeCompare(nameA, 'vi');
            case 'start_desc': return startB.localeCompare(startA) || (idB - idA);
            case 'end_asc':    return endA.localeCompare(endB) || (idB - idA);
            case 'newest':
            default:           return idB - idA;
        }
    });

    rows.forEach(row => tbody.appendChild(row));
    if (emptyRow) {
        tbody.appendChild(emptyRow);
        emptyRow.style.display = (rows.length > 0 && visibleCount === 0) ? '' : 'none';
    }
    if (countEl) countEl.textContent = String(visibleCount);
    if (resetBtn) {
        const hasFilter = !!(q || statusFilter || sortBy !== 'newest');
        resetBtn.style.display = hasFilter ? 'inline-flex' : 'none';
    }
}

function resetContractFilters() {
    const searchEl = document.getElementById('contractSearchInput');
    const statusEl = document.getElementById('contractStatusFilter');
    const sortEl = document.getElementById('contractSortSelect');
    if (searchEl) searchEl.value = '';
    if (statusEl) statusEl.value = '';
    if (sortEl) sortEl.value = 'newest';
    applyContractFiltersAndSort();
}

function filterContractTable() {
    applyContractFiltersAndSort();
}

function showContractDevelopingNotice() {
    const modal = document.getElementById('contractDevelopingModal');
    if (modal) modal.style.display = 'flex';
}
function closeContractDevelopingNotice() {
    const modal = document.getElementById('contractDevelopingModal');
    if (modal) modal.style.display = 'none';
}
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeContractDevelopingNotice();
});

/**
 * 9. Điều khiển Modal lập hợp đồng mới
 */
function showNewContractModal(preSelectedEmployerId = null) {
    const select = document.getElementById('newContractEmployerSelect');
    if (preSelectedEmployerId && select) {
        select.value = preSelectedEmployerId;
        updateNewContractEmpLink(preSelectedEmployerId);
    }
    document.getElementById('newContractModal').style.display = 'flex';
}
function closeNewContractModal() {
    document.getElementById('newContractModal').style.display = 'none';
}

function updateNewContractEmpLink(val) {
    const link = document.getElementById('newContractEmpLink');
    if (val) {
        link.href = APP_BASE_URL + '/employers/' + val;
        link.style.display = 'inline-flex';
        link.style.alignItems = 'center';
        link.style.gap = '0.25rem';
    } else {
        link.style.display = 'none';
    }
}

/**
 * 10. Preview hợp đồng và Con dấu ký số
 */
function previewContract(c) {
    document.getElementById('prevTitle').textContent = c.contract_title;
    document.getElementById('prevCode').textContent = c.contract_code;
    document.getElementById('prevContent').textContent = c.contract_content;

    document.getElementById('prevEmpName').textContent = c.employer_name;
    const empDetailLink = document.getElementById('prevEmpDetailLink');
    empDetailLink.href = APP_BASE_URL + '/employers/' + c.employer_id;
    empDetailLink.title = 'Xem trang: ' + c.employer_name;

    // Con dấu chữ ký số Admin
    if (c.admin_signed) {
        document.getElementById('prevAdminSeal').innerHTML = `
            <div style="border:2px solid #16a34a; border-radius:6px; padding:8px; background:#fff; display:inline-block; text-align:left;">
                <div style="color:#16a34a; font-weight:800; font-size:0.8rem; display:flex; align-items:center; gap:4px;"><svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;display:inline-block;"><polyline points="20 6 9 17 4 12"></polyline></svg> KÝ SỐ BỞI: ${c.admin_signer_name || 'Ban quản trị JobLink'}</div>
                <div style="font-size:0.7rem; color:#475569;">Tổ chức: JobLink Platform root CA</div>
                <div style="font-size:0.7rem; color:#475569;">Thời gian: ${formatContractDateTime(c.admin_signed_at)}</div>
                <div style="font-size:0.65rem; color:#16a34a; font-family:monospace; word-break:break-all;">Hash: ${(c.admin_signature_hash || '').substring(0,24)}...</div>
            </div>
        `;
    } else {
        document.getElementById('prevAdminSeal').innerHTML = `<span style="color:#94a3b8; font-size:0.8rem; font-style:italic;">Chưa ký số</span>`;
    }

    // Con dấu chữ ký số Doanh nghiệp
    if (c.employer_signed) {
        document.getElementById('prevEmpSeal').innerHTML = `
            <div style="border:2px solid #2563eb; border-radius:6px; padding:8px; background:#fff; display:inline-block; text-align:left;">
                <div style="color:#2563eb; font-weight:800; font-size:0.8rem; display:flex; align-items:center; gap:4px;">
                    <svg class="icon-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;display:inline-block;"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    KÝ SỐ BỞI: <a href="${APP_BASE_URL}/employers/${c.employer_id}" target="_blank" style="color:#2563eb; text-decoration:underline; font-weight:800;" title="Chuyển đến trang ${c.employer_name}">${c.employer_signer_name || c.employer_name}</a>
                </div>
                <div style="font-size:0.7rem; color:#475569;">Chứng thư: VNPT-CA / Viettel-CA</div>
                <div style="font-size:0.7rem; color:#475569;">Thời gian: ${formatContractDateTime(c.employer_signed_at)}</div>
                <div style="font-size:0.65rem; color:#2563eb; font-family:monospace; word-break:break-all;">Hash: ${(c.employer_signature_hash || '').substring(0,24)}...</div>
            </div>
        `;
    } else {
        document.getElementById('prevEmpSeal').innerHTML = `<span style="color:#94a3b8; font-size:0.8rem; font-style:italic;">Doanh nghiệp chưa ký</span>`;
    }

    document.getElementById('contractPreviewModal').style.display = 'flex';
}
function closeContractPreview() {
    document.getElementById('contractPreviewModal').style.display = 'none';
}
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/admin_layout.php';
?>
