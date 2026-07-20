<?php /** @var array $pillars */ /** @var array $templates */ /** @var array $unused */ ?>
<div class="page-head">
    <div><h1>İçerik Sütunları</h1><p class="sub">Düzenli ürettiğin içerik temaları. 3-5 sütun idealdir.</p></div>
    <div class="flex gap-8">
        <?php if (empty($pillars)): ?>
        <form method="post" action="<?= url('/pillars/import') ?>" style="margin:0"><?= csrf_field() ?><button class="btn btn-ghost">📥 Hazır sütunları içe aktar</button></form>
        <?php endif; ?>
        <button class="btn btn-primary" data-modal-open="pillarModal">➕ Sütun ekle</button>
    </div>
</div>

<?php if (!empty($pillars) && !empty($unused)): ?>
    <div class="alert alert-warn">
        <strong>Denge uyarısı:</strong> Bu hafta şu sütunlar hiç kullanılmadı:
        <?= e(implode(', ', array_map(fn($p) => $p['name'], array_slice($unused, 0, 5)))) ?>.
        Sütunlarını dengeli kullanmak hesabını tanınabilir kılar.
    </div>
<?php endif; ?>

<?php if (empty($pillars)): ?>
    <div class="card"><div class="empty-state"><span class="emoji">🧱</span>Henüz içerik sütunun yok. Hazır şablonları içe aktar veya kendin oluştur.</div></div>
    <div class="card">
        <div class="card-head"><h3>Hazır sütun şablonları</h3></div>
        <div class="chip-row">
            <?php foreach ($templates as $t): ?><span class="chip" style="cursor:default"><?= e($t['name']) ?></span><?php endforeach; ?>
        </div>
    </div>
<?php else: ?>
    <div class="grid grid-auto">
        <?php foreach ($pillars as $p): ?>
            <div class="card" style="border-top:4px solid <?= e($p['color'] ?? '#6c5ce7') ?>">
                <div class="flex-between">
                    <h3 style="margin:0"><?= e($p['name']) ?></h3>
                    <form method="post" action="<?= url('/pillars/' . (int)$p['id'] . '/delete') ?>" data-confirm="Silinsin mi?" style="margin:0"><?= csrf_field() ?><button class="icon-btn" style="width:28px;height:28px">🗑</button></form>
                </div>
                <?php if ($p['purpose']): ?><p class="muted" style="font-size:.88rem; margin:8px 0"><?= e($p['purpose']) ?></p><?php endif; ?>
                <ul style="list-style:none; padding:0; margin:8px 0; font-size:.85rem; line-height:1.9">
                    <?php if ($p['target_audience']): ?><li>🎯 <?= e($p['target_audience']) ?></li><?php endif; ?>
                    <li>📅 Haftada <?= (int)$p['weekly_freq'] ?> kez önerilir</li>
                    <li>Bu hafta: <strong><?= (int)$p['week_count'] ?></strong> içerik</li>
                </ul>
                <?php if ($p['examples']): ?><div class="muted" style="font-size:.8rem">Örnek: <?= e($p['examples']) ?></div><?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="modal-backdrop" id="pillarModal">
    <div class="modal">
        <div class="modal-head"><h3>Yeni İçerik Sütunu</h3><button class="icon-btn" data-modal-close>✕</button></div>
        <form method="post" action="<?= url('/pillars') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group"><label>Sütun adı *</label><input type="text" name="name" required placeholder="Örn: Eğlenceli anlar"></div>
                <div class="form-group"><label>Amaç</label><input type="text" name="purpose" placeholder="Örn: hızlı gülümseten paylaşılabilir klipler"></div>
                <div class="form-group"><label>Hedef kitle</label><input type="text" name="target_audience"></div>
                <div class="form-row">
                    <div class="form-group"><label>Haftalık sıklık</label><input type="number" name="weekly_freq" min="0" value="1"></div>
                    <div class="form-group"><label>Renk</label><input type="color" name="color" value="#6c5ce7" style="height:42px"></div>
                </div>
                <div class="form-group"><label>Örnekler</label><input type="text" name="examples"></div>
            </div>
            <div class="modal-foot"><button type="button" class="btn btn-ghost" data-modal-close>İptal</button><button class="btn btn-primary">Ekle</button></div>
        </form>
    </div>
</div>
