<?php
/**
 * Shared modern AI Match Score Explanation Modal (#cardScoreReasonModal)
 * Used across employer_applications.php, employer_recommended_candidates.php,
 * employer_job_candidates.php, and employer_dashboard.php.
 */
?>
<style>
.asm-backdrop {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.5);
    backdrop-filter: blur(4px);
    z-index: 10003;
    justify-content: center;
    align-items: center;
    padding: 1rem;
}
.asm-dialog {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    width: 100%;
    max-width: 540px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.22);
    color: #0f172a;
}
.asm-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 1.1rem 1.35rem 0.95rem;
    border-bottom: 1px solid #f1f5f9;
}
.asm-header-left {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    min-width: 0;
}
.asm-title {
    margin: 0;
    font-size: 1.02rem;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.01em;
}
.asm-score-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.18rem 0.6rem;
    border-radius: 999px;
    font-size: 0.8rem;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
    background: #f0fdfa;
    color: #0f766e;
    border: 1px solid #ccfbf1;
    white-space: nowrap;
}
.asm-score-pill.is-mid {
    background: #f8fafc;
    color: #334155;
    border-color: #cbd5e1;
}
.asm-close-btn {
    border: 1px solid transparent;
    background: transparent;
    color: #64748b;
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background-color 0.15s ease, color 0.15s ease;
    flex-shrink: 0;
}
.asm-close-btn:hover {
    background: #f1f5f9;
    color: #0f172a;
}
.asm-body {
    padding: 1.15rem 1.35rem 1.25rem;
    display: flex;
    flex-direction: column;
    gap: 1rem;
}
.asm-meta {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 0.8rem 0.95rem;
}
.asm-meta-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.75rem;
}
.asm-meta-label {
    font-size: 0.72rem;
    font-weight: 600;
    color: #64748b;
    margin-bottom: 0.15rem;
}
.asm-meta-value {
    font-size: 0.86rem;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.35;
}
.asm-meta-value.is-accent {
    color: #0f766e;
}
.asm-progress-track {
    margin-top: 0.75rem;
    height: 5px;
    background: #e2e8f0;
    border-radius: 999px;
    overflow: hidden;
}
.asm-progress-fill {
    height: 100%;
    width: 0%;
    border-radius: 999px;
    background: #0d9488;
    transition: width 0.25s ease;
}
.asm-sections-card {
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    overflow: hidden;
    background: #ffffff;
}
.asm-section {
    padding: 0.9rem 1rem;
    border-bottom: 1px solid #f1f5f9;
}
.asm-section:last-child {
    border-bottom: none;
}
.asm-section-summary {
    background: #f8fafc;
}
.asm-section-head {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: #475569;
    margin-bottom: 0.55rem;
}
.asm-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    flex-shrink: 0;
}
.asm-dot-ok { background: #0d9488; }
.asm-dot-warn { background: #d97706; }
.asm-dot-info { background: #475569; }
.asm-list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 0.42rem;
}
.asm-list-item {
    display: flex;
    align-items: flex-start;
    gap: 0.5rem;
    font-size: 0.84rem;
    color: #334155;
    line-height: 1.45;
}
.asm-list-icon {
    flex-shrink: 0;
    margin-top: 2px;
    color: #0d9488;
}
.asm-list-icon.is-muted {
    color: #94a3b8;
}
.asm-summary-text {
    font-size: 0.84rem;
    color: #334155;
    line-height: 1.5;
}
.asm-summary-text strong {
    color: #0f172a;
}
.asm-footer {
    display: flex;
    justify-content: flex-end;
    padding: 0.85rem 1.35rem;
    border-top: 1px solid #f1f5f9;
    background: #ffffff;
}
.asm-btn-close {
    padding: 0.48rem 1.15rem;
    border-radius: 8px;
    font-size: 0.84rem;
    font-weight: 700;
    border: none;
    background: #0d9488;
    color: #ffffff;
    cursor: pointer;
    transition: background-color 0.15s ease;
}
.asm-btn-close:hover {
    background: #0f766e;
}
@media (max-width: 520px) {
    .asm-meta-grid {
        grid-template-columns: 1fr;
        gap: 0.5rem;
    }
}
</style>

<div id="cardScoreReasonModal" class="asm-backdrop" onclick="if(event.target===this) closeScoreReasonModal()">
    <div class="asm-dialog" role="dialog" aria-modal="true" aria-labelledby="asmModalTitle">
        <div class="asm-header">
            <div class="asm-header-left">
                <h3 id="asmModalTitle" class="asm-title">Phân tích độ phù hợp</h3>
                <span id="modalScoreBadge" class="asm-score-pill">
                    <span id="modalScoreVal">--%</span>
                </span>
            </div>
            <button type="button" class="asm-close-btn" onclick="closeScoreReasonModal()" aria-label="Đóng">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>

        <div class="asm-body">
            <div class="asm-meta">
                <div class="asm-meta-grid">
                    <div>
                        <div class="asm-meta-label">Người lao động</div>
                        <div id="modalCandidateName" class="asm-meta-value">—</div>
                    </div>
                    <div>
                        <div class="asm-meta-label">Vị trí đối chiếu</div>
                        <div id="modalJobTitle" class="asm-meta-value is-accent">—</div>
                    </div>
                </div>
                <div class="asm-progress-track">
                    <div id="modalScoreBar" class="asm-progress-fill"></div>
                </div>
            </div>

            <div class="asm-sections-card">
                <div class="asm-section">
                    <div class="asm-section-head">
                        <span class="asm-dot asm-dot-ok"></span>
                        <span>Điểm phù hợp</span>
                    </div>
                    <div id="modalMatchedText"></div>
                </div>

                <div class="asm-section">
                    <div class="asm-section-head">
                        <span class="asm-dot asm-dot-warn"></span>
                        <span>Cần lưu ý</span>
                    </div>
                    <div id="modalMissingText"></div>
                </div>

                <div class="asm-section asm-section-summary">
                    <div class="asm-section-head">
                        <span class="asm-dot asm-dot-info"></span>
                        <span>Đánh giá chung</span>
                    </div>
                    <div id="modalResultText" class="asm-summary-text"></div>
                </div>
            </div>
        </div>

        <div class="asm-footer">
            <button type="button" class="asm-btn-close" onclick="closeScoreReasonModal()">Đã hiểu</button>
        </div>
    </div>
</div>

<script>
function closeScoreReasonModal() {
    const modal = document.getElementById('cardScoreReasonModal');
    if (modal) modal.style.display = 'none';
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeScoreReasonModal();
});

function showScoreModalFromCard(el) {
    if (!el) return;
    const esc = (str) => String(str || '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;')
        .replace(/>/g, '&gt;').replace(/"/g, '&quot;');

    const scoreNum = Math.max(0, Math.min(100, parseInt(el.getAttribute('data-score') || '0', 10) || 0));
    const name = el.getAttribute('data-name') || 'Người lao động';
    const job = el.getAttribute('data-job') || 'Vị trí tuyển dụng';
    let matched = [], missing = [], reasons = [];
    try { matched = JSON.parse(el.getAttribute('data-matched') || '[]'); } catch(e) {}
    try { missing = JSON.parse(el.getAttribute('data-missing') || '[]'); } catch(e) {}
    try { reasons = JSON.parse(el.getAttribute('data-reasons') || '[]'); } catch(e) {}

    const exp = el.getAttribute('data-exp') || '0';
    const address = (el.getAttribute('data-address') || '').trim();

    const modalScoreVal = document.getElementById('modalScoreVal');
    if (modalScoreVal) modalScoreVal.textContent = scoreNum + '%';

    const modalScoreBadge = document.getElementById('modalScoreBadge');
    if (modalScoreBadge) {
        modalScoreBadge.classList.toggle('is-mid', scoreNum < 70);
    }

    const modalScoreBar = document.getElementById('modalScoreBar');
    if (modalScoreBar) {
        modalScoreBar.style.width = scoreNum + '%';
        modalScoreBar.style.background = scoreNum >= 70 ? '#0d9488' : '#64748b';
    }

    const modalCandidateName = document.getElementById('modalCandidateName');
    if (modalCandidateName) modalCandidateName.textContent = name;
    const modalJobTitle = document.getElementById('modalJobTitle');
    if (modalJobTitle) modalJobTitle.textContent = job;

    const svgCheck = '<svg class="asm-list-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>';
    const svgNote = '<svg class="asm-list-icon is-muted" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>';

    const matchedItems = [];
    if (Array.isArray(matched) && matched.length > 0) {
        matchedItems.push('Khớp <strong>' + matched.length + ' kỹ năng</strong>: ' + esc(matched.join(', ')));
    } else {
        matchedItems.push('Đáp ứng các tiêu chí cơ bản của vị trí');
    }
    matchedItems.push('Kinh nghiệm: <strong>' + esc(exp) + ' năm</strong>');
    if (address) {
        matchedItems.push('Khu vực: ' + esc(address));
    }

    const modalMatchedText = document.getElementById('modalMatchedText');
    if (modalMatchedText) {
        modalMatchedText.innerHTML = '<ul class="asm-list">' +
            matchedItems.map(txt => '<li class="asm-list-item">' + svgCheck + '<span>' + txt + '</span></li>').join('') +
            '</ul>';
    }

    const missingItems = [];
    if (Array.isArray(missing) && missing.length > 0) {
        missingItems.push('Chưa có kỹ năng: <strong>' + esc(missing.join(', ')) + '</strong>');
    }
    if (Array.isArray(reasons) && reasons.length > 0) {
        const lastReason = String(reasons[reasons.length - 1] || '').trim();
        if (lastReason) missingItems.push(esc(lastReason));
    }
    if (missingItems.length === 0) {
        missingItems.push('Chưa ghi nhận điểm hạn chế nổi bật');
    }

    const modalMissingText = document.getElementById('modalMissingText');
    if (modalMissingText) {
        modalMissingText.innerHTML = '<ul class="asm-list">' +
            missingItems.map(txt => '<li class="asm-list-item">' + svgNote + '<span>' + txt + '</span></li>').join('') +
            '</ul>';
    }

    let summaryHtml = '';
    if (scoreNum >= 85) {
        summaryHtml = '<strong>Rất phù hợp (' + scoreNum + '%)</strong> — Đáp ứng tốt yêu cầu tuyển dụng, nên ưu tiên mời phỏng vấn.';
    } else if (scoreNum >= 70) {
        summaryHtml = '<strong>Phù hợp (' + scoreNum + '%)</strong> — Đạt ngưỡng tiêu chí doanh nghiệp, có thể tiếp nhận hoặc hướng dẫn nhanh.';
    } else {
        summaryHtml = '<strong>Tiềm năng (' + scoreNum + '%)</strong> — Dưới mức đề xuất, cân nhắc đào tạo bổ sung nếu tuyển dụng.';
    }
    const modalResultText = document.getElementById('modalResultText');
    if (modalResultText) modalResultText.innerHTML = summaryHtml;

    const modal = document.getElementById('cardScoreReasonModal');
    if (modal) modal.style.display = 'flex';
}
</script>
