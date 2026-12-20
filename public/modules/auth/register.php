<?php
$extraCss = ['css/auth/register.css'];
$extraJs = ['data/vietnam_locations_v2.js', 'js/auth/auth.js'];
ob_start();

$initialStep = isset($step) && in_array($step, [1, 2, 3]) ? $step : 1;
$draftData = $draft ?? ($_SESSION['register_draft'] ?? null);
$currentUser = $user ?? ($_SESSION['user'] ?? null);
$currentRole = $draftData['role_type'] ?? ($currentUser['role_code'] ?? 'JOB_SEEKER');

$selectedWorkTypes = parsePreferredEmploymentTypes($profile['preferred_employment_type'] ?? 'full_time');
if (empty($selectedWorkTypes)) {
    $selectedWorkTypes = ['full_time'];
}
$workTypeOptions = [
    'full_time' => 'Full-time',
    'part_time' => 'Part-time',
    'temporary' => 'Thời vụ / Xoay ca'
];
?>

<div class="register-wizard-wrapper <?= $initialStep === 2 ? 'is-step-2' : '' ?>"
     id="register-wizard-wrapper"
     data-initial-step="<?= $initialStep ?>"
     data-cancel-url="<?= url('/auth/register-cancel') ?>">
    <div class="register-card" id="register-card">
        <!-- THANH TIẾN TRÌNH 3 BƯỚC -->
        <div class="wizard-progress-bar">
            <div class="wizard-progress-track">
                <div class="wizard-progress-fill" id="wizard-progress-fill" style="width: <?= $initialStep === 1 ? '0%' : ($initialStep === 2 ? '50%' : '100%') ?>;"></div>
            </div>

            <div class="wizard-step-item <?= $initialStep >= 1 ? ($initialStep === 1 ? 'active' : 'completed') : '' ?> <?= $initialStep === 2 ? 'clickable' : '' ?>"
                 id="wizard-indicator-1"
                 data-step="1"
                 role="button"
                 tabindex="0"
                 title="Quay lại kiểm tra hoặc chỉnh sửa bước 1"
                 onclick="AuthController.handleWizardStepClick(1)">
                <div class="wizard-step-circle">1</div>
                <div class="wizard-step-label">Tài khoản và vai trò</div>
            </div>

            <div class="wizard-step-item <?= $initialStep >= 2 ? ($initialStep === 2 ? 'active' : 'completed') : '' ?> <?= $initialStep === 1 ? 'clickable' : '' ?>"
                 id="wizard-indicator-2"
                 data-step="2"
                 role="button"
                 tabindex="0"
                 title="Kiểm tra và chuyển sang bước 2"
                 onclick="AuthController.handleWizardStepClick(2)">
                <div class="wizard-step-circle">2</div>
                <div class="wizard-step-label">Thông tin hồ sơ</div>
            </div>

            <div class="wizard-step-item <?= $initialStep === 3 ? 'active' : '' ?>" id="wizard-indicator-3" data-step="3">
                <div class="wizard-step-circle">3</div>
                <div class="wizard-step-label">Hoàn tất</div>
            </div>
        </div>

        <div class="wizard-card-body">
            <!-- ============================================================= -->
            <!-- BƯỚC 1: TÀI KHOẢN ĐĂNG NHẬP VÀ CHỌN VAI TRÒ                     -->
            <!-- ============================================================= -->
            <div class="wizard-step-panel <?= $initialStep === 1 ? 'active' : '' ?>" id="wizard-panel-1">
                <div class="register-step-header">
                    <h2 class="register-step-title">Tạo tài khoản mới</h2>
                </div>

                <form id="form-register-step-1" action="<?= url('/auth/register') ?>" method="POST">
                    <!-- CHỌN VAI TRÒ -->
                    <div class="form-group register-role-group">
                        <input type="hidden" name="role_type" id="input_role_type" value="<?= htmlspecialchars($currentRole) ?>">

                        <div class="role-select-container">
                            <div class="role-card-btn <?= $currentRole === 'JOB_SEEKER' ? 'selected' : '' ?>" data-role="JOB_SEEKER" onclick="selectRole('JOB_SEEKER')">
                                <div class="role-badge-check"><?= icon('check', '', 11) ?></div>
                                <span class="role-icon"><?= icon('user', '', 20) ?></span>
                                <div class="role-name">Người lao động</div>
                            </div>
                            <div class="role-card-btn <?= $currentRole === 'EMPLOYER_ADMIN' ? 'selected' : '' ?>" data-role="EMPLOYER_ADMIN" onclick="selectRole('EMPLOYER_ADMIN')">
                                <div class="role-badge-check"><?= icon('check', '', 11) ?></div>
                                <span class="role-icon"><?= icon('building', '', 20) ?></span>
                                <div class="role-name">Nhà tuyển dụng</div>
                            </div>
                        </div>
                    </div>

                    <div class="form-row register-form-row">
                        <div class="form-group">
                            <label class="form-label" id="username_label">
                                <?= $currentRole === 'EMPLOYER_ADMIN' ? 'Tên tài khoản doanh nghiệp *' : 'Số điện thoại đăng nhập (Tên tài khoản) *' ?>
                            </label>
                            <input type="<?= $currentRole === 'EMPLOYER_ADMIN' ? 'text' : 'tel' ?>"
                                   name="username"
                                   id="input_username"
                                   class="form-control"
                                   required
                                   placeholder=""
                                   autocomplete="username"
                                   maxlength="<?= $currentRole === 'EMPLOYER_ADMIN' ? '30' : '10' ?>"
                                   value="<?= htmlspecialchars($draftData['username'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Địa chỉ Email liên hệ *</label>
                            <input type="email" name="email" id="input_email" class="form-control" required placeholder="name@example.com" autocomplete="email" value="<?= htmlspecialchars($draftData['email'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-row register-form-row">
                        <div class="form-group">
                            <label class="form-label">Mật khẩu *</label>
                            <input type="password" name="password" id="input_password" class="form-control" required placeholder="Tối thiểu 6 ký tự" autocomplete="new-password">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Xác nhận mật khẩu *</label>
                            <input type="password" name="confirm_password" id="input_confirm_password" class="form-control" required placeholder="Nhập lại mật khẩu" autocomplete="new-password">
                        </div>
                    </div>

                    <div class="register-step1-footer">
                        <div class="register-login-link">
                            Đã có tài khoản? <a href="<?= url('/auth/login') ?>">Đăng nhập ngay</a>
                        </div>
                        <button type="submit" id="btn-submit-step-1" class="btn btn-primary register-nav-btn">
                            Tiếp
                        </button>
                    </div>
                </form>
            </div>


            <!-- ============================================================= -->
            <!-- BƯỚC 2: THÔNG TIN HỒ SƠ CHI TIẾT (ĐỒNG BỘ TRANG HỒ SƠ)         -->
            <!-- ============================================================= -->
            <div class="wizard-step-panel <?= $initialStep === 2 ? 'active' : '' ?>" id="wizard-panel-2">
                <div class="register-step-header register-step-header-step2">
                    <h2 class="register-step-title">Hoàn thiện hồ sơ của bạn</h2>
                </div>

                <form id="form-register-step-2" action="<?= url('/auth/register-step2') ?>" method="POST">
                    <!-- NỘI DUNG CHO NGƯỜI LAO ĐỘNG (GIỐNG TRANG HỒ SƠ NĂNG LỰC) -->
                    <div id="step2-seeker-fields" style="<?= ($currentRole === 'JOB_SEEKER' || empty($currentRole)) ? '' : 'display: none;' ?>">
                        <!-- Hàng 1: Họ tên, Ngày sinh, Giới tính, SĐT / Zalo -->
                        <div class="form-row register-grid-4">
                            <div class="form-group">
                                <label class="form-label">Họ và Tên *</label>
                                <input type="text" name="full_name" id="step2_full_name" class="form-control" placeholder="Ví dụ: Nguyễn Văn An" value="<?= htmlspecialchars($profile['full_name'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Ngày sinh</label>
                                <input type="date" name="date_of_birth" class="form-control" value="<?= htmlspecialchars($profile['date_of_birth'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Giới tính</label>
                                <select name="gender" class="form-control">
                                    <option value="Nam" <?= ($profile['gender'] ?? '') === 'Nam' ? 'selected' : '' ?>>Nam</option>
                                    <option value="Nữ" <?= ($profile['gender'] ?? '') === 'Nữ' ? 'selected' : '' ?>>Nữ</option>
                                    <option value="Khác" <?= ($profile['gender'] ?? '') === 'Khác' ? 'selected' : '' ?>>Khác</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Số điện thoại / Zalo *</label>
                                <input type="text" name="phone_number" id="step2_phone_number" class="form-control" placeholder="0901234567" value="<?= htmlspecialchars($profile['phone_number'] ?? ($currentRole === 'JOB_SEEKER' ? ($draftData['username'] ?? '') : '')) ?>">
                            </div>
                        </div>

                        <!-- Hàng 2: CCCD, Học vấn, Vị trí mong muốn, Mức lương kỳ vọng -->
                        <div class="form-row register-grid-4">
                            <div class="form-group">
                                <label class="form-label">Số CCCD / Mã định danh</label>
                                <input type="text" name="id_card_number" class="form-control" placeholder="12 chữ số CCCD" value="<?= htmlspecialchars($profile['id_card_number'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Trình độ học vấn</label>
                                <select name="education_level" class="form-control">
                                    <option value="">-- Chọn trình độ --</option>
                                    <option value="Đại học" <?= ($profile['education_level'] ?? '') === 'Đại học' ? 'selected' : '' ?>>Đại học</option>
                                    <option value="Cao đẳng" <?= ($profile['education_level'] ?? '') === 'Cao đẳng' ? 'selected' : '' ?>>Cao đẳng</option>
                                    <option value="Trung cấp" <?= ($profile['education_level'] ?? '') === 'Trung cấp' ? 'selected' : '' ?>>Trung cấp / Nghề</option>
                                    <option value="THPT" <?= ($profile['education_level'] ?? '') === 'THPT' ? 'selected' : '' ?>>Tốt nghiệp THPT</option>
                                    <option value="Sau đại học" <?= ($profile['education_level'] ?? '') === 'Sau đại học' ? 'selected' : '' ?>>Sau đại học (ThS, TS)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Vị trí / Chức danh mong muốn</label>
                                <input type="text" name="desired_position" class="form-control" placeholder="Kế toán kho, Barista, Bán hàng..." value="<?= htmlspecialchars($profile['desired_position'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Mức lương kỳ vọng</label>
                                <div class="register-salary-wrap">
                                    <input type="text"
                                           inputmode="numeric"
                                           id="step2_expected_salary"
                                           name="expected_salary"
                                           class="form-control register-salary-input"
                                           placeholder="8.000.000"
                                           value="<?= !empty($profile['expected_salary']) ? number_format((float)$profile['expected_salary'], 0, ',', '.') : '' ?>"
                                           oninput="formatRegisterSalary(this)">
                                    <span class="register-salary-unit">VNĐ</span>
                                </div>
                            </div>
                        </div>

                        <!-- Hàng 3: Hình thức làm việc ưu tiên + Khu vực ưu tiên (Tỉnh/TP + Phường/Xã) -->
                        <div class="form-row register-pref-row">
                            <div class="form-group">
                                <label class="form-label">Hình thức làm việc ưu tiên</label>
                                <div class="register-work-type-list" id="regWorkTypeChecklist" role="group" aria-label="Hình thức làm việc ưu tiên">
                                    <?php foreach ($workTypeOptions as $typeValue => $typeLabel):
                                        $isChecked = in_array($typeValue, $selectedWorkTypes, true);
                                    ?>
                                        <label class="register-work-type-pill">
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
                                <input type="hidden" name="preferred_location" id="step2_preferred_location" value="<?= htmlspecialchars($profile['preferred_location'] ?? '') ?>">
                                <div class="register-loc-pair">
                                    <select id="reg_pref_province_select" class="form-control" aria-label="Tỉnh / Thành phố ưu tiên">
                                        <option value="">-- Tỉnh / Thành phố --</option>
                                    </select>
                                    <select id="reg_pref_ward_select" class="form-control" aria-label="Phường / Xã ưu tiên">
                                        <option value="">Toàn bộ tỉnh / TP</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Hàng 4: Địa chỉ thường trú và nơi ở hiện tại -->
                        <div class="form-group">
                            <label class="form-label">Địa chỉ thường trú và nơi ở hiện tại</label>
                            <input type="hidden" name="address" id="step2_address" value="<?= htmlspecialchars($profile['address'] ?? '') ?>">
                            <div class="register-address-grid">
                                <input type="text" id="reg_addr_street_input" class="form-control" placeholder="Số nhà, tên đường / hẻm...">
                                <select id="reg_addr_province_select" class="form-control" aria-label="Tỉnh / Thành phố thường trú">
                                    <option value="">-- Tỉnh / Thành phố --</option>
                                </select>
                                <select id="reg_addr_ward_select" class="form-control" aria-label="Phường / Xã thường trú">
                                    <option value="">-- Phường / Xã --</option>
                                </select>
                            </div>
                        </div>

                        <!-- Hàng 5: Kỹ năng chuyên môn, Số năm kinh nghiệm, Giới thiệu bản thân -->
                        <div class="form-row register-skills-exp-row">
                            <div class="form-group">
                                <label class="form-label">Kỹ năng chuyên môn và năng khiếu</label>
                                <input type="text" name="skills" id="step2_skills_input" class="form-control" placeholder="Tin học văn phòng, Bán hàng, Tiếng Anh..." value="<?= htmlspecialchars($profile['skills'] ?? '') ?>">
                                <div class="skill-tags-cloud">
                                    <span class="skill-tag-item" onclick="addSkillTag('Tin học văn phòng')">+ Tin học văn phòng</span>
                                    <span class="skill-tag-item" onclick="addSkillTag('Giao tiếp tốt')">+ Giao tiếp tốt</span>
                                    <span class="skill-tag-item" onclick="addSkillTag('Làm việc nhóm')">+ Làm việc nhóm</span>
                                    <span class="skill-tag-item" onclick="addSkillTag('Tiếng Anh')">+ Tiếng Anh</span>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Số năm kinh nghiệm</label>
                                <select name="experience_years" class="form-control">
                                    <option value="0" <?= intval($profile['experience_years'] ?? 0) === 0 ? 'selected' : '' ?>>Chưa có / Mới tốt nghiệp</option>
                                    <option value="1" <?= intval($profile['experience_years'] ?? 0) === 1 ? 'selected' : '' ?>>Dưới 1 năm</option>
                                    <option value="2" <?= intval($profile['experience_years'] ?? 0) === 2 ? 'selected' : '' ?>>1 - 2 năm</option>
                                    <option value="3" <?= intval($profile['experience_years'] ?? 0) === 3 ? 'selected' : '' ?>>3 - 5 năm</option>
                                    <option value="5" <?= intval($profile['experience_years'] ?? 0) >= 5 ? 'selected' : '' ?>>Trên 5 năm</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Giới thiệu bản thân</label>
                                <input type="text" name="bio" class="form-control" placeholder="Tóm tắt ngắn kinh nghiệm, mục tiêu..." value="<?= htmlspecialchars($profile['bio'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <!-- NỘI DUNG CHO NHÀ TUYỂN DỤNG (GIỐNG TRANG HỒ SƠ DOANH NGHIỆP) -->
                    <div id="step2-employer-fields" style="<?= ($currentRole === 'EMPLOYER_ADMIN') ? '' : 'display: none;' ?>">
                        <!-- Hàng 1: Tên doanh nghiệp, Loại hình, GPKD / MST -->
                        <div class="form-row register-emp-row-3">
                            <div class="form-group">
                                <label class="form-label">Tên doanh nghiệp / Cửa hàng *</label>
                                <input type="text" name="employer_name" id="step2_employer_name" class="form-control" placeholder="Công ty TNHH Giải pháp công nghệ..." value="<?= htmlspecialchars($profile['employer_name'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Loại hình doanh nghiệp</label>
                                <select name="employer_type" class="form-control">
                                    <option value="enterprise" <?= ($profile['employer_type'] ?? '') === 'enterprise' ? 'selected' : '' ?>>Doanh nghiệp lớn (Enterprise)</option>
                                    <option value="sme" <?= ($profile['employer_type'] ?? 'sme') === 'sme' ? 'selected' : '' ?>>Doanh nghiệp vừa và nhỏ (SME)</option>
                                    <option value="household" <?= ($profile['employer_type'] ?? '') === 'household' ? 'selected' : '' ?>>Hộ kinh doanh cá thể</option>
                                    <option value="startup" <?= ($profile['employer_type'] ?? '') === 'startup' ? 'selected' : '' ?>>Khởi nghiệp (Startup)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Số GPKD / Mã số thuế</label>
                                <input type="text" name="business_license_number" class="form-control" placeholder="Ví dụ: 3701234567" value="<?= htmlspecialchars($profile['business_license_number'] ?? '') ?>">
                            </div>
                        </div>

                        <!-- Hàng 2: Người đại diện, Lĩnh vực, Hotline -->
                        <div class="form-row register-grid-3">
                            <div class="form-group">
                                <label class="form-label">Người đại diện pháp luật</label>
                                <input type="text" name="representative_name" class="form-control" placeholder="Họ và tên người đại diện" value="<?= htmlspecialchars($profile['representative_name'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Lĩnh vực hoạt động</label>
                                <input type="text" name="business_field" class="form-control" placeholder="F&B, Bán lẻ, Sản xuất, CNTT..." value="<?= htmlspecialchars($profile['business_field'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Số điện thoại Hotline</label>
                                <input type="text" name="phone_number" id="step2_employer_phone" class="form-control" placeholder="Ví dụ: 0274.3888.999" value="<?= htmlspecialchars($profile['phone_number'] ?? '') ?>">
                            </div>
                        </div>

                        <!-- Hàng 3: Email tuyển dụng, Website, Google Maps -->
                        <div class="form-row register-grid-3">
                            <div class="form-group">
                                <label class="form-label">Email liên hệ tuyển dụng</label>
                                <input type="email" name="contact_email" id="step2_employer_email" class="form-control" placeholder="tuyendung@company.vn" value="<?= htmlspecialchars($profile['contact_email'] ?? ($draftData['email'] ?? '')) ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Website doanh nghiệp</label>
                                <input type="url" name="website_url" class="form-control" placeholder="https://..." value="<?= htmlspecialchars($profile['website_url'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Link vị trí Google Maps</label>
                                <input type="url" name="map_url" class="form-control" placeholder="https://maps.google.com/..." value="<?= htmlspecialchars($profile['map_url'] ?? '') ?>">
                            </div>
                        </div>

                        <!-- Hàng 4: Địa chỉ trụ sở (Số nhà chi tiết + Tỉnh/TP + Phường/Xã) -->
                        <div class="form-group">
                            <label class="form-label">Địa chỉ trụ sở</label>
                            <input type="hidden" name="address" id="step2_employer_address" value="<?= htmlspecialchars($profile['address'] ?? '') ?>">
                            <div class="register-address-grid">
                                <input type="text" id="reg_emp_addr_street_input" class="form-control" placeholder="Số nhà, tên đường / tòa nhà...">
                                <select id="reg_emp_addr_province_select" class="form-control" aria-label="Tỉnh / Thành phố trụ sở">
                                    <option value="">-- Tỉnh / Thành phố --</option>
                                </select>
                                <select id="reg_emp_addr_ward_select" class="form-control" aria-label="Phường / Xã trụ sở">
                                    <option value="">-- Phường / Xã --</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="register-step2-actions">
                        <button type="button" id="btn-back-step-1" class="btn btn-secondary register-nav-btn">
                            Trước
                        </button>
                        <button type="submit" id="btn-submit-step-2" class="btn btn-primary register-nav-btn">
                            Tiếp
                        </button>
                    </div>
                </form>
            </div>

            <!-- ============================================================= -->
            <!-- BƯỚC 3: HOÀN TẤT                                               -->
            <!-- ============================================================= -->
            <div class="wizard-step-panel <?= $initialStep === 3 ? 'active' : '' ?>" id="wizard-panel-3">
                <div class="celebration-box">
                    <div class="celebration-icon"><?= icon('award', '', 42) ?></div>
                    <h2 class="celebration-title">Chào mừng bạn đến với JobLink!</h2>
                    <p class="celebration-subtitle">Tài khoản và hồ sơ của bạn đã được khởi tạo thành công trên hệ thống tuyển dụng việc làm uy tín.</p>

                    <div class="user-identity-card">
                        <div class="identity-stat-item">
                            <div class="identity-stat-label">Tài khoản</div>
                            <div class="identity-stat-val" id="res-display-name"><?= htmlspecialchars($currentUser['display_name'] ?? 'Thành viên mới') ?></div>
                        </div>
                        <div class="identity-stat-item">
                            <div class="identity-stat-label">Mã định danh</div>
                            <div class="identity-stat-val" id="res-account-id"><?= $currentRole === 'JOB_SEEKER' ? formatId('seeker', $currentUser['account_id'] ?? 1) : formatId('employer', $currentUser['account_id'] ?? 1) ?></div>
                        </div>
                        <div class="identity-stat-item">
                            <div class="identity-stat-label">Điểm uy tín khởi đầu</div>
                            <div class="identity-stat-val register-trust-val">100/100 <?= icon('star_fill', '', 14) ?></div>
                        </div>
                    </div>

                    <div class="action-buttons-group">
                        <a href="<?= $currentRole === 'JOB_SEEKER' ? url('/jobs?ai_recommend=1') : url('/employer/jobs/create') ?>" id="btn-action-primary" class="btn btn-primary register-finish-primary">
                            <?= $currentRole === 'JOB_SEEKER' ? 'Khám phá việc làm phù hợp gợi ý từ AI' : 'Đăng tin tuyển dụng đầu tiên ngay' ?>
                        </a>
                        <a href="<?= $currentRole === 'JOB_SEEKER' ? url('/seeker/dashboard') : url('/employer/dashboard') ?>" id="btn-action-secondary" class="btn btn-secondary register-finish-secondary">
                            Vào bảng điều khiển của tôi
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function fitRegisterCardToViewport() {
    const wrapper = document.getElementById('register-wizard-wrapper');
    const card = document.getElementById('register-card');
    if (!wrapper || !card) return;

    // Trên thiết bị di động (<= 900px) giữ nguyên kích thước tự nhiên để nhập liệu dễ dàng
    if (window.innerWidth <= 900) {
        card.style.transform = '';
        card.style.transformOrigin = '';
        wrapper.style.height = '';
        return;
    }

    card.style.transform = '';
    card.style.transformOrigin = '';
    wrapper.style.height = '';

    const navbar = document.querySelector('header.navbar');
    const navH = (navbar && window.getComputedStyle(navbar).display !== 'none')
        ? navbar.getBoundingClientRect().height
        : 0;
    const availH = window.innerHeight - navH - 20;
    const cardH = card.offsetHeight;

    if (availH > 0 && cardH > availH) {
        const scale = Math.max(0.7, Math.min(1, availH / cardH));
        card.style.transformOrigin = 'top center';
        card.style.transform = 'scale(' + scale.toFixed(4) + ')';
        wrapper.style.height = Math.ceil(cardH * scale) + 'px';
    }
}

