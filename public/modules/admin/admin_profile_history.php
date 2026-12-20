<?php
ob_start();
$searchVal = htmlspecialchars($search ?? '');
$targetTypeVal = $targetType ?? '';
$changeTypeVal = $changeType ?? '';
$sortVal = $sort ?? 'newest';
$logs = $result['data'] ?? [];
$totalLogs = $result['total'] ?? 0;
$totalPages = $result['pages'] ?? 1;
$currentPage = $result['current_page'] ?? 1;

// Đếm thống kê nhanh từ CSDL trong 1 câu truy vấn gộp duy nhất (thay vì 5 câu COUNT rời rạc)
$db = Database::getConnection();
$kpiRow = $db ? $db->query("
    SELECT
        COUNT(*) AS total_all,
        COALESCE(SUM(target_type = 'SEEKER'), 0) AS total_seeker,
        COALESCE(SUM(target_type = 'EMPLOYER'), 0) AS total_employer,
        COALESCE(SUM(change_type = 'ADMIN_UPDATE'), 0) AS total_admin,
        COALESCE(SUM(change_type = 'SELF_UPDATE'), 0) AS total_self
    FROM profile_change_logs
")->fetch(PDO::FETCH_ASSOC) : [];
$totalAll = (int)($kpiRow['total_all'] ?? 0);
$totalSeeker = (int)($kpiRow['total_seeker'] ?? 0);
$totalEmployer = (int)($kpiRow['total_employer'] ?? 0);
$totalAdminChanges = (int)($kpiRow['total_admin'] ?? 0);
$totalSelfChanges = (int)($kpiRow['total_self'] ?? 0);
?>

<style>
.history-compact-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.86rem;
    margin: 0;
}
.history-compact-table th {
    padding: 0.72rem 0.9rem;
    background: #f1f5f9;
    border-bottom: 2px solid #cbd5e1;
    color: #334155;
    font-weight: 700;
    text-align: left;
    white-space: nowrap;
}
.history-compact-table td {
    padding: 0.62rem 0.9rem;
    border-bottom: 1px solid #e2e8f0;
    vertical-align: middle;
    white-space: nowrap;
}
.history-compact-table tbody tr {
    transition: background-color 0.14s ease;
}
.history-compact-table tbody tr:hover {
    background: #f8fafc;
}
.history-cell-truncate {
    display: inline-block;
    max-width: 240px;
    overflow: hidden;
    text-overflow: ellipsis;
    vertical-align: middle;
    white-space: nowrap;
}
.history-actor-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.2rem 0.6rem;
    border-radius: 999px;
    font-size: 0.76rem;
    font-weight: 700;
    line-height: 1.25;
    white-space: nowrap;
}
.history-actor-self {
    background: #e0f2fe;
    color: #0369a1;
    border: 1px solid #bae6fd;
}
.history-actor-admin {
    background: #fee2e2;
    color: #b91c1c;
    border: 1px solid #fecaca;
}
.btn-history-detail {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.3rem;
    padding: 0.32rem 0.68rem;
    font-size: 0.78rem;
    font-weight: 600;
    border-radius: 6px;
    cursor: pointer;
    line-height: 1.1;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #334155;
    font-family: inherit;
    white-space: nowrap;
    transition: all 0.15s ease;
}
.btn-history-detail:hover {
    background: #f0fdfa;
    border-color: #0d9488;
    color: #0f766e;
}

