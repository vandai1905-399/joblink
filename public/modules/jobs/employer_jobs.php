<?php
$extraCss = ['css/applications/employer_applications.css'];
ob_start();
?>
<style>
    .ej-header-actions {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        flex-wrap: wrap;
    }

    .ej-create-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.5rem 0.95rem;
        font-size: 0.85rem;
        font-weight: 700;
        border-radius: 10px;
        background: #0d9488;
        border: 1px solid #0d9488;
        color: #ffffff;
        text-decoration: none;
        white-space: nowrap;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .ej-create-btn:hover {
        background: #0f766e;
        border-color: #0f766e;
        color: #ffffff;
    }

    .ej-job-title-link {
        display: block;
        max-width: 100%;
        color: #0f766e;
        font-weight: 700;
        font-size: 0.88rem;
        line-height: 1.35;
        text-decoration: none;
        margin-bottom: 0.2rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .ej-job-title-link:hover {
        color: #0d9488;
        text-decoration: underline;
    }

    .ej-job-title-link.is-muted {
        color: #1e293b;
    }

    .ej-job-meta-row {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        flex-wrap: nowrap;
        min-width: 0;
        max-width: 100%;
        overflow: hidden;
        font-size: 0.76rem;
        color: #64748b;
    }

    .ej-code-pill {
        flex-shrink: 0;
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 0.71rem;
        font-weight: 700;
        color: #0f766e;
        background: #f0fdfa;
        border: 1px solid #ccfbf1;
        padding: 1px 6px;
        border-radius: 5px;
        white-space: nowrap;
    }

    .ej-addr-text {
        display: inline-flex;
        align-items: center;
        gap: 0.22rem;
        min-width: 0;
        flex: 1;
        overflow: hidden;
    }

    .ej-addr-text svg {
        flex-shrink: 0;
        color: #94a3b8;
    }

    .ej-addr-text span {
        display: block;
        min-width: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Khung liền mạch gộp tiêu đề danh sách, bộ lọc và bảng */
    .ej-unified-card {
        width: 100%;
        max-width: 100%;
        overflow: hidden;
    }

    .ej-filter-bar {
        padding: 0.85rem 1.15rem;
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
    }

    .ej-filter-bar .app-filter-form {
        display: flex;
        align-items: flex-end;
        gap: 0.75rem;
        flex-wrap: wrap;
    }

    .ej-filter-bar .app-filter-field {
        min-width: 0;
    }

    /* Bảng luôn nằm trọn trong khung, không cuộn ngang */
    .app-table-wrap.ej-table-wrap {
        width: 100%;
        max-width: 100%;
        overflow-x: hidden;
    }

    .app-compact-table.ej-jobs-table {
        width: 100%;
        max-width: 100%;
        min-width: 0 !important;
        table-layout: fixed;
    }

    .ej-jobs-table .ej-col-stt { width: 50px; }
    .ej-jobs-table .ej-col-title { width: auto; }
    .ej-jobs-table .ej-col-shift { width: 18.5%; }
    .ej-jobs-table .ej-col-salary { width: 14.5%; }
    .ej-jobs-table .ej-col-qty { width: 108px; }
    .ej-jobs-table .ej-col-deadline { width: 92px; }
    .ej-jobs-table .ej-col-status { width: 136px; }
    .ej-jobs-table .ej-col-action { width: 124px; }

    .app-compact-table.ej-jobs-table thead th {
        padding: 0.62rem 0.42rem;
        font-size: 0.72rem;
        white-space: normal;
        line-height: 1.25;
        text-align: center !important;
    }

    .app-compact-table.ej-jobs-table tbody td {
        padding: 0.6rem 0.42rem;
        vertical-align: middle;
        min-width: 0;
        overflow-wrap: break-word;
    }

    .app-compact-table.ej-jobs-table thead th:first-child,
    .app-compact-table.ej-jobs-table tbody td:first-child {
        padding-left: 0.75rem;
    }

    .app-compact-table.ej-jobs-table thead th:last-child,
    .app-compact-table.ej-jobs-table tbody td:last-child {
        padding-right: 0.95rem;
    }

    .ej-shift-cell-content {
        min-width: 0;
        max-width: 100%;
    }

    .ej-type-badge {
        font-size: 0.73rem;
        padding: 0.18rem 0.55rem;
        max-width: 100%;
    }

    .ej-shift-wrap {
        margin-top: 0.28rem;
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
        max-width: 100%;
    }

    .ej-jobs-table .ej-shift-wrap .badge {
        max-width: 100%;
        white-space: normal !important;
        line-height: 1.25 !important;
        font-size: 0.72rem !important;
        padding: 2px 6px !important;
        text-align: left;
    }

    .app-compact-table.ej-jobs-table tbody td.ej-salary-cell {
        font-weight: 800;
        color: #0f766e;
        font-size: 0.82rem;
        line-height: 1.3;
        white-space: normal;
        word-break: keep-all;
        overflow-wrap: break-word;
    }

    .ej-qty-cell {
        text-align: center;
        font-weight: 600;
        font-size: 0.81rem;
        white-space: nowrap;
        color: #475569;
    }

    .ej-qty-ratio {
        display: inline-flex;
        align-items: baseline;
        gap: 2px;
        padding: 0.18rem 0.5rem;
        border-radius: 999px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        font-variant-numeric: tabular-nums;
        text-decoration: none;
        color: #475569;
        transition: all 0.15s ease;
    }

    .ej-qty-ratio.has-applicants {
        background: #f0fdfa;
        border-color: #99f6e4;
        color: #0f766e;
    }

    .ej-qty-ratio.is-enough {
        background: #f0fdf4;
        border-color: #bbf7d0;
        color: #15803d;
    }

    a.ej-qty-ratio:hover {
        filter: brightness(0.96);
        text-decoration: none;
    }

    .ej-qty-applied {
        font-weight: 800;
    }

    .ej-qty-sep {
        opacity: 0.65;
        margin: 0 1px;
    }

    .ej-qty-unit {
        font-size: 0.74rem;
        font-weight: 600;
        opacity: 0.85;
        margin-left: 2px;
    }

    .ej-deadline-cell {
        text-align: center;
        font-size: 0.8rem;
        color: #475569;
        white-space: nowrap;
    }

    .ej-status-cell {
        text-align: center;
    }

    .ej-status-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.25rem;
        max-width: 100%;
        font-size: 0.73rem;
        padding: 0.22rem 0.5rem;
        line-height: 1.25;
        white-space: normal;
        text-align: center;
    }

    .ej-action-cell {
        text-align: center;
    }

    .ej-jobs-table .em-menustrip-wrap {
        max-width: 100%;
        justify-content: center;
    }

    .ej-jobs-table .em-menustrip-trigger {
        height: 31px;
        padding: 0 0.62rem;
        font-size: 0.77rem;
        gap: 0.28rem;
    }

    .ej-empty-filter-row {
        text-align: center;
        color: #64748b;
        padding: 2rem 1rem;
        font-size: 0.88rem;
    }

    @media (max-width: 1120px) {
        .ej-unified-card .app-table-header-bar {
            padding: 0.7rem 0.95rem;
        }

        .ej-filter-bar {
            padding: 0.8rem 0.95rem;
        }

        .ej-jobs-table .ej-col-stt { width: 44px; }
        .ej-jobs-table .ej-col-shift { width: 18%; }
        .ej-jobs-table .ej-col-salary { width: 13.5%; }
        .ej-jobs-table .ej-col-qty { width: 74px; }
        .ej-jobs-table .ej-col-deadline { width: 84px; }
        .ej-jobs-table .ej-col-status { width: 122px; }
        .ej-jobs-table .ej-col-action { width: 110px; }

        .app-compact-table.ej-jobs-table thead th {
            padding: 0.56rem 0.32rem;
            font-size: 0.69rem;
        }

        .app-compact-table.ej-jobs-table tbody td {
            padding: 0.54rem 0.32rem;
        }

        .app-compact-table.ej-jobs-table thead th:first-child,
        .app-compact-table.ej-jobs-table tbody td:first-child {
            padding-left: 0.6rem;
        }

        .app-compact-table.ej-jobs-table thead th:last-child,
        .app-compact-table.ej-jobs-table tbody td:last-child {
            padding-right: 0.75rem;
        }

        .app-compact-table.ej-jobs-table tbody td.ej-salary-cell {
            font-size: 0.78rem;
        }

        .ej-qty-cell,
        .ej-deadline-cell {
            font-size: 0.77rem;
        }

        .ej-status-badge {
            font-size: 0.71rem;
            padding: 0.18rem 0.42rem;
        }

        .ej-jobs-table .em-menustrip-trigger {
            height: 29px;
            padding: 0 0.5rem;
            font-size: 0.74rem;
            gap: 0.22rem;
        }
    }

    @media (max-width: 860px) {
        .app-compact-table.ej-jobs-table,
        .app-compact-table.ej-jobs-table tbody,
        .app-compact-table.ej-jobs-table tr,
        .app-compact-table.ej-jobs-table td {
            display: block;
            width: 100%;
        }

        .app-compact-table.ej-jobs-table colgroup,
        .app-compact-table.ej-jobs-table thead {
            display: none;
        }

        .app-compact-table.ej-jobs-table tbody tr.ej-job-row {
            padding: 0.85rem 1rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .app-compact-table.ej-jobs-table tbody tr.ej-job-row:last-child {
            border-bottom: none;
        }

        .app-compact-table.ej-jobs-table tbody td {
            padding: 0.28rem 0 !important;
            border-bottom: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            text-align: right;
        }

        .app-compact-table.ej-jobs-table tbody td::before {
            content: attr(data-label);
            font-size: 0.73rem;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            text-align: left;
            flex-shrink: 0;
        }

        .app-compact-table.ej-jobs-table tbody td.ej-title-cell {
            display: block;
            text-align: left;
            padding-bottom: 0.45rem !important;
            margin-bottom: 0.25rem;
            border-bottom: 1px dashed #e2e8f0;
        }

        .app-compact-table.ej-jobs-table tbody td.ej-title-cell::before,
        .app-compact-table.ej-jobs-table tbody td[colspan]::before {
            content: none;
        }

        .app-compact-table.ej-jobs-table tbody td[colspan] {
            display: block;
            text-align: center;
            padding: 1.5rem 1rem !important;
        }

        .app-compact-table.ej-jobs-table tbody td.ej-shift-cell {
            align-items: flex-start;
        }

        .ej-shift-cell-content {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            max-width: 72%;
        }

        .ej-shift-wrap {
            justify-content: flex-end;
        }
    }
</style>

<div class="app-fixed-viewport-page">
<div class="workspace-zone-header applications-page-header">
    <div class="workspace-header-title-box">
        <h1 class="workspace-page-title">Quản lý tin tuyển dụng</h1>
    </div>
    <div class="ej-header-actions">
        <a href="<?= url('/employer/applications') ?>" class="app-header-nav-btn workspace-nav-link" data-title="Hồ sơ người lao động">
            <?= icon('applications', '', 15) ?>
            <span>Xem tất cả người lao động</span>
        </a>
        <a href="<?= url('/employer/jobs/create') ?>" class="ej-create-btn workspace-nav-link" data-title="Đăng tin mới">
            <?= icon('plus', '', 15) ?>
            <span>Đăng tin mới</span>
        </a>
    </div>
</div>

<div class="app-fixed-viewport-body">
<!-- KHUNG LIỀN MẠCH: BỘ LỌC + DANH SÁCH TIN ĐĂNG -->
<div class="app-table-card ej-unified-card app-sticky-table-card">
    <div class="ej-filter-bar">
        <div class="app-filter-form">
            <div class="app-filter-field" style="flex: 2 1 220px;">
                <label class="app-filter-label" for="ejSearchInput">Tìm kiếm tin tuyển dụng</label>
                <div class="app-search-wrap">
                    <span class="app-search-icon"><?= icon('search', '', 14) ?></span>
                    <input type="text" id="ejSearchInput" class="app-filter-control" placeholder="Nhập chức danh hoặc địa điểm...">
                </div>
            </div>
            <div class="app-filter-field" style="flex: 1 1 160px;">
                <label class="app-filter-label" for="ejTypeFilter">Hình thức làm việc</label>
                <select id="ejTypeFilter" class="app-filter-control">
                    <option value="all">Tất cả hình thức</option>
                    <option value="full_time">Toàn thời gian</option>
                    <option value="part_time">Bán thời gian</option>
                    <option value="temporary">Thời vụ</option>
                </select>
            </div>
            <div class="app-filter-field" style="flex: 1 1 160px;">
                <label class="app-filter-label" for="ejStatusFilter">Trạng thái duyệt</label>
                <select id="ejStatusFilter" class="app-filter-control">
                    <option value="all">Tất cả trạng thái</option>
                    <option value="approved">Đang hiển thị</option>
                    <option value="pending">Chờ duyệt</option>
                    <option value="rejected">Đã ẩn / Từ chối</option>
                </select>
            </div>
            <button type="button" id="ejResetFilterBtn" class="app-filter-reset-btn" style="display: none;">Xóa lọc</button>
        </div>
    </div>

    <div class="app-table-wrap ej-table-wrap">
        <table class="app-compact-table ej-jobs-table">
            <colgroup>
                <col class="ej-col-stt">
                <col class="ej-col-title">
                <col class="ej-col-shift">
                <col class="ej-col-salary">
                <col class="ej-col-qty">
                <col class="ej-col-deadline">
                <col class="ej-col-status">
                <col class="ej-col-action">
            </colgroup>
            <thead>
                <tr>
                    <th>STT</th>
                    <th>Chức danh công việc</th>
                    <th>Hình thức / Ca làm</th>
                    <th>Mức lương</th>
                    <th title="Số người đã ứng tuyển / Số lượng cần tuyển">Ứng tuyển / Cần</th>
                    <th>Hạn nộp</th>
                    <th>Trạng thái</th>
                    <th>Xử lý</th>
                </tr>
            </thead>
            <tbody id="ejTableBody">
                <?php if (empty($jobs)): ?>
                    <tr>
                        <td colspan="8" class="ej-empty-filter-row">Chưa có bài đăng nào. Hãy đăng tin đầu tiên!</td>
                    </tr>
                <?php else: ?>
                    <?php foreach (array_values($jobs) as $jobIdx => $job):
                        $jobId = intval($job['job_post_id']);
                        $status = $job['post_status'] ?? 'pending';
                        $empType = $job['employment_type'] ?? 'full_time';
                        $addr = $job['workplace_address'] ?? 'Bình Dương';
                        $jobCode = formatId('job', $jobId);
                        $searchHaystack = mb_strtolower(trim(($job['job_title'] ?? '') . ' ' . $jobCode . ' ' . $addr . ' ' . ($job['work_shift'] ?? '')), 'UTF-8');
                    ?>
                        <tr class="ej-job-row"
                            data-search="<?= htmlspecialchars($searchHaystack) ?>"
                            data-type="<?= htmlspecialchars($empType) ?>"
                            data-status="<?= htmlspecialchars($status) ?>">
                            <td class="app-stt-cell ej-stt-cell" data-label="STT"><?= $jobIdx + 1 ?></td>
                            <td class="ej-title-cell" data-label="Chức danh">
                                <?php if ($status === 'approved'): ?>
                                    <a href="<?= url('/employer/jobs/' . $jobId . '/candidates') ?>"
                                       class="ej-job-title-link workspace-nav-link"
                                       data-title="NLĐ: <?= htmlspecialchars($job['job_title']) ?>"
                                       title="<?= htmlspecialchars($job['job_title']) ?>">
                                        <?= htmlspecialchars($job['job_title']) ?>
                                    </a>
                                <?php else: ?>
                                    <a href="<?= url('/employer/jobs/edit/' . $jobId) ?>"
                                       class="ej-job-title-link is-muted workspace-nav-link"
                                       data-title="Sửa: <?= htmlspecialchars($job['job_title']) ?>"
                                       title="<?= htmlspecialchars($job['job_title']) ?> (Bấm để chỉnh sửa tin)">
                                        <?= htmlspecialchars($job['job_title']) ?>
                                    </a>
                                <?php endif; ?>
                                <div class="ej-job-meta-row">
                                    <span class="ej-addr-text" title="<?= htmlspecialchars($addr) ?>">
                                        <?= icon('map_pin', '', 12) ?>
                                        <span><?= htmlspecialchars($addr) ?></span>
                                    </span>
                                </div>
                            </td>
                            <td class="ej-shift-cell" data-label="Hình thức / Ca làm">
                                <div class="ej-shift-cell-content">
                                    <?php
                                        if ($empType === 'full_time') echo '<span class="badge badge-primary ej-type-badge">Toàn thời gian</span>';
                                        elseif ($empType === 'part_time') echo '<span class="badge ej-type-badge" style="background:#e0f2fe; color:#0369a1; font-weight:600;">Bán thời gian</span>';
                                        elseif ($empType === 'temporary') echo '<span class="badge ej-type-badge" style="background:#fef3c7; color:#92400e; font-weight:600;">Thời vụ</span>';
                                        else echo '<span class="badge badge-primary ej-type-badge">Toàn thời gian</span>';
                                    ?>
                                    <div class="ej-shift-wrap"><?= renderWorkShiftBadges($job['work_shift'] ?? 'Hành chính') ?></div>
                                </div>
                            </td>
                            <td class="ej-salary-cell" data-label="Mức lương"><?= formatSalary($job['salary_amount'], $empType) ?></td>
                            <?php
                                $appliedCount = intval($job['applied_count'] ?? 0);
                                $neededCount = max(1, intval($job['number_of_positions'] ?? 1));
                                $qtyBadgeClass = $appliedCount >= $neededCount
                                    ? 'is-enough'
                                    : ($appliedCount > 0 ? 'has-applicants' : '');
                                $qtyTooltip = "{$appliedCount} người đã ứng tuyển / Cần tuyển {$neededCount} người";
                            ?>
                            <td class="ej-qty-cell" data-label="Ứng tuyển / Cần">
                                <?php if ($status === 'approved'): ?>
                                    <a href="<?= url('/employer/jobs/' . $jobId . '/candidates') ?>"
                                       class="ej-qty-ratio <?= $qtyBadgeClass ?> workspace-nav-link"
                                       data-title="NLĐ: <?= htmlspecialchars($job['job_title']) ?>"
                                       title="<?= htmlspecialchars($qtyTooltip) ?>">
                                        <span class="ej-qty-applied"><?= $appliedCount ?></span><span class="ej-qty-sep">/</span><span><?= $neededCount ?></span><span class="ej-qty-unit">người</span>
                                    </a>
                                <?php else: ?>
                                    <span class="ej-qty-ratio <?= $qtyBadgeClass ?>" title="<?= htmlspecialchars($qtyTooltip) ?>">
                                        <span class="ej-qty-applied"><?= $appliedCount ?></span><span class="ej-qty-sep">/</span><span><?= $neededCount ?></span><span class="ej-qty-unit">người</span>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="ej-deadline-cell" data-label="Hạn nộp"><?= date('d/m/Y', strtotime($job['application_deadline'])) ?></td>
                            <td class="ej-status-cell" data-label="Trạng thái">
                                <?php if ($status === 'approved'): ?>
                                    <span class="badge badge-success ej-status-badge"><?= icon('check', '', 12) ?> Đang hiển thị</span>
                                <?php elseif ($status === 'pending'): ?>
                                    <span class="badge badge-warning ej-status-badge"><?= icon('clock', '', 12) ?> Chờ duyệt</span>
                                <?php else: ?>
                                    <span class="badge badge-danger ej-status-badge"><?= icon('x', '', 12) ?> Đã ẩn / Từ chối</span>
                                <?php endif; ?>
                            </td>
                            <td class="ej-action-cell" data-label="Xử lý">
                                <div class="em-menustrip-wrap">
                                    <button type="button" class="em-menustrip-trigger js-menustrip-btn" aria-haspopup="menu" aria-expanded="false">
                                        <span>Thao tác</span>
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                    </button>
                                    <div class="em-menustrip-menu" role="menu">
                                        <?php if ($status === 'approved'): ?>
                                            <a href="<?= url('/employer/jobs/' . $jobId . '/candidates') ?>"
                                               class="em-menustrip-item is-success workspace-nav-link"
                                               data-title="NLĐ gợi ý: <?= htmlspecialchars($job['job_title']) ?>"
                                               role="menuitem">
                                                <?= icon('users', '', 14) ?> <span>Người lao động gợi ý</span>
                                            </a>
                                            <a href="<?= url('/jobs/' . $jobId) ?>"
                                               class="em-menustrip-item is-info workspace-nav-link"
                                               data-title="<?= htmlspecialchars($job['job_title']) ?>"
                                               role="menuitem">
                                                <?= icon('eye', '', 14) ?> <span>Xem tin công khai</span>
                                            </a>
                                        <?php endif; ?>

                                        <a href="<?= url('/employer/jobs/edit/' . $jobId) ?>"
                                           class="em-menustrip-item is-violet workspace-nav-link"
                                           data-title="Sửa: <?= htmlspecialchars($job['job_title']) ?>"
                                           role="menuitem">
                                            <?= icon('edit', '', 14) ?> <span>Chỉnh sửa tin</span>
                                        </a>

                                        <div class="em-menustrip-divider"></div>

                                        <a href="<?= url('/employer/jobs/delete/' . $jobId) ?>"
                                           onclick="return confirm('Bạn có chắc muốn xóa tin tuyển dụng này?')"
                                           class="em-menustrip-item is-danger"
                                           role="menuitem">
                                            <?= icon('trash', '', 14) ?> <span>Xóa tin tuyển dụng</span>
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr id="ejNoMatchRow" style="display: none;">
                        <td colspan="8" class="ej-empty-filter-row">Không tìm thấy tin tuyển dụng nào phù hợp với bộ lọc.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. MenuStrip floating dropdown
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
        const wrap = triggerBtn.closest('.em-menustrip-wrap');
        if (!wrap) return;
        const menu = (activeTrigger === triggerBtn && activeMenu) ? activeMenu : wrap.querySelector('.em-menustrip-menu');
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
        const trigger = e.target.closest('.js-menustrip-btn');
        if (trigger) {
            e.stopPropagation();
            openMenuStrip(trigger);
            return;
        }
        if (e.target.closest('.em-menustrip-menu a')) {
            setTimeout(closeActiveMenuStrip, 0);
            return;
        }
        if (activeMenu && !e.target.closest('.em-menustrip-menu')) {
            closeActiveMenuStrip();
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeActiveMenuStrip();
    });
    window.addEventListener('resize', closeActiveMenuStrip);
    window.addEventListener('scroll', closeActiveMenuStrip, true);

    // 2. Bộ lọc nhanh phía client
    const searchInput = document.getElementById('ejSearchInput');
    const typeFilter = document.getElementById('ejTypeFilter');
    const statusFilter = document.getElementById('ejStatusFilter');
    const resetBtn = document.getElementById('ejResetFilterBtn');
    const countPill = document.getElementById('ejCountPill');
    const noMatchRow = document.getElementById('ejNoMatchRow');
    const jobRows = document.querySelectorAll('.ej-job-row');

    function applyJobFilters() {
        const q = (searchInput ? searchInput.value.trim().toLowerCase() : '');
        const t = (typeFilter ? typeFilter.value : 'all');
        const s = (statusFilter ? statusFilter.value : 'all');
        let visibleCount = 0;

        jobRows.forEach(row => {
            const hay = row.getAttribute('data-search') || '';
            const rType = row.getAttribute('data-type') || '';
            const rStatus = row.getAttribute('data-status') || '';
            const ok = (!q || hay.includes(q)) && (t === 'all' || rType === t) && (s === 'all' || rStatus === s);
            row.style.display = ok ? '' : 'none';
            if (ok) {
                visibleCount++;
                const sttCell = row.querySelector('.ej-stt-cell');
                if (sttCell) sttCell.textContent = visibleCount;
            }
        });

        if (countPill) countPill.textContent = visibleCount + ' tin';
        if (noMatchRow) noMatchRow.style.display = (jobRows.length > 0 && visibleCount === 0) ? '' : 'none';
        if (resetBtn) {
            const hasFilter = Boolean(q || t !== 'all' || s !== 'all');
            resetBtn.style.display = hasFilter ? 'inline-flex' : 'none';
        }
    }

    if (searchInput) searchInput.addEventListener('input', applyJobFilters);
    if (typeFilter) typeFilter.addEventListener('change', applyJobFilters);
    if (statusFilter) statusFilter.addEventListener('change', applyJobFilters);
    if (resetBtn) {
        resetBtn.addEventListener('click', function() {
            if (searchInput) searchInput.value = '';
            if (typeFilter) typeFilter.value = 'all';
            if (statusFilter) statusFilter.value = 'all';
            applyJobFilters();
        });
    }
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/user_layout.php';
?>