function formatRegisterSalary(input) {
    const raw = input.value.replace(/\D/g, '');
    input.value = raw ? raw.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
}

function syncStep2RoleFields(role) {
    const seekerBox = document.getElementById('step2-seeker-fields');
    const employerBox = document.getElementById('step2-employer-fields');
    const isSeeker = (role === 'JOB_SEEKER');

    if (seekerBox) {
        seekerBox.style.display = isSeeker ? 'block' : 'none';
        seekerBox.querySelectorAll('input, select, textarea').forEach(el => {
            el.disabled = !isSeeker;
        });
    }
    if (employerBox) {
        employerBox.style.display = isSeeker ? 'none' : 'block';
        employerBox.querySelectorAll('input, select, textarea').forEach(el => {
            el.disabled = isSeeker;
        });
    }
}

function selectRole(role) {
    document.getElementById('input_role_type').value = role;
    document.querySelectorAll('.role-card-btn').forEach(btn => {
        if (btn.getAttribute('data-role') === role) {
            btn.classList.add('selected');
        } else {
            btn.classList.remove('selected');
        }
    });

    const usernameLabel = document.getElementById('username_label');
    const usernameInput = document.getElementById('input_username');

    if (role === 'JOB_SEEKER') {
        if (usernameLabel) usernameLabel.innerText = 'Số điện thoại đăng nhập (Tên tài khoản) *';
        if (usernameInput) {
            usernameInput.type = 'tel';
            usernameInput.placeholder = '';
            usernameInput.maxLength = 10;
            usernameInput.value = usernameInput.value.replace(/[^0-9]/g, '').slice(0, 10);
        }
    } else {
        if (usernameLabel) usernameLabel.innerText = 'Tên tài khoản doanh nghiệp *';
        if (usernameInput) {
            usernameInput.type = 'text';
            usernameInput.placeholder = '';
            usernameInput.maxLength = 30;
        }
    }

    syncStep2RoleFields(role);
    requestAnimationFrame(fitRegisterCardToViewport);
}

