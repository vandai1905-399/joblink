<?php
ob_start();
$daysParam = isset($_GET['days']) ? (int)$_GET['days'] : 28;
if (!in_array($daysParam, [7, 28, 90, 0], true)) {
    $daysParam = 28;
}
$studioTab = $_GET['tab'] ?? 'usage';
if (!in_array($studioTab, ['usage', 'rate-limit', 'billing', 'logs', 'models'], true)) {
    $studioTab = 'usage';
}

$runtime = AIConfig::getRuntimeInfo(false);
$usageData = AIService::getApiUsageDashboardData($daysParam);
$dailySeries = $usageData['daily_series'] ?? [];
$modelBreakdown = $usageData['model_breakdown'] ?? [];
$recentLogs = $usageData['recent_logs'] ?? [];
$modelsMeta = $runtime['models_meta'] ?? [];
$candidateModels = $runtime['candidate_models'] ?? [];

$cooldownRaw = AIConfig::get('ai_model_cooldowns', '');
$cooldowns = !empty($cooldownRaw) ? (json_decode($cooldownRaw, true) ?: []) : [];
$nowTs = time();

$timeLabels = [
    7  => '7 Days',
    28 => '28 Days',
    90 => '90 Days',
    0  => 'All Time',
];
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

<!-- HEADER -->
<div style="margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
    <div>
        <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap; margin-bottom: 0.3rem;">
            <span style="color: #0d9488; display: inline-flex; align-items: center;"><?= icon('nav_gemini_star', '', 24) ?></span>
            <h1 style="font-size: 1.55rem; font-weight: 800; color: var(--dark); margin: 0;">Gemini API &amp; AI Studio</h1>
            <span class="badge" style="background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; font-size: 0.76rem; font-weight: 700; padding: 0.25rem 0.65rem; border-radius: 999px;">
                • <?= htmlspecialchars($runtime['billing_tier']) ?>
            </span>
            <span class="badge badge-success" style="font-size: 0.76rem; font-weight: 700; background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; padding: 0.25rem 0.65rem; border-radius: 999px;">
                <?= icon('check', '', 13) ?> Tự động chọn ver lớn nhất
            </span>
        </div>
        <p style="color: var(--slate-500); font-size: 0.9rem; margin: 0;">
            Giám sát API đang chạy, phiên bản model tự động, token tiêu thụ, tỷ lệ thành công và nhật ký từ Google AI Studio.
        </p>
    </div>

    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
        <button type="button" id="btn-probe-gemini" class="btn btn-primary" style="font-weight: 700; display: inline-flex; align-items: center; gap: 0.4rem;">
            <?= icon('refresh', '', 15) ?> <span id="btn-probe-text">Kiểm tra API &amp; Quét ver mới nhất</span>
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
        <div class="runtime-info-sub">Dự phòng: <?= htmlspecialchars($runtime['fallback_engine']) ?></div>
    </div>

    <div class="runtime-info-item" style="border-left: 4px solid #0284c7;">
        <div class="runtime-info-label">Model &amp; Ver đang chạy</div>
        <div class="runtime-info-value" id="runtime-active-model" style="color: #0369a1;"><?= htmlspecialchars($runtime['active_model']) ?></div>
        <div class="runtime-info-sub">
            Ver: <code id="runtime-active-ver"><?= htmlspecialchars($runtime['active_version']) ?></code>
            <?php if ($runtime['highest_model'] !== $runtime['active_model']): ?>
                • Ver cao nhất: <strong><?= htmlspecialchars($runtime['highest_model']) ?></strong>
            <?php endif; ?>
        </div>
    </div>

    <div class="runtime-info-item" style="border-left: 4px solid #7c3aed;">
        <div class="runtime-info-label">API Key tích hợp sẵn</div>
        <div class="runtime-info-value" style="font-family: monospace; font-size: 0.88rem;"><?= htmlspecialchars($runtime['masked_key']) ?></div>
        <div class="runtime-info-sub">Nguồn: <code>config/AIConfig.php</code></div>
    </div>

    <div class="runtime-info-item" style="border-left: 4px solid #059669;">
        <div class="runtime-info-label">Tỷ lệ thành công &amp; Độ trễ TB</div>
        <div class="runtime-info-value" style="color: #059669;">
            <?= number_format($usageData['success_rate'], 1) ?>%
            <span style="font-size: 0.85rem; color: #64748b; font-weight: 700;">(<?= $usageData['avg_latency_ms'] ?> ms)</span>
        </div>
        <div class="runtime-info-sub">
            <?= !empty($runtime['last_active_at']) ? 'Hoạt động gần nhất: ' . date('H:i d/m/Y', strtotime($runtime['last_active_at'])) : 'Sẵn sàng gọi API v1beta' ?>
        </div>
    </div>
