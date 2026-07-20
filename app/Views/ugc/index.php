<?php /** @var array $projects */ /** @var array $brands */ /** @var int $paidCount */ /** @var int $portfolioCount */ ?>
<div class="page-head">
    <div><h1>UGC Portföyü</h1><p class="sub">Markalara gösterebileceğin örnek ve gerçek UGC çalışmaların.</p></div>
    <div class="flex gap-8">
        <a href="<?= url('/robot/ugc_script') ?>" class="btn btn-ghost">🤖 UGC senaryo üret</a>
        <button class="btn btn-primary" data-modal-open="ugcModal">➕ Proje ekle</button>
    </div>
</div>

<div class="grid grid-3">
    <div class="stat"><span class="stat-icon">📦</span><span class="stat-value"><?= count($projects) ?></span><span class="stat-label">Toplam proje</span></div>
    <div class="stat"><span class="stat-icon">🌟</span><span class="stat-value"><?= (int)$portfolioCount ?></span><span class="stat-label">Portföyde</span></div>
    <div class="stat"><span class="stat-icon">💰</span><span class="stat-value"><?= (int)$paidCount ?></span><span class="stat-label">Ücretli iş</span></div>
</div>

<?php if (empty($projects)): ?>
    <div class="card"><div class="empty-state"><span class="emoji">🎬</span>Henüz UGC projen yok. Evindeki bir ürünle örnek video çekip portföyünü kur.</div></div>
<?php else: ?>
    <div class="grid grid-auto">
        <?php foreach ($projects as $p): ?>
            <div class="card">
                <div class="flex-between">
                    <?php if ((int)$p['is_paid']): ?><span class="badge badge-success">💰 Ücretli</span><?php else: ?><span class="badge">Örnek/ücretsiz</span><?php endif; ?>
                    <form method="post" action="<?= url('/ugc/' . (int)$p['id'] . '/delete') ?>" data-confirm="Silinsin mi?" style="margin:0"><?= csrf_field() ?><button class="icon-btn" style="width:28px;height:28px">🗑</button></form>
                </div>
                <h3 style="margin:8px 0 4px"><?= e($p['name']) ?></h3>
                <div class="muted" style="font-size:.85rem"><?= e($p['brand_name'] ?? '') ?> <?php if ($p['product']): ?>· <?= e($p['product']) ?><?php endif; ?></div>
                <?php if ($p['video_type']): ?><span class="badge" style="margin-top:8px"><?= e($p['video_type']) ?></span><?php endif; ?>
                <?php if ($p['video_link']): ?><div style="margin-top:8px"><a href="<?= e($p['video_link']) ?>" target="_blank" rel="noopener" class="btn btn-ghost btn-sm">🎥 Videoyu aç</a></div><?php endif; ?>
                <?php if ($p['result']): ?><p class="muted" style="font-size:.82rem; margin-top:8px">Sonuç: <?= e(str_limit($p['result'],80)) ?></p><?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="modal-backdrop" id="ugcModal">
    <div class="modal">
        <div class="modal-head"><h3>Yeni UGC Projesi</h3><button class="icon-btn" data-modal-close>✕</button></div>
        <form method="post" action="<?= url('/ugc') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group"><label>Proje adı *</label><input type="text" name="name" required></div>
                <div class="form-row">
                    <div class="form-group"><label>Kayıtlı marka</label><select name="brand_id"><option value="">—</option><?php foreach ($brands as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label>Marka adı</label><input type="text" name="brand_name"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Ürün</label><input type="text" name="product"></div>
                    <div class="form-group"><label>Video türü</label><select name="video_type"><option value="">—</option><?php foreach (\App\Helpers\RobotTools::ugcFormats() as $f): ?><option><?= e($f) ?></option><?php endforeach; ?></select></div>
                </div>
                <div class="form-group"><label>Video bağlantısı</label><input type="url" name="video_link" placeholder="https://..."></div>
                <div class="form-group"><label>Senaryo / not</label><textarea name="script" rows="2"></textarea></div>
                <div class="form-group"><label>Sonuç</label><input type="text" name="result" placeholder="Örn: 50B izlenme, marka beğendi"></div>
                <div class="flex gap-12">
                    <div class="checkbox-row"><input type="checkbox" name="in_portfolio" id="in_portfolio" value="1" checked><label for="in_portfolio" style="margin:0">Portföyde göster</label></div>
                    <div class="checkbox-row"><input type="checkbox" name="is_paid" id="is_paid" value="1"><label for="is_paid" style="margin:0">Ücretli çalışma</label></div>
                </div>
            </div>
            <div class="modal-foot"><button type="button" class="btn btn-ghost" data-modal-close>İptal</button><button class="btn btn-primary">Ekle</button></div>
        </form>
    </div>
</div>
