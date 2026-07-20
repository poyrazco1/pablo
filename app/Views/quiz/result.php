<?php /** @var array $attempt */ /** @var array $quiz */ /** @var array $questions */ /** @var array $lessons */
$passed = (int)$attempt['passed'] === 1;
$correctCount = 0; foreach ($questions as $q) { if ($q['user_answer'] && (int)$q['user_answer']['is_correct']===1) $correctCount++; }
?>
<div class="page-head">
    <div>
        <div class="muted" style="font-size:.82rem"><a href="<?= url('/quizzes') ?>">Quizler</a> · <?= e($quiz['title']) ?></div>
        <h1>Quiz Sonucu</h1>
    </div>
</div>

<div class="card text-center" style="background: <?= $passed ? 'var(--primary-soft)' : 'var(--surface)' ?>">
    <div style="font-size:3rem"><?= $passed ? '🎉' : '💪' ?></div>
    <h2 style="margin:6px 0"><?= $passed ? 'Tebrikler, geçtin!' : 'Az kaldı, tekrar dene!' ?></h2>
    <div style="font-size:2.4rem; font-weight:800; color: <?= $passed ? 'var(--accent)' : 'var(--warn)' ?>">%<?= (int)$attempt['score'] ?></div>
    <p class="muted"><?= $correctCount ?>/<?= count($questions) ?> doğru · Geçme notu: %<?= (int)$quiz['pass_score'] ?> · En iyi skorun: %<?= (int)$best ?> · <?= (int)$attemptCount ?>. deneme</p>
    <div class="flex gap-12" style="justify-content:center; flex-wrap:wrap">
        <a href="<?= url('/quizzes/' . (int)$quiz['id']) ?>" class="btn btn-primary">Tekrar Çöz</a>
        <?php if ($quiz['module_id']): ?><a href="<?= url('/modules/' . (int)$quiz['module_id']) ?>" class="btn btn-ghost">Modüle dön</a><?php endif; ?>
    </div>
</div>

<?php if (!$passed && !empty($lessons)): ?>
<div class="card">
    <div class="card-head"><h3>📚 Tekrar etmen önerilen dersler</h3></div>
    <div class="chip-row">
        <?php foreach ($lessons as $l): ?>
            <a href="<?= url('/lessons/' . (int)$l['id']) ?>" class="chip"><?= e($l['title']) ?></a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<h3 style="margin:20px 0 12px">Cevap değerlendirmesi</h3>
<?php foreach ($questions as $i => $q): $qCorrect = $q['user_answer'] && (int)$q['user_answer']['is_correct']===1; ?>
    <div class="card" style="border-left:4px solid <?= $qCorrect ? 'var(--accent)' : 'var(--danger)' ?>">
        <div class="flex-between" style="align-items:flex-start">
            <h4 style="margin:0 0 8px"><?= ($i+1) ?>. <?= e($q['question_text']) ?></h4>
            <span class="badge <?= $qCorrect?'badge-success':'badge-danger' ?>"><?= $qCorrect ? 'Doğru' : 'Yanlış' ?></span>
        </div>
        <?php foreach ($q['answers'] as $a):
            $isSel = in_array((int)$a['id'], $q['selected_ids'], true);
            $isCorrect = (int)$a['is_correct'] === 1;
            $bg = $isCorrect ? 'background:#eafaf4' : ($isSel ? 'background:#fdeeec' : '');
            $mark = $isCorrect ? '✓' : ($isSel ? '✗' : '');
        ?>
            <div style="padding:8px 12px; border-radius:8px; margin-bottom:6px; <?= $bg ?>">
                <strong style="width:18px; display:inline-block"><?= $mark ?></strong>
                <?= e($a['answer_text']) ?>
                <?php if (($isSel || $isCorrect) && !empty($a['feedback'])): ?>
                    <div class="muted" style="font-size:.82rem; margin-left:26px"><?= e($a['feedback']) ?></div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php if (!empty($q['explanation'])): ?>
            <div class="example-box" style="margin-top:8px"><div class="label">💡 Açıklama</div><?= e($q['explanation']) ?></div>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