function initRegisterVnLocations() {
    const locations = Array.isArray(window.VN_LOCATIONS_V2) ? window.VN_LOCATIONS_V2 : [];
    if (locations.length === 0) return;

    const syncFns = [];

    function findProv(code) {
        const num = parseInt(code, 10);
        return locations.find(p => p.c === num) || null;
    }

    function fillProvinces(selectEl) {
        if (!selectEl) return;
        const firstOpt = selectEl.options[0];
        selectEl.innerHTML = '';
        if (firstOpt) selectEl.appendChild(firstOpt);
        locations.forEach(p => {
            const opt = document.createElement('option');
            opt.value = String(p.c);
            opt.textContent = p.n;
            selectEl.appendChild(opt);
        });
    }

    function fillWards(provCode, wardEl, defaultText) {
        if (!wardEl) return;
        wardEl.innerHTML = '';
        const def = document.createElement('option');
        def.value = '';
        def.textContent = defaultText;
        wardEl.appendChild(def);
        const prov = findProv(provCode);
        if (prov && Array.isArray(prov.w)) {
            prov.w.forEach(w => {
                const opt = document.createElement('option');
                opt.value = w.n;
                opt.textContent = w.n;
                wardEl.appendChild(opt);
            });
        }
    }

    function bindAddressGroup(hiddenEl, streetEl, provEl, wardEl) {
        if (!hiddenEl || !provEl || !wardEl) return;
        fillProvinces(provEl);

        function sync() {
            const parts = [];
            const street = streetEl ? streetEl.value.trim() : '';
            if (street) parts.push(street);
            if (wardEl.value) parts.push(wardEl.value);
            const prov = findProv(provEl.value);
            if (prov) parts.push(prov.n);
            hiddenEl.value = parts.join(', ');
        }

        // Khôi phục giá trị địa chỉ có sẵn (nếu có) thành 3 phần: Số nhà/đường, Tỉnh/TP, Phường/Xã
        const initialVal = (hiddenEl.value || '').trim();
        if (initialVal) {
            const parts = initialVal.split(',').map(s => s.trim()).filter(Boolean);
            let matchedProv = null;
            if (parts.length > 0) {
                const last = parts[parts.length - 1].toLowerCase();
                matchedProv = locations.find(p => p.n.toLowerCase() === last) || null;
            }
            if (matchedProv) {
                provEl.value = String(matchedProv.c);
                fillWards(matchedProv.c, wardEl, '-- Phường / Xã --');
                parts.pop();
                if (parts.length > 0 && Array.isArray(matchedProv.w)) {
                    const wardCandidate = parts[parts.length - 1].toLowerCase();
                    const matchedWard = matchedProv.w.find(w => w.n.toLowerCase() === wardCandidate);
                    if (matchedWard) {
                        wardEl.value = matchedWard.n;
                        parts.pop();
                    }
                }
                if (streetEl) streetEl.value = parts.join(', ');
            } else if (streetEl) {
                streetEl.value = initialVal;
            }
        }

        provEl.addEventListener('change', () => {
            fillWards(provEl.value, wardEl, '-- Phường / Xã --');
            sync();
        });
        wardEl.addEventListener('change', sync);
        if (streetEl) streetEl.addEventListener('input', sync);

        syncFns.push(sync);
    }

    // 1. Khu vực làm việc ưu tiên (Người lao động)
    const prefHidden = document.getElementById('step2_preferred_location');
    const prefProv = document.getElementById('reg_pref_province_select');
    const prefWard = document.getElementById('reg_pref_ward_select');
    if (prefProv && prefWard) {
        fillProvinces(prefProv);
        const syncPref = () => {
            if (!prefHidden) return;
            const prov = findProv(prefProv.value);
            if (!prov) prefHidden.value = '';
            else if (!prefWard.value) prefHidden.value = 'Toàn bộ ' + prov.n;
            else prefHidden.value = prefWard.value + ', ' + prov.n;
        };
        prefProv.addEventListener('change', () => {
            fillWards(prefProv.value, prefWard, 'Toàn bộ tỉnh / TP');
            syncPref();
        });
        prefWard.addEventListener('change', syncPref);
        syncFns.push(syncPref);
    }

    // 2. Địa chỉ thường trú và nơi ở hiện tại (Người lao động)
    bindAddressGroup(
        document.getElementById('step2_address'),
        document.getElementById('reg_addr_street_input'),
        document.getElementById('reg_addr_province_select'),
        document.getElementById('reg_addr_ward_select')
    );

    // 3. Địa chỉ trụ sở (Nhà tuyển dụng)
    bindAddressGroup(
        document.getElementById('step2_employer_address'),
        document.getElementById('reg_emp_addr_street_input'),
        document.getElementById('reg_emp_addr_province_select'),
        document.getElementById('reg_emp_addr_ward_select')
    );

    window.syncRegisterLocationFields = function() {
        syncFns.forEach(fn => {
            try { fn(); } catch (e) {}
        });
    };
}

