<?php /** @var array $prompt */ ?>
<div class="page-head"><div><div class="muted" style="font-size:.82rem"><a href="<?= url('/admin/prompts') ?>">Promptlar</a></div><h1>Prompt: <?= e($prompt['name']) ?></h1><p class="sub">Araç: <code><?= e($prompt['tool_key']) ?></code> · Sürüm v<?= (int)$prompt['version'] ?></p></div></div>
<?= \App\Core\View::renderPartial('admin/_nav', ['adminActive' => 'prompts']) ?>

<form method="post" action="<?= url('/admin/prompts/' . (int)$prompt['id']) ?>" class="card">
    <?= csrf_field() ?>
    <div class="form-group"><label>Şablon adı</label><input type="text" name="name" value="<?= e($prompt['name']) ?>"></div>
    <div class="form-group"><label>Sistem talimatı (system prompt)</label><textarea name="system_prompt" rows="4" style="font-family:ui-monospace,monospace; font-size:.86rem"><?= e($prompt['system_prompt']) ?></textarea></div>
    <div class="form-group">
        <label>Kullanıcı prompt şablonu ({{degisken}} kullanılabilir)</label>
        <textarea name="user_prompt" rows="10" style="font-family:ui-monospace,monospace; font-size:.86rem"><?= e($prompt['user_prompt']) ?></textarea>
    </div>
    <div class="form-group"><label>Kullanılabilir değişkenler (virgülle)</label><input type="text" name="variables" value="<?= e($prompt['variables']) ?>"></div>
    <div class="form-group checkbox-row"><input type="checkbox" name="is_active" id="is_active" value="1" <?= (int)$prompt['is_active']?'checked':'' ?>><label for="is_active" style="margin:0">Aktif</label></div>
    <div class="alert alert-info" style="font-size:.85rem">Kaydettiğinizde sürüm numarası otomatik artar. Yapay zekâdan JSON çıktı istemek için promptta JSON şeması belirtmeye devam edin.</div>
    <button class="btn btn-primary">Kaydet</button>
</form>
