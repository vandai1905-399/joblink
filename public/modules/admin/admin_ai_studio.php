<?php
ob_start();
$daysParam = isset($_GET['days']) ? (int)$_GET['days'] : 28;
if (!in_array($daysParam, [7, 28, 90, 0], true)) {
    $daysParam = 28;
}
$studioTab = $_GET['tab'] ?? 'usage';
if (!in_array($studioTab, ['usage', 'rate-limit', 'billing'], true)) {
    $studioTab = 'usage';
}

$runtime = AIConfig::getRuntimeInfo(false);
$usageData = AIService::getApiUsageDashboardData($daysParam);
$dailySeries = $usageData['daily_series'] ?? [];
$modelBreakdown = $usageData['model_breakdown'] ?? [];

$timeLabels = [
    7  => '7 ngày',
    28 => '28 ngày',
    90 => '90 ngày',
    0  => 'Tất cả thời gian',
];

$activeVersionLabel = $runtime['active_version'] ?? '';
if (stripos($activeVersionLabel, 'Auto Latest') !== false) {
    $activeVersionLabel = str_ireplace('Auto Latest', 'Tự động mới nhất', $activeVersionLabel);
}

$billingTierLabel = ($runtime['billing_tier'] ?? '') === 'Free tier'
    ? 'Gói miễn phí'
    : ($runtime['billing_tier'] ?? 'Gói miễn phí');
$embeddedSuffix = (isset($_GET['embedded']) && $_GET['embedded'] == '1') ? '&embedded=1' : '';
?>

<style>
.ai-studio-tabs {
    display: flex;
    gap: 0.4rem;
    border-bottom: 2px solid #e2e8f0;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
}
.ai-studio-tab {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.65rem 1.05rem;
    font-size: 0.86rem;
    font-weight: 700;
    color: #64748b;
    text-decoration: none;
    border-radius: 8px 8px 0 0;
    border-bottom: 3px solid transparent;
    margin-bottom: -2px;
    transition: all 0.15s ease;
}
.ai-studio-tab:hover {
    color: #0f172a;
    background: #f8fafc;
}
.ai-studio-tab.active {
    color: #0d9488;
    background: #f0fdfa;
    border-bottom-color: #0d9488;
}
.runtime-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 0.85rem;
    margin-bottom: 1.5rem;
}
.runtime-info-item {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 0.85rem 1rem;
    box-shadow: var(--shadow-sm);
}
.runtime-info-label {
    font-size: 0.74rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: #64748b;
    margin-bottom: 0.3rem;
}
.runtime-info-value {
    font-size: 0.96rem;
    font-weight: 800;
    color: #0f172a;
    word-break: break-word;
}
.runtime-info-sub {
    font-size: 0.78rem;
    color: #475569;
    margin-top: 0.2rem;
}
.studio-kpi-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
    margin-bottom: 1.5rem;
}
@media (max-width: 900px) {
    .studio-kpi-grid {
        grid-template-columns: 1fr;
    }
}
.studio-charts-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1.25rem;
    margin-bottom: 1.5rem;
}
@media (max-width: 1024px) {
    .studio-charts-grid {
        grid-template-columns: 1fr;
    }
}
.studio-chart-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.15rem 1.25rem;
    box-shadow: var(--shadow-sm);
}
.studio-chart-wrap {
    position: relative;
}
.studio-chart-tooltip {
    position: absolute;
    z-index: 30;
    display: none;
    pointer-events: none;
    background: rgba(15, 23, 42, 0.95);
    color: #f8fafc;
    border: 1px solid rgba(148, 163, 184, 0.25);
    border-radius: 8px;
    padding: 0.55rem 0.75rem;
    font-size: 0.78rem;
    line-height: 1.5;
    box-shadow: 0 10px 25px rgba(15, 23, 42, 0.25);
    min-width: 195px;
    white-space: nowrap;
}
.studio-chart-tooltip-date {
    font-weight: 800;
    color: #5eead4;
    border-bottom: 1px solid rgba(148, 163, 184, 0.22);
    padding-bottom: 0.25rem;
    margin-bottom: 0.3rem;
}
.studio-chart-tooltip-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
}
.studio-chart-tooltip-label {
    color: #cbd5e1;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
}
.studio-chart-tooltip-val {
    font-weight: 700;
    color: #ffffff;
}
.studio-legend {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
    margin-top: 0.75rem;
    font-size: 0.78rem;
    color: #475569;
    font-weight: 600;
}
.studio-legend-dot {
    display: inline-block;
    width: 9px;
    height: 9px;
    border-radius: 50%;
    margin-right: 4px;
}
</style>

<!-- TIÊU ĐỀ TRANG -->
<div style="margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
    <div>
        <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap; margin-bottom: 0.3rem;">
            <span style="color: #0d9488; display: inline-flex; align-items: center;"><?= icon('nav_gemini_star', '', 24) ?></span>
            <h1 style="font-size: 1.55rem; font-weight: 800; color: var(--dark); margin: 0;">Quản lý API</h1>
        </div>
        <p style="color: var(--slate-500); font-size: 0.9rem; margin: 0;">
            Giám sát trạng thái API đang chạy, phiên bản mô hình tự động, lượng token tiêu thụ, tỷ lệ thành công và giới hạn tốc độ.
        </p>
    </div>

    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
        <button type="button" id="btn-probe-gemini" class="btn btn-primary" style="font-weight: 700;">
            <span id="btn-probe-text">Kiểm tra</span>
        </button>
    </div>
