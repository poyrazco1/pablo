<?php /** @var array $analytics */ /** @var array $progress */ $a = $analytics; ?>
<div class="page-head">
    <div><h1>Gelişim Raporları</h1><p class="sub">İçerik performansının ve gelişiminin genel görünümü.</p></div>
</div>

<?php if ($a['total'] === 0): ?>
    <div class="card"><div class="empty-state"><span class="emoji">📈</span>Rapor için henüz yeterli veri yok. İçerik yayınla ve KPI sonuçlarını gir.</div></div>
<?php else: ?>

<div class="grid grid-3">
    <div class="stat"><span class="stat-icon">📊</span><span class="stat-value"><?= (int)$a['total'] ?></span><span class="stat-label">Ölçülen içerik</span></div>
    <div class="stat"><span class="stat-icon">👁</span><span class="stat-value"><?= number_format($a['last30']['views'],0,',','.') ?></span><span class="stat-label">30 gün izlenme</span>
        <span class="stat-change <?= $a['change']>=0?'up':'down' ?>"><?= $a['change']>=0?'▲':'▼' ?> %<?= abs($a['change']) ?></span></div>
    <div class="stat"><span class="stat-icon">📅</span><span class="stat-value"><?= (int)$a['last7']['count'] ?></span><span class="stat-label">Son 7 gün içerik</span></div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-head"><h3>Platform performansı (ort. etkileşim)</h3></div>
        <?php $max = max(1, ...array_map(fn($p)=>$p['avg'], $a['platformStats'] ?: [['avg'=>1]])); ?>
        <?php foreach ($a['platformStats'] as $p): ?>
            <div style="margin-bottom:10px">
                <div class="flex-between" style="font-size:.85rem"><span><?= e($p['name']) ?> (<?= $p['count'] ?>)</span><strong>%<?= $p['avg'] ?></strong></div>
                <div class="progress"><div class="progress-bar" style="width: <?= (int)round($p['avg']/$max*100) ?>%"></div></div>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="card">
        <div class="card-head"><h3>İçerik sütunu performansı</h3></div>
        <?php if (empty($a['pillarStats'])): ?><p class="muted mb-0">Sütuna bağlı içerik verisi yok.</p>
        <?php else: $pmax = max(1, ...array_map(fn($p)=>$p['avg'], $a['pillarStats'])); ?>
            <?php foreach ($a['pillarStats'] as $p): ?>
                <div style="margin-bottom:10px">
                    <div class="flex-between" style="font-size:.85rem"><span><?= e($p['name']) ?> (<?= $p['count'] ?>)</span><strong>%<?= $p['avg'] ?></strong></div>
                    <div class="progress"><div class="progress-bar accent" style="width: <?= (int)round($p['avg']/$pmax*100) ?>%"></div></div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-head"><h3>🏆 En iyi içerikler</h3></div>
        <?php foreach ($a['best'] as $r): ?>
            <div class="flex-between" style="padding:6px 0; border-bottom:1px solid var(--border)">
                <span><?= e(str_limit($r['title'],30)) ?></span><span class="badge badge-success">%<?= $r['rates']['engagement_rate'] ?></span>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="card">
        <div class="card-head"><h3>📉 Geliştirilebilecek içerikler</h3></div>
        <?php foreach ($a['worst'] as $r): ?>
            <div class="flex-between" style="padding:6px 0; border-bottom:1px solid var(--border)">
                <span><?= e(str_limit($r['title'],30)) ?></span><span class="badge badge-warn">%<?= $r['rates']['engagement_rate'] ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-head"><h3>Genel gelişim</h3></div>
    <div class="grid grid-4">
        <div class="text-center"><div class="stat-value"><?= (int)$progress['lessons_completed'] ?></div><div class="stat-label">Ders</div></div>
        <div class="text-center"><div class="stat-value"><?= (int)$progress['quizzes_passed'] ?></div><div class="stat-label">Quiz</div></div>
        <div class="text-center"><div class="stat-value"><?= (int)$progress['content_published'] ?></div><div class="stat-label">Yayın</div></div>
        <div class="text-center"><div class="stat-value"><?= (int)$progress['scripts_created'] ?></div><div class="stat-label">Senaryo</div></div>
    </div>
</div>
