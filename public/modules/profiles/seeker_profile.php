<?php
$extraCss = ['css/jobs/ai_matching.css'];
$extraJs = ['js/jobs/ai_recommendation.js'];
ob_start();

$sessionUser = $_SESSION['user'] ?? [];
$seekerName = $seeker['full_name'] ?? ($sessionUser['display_name'] ?? ($sessionUser['username'] ?? 'Người lao động'));
$seekerId = $seeker['seeker_id'] ?? ($sessionUser['account_id'] ?? 1);
$seekerEmail = $seeker['email'] ?? ($sessionUser['email'] ?? '');
$seekerPhone = $seeker['phone_number'] ?? (preg_match('/^[0-9]{9,12}$/', $sessionUser['username'] ?? '') ? $sessionUser['username'] : '');

// Giải mã minh chứng kỹ năng và lịch sử làm việc
$skillProofs = [];
if (!empty($seeker['skill_proofs'])) {
    $decoded = json_decode($seeker['skill_proofs'], true);
    if (is_array($decoded)) {
        $skillProofs = $decoded;
    }
}

$workHistory = [];
if (!empty($seeker['work_history'])) {
    $decoded = json_decode($seeker['work_history'], true);
    if (is_array($decoded)) {
        $workHistory = $decoded;
    }
}

// Tính tuổi từ ngày sinh
$age = null;
if (!empty($seeker['date_of_birth'])) {
    try {
        $birthDate = new DateTime($seeker['date_of_birth']);
        $today = new DateTime();
        $age = $today->diff($birthDate)->y;
    } catch (Exception $e) {
        $age = null;
    }
}

$trustScore = intval($seeker['trust_score'] ?? 100);
$scoreColor = $trustScore >= 80 ? '#10b981' : ($trustScore >= 60 ? '#f59e0b' : '#ef4444');
$scoreLevel = $trustScore >= 80 ? 'Rất uy tín (Xuất sắc)' : ($trustScore >= 60 ? 'Mức trung bình' : 'Cảnh báo Vi phạm');
$isSigned = ($seeker['agreement_signed'] ?? 0) == 1;

// Avatar chính thức: giải quyết qua getAvatarUrl để tạo đường dẫn tuyệt đối chính xác
$seekerAvatar = getAvatarUrl($seeker['avatar_url'] ?? '', 'JOB_SEEKER', $seeker['gender'] ?? '');
$fallbackAvatar = getAvatarUrl('', 'JOB_SEEKER', $seeker['gender'] ?? '');
$selectedWorkTypes = parsePreferredEmploymentTypes($seeker['preferred_employment_type'] ?? 'full_time');
if (empty($selectedWorkTypes)) {
    $selectedWorkTypes = ['full_time'];
}
$workTypeOptions = [
    'full_time' => 'Toàn thời gian (Full-time)',
    'part_time' => 'Bán thời gian (Part-time)',
    'temporary' => 'Thời vụ / Xoay ca linh hoạt'
];
?>

<style>
.profile-widescreen-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 370px;
    gap: 1.5rem;
    align-items: start;
}
.profile-form-row-4 {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 1rem;
}
.profile-form-row-3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 1rem;
    align-items: start;
}
.work-type-checklist {
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
    padding: 0.4rem;
    background: #ffffff;
    border: 1px solid var(--slate-200);
    border-radius: var(--radius-sm);
}
.work-type-option {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    padding: 0.45rem 0.65rem;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    background: #f8fafc;
    color: #334155;
    font-size: 0.85rem;
    font-weight: 600;
    line-height: 1.3;
    cursor: pointer;
    user-select: none;
    transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}
