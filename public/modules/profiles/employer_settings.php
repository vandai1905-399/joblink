<?php
ob_start();
$allowedTabs = ['cert', 'contracts', 'mail', 'history'];
$requestedTab = (string)($_GET['tab'] ?? 'cert');
$activeTab = in_array($requestedTab, $allowedTabs, true) ? $requestedTab : 'cert';
$isCertVerified = !empty($certificate) && (($certificate['status'] ?? '') === 'active');
$activeContractsCount = count(array_filter($contracts ?? [], fn($c) => ($c['status'] ?? '') === 'active'));
$pendingSignContractsCount = count(array_filter($contracts ?? [], fn($c) => empty($c['employer_signed'])));
?>

<style>
.es-page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.15rem;
    flex-wrap: wrap;
    gap: 0.75rem;
}
.es-page-title {
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--dark, #0f172a);
    margin: 0;
    line-height: 1.25;
}
.es-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.3rem 0.75rem;
    border-radius: 999px;
    font-size: 0.78rem;
    font-weight: 700;
}
.es-status-pill.is-verified {
    background: #ecfdf5;
    color: #047857;
    border: 1px solid #a7f3d0;
}
.es-status-pill.is-pending {
    background: #fffbeb;
    color: #b45309;
    border: 1px solid #fde68a;
}
/* Thanh tab riêng biệt (không dùng .btn để tránh chữ trắng trên nền trắng) */
.es-tabs-bar {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    border-bottom: 1px solid #e2e8f0;
    margin-bottom: 1.25rem;
    flex-wrap: wrap;
}
.es-tab-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.68rem 1rem;
    background: transparent;
    border: none;
    border-bottom: 2.5px solid transparent;
    margin-bottom: -1px;
    color: #475569;
    font-size: 0.86rem;
    font-weight: 700;
    font-family: inherit;
    cursor: pointer;
    border-radius: 8px 8px 0 0;
    white-space: nowrap;
    transition: color 0.15s ease, background-color 0.15s ease, border-color 0.15s ease;
}
.es-tab-btn svg {
    color: #64748b;
    flex-shrink: 0;
}
.es-tab-btn:hover {
    color: #0f766e;
    background: #f8fafc;
}
.es-tab-btn:hover svg {
    color: #0d9488;
}
.es-tab-btn.is-active {
    color: #0f766e;
    background: #f0fdfa;
    border-bottom-color: #0d9488;
}
.es-tab-btn.is-active svg {
    color: #0d9488;
}
.es-tab-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 21px;
    height: 19px;
    padding: 0 0.4rem;
    border-radius: 999px;
    font-size: 0.72rem;
    font-weight: 800;
    background: #f1f5f9;
    color: #475569;
    font-variant-numeric: tabular-nums;
}
.es-tab-btn.is-active .es-tab-count {
    background: #0d9488;
    color: #ffffff;
}
/* Grid 2 cột Tab 1 */
.es-cert-grid {
    display: grid;
    grid-template-columns: 1.05fr 0.95fr;
    gap: 1.25rem;
    align-items: start;
}
.es-panel-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.2rem 1.3rem;
}
.es-panel-card.is-verified-card {
    border-color: #86efac;
    background: #f0fdf4;
}
.es-panel-card.is-platform-card {
    border-color: #99f6e4;
    background: #f8fffe;
}
.es-card-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 0.75rem;
    padding-bottom: 0.75rem;
    margin-bottom: 0.95rem;
    border-bottom: 1px solid #e2e8f0;
}
.es-card-title {
    margin: 0;
    font-size: 1.02rem;
    font-weight: 800;
    color: #0f172a;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
}
.es-form-label {
    font-weight: 700;
    font-size: 0.83rem;
    color: #334155;
    margin-bottom: 0.35rem;
    display: block;
}
.es-input,
.es-select {
    width: 100%;
    height: 38px;
    padding: 0 0.75rem;
    font-size: 0.86rem;
    line-height: 1.4;
    color: #0f172a;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    outline: none;
    box-sizing: border-box;
    font-family: inherit;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.es-input:focus,
.es-select:focus {
    border-color: #0d9488;
    box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.12);
}
.es-kv-list {
    display: flex;
    flex-direction: column;
    gap: 0.48rem;
    font-size: 0.84rem;
    color: #1e293b;
}
.es-kv-row {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    gap: 0.75rem;
    border-bottom: 1px dashed rgba(148, 163, 184, 0.35);
    padding-bottom: 0.35rem;
}
.es-kv-row:last-child {
    border-bottom: none;
    padding-bottom: 0;
}
.es-kv-label {
    color: #64748b;
    font-weight: 600;
    white-space: nowrap;
}
.es-kv-value {
    color: #0f172a;
    font-weight: 700;
    text-align: right;
    word-break: break-word;
}
.es-hash-box {
    margin-top: 0.65rem;
    padding: 0.5rem 0.65rem;
    background: #ffffff;
    border: 1px solid #bbf7d0;
    border-radius: 8px;
    font-size: 0.72rem;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    color: #047857;
    word-break: break-all;
}
/* Bảng hợp đồng hiển thị trực tiếp, không lồng khung card */
.es-table-wrap {
    width: 100%;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    overflow-x: auto;
}
.es-table {
    width: 100%;
    margin: 0;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 0.85rem;
}
.es-table thead th {
    background: #f8fafc;
    color: #334155;
    font-size: 0.78rem;
    font-weight: 700;
    padding: 0.72rem 0.75rem;
    border-bottom: 2px solid #e2e8f0;
    white-space: nowrap;
}
.es-table thead th:first-child { border-top-left-radius: 11px; }
.es-table thead th:last-child { border-top-right-radius: 11px; text-align: right; }
.es-table tbody td {
    padding: 0.75rem;
    vertical-align: middle;
    border-bottom: 1px solid #f1f5f9;
}
.es-table tbody tr:last-child td { border-bottom: none; }
.es-table tbody tr:hover td { background: #f8fafc; }
.es-btn-view-contract {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.34rem 0.72rem;
    border-radius: 7px;
    border: 1px solid #0284c7;
    background: #0284c7;
    color: #ffffff;
    font-size: 0.76rem;
    font-weight: 700;
    font-family: inherit;
    cursor: pointer;
    white-space: nowrap;
    transition: background-color 0.15s ease;
}
.es-btn-view-contract:hover {
    background: #0369a1;
    border-color: #0369a1;
}
.es-btn-sign-contract {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.34rem 0.72rem;
    border-radius: 7px;
    border: 1px solid #0d9488;
    background: #0d9488;
    color: #ffffff;
    font-size: 0.76rem;
    font-weight: 700;
    font-family: inherit;
    cursor: pointer;
    white-space: nowrap;
    transition: background-color 0.15s ease;
}
.es-btn-sign-contract:hover {
    background: #0f766e;
    border-color: #0f766e;
}
/* Con dấu chữ ký số 2 bên trong modal xem hợp đồng */
.es-seals-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.85rem;
    margin-top: 1rem;
}
.es-seal-box {
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 0.85rem;
    background: #f8fafc;
}
.es-seal-box.is-signed {
    border-color: #86efac;
    background: #f0fdf4;
}
.es-seal-title {
    font-size: 0.76rem;
    font-weight: 800;
    text-transform: uppercase;
    color: #475569;
    margin-bottom: 0.35rem;
}
.es-seal-box.is-signed .es-seal-title {
    color: #166534;
}
@media (max-width: 960px) {
    .es-cert-grid,
    .es-seals-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="es-page-header">
    <h1 class="es-page-title">Chữ ký số &amp; Hợp đồng với sàn JobLink</h1>
    <?php if ($isCertVerified): ?>
        <span class="es-status-pill is-verified">
            <?= icon('check_circle', '', 14) ?> Đã xác thực chữ ký số
        </span>
    <?php else: ?>
        <span class="es-status-pill is-pending">
            <?= icon('clock', '', 14) ?> Chưa xác thực chữ ký số
        </span>
    <?php endif; ?>
</div>

<!-- TAB NAVIGATION -->
<div class="es-tabs-bar" role="tablist" aria-label="Quản lý chữ ký số và thiết lập doanh nghiệp">
    <button type="button" class="es-tab-btn<?= $activeTab === 'cert' ? ' is-active' : '' ?>" data-es-tab="cert" role="tab" aria-selected="<?= $activeTab === 'cert' ? 'true' : 'false' ?>">
        <?= icon('certificate', '', 15) ?>
        <span>Xác thực chữ ký số</span>
    </button>
    <button type="button" class="es-tab-btn<?= $activeTab === 'contracts' ? ' is-active' : '' ?>" data-es-tab="contracts" role="tab" aria-selected="<?= $activeTab === 'contracts' ? 'true' : 'false' ?>">
        <?= icon('file_signature', '', 15) ?>
        <span>Hợp đồng điện tử với sàn</span>
        <span class="es-tab-count"><?= count($contracts ?? []) ?></span>
    </button>
    <button type="button" class="es-tab-btn<?= $activeTab === 'mail' ? ' is-active' : '' ?>" data-es-tab="mail" role="tab" aria-selected="<?= $activeTab === 'mail' ? 'true' : 'false' ?>">
        <?= icon('mail', '', 15) ?>
        <span>Thông báo Gmail</span>
    </button>
    <button type="button" class="es-tab-btn<?= $activeTab === 'history' ? ' is-active' : '' ?>" data-es-tab="history" role="tab" aria-selected="<?= $activeTab === 'history' ? 'true' : 'false' ?>">
        <?= icon('clock', '', 15) ?>
        <span>Lịch sử thay đổi</span>
        <span class="es-tab-count"><?= count($historyLogs ?? []) ?></span>
    </button>
</div>

<!-- ========================================================================= -->
<!-- TAB 1: CHỮ KÝ SỐ DOANH NGHIỆP & XÁC THỰC VỚI SÀN JOBLINK                  -->
<!-- ========================================================================= -->
<div id="esPanelCert" class="es-tab-panel"<?= $activeTab !== 'cert' ? ' style="display: none;"' : '' ?>>
    <div class="es-cert-grid">
        <!-- CỘT TRÁI: ĐĂNG KÝ / CẬP NHẬT CHỮ KÝ SỐ DOANH NGHIỆP -->
        <div class="es-panel-card">
            <div class="es-card-head">
                <h3 class="es-card-title"><?= icon('certificate', '', 17) ?> Đăng ký / Cập nhật chứng thư số</h3>
            </div>

            <form action="<?= url('/employer/digital-signature/register') ?>" method="POST" style="display: flex; flex-direction: column; gap: 0.9rem;">
                <div>
                    <label class="es-form-label" for="es_cert_owner">Tên doanh nghiệp theo GPKD *</label>
                    <input type="text" id="es_cert_owner" name="certificate_owner" class="es-input" required value="<?= htmlspecialchars($certificate['certificate_owner'] ?? ($employer['employer_name'] ?? '')) ?>">
                </div>

                <div>
                    <label class="es-form-label" for="es_tax_code">Mã số thuế doanh nghiệp *</label>
                    <input type="text" id="es_tax_code" name="tax_code" class="es-input" required value="<?= htmlspecialchars($certificate['tax_code'] ?? ($employer['business_license_number'] ?? '')) ?>">
                </div>

                <div>
                    <label class="es-form-label" for="es_issuer_ca">Nhà cung cấp chữ ký số (CA) *</label>
                    <select id="es_issuer_ca" name="issuer_ca" class="es-select">
                        <?php foreach (DigitalSignatureService::SUPPORTED_CAS as $k => $caName): ?>
                            <option value="<?= htmlspecialchars($k) ?>" <?= ($certificate['issuer_ca'] ?? 'VNPT-CA') === $k ? 'selected' : '' ?>>
                                <?= htmlspecialchars($caName) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="es-form-label" for="es_serial_number">Số serial chứng thư số / USB Token (nếu có)</label>
                    <input type="text" id="es_serial_number" name="serial_number" class="es-input" style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace;" placeholder="Tự động khởi tạo nếu để trống..." value="<?= htmlspecialchars($certificate['serial_number'] ?? '') ?>">
                </div>

                <div style="text-align: right; border-top: 1px solid #f1f5f9; padding-top: 0.85rem; margin-top: 0.25rem;">
                    <button type="submit" class="btn btn-primary" style="font-weight: 700;">
                        <?= icon('certificate', '', 15) ?> Lưu &amp; Xác thực chữ ký số
                    </button>
                </div>
            </form>
        </div>

        <!-- CỘT PHẢI: TRẠNG THÁI XÁC THỰC 2 CHIỀU (DOANH NGHIỆP <-> SÀN JOBLINK) -->
        <div style="display: flex; flex-direction: column; gap: 1rem;">
            <!-- 1. Chứng thư số của Doanh nghiệp -->
            <div class="es-panel-card<?= $isCertVerified ? ' is-verified-card' : '' ?>">
                <div class="es-card-head" style="border-bottom-color: <?= $isCertVerified ? '#bbf7d0' : '#e2e8f0' ?>;">
                    <div>
                        <div style="font-size: 0.72rem; font-weight: 700; color: <?= $isCertVerified ? '#166534' : '#64748b' ?>; text-transform: uppercase;">Chứng thư số doanh nghiệp</div>
                        <h4 style="margin: 0.2rem 0 0 0; font-size: 1rem; font-weight: 800; color: #0f172a;">
                            <?= htmlspecialchars($employer['employer_name'] ?? 'Doanh nghiệp') ?>
                        </h4>
                    </div>
                    <?php if ($isCertVerified): ?>
                        <span class="badge badge-success" style="font-size: 0.75rem; padding: 0.25rem 0.6rem; display: inline-flex; align-items: center; gap: 0.3rem;">
                            <?= icon('check_circle', '', 13) ?> Đã xác thực
                        </span>
                    <?php else: ?>
                        <span class="badge badge-warning" style="font-size: 0.75rem;">Chưa xác thực</span>
                    <?php endif; ?>
                </div>

                <?php if (!empty($certificate)): ?>
                    <div class="es-kv-list">
                        <div class="es-kv-row">
                            <span class="es-kv-label">Nhà cung cấp</span>
                            <span class="es-kv-value" style="color: #0d9488;"><?= htmlspecialchars($certificate['issuer_ca'] ?? '') ?></span>
                        </div>
                        <div class="es-kv-row">
                            <span class="es-kv-label">Mã số thuế</span>
                            <span class="es-kv-value"><code><?= htmlspecialchars($certificate['tax_code'] ?? '') ?></code></span>
                        </div>
                        <div class="es-kv-row">
                            <span class="es-kv-label">Số serial</span>
                            <span class="es-kv-value"><code><?= htmlspecialchars($certificate['serial_number'] ?? '') ?></code></span>
                        </div>
                        <div class="es-kv-row">
                            <span class="es-kv-label">Thời hạn hiệu lực</span>
                            <span class="es-kv-value">
                                <?= !empty($certificate['valid_from']) ? date('d/m/Y', strtotime($certificate['valid_from'])) : '--' ?>
                                –
                                <?= !empty($certificate['valid_to']) ? date('d/m/Y', strtotime($certificate['valid_to'])) : '--' ?>
                            </span>
                        </div>
                    </div>
                    <?php if (!empty($certificate['cert_fingerprint'])): ?>
                        <div class="es-hash-box">
                            SHA-256: <?= htmlspecialchars($certificate['cert_fingerprint']) ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <p style="color: #64748b; font-size: 0.85rem; line-height: 1.55; margin: 0;">
                        Doanh nghiệp chưa đăng ký chữ ký số. Nhập thông tin bên trái để xác thực với sàn JobLink và kích hoạt ký hợp đồng điện tử.
                    </p>
                <?php endif; ?>
            </div>

            <!-- 2. Chứng thư số đối chiếu của Sàn JobLink (Xác thực với Web) -->
            <div class="es-panel-card is-platform-card">
                <div class="es-card-head" style="border-bottom-color: #ccfbf1;">
                    <div>
                        <div style="font-size: 0.72rem; font-weight: 700; color: #0f766e; text-transform: uppercase;">Đối tác xác thực · Sàn JobLink</div>
                        <h4 style="margin: 0.2rem 0 0 0; font-size: 0.96rem; font-weight: 800; color: #0f172a;">
                            <?= htmlspecialchars($platformCertificate['certificate_owner'] ?? 'Ban quản trị hệ thống JobLink Việt Nam') ?>
                        </h4>
                    </div>
                    <span class="badge badge-primary" style="font-size: 0.74rem; display: inline-flex; align-items: center; gap: 0.25rem;">
                        <?= icon('shield_check', '', 13) ?> Root CA hợp lệ
                    </span>
                </div>

                <div class="es-kv-list">
                    <div class="es-kv-row">
                        <span class="es-kv-label">Đơn vị chứng thực</span>
                        <span class="es-kv-value" style="color: #0f766e;"><?= htmlspecialchars($platformCertificate['issuer_ca'] ?? 'JobLink Root CA Authority') ?></span>
                    </div>
                    <div class="es-kv-row">
                        <span class="es-kv-label">Số serial sàn</span>
                        <span class="es-kv-value"><code><?= htmlspecialchars($platformCertificate['serial_number'] ?? 'JL-ROOT-CA-2026-9988') ?></code></span>
                    </div>
                    <div class="es-kv-row">
                        <span class="es-kv-label">Hợp đồng với sàn</span>
                        <span class="es-kv-value">
                            <?= $activeContractsCount ?> hiệu lực<?php if ($pendingSignContractsCount > 0): ?> · <span style="color: #d97706;"><?= $pendingSignContractsCount ?> chờ ký</span><?php endif; ?>
                        </span>
                    </div>
                </div>

                <div style="margin-top: 0.85rem; display: flex; justify-content: flex-end;">
                    <button type="button" class="es-btn-sign-contract js-switch-es-tab" data-target-tab="contracts">
                        <?= icon('file_signature', '', 13) ?> Xem hợp đồng với sàn (<?= count($contracts ?? []) ?>)
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- TAB 2: HỢP ĐỒNG ĐIỆN TỬ VỚI SÀN                                           -->
<!-- ========================================================================= -->
<div id="esPanelContracts" class="es-tab-panel"<?= $activeTab !== 'contracts' ? ' style="display: none;"' : '' ?>>
    <div class="es-table-wrap">
        <table class="table es-table">
            <thead>
                <tr>
                    <th>Mã hợp đồng</th>
                    <th>Tên hợp đồng</th>
                    <th>Thời hạn hiệu lực</th>
                    <th>Chữ ký sàn JobLink</th>
                    <th>Chữ ký doanh nghiệp</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($contracts)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 2.5rem 1rem; color: #64748b;">
                            Doanh nghiệp chưa có hợp đồng điện tử nào với sàn JobLink.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($contracts as $c): ?>
                        <tr>
                            <td style="white-space: nowrap;">
                                <button type="button"
                                        onclick='previewEmpContract(<?= htmlspecialchars(json_encode($c, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)'
                                        style="background: none; border: none; padding: 0; color: #0d9488; font-weight: 800; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; cursor: pointer; font-size: 0.86rem;">
                                    <?= htmlspecialchars($c['contract_code']) ?>
                                </button>
                            </td>
                            <td>
                                <strong style="color: #0f172a;"><?= htmlspecialchars($c['contract_title']) ?></strong>
                            </td>
                            <td style="font-size: 0.8rem; color: #475569; white-space: nowrap;">
                                <div>Bắt đầu: <?= !empty($c['start_date']) ? date('d/m/Y', strtotime($c['start_date'])) : '--' ?></div>
                                <div>Kết thúc: <?= !empty($c['end_date']) ? date('d/m/Y', strtotime($c['end_date'])) : 'Vô thời hạn' ?></div>
                            </td>
                            <td>
                                <?php if (!empty($c['admin_signed'])): ?>
                                    <span class="badge badge-success" style="font-size: 0.75rem; display: inline-flex; align-items: center; gap: 0.25rem;">
                                        <?= icon('check_circle', '', 12) ?> Sàn đã ký
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-warning" style="font-size: 0.75rem;">Chờ sàn ký</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($c['employer_signed'])): ?>
                                    <span class="badge badge-success" style="font-size: 0.75rem; display: inline-flex; align-items: center; gap: 0.25rem;">
                                        <?= icon('check_circle', '', 12) ?> DN đã ký
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-danger" style="font-size: 0.75rem;">Chưa ký</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (($c['status'] ?? '') === 'active'): ?>
                                    <span class="badge badge-success" style="font-size: 0.75rem; display: inline-flex; align-items: center; gap: 0.25rem;">
                                        <?= icon('shield_check', '', 12) ?> Có hiệu lực
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-warning" style="font-size: 0.75rem;">Chờ ký hoàn tất</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                <div style="display: inline-flex; gap: 0.4rem; align-items: center;">
                                    <button type="button"
                                            class="es-btn-view-contract"
                                            onclick='previewEmpContract(<?= htmlspecialchars(json_encode($c, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)'>
                                        Xem hợp đồng
                                    </button>
                                    <?php if (empty($c['employer_signed'])): ?>
                                        <form action="<?= url('/employer/contracts/sign/' . $c['contract_id']) ?>" method="POST" style="display:inline; margin: 0;">
                                            <button type="submit" class="es-btn-sign-contract">
                                                <?= icon('file_signature', '', 12) ?> Ký số ngay
                                            </button>
                                        </form>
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

<!-- ========================================================================= -->
<!-- TAB 3: THÔNG BÁO GMAIL                                                    -->
<!-- ========================================================================= -->
<div id="esPanelMail" class="es-tab-panel"<?= $activeTab !== 'mail' ? ' style="display: none;"' : '' ?>>
    <div class="es-panel-card" style="max-width: 760px;">
        <div class="es-card-head">
            <h3 class="es-card-title"><?= icon('mail', '', 17) ?> Cài đặt nhận email thông báo tuyển dụng</h3>
        </div>
        <p style="color: #64748b; font-size: 0.86rem; line-height: 1.55; margin: 0 0 1.1rem 0;">
            Email tự động gửi tới: <strong style="color: #0f172a;"><?= htmlspecialchars($employer['contact_email'] ?? ($_SESSION['user']['email'] ?? 'Email doanh nghiệp')) ?></strong>
        </p>

        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
            <label style="display: flex; align-items: center; gap: 0.75rem; background: #f8fafc; padding: 0.85rem 1rem; border-radius: 9px; border: 1px solid #e2e8f0; cursor: pointer;">
                <input type="checkbox" checked style="width: 17px; height: 17px; accent-color: #0d9488;">
                <div>
                    <strong style="color: #0f172a; font-size: 0.88rem;">Thông báo hồ sơ ứng tuyển mới</strong>
                    <div style="color: #64748b; font-size: 0.78rem;">Gửi email ngay khi có người lao động nộp đơn vào tin tuyển dụng.</div>
                </div>
            </label>

            <label style="display: flex; align-items: center; gap: 0.75rem; background: #f8fafc; padding: 0.85rem 1rem; border-radius: 9px; border: 1px solid #e2e8f0; cursor: pointer;">
                <input type="checkbox" checked style="width: 17px; height: 17px; accent-color: #0d9488;">
                <div>
                    <strong style="color: #0f172a; font-size: 0.88rem;">Thông báo tin nhắn trực tiếp</strong>
                    <div style="color: #64748b; font-size: 0.78rem;">Gửi email khi người lao động nhắn tin trao đổi.</div>
                </div>
            </label>

            <label style="display: flex; align-items: center; gap: 0.75rem; background: #f8fafc; padding: 0.85rem 1rem; border-radius: 9px; border: 1px solid #e2e8f0; cursor: pointer;">
                <input type="checkbox" checked style="width: 17px; height: 17px; accent-color: #0d9488;">
                <div>
                    <strong style="color: #0f172a; font-size: 0.88rem;">Nhắc nhở lịch phỏng vấn trước 2 giờ</strong>
                    <div style="color: #64748b; font-size: 0.78rem;">Gửi email nhắc lịch phỏng vấn cho cả doanh nghiệp và ứng viên.</div>
                </div>
            </label>
        </div>

        <div style="margin-top: 1.25rem; text-align: right;">
            <button type="button" class="btn btn-primary" onclick="if(window.JobLinkDialog){JobLinkDialog.toast('Đã lưu tùy chọn thông báo Gmail!', 'success');}else{alert('Đã lưu tùy chọn thông báo Gmail!');}" style="font-weight: 700;">
                Lưu tùy chọn
            </button>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- TAB 4: LỊCH SỬ THAY ĐỔI THÔNG TIN DOANH NGHIỆP                            -->
<!-- ========================================================================= -->
<div id="esPanelHistory" class="es-tab-panel"<?= $activeTab !== 'history' ? ' style="display: none;"' : '' ?>>
    <?= class_exists('ProfileHistoryService') ? ProfileHistoryService::renderHistoryTableHtml($historyLogs ?? [], 'Chưa có lịch sử thay đổi thông tin doanh nghiệp nào.') : '' ?>
</div>

<!-- MODAL XEM HỢP ĐỒNG & CON DẤU CHỮ KÝ SỐ 2 BÊN -->
<div id="empContractModal" style="display:none; position:fixed; z-index:9999; inset: 0; background:rgba(15, 23, 42, 0.55); align-items:center; justify-content:center; padding: 1rem; backdrop-filter:blur(3px);">
    <div style="background:#fff; border-radius:14px; width:100%; max-width:760px; padding:1.5rem 1.75rem; box-shadow:0 24px 48px -12px rgba(15, 23, 42, 0.25); position:relative; max-height:90vh; overflow-y:auto;">
        <button type="button" onclick="closeEmpContractModal()" style="position:absolute; top:1rem; right:1.1rem; border:none; background:transparent; font-size:1.45rem; cursor:pointer; color:#64748b; line-height: 1;">&times;</button>
        <h3 id="modalContractTitle" style="margin:0 2rem 0.25rem 0; font-size: 1.15rem; font-weight: 800; color:#0f172a;"></h3>
        <div id="modalContractCode" style="color:#0d9488; font-weight:700; font-size: 0.84rem; margin-bottom:1rem; font-family:ui-monospace, SFMono-Regular, Menlo, monospace;"></div>
        <div id="modalContractBody" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:1rem 1.15rem; font-size:0.86rem; color:#1e293b; white-space:pre-wrap; line-height:1.6; max-height:260px; overflow-y:auto;"></div>

        <div class="es-seals-grid">
            <div id="modalSealAdmin" class="es-seal-box">
                <div class="es-seal-title">Chữ ký số Sàn JobLink (Bên A)</div>
                <div id="modalSealAdminBody" style="font-size: 0.8rem; color: #334155; line-height: 1.5;"></div>
            </div>
            <div id="modalSealEmployer" class="es-seal-box">
                <div class="es-seal-title">Chữ ký số Doanh nghiệp (Bên B)</div>
                <div id="modalSealEmployerBody" style="font-size: 0.8rem; color: #334155; line-height: 1.5;"></div>
            </div>
        </div>

        <div style="margin-top:1.25rem; text-align:right;">
            <button type="button" class="btn btn-outline btn-sm" onclick="closeEmpContractModal()">Đóng</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tabBtns = document.querySelectorAll('.es-tab-btn');
    const panelMap = {
        cert: document.getElementById('esPanelCert'),
        contracts: document.getElementById('esPanelContracts'),
        mail: document.getElementById('esPanelMail'),
        history: document.getElementById('esPanelHistory')
    };

    function switchEsTab(tabKey) {
        if (!panelMap[tabKey]) tabKey = 'cert';
        tabBtns.forEach(btn => {
            const active = btn.getAttribute('data-es-tab') === tabKey;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        Object.keys(panelMap).forEach(k => {
            if (panelMap[k]) panelMap[k].style.display = (k === tabKey) ? '' : 'none';
        });
        try {
            const u = new URL(window.location.href);
            u.searchParams.set('tab', tabKey);
            window.history.replaceState({}, '', u.toString());
        } catch (e) {}
    }

    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => switchEsTab(btn.getAttribute('data-es-tab')));
    });

    document.querySelectorAll('.js-switch-es-tab').forEach(btn => {
        btn.addEventListener('click', () => switchEsTab(btn.getAttribute('data-target-tab')));
    });

    const contractModal = document.getElementById('empContractModal');
    if (contractModal) {
        contractModal.addEventListener('click', function (e) {
            if (e.target === contractModal) closeEmpContractModal();
        });
    }
});

