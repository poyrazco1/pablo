<?php /** @var array $briefs */ /** @var array $brands */ ?>
<div class="page-head">
    <div><h1>İş Birliği Briefleri</h1><p class="sub">Marka çalışmaları için net brief oluştur. Brief onaylanmadan çekime başlama.</p></div>
    <button class="btn btn-primary" data-modal-open="briefModal">➕ Brief oluştur</button>
</div>

<?php if (empty($briefs)): ?>
    <div class="card"><div class="empty-state"><span class="emoji">📄</span>Henüz brief yok. Bir marka çalışması için brief oluştur.</div></div>
<?php else: ?>
    <div class="grid grid-auto">
        <?php foreach ($briefs as $b): ?>
            <div class="card">
                <div class="flex-between">
                    <span class="badge <?= $b['is_approved']?'badge-success':'badge-warn' ?>"><?= $b['is_approved']?'✓ Onaylı':'Taslak' ?></span>
                    <?php if ($b['fee'] > 0): ?><span class="badge badge-info"><?= number_format((float)$b['fee'],0,',','.') ?> TL</span><?php endif; ?>
                </div>
                <h3 style="margin:8px 0 4px"><?= e($b['brand_real'] ?: ($b['brand_name'] ?: 'İsimsiz marka')) ?></h3>
                <p class="muted" style="font-size:.85rem"><?= e(str_limit($b['campaign_goal'] ?? '', 80)) ?></p>
                <?php if ($b['delivery_date']): ?><div class="muted" style="font-size:.8rem">Teslim: <?= format_date($b['delivery_date']) ?></div><?php endif; ?>
                <a href="<?= url('/briefs/' . (int)$b['id']) ?>" class="btn btn-ghost btn-sm btn-block" style="margin-top:10px">Aç</a>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="modal-backdrop" id="briefModal">
    <div class="modal lg">
        <div class="modal-head"><h3>Yeni Brief</h3><button class="icon-btn" data-modal-close>✕</button></div>
        <form method="post" action="<?= url('/briefs') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group"><label>Kayıtlı marka</label><select name="brand_id"><option value="">— Seç —</option><?php foreach ($brands as $br): ?><option value="<?= (int)$br['id'] ?>"><?= e($br['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label>Veya marka adı</label><input type="text" name="brand_name"></div>
                </div>
                <div class="form-group"><label>Kampanya amacı</label><input type="text" name="campaign_goal"></div>
                <div class="form-row">
                    <div class="form-group"><label>Ürün</label><input type="text" name="product"></div>
                    <div class="form-group"><label>Platform</label><input type="text" name="platform" placeholder="Instagram Reels..."></div>
                </div>
                <div class="form-group"><label>Teslim edilecek içerikler *</label><textarea name="deliverables" rows="2" placeholder="Örn: 1 Reels + 3 Story"></textarea></div>
                <div class="form-row">
                    <div class="form-group"><label>Video süresi</label><input type="text" name="video_duration"></div>
                    <div class="form-group"><label>Revizyon sayısı</label><input type="number" name="revisions" value="2" min="0"></div>
                </div>
                <div class="form-group"><label>Ana mesaj</label><input type="text" name="key_message"></div>
                <div class="form-row">
                    <div class="form-group"><label>Zorunlu ifadeler</label><input type="text" name="must_say"></div>
                    <div class="form-group"><label>Yasaklı ifadeler</label><input type="text" name="forbidden"></div>
                </div>
                <div class="form-group"><label>Kullanım hakkı *</label><input type="text" name="usage_rights" placeholder="Örn: 3 ay reklam kullanımı"></div>
                <div class="form-row">
                    <div class="form-group"><label>Reklam kullanım süresi</label><input type="text" name="ad_usage_period"></div>
                    <div class="form-group checkbox-row" style="align-items:center; margin-top:24px"><input type="checkbox" name="raw_footage" id="raw_footage" value="1"><label for="raw_footage" style="margin:0">Ham görüntü talebi var</label></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Çekim tarihi</label><input type="date" name="shoot_date"></div>
                    <div class="form-group"><label>Teslim tarihi</label><input type="date" name="delivery_date"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Ücret (TL)</label><input type="number" name="fee" min="0"></div>
                    <div class="form-group"><label>Ödeme tarihi</label><input type="date" name="payment_date"></div>
                </div>
            </div>
            <div class="modal-foot"><button type="button" class="btn btn-ghost" data-modal-close>İptal</button><button class="btn btn-primary">Oluştur</button></div>
        </form>
    </div>
</div>
