<?php /** @var array $ideas */ ?>
<div class="page-head">
    <div><h1>Fikirler</h1><p class="sub">Hızlı içerik fikirleri. Robot ile üret veya kendin ekle.</p></div>
    <div class="flex gap-8">
        <a href="<?= url('/robot/quick_ideas') ?>" class="btn btn-ghost">🤖 Fikir üret</a>
        <button class="btn btn-primary" data-modal-open="ideaModal">➕ Fikir ekle</button>
    </div>
</div>

<?php if (empty($ideas)): ?>
    <div class="card"><div class="empty-state"><span class="emoji">💡</span>Henüz fikrin yok. Robot ile 10 fikir üretebilir veya elle ekleyebilirsin.</div></div>
<?php else: ?>
    <div class="grid grid-auto">
        <?php foreach ($ideas as $i): ?>
            <div class="card">
                <div class="flex-between">
                    <?php if ($i['source']==='robot'): ?><span class="badge badge-primary">🤖 Robot</span><?php else: ?><span class="badge">✍️ Elle</span><?php endif; ?>
                    <form method="post" action="<?= url('/content/idea/' . (int)$i['id'] . '/delete') ?>" data-confirm="Silinsin mi?" style="margin:0"><?= csrf_field() ?><button class="icon-btn" style="width:28px;height:28px">🗑</button></form>
                </div>
                <h4 style="margin:8px 0"><?= e($i['title']) ?></h4>
                <?php if ($i['platform']): ?><span class="badge"><?= e($i['platform']) ?></span><?php endif; ?>
                <div class="flex gap-8" style="margin-top:12px">
                    <form method="post" action="<?= url('/content/idea/' . (int)$i['id'] . '/to-calendar') ?>" style="margin:0"><?= csrf_field() ?><button class="btn btn-ghost btn-sm">🗓️ Takvime</button></form>
                    <form method="post" action="<?= url('/content/idea/' . (int)$i['id'] . '/to-task') ?>" style="margin:0"><?= csrf_field() ?><button class="btn btn-ghost btn-sm">✅ Göreve</button></form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="modal-backdrop" id="ideaModal">
    <div class="modal">
        <div class="modal-head"><h3>Yeni Fikir</h3><button class="icon-btn" data-modal-close>✕</button></div>
        <form method="post" action="<?= url('/content/idea') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group"><label>Başlık *</label><input type="text" name="title" required></div>
                <div class="form-row">
                    <div class="form-group"><label>Platform</label><select name="platform"><option value="">—</option><?php foreach (\App\Helpers\RobotTools::platforms() as $p): ?><option><?= e($p) ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label>Amaç</label><select name="goal"><option value="">—</option><?php foreach (\App\Helpers\RobotTools::goals() as $g): ?><option><?= e($g) ?></option><?php endforeach; ?></select></div>
                </div>
                <div class="form-group"><label>Kanca / not</label><textarea name="notes" rows="2"></textarea></div>
            </div>
            <div class="modal-foot"><button type="button" class="btn btn-ghost" data-modal-close>İptal</button><button class="btn btn-primary">Ekle</button></div>
        </form>
    </div>
</div>
