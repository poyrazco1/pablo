<?php /** @var array $quiz */ /** @var array $questions */ /** @var array $prevAttempts */
$typeLabels = ['single'=>'Tek seçenek','multiple'=>'Birden çok seçenek','truefalse'=>'Doğru/Yanlış','scenario'=>'Senaryo','ordering'=>'Sıralama'];
?>
<div class="page-head">
    <div>
        <div class="muted" style="font-size:.82rem"><a href="<?= url('/quizzes') ?>">Quizler</a></div>
        <h1><?= e($quiz['title']) ?></h1>
        <p class="sub"><?= e($quiz['description']) ?> · Geçme notu: %<?= (int)$quiz['pass_score'] ?></p>
    </div>
</div>

<?php if (!empty($prevAttempts)): ?>
<div class="card">
    <div class="card-head"><h3>Önceki sonuçların</h3></div>
    <div class="chip-row">
        <?php foreach ($prevAttempts as $a): ?>
            <a href="<?= url('/attempts/' . (int)$a['id']) ?>" class="chip <?= $a['passed']?'selected':'' ?>"><?= (int)$a['attempt_no'] ?>. deneme: %<?= (int)$a['score'] ?> <?= $a['passed']?'✓':'' ?></a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<form method="post" action="<?= url('/quizzes/' . (int)$quiz['id'] . '/submit') ?>" id="quizForm">
    <?= csrf_field() ?>
    <?php foreach ($questions as $i => $q): $multiple = $q['question_type'] === 'multiple'; ?>
        <div class="card quiz-q" data-q="<?= (int)$q['id'] ?>">
            <div class="flex-between" style="align-items:flex-start">
                <h3 style="margin-bottom:6px"><?= ($i+1) ?>. <?= e($q['question_text']) ?></h3>
                <span class="badge"><?= e($typeLabels[$q['question_type']] ?? $q['question_type']) ?></span>
            </div>
            <?php if ($multiple): ?><p class="muted" style="font-size:.82rem; margin:0 0 8px">Birden fazla şık işaretleyebilirsin.</p><?php endif; ?>
            <div class="quiz-answers">
                <?php foreach ($q['answers'] as $a): ?>
                    <label class="task-item" style="cursor:pointer; align-items:center">
                        <input type="<?= $multiple ? 'checkbox' : 'radio' ?>" name="answers[<?= (int)$q['id'] ?>]<?= $multiple ? '[]' : '' ?>" value="<?= (int)$a['id'] ?>" style="width:20px;height:20px">
                        <div class="task-main"><?= e($a['answer_text']) ?></div>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <div class="card flex-between">
        <span class="muted">Toplam <?= count($questions) ?> soru</span>
        <button type="submit" class="btn btn-primary btn-lg">Quizi Tamamla</button>
    </div>
</form>

<script>
window.App = window.App || {};
window.App.pageInit = function () {
    document.getElementById('quizForm').addEventListener('submit', function (e) {
        var unanswered = 0;
        document.querySelectorAll('.quiz-q').forEach(function (q) {
            if (!q.querySelector('input:checked')) unanswered++;
        });
        if (unanswered > 0) {
            if (!confirm(unanswered + ' soruyu boş bıraktın. Yine de göndermek istiyor musun?')) e.preventDefault();
        }
    });
};
</script>