</div>

<!-- KẾT QUẢ KIỂM TRA API QUA AJAX -->
<div id="probe-result-box" style="display: none; margin-bottom: 1.25rem;"></div>

<!-- THÔNG TIN API ĐANG CHẠY THỰC TẾ -->
<div class="runtime-info-grid">
    <div class="runtime-info-item" style="border-left: 4px solid #0d9488;">
        <div class="runtime-info-label">AI đang chạy</div>
        <div class="runtime-info-value" style="color: #0f766e;"><?= htmlspecialchars($runtime['provider']) ?></div>
        <div class="runtime-info-sub">Dự phòng: AI nội bộ JobLink</div>
    </div>

    <div class="runtime-info-item" style="border-left: 4px solid #0284c7;">
        <div class="runtime-info-label">Mô hình &amp; Phiên bản đang chạy</div>
        <div class="runtime-info-value" id="runtime-active-model" style="color: #0369a1;"><?= htmlspecialchars($runtime['active_model']) ?></div>
        <div class="runtime-info-sub">
            Phiên bản: <code id="runtime-active-ver"><?= htmlspecialchars($activeVersionLabel) ?></code>
            <?php if ($runtime['highest_model'] !== $runtime['active_model']): ?>
                • Cao nhất: <strong><?= htmlspecialchars($runtime['highest_model']) ?></strong>
            <?php endif; ?>
        </div>
    </div>

    <div class="runtime-info-item" style="border-left: 4px solid #7c3aed;">
        <div class="runtime-info-label">Khóa API tích hợp sẵn</div>
        <div class="runtime-info-value" style="font-family: monospace; font-size: 0.88rem;"><?= htmlspecialchars($runtime['masked_key']) ?></div>
        <div class="runtime-info-sub">Nguồn: <code>config/AIConfig.php</code></div>
    </div>

    <div class="runtime-info-item" style="border-left: 4px solid #059669;">
        <div class="runtime-info-label">Tỷ lệ thành công &amp; Độ trễ TB</div>
        <div class="runtime-info-value" style="color: #059669;">
            <?= number_format($usageData['success_rate'], 1) ?>%
            <span style="font-size: 0.85rem; color: #64748b; font-weight: 700;">(<?= number_format($usageData['avg_latency_ms'], 0, ',', '.') ?> ms)</span>
        </div>
        <div class="runtime-info-sub">
            <?= !empty($runtime['last_active_at']) ? 'Hoạt động gần nhất: ' . date('H:i d/m/Y', strtotime($runtime['last_active_at'])) : 'Sẵn sàng gọi API v1beta' ?>
        </div>
    </div>
</div>

<!-- THANH CHUYỂN MỤC QUẢN LÝ API -->
<div class="ai-studio-tabs">
    <a href="<?= url('/admin/ai-studio?tab=usage&days=' . $daysParam) . $embeddedSuffix ?>" data-in-tab="1" class="ai-studio-tab <?= $studioTab === 'usage' ? 'active' : '' ?>">
        <?= icon('chart', '', 15) ?> <span>Thống kê sử dụng</span>
    </a>
    <a href="<?= url('/admin/ai-studio?tab=rate-limit&days=' . $daysParam) . $embeddedSuffix ?>" data-in-tab="1" class="ai-studio-tab <?= $studioTab === 'rate-limit' ? 'active' : '' ?>">
        <?= icon('activity', '', 15) ?> <span>Giới hạn tốc độ</span>
    </a>
    <a href="<?= url('/admin/ai-studio?tab=billing&days=' . $daysParam) . $embeddedSuffix ?>" data-in-tab="1" class="ai-studio-tab <?= $studioTab === 'billing' ? 'active' : '' ?>">
        <?= icon('dollar', '', 15) ?> <span>Chi phí &amp; Thanh toán</span>
    </a>
</div>

