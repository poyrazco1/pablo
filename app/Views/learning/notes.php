<?php /** @var array $notes */ ?>
<div class="page-head">
    <div><h1>Notlarım</h1><p class="sub">Derslerde ve serbest aldığın tüm notlar.</p></div>
    <button class="btn btn-primary" data-modal-open="noteModal">➕ Yeni Not</button>
</div>

<?php if (empty($notes)): ?>
    <div class="card"><div class="empty-state"><span class="emoji">📝</span>Henüz notun yok. Derslerde not alabilir veya buradan serbest not ekleyebilirsin.</div></div>
<?php else: ?>
    <div class="grid grid-auto">
        <?php foreach ($notes as $n): ?>
            <div class="card">
                <div class="flex-between">
                    <?php if ($n['lesson_title']): ?>
                        <span class="badge badge-primary"><?= e(str_limit($n['lesson_title'], 26)) ?></span>
                    <?php else: ?><span class="badge">Serbest not</span><?php endif; ?>
                    <form method="post" action="<?= url('/notes/' . (int)$n['id'] . '/delete') ?>" data-confirm="Not silinsin mi?" style="margin:0">
                        <?= csrf_field() ?><button class="icon-btn" style="width:28px;height:28px">🗑</button>
                    </form>
                </div>
                <?php if ($n['title']): ?><h4 style="margin:8px 0 4px"><?= e($n['title']) ?></h4><?php endif; ?>
                <p style="margin:8px 0 4px" class="wrap-anywhere"><?= nl2br(e($n['body'])) ?></p>
                <small><?= time_ago($n['created_at']) ?></small>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="modal-backdrop" id="noteModal">
    <div class="modal">
        <div class="modal-head"><h3>Yeni Not</h3><button class="icon-btn" data-modal-close>✕</button></div>
        <form method="post" action="<?= url('/lessons/0/note') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group"><label>Başlık (opsiyonel)</label><input type="text" name="title"></div>
                <div class="form-group"><label>Not *</label><textarea name="body" rows="4" required></textarea></div>
            </div>
            <div class="modal-foot"><button type="button" class="btn btn-ghost" data-modal-close>İptal</button><button class="btn btn-primary">Kaydet</button></div>
        </form>
    </div>
</div>
