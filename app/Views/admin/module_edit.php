<?php /** @var array $module */ /** @var array $lessons */ ?>
<div class="page-head"><div><div class="muted" style="font-size:.82rem"><a href="<?= url('/admin/modules') ?>">Modüller</a></div><h1>Modül Düzenle</h1></div></div>
<?= \App\Core\View::renderPartial('admin/_nav', ['adminActive' => 'modules']) ?>

<div class="grid" style="grid-template-columns: 1.3fr 1fr">
    <form method="post" action="<?= url('/admin/modules/' . (int)$module['id']) ?>" class="card">
        <?= csrf_field() ?>
        <div class="form-row">
            <div class="form-group"><label>Başlık</label><input type="text" name="title" value="<?= e($module['title']) ?>"></div>
            <div class="form-group"><label>İkon (emoji)</label><input type="text" name="icon" value="<?= e($module['icon']) ?>"></div>
        </div>
        <div class="form-group"><label>Kısa açıklama</label><textarea name="summary" rows="3"><?= e($module['summary']) ?></textarea></div>
        <div class="grid grid-4">
            <div class="form-group"><label>Sıra</label><input type="number" name="position" value="<?= (int)$module['position'] ?>"></div>
            <div class="form-group"><label>Süre (dk)</label><input type="number" name="est_minutes" value="<?= (int)$module['est_minutes'] ?>"></div>
            <div class="form-group"><label>Puan</label><input type="number" name="points" value="<?= (int)$module['points'] ?>"></div>
            <div class="form-group"><label>Zorluk</label><select name="difficulty"><?php foreach (['baslangic'=>'Başlangıç','orta'=>'Orta','ileri'=>'İleri'] as $k=>$v): ?><option value="<?= $k ?>" <?= $module['difficulty']===$k?'selected':'' ?>><?= $v ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="form-group"><label>Durum</label><select name="status"><?php foreach (['draft'=>'Taslak','published'=>'Yayında','inactive'=>'Pasif'] as $k=>$v): ?><option value="<?= $k ?>" <?= $module['status']===$k?'selected':'' ?>><?= $v ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-primary">Kaydet</button>
    </form>

    <div class="card">
        <div class="card-head"><h3>Dersler</h3>
            <form method="post" action="<?= url('/admin/modules/' . (int)$module['id'] . '/add-lesson') ?>" style="margin:0"><?= csrf_field() ?><button class="btn btn-ghost btn-sm">➕ Ders ekle</button></form>
        </div>
        <?php if (empty($lessons)): ?><p class="muted mb-0">Henüz ders yok.</p>
        <?php else: foreach ($lessons as $l): ?>
            <div class="flex-between" style="padding:8px 0; border-bottom:1px solid var(--border)">
                <span><?= (int)$l['position'] ?>. <?= e($l['title']) ?> <?php if ($l['status']!=='published'): ?><span class="badge badge-warn">taslak</span><?php endif; ?></span>
                <a href="<?= url('/admin/lessons/' . (int)$l['id']) ?>" class="btn btn-ghost btn-sm">Düzenle</a>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>
