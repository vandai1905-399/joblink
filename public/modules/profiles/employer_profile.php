<?php
ob_start();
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
?>

<style>
.employer-profile-page {
    width: 100%;
    max-width: 100%;
    margin: 0 auto;
    padding-bottom: 2rem;
}
.employer-profile-page .form-row {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.85rem 1rem;
}
.employer-profile-page .form-control {
    width: 100%;
    min-width: 0;
    font-size: 0.87rem;
}
.employer-profile-page .form-label {
    line-height: 1.35;
    font-size: 0.82rem;
    margin-bottom: 0.3rem;
}
.employer-profile-page .form-group {
    margin-bottom: 0.75rem;
}
.employer-profile-title {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 0.9rem;
    flex-wrap: wrap;
}
.employer-profile-title h1 {
    margin: 0;
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--dark, #0f172a);
    line-height: 1.25;
}
.employer-profile-title p {
    margin: 0.2rem 0 0;
    color: var(--slate-500, #64748b);
    font-size: 0.88rem;
}
.employer-profile-summary {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0.7rem;
    margin-bottom: 0.95rem;
}
.employer-summary-item {
    min-width: 0;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #f8fafc;
    padding: 0.62rem 0.8rem;
}
.employer-summary-label {
    display: block;
    color: #64748b;
    font-size: 0.7rem;
    font-weight: 700;
    margin-bottom: 0.18rem;
    text-transform: uppercase;
    letter-spacing: 0.02em;
}
.employer-summary-value {
    display: block;
    color: #0f172a;
    font-size: 0.82rem;
    font-weight: 800;
    line-height: 1.35;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Khung thẻ có thanh tab ngang liền mạch */
.ep-tabbed-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    overflow: hidden;
}
.ep-tabs-nav {
    display: flex;
    align-items: stretch;
    gap: 0.15rem;
    padding: 0 0.75rem;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    overflow-x: auto;
    scrollbar-width: thin;
}
.ep-tab-btn {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 0.42rem;
    padding: 0.78rem 0.95rem;
    border: none;
    border-bottom: 2.5px solid transparent;
    background: transparent;
    color: #475569;
    font-size: 0.83rem;
    font-weight: 700;
    font-family: inherit;
    white-space: nowrap;
    cursor: pointer;
    transition: color 0.15s ease, background-color 0.15s ease, border-color 0.15s ease;
    flex-shrink: 0;
}
.ep-tab-btn:hover {
    color: #0f766e;
    background: rgba(240, 253, 250, 0.7);
}
.ep-tab-btn.is-active {
    color: #0f766e;
    background: #ffffff;
    border-bottom-color: #0d9488;
}
.ep-tab-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 20px;
    height: 19px;
    padding: 0 6px;
    border-radius: 999px;
    font-size: 0.7rem;
    font-weight: 800;
    background: #e2e8f0;
    color: #475569;
    transition: background-color 0.15s ease, color 0.15s ease;
}
.ep-tab-btn.is-active .ep-tab-count {
    background: #ccfbf1;
    color: #0f766e;
}
.ep-tab-panel {
    padding: 1.15rem 1.25rem;
}
.ep-tab-panel[hidden] {
    display: none !important;
}
.ep-identity-strip {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding-bottom: 0.95rem;
    margin-bottom: 0.95rem;
    border-bottom: 1px solid #f1f5f9;
    flex-wrap: wrap;
}
.ep-avatar-box {
    display: flex;
    align-items: center;
    gap: 0.85rem;
    flex-shrink: 0;
}
.ep-avatar-img {
    width: 68px;
    height: 68px;
    border-radius: 12px;
    object-fit: cover;
    border: 2px solid #0d9488;
    display: block;
    flex-shrink: 0;
}
.ep-panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
    margin-bottom: 0.95rem;
}
.ep-panel-title {
    margin: 0;
    font-size: 1rem;
    font-weight: 800;
    color: #0f172a;
    display: inline-flex;
    align-items: center;
    gap: 0.42rem;
}
.ep-panel-desc {
    margin: 0.18rem 0 0;
    font-size: 0.83rem;
    color: #64748b;
}
.ep-card-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    flex-wrap: wrap;
    padding: 0.85rem 1.25rem;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
}
.ep-card-footer.is-hidden {
    display: none;
}
.ep-footer-note {
    font-size: 0.8rem;
    color: #64748b;
}
.employer-profile-page .shift-card .form-row {
    grid-template-columns: minmax(150px, 1fr) minmax(220px, 1.2fr) minmax(180px, 1.3fr);
    gap: 0.75rem;
}
.employer-profile-page .shift-card .form-group {
    min-width: 0;
}
@media (max-width: 980px) {
    .employer-profile-summary {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .employer-profile-page .shift-card .form-row {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 760px) {
    .employer-profile-page .form-row {
        grid-template-columns: 1fr;
    }
    .employer-profile-summary {
        grid-template-columns: 1fr;
    }
    .ep-tabs-nav {
        padding: 0 0.4rem;
    }
    .ep-tab-btn {
        padding: 0.68rem 0.72rem;
        font-size: 0.79rem;
    }
    .ep-tab-panel {
        padding: 0.95rem;
    }
    .ep-card-footer {
        padding: 0.8rem 0.95rem;
    }
}
</style>

<div class="employer-profile-page">
    <div class="employer-profile-title">
        <div>
            <h1 style="margin: 0;">Hồ sơ doanh nghiệp</h1>
        </div>
    </div>

    <div class="employer-profile-summary">
        <div class="employer-summary-item">
            <span class="employer-summary-label">Trạng thái</span>
            <span class="employer-summary-value"><?= ($employer['verification_status'] ?? '') === 'verified' ? 'Đã xác minh GPKD' : 'Đang chờ duyệt GPKD' ?></span>
        </div>
        <div class="employer-summary-item">
            <span class="employer-summary-label">Mã số thuế / GPKD</span>
            <span class="employer-summary-value"><?= htmlspecialchars($employer['business_license_number'] ?? 'Chưa cập nhật') ?></span>
        </div>
        <div class="employer-summary-item">
            <span class="employer-summary-label">Liên hệ</span>
            <span class="employer-summary-value"><?= htmlspecialchars($employer['phone_number'] ?? 'Chưa có số điện thoại') ?></span>
        </div>
        <div class="employer-summary-item">
            <span class="employer-summary-label">Trụ sở chính</span>
            <span class="employer-summary-value" title="<?= htmlspecialchars($employer['address'] ?? '') ?>"><?= htmlspecialchars($employer['address'] ?? 'Chưa cập nhật') ?></span>
        </div>
    </div>

    <div class="ep-tabbed-card">
        <!-- THANH TAB NGANG -->
        <div class="ep-tabs-nav" role="tablist" aria-label="Danh mục hồ sơ doanh nghiệp">
            <button type="button" class="ep-tab-btn is-active" role="tab" aria-selected="true" aria-controls="employerLegalInfo" data-tab-target="info">
                <?= icon('accounts', '', 15) ?>
                <span>Thông tin doanh nghiệp</span>
            </button>
            <button type="button" class="ep-tab-btn" role="tab" aria-selected="false" aria-controls="employerMainAddress" data-tab-target="address">
                <?= icon('building', '', 15) ?>
                <span>Trụ sở chính</span>
            </button>
            <button type="button" class="ep-tab-btn" role="tab" aria-selected="false" aria-controls="employerBranches" data-tab-target="branches">
                <?= icon('location', '', 15) ?>
                <span>Cơ sở và chi nhánh</span>
                <span class="ep-tab-count" id="epTabBranchCount"><?= count($branches) ?></span>
            </button>
            <button type="button" class="ep-tab-btn" role="tab" aria-selected="false" aria-controls="work_shifts_section" data-tab-target="shifts">
                <?= icon('clock', '', 15) ?>
                <span>Ca làm việc mẫu</span>
                <span class="ep-tab-count" id="epTabShiftCount"><?= count($workShifts) ?></span>
            </button>
            <button type="button" class="ep-tab-btn" role="tab" aria-selected="false" aria-controls="employerHistoryPanel" data-tab-target="history">
                <?= icon('file_text', '', 15) ?>
                <span>Lịch sử thay đổi</span>
                <span class="ep-tab-count"><?= count($historyLogs ?? []) ?></span>
            </button>
        </div>

        <form action="<?= url('/employer/company-profile/update') ?>" method="POST" id="employerProfileForm" enctype="multipart/form-data" data-unsaved-bar="true">
            <!-- TAB 1: THÔNG TIN DOANH NGHIỆP -->
            <div class="ep-tab-panel" id="employerLegalInfo" role="tabpanel" data-tab-panel="info">
                <div class="ep-identity-strip">
                    <?php
                        $empAvatar = getAvatarUrl($employer['avatar_url'] ?? '', 'EMPLOYER');
                        $fallbackEmpAvatar = getAvatarUrl('', 'EMPLOYER');
                    ?>
                    <div class="ep-avatar-box">
                        <img id="employer_avatar_img" class="ep-avatar-img" src="<?= htmlspecialchars($empAvatar) ?>" alt="logo" onerror="this.src='<?= htmlspecialchars($fallbackEmpAvatar) ?>'">
                        <input type="file" name="avatar_file" id="employer_avatar_file" accept="image/png,image/jpeg,image/webp,image/jpg" style="display:none;" onchange="previewEmployerAvatar(this)">
                    </div>
                    <div style="min-width: 0; flex: 1;">
                        <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--dark); margin: 0;"><?= htmlspecialchars($employer['employer_name']) ?></h3>
                        <div style="display: flex; gap: 0.45rem; margin-top: 0.35rem; align-items: center; flex-wrap: wrap;">
                            <span class="badge <?= ($employer['verification_status'] ?? '') === 'verified' ? 'badge-success' : 'badge-warning' ?>">
                                <?= ($employer['verification_status'] ?? '') === 'verified' ? icon('check', '', 12) . ' <span>Đã xác minh GPKD</span>' : '<span>Đang chờ duyệt</span>' ?>
                            </span>
                            <span class="badge badge-warning"><?= icon('star_fill', '', 12) ?> <span><?= $employer['avg_rating'] ?? '5.0' ?> (<?= $employer['total_reviews'] ?? 0 ?> đánh giá)</span></span>
                            <button type="button" onclick="document.getElementById('employer_avatar_file').click()" class="btn btn-sm" style="font-size: 0.74rem; padding: 0.25rem 0.65rem; border-radius: 20px; background: #0d9488; color: #ffffff; border: 1px solid #0d9488; font-weight: 700; display: inline-flex; align-items: center; gap: 0.3rem;">
                                <?= icon('camera', '', 12) ?> <span>Đổi logo</span>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Tên doanh nghiệp / Cửa hàng *</label>
                        <input type="text" name="employer_name" value="<?= htmlspecialchars($employer['employer_name'] ?? '') ?>" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Loại hình doanh nghiệp</label>
                        <select name="employer_type" class="form-control">
                            <option value="enterprise" <?= ($employer['employer_type'] ?? '') === 'enterprise' ? 'selected' : '' ?>>Doanh nghiệp lớn (Enterprise)</option>
                            <option value="sme" <?= ($employer['employer_type'] ?? '') === 'sme' ? 'selected' : '' ?>>Doanh nghiệp vừa và nhỏ (SME)</option>
                            <option value="household" <?= ($employer['employer_type'] ?? '') === 'household' ? 'selected' : '' ?>>Hộ kinh doanh cá thể (Household)</option>
                            <option value="startup" <?= ($employer['employer_type'] ?? '') === 'startup' ? 'selected' : '' ?>>Khởi nghiệp (Startup)</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Người đại diện pháp luật</label>
                        <input type="text" name="representative_name" value="<?= htmlspecialchars($employer['representative_name'] ?? '') ?>" class="form-control" placeholder="Họ và tên người đại diện">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Số GPKD / Mã số thuế *</label>
                        <input type="text" name="business_license_number" value="<?= htmlspecialchars($employer['business_license_number'] ?? '') ?>" class="form-control" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Lĩnh vực hoạt động</label>
                        <input type="text" name="business_field" value="<?= htmlspecialchars($employer['business_field'] ?? '') ?>" class="form-control" placeholder="F&B, Bán lẻ, Sản xuất, CNTT...">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email liên hệ tuyển dụng</label>
                        <input type="email" name="contact_email" value="<?= htmlspecialchars($employer['contact_email'] ?? '') ?>" class="form-control">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Số điện thoại Hotline</label>
                        <input type="text" name="phone_number" value="<?= htmlspecialchars($employer['phone_number'] ?? '') ?>" class="form-control">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Website doanh nghiệp</label>
                        <input type="url" name="website_url" value="<?= htmlspecialchars($employer['website_url'] ?? '') ?>" class="form-control" placeholder="https://...">
                    </div>
                </div>
            </div>

            <!-- TAB 2: TRỤ SỞ CHÍNH -->
            <div class="ep-tab-panel" id="employerMainAddress" role="tabpanel" data-tab-panel="address" hidden>
                <div class="ep-panel-header">
                    <div>
                        <h3 class="ep-panel-title">
                            <?= icon('building', '', 16) ?>
                            <span>Địa chỉ trụ sở chính</span>
                            <span class="badge badge-primary" style="font-size: 0.72rem;">Trụ sở chính</span>
                        </h3>
                        <p class="ep-panel-desc">Địa chỉ mặc định hiển thị trên hồ sơ doanh nghiệp và bản đồ chỉ đường</p>
                    </div>
                    <?php
                        $mainMapUrl = !empty($employer['map_url']) ? $employer['map_url'] : (!empty($employer['address']) ? getGoogleMapsUrl($employer['address']) : '');
                    ?>
                    <?php if (!empty($mainMapUrl)): ?>
                        <a href="<?= htmlspecialchars($mainMapUrl) ?>" target="_blank" class="btn btn-outline btn-sm" style="background:#0d9488; font-size: 0.8rem; color: #ffffff; border-color: #0d9488; font-weight: 700; display: inline-flex; align-items: center; gap: 0.3rem;">
                            <?= icon('location', '', 13) ?> <span>Xem vị trí trên Google Maps</span>
                        </a>
                    <?php endif; ?>
                </div>

                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1rem 1.1rem;">
                    <div class="form-group" style="margin-bottom: 0.85rem;">
                        <label class="form-label">Địa chỉ trụ sở *</label>
                        <input type="text" name="address" id="main_address_input" value="<?= htmlspecialchars($employer['address'] ?? '') ?>" class="form-control" required placeholder="Số nhà, tên đường, phường/xã, quận/huyện, tỉnh/thành phố...">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label" style="color: #334155; font-weight: 600; display: flex; align-items: center; gap: 0.35rem;">
                            <?= icon('location', '', 14) ?> <span>Link chỉ đường / vị trí Google Maps</span>
                        </label>
                        <div style="display: flex; gap: 0.5rem; align-items: center;">
                            <input type="url" name="map_url" id="main_map_url_input" value="<?= htmlspecialchars($employer['map_url'] ?? '') ?>" class="form-control" placeholder="Dán link chia sẻ vị trí: https://maps.app.goo.gl/... hoặc https://maps.google.com/...">
                            <a href="https://www.google.com/maps" target="_blank" class="btn btn-outline btn-sm" style="white-space: nowrap; padding: 0.55rem 0.85rem; font-size: 0.8rem; font-weight: 700; color: #ffffff; border-color: #0d9488; background: #0d9488; display: inline-flex; align-items: center; gap: 0.3rem;" title="Mở Google Maps để tìm vị trí và copy link">
                                <?= icon('search', '', 13) ?> <span>Mở Google Maps</span>
                            </a>
                        </div>
                        <small style="color: #64748b; font-size: 0.78rem; margin-top: 0.4rem; display: flex; align-items: center; gap: 0.35rem;">
                            <?= icon('lightbulb', '', 13) ?> <em>Mở Google Maps &gt; Chọn vị trí công ty &gt; <strong>Chia sẻ (Share)</strong> &gt; <strong>Sao chép đường liên kết</strong> và dán vào ô trên.</em>
                        </small>
                    </div>
                </div>
            </div>

            <!-- TAB 3: CƠ SỞ VÀ CHI NHÁNH KHÁC -->
            <div class="ep-tab-panel" id="employerBranches" role="tabpanel" data-tab-panel="branches" hidden>
                <div class="ep-panel-header">
                    <div>
                        <h3 class="ep-panel-title">
                            <?= icon('location', '', 16) ?>
                            <span>Danh sách cơ sở / chi nhánh khác</span>
                        </h3>
                        <p class="ep-panel-desc">Lưu các địa điểm làm việc, cơ sở hoặc chi nhánh của doanh nghiệp kèm link Google Maps</p>
                    </div>
                    <button type="button" id="btnAddBranch" class="btn btn-outline btn-sm" style="border-color: #0d9488; color: #0d9488; font-weight: 700;">
                        + Thêm cơ sở mới
                    </button>
                </div>

                <div id="branchesContainer" style="display: flex; flex-direction: column; gap: 0.9rem;">
                    <?php if (empty($branches)): ?>
                        <div id="noBranchAlert" style="text-align: center; padding: 1.5rem; background: #fafafa; border: 1px dashed #cbd5e1; border-radius: 8px; color: var(--slate-500); font-size: 0.88rem;">
                            Chưa có cơ sở chi nhánh phụ nào. Bấm nút <strong>"+ Thêm cơ sở mới"</strong> để thêm địa điểm làm việc cho người lao động.
                        </div>
                    <?php else: ?>
                        <?php foreach ($branches as $idx => $b): ?>
                            <div class="branch-card" style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 10px; padding: 1rem 1.1rem; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                                    <span style="font-weight: 700; color: #0f172a; font-size: 0.92rem; display: flex; align-items: center; gap: 0.35rem;">
                                        <?= icon('location', '', 14) ?> <span>Cơ sở / Chi nhánh #<?= $idx + 1 ?></span>
                                    </span>
                                    <button type="button" class="btn-remove-branch" style="background: #dc2626; color: #ffffff; border: 1px solid #dc2626; padding: 0.22rem 0.6rem; border-radius: 6px; font-size: 0.78rem; cursor: pointer; font-weight: 600;">
                                        Xóa
                                    </button>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">Tên cơ sở / Chi nhánh *</label>
                                        <input type="text" name="branches[<?= $idx ?>][name]" value="<?= htmlspecialchars($b['name'] ?? '') ?>" class="form-control" placeholder="VD: Cơ sở 2 - Thuận An" required>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Hotline / SĐT cơ sở</label>
                                        <input type="text" name="branches[<?= $idx ?>][phone]" value="<?= htmlspecialchars($b['phone'] ?? '') ?>" class="form-control" placeholder="VD: 0274 3888 999">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Địa chỉ chi tiết *</label>
                                    <input type="text" name="branches[<?= $idx ?>][address]" value="<?= htmlspecialchars($b['address'] ?? '') ?>" class="form-control branch-address" placeholder="Địa chỉ cơ sở này..." required>
                                </div>
                                <div class="form-group" style="margin-bottom: 0;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
                                        <label class="form-label" style="color: #334155; font-weight: 600; margin-bottom: 0;">Link chia sẻ vị trí Google Maps</label>
                                        <?php if (!empty($b['map_url'])): ?>
                                            <a href="<?= htmlspecialchars($b['map_url']) ?>" target="_blank" style="font-size: 0.78rem; color: #0d9488; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.25rem;">
                                                <?= icon('location', '', 12) ?> <span>Xem vị trí</span>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                    <div style="display: flex; gap: 0.5rem; align-items: center;">
                                        <input type="url" name="branches[<?= $idx ?>][map_url]" value="<?= htmlspecialchars($b['map_url'] ?? '') ?>" class="form-control" placeholder="https://maps.app.goo.gl/... hoặc https://maps.google.com/...">
                                        <a href="https://www.google.com/maps" target="_blank" class="btn btn-outline btn-sm" style="white-space: nowrap; padding: 0.5rem 0.75rem; font-size: 0.78rem; color: #ffffff; border-color: #0d9488; background: #0d9488; display: inline-flex; align-items: center; gap: 0.25rem;" title="Mở Google Maps để lấy link">
                                            <?= icon('search', '', 12) ?> <span>Lấy link</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- TAB 4: CA LÀM VIỆC MẪU -->
            <div class="ep-tab-panel" id="work_shifts_section" role="tabpanel" data-tab-panel="shifts" hidden>
                <div class="ep-panel-header">
                    <div>
                        <h3 class="ep-panel-title">
                            <?= icon('clock', '', 16) ?>
                            <span>Hệ thống ca làm việc mẫu</span>
                        </h3>
                        <p class="ep-panel-desc">Cài đặt sẵn các ca làm mẫu để chọn nhanh khi đăng tin tuyển dụng</p>
                    </div>
                    <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                        <button type="button" id="btnInitDefaultShifts" class="btn btn-outline btn-sm" style="border-color: #6366f1; color: #4338ca; background: #eef2ff; font-weight: 600;">
                            <?= icon('zap', '', 12) ?> <span>Tạo mẫu ca chuẩn</span>
                        </button>
                        <button type="button" id="btnAddShift" class="btn btn-outline btn-sm" style="border-color: #0d9488; color: #0d9488; font-weight: 700;">
                            + Thêm ca làm mới
                        </button>
                    </div>
                </div>

                <div id="shiftsContainer" style="display: flex; flex-direction: column; gap: 0.8rem;">
                    <?php if (empty($workShifts)): ?>
                        <div id="noShiftAlert" style="text-align: center; padding: 1.5rem; background: #fafafa; border: 1px dashed #cbd5e1; border-radius: 8px; color: var(--slate-500); font-size: 0.88rem;">
                            Chưa có ca làm việc mẫu nào. Bấm <strong>"+ Thêm ca làm mới"</strong> hoặc <strong>"Tạo mẫu ca chuẩn"</strong> để thiết lập nhanh.
                        </div>
                    <?php else: ?>
                        <?php foreach ($workShifts as $sIdx => $s): ?>
                            <div class="shift-card" style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 10px; padding: 0.95rem 1.1rem; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.6rem;">
                                    <span style="font-weight: 700; color: #0f172a; font-size: 0.9rem; display: flex; align-items: center; gap: 0.35rem;">
                                        <?= icon('clock', '', 14) ?> <span>Ca làm việc #<?= $sIdx + 1 ?></span>
                                    </span>
                                    <button type="button" class="btn-remove-shift" style="background: #dc2626; color: #ffffff; border: 1px solid #dc2626; padding: 0.2rem 0.55rem; border-radius: 6px; font-size: 0.76rem; cursor: pointer; font-weight: 600;">
                                        Xóa
                                    </button>
                                </div>
                                <div class="form-row" style="margin-bottom: 0;">
                                    <div class="form-group" style="margin-bottom: 0.25rem; flex: 1;">
                                        <label class="form-label">Tên ca làm *</label>
                                        <input type="text" name="work_shifts[<?= $sIdx ?>][name]" value="<?= htmlspecialchars($s['name'] ?? '') ?>" class="form-control" placeholder="VD: Ca sáng / Hành chính" required>
                                    </div>
                                    <?php $sHours = parseJobShiftHours($s['time'] ?? ''); ?>
                                    <div class="form-group" style="margin-bottom: 0.25rem; flex: 1.2;">
                                        <label class="form-label">Khung giờ (Bắt đầu - Kết thúc) *</label>
                                        <div style="display: grid; grid-template-columns: 1fr auto 1fr; gap: 0.4rem; align-items: center;">
                                            <input type="time" name="work_shifts[<?= $sIdx ?>][start_time]" value="<?= htmlspecialchars($sHours['start']) ?>" class="form-control" required style="font-weight: 700; text-align: center; padding: 0.35rem 0.25rem; background: #fff; cursor: pointer;">
                                            <span style="font-size: 0.78rem; color: #64748b; font-weight: 700;">-</span>
                                            <input type="time" name="work_shifts[<?= $sIdx ?>][end_time]" value="<?= htmlspecialchars($sHours['end']) ?>" class="form-control" required style="font-weight: 700; text-align: center; padding: 0.35rem 0.25rem; background: #fff; cursor: pointer;">
                                        </div>
                                    </div>
                                    <div class="form-group" style="margin-bottom: 0.25rem; flex: 1.3;">
                                        <label class="form-label">Ghi chú / Chế độ ca</label>
                                        <input type="text" name="work_shifts[<?= $sIdx ?>][description]" value="<?= htmlspecialchars($s['description'] ?? '') ?>" class="form-control" placeholder="VD: Nghỉ trưa 1 tiếng, bao cơm trưa">
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="ep-card-footer" id="epFormFooter">
                <span class="ep-footer-note">Thay đổi trên tất cả các tab thông tin, trụ sở, chi nhánh và ca làm việc sẽ được lưu cùng lúc.</span>
                <button type="submit" class="btn btn-primary" style="padding: 0.6rem 1.5rem; font-size: 0.9rem; font-weight: 700;">
                    Lưu thay đổi
                </button>
            </div>
        </form>

        <!-- TAB 5: LỊCH SỬ THAY ĐỔI -->
        <div class="ep-tab-panel" id="employerHistoryPanel" role="tabpanel" data-tab-panel="history" hidden>
            <div class="ep-panel-header">
                <div>
                    <h3 class="ep-panel-title">
                        <?= icon('clock', '', 16) ?>
                        <span>Lịch sử thay đổi thông tin doanh nghiệp</span>
                    </h3>
                    <p class="ep-panel-desc">Nhật ký ghi nhận mọi thay đổi thông tin công ty (doanh nghiệp cập nhật hoặc Quản trị viên điều chỉnh)</p>
                </div>
                <span class="badge badge-outline" style="font-size: 0.75rem; font-weight: 600;">Lưu vết tự động</span>
            </div>
            <?= class_exists('ProfileHistoryService') ? ProfileHistoryService::renderHistoryTableHtml($historyLogs ?? [], 'Chưa có lịch sử thay đổi thông tin doanh nghiệp nào.') : '' ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // === 1. CHUYỂN ĐỔI TAB NGANG HỒ SƠ DOANH NGHIỆP ===
    const tabBtns = document.querySelectorAll('.ep-tab-btn[data-tab-target]');
    const tabPanels = document.querySelectorAll('.ep-tab-panel[data-tab-panel]');
    const formFooter = document.getElementById('epFormFooter');
    const profileForm = document.getElementById('employerProfileForm');
    const branchCountBadge = document.getElementById('epTabBranchCount');
    const shiftCountBadge = document.getElementById('epTabShiftCount');

    const hashToTab = {
        '#employerLegalInfo': 'info',
        '#employerMainAddress': 'address',
        '#employerBranches': 'branches',
        '#work_shifts_section': 'shifts',
        '#employerHistoryPanel': 'history',
        '#employerHistory': 'history'
    };

    function activateProfileTab(tabKey, persist = true) {
        let matched = false;
        tabBtns.forEach(btn => {
            const isTarget = btn.getAttribute('data-tab-target') === tabKey;
            btn.classList.toggle('is-active', isTarget);
            btn.setAttribute('aria-selected', isTarget ? 'true' : 'false');
            if (isTarget) matched = true;
        });
        if (!matched) tabKey = 'info';

        tabPanels.forEach(panel => {
            const isTarget = panel.getAttribute('data-tab-panel') === tabKey;
            panel.hidden = !isTarget;
        });

        if (formFooter) {
            formFooter.classList.toggle('is-hidden', tabKey === 'history');
        }

        if (persist) {
            try { sessionStorage.setItem('ep_active_tab', tabKey); } catch (e) {}
        }
    }

    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            activateProfileTab(this.getAttribute('data-tab-target'), true);
        });
    });

    // Khôi phục tab theo hash URL (VD: #work_shifts_section) hoặc tab đang xem trước khi lưu
    function syncTabFromHashOrStorage() {
        const hash = window.location.hash;
        if (hash && hashToTab[hash]) {
            activateProfileTab(hashToTab[hash], true);
            return;
        }
        try {
            const savedTab = sessionStorage.getItem('ep_active_tab');
            if (savedTab) {
                activateProfileTab(savedTab, false);
                return;
            }
        } catch (e) {}
        activateProfileTab('info', false);
    }

    syncTabFromHashOrStorage();
    window.addEventListener('hashchange', syncTabFromHashOrStorage);

    // Nếu có trường required bị trống ở tab đang ẩn, tự động mở đúng tab đó để trình duyệt báo lỗi rõ ràng
    if (profileForm) {
        profileForm.addEventListener('invalid', function(e) {
            const panel = e.target && e.target.closest('.ep-tab-panel[data-tab-panel]');
            if (panel && panel.hidden) {
                activateProfileTab(panel.getAttribute('data-tab-panel'), true);
            }
        }, true);
    }

    // === 2. QUẢN LÝ CƠ SỞ & CHI NHÁNH ===
    const container = document.getElementById('branchesContainer');
    const btnAdd = document.getElementById('btnAddBranch');

    function syncBranchBadge() {
        if (branchCountBadge && container) {
            branchCountBadge.textContent = container.querySelectorAll('.branch-card').length;
        }
    }

    function checkEmptyAlert() {
        const cards = container.querySelectorAll('.branch-card');
        if (cards.length === 0) {
            if (!document.getElementById('noBranchAlert')) {
                const alertDiv = document.createElement('div');
                alertDiv.id = 'noBranchAlert';
                alertDiv.style.cssText = 'text-align: center; padding: 1.5rem; background: #fafafa; border: 1px dashed #cbd5e1; border-radius: 8px; color: var(--slate-500); font-size: 0.88rem;';
                alertDiv.innerHTML = 'Chưa có cơ sở chi nhánh phụ nào. Bấm nút <strong>"+ Thêm cơ sở mới"</strong> để thêm địa điểm làm việc cho người lao động.';
                container.appendChild(alertDiv);
            }
        } else {
            const alertElem = document.getElementById('noBranchAlert');
            if (alertElem) alertElem.remove();
        }
        syncBranchBadge();
    }

    btnAdd.addEventListener('click', function() {
        const alertElem = document.getElementById('noBranchAlert');
        if (alertElem) alertElem.remove();

        const index = Date.now();
        const displayIndex = container.querySelectorAll('.branch-card').length + 1;

        const card = document.createElement('div');
        card.className = 'branch-card';
        card.style.cssText = 'background: #ffffff; border: 1px solid #cbd5e1; border-radius: 10px; padding: 1rem 1.1rem; box-shadow: 0 2px 6px rgba(0,0,0,0.03); animation: fadeIn 0.3s ease;';
        card.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                <span style="font-weight: 700; color: #0f172a; font-size: 0.92rem; display: flex; align-items: center; gap: 0.35rem;">
                    <?= icon('location', '', 14) ?> <span>Cơ sở / Chi nhánh mới #${displayIndex}</span>
                </span>
                <button type="button" class="btn-remove-branch" style="background: #dc2626; color: #ffffff; border: 1px solid #dc2626; padding: 0.22rem 0.6rem; border-radius: 6px; font-size: 0.78rem; cursor: pointer; font-weight: 600;">
                    Xóa
                </button>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Tên cơ sở / Chi nhánh *</label>
                    <input type="text" name="branches[${index}][name]" class="form-control" placeholder="VD: Cơ sở 2 - Thuận An" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Hotline / SĐT cơ sở</label>
                    <input type="text" name="branches[${index}][phone]" class="form-control" placeholder="VD: 0274 3888 999">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Địa chỉ chi tiết *</label>
                <input type="text" name="branches[${index}][address]" class="form-control branch-address" placeholder="Địa chỉ cơ sở này..." required>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
                    <label class="form-label" style="color: #334155; font-weight: 600; margin-bottom: 0;">Link chia sẻ vị trí Google Maps</label>
                </div>
                <div style="display: flex; gap: 0.5rem; align-items: center;">
                    <input type="url" name="branches[${index}][map_url]" class="form-control" placeholder="https://maps.app.goo.gl/... hoặc https://maps.google.com/...">
                    <a href="https://www.google.com/maps" target="_blank" class="btn btn-outline btn-sm" style="white-space: nowrap; padding: 0.5rem 0.75rem; font-size: 0.78rem; color: #ffffff; border-color: #0d9488; background: #0d9488; display: inline-flex; align-items: center; gap: 0.25rem;" title="Mở Google Maps để lấy link">
                        <?= icon('search', '', 12) ?> <span>Lấy link</span>
                    </a>
                </div>
            </div>
        `;

        container.appendChild(card);
        syncBranchBadge();
        card.querySelector('input[type="text"]').focus();
    });

    container.addEventListener('click', function(e) {
        const btnRemove = e.target.closest('.btn-remove-branch');
        if (btnRemove) {
            const card = btnRemove.closest('.branch-card');
            if (card) {
                card.remove();
                checkEmptyAlert();
            }
        }
    });

    // === 3. CẤU HÌNH CA LÀM VIỆC MẪU (WORK SHIFTS) ===
    const shiftsContainer = document.getElementById('shiftsContainer');
    const btnAddShift = document.getElementById('btnAddShift');
    const btnInitDefaultShifts = document.getElementById('btnInitDefaultShifts');

    function syncShiftBadge() {
        if (shiftCountBadge && shiftsContainer) {
            shiftCountBadge.textContent = shiftsContainer.querySelectorAll('.shift-card').length;
        }
    }

    function checkEmptyShiftsAlert() {
        if (!shiftsContainer) return;
        const cards = shiftsContainer.querySelectorAll('.shift-card');
        if (cards.length === 0) {
            if (!document.getElementById('noShiftAlert')) {
                const alertDiv = document.createElement('div');
                alertDiv.id = 'noShiftAlert';
                alertDiv.style.cssText = 'text-align: center; padding: 1.5rem; background: #fafafa; border: 1px dashed #cbd5e1; border-radius: 8px; color: var(--slate-500); font-size: 0.88rem;';
                alertDiv.innerHTML = 'Chưa có ca làm việc mẫu nào. Bấm <strong>"+ Thêm ca làm mới"</strong> hoặc <strong>"Tạo mẫu ca chuẩn"</strong> để thiết lập nhanh.';
                shiftsContainer.appendChild(alertDiv);
            }
        } else {
            const alertElem = document.getElementById('noShiftAlert');
            if (alertElem) alertElem.remove();
        }
        syncShiftBadge();
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function parseShiftTime(timeStr) {
        let start = '08:00';
        let end = '17:00';
        if (!timeStr) return { start, end };
        const matches = [...timeStr.matchAll(/(\d{1,2})(?:[h:H:](\d{1,2})?)?/g)];
        if (matches.length > 0 && matches[0][1]) {
            const h = String(matches[0][1]).padStart(2, '0');
            const m = matches[0][2] ? String(matches[0][2]).padStart(2, '0') : '00';
            start = `${h}:${m}`;
        }
        if (matches.length > 1 && matches[1][1]) {
            const h = String(matches[1][1]).padStart(2, '0');
            const m = matches[1][2] ? String(matches[1][2]).padStart(2, '0') : '00';
            end = `${h}:${m}`;
        }
        return { start, end };
    }

    function createShiftCard(name = '', time = '', desc = '') {
        const alertElem = document.getElementById('noShiftAlert');
        if (alertElem) alertElem.remove();

        const index = Date.now() + Math.floor(Math.random() * 1000);
        const displayIndex = shiftsContainer.querySelectorAll('.shift-card').length + 1;
        const parsed = parseShiftTime(time);

        const card = document.createElement('div');
        card.className = 'shift-card';
        card.style.cssText = 'background: #ffffff; border: 1px solid #cbd5e1; border-radius: 10px; padding: 0.95rem 1.1rem; box-shadow: 0 2px 6px rgba(0,0,0,0.03); animation: fadeIn 0.3s ease;';
        card.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.6rem;">
                <span style="font-weight: 700; color: #0f172a; font-size: 0.9rem; display: flex; align-items: center; gap: 0.35rem;">
                    <?= icon('clock', '', 14) ?> <span>Ca làm việc #${displayIndex}</span>
                </span>
                <button type="button" class="btn-remove-shift" style="background: #dc2626; color: #ffffff; border: 1px solid #dc2626; padding: 0.2rem 0.55rem; border-radius: 6px; font-size: 0.76rem; cursor: pointer; font-weight: 600;">
                    Xóa
                </button>
            </div>
            <div class="form-row" style="margin-bottom: 0;">
                <div class="form-group" style="margin-bottom: 0.25rem; flex: 1;">
                    <label class="form-label">Tên ca làm *</label>
                    <input type="text" name="work_shifts[${index}][name]" value="${escapeHtml(name)}" class="form-control" placeholder="VD: Ca sáng / Hành chính" required>
                </div>
                <div class="form-group" style="margin-bottom: 0.25rem; flex: 1.2;">
                    <label class="form-label">Khung giờ (Bắt đầu - Kết thúc) *</label>
                    <div style="display: grid; grid-template-columns: 1fr auto 1fr; gap: 0.4rem; align-items: center;">
                        <input type="time" name="work_shifts[${index}][start_time]" value="${parsed.start}" class="form-control" required style="font-weight: 700; text-align: center; padding: 0.35rem 0.25rem; background: #fff; cursor: pointer;">
                        <span style="font-size: 0.78rem; color: #64748b; font-weight: 700;">-</span>
                        <input type="time" name="work_shifts[${index}][end_time]" value="${parsed.end}" class="form-control" required style="font-weight: 700; text-align: center; padding: 0.35rem 0.25rem; background: #fff; cursor: pointer;">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 0.25rem; flex: 1.3;">
                    <label class="form-label">Ghi chú / Chế độ ca</label>
                    <input type="text" name="work_shifts[${index}][description]" value="${escapeHtml(desc)}" class="form-control" placeholder="VD: Nghỉ trưa 1 tiếng, bao cơm trưa">
                </div>
            </div>
        `;

        shiftsContainer.appendChild(card);
        syncShiftBadge();
        return card;
    }

    if (btnAddShift) {
        btnAddShift.addEventListener('click', function() {
            const card = createShiftCard();
            const firstInput = card.querySelector('input[type="text"]');
            if (firstInput) firstInput.focus();
        });
    }

    if (shiftsContainer) {
        shiftsContainer.addEventListener('click', function(e) {
            const btnRemove = e.target.closest('.btn-remove-shift');
            if (btnRemove) {
                const card = btnRemove.closest('.shift-card');
                if (card) {
                    card.remove();
                    checkEmptyShiftsAlert();
                }
            }
        });
    }

    if (btnInitDefaultShifts) {
        btnInitDefaultShifts.addEventListener('click', function() {
            const defaultPresets = [
                { name: 'Giờ hành chính', time: '8h00 - 17h00', desc: 'Nghỉ trưa 1 tiếng, Thứ 2 - Thứ 6' },
                { name: 'Ca sáng', time: '6h00 - 14h00', desc: 'Bao cơm giữa ca' },
                { name: 'Ca chiều', time: '14h00 - 22h00', desc: 'Phụ cấp ca chiều' },
                { name: 'Ca tối / Bán thời gian', time: '18h00 - 22h00', desc: 'Phù hợp sinh viên làm thêm' },
                { name: 'Ca đêm', time: '22h00 - 6h00', desc: 'Phụ cấp làm đêm 30%' }
            ];

            const existingCards = shiftsContainer.querySelectorAll('.shift-card');
            if (existingCards.length > 0) {
                if (!confirm('Bạn đã có ca làm việc trong danh sách. Bạn có muốn thêm các ca mẫu chuẩn phổ biến vào tiếp theo không?')) {
                    return;
                }
            }

            defaultPresets.forEach(preset => {
                createShiftCard(preset.name, preset.time, preset.desc);
            });
        });
    }

    if (profileForm) {
        profileForm.addEventListener('unsaved:reset', function() {
            syncBranchBadge();
            syncShiftBadge();
        });
    }

    // Đồng bộ tức thì logo và tên doanh nghiệp lên thanh sidebar của Dashboard mẹ (khi chạy trong iframe)
    if (window.parent && window.parent !== window) {
        try {
            window.parent.postMessage({
                action: 'syncUserHeader',
                avatarUrl: <?= json_encode($empAvatar) ?>,
                displayName: <?= json_encode($employer['employer_name'] ?? '') ?>
            }, '*');
        } catch (err) {}
    }
});

function previewEmployerAvatar(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('employer_avatar_img');
            if (preview) preview.src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/user_layout.php';
?>
