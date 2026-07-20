<?php /** @var array $quizzes */ ?>
<div class="page-head">
    <div><h1>Quizler</h1><p class="sub">Öğrendiklerini test et. Geçme notu genelde %70. İstediğin kadar tekrar çözebilirsin.</p></div>
</div>

<div class="grid grid-auto">
    <?php foreach ($quizzes as $q): ?>
        <div class="card" style="display:flex; flex-direction:column">
            <div class="flex-between">
                <span class="badge badge-primary">🧠 <?= (int)$q['question_count'] ?> soru</span>
                <?php if ((int)$q['passed_count'] > 0): ?><span class="badge badge-success">✓ Geçildi</span>
                <?php elseif ($q['best_score'] !== null): ?><span class="badge badge-warn">En iyi %<?= (int)$q['best_score'] ?></span><?php endif; ?>
            </div>
            <h3 style="margin:10px 0 4px"><?= e($q['title']) ?></h3>
            <?php if ($q['module_title']): ?><div class="muted" style="font-size:.8rem">📘 <?= e($q['module_title']) ?></div><?php endif; ?>
            <p class="muted" style="font-size:.88rem; flex:1; margin-top:6px"><?= e(str_limit($q['description'] ?? '', 100)) ?></p>
            <div class="muted" style="font-size:.8rem; margin-bottom:10px">Geçme notu: %<?= (int)$q['pass_score'] ?> · <?= (int)$q['attempt_count'] ?> deneme · <?= (int)$q['points'] ?> puan</div>
            <a href="<?= url('/quizzes/' . (int)$q['id']) ?>" class="btn btn-primary btn-sm btn-block"><?= (int)$q['attempt_count']>0 ? 'Tekrar çöz' : 'Çözmeye başla' ?></a>
        </div>
    <?php endforeach; ?>
</div>
