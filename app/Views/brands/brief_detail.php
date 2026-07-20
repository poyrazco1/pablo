<?php /** @var array $brief */ /** @var array $brands */ /** @var array $warnings */ ?>
<div class="page-head">
    <div>
        <div class="muted" style="font-size:.82rem"><a href="<?= url('/briefs') ?>">Briefler</a></div>
        <h1>Brief · <?= e($brief['brand_name'] ?: 'Marka') ?></h1>
        <p class="sub"><span class="badge <?= $brief['is_approved']?'badge-success':'badge-warn' ?>"><?= $brief['is_approved']?'✓ Onaylı':'Taslak (çekime başlanamaz)' ?></span></p>
    </div>
    <?php if (!$brief['is_approved']): ?>
        <form method="post" action="<?= url('/briefs/' . (int)$brief['id'] . '/approve') ?>" style="margin:0"><?= csrf_field() ?><button class="btn btn-success">✓ Briefi Onayla</button></form>
    <?php endif; ?>
</div>

<?php if (!empty($warnings)): ?>
    <div class="redflag-box">
        <strong>🚩 Kırmızı bayrak uyarıları</strong>
        <ul style="margin:8px 0 0; padding-left:1.2em">
            <?php foreach ($warnings as $w): ?><li><?= e($w) ?></li><?php endforeach; ?>
        </ul>
        <small>Not: Bu sistem hukuki tavsiye vermez; genel farkındalık kazandırır.</small>
    </div>
<?php endif; ?>

<form method="post" action="<?= url('/briefs/' . (int)$brief['id'] . '/update') ?>" class="card">
    <?= csrf_field() ?>
    <div class="form-row">
        <div class="form-group"><label>Kayıtlı marka</label><select name="brand_id"><option value="">—</option><?php foreach ($brands as $br): ?><option value="<?= (int)$br['id'] ?>" <?= (int)$brief['brand_id']===(int)$br['id']?'selected':'' ?>><?= e($br['name']) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label>Marka adı</label><input type="text" name="brand_name" value="<?= e($brief['brand_name'] ?? '') ?>"></div>
    </div>
    <div class="form-group"><label>Kampanya amacı</label><input type="text" name="campaign_goal" value="<?= e($brief['campaign_goal'] ?? '') ?>"></div>
    <div class="form-row">
        <div class="form-group"><label>Ürün</label><input type="text" name="product" value="<?= e($brief['product'] ?? '') ?>"></div>
        <div class="form-group"><label>Platform</label><input type="text" name="platform" value="<?= e($brief['platform'] ?? '') ?>"></div>
    </div>
    <div class="form-group"><label>Teslim edilecek içerikler</label><textarea name="deliverables" rows="2"><?= e($brief['deliverables'] ?? '') ?></textarea></div>
    <div class="form-row">
        <div class="form-group"><label>Video süresi</label><input type="text" name="video_duration" value="<?= e($brief['video_duration'] ?? '') ?>"></div>
        <div class="form-group"><label>Revizyon sayısı</label><input type="number" name="revisions" min="0" value="<?= (int)$brief['revisions'] ?>"></div>
    </div>
    <div class="form-group"><label>Ana mesaj</label><input type="text" name="key_message" value="<?= e($brief['key_message'] ?? '') ?>"></div>
    <div class="form-row">
        <div class="form-group"><label>Zorunlu ifadeler</label><input type="text" name="must_say" value="<?= e($brief['must_say'] ?? '') ?>"></div>
        <div class="form-group"><label>Yasaklı ifadeler</label><input type="text" name="forbidden" value="<?= e($brief['forbidden'] ?? '') ?>"></div>
    </div>
    <div class="form-group"><label>CTA</label><input type="text" name="cta" value="<?= e($brief['cta'] ?? '') ?>"></div>
    <div class="form-group"><label>Kullanım hakkı</label><input type="text" name="usage_rights" value="<?= e($brief['usage_rights'] ?? '') ?>" placeholder="Örn: 3 ay reklam"></div>
    <div class="form-row">
        <div class="form-group"><label>Reklam kullanım süresi</label><input type="text" name="ad_usage_period" value="<?= e($brief['ad_usage_period'] ?? '') ?>"></div>
        <div class="form-group checkbox-row" style="align-items:center; margin-top:24px"><input type="checkbox" name="raw_footage" id="raw_footage" value="1" <?= $brief['raw_footage']?'checked':'' ?>><label for="raw_footage" style="margin:0">Ham görüntü talebi</label></div>
    </div>
    <div class="form-row">
        <div class="form-group"><label>Çekim tarihi</label><input type="date" name="shoot_date" value="<?= e($brief['shoot_date'] ?? '') ?>"></div>
        <div class="form-group"><label>Teslim tarihi</label><input type="date" name="delivery_date" value="<?= e($brief['delivery_date'] ?? '') ?>"></div>
    </div>
    <div class="form-row">
        <div class="form-group"><label>Ücret (TL)</label><input type="number" name="fee" min="0" value="<?= (int)$brief['fee'] ?>"></div>
        <div class="form-group"><label>Ödeme tarihi</label><input type="date" name="payment_date" value="<?= e($brief['payment_date'] ?? '') ?>"></div>
    </div>
    <div class="flex-between">
        <button class="btn btn-primary">Kaydet</button>
    </div>
</form>

<form method="post" action="<?= url('/briefs/' . (int)$brief['id'] . '/delete') ?>" data-confirm="Brief silinsin mi?" style="margin-top:12px">
    <?= csrf_field() ?><button class="btn btn-ghost">🗑 Briefi sil</button>
</form>