<?php if ($studioTab === 'usage'): ?>
    <!-- BỘ LỌC DỰ ÁN & KHOẢNG THỜI GIAN -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.85rem; margin-bottom: 1.25rem;">
        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.4rem 0.75rem; font-size: 0.85rem;">
                <span style="color: #64748b; font-weight: 600;">Dự án</span>
                <strong style="color: #0f172a;"><?= htmlspecialchars($runtime['project_name']) ?> (JobLink)</strong>
            </div>

            <form method="GET" action="<?= url('/admin/ai-studio') ?>" style="display: inline-flex; align-items: center; gap: 0.5rem; margin: 0;">
                <input type="hidden" name="tab" value="usage">
                <div style="display: inline-flex; align-items: center; gap: 0.4rem; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.25rem 0.65rem; font-size: 0.85rem;">
                    <span style="color: #64748b; font-weight: 600;">Khoảng thời gian</span>
                    <select name="days" onchange="this.form.submit()" style="border: none; background: transparent; font-weight: 700; color: #0f172a; outline: none; cursor: pointer;">
                        <?php foreach ($timeLabels as $dVal => $dLabel): ?>
                            <option value="<?= $dVal ?>" <?= $daysParam === $dVal ? 'selected' : '' ?>><?= $dLabel ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>

        <div style="font-size: 0.82rem; color: #64748b; font-weight: 600; display: inline-flex; align-items: center; gap: 0.35rem;">
            <?= icon('clock', '', 14) ?> <span>GMT+7 (TP. Hồ Chí Minh)</span>
        </div>
    </div>

    <!-- 3 THẺ CHỈ SỐ TỔNG HỢP -->
    <div class="studio-kpi-grid">
        <div class="stat-card" style="padding: 1.1rem 1.25rem;">
            <div class="stat-title" style="font-size: 0.85rem; color: #475569; font-weight: 600; margin-bottom: 0.45rem;">Tổng token đầu vào</div>
            <div class="stat-value" style="font-size: 1.85rem; font-weight: 800; color: #0f172a;">
                <?= number_format($usageData['total_input_tokens'], 0, ',', '.') ?>
            </div>
        </div>

        <div class="stat-card" style="padding: 1.1rem 1.25rem;">
            <div class="stat-title" style="font-size: 0.85rem; color: #475569; font-weight: 600; margin-bottom: 0.45rem;">Tổng token đầu ra</div>
            <div class="stat-value" style="font-size: 1.85rem; font-weight: 800; color: #0f172a;">
                <?= number_format($usageData['total_output_tokens'], 0, ',', '.') ?>
            </div>
        </div>

        <div class="stat-card" style="padding: 1.1rem 1.25rem;">
            <div class="stat-title" style="font-size: 0.85rem; color: #475569; font-weight: 600; margin-bottom: 0.45rem;">Tổng lượt yêu cầu</div>
            <div class="stat-value" style="font-size: 1.85rem; font-weight: 800; color: #0f172a;">
                <?= number_format($usageData['total_requests'], 0, ',', '.') ?>
            </div>
        </div>
    </div>

    <!-- BIỂU ĐỒ TỔNG QUAN -->
    <div style="display: flex; align-items: center; gap: 0.45rem; margin-bottom: 0.85rem;">
        <h2 style="font-size: 1.15rem; font-weight: 800; color: #0f172a; margin: 0;">Tổng quan</h2>
        <span title="Số liệu được ghi nhận thực tế từ các lần gọi Google Gemini API trong hệ thống JobLink" style="color: #64748b; display: inline-flex;"><?= icon('info', '', 15) ?></span>
    </div>

    <?php
        $maxReq = 1;
        $maxErr = 1;
        foreach ($dailySeries as $pt) {
            if ($pt['requests'] > $maxReq) $maxReq = $pt['requests'];
            if ($pt['errors_total'] > $maxErr) $maxErr = $pt['errors_total'];
        }
        $maxReqScale = max(10, (int)(ceil($maxReq / 10) * 10));
        $maxErrScale = max(5, (int)(ceil($maxErr / 5) * 5));

        $svgW = 540;
        $svgH = 220;
        $padL = 38;
        $padR = 42;
        $padT = 16;
        $padB = 28;
        $plotW = $svgW - $padL - $padR;
        $plotH = $svgH - $padT - $padB;
        $nPts = max(1, count($dailySeries));
        $stepX = $plotW / $nPts;
        $barW = max(4, min(14, $stepX * 0.62));
    ?>

    <div class="studio-charts-grid">
        <!-- BIỂU ĐỒ 1: TỔNG LƯỢT GỌI API + TỶ LỆ THÀNH CÔNG -->
        <div class="studio-chart-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; gap: 0.5rem; flex-wrap: wrap;">
                <strong style="font-size: 0.95rem; color: #0f172a;">Tổng lượt gọi API</strong>
                <span style="font-size: 0.78rem; color: #64748b; font-weight: 600;">Tất cả khóa API (tích hợp sẵn)</span>
            </div>

            <div class="studio-chart-wrap" data-chart="requests">
                <svg viewBox="0 0 <?= $svgW ?> <?= $svgH ?>" style="width: 100%; height: auto; display: block; overflow: visible;">
                    <!-- Lưới ngang -->
                    <?php for ($g = 0; $g <= 2; $g++):
                        $y = $padT + ($plotH * $g / 2);
                        $reqTick = round($maxReqScale * (1 - $g / 2));
                        $pctTick = (100 - $g * 50) . '%';
                    ?>
                        <line x1="<?= $padL ?>" y1="<?= $y ?>" x2="<?= $svgW - $padR ?>" y2="<?= $y ?>" stroke="#e2e8f0" stroke-width="1"/>
                        <text x="<?= $padL - 6 ?>" y="<?= $y + 4 ?>" text-anchor="end" font-size="10" fill="#64748b"><?= $reqTick ?></text>
                        <text x="<?= $svgW - $padR + 6 ?>" y="<?= $y + 4 ?>" text-anchor="start" font-size="10" fill="#64748b"><?= $pctTick ?></text>
                    <?php endfor; ?>

                    <!-- Vùng tô sáng & đường gióng khi rê chuột -->
                    <rect class="chart-hover-band" x="0" y="<?= $padT ?>" width="<?= round($stepX, 2) ?>" height="<?= $plotH ?>" fill="rgba(13, 148, 136, 0.09)" rx="3" style="display: none; pointer-events: none;"/>
                    <line class="chart-hover-guide" x1="0" y1="<?= $padT ?>" x2="0" y2="<?= $padT + $plotH ?>" stroke="#0d9488" stroke-width="1.2" stroke-dasharray="3 3" style="display: none; pointer-events: none;"/>

                    <!-- Cột lượt gọi API & Nhãn ngày -->
                    <?php
                    $linePoints = [];
                    $dotPoints = [];
                    foreach ($dailySeries as $idx => $pt):
                        $cx = $padL + ($idx + 0.5) * $stepX;
                        $bx = $cx - $barW / 2;
                        $bh = ($pt['requests'] / $maxReqScale) * $plotH;
                        $by = $padT + $plotH - $bh;
                        if ($pt['requests'] > 0):
                    ?>
                        <rect x="<?= round($bx, 2) ?>" y="<?= round($by, 2) ?>" width="<?= round($barW, 2) ?>" height="<?= round(max(2, $bh), 2) ?>" rx="2" fill="#0f172a"/>
                    <?php
                        endif;
                        if ($pt['success_rate'] !== null) {
                            $ly = $padT + $plotH * (1 - ($pt['success_rate'] / 100));
                            $linePoints[] = round($cx, 2) . ',' . round($ly, 2);
                            $dotPoints[] = ['idx' => $idx, 'cx' => round($cx, 2), 'cy' => round($ly, 2)];
                        }
                        if ($nPts <= 10 || $idx === 0 || $idx === $nPts - 1 || ($idx % (int)ceil($nPts / 4) === 0 && ($nPts - 1 - $idx) >= 3)):
                    ?>
                        <text x="<?= round($cx, 2) ?>" y="<?= $svgH - 8 ?>" text-anchor="middle" font-size="10" fill="#64748b"><?= htmlspecialchars($pt['short_vn']) ?></text>
                    <?php endif; endforeach; ?>

                    <!-- Đường tỷ lệ thành công -->
                    <?php if (count($linePoints) >= 2): ?>
                        <polyline fill="none" stroke="#16a34a" stroke-width="1.8" points="<?= implode(' ', $linePoints) ?>"/>
                    <?php endif; ?>
                    <?php foreach ($dotPoints as $dp): ?>
                        <circle class="chart-dot" data-idx="<?= $dp['idx'] ?>" cx="<?= $dp['cx'] ?>" cy="<?= $dp['cy'] ?>" r="3.2" fill="#16a34a" stroke="#ffffff" stroke-width="1.2"/>
                    <?php endforeach; ?>

                    <!-- Vùng bắt sự kiện rê chuột cho từng ngày -->
                    <?php foreach ($dailySeries as $idx => $pt):
                        $colX = $padL + $idx * $stepX;
                        $cx = $padL + ($idx + 0.5) * $stepX;
                        $dateFull = date('d/m/Y', strtotime($pt['date']));
                        $rateAttr = $pt['success_rate'] !== null ? ($pt['success_rate'] . '%') : 'Chưa có dữ liệu';
                    ?>
                        <rect class="chart-hover-col"
                              x="<?= round($colX, 2) ?>" y="<?= $padT ?>"
                              width="<?= round($stepX, 2) ?>" height="<?= $plotH ?>"
                              fill="transparent" style="cursor: crosshair;"
                              data-idx="<?= $idx ?>"
                              data-colx="<?= round($colX, 2) ?>"
                              data-cx="<?= round($cx, 2) ?>"
                              data-date="<?= htmlspecialchars($dateFull) ?>"
                              data-requests="<?= (int)$pt['requests'] ?>"
                              data-success="<?= (int)$pt['success'] ?>"
                              data-errors="<?= (int)$pt['errors_total'] ?>"
                              data-rate="<?= htmlspecialchars($rateAttr) ?>"
                              data-in-tokens="<?= (int)($pt['input_tokens'] ?? 0) ?>"
                              data-out-tokens="<?= (int)($pt['output_tokens'] ?? 0) ?>"
                              data-latency="<?= (int)($pt['avg_latency_ms'] ?? 0) ?>"/>
                    <?php endforeach; ?>
                </svg>
                <div class="studio-chart-tooltip" id="tooltip-requests"></div>
            </div>

            <div class="studio-legend">
                <span><span class="studio-legend-dot" style="background: #0f172a;"></span>Lượt gọi API Gemini</span>
                <span><span class="studio-legend-dot" style="background: #16a34a;"></span>Tỷ lệ thành công</span>
            </div>
        </div>

        <!-- BIỂU ĐỒ 2: TỔNG LỖI API -->
        <div class="studio-chart-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; gap: 0.5rem; flex-wrap: wrap;">
                <strong style="font-size: 0.95rem; color: #0f172a;">Tổng lỗi API</strong>
                <span style="font-size: 0.78rem; color: #64748b; font-weight: 600;">
                    Tổng lỗi: <?= number_format($usageData['error_requests'], 0, ',', '.') ?>
                </span>
            </div>

            <div class="studio-chart-wrap" data-chart="errors">
                <svg viewBox="0 0 <?= $svgW ?> <?= $svgH ?>" style="width: 100%; height: auto; display: block; overflow: visible;">
                    <?php for ($g = 0; $g <= 2; $g++):
                        $y = $padT + ($plotH * $g / 2);
                        $errTick = round($maxErrScale * (1 - $g / 2));
                    ?>
                        <line x1="<?= $padL ?>" y1="<?= $y ?>" x2="<?= $svgW - $padR ?>" y2="<?= $y ?>" stroke="#e2e8f0" stroke-width="1"/>
                        <text x="<?= $padL - 6 ?>" y="<?= $y + 4 ?>" text-anchor="end" font-size="10" fill="#64748b"><?= $errTick ?></text>
                        <text x="<?= $svgW - $padR + 6 ?>" y="<?= $y + 4 ?>" text-anchor="start" font-size="10" fill="#64748b"><?= $errTick ?></text>
                    <?php endfor; ?>

                    <!-- Vùng tô sáng & đường gióng khi rê chuột -->
                    <rect class="chart-hover-band" x="0" y="<?= $padT ?>" width="<?= round($stepX, 2) ?>" height="<?= $plotH ?>" fill="rgba(245, 158, 11, 0.1)" rx="3" style="display: none; pointer-events: none;"/>
                    <line class="chart-hover-guide" x1="0" y1="<?= $padT ?>" x2="0" y2="<?= $padT + $plotH ?>" stroke="#d97706" stroke-width="1.2" stroke-dasharray="3 3" style="display: none; pointer-events: none;"/>

                    <?php foreach ($dailySeries as $idx => $pt):
                        $cx = $padL + ($idx + 0.5) * $stepX;
                        $bx = $cx - $barW / 2;
                        $curY = $padT + $plotH;
                        $segments = [
                            ['val' => $pt['err_503'],   'color' => '#0284c7'],
                            ['val' => $pt['err_429'],   'color' => '#f59e0b'],
                            ['val' => $pt['err_404'],   'color' => '#0f172a'],
                            ['val' => $pt['err_other'], 'color' => '#94a3b8'],
                        ];
                        foreach ($segments as $seg):
                            if ($seg['val'] <= 0) continue;
                            $sh = max(2, ($seg['val'] / $maxErrScale) * $plotH);
                            $curY = max($padT, $curY - $sh);
                    ?>
                        <rect x="<?= round($bx, 2) ?>" y="<?= round($curY, 2) ?>" width="<?= round($barW, 2) ?>" height="<?= round($sh, 2) ?>" fill="<?= $seg['color'] ?>"/>
                    <?php endforeach;
                        if ($nPts <= 10 || $idx === 0 || $idx === $nPts - 1 || ($idx % (int)ceil($nPts / 4) === 0 && ($nPts - 1 - $idx) >= 3)):
                    ?>
                        <text x="<?= round($cx, 2) ?>" y="<?= $svgH - 8 ?>" text-anchor="middle" font-size="10" fill="#64748b"><?= htmlspecialchars($pt['short_vn']) ?></text>
                    <?php endif; endforeach; ?>

                    <!-- Vùng bắt sự kiện rê chuột cho từng ngày -->
                    <?php foreach ($dailySeries as $idx => $pt):
                        $colX = $padL + $idx * $stepX;
                        $cx = $padL + ($idx + 0.5) * $stepX;
                        $dateFull = date('d/m/Y', strtotime($pt['date']));
                    ?>
                        <rect class="chart-hover-col"
                              x="<?= round($colX, 2) ?>" y="<?= $padT ?>"
                              width="<?= round($stepX, 2) ?>" height="<?= $plotH ?>"
                              fill="transparent" style="cursor: crosshair;"
                              data-idx="<?= $idx ?>"
                              data-colx="<?= round($colX, 2) ?>"
                              data-cx="<?= round($cx, 2) ?>"
                              data-date="<?= htmlspecialchars($dateFull) ?>"
                              data-total="<?= (int)$pt['errors_total'] ?>"
                              data-e404="<?= (int)$pt['err_404'] ?>"
                              data-e429="<?= (int)$pt['err_429'] ?>"
                              data-e503="<?= (int)$pt['err_503'] ?>"
                              data-eother="<?= (int)$pt['err_other'] ?>"/>
                    <?php endforeach; ?>
                </svg>
                <div class="studio-chart-tooltip" id="tooltip-errors"></div>
            </div>

            <div class="studio-legend">
                <span><span class="studio-legend-dot" style="background: #0f172a;"></span>Lỗi 404 (Không tìm thấy) (<?= $usageData['error_summary']['404'] ?>)</span>
                <span><span class="studio-legend-dot" style="background: #f59e0b;"></span>Lỗi 429 (Vượt hạn mức) (<?= $usageData['error_summary']['429'] ?>)</span>
                <span><span class="studio-legend-dot" style="background: #0284c7;"></span>Lỗi 503 (Quá tải dịch vụ) (<?= $usageData['error_summary']['503'] ?>)</span>
                <?php if (($usageData['error_summary']['other'] ?? 0) > 0): ?>
                    <span><span class="studio-legend-dot" style="background: #94a3b8;"></span>Lỗi khác (<?= $usageData['error_summary']['other'] ?>)</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

