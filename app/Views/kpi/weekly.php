<?php /** @var array|null $current */ /** @var array $past */ /** @var string $weekStart */ /** @var int $published */ ?>
<div class="page-head">
    <div><h1>Haftalık Değerlendirme</h1><p class="sub"><?= format_date($weekStart) ?> haftası · Bu hafta <?= (int)$published ?> içerik yayınladın.</p></div>
</div>

<div class="grid" style="grid-template-columns: 1.4fr 1fr">
    <form method="post" action="<?= url('/weekly-review') ?>" class="card">
        <?= csrf_field() ?>
        <div class="card-head"><h2>Bu haftayı değerlendir</h2></div>
        <div class="form-group"><label>Bu hafta kaç içerik yayınladın?</label><input type="number" name="published_count" min="0" value="<?= (int)($current['published_count'] ?? $published) ?>"></div>
        <div class="form-row">
            <div class="form-group"><label>Beklediğinden iyi sonuç veren</label><input type="text" name="best_content" value="<?= e($current['best_content'] ?? '') ?>"></div>
            <div class="form-group"><label>Kötü sonuç veren</label><input type="text" name="worst_content" value="<?= e($current['worst_content'] ?? '') ?>"></div>
        </div>
        <div class="form-group"><label>En güçlü kancan hangisiydi?</label><input type="text" name="best_hook" value="<?= e($current['best_hook'] ?? '') ?>"></div>
        <div class="form-row">
            <div class="form-group"><label>En fazla kaydetme alan</label><input type="text" name="most_saved" value="<?= e($current['most_saved'] ?? '') ?>"></div>
            <div class="form-group"><label>En fazla paylaşım alan</label><input type="text" name="most_shared" value="<?= e($current['most_shared'] ?? '') ?>"></div>
        </div>
        <div class="form-group"><label>Gelecek hafta neyi tekrar deneyeceksin?</label><input type="text" name="retry_next" value="<?= e($current['retry_next'] ?? '') ?>"></div>
        <div class="form-row">
            <div class="form-group"><label>Neyi bırakacaksın?</label><input type="text" name="stop_doing" value="<?= e($current['stop_doing'] ?? '') ?>"></div>
            <div class="form-group"><label>Neyi geliştireceksin?</label><input type="text" name="improve" value="<?= e($current['improve'] ?? '') ?>"></div>
        </div>
        <div class="alert alert-info" style="font-size:.85rem">"Gelecek hafta tekrar deneyeceğin" cevabına göre robot sana bir öneri görevi oluşturur.</div>
        <button class="btn btn-primary">Değerlendirmeyi Kaydet</button>
    </form>

    <div class="card">
        <div class="card-head"><h3>Geçmiş değerlendirmeler</h3></div>
        <?php if (empty($past)): ?><p class="muted mb-0">Henüz değerlendirme yok.</p>
        <?php else: foreach ($past as $r): ?>
            <div style="padding:10px 0; border-bottom:1px solid var(--border)">
                <div class="flex-between"><strong><?= format_date($r['week_start']) ?></strong><span class="badge"><?= (int)$r['published_count'] ?> içerik</span></div>
                <?php if ($r['best_content']): ?><div class="muted" style="font-size:.82rem">🏆 <?= e(str_limit($r['best_content'],40)) ?></div><?php endif; ?>
                <?php if ($r['retry_next']): ?><div class="muted" style="font-size:.82rem">🔁 <?= e(str_limit($r['retry_next'],40)) ?></div><?php endif; ?>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>