</div>

<!-- THANH TAB GIỐNG GOOGLE AI STUDIO (PROJECT / USAGE & BILLING / OBSERVE) -->
<div class="ai-studio-tabs">
    <a href="<?= url('/admin/ai-studio?tab=usage&days=' . $daysParam) ?>" class="ai-studio-tab <?= $studioTab === 'usage' ? 'active' : '' ?>">
        <?= icon('chart', '', 15) ?> <span>Usage</span>
    </a>
    <a href="<?= url('/admin/ai-studio?tab=rate-limit&days=' . $daysParam) ?>" class="ai-studio-tab <?= $studioTab === 'rate-limit' ? 'active' : '' ?>">
        <?= icon('activity', '', 15) ?> <span>Rate Limit</span>
    </a>
    <a href="<?= url('/admin/ai-studio?tab=billing&days=' . $daysParam) ?>" class="ai-studio-tab <?= $studioTab === 'billing' ? 'active' : '' ?>">
        <?= icon('dollar', '', 15) ?> <span>Spend &amp; Billing</span>
    </a>
    <a href="<?= url('/admin/ai-studio?tab=logs&days=' . $daysParam) ?>" class="ai-studio-tab <?= $studioTab === 'logs' ? 'active' : '' ?>">
        <?= icon('file_text', '', 15) ?> <span>Logs (<?= count($recentLogs) ?>)</span>
    </a>
    <a href="<?= url('/admin/ai-studio?tab=models&days=' . $daysParam) ?>" class="ai-studio-tab <?= $studioTab === 'models' ? 'active' : '' ?>">
        <?= icon('key', '', 15) ?> <span>API Key &amp; Models (<?= count($modelsMeta) ?>)</span>
    </a>
</div>