<?php elseif ($studioTab === 'rate-limit'): ?>
    <div class="studio-kpi-grid">
        <div class="stat-card" style="padding: 1.1rem 1.25rem;">
            <div class="stat-title" style="font-size: 0.85rem; color: #475569; font-weight: 600;">Lượt gọi / phút (RPM hiện tại)</div>
            <div class="stat-value" style="font-size: 1.7rem; font-weight: 800; color: #0d9488;"><?= number_format($usageData['rpm_current'], 0, ',', '.') ?> <span style="font-size: 0.9rem; color: #64748b;">/ ~15 lượt/phút</span></div>
        </div>
        <div class="stat-card" style="padding: 1.1rem 1.25rem;">
            <div class="stat-title" style="font-size: 0.85rem; color: #475569; font-weight: 600;">Token / phút (TPM hiện tại)</div>
            <div class="stat-value" style="font-size: 1.7rem; font-weight: 800; color: #0284c7;"><?= number_format($usageData['tpm_current'], 0, ',', '.') ?> <span style="font-size: 0.9rem; color: #64748b;">/ ~250K token/phút</span></div>
        </div>
        <div class="stat-card" style="padding: 1.1rem 1.25rem;">
            <div class="stat-title" style="font-size: 0.85rem; color: #475569; font-weight: 600;">Lượt gọi hôm nay (RPD)</div>
            <div class="stat-value" style="font-size: 1.7rem; font-weight: 800; color: #0f172a;"><?= number_format($usageData['rpd_current'], 0, ',', '.') ?> <span style="font-size: 0.9rem; color: #64748b;">/ ~1.000 lượt/ngày</span></div>
        </div>
    </div>

    <div class="card" style="border-radius: 12px;">
        <h3 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0 0 1rem 0;">Hiệu suất &amp; Tỷ lệ thành công theo từng mô hình</h3>
        <?php if (empty($modelBreakdown)): ?>
            <p style="color: #64748b; margin: 0;">Chưa có dữ liệu gọi API trong khoảng thời gian này. Nhấn <strong>Kiểm tra</strong> để tạo lượt kiểm tra đầu tiên.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; font-size: 0.78rem; text-transform: uppercase; color: #64748b;">
                            <th style="padding: 0.7rem; text-align: left;">Mã mô hình</th>
                            <th style="padding: 0.7rem; text-align: center;">Lượt gọi</th>
                            <th style="padding: 0.7rem; text-align: center;">Tỷ lệ thành công</th>
                            <th style="padding: 0.7rem; text-align: right;">Token đầu vào</th>
                            <th style="padding: 0.7rem; text-align: right;">Token đầu ra</th>
                            <th style="padding: 0.7rem; text-align: right;">Độ trễ trung bình</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($modelBreakdown as $mb):
                            $rate = $mb['requests'] > 0 ? round(($mb['success_count'] / $mb['requests']) * 100, 1) : 0;
                        ?>
                            <tr style="border-bottom: 1px solid #f1f5f9; font-size: 0.86rem;">
                                <td style="padding: 0.75rem; font-weight: 700; color: #0f172a;"><code><?= htmlspecialchars($mb['model_id']) ?></code></td>
                                <td style="padding: 0.75rem; text-align: center; font-weight: 700;"><?= number_format((int)$mb['requests'], 0, ',', '.') ?></td>
                                <td style="padding: 0.75rem; text-align: center;">
                                    <span class="badge" style="background: <?= $rate >= 80 ? '#ecfdf5' : '#fef3c7' ?>; color: <?= $rate >= 80 ? '#059669' : '#d97706' ?>; font-weight: 700;">
                                        <?= $rate ?>%
                                    </span>
                                </td>
                                <td style="padding: 0.75rem; text-align: right;"><?= number_format((int)$mb['input_tokens'], 0, ',', '.') ?></td>
                                <td style="padding: 0.75rem; text-align: right;"><?= number_format((int)$mb['output_tokens'], 0, ',', '.') ?></td>
                                <td style="padding: 0.75rem; text-align: right; color: #475569;"><?= number_format((int)round((float)$mb['avg_latency_ms']), 0, ',', '.') ?> ms</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php else: ?>
    <div class="studio-kpi-grid">
        <div class="stat-card" style="padding: 1.1rem 1.25rem;">
            <div class="stat-title" style="font-size: 0.85rem; color: #475569; font-weight: 600;">Gói dịch vụ</div>
            <div class="stat-value" style="font-size: 1.65rem; font-weight: 800; color: #0d9488;"><?= htmlspecialchars($billingTierLabel) ?></div>
            <div style="font-size: 0.8rem; color: #64748b; margin-top: 0.25rem;">Dự án: <?= htmlspecialchars($runtime['project_name']) ?></div>
        </div>
        <div class="stat-card" style="padding: 1.1rem 1.25rem;">
            <div class="stat-title" style="font-size: 0.85rem; color: #475569; font-weight: 600;">Chi phí ước tính</div>
            <div class="stat-value" style="font-size: 1.65rem; font-weight: 800; color: #0f172a;">0 VNĐ</div>
            <div style="font-size: 0.8rem; color: #059669; margin-top: 0.25rem;">Miễn phí trong hạn mức gói miễn phí</div>
        </div>
        <div class="stat-card" style="padding: 1.1rem 1.25rem;">
            <div class="stat-title" style="font-size: 0.85rem; color: #475569; font-weight: 600;">Tổng token đã tiêu thụ</div>
            <div class="stat-value" style="font-size: 1.65rem; font-weight: 800; color: #0284c7;"><?= number_format($usageData['total_tokens'], 0, ',', '.') ?></div>
            <div style="font-size: 0.8rem; color: #64748b; margin-top: 0.25rem;">Đầu vào: <?= number_format($usageData['total_input_tokens'], 0, ',', '.') ?> • Đầu ra: <?= number_format($usageData['total_output_tokens'], 0, ',', '.') ?></div>
        </div>
    </div>

    <div class="card" style="border-radius: 12px; border-left: 4px solid #0d9488;">
        <h3 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0 0 0.5rem 0;">Chính sách gói miễn phí &amp; Cơ chế tiết kiệm hạn mức</h3>
        <ul style="margin: 0; padding-left: 1.2rem; color: #475569; font-size: 0.88rem; line-height: 1.65;">
            <li>Khóa API đang dùng thuộc <strong>gói miễn phí</strong> của Google AI (không phát sinh chi phí thanh toán).</li>
            <li>Khi một mô hình hết hạn mức (<code>429 Vượt hạn mức</code>) hoặc quá tải (<code>503 Quá tải dịch vụ</code>), hệ thống tự động đánh dấu tạm nghỉ và chuyển ngay sang phiên bản kế tiếp khả dụng.</li>
            <li>Nếu mất kết nối Internet hoàn toàn, trợ lý ảo và bộ gợi ý việc làm vẫn tự động chạy qua <strong>AI nội bộ JobLink</strong> để không gián đoạn người dùng.</li>
        </ul>
    </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const escapeHtml = (val) => String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const fmtNum = (val) => Number(val || 0).toLocaleString('vi-VN');

    const probeBtn = document.getElementById('btn-probe-gemini');
    const probeText = document.getElementById('btn-probe-text');
    const resultBox = document.getElementById('probe-result-box');

    if (probeBtn && resultBox) {
        probeBtn.addEventListener('click', function() {
            probeBtn.disabled = true;
            if (probeText) probeText.textContent = 'Đang kiểm tra...';
            resultBox.style.display = 'block';
            resultBox.innerHTML = '<div class="card" style="background:#f8fafc; color:#475569;">Đang kết nối Google Gemini API bằng khóa tích hợp sẵn và tự động chọn phiên bản lớn nhất khả dụng...</div>';

            fetch('<?= url('/admin/api/ai-test') ?>', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                probeBtn.disabled = false;
                if (probeText) probeText.textContent = 'Kiểm tra';

                if (data.success) {
                    const activeEl = document.getElementById('runtime-active-model');
                    const verEl = document.getElementById('runtime-active-ver');
                    if (activeEl && data.model) activeEl.textContent = data.model;
                    if (verEl && (data.model_version || data.model)) verEl.textContent = data.model_version || data.model;

                    resultBox.innerHTML = `
                        <div class="card" style="background:#f0fdf4; border-color:#86efac; color:#166534;">
                            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
                                <strong>${escapeHtml(data.provider || 'Google Gemini Cloud AI')} đang hoạt động!</strong>
                                <span class="badge" style="background:#bbf7d0; color:#166534;">Độ trễ: ${fmtNum(data.latency)} ms</span>
                            </div>
                            <div style="font-size:0.86rem; margin-top:0.4rem;">
                                <strong>Mô hình khả dụng lớn nhất:</strong> <code>${escapeHtml(data.model)}</code> •
                                <strong>Phiên bản:</strong> <code>${escapeHtml(data.model_version || data.model)}</code> •
                                <strong>Token:</strong> ${fmtNum(data.input_tokens)} vào / ${fmtNum(data.output_tokens)} ra
                            </div>
                        </div>
                    `;
                    if (typeof Toast !== 'undefined') Toast.show(data.message || 'Kết nối Gemini API thành công!', 'success');
                } else {
                    resultBox.innerHTML = `
                        <div class="card" style="background:#fef2f2; border-color:#fca5a5; color:#991b1b;">
                            <strong>Kiểm tra API thất bại:</strong> ${escapeHtml(data.message || 'Không thể kết nối Google Gemini API.')}
                        </div>
                    `;
                    if (typeof Toast !== 'undefined') Toast.show(data.message || 'Kiểm tra thất bại!', 'error');
                }
            })
            .catch(() => {
                probeBtn.disabled = false;
                if (probeText) probeText.textContent = 'Kiểm tra';
                resultBox.innerHTML = '<div class="card" style="background:#fef2f2; border-color:#fca5a5; color:#991b1b;">Lỗi kết nối máy chủ nội bộ.</div>';
            });
        });
    }

    // Tooltip tương tác khi rê chuột vào các biểu đồ
    document.querySelectorAll('.studio-chart-wrap').forEach(function(wrap) {
        const chartType = wrap.getAttribute('data-chart');
        const svg = wrap.querySelector('svg');
        const tooltip = wrap.querySelector('.studio-chart-tooltip');
        const band = wrap.querySelector('.chart-hover-band');
        const guide = wrap.querySelector('.chart-hover-guide');
        const cols = wrap.querySelectorAll('.chart-hover-col');
        if (!svg || !tooltip || !cols.length) return;

        const resetActiveState = () => {
            tooltip.style.display = 'none';
            if (band) band.style.display = 'none';
            if (guide) guide.style.display = 'none';
            wrap.querySelectorAll('.chart-dot').forEach(d => d.setAttribute('r', '3.2'));
        };

        const positionTooltip = (clientX, clientY) => {
            const rect = wrap.getBoundingClientRect();
            const localX = clientX - rect.left;
            const localY = clientY - rect.top;
            const tipW = tooltip.offsetWidth;
            const tipH = tooltip.offsetHeight;

            let left = localX + 14;
            if (left + tipW > rect.width - 6) {
                left = localX - tipW - 14;
            }
            left = Math.max(4, Math.min(left, Math.max(4, rect.width - tipW - 4)));

            let top = localY - tipH / 2;
            top = Math.max(4, Math.min(top, Math.max(4, rect.height - tipH - 4)));

            tooltip.style.left = left + 'px';
            tooltip.style.top = top + 'px';
        };

        const renderTooltipContent = (col) => {
            const d = col.dataset;
            if (chartType === 'requests') {
                const reqs = Number(d.requests || 0);
                const latHtml = reqs > 0
                    ? `<div class="studio-chart-tooltip-row"><span class="studio-chart-tooltip-label">Độ trễ TB</span><span class="studio-chart-tooltip-val">${fmtNum(d.latency)} ms</span></div>`
                    : '';
                return `
                    <div class="studio-chart-tooltip-date">Ngày ${escapeHtml(d.date)}</div>
                    <div class="studio-chart-tooltip-row">
                        <span class="studio-chart-tooltip-label"><span class="studio-legend-dot" style="background:#94a3b8;margin-right:0;"></span>Tổng lượt gọi</span>
                        <span class="studio-chart-tooltip-val">${fmtNum(reqs)} lượt</span>
                    </div>
                    <div class="studio-chart-tooltip-row">
                        <span class="studio-chart-tooltip-label"><span class="studio-legend-dot" style="background:#22c55e;margin-right:0;"></span>Thành công</span>
                        <span class="studio-chart-tooltip-val">${fmtNum(d.success)} lượt (${escapeHtml(d.rate)})</span>
                    </div>
                    <div class="studio-chart-tooltip-row">
                        <span class="studio-chart-tooltip-label">Thất bại / Lỗi</span>
                        <span class="studio-chart-tooltip-val">${fmtNum(d.errors)} lượt</span>
                    </div>
                    <div class="studio-chart-tooltip-row">
                        <span class="studio-chart-tooltip-label">Token (Vào / Ra)</span>
                        <span class="studio-chart-tooltip-val">${fmtNum(d.inTokens)} / ${fmtNum(d.outTokens)}</span>
                    </div>
                    ${latHtml}
                `;
            }
            return `
                <div class="studio-chart-tooltip-date">Ngày ${escapeHtml(d.date)}</div>
                <div class="studio-chart-tooltip-row">
                    <span class="studio-chart-tooltip-label">Tổng lỗi API</span>
                    <span class="studio-chart-tooltip-val">${fmtNum(d.total)} lỗi</span>
                </div>
                <div class="studio-chart-tooltip-row">
                    <span class="studio-chart-tooltip-label"><span class="studio-legend-dot" style="background:#64748b;margin-right:0;"></span>Lỗi 404 (Không tìm thấy)</span>
                    <span class="studio-chart-tooltip-val">${fmtNum(d.e404)}</span>
                </div>
                <div class="studio-chart-tooltip-row">
                    <span class="studio-chart-tooltip-label"><span class="studio-legend-dot" style="background:#f59e0b;margin-right:0;"></span>Lỗi 429 (Vượt hạn mức)</span>
                    <span class="studio-chart-tooltip-val">${fmtNum(d.e429)}</span>
                </div>
                <div class="studio-chart-tooltip-row">
                    <span class="studio-chart-tooltip-label"><span class="studio-legend-dot" style="background:#38bdf8;margin-right:0;"></span>Lỗi 503 (Quá tải dịch vụ)</span>
                    <span class="studio-chart-tooltip-val">${fmtNum(d.e503)}</span>
                </div>
                <div class="studio-chart-tooltip-row">
                    <span class="studio-chart-tooltip-label"><span class="studio-legend-dot" style="background:#94a3b8;margin-right:0;"></span>Lỗi khác</span>
                    <span class="studio-chart-tooltip-val">${fmtNum(d.eother)}</span>
                </div>
            `;
        };

        cols.forEach(function(col) {
            const onHover = function(clientX, clientY) {
                const idx = col.getAttribute('data-idx');
                const colX = col.getAttribute('data-colx');
                const cx = col.getAttribute('data-cx');

                if (band) {
                    band.setAttribute('x', colX);
                    band.style.display = 'block';
                }
                if (guide) {
                    guide.setAttribute('x1', cx);
                    guide.setAttribute('x2', cx);
                    guide.style.display = 'block';
                }

                wrap.querySelectorAll('.chart-dot').forEach(d => {
                    d.setAttribute('r', d.getAttribute('data-idx') === idx ? '5.2' : '3.2');
                });

                tooltip.innerHTML = renderTooltipContent(col);
                tooltip.style.display = 'block';
                positionTooltip(clientX, clientY);
            };

            col.addEventListener('mouseenter', function(e) {
                onHover(e.clientX, e.clientY);
            });
            col.addEventListener('mousemove', function(e) {
                onHover(e.clientX, e.clientY);
            });
            col.addEventListener('touchstart', function(e) {
                if (e.touches && e.touches[0]) {
                    onHover(e.touches[0].clientX, e.touches[0].clientY);
                }
            }, { passive: true });
        });

        svg.addEventListener('mouseleave', resetActiveState);
    });
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/admin_layout.php';
?>