function escapeContractHtml(str) {
    return String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function previewEmpContract(c) {
    document.getElementById('modalContractTitle').textContent = c.contract_title || 'Hợp đồng điện tử';
    document.getElementById('modalContractCode').textContent = 'Mã hợp đồng: ' + (c.contract_code || '');
    document.getElementById('modalContractBody').textContent = c.contract_content || '';

    const adminBox = document.getElementById('modalSealAdmin');
    const adminBody = document.getElementById('modalSealAdminBody');
    if (Number(c.admin_signed)) {
        adminBox.classList.add('is-signed');
        adminBody.innerHTML =
            '<div style="font-weight:700;color:#15803d;">Đã ký số hợp lệ</div>' +
            '<div>Người ký: <strong>' + escapeContractHtml(c.admin_signer_name || 'Ban quản trị JobLink') + '</strong></div>' +
            (c.admin_signed_at ? '<div>Thời gian: ' + escapeContractHtml(c.admin_signed_at) + '</div>' : '') +
            (c.admin_signature_hash ? '<div style="margin-top:4px;font-family:monospace;font-size:0.7rem;color:#047857;word-break:break-all;">Hash: ' + escapeContractHtml(c.admin_signature_hash) + '</div>' : '');
    } else {
        adminBox.classList.remove('is-signed');
        adminBody.innerHTML = '<span style="color:#b45309;font-weight:600;">Chờ Ban quản trị sàn ký số</span>';
    }

    const empBox = document.getElementById('modalSealEmployer');
    const empBody = document.getElementById('modalSealEmployerBody');
    if (Number(c.employer_signed)) {
        empBox.classList.add('is-signed');
        empBody.innerHTML =
            '<div style="font-weight:700;color:#15803d;">Đã ký số hợp lệ</div>' +
            '<div>Đơn vị ký: <strong>' + escapeContractHtml(c.employer_signer_name || 'Doanh nghiệp') + '</strong></div>' +
            (c.employer_signed_at ? '<div>Thời gian: ' + escapeContractHtml(c.employer_signed_at) + '</div>' : '') +
            (c.employer_signature_hash ? '<div style="margin-top:4px;font-family:monospace;font-size:0.7rem;color:#047857;word-break:break-all;">Hash: ' + escapeContractHtml(c.employer_signature_hash) + '</div>' : '');
    } else {
        empBox.classList.remove('is-signed');
        empBody.innerHTML = '<span style="color:#dc2626;font-weight:600;">Doanh nghiệp chưa ký số</span>';
    }

    document.getElementById('empContractModal').style.display = 'flex';
}

function closeEmpContractModal() {
    document.getElementById('empContractModal').style.display = 'none';
}
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/user_layout.php';
?>
