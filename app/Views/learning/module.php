<?php /** @var array $module */ /** @var array $lessons */ /** @var array|null $quiz */ ?>
<div class="page-head">
    <div>
        <div class="muted" style="font-size:.82rem"><a href="<?= url('/guide') ?>">Rehber</a> · Modül <?= (int)$module['position'] ?></div>
        <h1><?= $module['icon'] ?> <?= e($module['title']) ?></h1>
        <p class="sub"><?= e($module['summary']) ?></p>
    </div>
</div>

<div class="grid" style="grid-template-columns: 2fr 1fr">
    <div class="card">
        <div class="card-head"><h2>Dersler</h2></div>
        <div class="task-list">
            <?php foreach ($lessons as $i => $l): $done = ($l['progress_status'] ?? '') === 'completed'; ?>
                <div class="task-item">
                    <div class="task-check <?= $done?'done':'' ?>"></div>
                    <div class="task-main">
                        <div class="task-title"><?= ($i+1) ?>. <?= e($l['title']) ?></div>
                        <div class="muted" style="font-size:.85rem"><?= e(str_limit($l['objective'] ?? '', 90)) ?></div>
                        <div class="task-meta">
                            <span>⏱ <?= (int)$l['est_minutes'] ?> dk</span>
                            <?php if ($done): ?><span class="badge badge-success">Tamamlandı</span>
                            <?php elseif (($l['progress_status'] ?? '')==='in_progress'): ?><span class="badge badge-warn">Devam ediyor</span><?php endif; ?>
                        </div>
                    </div>
                    <a href="<?= url('/lessons/' . (int)$l['id']) ?>" class="btn btn-ghost btn-sm"><?= $done ? 'Gör' : 'Başla' ?></a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div>
        <div class="card">
            <div class="card-head"><h3>Modül bilgisi</h3></div>
            <ul style="list-style:none; padding:0; margin:0; line-height:2">
                <li class="flex-between"><span>Zorluk</span><strong><?= e(ucfirst($module['difficulty'])) ?></strong></li>
                <li class="flex-between"><span>Süre</span><strong><?= (int)$module['est_minutes'] ?> dk</strong></li>
                <li class="flex-between"><span>Ders sayısı</span><strong><?= count($lessons) ?></strong></li>
                <li class="flex-between"><span>Puan</span><strong><?= (int)$module['points'] ?></strong></li>
            </ul>
        </div>

        <?php if ($quiz): ?>
        <div class="card">
            <div class="card-head"><h3>🧠 Modül Quizi</h3></div>
            <p class="muted" style="font-size:.88rem"><?= e($quiz['description']) ?></p>
            <?php if ($quizPassed): ?>
                <div class="alert alert-success" style="margin-bottom:10px">Geçtin! En iyi skor: <?= (int)$quizBest ?>%</div>
            <?php elseif ($quizBest !== null): ?>
                <div class="alert alert-warn" style="margin-bottom:10px">En iyi skorun: <?= (int)$quizBest ?>% (Geçme notu: <?= (int)$quiz['pass_score'] ?>%)</div>
            <?php endif; ?>
            <a href="<?= url('/quizzes/' . (int)$quiz['id']) ?>" class="btn btn-primary btn-block"><?= $quizBest!==null ? 'Tekrar çöz' : 'Quizi çöz' ?></a>
        </div>
        <?php endif; ?>
    </div>
</div>