.work-type-option:hover {
    background: #f1f5f9;
    border-color: #cbd5e1;
}
.work-type-option input[type="checkbox"] {
    width: 15px;
    height: 15px;
    margin: 0;
    accent-color: #0d9488;
    cursor: pointer;
    flex-shrink: 0;
}
.work-type-option:has(input:checked) {
    background: #f0fdfa;
    border-color: #0d9488;
    color: #0f766e;
    font-weight: 700;
}
.profile-form-row-2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
}
.profile-form-row-pref {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.35fr);
    gap: 1rem;
    align-items: start;
}
.location-pair-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.65rem;
}
.address-split-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr) minmax(0, 1fr);
    gap: 0.65rem;
}
.sub-field-label {
    display: block;
    font-size: 0.76rem;
    font-weight: 600;
    color: #64748b;
    margin-bottom: 0.3rem;
}
.location-hint {
    font-size: 0.78rem;
    color: #64748b;
    margin-top: 0.35rem;
    line-height: 1.4;
}
.card.ss-has-open,
.card.ss-has-open:hover {
    transform: none !important;
}
.ss-native-hidden {
    position: absolute !important;
    width: 1px !important;
    height: 1px !important;
    opacity: 0 !important;
    pointer-events: none !important;
    margin: 0 !important;
    padding: 0 !important;
    overflow: hidden !important;
}
.ss-wrapper {
    position: relative;
    width: 100%;
}
.ss-control {
    position: relative;
    display: flex;
    align-items: center;
    width: 100%;
}
.ss-input.form-control {
    box-sizing: border-box;
    width: 100%;
    padding: 0.65rem 2.3rem 0.65rem 0.9rem;
    border: 1px solid var(--slate-200, #e2e8f0);
    border-radius: var(--radius-sm, 8px);
    font-size: 0.92rem;
    font-family: inherit;
    line-height: 1.35;
    color: #0f172a;
    background: #ffffff;
    cursor: pointer;
    transition: border-color 0.15s ease, box-shadow 0.15s ease, padding-left 0.15s ease, background-color 0.15s ease;
    text-overflow: ellipsis;
}
.ss-input.form-control:hover {
    border-color: #cbd5e1;
}
.ss-input.form-control.is-placeholder {
    color: #64748b;
}
.ss-wrapper.is-open .ss-input.form-control {
    cursor: text;
    border-color: var(--primary, #0d9488);
    box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.15);
    padding-left: 2.15rem;
    padding-right: 3.6rem;
    color: #0f172a;
}
.ss-wrapper.is-open .ss-input.form-control::placeholder {
    color: #94a3b8;
    font-weight: 400;
}
.ss-search-icon {
    position: absolute;
    left: 0.72rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--primary, #0d9488);
    display: none;
    align-items: center;
    justify-content: center;
    pointer-events: none;
}
.ss-wrapper.is-open .ss-search-icon {
    display: inline-flex;
}
.ss-actions {
    position: absolute;
    right: 0.45rem;
    top: 50%;
    transform: translateY(-50%);
    display: inline-flex;
    align-items: center;
    gap: 0.15rem;
}
.ss-clear-btn,
.ss-chevron-btn {
    border: none;
    background: transparent;
    padding: 0.2rem;
    width: 24px;
    height: 24px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #64748b;
    cursor: pointer;
    transition: background-color 0.15s ease, color 0.15s ease, transform 0.18s ease;
}
.ss-clear-btn {
    display: none;
    font-size: 1rem;
    line-height: 1;
    font-weight: 700;
}
.ss-clear-btn.is-visible {
    display: inline-flex;
}
.ss-clear-btn:hover,
.ss-chevron-btn:hover {
    background: #f1f5f9;
    color: #0f172a;
}
.ss-wrapper.is-open .ss-chevron-btn {
    color: var(--primary, #0d9488);
    transform: rotate(180deg);
}
.ss-dropdown {
    position: fixed;
    z-index: 9999;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    box-shadow: 0 14px 32px -6px rgba(15, 23, 42, 0.16), 0 4px 12px -2px rgba(15, 23, 42, 0.07);
    display: none;
    flex-direction: column;
    overflow: hidden;
}
.ss-dropdown.is-open {
    display: flex;
}
.ss-status {
    padding: 0.4rem 0.75rem;
    font-size: 0.75rem;
    font-weight: 600;
    color: #64748b;
    background: #f8fafc;
    border-bottom: 1px solid #f1f5f9;
    display: none;
    align-items: center;
    justify-content: space-between;
}
.ss-status.is-visible {
    display: flex;
}
.ss-list {
    position: relative;
    overflow-y: auto;
    overscroll-behavior: contain;
    padding: 0.35rem;
    margin: 0;
    list-style: none;
    max-height: 260px;
    scrollbar-width: thin;
    scrollbar-color: #cbd5e1 #f8fafc;
}
.ss-list::-webkit-scrollbar {
    width: 6px;
}
.ss-list::-webkit-scrollbar-track {
    background: #f8fafc;
    border-radius: 999px;
}
.ss-list::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 999px;
}
.ss-list::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
.ss-option {
    padding: 0.54rem 0.72rem;
    font-size: 0.88rem;
    line-height: 1.35;
    color: #334155;
    border-radius: 7px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    transition: background-color 0.12s ease, color 0.12s ease;
    user-select: none;
}
.ss-option.is-placeholder-opt {
    color: #64748b;
}
.ss-option:hover,
.ss-option.is-active {
    background: #f1f5f9;
    color: #0f172a;
}
.ss-option.is-selected {
    background: var(--primary-light, #f0fdfa);
    color: var(--primary-hover, #0f766e);
    font-weight: 700;
}
.ss-option.is-selected:hover,
.ss-option.is-selected.is-active {
    background: #ccfbf1;
    color: var(--primary-dark, #115e59);
}
.ss-check-icon {
    color: var(--primary, #0d9488);
    flex-shrink: 0;
    display: inline-flex;
    align-items: center;
}
.ss-match {
    color: var(--primary-hover, #0f766e);
    background: rgba(13, 148, 136, 0.14);
    font-weight: 800;
    border-radius: 3px;
    padding: 0 1px;
}
.ss-empty {
    padding: 1.1rem 0.85rem;
    text-align: center;
    font-size: 0.85rem;
    color: #64748b;
}
#ai-profile-optimizer-result [style*="grid-template-columns: 1fr 1fr"] {
    grid-template-columns: 1fr !important;
}
@media (max-width: 1200px) {
    .profile-widescreen-grid {
        grid-template-columns: minmax(0, 1fr) 340px;
        gap: 1.25rem;
    }
    .profile-form-row-4 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 992px) {
    .profile-widescreen-grid {
        grid-template-columns: 1fr;
    }
    .profile-sidebar-column {
        display: contents !important;
    }
    .profile-sidebar-column > #ai-profile-optimizer-result {
        order: -1;
    }
    .profile-form-row-3 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .profile-form-row-pref,
    .address-split-grid {
        grid-template-columns: 1fr;
    }
}
@media (max-width: 640px) {
    .profile-form-row-4,
    .profile-form-row-3,
    .profile-form-row-2,
    .location-pair-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div style="width: 100%; max-width: 100%; margin: 0 auto; padding-bottom: 2.5rem;">
    <!-- TIÊU ĐỀ TRANG và NÚT AI TỐI ƯU -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <h1 style="font-size: 1.65rem; font-weight: 800; color: var(--dark); margin: 0;">Hồ sơ năng lực và tối ưu AI đề xuất</h1>
        </div>
    </div>

    <?php if (!empty($_SESSION['flash_msg'])): ?>
        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 0.75rem 1rem; border-radius: 8px; margin-bottom: 1.25rem; font-weight: 600; display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem;">
            <?= icon('check', '', 16) ?> <?= htmlspecialchars($_SESSION['flash_msg']) ?>
        </div>
        <?php unset($_SESSION['flash_msg']); ?>
    <?php endif; ?>

    <form action="<?= url('/seeker/profile/update') ?>" method="POST" id="seekerProfileForm" enctype="multipart/form-data" data-unsaved-bar="true">
        <div class="profile-widescreen-grid">

            <!-- ========================================================================= -->
            <!-- CỘT TRÁI (CHÍNH): BIỂU MẪU HỒ sơ CHI TIẾT (~68% MÀN HÌNH)                  -->
            <!-- ========================================================================= -->
            <div class="profile-main-column" style="display: flex; flex-direction: column; gap: 1.5rem; min-width: 0;">

                <!-- THẺ AVATAR và DANH TÍNH TỔNG QUAN -->
                <div class="card" style="box-shadow: 0 4px 16px rgba(0,0,0,0.04); border-radius: 14px; padding: 1.25rem 1.5rem;">
                    <div style="display: flex; gap: 1.5rem; align-items: center; flex-wrap: wrap;">
                        <div style="position: relative; flex-shrink: 0; text-align: center;">
                            <img id="seeker_avatar_img"
                                 src="<?= htmlspecialchars($seekerAvatar) ?>"
                                 alt="avatar"
                                 style="width: 88px; height: 88px; border-radius: 50%; object-fit: cover; border: 3px solid #0d9488; box-shadow: 0 4px 10px rgba(0,0,0,0.08); display: block;"
                                 onerror="this.src='<?= htmlspecialchars($fallbackAvatar) ?>'">
                            <input type="file" name="avatar_file" id="seeker_avatar_file" accept="image/png,image/jpeg,image/webp,image/jpg" style="display:none;" onchange="previewSeekerAvatar(this)">
                            <button type="button" onclick="document.getElementById('seeker_avatar_file').click()" class="btn btn-sm" style="margin-top: 0.5rem; font-size: 0.75rem; padding: 0.3rem 0.6rem; border-radius: 20px; background: #0d9488; color: #ffffff; border: 1px solid #0d9488; font-weight: 700; display: inline-flex; align-items: center; gap: 0.3rem;">
                                <?= icon('camera', '', 12) ?> <span>Đổi ảnh</span>
                            </button>
                        </div>
                        <div style="flex: 1; min-width: 240px;">
                            <h3 style="font-size: 1.35rem; font-weight: 800; display: flex; align-items: center; gap: 0.5rem; color: #0f172a; margin-bottom: 0.35rem; flex-wrap: wrap;">
                                <span><?= htmlspecialchars($seekerName) ?></span>
                                <span class="badge badge-primary" style="font-size: 0.75rem;">Mã NLĐ: <?= formatId('seeker', $seekerId) ?></span>
                            </h3>
                            <div style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap; font-size: 0.85rem; color: var(--slate-600);">
                                <span><?= icon('star_fill', '', 14) ?> <strong><?= $seeker['avg_rating'] ?? '5.0' ?></strong> (<?= $seeker['total_reviews'] ?? 0 ?> đánh giá ca làm)</span>
                                <span>•</span>
                                <span><?= icon('mail', '', 14) ?> <?= htmlspecialchars($seekerEmail) ?></span>
                                <span>•</span>
                                <span><?= icon('phone', '', 14) ?> <?= htmlspecialchars($seekerPhone) ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PHẦN 1: THÔNG TIN CÁ NHÂN và LIÊN LẠC -->
                <div class="card" style="box-shadow: 0 4px 16px rgba(0,0,0,0.04); border-radius: 14px; border-left: 4px solid var(--primary); padding: 1.5rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.65rem;">
                        <h4 style="font-size: 1.15rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.45rem;">
                            <span style="background: #e0f2fe; color: #0284c7; width: 26px; height: 26px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 0.85rem; font-weight: 800;">1</span>
                            <span>Thông tin cá nhân và liên lạc</span>
                        </h4>
                        <?php if ($age): ?>
                            <span class="badge badge-primary" style="font-size: 0.8rem; font-weight: 700;">Tuổi: <?= $age ?> tuổi</span>
                        <?php endif; ?>
                    </div>

                    <!-- Hàng 1: Họ tên, Ngày sinh, Giới tính, SĐT -->
                    <div class="profile-form-row-4">
                        <div class="form-group">
                            <label class="form-label">Họ và Tên *</label>
                            <input type="text" name="full_name" value="<?= htmlspecialchars($seekerName) ?>" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Ngày sinh</label>
                            <input type="date" name="date_of_birth" value="<?= htmlspecialchars($seeker['date_of_birth'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Giới tính</label>
                            <select name="gender" class="form-control">
                                <option value="Nam" <?= ($seeker['gender'] ?? '') === 'Nam' ? 'selected' : '' ?>>Nam</option>
                                <option value="Nữ" <?= ($seeker['gender'] ?? '') === 'Nữ' ? 'selected' : '' ?>>Nữ</option>
                                <option value="Khác" <?= (!isset($seeker['gender']) || $seeker['gender'] === 'Khác') ? 'selected' : '' ?>>Khác</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Số điện thoại / Zalo *</label>
                            <input type="text" name="phone_number" value="<?= htmlspecialchars($seekerPhone) ?>" class="form-control" required>
                        </div>
                    </div>

                    <!-- Hàng 1.5: Email và CCCD -->
                    <div class="profile-form-row-2" style="margin-top: 0.25rem;">
                        <div class="form-group">
                            <label class="form-label">Địa chỉ email tài khoản *</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($seekerEmail) ?>" class="form-control" required placeholder="name@example.com">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Số CCCD / mã định danh công dân</label>
                            <input type="text" name="id_card_number" value="<?= htmlspecialchars($seeker['id_card_number'] ?? '') ?>" class="form-control" placeholder="12 chữ số CCCD...">
                        </div>
                    </div>

                    <!-- Hàng 2: Trình độ học vấn, Vị trí mong muốn, Mức lương kỳ vọng -->
                    <div class="profile-form-row-3" style="margin-top: 0.25rem;">
                        <div class="form-group">
                            <label class="form-label">Trình độ học vấn cao nhất</label>
                            <select name="education_level" class="form-control">
                                <option value="">-- Chọn trình độ --</option>
                                <option value="Đại học" <?= ($seeker['education_level'] ?? '') === 'Đại học' ? 'selected' : '' ?>>Đại học</option>
                                <option value="Cao đẳng" <?= ($seeker['education_level'] ?? '') === 'Cao đẳng' ? 'selected' : '' ?>>Cao đẳng</option>
                                <option value="Trung cấp" <?= ($seeker['education_level'] ?? '') === 'Trung cấp' ? 'selected' : '' ?>>Trung cấp / Nghề</option>
                                <option value="THPT" <?= ($seeker['education_level'] ?? '') === 'THPT' ? 'selected' : '' ?>>Tốt nghiệp THPT</option>
                                <option value="Sau đại học" <?= ($seeker['education_level'] ?? '') === 'Sau đại học' ? 'selected' : '' ?>>Sau đại học (Thạc sĩ, TS)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Vị trí / Chức danh mong muốn</label>
                            <input type="text" name="desired_position" value="<?= htmlspecialchars($seeker['desired_position'] ?? '') ?>" placeholder="Ví dụ: Kế toán kho, Barista, Bán hàng..." class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Mức lương kỳ vọng (VNĐ/tháng)</label>
                            <div style="position: relative; display: flex; align-items: center;">
                                <input type="text" inputmode="numeric" id="expected_salary_input" name="expected_salary"
                                       value="<?= !empty($seeker['expected_salary']) ? number_format((float)$seeker['expected_salary'], 0, ',', '.') : '' ?>"
                                       placeholder="Ví dụ: 8.000.000" class="form-control"
                                       style="padding-right: 3.5rem; font-weight: 700; color: #0f172a;"
                                       oninput="formatExpectedSalary(this)">
                                <span style="position: absolute; right: 0.75rem; font-size: 0.82rem; font-weight: 700; color: #0d9488; pointer-events: none;">VNĐ</span>
                            </div>
                        </div>
                    </div>

                    <!-- Hàng 3: Hình thức làm việc và Khu vực ưu tiên -->
                    <div class="profile-form-row-pref" style="margin-top: 0.25rem;">
                        <div class="form-group">
                            <label class="form-label">Hình thức làm việc ưu tiên</label>
                            <div class="work-type-checklist" id="workTypeChecklist" role="group" aria-label="Hình thức làm việc ưu tiên">
                                <?php foreach ($workTypeOptions as $typeValue => $typeLabel):
                                    $isChecked = in_array($typeValue, $selectedWorkTypes, true);
                                ?>
                                    <label class="work-type-option">
                                        <input type="checkbox"
                                               name="preferred_employment_type[]"
                                               value="<?= htmlspecialchars($typeValue) ?>"
                                               <?= $isChecked ? 'checked' : '' ?>>
                                        <span><?= htmlspecialchars($typeLabel) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Khu vực làm việc ưu tiên</label>
                            <input type="hidden" name="preferred_location" id="preferred_location_hidden" value="<?= htmlspecialchars($seeker['preferred_location'] ?? '') ?>">
                            <div class="location-pair-grid">
                                <div>
                                    <label class="sub-field-label" for="pref_province_select">Tỉnh / Thành phố</label>
                                    <select id="pref_province_select" class="form-control">
                                        <option value="">-- Chọn Tỉnh / Thành phố --</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="sub-field-label" for="pref_ward_select">Phường / Xã (tùy chọn)</label>
                                    <select id="pref_ward_select" class="form-control">
                                        <option value="">Toàn bộ khu vực trong tỉnh</option>
                                    </select>
                                </div>
                            </div>
                            <div class="location-hint" id="pref_location_hint">
                                Không chọn Phường / Xã sẽ mặc định ưu tiên toàn bộ khu vực trong tỉnh đã chọn.
                            </div>
                        </div>
                    </div>

                    <!-- Hàng 4: Địa chỉ thường trú và nơi ở hiện tại -->
                    <div class="form-group" style="margin-top: 0.25rem;">
                        <label class="form-label">Địa chỉ thường trú và nơi ở hiện tại</label>
                        <input type="hidden" name="address" id="address_hidden" value="<?= htmlspecialchars($seeker['address'] ?? '') ?>">
                        <div class="address-split-grid">
                            <div>
                                <label class="sub-field-label" for="addr_street_input">Số nhà, tên đường / hẻm</label>
                                <input type="text" id="addr_street_input" class="form-control" placeholder="VD: Số 45 Đường Phú Lợi, Hẻm 12...">
                            </div>
                            <div>
                                <label class="sub-field-label" for="addr_province_select">Tỉnh / Thành phố</label>
                                <select id="addr_province_select" class="form-control">
                                    <option value="">-- Chọn Tỉnh / Thành phố --</option>
                                </select>
                            </div>
                            <div>
                                <label class="sub-field-label" for="addr_ward_select">Phường / Xã</label>
                                <select id="addr_ward_select" class="form-control">
                                    <option value="">-- Chọn Phường / Xã --</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Hàng 4: Giới thiệu bản thân -->
                    <div class="form-group" style="margin-bottom: 0; margin-top: 0.25rem;">
                        <label class="form-label">Giới thiệu bản thân và Mục tiêu nghề nghiệp</label>
                        <textarea name="bio" rows="2" class="form-control" placeholder="Tóm tắt ngắn về bản thân, kinh nghiệm nổi bật và mục tiêu phát triển công việc..."><?= htmlspecialchars($seeker['bio'] ?? '') ?></textarea>
                    </div>
                </div>

                <!-- PHẦN 2: CÁC KỸ NĂNG KÈM MINH CHỨNG NĂNG LỰC -->
                <div class="card" style="box-shadow: 0 4px 16px rgba(0,0,0,0.04); border-radius: 14px; border-left: 4px solid #0284c7; padding: 1.5rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.65rem; flex-wrap: wrap; gap: 0.5rem;">
                        <h4 style="font-size: 1.15rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.45rem;">
                            <span style="background: #e0f2fe; color: #0284c7; width: 26px; height: 26px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 0.85rem; font-weight: 800;">2</span>
                            <span>Kỹ năng chuyên môn và minh chứng kèm theo</span>
                        </h4>
                        <span style="font-size: 0.8rem; color: #0284c7; font-weight: 600; display: inline-flex; align-items: center; gap: 0.25rem;"><?= icon('sparkle', '', 12) ?> AI dùng trường này để so khớp tuyển dụng</span>
                    </div>

                    <div class="profile-form-row-3">
                        <div class="form-group" style="grid-column: span 2;">
                            <label class="form-label">Kỹ năng chuyên môn và năng khiếu (phân cách bởi dấu phẩy) *</label>
                            <input type="text" id="seeker_skills_input" name="skills" value="<?= htmlspecialchars($seeker['skills'] ?? '') ?>" placeholder="Ví dụ: Tư vấn sản phẩm, Bán hàng, Tiếng Anh giao tiếp..." class="form-control">
                            <div style="font-size: 0.8rem; color: #64748b; margin-top: 0.35rem; display: flex; flex-wrap: wrap; gap: 0.35rem; align-items: center;">
                                <span>Gợi ý:</span>
                                <span class="badge badge-slate" style="cursor: pointer;" onclick="addSkillToInput('Tin học văn phòng')">+ Tin học văn phòng</span>
                                <span class="badge badge-slate" style="cursor: pointer;" onclick="addSkillToInput('Giao tiếp tốt')">+ Giao tiếp tốt</span>
                                <span class="badge badge-slate" style="cursor: pointer;" onclick="addSkillToInput('Làm việc nhóm')">+ Làm việc nhóm</span>
                                <span class="badge badge-slate" style="cursor: pointer;" onclick="addSkillToInput('Tiếng Anh')">+ Tiếng Anh</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Số năm kinh nghiệm làm việc</label>
                            <select name="experience_years" class="form-control">
                                <option value="0" <?= intval($seeker['experience_years'] ?? 0) === 0 ? 'selected' : '' ?>>Chưa có kinh nghiệm / Mới tốt nghiệp</option>
                                <option value="1" <?= intval($seeker['experience_years'] ?? 0) === 1 ? 'selected' : '' ?>>Dưới 1 năm kinh nghiệm</option>
                                <option value="2" <?= intval($seeker['experience_years'] ?? 0) === 2 ? 'selected' : '' ?>>1 - 2 năm kinh nghiệm</option>
                                <option value="3" <?= intval($seeker['experience_years'] ?? 0) === 3 ? 'selected' : '' ?>>3 - 5 năm kinh nghiệm</option>
                                <option value="5" <?= intval($seeker['experience_years'] ?? 0) >= 5 ? 'selected' : '' ?>>Trên 5 năm kinh nghiệm</option>
                            </select>
                        </div>
                    </div>

                    <!-- MINH CHỨNG KỸ NĂNG và CHỨNG CHỈ (REPEATER) -->
                    <div style="margin-top: 1rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1.15rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.85rem; flex-wrap: wrap; gap: 0.5rem;">
                            <label class="form-label" style="font-weight: 800; color: #0f172a; margin: 0; font-size: 0.92rem; display: flex; align-items: center; gap: 0.35rem;">
                                <?= icon('file_text', '', 14) ?> Danh sách minh chứng kỹ năng và chứng chỉ nghề nghiệp (nếu có):
                            </label>
                            <button type="button" onclick="addProofRow()" style="font-size: 0.78rem; font-weight: 700; color: #ffffff; border: 1px solid #0284c7; background: #0284c7; padding: 0.35rem 0.75rem; border-radius: 7px; cursor: pointer; font-family: inherit;">
                                + Thêm minh chứng
                            </button>
                        </div>

                        <div id="skillProofsContainer" style="display: flex; flex-direction: column; gap: 0.75rem;">
                            <?php if (!empty($skillProofs)): ?>
                                <?php foreach ($skillProofs as $idx => $proof): ?>
                                    <div class="proof-row" style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.75rem; display: grid; grid-template-columns: 2fr 1.5fr 1fr 2fr auto; gap: 0.5rem; align-items: center;">
                                        <div>
                                            <label style="font-size: 0.72rem; color: #64748b; font-weight: 700;">Tên chứng chỉ / kỹ năng *</label>
                                            <input type="text" name="proof_name[]" value="<?= htmlspecialchars($proof['name'] ?? '') ?>" class="form-control" style="font-size: 0.82rem; padding: 0.35rem 0.5rem;" placeholder="VD: Chứng chỉ B2...">
                                        </div>
                                        <div>
                                            <label style="font-size: 0.72rem; color: #64748b; font-weight: 700;">Cấp bởi (trường/tổ chức)</label>
                                            <input type="text" name="proof_issuer[]" value="<?= htmlspecialchars($proof['issuer'] ?? '') ?>" class="form-control" style="font-size: 0.82rem; padding: 0.35rem 0.5rem;" placeholder="VD: Cambridge...">
                                        </div>
                                        <div>
                                            <label style="font-size: 0.72rem; color: #64748b; font-weight: 700;">Năm cấp</label>
                                            <input type="text" name="proof_year[]" value="<?= htmlspecialchars($proof['year'] ?? '') ?>" class="form-control" style="font-size: 0.82rem; padding: 0.35rem 0.5rem;" placeholder="2023">
                                        </div>
                                        <div>
                                            <label style="font-size: 0.72rem; color: #64748b; font-weight: 700;">Link minh chứng / bằng cấp</label>
                                            <input type="text" name="proof_link[]" value="<?= htmlspecialchars($proof['link'] ?? '') ?>" class="form-control" style="font-size: 0.82rem; padding: 0.35rem 0.5rem;" placeholder="https://drive.google...">
                                        </div>
                                        <div style="align-self: flex-end;">
                                            <button type="button" onclick="this.closest('.proof-row').remove()" title="Xóa minh chứng" style="width: 30px; height: 30px; border-radius: 7px; border: 1px solid #fecaca; background: #fef2f2; color: #dc2626; font-size: 1rem; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; line-height: 1;">&times;</button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div id="noProofNotice" style="text-align: center; padding: 0.85rem; color: #64748b; font-size: 0.82rem; font-style: italic;">
                                    Chưa có minh chứng nào được thêm. Bấm "+ Thêm minh chứng" ở trên để bổ sung bằng cấp/chứng chỉ.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- PHẦN 4: LỊCH SỬ LÀM VIỆC và KINH NGHIỆM THỰC TẾ -->
                <div class="card" style="box-shadow: 0 4px 16px rgba(0,0,0,0.04); border-radius: 14px; border-left: 4px solid #8b5cf6; padding: 1.5rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.65rem; flex-wrap: wrap; gap: 0.5rem;">
                        <h4 style="font-size: 1.15rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.45rem;">
                            <span style="background: #ede9fe; color: #7c3aed; width: 26px; height: 26px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 0.85rem; font-weight: 800;">4</span>
                            <span>Lịch sử làm việc và kinh nghiệm thực tế</span>
                        </h4>
                        <button type="button" onclick="addWorkRow()" style="font-size: 0.78rem; font-weight: 700; color: #ffffff; border: 1px solid #7c3aed; background: #7c3aed; padding: 0.35rem 0.75rem; border-radius: 7px; cursor: pointer; font-family: inherit;">
                            + Thêm lịch sử làm việc
                        </button>
                    </div>
                    <p style="font-size: 0.82rem; color: #64748b; margin: 0 0 1rem 0;">
                        Khai báo các doanh nghiệp, cơ sở đã từng công tác, vị trí đảm nhiệm và thời gian làm việc để AI chấm điểm độ tin cậy cao hơn.
                    </p>

                    <div id="workHistoryContainer" style="display: flex; flex-direction: column; gap: 1rem;">
                        <?php if (!empty($workHistory)): ?>
                            <?php foreach ($workHistory as $wIdx => $work): ?>
                                <div class="work-row" style="background: #faf5ff; border: 1px solid #e9d5ff; border-radius: 10px; padding: 1rem 1.05rem; position: relative;">
                                    <button type="button" onclick="this.closest('.work-row').remove()" title="Xóa mục lịch sử" style="position: absolute; right: 10px; top: 10px; width: 26px; height: 26px; border-radius: 6px; border: 1px solid #fecaca; background: #fef2f2; color: #dc2626; font-size: 1rem; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; line-height: 1;">&times;</button>

                                    <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.75rem; margin-bottom: 0.75rem; padding-right: 2rem;">
                                        <div>
                                            <label style="font-size: 0.78rem; font-weight: 700; color: #4c1d95;">Tên công ty / doanh nghiệp *</label>
                                            <input type="text" name="work_company[]" value="<?= htmlspecialchars($work['company_name'] ?? '') ?>" class="form-control" style="font-size: 0.85rem; padding: 0.4rem 0.6rem;" placeholder="VD: Công ty TNHH ABC..." required>
                                        </div>
                                        <div>
                                            <label style="font-size: 0.78rem; font-weight: 700; color: #4c1d95;">Vị trí / chức danh</label>
                                            <input type="text" name="work_position[]" value="<?= htmlspecialchars($work['position'] ?? '') ?>" class="form-control" style="font-size: 0.85rem; padding: 0.4rem 0.6rem;" placeholder="VD: Nhân viên kho, Barista...">
                                        </div>
                                        <div>
                                            <label style="font-size: 0.78rem; font-weight: 700; color: #4c1d95;">Từ ngày (bắt đầu)</label>
                                            <input type="date" name="work_start[]" value="<?= htmlspecialchars($work['start_date'] ?? '') ?>" class="form-control" style="font-size: 0.85rem; padding: 0.4rem 0.6rem;">
                                        </div>
                                        <div>
                                            <label style="font-size: 0.78rem; font-weight: 700; color: #4c1d95;">Đến ngày (kết thúc)</label>
                                            <input type="date" name="work_end[]" value="<?= htmlspecialchars($work['end_date'] ?? '') ?>" class="form-control" style="font-size: 0.85rem; padding: 0.4rem 0.6rem;">
                                        </div>
                                    </div>

                                    <div>
                                        <label style="font-size: 0.78rem; font-weight: 700; color: #4c1d95;">Mô tả công việc và thành tích chính</label>
                                        <textarea name="work_desc[]" rows="2" class="form-control" style="font-size: 0.85rem; padding: 0.4rem 0.6rem;" placeholder="Mô tả tóm tắt nhiệm vụ chính, kinh nghiệm tích lũy..."><?= htmlspecialchars($work['description'] ?? '') ?></textarea>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div id="noWorkNotice" style="text-align: center; padding: 1.25rem; color: #64748b; font-size: 0.85rem; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px;">
                                Bạn chưa thêm lịch sử làm việc nào. Bấm <strong>"+ Thêm lịch sử làm việc"</strong> để giới thiệu kinh nghiệm của bạn cho nhà tuyển dụng!
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- THANH NÚT LƯU CUỐI PHẦN FORM CHÍNH -->
                <div class="card" style="box-shadow: 0 4px 16px rgba(0,0,0,0.04); border-radius: 14px; padding: 1.25rem 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                    <span style="font-size: 0.85rem; color: #64748b;">
                        <?= icon('shield_check', '', 14) ?> Dữ liệu hồ sơ được mã hóa và tự động đồng bộ cùng hệ thống so khớp việc làm AI.
                    </span>
                    <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2.25rem; font-weight: 800; font-size: 0.95rem; border-radius: 8px;">
                        Lưu thay đổi và Cập nhật hồ sơ
                    </button>
                </div>

                <!-- LỊCH SỬ THAY ĐỔI THÔNG TIN HỒ sơ (AUDIT TRAIL) - MẶC ĐỊNH THU GỌN -->
                <div class="card" style="box-shadow: 0 4px 16px rgba(0,0,0,0.04); border-radius: 14px; padding: 1.15rem 1.4rem; transition: all 0.2s ease; border: 1px solid #e2e8f0;">
                    <div id="profileHistoryHeader" style="display: flex; justify-content: space-between; align-items: center; cursor: pointer; user-select: none; gap: 0.75rem;" onclick="toggleProfileHistory()">
                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                            <div style="width: 38px; height: 38px; border-radius: 10px; background: #f0fdfa; border: 1px solid #ccfbf1; color: #0d9488; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <?= icon('clock', '', 20) ?>
                            </div>
                            <div>
                                <h3 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                                    <span>Lịch sử thay đổi thông tin hồ sơ</span>
                                    <span class="badge badge-primary" style="font-size: 0.75rem; padding: 0.15rem 0.55rem; border-radius: 20px; font-weight: 700;">
                                        <?= count($historyLogs ?? []) ?>
                                    </span>
                                </h3>
                                <p style="font-size: 0.82rem; color: #64748b; margin: 0.2rem 0 0 0;">
                                    Nhật ký ghi nhận mọi thay đổi thông tin (bạn tự chỉnh sửa hoặc do Quản trị viên cập nhật).
                                </p>
                            </div>
                        </div>

                        <div style="display: flex; align-items: center; gap: 0.6rem; flex-shrink: 0;">
                            <span class="badge badge-outline" style="font-size: 0.74rem; font-weight: 600;">Lưu vết tự động</span>
                            <span style="pointer-events: none; font-size: 0.8rem; font-weight: 700; padding: 0.35rem 0.78rem; border-radius: 999px; color: #0f766e; border: 1px solid #99f6e4; background: #f0fdfa; display: inline-flex; align-items: center; gap: 0.35rem; white-space: nowrap;">
                                <span id="toggleHistoryText">Mở rộng xem</span>
                                <svg id="toggleHistoryChevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="transition: transform 0.25s ease;">
                                    <polyline points="6 9 12 15 18 9"></polyline>
                                </svg>
                            </span>
                        </div>
                    </div>

                    <!-- NỘI DUNG BẢNG LỊCH SỬ (MẶC ĐỊNH THU GỌN, CHỈ HIỆN KHI BẤM MỞ) -->
                    <div id="profileHistoryContent" style="display: none; margin-top: 1.15rem; border-top: 1px dashed #e2e8f0; padding-top: 1rem;">
                        <?= class_exists('ProfileHistoryService') ? ProfileHistoryService::renderHistoryTableHtml($historyLogs ?? [], 'Chưa có lịch sử thay đổi thông tin hồ sơ nào.') : '' ?>
                    </div>
                </div>

                <script>
                function toggleProfileHistory() {
                    const content = document.getElementById('profileHistoryContent');
                    const text = document.getElementById('toggleHistoryText');
                    const chevron = document.getElementById('toggleHistoryChevron');
                    if (!content) return;

                    const isHidden = content.style.display === 'none';
                    if (isHidden) {
                        content.style.display = 'block';
                        if (text) text.innerText = 'Thu gọn lại';
                        if (chevron) chevron.style.transform = 'rotate(180deg)';
                    } else {
                        content.style.display = 'none';
                        if (text) text.innerText = 'Mở rộng xem';
                        if (chevron) chevron.style.transform = 'rotate(0deg)';
                    }
                }
                </script>

            </div>

            <!-- ========================================================================= -->
            <!-- CỘT PHẢI (SIDEBAR): TỐI ƯU AI và ĐIỂM UY TÍN (~32% MÀN HÌNH, STICKY)        -->
            <!-- ========================================================================= -->
            <div class="profile-sidebar-column" style="display: flex; flex-direction: column; gap: 1.5rem; position: sticky; top: 1rem;">

                <!-- KHỐI KẾT QUẢ PHÂN TÍCH AI (TỰ ĐỘNG CẬP NHẬT HOẶC QUA NÚT BẤM) -->
                <div id="ai-profile-optimizer-result" style="<?= !empty($profileAdvice) ? '' : 'display: none;' ?>">
                    <?php if (!empty($profileAdvice)): ?>
                        <div class="card" style="background: linear-gradient(135deg, #f0fdfa 0%, #f0f9ff 100%); border: 1px solid #99f6e4; border-radius: 14px; padding: 1.25rem; box-shadow: 0 4px 14px rgba(13,148,136,0.06);">
                            <div style="margin-bottom: 0.85rem; border-bottom: 1px solid #ccfbf1; padding-bottom: 0.7rem;">
                                <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap; margin-bottom: 0.45rem;">
                                    <span class="badge <?= $profileAdvice['badge_class'] ?? 'badge-primary' ?>" style="font-size: 0.74rem; font-weight: 700;"><?= $profileAdvice['completeness_level'] ?? 'Hoàn thiện cơ bản' ?></span>
                                    <span style="font-size: 0.7rem; padding: 0.15rem 0.45rem; border-radius: 999px; background: #e0f2fe; color: #0369a1; font-weight: 700; display: inline-flex; align-items: center; gap: 0.25rem;"><?= icon('sparkle', '', 11) ?> <?= htmlspecialchars($profileAdvice['ai_provider'] ?? 'Google Gemini AI') ?></span>
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 0.5rem;">
                                    <h4 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0;">Độ hoàn thiện hồ sơ</h4>
                                    <div style="font-size: 1.55rem; font-weight: 900; color: #0d9488; line-height: 1;">
                                        <span><?= $profileAdvice['score'] ?? 80 ?>%</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Thanh tiến độ -->
                            <div style="width: 100%; background: #ccfbf1; height: 8px; border-radius: 999px; margin-bottom: 1rem; overflow: hidden;">
                                <div style="width: <?= min(100, intval($profileAdvice['score'] ?? 80)) ?>%; background: linear-gradient(90deg, #0d9488, #0284c7); height: 100%; border-radius: 999px;"></div>
                            </div>

                            <?php if (!empty($profileAdvice['strengths'])): ?>
                                <div style="margin-bottom: 0.75rem; background: #ffffff; padding: 0.75rem 0.85rem; border-radius: 8px; border: 1px solid #bbf7d0;">
                                    <strong style="font-size: 0.82rem; color: #065f46; display: flex; align-items: center; gap: 0.3rem; margin-bottom: 0.35rem;"><?= icon('award', '', 13) ?> Điểm mạnh của hồ sơ:</strong>
                                    <ul style="margin: 0; padding-left: 1.15rem; font-size: 0.8rem; line-height: 1.5; color: #047857;">
                                        <?php foreach ($profileAdvice['strengths'] as $st): ?>
                                            <li><?= htmlspecialchars($st) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($profileAdvice['suggestions'])): ?>
                                <div style="margin-bottom: 0; background: #ffffff; padding: 0.75rem 0.85rem; border-radius: 8px; border: 1px solid #fed7aa;">
                                    <strong style="font-size: 0.82rem; color: #92400e; display: flex; align-items: center; gap: 0.3rem; margin-bottom: 0.35rem;"><?= icon('sparkle', '', 13) ?> Gợi ý cải thiện từ AI:</strong>
                                    <ul style="margin: 0; padding-left: 1.15rem; font-size: 0.8rem; line-height: 1.5; color: #b45309;">
                                        <?php foreach ($profileAdvice['suggestions'] as $sug): ?>
                                            <li><?= htmlspecialchars($sug) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- PHẦN 3: ĐIỂM ĐÁNH GIÁ và ĐIỂM UY TÍN NỀN TẢNG (HỆ 5 SAO, TRUST SCORE, CCCD) -->
                <div class="card" style="box-shadow: 0 4px 16px rgba(0,0,0,0.04); border-radius: 14px; border-left: 4px solid #f59e0b; padding: 1.25rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.65rem;">
                        <h4 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.45rem;">
                            <span style="background: #fef3c7; color: #b45309; width: 24px; height: 24px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 0.8rem; font-weight: 800;">3</span>
                            <span>Uy tín và đánh giá</span>
                        </h4>
                        <span class="badge" style="background: <?= $scoreColor ?>20; color: <?= $scoreColor ?>; font-weight: 700; font-size: 0.72rem;">
                            <?= $scoreLevel ?>
                        </span>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 0.85rem;">
                        <!-- THẺ ĐIỂM THEO HỆ 5 SAO -->
                        <div style="background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border: 1px solid #fde68a; border-radius: 10px; padding: 1rem; text-align: center;">
                            <span style="font-size: 0.78rem; font-weight: 700; color: #92400e; display: block; margin-bottom: 0.2rem;">
                                Điểm đánh giá năng lực
                            </span>
                            <div style="font-size: 1.9rem; font-weight: 900; color: #b45309; line-height: 1.2; margin-bottom: 0.2rem;">
                                <?= $seeker['avg_rating'] ?? '5.0' ?> <span style="font-size: 1rem; font-weight: 700; color: #d97706;">/ 5.0</span>
                            </div>
                            <div style="color: #f59e0b; font-size: 1.05rem; display: flex; justify-content: center; gap: 3px; margin-bottom: 0.25rem;">
                                <?php for ($s = 0; $s < 5; $s++): ?><?= icon('star_fill', '', 15) ?><?php endfor; ?>
                            </div>
                            <span style="font-size: 0.78rem; color: #78350f;">
                                Dựa trên <?= intval($seeker['total_reviews'] ?? 0) ?> lượt đánh giá ca làm
                            </span>
                        </div>

                        <!-- THẺ ĐIỂM UY TÍN (TRUST SCORE) -->
                        <div style="background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%); border: 1px solid #a7f3d0; border-radius: 10px; padding: 1rem; text-align: center;">
                            <span style="font-size: 0.78rem; font-weight: 700; color: #065f46; display: block; margin-bottom: 0.2rem;">
                                Điểm uy tín (trust score)
                            </span>
                            <div style="font-size: 1.9rem; font-weight: 900; color: #059669; line-height: 1.2; margin-bottom: 0.2rem;">
                                <?= $trustScore ?> <span style="font-size: 1rem; font-weight: 700; color: #10b981;">/ 100</span>
                            </div>
                            <div style="width: 85%; background: #a7f3d0; height: 7px; border-radius: 999px; margin: 0 auto 0.45rem auto; overflow: hidden;">
                                <div style="width: <?= min(100, $trustScore) ?>%; background: #059669; height: 100%; border-radius: 999px;"></div>
                            </div>
                            <span class="badge badge-success" style="font-size: 0.72rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.2rem;">
                                <?= icon('shield', '', 12) ?> <?= $trustScore >= 80 ? 'Ưu tiên hiển thị với NTD' : 'Được ứng tuyển bình thường' ?>
                            </span>
                        </div>

                        <!-- THẺ CAM KẾT và CCCD -->
                        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
                                <strong style="font-size: 0.85rem; color: #0f172a;">CCCD / Định danh</strong>
                                <?php if ($isSigned): ?>
                                    <span class="badge badge-success" style="font-size: 0.7rem; display: inline-flex; align-items: center; gap: 0.2rem;"><?= icon('check', '', 10) ?> Đã cam kết</span>
                                <?php else: ?>
                                    <span class="badge badge-warning" style="font-size: 0.7rem;">Chưa ký</span>
                                <?php endif; ?>
                            </div>
                            <input type="text" name="id_card_number" value="<?= htmlspecialchars($seeker['id_card_number'] ?? '') ?>" placeholder="Nhập số CCCD (12 số)..." class="form-control" style="font-size: 0.82rem; padding: 0.4rem 0.55rem; margin-bottom: 0.4rem;">
                            <div style="font-size: 0.75rem; color: #64748b; line-height: 1.4;">
                                Đúng giờ: <strong style="color: #166534;">100%</strong> · Cảnh cáo: <strong style="color: #dc2626;"><?= intval($seeker['warning_count'] ?? 0) ?> lần</strong>
                            </div>
                            <?php if (!$isSigned): ?>
                                <div style="margin-top: 0.5rem;">
                                    <a href="<?= url('/seeker/settings?tab=trust') ?>" class="btn btn-outline btn-sm" style="font-size: 0.75rem; color: #0d9488; border-color: #0d9488; font-weight: 700; width: 100%; text-align: center;">
                                        Ký cam kết tuân thủ (+5đ)
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- THẺ THAO TÁC NHANH (QUICK SAVE CARD) -->
                <div class="card" style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border: 1px solid #e2e8f0; border-radius: 14px; padding: 1.25rem; text-align: center;">
                    <button type="submit" class="btn btn-primary" style="width: 100%; font-weight: 800; padding: 0.75rem 1rem; border-radius: 8px; font-size: 0.95rem; box-shadow: 0 4px 12px rgba(13,148,136,0.25);">
                        <?= icon('check', '', 16) ?> <span>Lưu hồ sơ ngay</span>
                    </button>
                    <small style="color: #64748b; font-size: 0.78rem; display: block; margin-top: 0.5rem;">
                        Tất cả thay đổi sẽ có hiệu lực ngay lập tức
                    </small>
                </div>

            </div>

        </div>
    </form>
</div>

<script>
function addSkillToInput(skillName) {
    const input = document.getElementById('seeker_skills_input');
    if (!input) return;
    let current = input.value.trim();
    let arr = current ? current.split(',').map(s => s.trim()) : [];
    if (!arr.includes(skillName)) {
        arr.push(skillName);
        input.value = arr.join(', ');
    }
}

function addProofRow() {
    const container = document.getElementById('skillProofsContainer');
    const notice = document.getElementById('noProofNotice');
    if (notice) notice.remove();

    const row = document.createElement('div');
    row.className = 'proof-row';
    row.style.cssText = 'background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.75rem; display: grid; grid-template-columns: 2fr 1.5fr 1fr 2fr auto; gap: 0.5rem; align-items: center;';
    row.innerHTML = `
        <div>
            <label style="font-size: 0.72rem; color: #64748b; font-weight: 700;">Tên chứng chỉ / Kỹ năng *</label>
            <input type="text" name="proof_name[]" class="form-control" style="font-size: 0.82rem; padding: 0.35rem 0.5rem;" placeholder="VD: Chứng chỉ B2..." required>
        </div>
        <div>
            <label style="font-size: 0.72rem; color: #64748b; font-weight: 700;">Cấp bởi (Trường/Tổ chức)</label>
            <input type="text" name="proof_issuer[]" class="form-control" style="font-size: 0.82rem; padding: 0.35rem 0.5rem;" placeholder="VD: Cambridge...">
        </div>
        <div>
            <label style="font-size: 0.72rem; color: #64748b; font-weight: 700;">Năm cấp</label>
            <input type="text" name="proof_year[]" class="form-control" style="font-size: 0.82rem; padding: 0.35rem 0.5rem;" placeholder="2023">
        </div>
        <div>
            <label style="font-size: 0.72rem; color: #64748b; font-weight: 700;">Link minh chứng / Bằng cấp</label>
            <input type="text" name="proof_link[]" class="form-control" style="font-size: 0.82rem; padding: 0.35rem 0.5rem;" placeholder="https://drive.google...">
        </div>
        <div style="align-self: flex-end;">
            <button type="button" onclick="this.closest('.proof-row').remove()" title="Xóa minh chứng" style="width: 30px; height: 30px; border-radius: 7px; border: 1px solid #fecaca; background: #fef2f2; color: #dc2626; font-size: 1rem; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; line-height: 1;">&times;</button>
        </div>
    `;
    container.appendChild(row);
}

function addWorkRow() {
    const container = document.getElementById('workHistoryContainer');
    const notice = document.getElementById('noWorkNotice');
    if (notice) notice.remove();

    const row = document.createElement('div');
    row.className = 'work-row';
    row.style.cssText = 'background: #faf5ff; border: 1px solid #e9d5ff; border-radius: 10px; padding: 1rem 1.05rem; position: relative;';
    row.innerHTML = `
        <button type="button" onclick="this.closest('.work-row').remove()" title="Xóa mục lịch sử" style="position: absolute; right: 10px; top: 10px; width: 26px; height: 26px; border-radius: 6px; border: 1px solid #fecaca; background: #fef2f2; color: #dc2626; font-size: 1rem; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; line-height: 1;">&times;</button>
        <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.75rem; margin-bottom: 0.75rem; padding-right: 2rem;">
            <div>
                <label style="font-size: 0.78rem; font-weight: 700; color: #4c1d95;">Tên công ty / Doanh nghiệp *</label>
                <input type="text" name="work_company[]" class="form-control" style="font-size: 0.85rem; padding: 0.4rem 0.6rem;" placeholder="VD: Công ty TNHH ABC..." required>
            </div>
            <div>
                <label style="font-size: 0.78rem; font-weight: 700; color: #4c1d95;">Vị trí / Chức danh</label>
                <input type="text" name="work_position[]" class="form-control" style="font-size: 0.85rem; padding: 0.4rem 0.6rem;" placeholder="VD: Nhân viên kho, Barista...">
            </div>
            <div>
                <label style="font-size: 0.78rem; font-weight: 700; color: #4c1d95;">Từ ngày (bắt đầu)</label>
                <input type="date" name="work_start[]" class="form-control" style="font-size: 0.85rem; padding: 0.4rem 0.6rem;">
            </div>
            <div>
                <label style="font-size: 0.78rem; font-weight: 700; color: #4c1d95;">Đến ngày (kết thúc)</label>
                <input type="date" name="work_end[]" class="form-control" style="font-size: 0.85rem; padding: 0.4rem 0.6rem;">
            </div>
        </div>
        <div>
            <label style="font-size: 0.78rem; font-weight: 700; color: #4c1d95;">Mô tả công việc và Thành tích chính</label>
            <textarea name="work_desc[]" rows="2" class="form-control" style="font-size: 0.85rem; padding: 0.4rem 0.6rem;" placeholder="Mô tả tóm tắt nhiệm vụ chính, kinh nghiệm tích lũy..."></textarea>
        </div>
    `;
    container.appendChild(row);
}

function previewSeekerAvatar(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('seeker_avatar_img');
            if (preview) preview.src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function formatExpectedSalary(input) {
    if (!input) return;
    const raw = input.value.replace(/\D/g, '');
    if (raw) {
        input.value = raw.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    } else {
        input.value = '';
    }
}

(function initWorkTypeValidation() {
    const checklist = document.getElementById('workTypeChecklist');
    if (!checklist) return;
    const checkboxes = Array.from(checklist.querySelectorAll('input[type="checkbox"]'));
    function syncValidity() {
        const hasChecked = checkboxes.some(cb => cb.checked);
        if (checkboxes[0]) {
            checkboxes[0].setCustomValidity(hasChecked ? '' : 'Vui lòng chọn ít nhất 1 hình thức làm việc ưu tiên.');
        }
    }
    checkboxes.forEach(cb => cb.addEventListener('change', syncValidity));
    syncValidity();
})();
</script>
<script src="<?= asset('data/vietnam_locations_v2.js?v=' . (file_exists(__DIR__ . '/../../data/vietnam_locations_v2.js') ? filemtime(__DIR__ . '/../../data/vietnam_locations_v2.js') : time())) ?>"></script>
<script>
(function initVnLocationSelectors() {
    const locations = Array.isArray(window.VN_LOCATIONS_V2) ? window.VN_LOCATIONS_V2 : [];
    const prefHidden = document.getElementById('preferred_location_hidden');
    const prefProv = document.getElementById('pref_province_select');
    const prefWard = document.getElementById('pref_ward_select');
    const prefHint = document.getElementById('pref_location_hint');

    const addrHidden = document.getElementById('address_hidden');
    const addrStreet = document.getElementById('addr_street_input');
    const addrProv = document.getElementById('addr_province_select');
    const addrWard = document.getElementById('addr_ward_select');

    if (!prefProv || !prefWard || !addrProv || !addrWard || locations.length === 0) return;

    const LEGACY_PROVINCE_ALIASES = {
        'bình dương': 79, 'thủ dầu một': 79, 'thuận an': 79, 'dĩ an': 79,
        'bến cát': 79, 'tân uyên': 79, 'bàu bàng': 79, 'bắc tân uyên': 79,
        'phú giáo': 79, 'dầu tiếng': 79, 'bà rịa vũng tàu': 79, 'vũng tàu': 79,
        'hồ chí minh': 79, 'sài gòn': 79, 'hcm': 79,
        'bình phước': 75, 'đồng xoài': 75, 'biên hòa': 75, 'đồng nai': 75,
        'long an': 80, 'tân an': 80, 'tây ninh': 80
    };

    function normAdmin(str) {
        return String(str || '')
            .toLowerCase()
            .normalize('NFC')
            .replace(/(^|[\s,./-])(toàn bộ|khu vực trong tỉnh|thành phố|tỉnh|tp\.?|quận|q\.?|huyện|h\.?|thị xã|tx\.?|phường|p\.?|xã|x\.?|thị trấn|tt\.?)(?=$|[\s,./-])/gi, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function findProvinceByCode(code) {
        const num = parseInt(code, 10);
        return locations.find(p => p.c === num) || null;
    }

    function matchProvinceFromSegment(seg) {
        const clean = normAdmin(seg);
        if (!clean) return null;
        for (const p of locations) {
            if (normAdmin(p.n) === clean) return p;
        }
        if (LEGACY_PROVINCE_ALIASES[clean]) {
            return findProvinceByCode(LEGACY_PROVINCE_ALIASES[clean]);
        }
        for (const [alias, code] of Object.entries(LEGACY_PROVINCE_ALIASES)) {
            if (clean.includes(alias)) return findProvinceByCode(code);
        }
        for (const p of locations) {
            const pNorm = normAdmin(p.n);
            if (pNorm && (clean.includes(pNorm) || pNorm.includes(clean))) return p;
        }
        return null;
    }

    function matchWardInProvince(province, seg) {
        if (!province || !Array.isArray(province.w)) return null;
        const clean = normAdmin(seg);
        if (!clean) return null;
        for (const w of province.w) {
            if (normAdmin(w.n) === clean) return w;
        }
        return null;
    }

    function populateProvinces(selectEl) {
        const current = selectEl.value;
        const firstOpt = selectEl.options[0];
        selectEl.innerHTML = '';
        if (firstOpt) selectEl.appendChild(firstOpt);
        locations.forEach(p => {
            const opt = document.createElement('option');
            opt.value = String(p.c);
            opt.textContent = p.n;
            selectEl.appendChild(opt);
        });
        if (current) selectEl.value = current;
    }

    function populateWards(provinceCode, wardSelect, defaultText) {
        wardSelect.innerHTML = '';
        const defOpt = document.createElement('option');
        defOpt.value = '';
        defOpt.textContent = defaultText;
        wardSelect.appendChild(defOpt);

        const province = findProvinceByCode(provinceCode);
        if (province && Array.isArray(province.w)) {
            province.w.forEach(w => {
                const opt = document.createElement('option');
                opt.value = w.n;
                opt.textContent = w.n;
                wardSelect.appendChild(opt);
            });
        }
    }

    function parseAddressComponents(rawText) {
        const raw = String(rawText || '').trim();
        if (!raw) return { province: null, ward: null, street: '' };

        const isProvinceWide = /^toàn bộ\s+/i.test(raw);
        const parts = raw.split(',').map(s => s.trim()).filter(Boolean);
        let matchedProvince = null;
        let provIdx = -1;

        for (let i = parts.length - 1; i >= 0; i--) {
            const found = matchProvinceFromSegment(parts[i]);
            if (found) {
                matchedProvince = found;
                provIdx = i;
                break;
            }
        }

        let matchedWard = null;
        let wardIdx = -1;
        if (matchedProvince && !isProvinceWide) {
            const endIdx = provIdx >= 0 ? provIdx : parts.length;
            // Ưu tiên đoạn có tiền tố Phường/Xã/P./X. trước
            for (let i = endIdx - 1; i >= 0; i--) {
                if (/^\s*(phường|xã|thị trấn|p\.|x\.|tt\.)/i.test(parts[i])) {
                    const w = matchWardInProvince(matchedProvince, parts[i]);
                    if (w) {
                        matchedWard = w;
                        wardIdx = i;
                        break;
                    }
                }
            }
            if (!matchedWard) {
                for (let i = endIdx - 1; i >= 0; i--) {
                    const w = matchWardInProvince(matchedProvince, parts[i]);
                    if (w) {
                        matchedWard = w;
                        wardIdx = i;
                        break;
                    }
                }
            }
        }

        const cutIdx = wardIdx >= 0 ? wardIdx : (provIdx >= 0 ? provIdx : parts.length);
        const streetParts = parts.slice(0, cutIdx);
        return {
            province: matchedProvince,
            ward: matchedWard,
            street: streetParts.join(', ')
        };
    }

    function updatePrefHint() {
        if (!prefHint) return;
        const prov = findProvinceByCode(prefProv.value);
        if (!prov) {
            prefHint.textContent = 'Không chọn Phường / Xã sẽ mặc định ưu tiên toàn bộ khu vực trong tỉnh đã chọn.';
        } else if (!prefWard.value) {
            prefHint.textContent = 'Đang áp dụng: Toàn bộ khu vực trong ' + prov.n + '.';
        } else {
            prefHint.textContent = 'Khu vực ưu tiên: ' + prefWard.value + ', ' + prov.n + '.';
        }
    }

    function syncPreferredLocation() {
        if (!prefHidden) return;
        const prov = findProvinceByCode(prefProv.value);
        if (!prov) {
            prefHidden.value = '';
        } else if (!prefWard.value) {
            prefHidden.value = 'Toàn bộ ' + prov.n;
        } else {
            prefHidden.value = prefWard.value + ', ' + prov.n;
        }
        updatePrefHint();
    }

    const PROVINCE_EXTRA_KEYWORDS = {
        '1': 'hn ha noi thu do',
        '31': 'hp hai phong',
        '48': 'dn da nang',
        '75': 'dong nai bien hoa binh phuoc',
        '79': 'hcm tphcm tp hcm sai gon saigon binh duong thu dau mot ba ria vung tau',
        '80': 'tay ninh long an',
        '92': 'ct can tho'
    };

    function toSearchNorm(str) {
        return String(str || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/đ/g, 'd')
            .replace(/Đ/g, 'D')
            .toLowerCase()
            .replace(/\s+/g, ' ')
            .trim();
    }

    function escapeHtmlText(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function highlightSearchMatch(label, rawQuery) {
        const cleanQuery = toSearchNorm(rawQuery);
        if (!cleanQuery) return escapeHtmlText(label);

        const chars = Array.from(String(label || '').normalize('NFC'));
        const stripped = chars.map(ch =>
            ch.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/Đ/g, 'D').toLowerCase()
        ).join('');

        const matchIdx = stripped.indexOf(cleanQuery);
        if (matchIdx < 0) return escapeHtmlText(label);

        const before = chars.slice(0, matchIdx).join('');
        const hit = chars.slice(matchIdx, matchIdx + cleanQuery.length).join('');
        const after = chars.slice(matchIdx + cleanQuery.length).join('');
        return escapeHtmlText(before) + '<span class="ss-match">' + escapeHtmlText(hit) + '</span>' + escapeHtmlText(after);
    }

    const activeSearchSelects = [];

    function enhanceSearchableSelect(selectEl, config) {
        if (!selectEl) return null;
        if (selectEl._ssInstance) return selectEl._ssInstance;

        const optsCfg = config || {};
        const emptySearchPlaceholder = optsCfg.searchPlaceholder || 'Nhập để tìm kiếm...';
        const emptyResultText = optsCfg.emptyText || 'Không tìm thấy kết quả phù hợp.';
        const useProvinceKeywords = !!optsCfg.useProvinceKeywords;

        selectEl.classList.add('ss-native-hidden');
        selectEl.setAttribute('tabindex', '-1');
        selectEl.setAttribute('aria-hidden', 'true');

        const wrapper = document.createElement('div');
        wrapper.className = 'ss-wrapper';

        const control = document.createElement('div');
        control.className = 'ss-control';

        const searchIcon = document.createElement('span');
        searchIcon.className = 'ss-search-icon';
        searchIcon.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>';

        const input = document.createElement('input');
        input.type = 'text';
        input.className = 'ss-input form-control';
        input.setAttribute('autocomplete', 'off');
        input.setAttribute('spellcheck', 'false');
        input.setAttribute('data-ignore-unsaved', '1');
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-expanded', 'false');
        input.readOnly = true;

        const actions = document.createElement('div');
        actions.className = 'ss-actions';

        const clearBtn = document.createElement('button');
        clearBtn.type = 'button';
        clearBtn.className = 'ss-clear-btn';
        clearBtn.setAttribute('tabindex', '-1');
        clearBtn.setAttribute('title', 'Xóa từ khóa tìm kiếm');
        clearBtn.innerHTML = '&times;';

        const chevronBtn = document.createElement('button');
        chevronBtn.type = 'button';
        chevronBtn.className = 'ss-chevron-btn';
        chevronBtn.setAttribute('tabindex', '-1');
        chevronBtn.setAttribute('aria-label', 'Mở danh sách');
        chevronBtn.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>';

        actions.appendChild(clearBtn);
        actions.appendChild(chevronBtn);

        control.appendChild(searchIcon);
        control.appendChild(input);
        control.appendChild(actions);
        wrapper.appendChild(control);

        selectEl.parentNode.insertBefore(wrapper, selectEl.nextSibling);

        const dropdown = document.createElement('div');
        dropdown.className = 'ss-dropdown';
        dropdown.setAttribute('role', 'listbox');

        const statusBar = document.createElement('div');
        statusBar.className = 'ss-status';

        const listEl = document.createElement('ul');
        listEl.className = 'ss-list';

        dropdown.appendChild(statusBar);
        dropdown.appendChild(listEl);
        document.body.appendChild(dropdown);

        let isOpen = false;
        let activeIdx = -1;
        let filteredItems = [];
        const parentCard = selectEl.closest('.card');

        function getAllOptions() {
            return Array.from(selectEl.options).map(opt => ({
                value: opt.value,
                label: opt.textContent.trim(),
                norm: toSearchNorm(opt.textContent.trim()),
                extra: useProvinceKeywords ? (PROVINCE_EXTRA_KEYWORDS[opt.value] || '') : '',
                isPlaceholder: opt.value === ''
            }));
        }

        function getSelectedOptionMeta() {
            const selOpt = selectEl.options[selectEl.selectedIndex];
            if (selOpt) {
                return { value: selOpt.value, label: selOpt.textContent.trim(), isPlaceholder: selOpt.value === '' };
            }
            const first = selectEl.options[0];
            return first
                ? { value: first.value, label: first.textContent.trim(), isPlaceholder: first.value === '' }
                : { value: '', label: '', isPlaceholder: true };
        }

        function syncClosedDisplay() {
            const sel = getSelectedOptionMeta();
            input.value = sel.label;
            input.placeholder = sel.label || emptySearchPlaceholder;
            input.classList.toggle('is-placeholder', sel.isPlaceholder);
            clearBtn.classList.remove('is-visible');
        }

        function scrollToSelectedOrActive(targetSelector) {
            const target = listEl.querySelector(targetSelector || '.ss-option.is-selected');
            if (!target) {
                listEl.scrollTop = 0;
                return;
            }
            const listRect = listEl.getBoundingClientRect();
            const optRect = target.getBoundingClientRect();
            const relTop = optRect.top - listRect.top + listEl.scrollTop;
            const centeredTop = relTop - (listEl.clientHeight - target.offsetHeight) / 2;
            listEl.scrollTop = Math.max(0, centeredTop);
        }

        function keepActiveVisible() {
            const activeEl = listEl.querySelector('.ss-option.is-active');
            if (!activeEl) return;
            const listRect = listEl.getBoundingClientRect();
            const optRect = activeEl.getBoundingClientRect();
            if (optRect.top < listRect.top) {
                listEl.scrollTop -= (listRect.top - optRect.top) + 4;
            } else if (optRect.bottom > listRect.bottom) {
                listEl.scrollTop += (optRect.bottom - listRect.bottom) + 4;
            }
        }

        function positionDropdown() {
            if (!isOpen) return;
            const rect = control.getBoundingClientRect();
            if (rect.bottom < 0 || rect.top > window.innerHeight) {
                closeDropdown(false);
                return;
            }

            const gap = 6;
            const margin = 10;
            const spaceBelow = Math.max(0, window.innerHeight - rect.bottom - gap - margin);
            const spaceAbove = Math.max(0, rect.top - gap - margin);
            const desiredMax = 260;

            let placement = 'bottom';
            if (spaceBelow < 180 && spaceAbove > spaceBelow) {
                placement = 'top';
            }

            const avail = placement === 'bottom' ? spaceBelow : spaceAbove;
            const statusH = statusBar.classList.contains('is-visible') ? statusBar.offsetHeight : 0;
            const listMaxH = Math.max(110, Math.min(desiredMax, avail - statusH));
            listEl.style.maxHeight = listMaxH + 'px';

            const dropW = Math.min(Math.max(rect.width, 210), window.innerWidth - margin * 2);
            const leftPos = Math.max(margin, Math.min(rect.left, window.innerWidth - dropW - margin));
            dropdown.style.width = dropW + 'px';
            dropdown.style.left = leftPos + 'px';

            if (placement === 'bottom') {
                dropdown.classList.remove('is-placement-top');
                dropdown.classList.add('is-placement-bottom');
                dropdown.style.top = (rect.bottom + gap) + 'px';
                dropdown.style.bottom = 'auto';
            } else {
                dropdown.classList.remove('is-placement-bottom');
                dropdown.classList.add('is-placement-top');
                dropdown.style.top = 'auto';
                dropdown.style.bottom = (window.innerHeight - rect.top + gap) + 'px';
            }
        }

        function updateActiveHighlight() {
            const optionEls = listEl.querySelectorAll('.ss-option');
            optionEls.forEach((el, idx) => {
                el.classList.toggle('is-active', idx === activeIdx);
            });
        }

        function renderList(query) {
            const allOptions = getAllOptions();
            const qNorm = toSearchNorm(query);
            const selectedVal = selectEl.value;

            if (!qNorm) {
                filteredItems = allOptions;
                statusBar.classList.remove('is-visible');
                statusBar.innerHTML = '';
            } else {
                filteredItems = allOptions.filter(item => {
                    if (item.isPlaceholder) return false;
                    return item.norm.includes(qNorm) || (item.extra && item.extra.includes(qNorm));
                });
                statusBar.classList.add('is-visible');
                statusBar.innerHTML = filteredItems.length > 0
                    ? `<span>Kết quả phù hợp</span><span>${filteredItems.length} lựa chọn</span>`
                    : '<span>Không có kết quả</span><span>0 lựa chọn</span>';
            }

            listEl.innerHTML = '';
            if (filteredItems.length === 0) {
                activeIdx = -1;
                const emptyDiv = document.createElement('li');
                emptyDiv.className = 'ss-empty';
                emptyDiv.textContent = emptyResultText;
                listEl.appendChild(emptyDiv);
                positionDropdown();
                return;
            }

            let selectedMatchIdx = -1;
            filteredItems.forEach((item, idx) => {
                const li = document.createElement('li');
                const isSelected = item.value === selectedVal;
                if (isSelected) selectedMatchIdx = idx;

                li.className = 'ss-option'
                    + (item.isPlaceholder ? ' is-placeholder-opt' : '')
                    + (isSelected ? ' is-selected' : '');
                li.setAttribute('role', 'option');
                li.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                li.setAttribute('data-value', item.value);

                const textSpan = document.createElement('span');
                textSpan.innerHTML = highlightSearchMatch(item.label, query);
                li.appendChild(textSpan);

                if (isSelected) {
                    const checkSpan = document.createElement('span');
                    checkSpan.className = 'ss-check-icon';
                    checkSpan.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>';
                    li.appendChild(checkSpan);
                }

                li.addEventListener('mousedown', function(e) {
                    e.preventDefault();
                });
                li.addEventListener('mouseenter', function() {
                    activeIdx = idx;
                    updateActiveHighlight();
                });
                li.addEventListener('click', function() {
                    selectOption(item.value);
                });

                listEl.appendChild(li);
            });

            activeIdx = qNorm ? 0 : selectedMatchIdx;
            updateActiveHighlight();
            positionDropdown();

            if (!qNorm) {
                scrollToSelectedOrActive('.ss-option.is-selected');
            } else {
                listEl.scrollTop = 0;
            }
        }

        function selectOption(val) {
            const changed = selectEl.value !== val;
            selectEl.value = val;
            closeDropdown(true);
            if (changed) {
                selectEl.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        function openDropdown() {
            if (isOpen) return;
            activeSearchSelects.forEach(inst => {
                if (inst !== instance) inst.close(false);
            });

            isOpen = true;
            wrapper.classList.add('is-open');
            dropdown.classList.add('is-open');
            input.setAttribute('aria-expanded', 'true');
            if (parentCard) parentCard.classList.add('ss-has-open');

            const sel = getSelectedOptionMeta();
            input.readOnly = false;
            input.value = '';
            input.classList.remove('is-placeholder');
            input.placeholder = !sel.isPlaceholder && sel.label
                ? `Tìm kiếm... (Đang chọn: ${sel.label})`
                : emptySearchPlaceholder;
            clearBtn.classList.remove('is-visible');

            renderList('');
            if (document.activeElement !== input) {
                input.focus();
            }
            requestAnimationFrame(() => {
                if (isOpen) {
                    positionDropdown();
                    scrollToSelectedOrActive('.ss-option.is-selected');
                }
            });
        }

        function closeDropdown(shouldBlur) {
            if (!isOpen) return;
            isOpen = false;
            wrapper.classList.remove('is-open');
            dropdown.classList.remove('is-open');
            input.setAttribute('aria-expanded', 'false');
            input.readOnly = true;
            if (parentCard) parentCard.classList.remove('ss-has-open');

            syncClosedDisplay();
            if (shouldBlur && document.activeElement === input) {
                input.blur();
            }
        }

        input.addEventListener('focus', function() {
            if (!isOpen) {
                openDropdown();
            }
        });

        input.addEventListener('click', function() {
            if (!isOpen) {
                openDropdown();
            }
        });

        input.addEventListener('input', function() {
            if (!isOpen) openDropdown();
            const q = input.value;
            clearBtn.classList.toggle('is-visible', q.length > 0);
            renderList(q);
        });

        input.addEventListener('keydown', function(e) {
            if (!isOpen) {
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    openDropdown();
                }
                return;
            }

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (filteredItems.length > 0) {
                    activeIdx = (activeIdx + 1) % filteredItems.length;
                    updateActiveHighlight();
                    keepActiveVisible();
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (filteredItems.length > 0) {
                    activeIdx = activeIdx <= 0 ? filteredItems.length - 1 : activeIdx - 1;
                    updateActiveHighlight();
                    keepActiveVisible();
                }
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (activeIdx >= 0 && filteredItems[activeIdx]) {
                    selectOption(filteredItems[activeIdx].value);
                } else if (filteredItems.length === 1) {
                    selectOption(filteredItems[0].value);
                }
            } else if (e.key === 'Escape') {
                e.preventDefault();
                closeDropdown(true);
            } else if (e.key === 'Tab') {
                closeDropdown(false);
            }
        });

        clearBtn.addEventListener('mousedown', function(e) {
            e.preventDefault();
        });
        clearBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            input.value = '';
            clearBtn.classList.remove('is-visible');
            renderList('');
            input.focus();
        });

        chevronBtn.addEventListener('mousedown', function(e) {
            e.preventDefault();
        });
        chevronBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            if (isOpen) {
                closeDropdown(true);
            } else {
                openDropdown();
            }
        });

        if (selectEl.id) {
            const linkedLabel = document.querySelector('label[for="' + selectEl.id + '"]');
            if (linkedLabel) {
                linkedLabel.addEventListener('click', function(e) {
                    e.preventDefault();
                    openDropdown();
                });
            }
        }

        document.addEventListener('mousedown', function(e) {
            if (!isOpen) return;
            if (!wrapper.contains(e.target) && !dropdown.contains(e.target)) {
                closeDropdown(true);
            }
        });

        window.addEventListener('scroll', function(e) {
            if (!isOpen) return;
            if (e && (e.target === listEl || dropdown.contains(e.target))) return;
            positionDropdown();
        }, true);

        window.addEventListener('resize', function() {
            if (isOpen) positionDropdown();
        });

        const instance = {
            refresh() {
                if (isOpen) {
                    renderList(input.value);
                } else {
                    syncClosedDisplay();
                }
            },
            close: closeDropdown
        };
        selectEl._ssInstance = instance;
        activeSearchSelects.push(instance);
        syncClosedDisplay();
        return instance;
    }

    function syncAddress() {
        if (!addrHidden) return;
        const prov = findProvinceByCode(addrProv.value);
        const parts = [];
        const street = addrStreet ? addrStreet.value.trim() : '';
        if (street) parts.push(street);
        if (addrWard.value) parts.push(addrWard.value);
        if (prov) parts.push(prov.n);
        addrHidden.value = parts.join(', ');
    }

    function hydrateAllFromHidden() {
        const prefParsed = parseAddressComponents(prefHidden ? prefHidden.value : '');
        prefProv.value = prefParsed.province ? String(prefParsed.province.c) : '';
        populateWards(prefProv.value, prefWard, 'Toàn bộ khu vực trong tỉnh');
        prefWard.value = prefParsed.ward ? prefParsed.ward.n : '';
        updatePrefHint();

        const addrParsed = parseAddressComponents(addrHidden ? addrHidden.value : '');
        addrProv.value = addrParsed.province ? String(addrParsed.province.c) : '';
        populateWards(addrProv.value, addrWard, '-- Chọn Phường / Xã --');
        addrWard.value = addrParsed.ward ? addrParsed.ward.n : '';
        if (addrStreet) {
            addrStreet.value = addrParsed.street;
        }

        if (prefProv._ssInstance) prefProv._ssInstance.refresh();
        if (prefWard._ssInstance) prefWard._ssInstance.refresh();
        if (addrProv._ssInstance) addrProv._ssInstance.refresh();
        if (addrWard._ssInstance) addrWard._ssInstance.refresh();
    }

    populateProvinces(prefProv);
    populateProvinces(addrProv);
    enhanceSearchableSelect(prefProv, {
        searchPlaceholder: 'Nhập tên Tỉnh / Thành phố...',
        emptyText: 'Không tìm thấy Tỉnh / Thành phố phù hợp.',
        useProvinceKeywords: true
    });
    enhanceSearchableSelect(prefWard, {
        searchPlaceholder: 'Nhập tên Phường / Xã...',
        emptyText: 'Không tìm thấy Phường / Xã phù hợp.'
    });
    enhanceSearchableSelect(addrProv, {
        searchPlaceholder: 'Nhập tên Tỉnh / Thành phố...',
        emptyText: 'Không tìm thấy Tỉnh / Thành phố phù hợp.',
        useProvinceKeywords: true
    });
    enhanceSearchableSelect(addrWard, {
        searchPlaceholder: 'Nhập tên Phường / Xã...',
        emptyText: 'Không tìm thấy Phường / Xã phù hợp.'
    });
    hydrateAllFromHidden();

    prefProv.addEventListener('change', function() {
        populateWards(this.value, prefWard, 'Toàn bộ khu vực trong tỉnh');
        if (prefWard._ssInstance) prefWard._ssInstance.refresh();
        syncPreferredLocation();
    });
    prefWard.addEventListener('change', syncPreferredLocation);

    addrProv.addEventListener('change', function() {
        populateWards(this.value, addrWard, '-- Chọn Phường / Xã --');
        if (addrWard._ssInstance) addrWard._ssInstance.refresh();
        syncAddress();
    });
    addrWard.addEventListener('change', syncAddress);
    if (addrStreet) {
        addrStreet.addEventListener('input', syncAddress);
    }

    const form = document.getElementById('seekerProfileForm');
    if (form) {
        form.addEventListener('unsaved:reset', hydrateAllFromHidden);
    }

    // Đồng bộ tức thì ảnh đại diện và họ tên lên thanh sidebar của Dashboard mẹ (khi chạy trong iframe)
    if (window.parent && window.parent !== window) {
        try {
            const avatarEl = document.getElementById('seeker_avatar_img');
            window.parent.postMessage({
                action: 'syncUserHeader',
                avatarUrl: avatarEl ? avatarEl.src : '',
                displayName: <?= json_encode($seeker['full_name'] ?? '') ?>
            }, '*');
        } catch (err) {}
    }
})();
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/user_layout.php';
?>
