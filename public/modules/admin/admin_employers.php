<?php
ob_start();
$employerTypeLabels = [
    'enterprise' => 'Doanh nghiệp lớn',
    'sme'        => 'Doanh nghiệp SME',
    'household'  => 'Hộ kinh doanh',
    'startup'    => 'Khởi nghiệp',
];
?>

<div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
    <div>
        <h1 style="font-size: 1.6rem; font-weight: 800; color: var(--dark);">
            <?= icon('certificate', 'text-primary', 24) ?> Xác minh chữ ký số và thẩm định pháp lý doanh nghiệp
        </h1>
        <p style="color: var(--slate-500); font-size: 0.95rem; margin-top: 0.25rem;">
            Bảo mật thông tin pháp lý doanh nghiệp. Chỉ quản trị viên cấp cao có quyền truy cập và ký hợp đồng điện tử.
        </p>
    </div>
    <div style="display: flex; gap: 0.5rem;">
        <a href="<?= url('/admin/contracts') ?>" class="btn btn-primary btn-sm workspace-nav-link" data-title="Hợp đồng điện tử sàn" style="display: inline-flex; align-items: center; gap: 0.4rem;">
            <?= icon('file_signature', '', 16) ?> <span>Quản lý hợp đồng điện tử (<?= count($employers) ?>)</span>
        </a>
    </div>
</div>

<!-- THỐNG KÊ NHANH -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.75rem;">
    <div class="card" style="padding: 1.2rem; border-left: 4px solid #10b981;">
        <div style="font-size: 0.85rem; color: #64748b; font-weight: 600;">Đã xác thực chữ ký số</div>
        <div style="font-size: 1.8rem; font-weight: 800; color: #10b981; margin-top: 0.25rem;">
            <?= count(array_filter($employers, fn($e) => ($e['digital_signature_status'] ?? '') === 'verified')) ?>
        </div>
        <div style="font-size: 0.75rem; color: #059669;">Được cấp huy hiệu và ưu tiên Top 1</div>
    </div>
    <div class="card" style="padding: 1.2rem; border-left: 4px solid #f59e0b;">
        <div style="font-size: 0.85rem; color: #64748b; font-weight: 600;">Chờ duyệt GPKD / Chữ ký số</div>
        <div style="font-size: 1.8rem; font-weight: 800; color: #f59e0b; margin-top: 0.25rem;">
            <?= count(array_filter($employers, fn($e) => ($e['verification_status'] ?? '') === 'pending')) ?>
        </div>
        <div style="font-size: 0.75rem; color: #d97706;">Cần BQT thẩm định pháp lý</div>
    </div>
    <div class="card" style="padding: 1.2rem; border-left: 4px solid #6366f1;">
        <div style="font-size: 0.85rem; color: #64748b; font-weight: 600;">Tổng doanh nghiệp trên sàn</div>
        <div style="font-size: 1.8rem; font-weight: 800; color: #6366f1; margin-top: 0.25rem;">
            <?= count($employers) ?>
        </div>
        <div style="font-size: 0.75rem; color: #4f46e5;">Đã khởi tạo tài khoản</div>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="white-space: nowrap;">Mã DN</th>
                    <th>Doanh nghiệp</th>
                    <th>Thông tin bảo mật (Chỉ Admin)</th>
                    <th style="white-space: nowrap;">Chứng thư số (CA)</th>
                    <th style="white-space: nowrap;">Trạng thái pháp lý</th>
                    <th style="text-align: right; white-space: nowrap;">Thao tác quản trị</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($employers as $emp):
                    $isPending = ($emp['verification_status'] ?? '') === 'pending';
                    $rawType = $emp['employer_type'] ?? '';
                    $typeLabel = $employerTypeLabels[$rawType] ?? ($rawType !== '' ? $rawType : 'Doanh nghiệp');
                ?>
                    <tr style="<?= $isPending ? 'background: #fffbeb;' : '' ?>">
                        <td style="white-space: nowrap;"><strong><?= formatId('employer', $emp['employer_id']) ?></strong></td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 0.75rem;">
                                <a href="<?= url('/employers/' . $emp['employer_id']) ?>" class="workspace-nav-link" data-title="DN: <?= htmlspecialchars($emp['employer_name']) ?>" title="Xem trang doanh nghiệp <?= htmlspecialchars($emp['employer_name']) ?>" style="display: block; flex-shrink: 0; text-decoration: none;">
                                    <img src="<?= htmlspecialchars(getAvatarUrl($emp['avatar_url'] ?? '', 'EMPLOYER')) ?>" alt="logo" style="width: 38px; height: 38px; border-radius: 8px; object-fit: cover; border: 1px solid #e2e8f0; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.08)'" onmouseout="this.style.transform='scale(1)'" onerror="this.onerror=null; this.src='<?= getAvatarUrl('', 'EMPLOYER') ?>';">
                                </a>
                                <div>
                                    <a href="<?= url('/employers/' . $emp['employer_id']) ?>" class="workspace-nav-link" data-title="DN: <?= htmlspecialchars($emp['employer_name']) ?>" title="Bấm mở tab xem trang doanh nghiệp: <?= htmlspecialchars($emp['employer_name']) ?>" style="color: #0f172a; font-size: 0.95rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;" onmouseover="this.style.color='var(--primary)'; this.style.textDecoration='underline';" onmouseout="this.style.color='#0f172a'; this.style.textDecoration='none';">
                                        <span><?= htmlspecialchars($emp['employer_name']) ?></span>
                                    </a>
                                    <div style="font-size: 0.78rem; color: #64748b; margin-top: 0.1rem; display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                                        <span><?= htmlspecialchars($typeLabel) ?> &bull; <?= htmlspecialchars($emp['representative_name'] ?? 'Chưa cập nhật') ?></span>
                                        <a href="<?= url('/employers/' . $emp['employer_id']) ?>" class="workspace-nav-link" data-title="DN: <?= htmlspecialchars($emp['employer_name']) ?>" style="color: var(--primary); font-size: 0.74rem; font-weight: 600; text-decoration: none;" onmouseover="this.style.textDecoration='underline';" onmouseout="this.style.textDecoration='none';">Xem hồ sơ</a>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div style="font-size: 0.82rem; line-height: 1.5;">
                                <div><strong>MST/GPKD:</strong> <code style="background: #f1f5f9; padding: 2px 5px; border-radius: 4px;"><?= htmlspecialchars($emp['business_license_number'] ?? 'Chưa nộp') ?></code></div>
                                <div><strong>Email:</strong> <?= htmlspecialchars($emp['contact_email'] ?? '—') ?></div>
                                <div><strong>Hotline:</strong> <?= htmlspecialchars($emp['phone_number'] ?? '—') ?></div>
                            </div>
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
            </tbody>
        </table>
    </div>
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