<?php if ($studioTab === 'usage'): ?>
    <!-- BỘ LỌC PROJECT & TIME RANGE GIỐNG GOOGLE AI STUDIO -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.85rem; margin-bottom: 1.25rem;">
        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.4rem 0.75rem; font-size: 0.85rem;">
                <span style="color: #64748b; font-weight: 600;">Project</span>
                <strong style="color: #0f172a;"><?= htmlspecialchars($runtime['project_name']) ?> (JobLink)</strong>
            </div>

            <form method="GET" action="<?= url('/admin/ai-studio') ?>" style="display: inline-flex; align-items: center; gap: 0.5rem; margin: 0;">
                <input type="hidden" name="tab" value="usage">
                <div style="display: inline-flex; align-items: center; gap: 0.4rem; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.25rem 0.65rem; font-size: 0.85rem;">
                    <span style="color: #64748b; font-weight: 600;">Time Range</span>
                    <select name="days" onchange="this.form.submit()" style="border: none; background: transparent; font-weight: 700; color: #0f172a; outline: none; cursor: pointer;">
                        <?php foreach ($timeLabels as $dVal => $dLabel): ?>
                            <option value="<?= $dVal ?>" <?= $daysParam === $dVal ? 'selected' : '' ?>><?= $dLabel ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>

        <div style="font-size: 0.82rem; color: #64748b; font-weight: 600; display: inline-flex; align-items: center; gap: 0.35rem;">
            <?= icon('clock', '', 14) ?> <span>GMT+7 (Asia/Ho_Chi_Minh)</span>
        </div>
    </div>

    <!-- 3 KPI CARDS: TOTAL INPUT TOKENS / TOTAL OUTPUT TOKENS / TOTAL REQUESTS -->
    <div class="studio-kpi-grid">
        <div class="stat-card" style="padding: 1.1rem 1.25rem;">
            <div class="stat-title" style="font-size: 0.85rem; color: #475569; font-weight: 600; margin-bottom: 0.45rem;">Total input tokens</div>
            <div class="stat-value" style="font-size: 1.85rem; font-weight: 800; color: #0f172a;">
                <?= number_format($usageData['total_input_tokens']) ?>
            </div>
        </div>

        <div class="stat-card" style="padding: 1.1rem 1.25rem;">
            <div class="stat-title" style="font-size: 0.85rem; color: #475569; font-weight: 600; margin-bottom: 0.45rem;">Total output tokens</div>
            <div class="stat-value" style="font-size: 1.85rem; font-weight: 800; color: #0f172a;">
                <?= number_format($usageData['total_output_tokens']) ?>
            </div>
        </div>

        <div class="stat-card" style="padding: 1.1rem 1.25rem;">
            <div class="stat-title" style="font-size: 0.85rem; color: #475569; font-weight: 600; margin-bottom: 0.45rem;">Total requests</div>
            <div class="stat-value" style="font-size: 1.85rem; font-weight: 800; color: #0f172a;">
                <?= number_format($usageData['total_requests']) ?>
            </div>
        </div>
    </div>

    <!-- OVERVIEW CHARTS -->
    <div style="display: flex; align-items: center; gap: 0.45rem; margin-bottom: 0.85rem;">
        <h2 style="font-size: 1.15rem; font-weight: 800; color: #0f172a; margin: 0;">Overview</h2>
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
        <!-- CHART 1: TOTAL API REQUESTS + SUCCESS RATE -->
        <div class="studio-chart-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                <strong style="font-size: 0.95rem; color: #0f172a;">Total API Requests</strong>
                <span style="font-size: 0.78rem; color: #64748b; font-weight: 600;">All API Keys (Embedded)</span>
            </div>

            <svg viewBox="0 0 <?= $svgW ?> <?= $svgH ?>" style="width: 100%; height: auto; display: block;">
                <!-- Grid horizontal -->
                <?php for ($g = 0; $g <= 2; $g++):
                    $y = $padT + ($plotH * $g / 2);
                    $reqTick = round($maxReqScale * (1 - $g / 2));
                    $pctTick = (100 - $g * 50) . '%';
                ?>
                    <line x1="<?= $padL ?>" y1="<?= $y ?>" x2="<?= $svgW - $padR ?>" y2="<?= $y ?>" stroke="#e2e8f0" stroke-width="1"/>
                    <text x="<?= $padL - 6 ?>" y="<?= $y + 4 ?>" text-anchor="end" font-size="10" fill="#64748b"><?= $reqTick ?></text>
                    <text x="<?= $svgW - $padR + 6 ?>" y="<?= $y + 4 ?>" text-anchor="start" font-size="10" fill="#64748b"><?= $pctTick ?></text>
                <?php endfor; ?>

                <!-- Bars: Requests -->
                <?php
                $linePoints = [];
                foreach ($dailySeries as $idx => $pt):
                    $cx = $padL + ($idx + 0.5) * $stepX;
                    $bx = $cx - $barW / 2;
                    $bh = ($pt['requests'] / $maxReqScale) * $plotH;
                    $by = $padT + $plotH - $bh;
                    if ($pt['requests'] > 0):
                ?>
                    <rect x="<?= round($bx, 2) ?>" y="<?= round($by, 2) ?>" width="<?= round($barW, 2) ?>" height="<?= round(max(2, $bh), 2) ?>" rx="2" fill="#0f172a">
                        <title><?= $pt['date'] ?>: <?= $pt['requests'] ?> requests (Success: <?= $pt['success_rate'] ?>%)</title>
                    </rect>
                <?php
                    endif;
                    if ($pt['success_rate'] !== null) {
                        $ly = $padT + $plotH * (1 - ($pt['success_rate'] / 100));
                        $linePoints[] = round($cx, 2) . ',' . round($ly, 2);
                    }
                    // X labels every ~7 days or endpoints
                    if ($idx === 0 || $idx === $nPts - 1 || ($nPts > 10 && $idx % (int)ceil($nPts / 4) === 0)):
                ?>
                    <text x="<?= round($cx, 2) ?>" y="<?= $svgH - 8 ?>" text-anchor="middle" font-size="10" fill="#64748b"><?= htmlspecialchars($pt['short_vn']) ?></text>
                <?php endif; endforeach; ?>

                <!-- Success Rate Line -->
                <?php if (count($linePoints) >= 2): ?>
                    <polyline fill="none" stroke="#16a34a" stroke-width="1.8" points="<?= implode(' ', $linePoints) ?>"/>
                <?php elseif (count($linePoints) === 1):
                    list($px, $py) = explode(',', $linePoints[0]);
                ?>
                    <circle cx="<?= $px ?>" cy="<?= $py ?>" r="3.5" fill="#16a34a"/>
                <?php endif; ?>
            </svg>

            <div class="studio-legend">
                <span><span class="studio-legend-dot" style="background: #0f172a;"></span>Gemini API Key</span>
                <span><span class="studio-legend-dot" style="background: #16a34a;"></span>Success Rate</span>
            </div>
        </div>

        <!-- CHART 2: TOTAL API ERRORS -->
        <div class="studio-chart-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                <strong style="font-size: 0.95rem; color: #0f172a;">Total API Errors</strong>
                <span style="font-size: 0.78rem; color: #64748b; font-weight: 600;">
                    Tổng lỗi: <?= number_format($usageData['error_requests']) ?>
                </span>
            </div>

            <svg viewBox="0 0 <?= $svgW ?> <?= $svgH ?>" style="width: 100%; height: auto; display: block;">
                <?php for ($g = 0; $g <= 2; $g++):
                    $y = $padT + ($plotH * $g / 2);
                    $errTick = round($maxErrScale * (1 - $g / 2));
                ?>
                    <line x1="<?= $padL ?>" y1="<?= $y ?>" x2="<?= $svgW - $padR ?>" y2="<?= $y ?>" stroke="#e2e8f0" stroke-width="1"/>
                    <text x="<?= $svgW - $padR + 6 ?>" y="<?= $y + 4 ?>" text-anchor="start" font-size="10" fill="#64748b"><?= $errTick ?></text>
                <?php endfor; ?>

                <?php foreach ($dailySeries as $idx => $pt):
                    $cx = $padL + ($idx + 0.5) * $stepX;
                    $bx = $cx - $barW / 2;
                    $curY = $padT + $plotH;
                    $segments = [
                        ['val' => $pt['err_503'],   'color' => '#0284c7', 'name' => '503 ServiceUnavailable'],
                        ['val' => $pt['err_429'],   'color' => '#f59e0b', 'name' => '429 QuotaExceeded'],
                        ['val' => $pt['err_404'],   'color' => '#0f172a', 'name' => '404 NotFound'],
                        ['val' => $pt['err_other'], 'color' => '#94a3b8', 'name' => 'Other Error'],
                    ];
                    foreach ($segments as $seg):
                        if ($seg['val'] <= 0) continue;
                        $sh = max(2, ($seg['val'] / $maxErrScale) * $plotH);
                        $curY -= $sh;
                ?>
                    <rect x="<?= round($bx, 2) ?>" y="<?= round($curY, 2) ?>" width="<?= round($barW, 2) ?>" height="<?= round($sh, 2) ?>" fill="<?= $seg['color'] ?>">
                        <title><?= $pt['date'] ?> - <?= $seg['name'] ?>: <?= $seg['val'] ?></title>
                    </rect>
                <?php endforeach;
                    if ($idx === 0 || $idx === $nPts - 1 || ($nPts > 10 && $idx % (int)ceil($nPts / 4) === 0)):
                ?>
                    <text x="<?= round($cx, 2) ?>" y="<?= $svgH - 8 ?>" text-anchor="middle" font-size="10" fill="#64748b"><?= htmlspecialchars($pt['short_vn']) ?></text>
                <?php endif; endforeach; ?>
            </svg>

            <div class="studio-legend">
                <span><span class="studio-legend-dot" style="background: #0f172a;"></span>404 NotFound (<?= $usageData['error_summary']['404'] ?>)</span>
                <span><span class="studio-legend-dot" style="background: #f59e0b;"></span>429 QuotaExceeded (<?= $usageData['error_summary']['429'] ?>)</span>
                <span><span class="studio-legend-dot" style="background: #0284c7;"></span>503 ServiceUnavailable (<?= $usageData['error_summary']['503'] ?>)</span>
            </div>
        </div>
    </div>