document.addEventListener('DOMContentLoaded', () => {
    const initialRole = document.getElementById('input_role_type')?.value || 'JOB_SEEKER';
    syncStep2RoleFields(initialRole);
    initRegisterVnLocations();

    const usernameInput = document.getElementById('input_username');
    if (usernameInput) {
        usernameInput.addEventListener('input', function() {
            const role = document.getElementById('input_role_type')?.value || 'JOB_SEEKER';
            if (role === 'JOB_SEEKER') {
                this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);
            }
        });
    }

    fitRegisterCardToViewport();
    window.addEventListener('resize', fitRegisterCardToViewport);

    const cardBody = document.querySelector('.wizard-card-body');
    if (cardBody && typeof MutationObserver !== 'undefined') {
        const observer = new MutationObserver(() => requestAnimationFrame(fitRegisterCardToViewport));
        observer.observe(cardBody, { attributes: true, subtree: true, attributeFilter: ['class', 'style'] });
    }
});

function addSkillTag(tag) {
    const input = document.getElementById('step2_skills_input');
    if (!input) return;
    let current = input.value.trim();
    let tags = current ? current.split(',').map(s => s.trim()).filter(Boolean) : [];
    if (!tags.includes(tag)) {
        tags.push(tag);
        input.value = tags.join(', ');
    }
}
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main_layout.php';
?>
