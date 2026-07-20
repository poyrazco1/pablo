<?php /** @var array $modules */ /** @var array $overall */
$statusMap = [
    'locked'       => ['Kilitli', 'badge'],
    'not_started'  => ['Başlanmadı', 'badge-info'],
    'in_progress'  => ['Devam ediyor', 'badge-warn'],
    'quiz_waiting' => ['Quiz bekliyor', 'badge-primary'],
    'completed'    => ['Tamamlandı', 'badge-success'],
    'basla'        => ['Başlanmadı', 'badge-info'],
];
?>
<div class="page-head">
    <div><h1>Yol Haritam</h1><p class="sub">Adım adım ilerle. Önerilen sıra aşağıda; istersen kilitli modülleri de görüntüleyebilirsin.</p></div>
    <div class="stat" style="min-width:150px">
        <span class="stat-value"><?= (int)$overall['percent'] ?>%</span>
        <span class="stat-label"><?= (int)$overall['done'] ?>/<?= (int)$overall['total'] ?> ders tamamlandı</span>
    </div>
</div>

<div class="roadmap">
    <?php foreach ($modules as $i => $m): [$label,$cls] = $statusMap[$m['status']] ?? ['—','badge']; ?>
        <div class="card module-card <?= $m['locked']?'locked':'' ?>">
            <div class="module-icon"><?= $m['icon'] ?: '📘' ?></div>
            <div style="flex:1; min-width:0">
                <div class="flex-between" style="flex-wrap:wrap; gap:8px">
                    <div>
                        <div class="muted" style="font-size:.78rem">Modül <?= (int)$m['position'] ?> · <?= e(ucfirst($m['difficulty'])) ?> · <?= (int)$m['est_minutes'] ?> dk</div>
                        <h3 style="margin:2px 0"><?= e($m['title']) ?></h3>
                    </div>
                    <span class="badge <?= $cls ?> module-status"><?= $label ?></span>
                </div>
                <p class="muted" style="margin:4px 0 10px; font-size:.9rem"><?= e(str_limit($m['summary'] ?? '', 130)) ?></p>
                <div class="flex-between" style="flex-wrap:wrap; gap:10px">
                    <div style="flex:1; min-width:160px">
                        <div class="progress"><div class="progress-bar" style="width: <?= (int)$m['percent'] ?>%"></div></div>
                        <div class="muted" style="font-size:.78rem; margin-top:4px">
                            <?= (int)$m['done_lessons'] ?>/<?= (int)$m['total_lessons'] ?> ders
                            <?php if ($m['quiz']): ?> · Quiz: <?= $m['quiz_passed'] ? '✓ geçildi ('.$m['quiz_best'].'%)' : ($m['quiz_best']!==null ? 'en iyi '.$m['quiz_best'].'%' : 'bekliyor') ?><?php endif; ?>
                            · <?= (int)$m['points'] ?> puan
                        </div>
                    </div>
                    <a href="<?= url('/modules/' . (int)$m['id']) ?>" class="btn <?= $m['complete']?'btn-ghost':'btn-primary' ?> btn-sm">
                        <?= $m['status']==='in_progress' ? 'Devam et' : ($m['complete'] ? 'Tekrar gör' : 'Başla') ?> →
                    </a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