<?php elseif ($studioTab === 'rate-limit'): ?>
    <div class="studio-kpi-grid">
        <div class="stat-card" style="padding: 1.1rem 1.25rem;">
            <div class="stat-title" style="font-size: 0.85rem; color: #475569; font-weight: 600;">Requests / Minute (RPM hiện tại)</div>
            <div class="stat-value" style="font-size: 1.7rem; font-weight: 800; color: #0d9488;"><?= $usageData['rpm_current'] ?> <span style="font-size: 0.9rem; color: #64748b;">/ ~15 RPM</span></div>
        </div>
        <div class="stat-card" style="padding: 1.1rem 1.25rem;">
            <div class="stat-title" style="font-size: 0.85rem; color: #475569; font-weight: 600;">Tokens / Minute (TPM hiện tại)</div>
            <div class="stat-value" style="font-size: 1.7rem; font-weight: 800; color: #0284c7;"><?= number_format($usageData['tpm_current']) ?> <span style="font-size: 0.9rem; color: #64748b;">/ ~250K TPM</span></div>
        </div>
        <div class="stat-card" style="padding: 1.1rem 1.25rem;">
            <div class="stat-title" style="font-size: 0.85rem; color: #475569; font-weight: 600;">Requests Today (RPD hôm nay)</div>
            <div class="stat-value" style="font-size: 1.7rem; font-weight: 800; color: #0f172a;"><?= number_format($usageData['rpd_current']) ?> <span style="font-size: 0.9rem; color: #64748b;">/ ~1,000 RPD</span></div>
        </div>
    </div>

    <div class="card" style="border-radius: 12px;">
        <h3 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0 0 1rem 0;">Hiệu suất &amp; Tỷ lệ thành công theo từng Model</h3>
        <?php if (empty($modelBreakdown)): ?>
            <p style="color: #64748b; margin: 0;">Chưa có dữ liệu gọi API trong khoảng thời gian này. Nhấn <strong>Kiểm tra API &amp; Quét ver mới nhất</strong> để tạo lượt kiểm tra đầu tiên.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; font-size: 0.78rem; text-transform: uppercase; color: #64748b;">
                            <th style="padding: 0.7rem; text-align: left;">Model ID</th>
                            <th style="padding: 0.7rem; text-align: center;">Requests</th>
                            <th style="padding: 0.7rem; text-align: center;">Success Rate</th>
                            <th style="padding: 0.7rem; text-align: right;">Input Tokens</th>
                            <th style="padding: 0.7rem; text-align: right;">Output Tokens</th>
                            <th style="padding: 0.7rem; text-align: right;">Avg Latency</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($modelBreakdown as $mb):
                            $rate = $mb['requests'] > 0 ? round(($mb['success_count'] / $mb['requests']) * 100, 1) : 0;
                        ?>
                            <tr style="border-bottom: 1px solid #f1f5f9; font-size: 0.86rem;">
                                <td style="padding: 0.75rem; font-weight: 700; color: #0f172a;"><code><?= htmlspecialchars($mb['model_id']) ?></code></td>
                                <td style="padding: 0.75rem; text-align: center; font-weight: 700;"><?= number_format((int)$mb['requests']) ?></td>
                                <td style="padding: 0.75rem; text-align: center;">
                                    <span class="badge" style="background: <?= $rate >= 80 ? '#ecfdf5' : '#fef3c7' ?>; color: <?= $rate >= 80 ? '#059669' : '#d97706' ?>; font-weight: 700;">
                                        <?= $rate ?>%
                                    </span>
                                </td>
                                <td style="padding: 0.75rem; text-align: right;"><?= number_format((int)$mb['input_tokens']) ?></td>
                                <td style="padding: 0.75rem; text-align: right;"><?= number_format((int)$mb['output_tokens']) ?></td>
                                <td style="padding: 0.75rem; text-align: right; color: #475569;"><?= (int)round((float)$mb['avg_latency_ms']) ?> ms</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php elseif ($studioTab === 'billing'): ?>
    <div class="studio-kpi-grid">
        <div class="stat-card" style="padding: 1.1rem 1.25rem;">
            <div class="stat-title" style="font-size: 0.85rem; color: #475569; font-weight: 600;">Gói dịch vụ (Tier)</div>
            <div class="stat-value" style="font-size: 1.65rem; font-weight: 800; color: #0d9488;"><?= htmlspecialchars($runtime['billing_tier']) ?></div>
            <div style="font-size: 0.8rem; color: #64748b; margin-top: 0.25rem;">Project: <?= htmlspecialchars($runtime['project_name']) ?></div>
        </div>
        <div class="stat-card" style="padding: 1.1rem 1.25rem;">
            <div class="stat-title" style="font-size: 0.85rem; color: #475569; font-weight: 600;">Chi phí ước tính (Spend)</div>
            <div class="stat-value" style="font-size: 1.65rem; font-weight: 800; color: #0f172a;">$0.00</div>
            <div style="font-size: 0.8rem; color: #059669; margin-top: 0.25rem;">Miễn phí trong hạn mức Free tier</div>
        </div>
        <div class="stat-card" style="padding: 1.1rem 1.25rem;">
            <div class="stat-title" style="font-size: 0.85rem; color: #475569; font-weight: 600;">Tổng Tokens đã tiêu thụ</div>
            <div class="stat-value" style="font-size: 1.65rem; font-weight: 800; color: #0284c7;"><?= number_format($usageData['total_tokens']) ?></div>
            <div style="font-size: 0.8rem; color: #64748b; margin-top: 0.25rem;">In: <?= number_format($usageData['total_input_tokens']) ?> • Out: <?= number_format($usageData['total_output_tokens']) ?></div>
        </div>
    </div>

    <div class="card" style="border-radius: 12px; border-left: 4px solid #0d9488;">
        <h3 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0 0 0.5rem 0;">Chính sách Free tier &amp; Cơ chế tiết kiệm Quota</h3>
        <ul style="margin: 0; padding-left: 1.2rem; color: #475569; font-size: 0.88rem; line-height: 1.65;">
            <li>API Key đang dùng thuộc gói <strong>Free tier</strong> của Google AI Studio (không phát sinh phí thẻ).</li>
            <li>Khi một model hết hạn mức (<code>429 QuotaExceeded</code>) hoặc quá tải (<code>503</code>), hệ thống tự động đánh dấu cooldown và chuyển ngay sang phiên bản kế tiếp khả dụng.</li>
            <li>Nếu mất kết nối Internet hoàn toàn, chatbot và bộ gợi ý việc làm vẫn tự động chạy qua <strong>JobLink Local AI Engine</strong> để không gián đoạn người dùng.</li>
        </ul>
    </div>

