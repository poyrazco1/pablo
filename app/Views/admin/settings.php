<?php /** @var array $settings */ ?>
<div class="page-head"><div><h1>Sistem Ayarları</h1><p class="sub">Genel sistem parametreleri.</p></div></div>
<?= \App\Core\View::renderPartial('admin/_nav', ['adminActive' => 'settings']) ?>

<form method="post" action="<?= url('/admin/settings') ?>" class="card">
    <?= csrf_field() ?>
    <?php foreach ($settings as $s): ?>
        <div class="form-group">
            <label><?= e($s['setting_key']) ?></label>
            <?php if (strlen((string)$s['setting_value']) > 80 || str_contains($s['setting_key'], 'json')): ?>
                <textarea name="settings[<?= e($s['setting_key']) ?>]" rows="3" style="font-family:ui-monospace,monospace; font-size:.82rem"><?= e($s['setting_value']) ?></textarea>
            <?php else: ?>
                <input type="text" name="settings[<?= e($s['setting_key']) ?>]" value="<?= e($s['setting_value']) ?>">
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <button class="btn btn-primary">Kaydet</button>
</form>
