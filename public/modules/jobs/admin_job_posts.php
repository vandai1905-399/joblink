<?php
ob_start();
$jobs = $jobs ?? [];
?>

<style>
.job-filter-bar {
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
.job-search-wrap {
    position: relative;
    flex: 1 1 220px;
    min-width: 190px;
}
.job-search-wrap input {
    width: 100%;
    height: 36px;
    padding: 0.35rem 0.7rem 0.35rem 2rem;
    font-size: 0.84rem;
    border-radius: 8px;
}
.job-search-ico {
    position: absolute;
    left: 0.65rem;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    pointer-events: none;
    display: inline-flex;
}
.job-filter-select {
    height: 36px !important;
    padding: 0.32rem 0.65rem !important;
    font-size: 0.83rem !important;
    border-radius: 8px !important;
    min-width: 155px;
    flex: 0 1 180px;
}
.btn-job-search {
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
.btn-job-search:hover { background: #0f766e; border-color: #0f766e; }
.btn-job-search svg { stroke: #ffffff; }
.btn-job-reset {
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
.btn-job-reset:hover { background: #f1f5f9; color: #0f172a; }
.job-mod-actions {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    white-space: nowrap;
}
.btn-job-act {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 82px;
    min-width: 82px;
    height: 32px;
    padding: 0 0.5rem;
    font-size: 0.78rem;
    font-weight: 700;
    line-height: 1;
    border-radius: 7px;
    border: 1px solid transparent;
    color: #ffffff;
    cursor: pointer;
    white-space: nowrap;
    font-family: inherit;
    box-sizing: border-box;
    transition: background-color 0.15s ease, border-color 0.15s ease, transform 0.1s ease;
}
.btn-job-approve {
    background: #16a34a;
    border-color: #16a34a;
}
.btn-job-approve:hover {
    background: #15803d;
    border-color: #15803d;
}
.btn-job-unapprove {
    background: #d97706;
    border-color: #d97706;
}
.btn-job-unapprove:hover {
    background: #b45309;
    border-color: #b45309;
}
.btn-job-reject {
    background: #475569;
    border-color: #475569;
}
.btn-job-reject:hover {
    background: #334155;
    border-color: #334155;
}
.btn-job-delete {
    background: #dc2626;
    border-color: #dc2626;
}
.btn-job-delete:hover {
    background: #b91c1c;
    border-color: #b91c1c;
}
</style>

<div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 1rem;">
    <h1 style="font-size: 1.45rem; font-weight: 800; color: var(--dark); margin: 0;">Kiểm duyệt tin tuyển dụng</h1>
    <span style="display: inline-flex; align-items: center; padding: 0.2rem 0.6rem; border-radius: 999px; font-size: 0.78rem; font-weight: 700; background: #f1f5f9; color: #334155;">
        <span id="jobVisibleCount"><?= count($jobs) ?></span>&nbsp;tin
    </span>
</div>

<!-- THANH TÌM KIẾM, LỌC VÀ SẮP XẾP -->
<form class="job-filter-bar" onsubmit="event.preventDefault(); applyJobFiltersAndSort();">
    <div class="job-search-wrap">
        <span class="job-search-ico"><?= icon('search', '', 14) ?></span>
        <input type="text" id="jobSearchInput" class="form-control" placeholder="Tìm theo chức danh, tên doanh nghiệp, mức lương..." oninput="applyJobFiltersAndSort()">
    </div>

    <select id="jobStatusFilter" class="form-control job-filter-select" onchange="applyJobFiltersAndSort()">
        <option value="">-- Trạng thái --</option>
        <option value="pending">Chờ duyệt</option>
        <option value="approved">Đã duyệt</option>
        <option value="rejected">Từ chối</option>
    </select>

    <select id="jobTypeFilter" class="form-control job-filter-select" onchange="applyJobFiltersAndSort()">
        <option value="">-- Hình thức --</option>
        <option value="full_time">Full-time</option>
        <option value="part_time">Part-time</option>
        <option value="temporary">Thời vụ / Xoay ca</option>
    </select>

    <select id="jobSortSelect" class="form-control job-filter-select" onchange="applyJobFiltersAndSort()">
        <option value="posted_desc">Sắp xếp: Mới nhất</option>
        <option value="posted_asc">Cũ nhất</option>
        <option value="deadline_asc">Hạn nộp gần nhất</option>
        <option value="salary_desc">Lương (Cao → Thấp)</option>
        <option value="salary_asc">Lương (Thấp → Cao)</option>
        <option value="title_asc">Chức danh (A → Z)</option>
        <option value="employer_asc">Doanh nghiệp (A → Z)</option>
    </select>

    <button type="submit" class="btn-job-search">
        <?= icon('search', '', 13) ?> <span>Tìm kiếm</span>
    </button>
    <button type="button" id="jobResetBtn" class="btn-job-reset" onclick="resetJobFilters()">
        Đặt lại
    </button>
</form>

<div class="table-responsive adm-fullheight-table">
        <table class="table">
            <thead>
                <tr>
                    <th>Chức danh công việc</th>
                    <th>Doanh nghiệp</th>
                    <th>Mức lương</th>
                    <th>Hạn nộp</th>
                    <th>Ngày đăng</th>
                    <th>Trạng thái</th>
                    <th>Kiểm duyệt</th>
                </tr>
            </thead>
            <tbody id="adminJobsTableBody">
                <?php if (empty($jobs)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 2rem; color: #64748b;">
                            Chưa có tin tuyển dụng nào trong hệ thống.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($jobs as $j):
                        $empType = $j['employment_type'] ?? 'full_time';
                        $postStatus = $j['post_status'] ?? 'pending';
                        $salaryNum = (float)($j['salary_amount'] ?? 0);
                        $deadlineRaw = !empty($j['application_deadline']) ? $j['application_deadline'] : '9999-12-31';
                        $postedRaw = !empty($j['posted_at']) ? $j['posted_at'] : '';
                        $jobSearchBlob = mb_strtolower(implode(' ', [
                            '#' . intval($j['job_post_id']),
                            $j['job_title'] ?? '',
                            $j['employer_name'] ?? '',
                            formatSalary($j['salary_amount'], $empType),
                            $empType
                        ]), 'UTF-8');
                    ?>
                        <tr class="job-data-row"
                            data-id="<?= intval($j['job_post_id']) ?>"
                            data-title="<?= htmlspecialchars(mb_strtolower($j['job_title'] ?? '', 'UTF-8')) ?>"
                            data-employer="<?= htmlspecialchars(mb_strtolower($j['employer_name'] ?? '', 'UTF-8')) ?>"
                            data-status="<?= htmlspecialchars($postStatus) ?>"
                            data-type="<?= htmlspecialchars($empType) ?>"
                            data-salary="<?= $salaryNum ?>"
                            data-deadline="<?= htmlspecialchars($deadlineRaw) ?>"
                            data-posted="<?= htmlspecialchars($postedRaw) ?>"
                            data-search="<?= htmlspecialchars($jobSearchBlob) ?>">
                            <td>
                                <strong>
                                    <a href="<?= url('/jobs/' . $j['job_post_id']) ?>" class="workspace-nav-link" data-title="Tin: <?= htmlspecialchars($j['job_title']) ?>" style="color: #0f172a; text-decoration: underline;" title="Bấm mở tab xem trước tin tuyển dụng">
                                        <?= htmlspecialchars($j['job_title']) ?>
                                    </a>
                                </strong>
                            </td>
                            <td>
                                <?php if (!empty($j['employer_id'])): ?>
                                    <a href="<?= url('/employers/' . $j['employer_id']) ?>" class="workspace-nav-link" data-title="DN: <?= htmlspecialchars($j['employer_name']) ?>" style="color: #0d9488; font-weight: 700; text-decoration: none;" title="Bấm mở tab xem trang doanh nghiệp">
                                        <?= htmlspecialchars($j['employer_name'] ?? 'NTD') ?>
                                    </a>
                                <?php else: ?>
                                    <span style="color: #334155; font-weight: 500;"><?= htmlspecialchars($j['employer_name'] ?? 'NTD') ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="color: var(--primary); font-weight: 800; font-size: 0.95rem; white-space: nowrap;"><?= formatSalary($j['salary_amount'], $empType) ?></td>
                            <td style="color: #475569; white-space: nowrap;"><?= !empty($j['application_deadline']) ? date('d/m/Y', strtotime($j['application_deadline'])) : '—' ?></td>
                            <td style="color: #475569; white-space: nowrap;"><?= !empty($j['posted_at']) ? date('d/m/Y', strtotime($j['posted_at'])) : '—' ?></td>
                            <td style="white-space: nowrap;">
                                <?php if ($postStatus === 'approved'): ?>
                                    <span class="badge badge-success"><?= icon('check', '', 13) ?> <span>Đã duyệt</span></span>
                                <?php elseif ($postStatus === 'pending'): ?>
                                    <span class="badge badge-warning"><span>Chờ duyệt</span></span>
                                <?php else: ?>
                                    <span class="badge badge-danger"><span>Từ chối</span></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="job-mod-actions">
                                    <?php if ($postStatus === 'approved'): ?>
                                        <form action="<?= url('/admin/job-posts/approve/' . $j['job_post_id']) ?>" method="POST" style="display:inline;">
                                            <input type="hidden" name="status" value="pending">
                                            <button type="button" class="btn-job-act btn-job-unapprove" data-reject-prompt="Lý do hủy duyệt tin tuyển dụng">
                                                Hủy duyệt
                                            </button>
                                        </form>
                                        <form action="<?= url('/admin/job-posts/delete/' . $j['job_post_id']) ?>" method="POST" style="display:inline;">
                                            <button type="button" class="btn-job-act btn-job-delete joblink-btn-danger" data-confirm="Bạn có chắc chắn muốn xóa vĩnh viễn tin tuyển dụng này?">
                                                Xóa
                                            </button>
                                        </form>
                                    <?php elseif ($postStatus === 'pending'): ?>
                                        <form action="<?= url('/admin/job-posts/approve/' . $j['job_post_id']) ?>" method="POST" style="display:inline;">
                                            <input type="hidden" name="status" value="approved">
                                            <button type="submit" class="btn-job-act btn-job-approve">
                                                Duyệt tin
                                            </button>
                                        </form>
                                        <form action="<?= url('/admin/job-posts/approve/' . $j['job_post_id']) ?>" method="POST" style="display:inline;">
                                            <input type="hidden" name="status" value="rejected">
                                            <button type="button" class="btn-job-act btn-job-reject" data-reject-prompt="Lý do từ chối tin tuyển dụng">
                                                Từ chối
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form action="<?= url('/admin/job-posts/approve/' . $j['job_post_id']) ?>" method="POST" style="display:inline;">
                                            <input type="hidden" name="status" value="approved">
                                            <button type="submit" class="btn-job-act btn-job-approve">
                                                Duyệt lại
                                            </button>
                                        </form>
                                        <form action="<?= url('/admin/job-posts/delete/' . $j['job_post_id']) ?>" method="POST" style="display:inline;">
                                            <button type="button" class="btn-job-act btn-job-delete joblink-btn-danger" data-confirm="Bạn có chắc chắn muốn xóa vĩnh viễn tin tuyển dụng này?">
                                                Xóa
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr id="jobEmptyFilterRow" style="display: none;">
                        <td colspan="7" style="text-align: center; padding: 2rem; color: #64748b;">
                            Không tìm thấy tin tuyển dụng nào phù hợp với điều kiện lọc hiện tại.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
    </table>
</div>

<script>
function applyJobFiltersAndSort() {
    const tbody = document.getElementById('adminJobsTableBody');
    if (!tbody) return;

    const q = (document.getElementById('jobSearchInput')?.value || '').toLowerCase().trim();
    const statusFilter = document.getElementById('jobStatusFilter')?.value || '';
    const typeFilter = document.getElementById('jobTypeFilter')?.value || '';
    const sortBy = document.getElementById('jobSortSelect')?.value || 'posted_desc';
    const resetBtn = document.getElementById('jobResetBtn');
    const emptyRow = document.getElementById('jobEmptyFilterRow');
    const countEl = document.getElementById('jobVisibleCount');

    const rows = Array.from(tbody.querySelectorAll('tr.job-data-row'));
    let visible = 0;

    rows.forEach(row => {
        const blob = (row.getAttribute('data-search') || '').toLowerCase();
        const st = row.getAttribute('data-status') || '';
        const tp = row.getAttribute('data-type') || '';
        const show = (!q || blob.indexOf(q) !== -1)
            && (!statusFilter || st === statusFilter)
            && (!typeFilter || tp === typeFilter);
        row.style.display = show ? '' : 'none';
        if (show) visible++;
    });

    rows.sort((a, b) => {
        const idA = parseInt(a.getAttribute('data-id') || '0', 10);
        const idB = parseInt(b.getAttribute('data-id') || '0', 10);
        const salA = parseFloat(a.getAttribute('data-salary') || '0');
        const salB = parseFloat(b.getAttribute('data-salary') || '0');
        const titleA = a.getAttribute('data-title') || '';
        const titleB = b.getAttribute('data-title') || '';
        const empA = a.getAttribute('data-employer') || '';
        const empB = b.getAttribute('data-employer') || '';
        const dlA = a.getAttribute('data-deadline') || '9999-12-31';
        const dlB = b.getAttribute('data-deadline') || '9999-12-31';
        const postA = a.getAttribute('data-posted') || '';
        const postB = b.getAttribute('data-posted') || '';

        switch (sortBy) {
            case 'posted_asc':   return postA.localeCompare(postB) || (idA - idB);
            case 'deadline_asc': return dlA.localeCompare(dlB) || (idB - idA);
            case 'salary_desc':  return (salB - salA) || (idB - idA);
            case 'salary_asc':   return (salA - salB) || (idB - idA);
            case 'title_asc':    return titleA.localeCompare(titleB, 'vi');
            case 'employer_asc': return empA.localeCompare(empB, 'vi');
            case 'posted_desc':
            default:             return postB.localeCompare(postA) || (idB - idA);
        }
    });

    rows.forEach(row => tbody.appendChild(row));
    if (emptyRow) {
        tbody.appendChild(emptyRow);
        emptyRow.style.display = (rows.length > 0 && visible === 0) ? '' : 'none';
    }
    if (countEl) countEl.textContent = String(visible);
    if (resetBtn) {
        resetBtn.style.display = (q || statusFilter || typeFilter || sortBy !== 'posted_desc') ? 'inline-flex' : 'none';
    }
}

function resetJobFilters() {
    document.getElementById('jobSearchInput').value = '';
    document.getElementById('jobStatusFilter').value = '';
    document.getElementById('jobTypeFilter').value = '';
    document.getElementById('jobSortSelect').value = 'posted_desc';
    applyJobFiltersAndSort();
}
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/admin_layout.php';
?>