<?php elseif ($studioTab === 'logs'): ?>
    <div class="card" style="border-radius: 12px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.5rem;">
            <h3 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0;">Observe • Nhật ký gọi Gemini API gần nhất</h3>
            <span style="font-size: 0.8rem; color: #64748b;">50 lượt gọi mới nhất</span>
        </div>

        <?php if (empty($recentLogs)): ?>
            <p style="color: #64748b; margin: 0;">Chưa có bản ghi API nào. Hãy nhấn <strong>Kiểm tra API &amp; Quét ver mới nhất</strong> hoặc trò chuyện với Joby AI.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; font-size: 0.76rem; text-transform: uppercase; color: #64748b;">
                            <th style="padding: 0.65rem; text-align: left;">Thời gian</th>
                            <th style="padding: 0.65rem; text-align: left;">Model</th>
                            <th style="padding: 0.65rem; text-align: center;">Nguồn</th>
                            <th style="padding: 0.65rem; text-align: right;">In / Out Tokens</th>
                            <th style="padding: 0.65rem; text-align: right;">Latency</th>
                            <th style="padding: 0.65rem; text-align: left;">HTTP Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentLogs as $lg):
                            $ok = ((int)$lg['success'] === 1);
                        ?>
                            <tr style="border-bottom: 1px solid #f1f5f9; font-size: 0.84rem;">
                                <td style="padding: 0.65rem; white-space: nowrap; color: #475569;"><?= date('H:i:s d/m', strtotime($lg['created_at'])) ?></td>
                                <td style="padding: 0.65rem;"><code><?= htmlspecialchars($lg['model_id']) ?></code></td>
                                <td style="padding: 0.65rem; text-align: center;"><span class="badge" style="background: #f1f5f9; color: #334155;"><?= htmlspecialchars($lg['caller'] ?: 'general') ?></span></td>
                                <td style="padding: 0.65rem; text-align: right;"><?= number_format((int)$lg['input_tokens']) ?> / <?= number_format((int)$lg['output_tokens']) ?></td>
                                <td style="padding: 0.65rem; text-align: right; color: #475569;"><?= (int)$lg['latency_ms'] ?> ms</td>
                                <td style="padding: 0.65rem;">
                                    <?php if ($ok): ?>
                                        <span class="badge" style="background: #ecfdf5; color: #059669; font-weight: 700;">200 OK</span>
                                    <?php else: ?>
                                        <span class="badge" style="background: #fef2f2; color: #dc2626; font-weight: 700;" title="<?= htmlspecialchars($lg['error_reason'] ?? '') ?>">
                                            <?= (int)$lg['http_code'] ?> <?= htmlspecialchars($lg['status_text']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php else: /* models & api key */ ?>
    <div class="card" style="border-radius: 12px; margin-bottom: 1.25rem;">
        <h3 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0 0 0.85rem 0;">Project &amp; API Key tích hợp sẵn trong mã nguồn</h3>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.85rem;">
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.85rem;">
                <div style="font-size: 0.75rem; color: #64748b; font-weight: 700;">PROJECT</div>
                <div style="font-weight: 800; color: #0f172a; margin-top: 0.2rem;"><?= htmlspecialchars($runtime['project_name']) ?></div>
            </div>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.85rem;">
                <div style="font-size: 0.75rem; color: #64748b; font-weight: 700;">API KEY (HARDCODED)</div>
                <div style="font-family: monospace; font-weight: 700; color: #0f766e; margin-top: 0.2rem;"><?= htmlspecialchars($runtime['masked_key']) ?></div>
            </div>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.85rem;">
                <div style="font-size: 0.75rem; color: #64748b; font-weight: 700;">ENDPOINT</div>
                <div style="font-family: monospace; font-size: 0.82rem; color: #334155; margin-top: 0.2rem;">v1beta/models/*:generateContent</div>
            </div>
        </div>
    </div>

    <div class="card" style="border-radius: 12px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.5rem;">
            <h3 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0;">Danh sách Model Gemini (Xếp theo ver lớn nhất → nhỏ hơn)</h3>
            <span style="font-size: 0.8rem; color: #64748b;">Hệ thống tự ưu tiên từ trên xuống</span>
        </div>

        <div class="table-responsive">
            <table class="table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; font-size: 0.76rem; text-transform: uppercase; color: #64748b;">
                        <th style="padding: 0.65rem; text-align: center;">Thứ tự</th>
                        <th style="padding: 0.65rem; text-align: left;">Model ID</th>
                        <th style="padding: 0.65rem; text-align: left;">Tên hiển thị</th>
                        <th style="padding: 0.65rem; text-align: left;">Version</th>
                        <th style="padding: 0.65rem; text-align: right;">Input / Output Limit</th>
                        <th style="padding: 0.65rem; text-align: center;">Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $rank = 1;
                    foreach ($candidateModels as $cId):
                        $info = $modelsMeta[$cId] ?? null;
                        if (!$info && empty($modelsMeta) === false) continue;
                        $isAct = ($cId === $runtime['active_model']);
                        $isCool = isset($cooldowns[$cId]) && (int)$cooldowns[$cId] > $nowTs;
                    ?>
                        <tr style="border-bottom: 1px solid #f1f5f9; font-size: 0.85rem; <?= $isAct ? 'background: #f0fdfa;' : '' ?>">
                            <td style="padding: 0.65rem; text-align: center; font-weight: 800; color: #64748b;">#<?= $rank++ ?></td>
                            <td style="padding: 0.65rem; font-weight: 700;"><code><?= htmlspecialchars($cId) ?></code></td>
                            <td style="padding: 0.65rem; color: #0f172a;"><?= htmlspecialchars($info['display_name'] ?? $cId) ?></td>
                            <td style="padding: 0.65rem; color: #475569;"><code><?= htmlspecialchars($info['version'] ?? 'Auto') ?></code></td>
                            <td style="padding: 0.65rem; text-align: right; color: #475569;">
                                <?= !empty($info['input_token_limit']) ? number_format((int)$info['input_token_limit']) : '—' ?>
                                /
                                <?= !empty($info['output_token_limit']) ? number_format((int)$info['output_token_limit']) : '—' ?>
                            </td>
                            <td style="padding: 0.65rem; text-align: center;">
                                <?php if ($isAct): ?>
                                    <span class="badge" style="background: #0d9488; color: #fff; font-weight: 700;">Đang chạy</span>
                                <?php elseif ($isCool): ?>
                                    <span class="badge" style="background: #fef3c7; color: #d97706; font-weight: 700;">Tạm nghỉ (Cooldown)</span>
                                <?php else: ?>
                                    <span class="badge" style="background: #f1f5f9; color: #475569; font-weight: 700;">Sẵn sàng</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const probeBtn = document.getElementById('btn-probe-gemini');
    const probeText = document.getElementById('btn-probe-text');
    const resultBox = document.getElementById('probe-result-box');

    if (probeBtn && resultBox) {
        probeBtn.addEventListener('click', function() {
            probeBtn.disabled = true;
            if (probeText) probeText.textContent = 'Đang quét ver mới nhất & kiểm tra...';
            resultBox.style.display = 'block';
            resultBox.innerHTML = '<div class="card" style="background:#f8fafc; color:#475569;">Đang kết nối Google Gemini API bằng key tích hợp sẵn và tự động chọn phiên bản lớn nhất khả dụng...</div>';

            fetch('<?= url('/admin/api/ai-test') ?>', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                probeBtn.disabled = false;
                if (probeText) probeText.textContent = 'Kiểm tra API & Quét ver mới nhất';

                if (data.success) {
                    const activeEl = document.getElementById('runtime-active-model');
                    const verEl = document.getElementById('runtime-active-ver');
                    if (activeEl && data.model) activeEl.textContent = data.model;
                    if (verEl && (data.model_version || data.model)) verEl.textContent = data.model_version || data.model;

                    resultBox.innerHTML = `
                        <div class="card" style="background:#f0fdf4; border-color:#86efac; color:#166534;">
                            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
                                <strong>${data.provider || 'Google Gemini Cloud AI'} đang hoạt động!</strong>
                                <span class="badge" style="background:#bbf7d0; color:#166534;">Độ trễ: ${data.latency || 0} ms</span>
                            </div>
                            <div style="font-size:0.86rem; margin-top:0.4rem;">
                                <strong>Model khả dụng lớn nhất:</strong> <code>${data.model}</code> •
                                <strong>Version:</strong> <code>${data.model_version || data.model}</code> •
                                <strong>Tokens:</strong> ${data.input_tokens || 0} in / ${data.output_tokens || 0} out
                            </div>
                        </div>
                    `;
                    if (typeof Toast !== 'undefined') Toast.show(data.message || 'Kết nối Gemini API thành công!', 'success');
                } else {
                    resultBox.innerHTML = `
                        <div class="card" style="background:#fef2f2; border-color:#fca5a5; color:#991b1b;">
                            <strong>Kiểm tra API thất bại:</strong> ${data.message || 'Không thể kết nối Google Gemini API.'}
                        </div>
                    `;
                    if (typeof Toast !== 'undefined') Toast.show(data.message || 'Kiểm tra thất bại!', 'error');
                }
            })
            .catch(() => {
                probeBtn.disabled = false;
                if (probeText) probeText.textContent = 'Kiểm tra API & Quét ver mới nhất';
                resultBox.innerHTML = '<div class="card" style="background:#fef2f2; border-color:#fca5a5; color:#991b1b;">Lỗi kết nối máy chủ nội bộ.</div>';
            });
        });
    }
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/admin_layout.php';
?>
