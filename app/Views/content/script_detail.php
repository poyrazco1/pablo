<?php /** @var array $script */ /** @var array|null $output */ ?>
<div class="page-head">
    <div>
        <div class="muted" style="font-size:.82rem"><a href="<?= url('/scripts') ?>">Senaryolar</a></div>
        <h1><?= e($script['title']) ?></h1>
        <p class="sub">
            <?php if ((int)$script['is_fallback']): ?><span class="badge badge-warn">Şablon tabanlı</span>
            <?php else: ?><span class="badge badge-success">Yapay zekâ<?= $script['ai_provider'] ? ' · '.e($script['ai_provider']) : '' ?></span><?php endif; ?>
            <?php if ($script['platform']): ?><span class="badge"><?= e($script['platform']) ?></span><?php endif; ?>
            <span class="badge badge-info"><?= e($script['status']) ?></span>
        </p>
    </div>
    <div class="flex gap-8">
        <button class="btn btn-ghost" data-copy-text="1" id="copyDetail">📋 Kopyala</button>
        <a href="<?= url('/calendar?from_script=' . (int)$script['id']) ?>" class="btn btn-primary">🗓️ Takvime ekle</a>
    </div>
</div>

<div class="grid" style="grid-template-columns: 1fr 320px">
    <div class="card">
        <?php if ($output): ?>
            <?= \App\Core\View::renderPartial('content/robot_output', ['toolKey' => $script['tool'], 'output' => $output]) ?>
        <?php else: ?>
            <pre style="white-space:pre-wrap; font-family:inherit"><?= e($script['output_text']) ?></pre>
        <?php endif; ?>
    </div>

    <div>
        <form method="post" action="<?= url('/content/script/' . (int)$script['id'] . '/update') ?>" class="card">
            <?= csrf_field() ?>
            <div class="card-head"><h3>Düzenle</h3></div>
            <div class="form-group"><label>Başlık</label><input type="text" name="title" value="<?= e($script['title']) ?>"></div>
            <div class="form-group"><label>Durum</label>
                <select name="status">
                    <?php foreach (['draft'=>'Taslak','published'=>'Yayınlandı'] as $k=>$v): ?><option value="<?= $k ?>" <?= $script['status']===$k?'selected':'' ?>><?= $v ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Metin (düzenlenebilir)</label><textarea name="output_text" rows="6" id="editText"><?= e($script['output_text']) ?></textarea></div>
            <button class="btn btn-primary btn-block">Kaydet</button>
        </form>
        <form method="post" action="<?= url('/content/script/' . (int)$script['id'] . '/delete') ?>" data-confirm="Bu senaryo silinsin mi?" class="card">
            <?= csrf_field() ?>
            <button class="btn btn-danger btn-block">🗑 Senaryoyu sil</button>
        </form>
    </div>
</div>

<script>
window.App = window.App || {};
window.App.pageInit = function () {
    document.getElementById('copyDetail').addEventListener('click', function () {
        App.copy(document.getElementById('editText').value || document.querySelector('.robot-output').innerText, this);
    });
};
</script>