/* Modal Chi tiết lịch sử thay đổi */
.history-modal-backdrop {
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
.history-modal-backdrop.is-open {
    display: flex;
}
.history-modal-box {
    background: #ffffff;
    border-radius: 16px;
    width: 100%;
    max-width: 680px;
    max-height: 90vh;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    border: 1px solid #e2e8f0;
    box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.3);
}
.history-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem 1.35rem;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}
.history-modal-header h3 {
    margin: 0;
    font-size: 1.05rem;
    font-weight: 800;
    color: #0f172a;
    display: flex;
    align-items: center;
    gap: 0.45rem;
}
.history-modal-close {
    border: none;
    background: transparent;
    font-size: 1.45rem;
    color: #64748b;
    cursor: pointer;
    line-height: 1;
    padding: 0 4px;
}
.history-modal-close:hover { color: #0f172a; }
.history-modal-body {
    padding: 1.2rem 1.35rem;
    overflow-y: auto;
}
.history-meta-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.7rem;
    margin-bottom: 1rem;
}
.history-meta-item {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    padding: 0.6rem 0.8rem;
}
.history-meta-label {
    font-size: 0.72rem;
    font-weight: 700;
    color: #64748b;
    margin-bottom: 0.2rem;
}
.history-meta-value {
    font-size: 0.88rem;
    font-weight: 700;
    color: #0f172a;
    word-break: break-word;
}
.history-diff-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.85rem;
}
.history-diff-card {
    border-radius: 10px;
    padding: 0.85rem 1rem;
    display: flex;
    flex-direction: column;
    gap: 0.4rem;
}
.history-diff-old {
    background: #fff1f2;
    border: 1px solid #fecdd3;
}
.history-diff-new {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
}
.history-diff-title {
    font-size: 0.76rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.02em;
}
.history-diff-old .history-diff-title { color: #be123c; }
.history-diff-new .history-diff-title { color: #15803d; }
.history-diff-content {
    font-size: 0.86rem;
    line-height: 1.5;
    color: #0f172a;
    white-space: pre-wrap;
    word-break: break-word;
    max-height: 220px;
    overflow-y: auto;
}
.history-modal-footer {
    padding: 0.85rem 1.35rem;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    display: flex;
    justify-content: flex-end;
}
@media (max-width: 640px) {
    .history-meta-grid,
    .history-diff-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<!-- ========================================================================= -->
<!-- 1. HEADER VÀ GIỚI THIỆU NHẬT KÝ THAY ĐỔI HỒ SƠ                             -->
<!-- ========================================================================= -->
<div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
    <div>
        <h1 style="font-size: 1.55rem; font-weight: 800; color: var(--dark); display: flex; align-items: center; gap: 0.5rem; margin: 0;">
            <?= icon('clock', 'text-primary', 24) ?> Nhật ký Thay đổi thông tin
        </h1>
    </div>
    <div style="display: flex; gap: 0.5rem;">
        <a href="<?= url('/admin/accounts') ?>" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 0.4rem; font-weight: 600;">
            <?= icon('nav_accounts_id', '', 15) ?> <span>Quản lý tài khoản</span>
        </a>
    </div>
</div>

<!-- ========================================================================= -->
<!-- 2. THẺ CHỈ SỐ KPI TỔNG HỢP                                                -->
<!-- ========================================================================= -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 0.9rem; margin-bottom: 1.35rem;">
    <div class="card" style="padding: 1rem 1.15rem; border-left: 4px solid #0d9488;">
        <div style="font-size: 0.8rem; color: #64748b; font-weight: 600;">Tổng lượt thay đổi</div>
        <div style="font-size: 1.65rem; font-weight: 800; color: #0f172a; margin-top: 0.15rem;">
            <?= number_format($totalAll) ?>
        </div>
        <div style="font-size: 0.74rem; color: #0d9488;">Lưu vết toàn bộ hệ thống</div>
    </div>

    <div class="card" style="padding: 1rem 1.15rem; border-left: 4px solid #0284c7;">
        <div style="font-size: 0.8rem; color: #64748b; font-weight: 600;">Hồ sơ người lao động</div>
        <div style="font-size: 1.65rem; font-weight: 800; color: #0284c7; margin-top: 0.15rem;">
            <?= number_format($totalSeeker) ?>
        </div>
        <div style="font-size: 0.74rem; color: #0369a1;">Thông tin NLĐ đã thay đổi</div>
    </div>

    <div class="card" style="padding: 1rem 1.15rem; border-left: 4px solid #b45309;">
        <div style="font-size: 0.8rem; color: #64748b; font-weight: 600;">Hồ sơ nhà tuyển dụng</div>
        <div style="font-size: 1.65rem; font-weight: 800; color: #b45309; margin-top: 0.15rem;">
            <?= number_format($totalEmployer) ?>
        </div>
        <div style="font-size: 0.74rem; color: #92400e;">Thông tin công ty đã thay đổi</div>
    </div>

    <div class="card" style="padding: 1rem 1.15rem; border-left: 4px solid #dc2626;">
        <div style="font-size: 0.8rem; color: #64748b; font-weight: 600;">Ban quản trị can thiệp</div>
        <div style="font-size: 1.65rem; font-weight: 800; color: #dc2626; margin-top: 0.15rem;">
            <?= number_format($totalAdminChanges) ?>
        </div>
        <div style="font-size: 0.74rem; color: #b91c1c;">Bị Admin / QTV sửa trực tiếp</div>
    </div>

    <div class="card" style="padding: 1rem 1.15rem; border-left: 4px solid #16a34a;">
        <div style="font-size: 0.8rem; color: #64748b; font-weight: 600;">Người dùng tự thay đổi</div>
        <div style="font-size: 1.65rem; font-weight: 800; color: #16a34a; margin-top: 0.15rem;">
            <?= number_format($totalSelfChanges) ?>
        </div>
        <div style="font-size: 0.74rem; color: #15803d;">Thao tác cá nhân / doanh nghiệp</div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- 3. THANH BỘ LỌC VÀ TÌM KIẾM                                               -->
<!-- ========================================================================= -->
<div class="card" style="padding: 1rem 1.15rem; margin-bottom: 1.25rem;">
    <form action="<?= url('/admin/profile-history') ?>" method="GET" style="display: flex; gap: 0.7rem; flex-wrap: wrap; align-items: center;">
        <?php if (!empty($_GET['embedded'])): ?>
            <input type="hidden" name="embedded" value="1">
        <?php endif; ?>
        <div style="flex: 1; min-width: 240px;">
            <input type="text" name="q" value="<?= $searchVal ?>" class="form-control" placeholder="Tìm theo tên hồ sơ, tên trường, tài khoản thực hiện..." style="border-radius: 8px; height: 38px; padding: 0 0.8rem; font-size: 0.88rem; line-height: 1.4;">
        </div>

        <div style="min-width: 170px;">
            <select name="target_type" class="form-control" style="border-radius: 8px; height: 38px; padding: 0 0.75rem; font-size: 0.88rem; line-height: 1.4;" onchange="this.form.submit()">
                <option value="">-- Loại đối tượng --</option>
                <option value="SEEKER" <?= $targetTypeVal === 'SEEKER' ? 'selected' : '' ?>>Người lao động</option>
                <option value="EMPLOYER" <?= $targetTypeVal === 'EMPLOYER' ? 'selected' : '' ?>>Nhà tuyển dụng</option>
            </select>
        </div>

        <div style="min-width: 170px;">
            <select name="change_type" class="form-control" style="border-radius: 8px; height: 38px; padding: 0 0.75rem; font-size: 0.88rem; line-height: 1.4;" onchange="this.form.submit()">
                <option value="">-- Người thay đổi --</option>
                <option value="SELF_UPDATE" <?= $changeTypeVal === 'SELF_UPDATE' ? 'selected' : '' ?>>Tự thay đổi</option>
                <option value="ADMIN_UPDATE" <?= $changeTypeVal === 'ADMIN_UPDATE' ? 'selected' : '' ?>>Ban quản trị</option>
            </select>
        </div>

        <div style="min-width: 175px;">
            <select name="sort" class="form-control" style="border-radius: 8px; height: 38px; padding: 0 0.75rem; font-size: 0.88rem; line-height: 1.4;" onchange="this.form.submit()">
                <option value="newest" <?= $sortVal === 'newest' ? 'selected' : '' ?>>Sắp xếp: Mới nhất</option>
                <option value="oldest" <?= $sortVal === 'oldest' ? 'selected' : '' ?>>Cũ nhất</option>
                <option value="target_asc" <?= $sortVal === 'target_asc' ? 'selected' : '' ?>>Người được sửa (A → Z)</option>
                <option value="field_asc" <?= $sortVal === 'field_asc' ? 'selected' : '' ?>>Trường thay đổi (A → Z)</option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary btn-sm" style="height: 38px; padding: 0 1rem; font-weight: 700; border-radius: 8px; display: inline-flex; align-items: center; gap: 0.4rem;">
            <?= icon('search', '', 14) ?> <span>Tìm kiếm</span>
        </button>

        <?php if (!empty($searchVal) || !empty($targetTypeVal) || !empty($changeTypeVal) || $sortVal !== 'newest'): ?>
            <a href="<?= url('/admin/profile-history') . (!empty($_GET['embedded']) ? '?embedded=1' : '') ?>" class="btn btn-outline btn-sm" style="height: 38px; padding: 0 0.9rem; border-radius: 8px;">Đặt lại</a>
        <?php endif; ?>
    </form>
</div>

<!-- ========================================================================= -->
<!-- 4. BẢNG DỮ LIỆU AUDIT TRAIL (GỌN 1 DÒNG / BẢN GHI)                        -->
<!-- ========================================================================= -->
<?php if (empty($logs)): ?>
    <div class="table-responsive adm-fullheight-table" style="text-align: center; padding: 3.25rem 1rem; color: #64748b;">
        <h4 style="color: #334155; font-weight: 700; margin: 0 0 0.3rem;">Không tìm thấy lịch sử thay đổi nào!</h4>
        <p style="font-size: 0.86rem; margin: 0;">Khi Người lao động hoặc Nhà tuyển dụng cập nhật hồ sơ, mọi thay đổi sẽ xuất hiện tại đây.</p>
    </div>
<?php else: ?>
    <div class="table-responsive adm-fullheight-table">
        <table class="history-compact-table">
                <thead>
                    <tr>
                        <th style="width: 72px;">Mã</th>
                        <th style="width: 96px;">Giờ</th>
                        <th style="width: 120px;">Ngày tháng năm</th>
                        <th>Người được sửa</th>
                        <th>Trường thay đổi</th>
                        <th>Người thay đổi</th>
                        <th style="width: 105px; text-align: right;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $historyDetailMap = [];
                    foreach ($logs as $log):
                        $logId = intval($log['log_id']);
                        $ts = strtotime($log['created_at']);
                        $timeStr = $ts ? date('H:i:s', $ts) : '—';
                        $dateStr = $ts ? date('d/m/Y', $ts) : '—';
                        $isSelf = ($log['change_type'] === 'SELF_UPDATE');
                        $targetName = $log['target_display_name'] ?: ($log['target_username'] ?? ('Tài khoản #' . $log['target_account_id']));
                        $targetTypeLabel = ($log['target_type'] === 'SEEKER')
                            ? 'Người lao động'
                            : (($log['target_type'] === 'EMPLOYER')
                                ? 'Nhà tuyển dụng'
                                : (($log['target_type'] === 'ACCOUNT') ? 'Tài khoản' : 'Nhân viên'));
                        $fieldTitle = $log['field_label'] ?: $log['field_name'];

                        $actorCode = trim((string)($log['actor_username'] ?? ''));
                        if ($actorCode === '') {
                            $actorCode = trim((string)($log['changed_by_name'] ?? ''));
                            $actorCode = preg_replace('/^(Quản trị viên|Admin|Ban quản trị)\s*:\s*/iu', '', $actorCode);
                        }
                        if ($actorCode === '') {
                            $actorCode = 'ID#' . intval($log['changed_by_account_id'] ?? 0);
                        }
                        $actorDisplayTable = $isSelf
                            ? 'Tự thay đổi'
                            : ('Ban quản trị (' . $actorCode . ')');

                        $historyDetailMap[$logId] = [
                            'log_id'          => $logId,
                            'time'            => $timeStr,
                            'date'            => $dateStr,
                            'target_name'     => $targetName,
                            'target_type'     => $targetTypeLabel,
                            'target_username' => $log['target_username'] ?? '',
                            'target_email'    => $log['target_email'] ?? '',
                            'field_label'     => $fieldTitle,
                            'is_self'         => $isSelf,
                            'actor_label'     => $actorDisplayTable,
                            'actor_name'      => $log['changed_by_name'] ?? '',
                            'actor_username'  => $actorCode,
                            'actor_role'      => $log['actor_role_name'] ?? ($log['changed_by_role'] ?? ''),
                            'old_value'       => ($log['old_value'] !== null && $log['old_value'] !== '') ? $log['old_value'] : '(Trống)',
                            'new_value'       => ($log['new_value'] !== null && $log['new_value'] !== '') ? $log['new_value'] : '(Trống)',
                            'ip_address'      => $log['ip_address'] ?? '',
                            'change_summary'  => $log['change_summary'] ?? ''
                        ];
                    ?>
                        <tr>
                            <td style="font-weight: 700; color: #64748b;">#<?= $logId ?></td>
                            <td style="font-weight: 600; color: #334155; font-variant-numeric: tabular-nums;"><?= $timeStr ?></td>
                            <td style="font-weight: 600; color: #475569; font-variant-numeric: tabular-nums;"><?= $dateStr ?></td>
                            <td>
                                <span class="history-cell-truncate" style="font-weight: 700; color: #0f172a;" title="<?= htmlspecialchars($targetName . (!empty($log['target_username']) ? ' (@' . $log['target_username'] . ')' : '')) ?>">
                                    <?= htmlspecialchars($targetName) ?>
                                </span>
                            </td>
                            <td>
                                <span class="history-cell-truncate" style="font-weight: 600; color: #1e293b;" title="<?= htmlspecialchars($fieldTitle) ?>">
                                    <?= htmlspecialchars($fieldTitle) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($isSelf): ?>
                                    <span class="history-actor-pill history-actor-self">Tự thay đổi</span>
                                <?php else: ?>
                                    <span class="history-actor-pill history-actor-admin"><?= htmlspecialchars($actorDisplayTable) ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right;">
                                <button type="button" class="btn-history-detail" onclick="openHistoryDetailModal(<?= $logId ?>)">
                                    <?= icon('eye', '', 13) ?>
                                    <span>Chi tiết</span>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- PHÂN TRANG -->
        <?php if ($totalPages > 1): ?>
            <div style="margin-top: 0.75rem; padding: 0.75rem 1.2rem; border: 1px solid #e2e8f0; border-radius: 10px; display: flex; justify-content: center; gap: 0.35rem; background: #ffffff;">
                <?php
                $pageQuery = [
                    'q' => $search ?? '',
                    'target_type' => $targetTypeVal,
                    'change_type' => $changeTypeVal,
                    'sort' => $sortVal
                ];
                if (!empty($_GET['embedded'])) {
                    $pageQuery['embedded'] = '1';
                }
                $baseUrl = url('/admin/profile-history') . '?' . http_build_query($pageQuery) . '&page=';
                ?>
                <?php if ($currentPage > 1): ?>
                    <a href="<?= $baseUrl . ($currentPage - 1) ?>" class="btn btn-sm btn-outline">&laquo; Trước</a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <?php if ($i == 1 || $i == $totalPages || ($i >= $currentPage - 2 && $i <= $currentPage + 2)): ?>
                        <a href="<?= $baseUrl . $i ?>" class="btn btn-sm <?= $i == $currentPage ? 'btn-primary' : 'btn-outline' ?>" style="font-weight: 700;">
                            <?= $i ?>
                        </a>
                    <?php elseif ($i == $currentPage - 3 || $i == $currentPage + 3): ?>
                        <span style="padding: 0.35rem 0.5rem; color: #94a3b8;">...</span>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($currentPage < $totalPages): ?>
                    <a href="<?= $baseUrl . ($currentPage + 1) ?>" class="btn btn-sm btn-outline">Sau &raquo;</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
<?php endif; ?>

<!-- ========================================================================= -->
<!-- 5. MODAL CHI TIẾT THAY ĐỔI (TOÀN BỘ THÔNG TIN + NỘI DUNG CŨ & MỚI)        -->
<!-- ========================================================================= -->
<div class="history-modal-backdrop" id="historyDetailModal">
    <div class="history-modal-box">
        <div class="history-modal-header">
            <h3><?= icon('clock', '', 17) ?> <span id="hd_modal_title">Chi tiết lịch sử thay đổi</span></h3>
            <button type="button" class="history-modal-close" onclick="closeHistoryDetailModal()">&times;</button>
        </div>
        <div class="history-modal-body">
            <div class="history-meta-grid">
                <div class="history-meta-item">
                    <div class="history-meta-label">Mã log & Thời gian</div>
                    <div class="history-meta-value" id="hd_code_time">—</div>
                </div>
                <div class="history-meta-item">
                    <div class="history-meta-label">Trường thay đổi</div>
                    <div class="history-meta-value" id="hd_field_label">—</div>
                </div>
                <div class="history-meta-item">
                    <div class="history-meta-label">Hồ sơ được sửa</div>
                    <div class="history-meta-value" id="hd_target_info">—</div>
                </div>
                <div class="history-meta-item">
                    <div class="history-meta-label">Người thay đổi</div>
                    <div class="history-meta-value" id="hd_actor_info">—</div>
                </div>
            </div>

            <div class="history-diff-grid">
                <div class="history-diff-card history-diff-old">
                    <div class="history-diff-title">Nội dung cũ</div>
                    <div class="history-diff-content" id="hd_old_value">—</div>
                </div>
                <div class="history-diff-card history-diff-new">
                    <div class="history-diff-title">Nội dung mới</div>
                    <div class="history-diff-content" id="hd_new_value">—</div>
                </div>
            </div>

            <div id="hd_extra_row" style="margin-top: 0.9rem; font-size: 0.78rem; color: #64748b; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
                <span id="hd_target_email"></span>
                <span id="hd_ip_addr"></span>
            </div>
        </div>
        <div class="history-modal-footer">
            <button type="button" class="btn btn-secondary btn-sm" onclick="closeHistoryDetailModal()" style="padding: 0.48rem 1.15rem;">Đóng</button>
        </div>
    </div>
</div>

<script>
const HISTORY_DETAIL_MAP = <?= json_encode($historyDetailMap ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

function openHistoryDetailModal(logId) {
    var item = HISTORY_DETAIL_MAP[logId] || HISTORY_DETAIL_MAP[String(logId)];
    if (!item) return;
    document.getElementById('hd_modal_title').textContent = 'Chi tiết thay đổi #' + item.log_id;
    document.getElementById('hd_code_time').textContent = '#' + item.log_id + '  •  ' + item.time + '  •  ' + item.date;
    document.getElementById('hd_field_label').textContent = item.field_label || '—';

    var targetText = item.target_name || '—';
    if (item.target_type) targetText += ' (' + item.target_type + ')';
    if (item.target_username) targetText += ' — @' + item.target_username;
    document.getElementById('hd_target_info').textContent = targetText;

    var actorEl = document.getElementById('hd_actor_info');
    if (item.is_self) {
        actorEl.innerHTML = '<span class="history-actor-pill history-actor-self">Tự thay đổi</span>';
    } else {
        var extraRole = item.actor_role ? (' • ' + item.actor_role) : '';
        actorEl.innerHTML = '<span class="history-actor-pill history-actor-admin">' + escapeHistoryHtml(item.actor_label) + '</span>'
            + (extraRole ? '<span style="font-size:0.78rem;color:#64748b;margin-left:6px;">' + escapeHistoryHtml(extraRole) + '</span>' : '');
    }

    document.getElementById('hd_old_value').textContent = item.old_value || '(Trống)';
    document.getElementById('hd_new_value').textContent = item.new_value || '(Trống)';

    document.getElementById('hd_target_email').textContent = item.target_email ? ('Email hồ sơ: ' + item.target_email) : '';
    document.getElementById('hd_ip_addr').textContent = item.ip_address ? ('Địa chỉ IP: ' + item.ip_address) : '';

    document.getElementById('historyDetailModal')?.classList.add('is-open');
}

function closeHistoryDetailModal() {
    document.getElementById('historyDetailModal')?.classList.remove('is-open');
}

function escapeHistoryHtml(str) {
    return String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

document.getElementById('historyDetailModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeHistoryDetailModal();
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeHistoryDetailModal();
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/admin_layout.php';
?>
