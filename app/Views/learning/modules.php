<?php /** @var array $modules */ /** @var array $overall */ ?>
<div class="page-head">
    <div><h1>Rehber</h1><p class="sub">Tüm eğitim modülleri. Her modül kendi dersleri, görevi ve quizini içerir.</p></div>
</div>

<div class="grid grid-auto">
    <?php foreach ($modules as $m): ?>
        <div class="card" style="display:flex; flex-direction:column">
            <div class="flex-between">
                <div class="module-icon"><?= $m['icon'] ?: '📘' ?></div>
                <?php if ($m['complete']): ?><span class="badge badge-success">✓</span>
                <?php elseif ($m['status']==='in_progress'): ?><span class="badge badge-warn">Devam</span>
                <?php elseif ($m['status']==='quiz_waiting'): ?><span class="badge badge-primary">Quiz</span>
                <?php endif; ?>
            </div>
            <h3 style="margin:10px 0 4px"><?= e($m['title']) ?></h3>
            <p class="muted" style="font-size:.88rem; flex:1"><?= e(str_limit($m['summary'] ?? '', 110)) ?></p>
            <div class="progress" style="margin:8px 0 4px"><div class="progress-bar" style="width: <?= (int)$m['percent'] ?>%"></div></div>
            <div class="muted" style="font-size:.78rem; margin-bottom:10px"><?= (int)$m['done_lessons'] ?>/<?= (int)$m['total_lessons'] ?> ders · <?= (int)$m['est_minutes'] ?> dk</div>
            <a href="<?= url('/modules/' . (int)$m['id']) ?>" class="btn btn-primary btn-sm btn-block">Aç →</a>
        </div>
    <?php endforeach; ?>
</div>
