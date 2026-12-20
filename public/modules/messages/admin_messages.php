<?php
ob_start();
$accounts = $accounts ?? [];
$messages = $messages ?? [];
?>

<style>
.msg-filter-bar {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
    padding: 0.65rem 0.75rem;
    margin-bottom: 1rem;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
}
.msg-search-wrap {
    position: relative;
    flex: 1 1 180px;
    min-width: 160px;
}
.msg-search-wrap input {
    width: 100%;
    height: 34px;
    padding: 0.3rem 0.65rem 0.3rem 1.9rem;
    font-size: 0.83rem;
    border-radius: 7px;
}
.msg-search-ico {
    position: absolute;
    left: 0.6rem;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    pointer-events: none;
    display: inline-flex;
}
.msg-sort-select {
    height: 34px !important;
    padding: 0.28rem 0.6rem !important;
    font-size: 0.82rem !important;
    border-radius: 7px !important;
    min-width: 150px;
    flex: 0 1 165px;
}
.btn-msg-search {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.3rem;
    height: 34px;
    padding: 0 0.85rem;
    font-size: 0.8rem;
    font-weight: 700;
    color: #ffffff;
    background: #0d9488;
    border: 1px solid #0d9488;
    border-radius: 7px;
    cursor: pointer;
    white-space: nowrap;
    font-family: inherit;
}
.btn-msg-search:hover { background: #0f766e; border-color: #0f766e; }
.btn-msg-search svg { stroke: #ffffff; }
.btn-msg-reset {
    display: none;
    align-items: center;
    justify-content: center;
    height: 34px;
    padding: 0 0.7rem;
    font-size: 0.78rem;
    font-weight: 600;
    color: #475569;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    cursor: pointer;
    white-space: nowrap;
    font-family: inherit;
}
.btn-msg-reset:hover { background: #f1f5f9; color: #0f172a; }
</style>

<div style="margin-bottom: 1.25rem;">
    <h1 style="font-size: 1.55rem; font-weight: 800; color: var(--dark); margin: 0;">Gửi thông báo hệ thống</h1>
</div>

<div style="display: grid; grid-template-columns: 1fr 1.5fr; gap: 1.5rem; align-items: start;">
    <!-- Form gửi thông báo -->
    <div class="card">
        <h3 style="font-size: 1.1rem; font-weight: 800; margin: 0 0 1rem;">Soạn thông báo mới</h3>
        <form action="<?= url('/admin/messages/broadcast') ?>" method="POST">
            <div class="form-group">
                <label class="form-label">Gửi đến tài khoản *</label>
                <select name="receiver_account_id" class="form-control" required>
                    <?php foreach ($accounts as $acc): ?>
                        <option value="<?= $acc['account_id'] ?>">
                            [<?= formatId('account', $acc['account_id']) ?>] <?= htmlspecialchars($acc['username']) ?> (<?= htmlspecialchars($acc['email']) ?> - <?= htmlspecialchars($acc['role_name'] ?? $acc['role_code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Tiêu đề thông báo *</label>
                <input type="text" name="message_title" class="form-control" required placeholder="VD: Duyệt tin tuyển dụng / Nhắc nhở quy định">
            </div>

            <div class="form-group">
                <label class="form-label">Nội dung thông báo *</label>
                <textarea name="message_content" class="form-control" rows="4" required placeholder="Nội dung chi tiết thông báo..."></textarea>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; font-weight: 700;">
                Gửi thông báo hệ thống
            </button>
        </form>
    </div>

    <!-- Danh sách thông báo đã nhận/gửi -->
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.85rem; flex-wrap: wrap; gap: 0.5rem;">
            <h3 style="font-size: 1.1rem; font-weight: 800; margin: 0;">
                Lịch sử tin nhắn và thông báo gần đây (<span id="msgVisibleCount"><?= count($messages) ?></span>)
            </h3>
        </div>

        <form class="msg-filter-bar" onsubmit="event.preventDefault(); applyMessageFiltersAndSort();">
            <div class="msg-search-wrap">
                <span class="msg-search-ico"><?= icon('search', '', 13) ?></span>
                <input type="text" id="msgSearchInput" class="form-control" placeholder="Tìm người gửi, tiêu đề, nội dung..." oninput="applyMessageFiltersAndSort()">
            </div>
            <select id="msgSortSelect" class="form-control msg-sort-select" onchange="applyMessageFiltersAndSort()">
                <option value="newest">Sắp xếp: Mới nhất</option>
                <option value="oldest">Cũ nhất</option>
                <option value="title_asc">Tiêu đề (A → Z)</option>
                <option value="sender_asc">Người gửi (A → Z)</option>
            </select>
            <button type="submit" class="btn-msg-search">
                <?= icon('search', '', 12) ?> <span>Tìm</span>
            </button>
            <button type="button" id="msgResetBtn" class="btn-msg-reset" onclick="resetMessageFilters()">
                Đặt lại
            </button>
        </form>

        <div id="adminMessagesList">
            <?php if (empty($messages)): ?>
                <p style="color: var(--slate-400); text-align: center; padding: 2rem;">Chưa có thông báo nào.</p>
            <?php else: ?>
                <?php foreach ($messages as $idx => $msg):
                    $senderName = !empty($msg['sender_name']) ? $msg['sender_name'] : 'Hệ thống';
                    $msgTitle = $msg['message_title'] ?? '';
                    $msgContent = $msg['message_content'] ?? '';
                    $sentAtRaw = $msg['sent_at'] ?? '';
                    $msgSearchBlob = mb_strtolower($senderName . ' ' . $msgTitle . ' ' . $msgContent, 'UTF-8');
                ?>
                    <div class="msg-data-item"
                         style="border-bottom: 1px solid var(--slate-100); padding-bottom: 0.9rem; margin-bottom: 0.9rem;"
                         data-idx="<?= $idx ?>"
                         data-sent="<?= htmlspecialchars($sentAtRaw) ?>"
                         data-title="<?= htmlspecialchars(mb_strtolower($msgTitle, 'UTF-8')) ?>"
                         data-sender="<?= htmlspecialchars(mb_strtolower($senderName, 'UTF-8')) ?>"
                         data-search="<?= htmlspecialchars($msgSearchBlob) ?>">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                            <strong><?= htmlspecialchars($senderName) ?></strong>
                            <span style="font-size: 0.8rem; color: var(--slate-400);"><?= !empty($sentAtRaw) ? date('d/m/Y H:i', strtotime($sentAtRaw)) : '—' ?></span>
                        </div>
                        <?php if ($msgTitle !== ''): ?>
                            <div style="font-weight: 700; color: var(--primary); font-size: 0.92rem;"><?= htmlspecialchars($msgTitle) ?></div>
                        <?php endif; ?>
                        <p style="font-size: 0.9rem; color: var(--slate-700); margin: 0.25rem 0 0;"><?= nl2br(htmlspecialchars($msgContent)) ?></p>
                    </div>
                <?php endforeach; ?>
                <p id="msgEmptyFilterRow" style="display: none; color: #64748b; text-align: center; padding: 2rem 1rem; margin: 0;">
                    Không tìm thấy thông báo nào phù hợp với từ khóa tìm kiếm.
                </p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function applyMessageFiltersAndSort() {
    const list = document.getElementById('adminMessagesList');
    if (!list) return;

    const q = (document.getElementById('msgSearchInput')?.value || '').toLowerCase().trim();
    const sortBy = document.getElementById('msgSortSelect')?.value || 'newest';
    const resetBtn = document.getElementById('msgResetBtn');
    const emptyRow = document.getElementById('msgEmptyFilterRow');
    const countEl = document.getElementById('msgVisibleCount');

    const items = Array.from(list.querySelectorAll('.msg-data-item'));
    let visible = 0;

    items.forEach(item => {
        const blob = (item.getAttribute('data-search') || '').toLowerCase();
        const show = !q || blob.indexOf(q) !== -1;
        item.style.display = show ? '' : 'none';
        if (show) visible++;
    });

    items.sort((a, b) => {
        const sentA = a.getAttribute('data-sent') || '';
        const sentB = b.getAttribute('data-sent') || '';
        const titleA = a.getAttribute('data-title') || '';
        const titleB = b.getAttribute('data-title') || '';
        const senderA = a.getAttribute('data-sender') || '';
        const senderB = b.getAttribute('data-sender') || '';
        const idxA = parseInt(a.getAttribute('data-idx') || '0', 10);
        const idxB = parseInt(b.getAttribute('data-idx') || '0', 10);

        switch (sortBy) {
            case 'oldest':     return sentA.localeCompare(sentB) || (idxB - idxA);
            case 'title_asc':  return titleA.localeCompare(titleB, 'vi');
            case 'sender_asc': return senderA.localeCompare(senderB, 'vi');
            case 'newest':
            default:           return sentB.localeCompare(sentA) || (idxA - idxB);
        }
    });

    items.forEach(item => list.appendChild(item));
    if (emptyRow) {
        list.appendChild(emptyRow);
        emptyRow.style.display = (items.length > 0 && visible === 0) ? 'block' : 'none';
    }
    if (countEl) countEl.textContent = String(visible);
    if (resetBtn) {
        resetBtn.style.display = (q || sortBy !== 'newest') ? 'inline-flex' : 'none';
    }
}

function resetMessageFilters() {
    document.getElementById('msgSearchInput').value = '';
    document.getElementById('msgSortSelect').value = 'newest';
    applyMessageFiltersAndSort();
}
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/admin_layout.php';
?>
