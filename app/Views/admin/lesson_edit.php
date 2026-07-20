<?php /** @var array $lesson */ ?>
<div class="page-head"><div><div class="muted" style="font-size:.82rem"><a href="<?= url('/admin/modules/' . (int)$lesson['module_id']) ?>">← Modüle dön</a></div><h1>Ders Düzenle</h1></div></div>
<?= \App\Core\View::renderPartial('admin/_nav', ['adminActive' => 'modules']) ?>

<form method="post" action="<?= url('/admin/lessons/' . (int)$lesson['id']) ?>" class="card">
    <?= csrf_field() ?>
    <div class="form-row">
        <div class="form-group"><label>Başlık</label><input type="text" name="title" value="<?= e($lesson['title']) ?>"></div>
        <div class="form-group"><label>Sıra</label><input type="number" name="position" value="<?= (int)$lesson['position'] ?>"></div>
    </div>
    <div class="form-group"><label>Bu derste ne öğrenilecek? (hedef)</label><textarea name="objective" rows="2"><?= e($lesson['objective']) ?></textarea></div>
    <div class="form-group">
        <label>Ana içerik (Markdown desteklenir: ## başlık, **kalın**, - liste, > alıntı)</label>
        <textarea name="body" rows="14" style="font-family:ui-monospace,monospace; font-size:.86rem"><?= e($lesson['body']) ?></textarea>
    </div>
    <div class="form-row">
        <div class="form-group"><label>İyi örnek</label><textarea name="good_example" rows="3"><?= e($lesson['good_example']) ?></textarea></div>
        <div class="form-group"><label>Kötü örnek</label><textarea name="bad_example" rows="3"><?= e($lesson['bad_example']) ?></textarea></div>
    </div>
    <div class="form-group"><label>Kontrol listesi (satır başına bir madde)</label><textarea name="checklist" rows="3"><?= e($lesson['checklist']) ?></textarea></div>
    <div class="form-group"><label>Ders görevi</label><textarea name="task_prompt" rows="2"><?= e($lesson['task_prompt']) ?></textarea></div>
    <div class="grid grid-3">
        <div class="form-group"><label>Süre (dk)</label><input type="number" name="est_minutes" value="<?= (int)$lesson['est_minutes'] ?>"></div>
        <div class="form-group"><label>Puan</label><input type="number" name="points" value="<?= (int)$lesson['points'] ?>"></div>
        <div class="form-group"><label>Durum</label><select name="status"><?php foreach (['draft'=>'Taslak','published'=>'Yayında'] as $k=>$v): ?><option value="<?= $k ?>" <?= $lesson['status']===$k?'selected':'' ?>><?= $v ?></option><?php endforeach; ?></select></div>
    </div>
    <button class="btn btn-primary">Kaydet</button>
    <a href="<?= url('/lessons/' . (int)$lesson['id']) ?>" target="_blank" class="btn btn-ghost">Önizle ↗</a>
</form>
