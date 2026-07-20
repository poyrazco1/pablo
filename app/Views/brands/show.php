<?php /** @var array $brand */ /** @var array $statuses */ /** @var array $briefs */ /** @var array $ugc */ ?>
<div class="page-head">
    <div>
        <div class="muted" style="font-size:.82rem"><a href="<?= url('/brands') ?>">Marka Araştırması</a></div>
        <h1><?= e($brand['name']) ?></h1>
        <p class="sub"><?= e($brand['sector'] ?? '') ?> <?php if ($brand['fit_score']): ?>· Uyum: <?= str_repeat('★', (int)$brand['fit_score']) ?><?php endif; ?></p>
    </div>
    <div class="flex gap-8">
        <a href="<?= url('/robot/brand_message') ?>" class="btn btn-ghost">✉️ Mesaj üret</a>
        <a href="<?= url('/briefs') ?>" class="btn btn-ghost">📄 Brief</a>
    </div>
</div>

<div class="grid" style="grid-template-columns: 1fr 320px">
    <form method="post" action="<?= url('/brands/' . (int)$brand['id'] . '/update') ?>" class="card">
        <?= csrf_field() ?>
        <div class="card-head"><h3>Marka Bilgileri</h3></div>
        <div class="form-row">
            <div class="form-group"><label>Marka adı</label><input type="text" name="name" value="<?= e($brand['name']) ?>"></div>
            <div class="form-group"><label>Sektör</label><input type="text" name="sector" value="<?= e($brand['sector'] ?? '') ?>"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Web sitesi</label><input type="text" name="website" value="<?= e($brand['website'] ?? '') ?>"></div>
            <div class="form-group"><label>Instagram</label><input type="text" name="instagram" value="<?= e($brand['instagram'] ?? '') ?>"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>E-posta</label><input type="email" name="email" value="<?= e($brand['email'] ?? '') ?>"></div>
            <div class="form-group"><label>İletişim kişisi</label><input type="text" name="contact_person" value="<?= e($brand['contact_person'] ?? '') ?>"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Uyum (1-5)</label><input type="number" name="fit_score" min="1" max="5" value="<?= (int)($brand['fit_score'] ?? 0) ?>"></div>
            <div class="form-group"><label>Durum</label><select name="status"><?php foreach ($statuses as $k=>$lbl): ?><option value="<?= $k ?>" <?= $brand['status']===$k?'selected':'' ?>><?= e($lbl) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Son görüşme</label><input type="date" name="last_contact" value="<?= e($brand['last_contact'] ?? '') ?>"></div>
            <div class="form-group"><label>Takip tarihi</label><input type="date" name="followup_date" value="<?= e($brand['followup_date'] ?? '') ?>"></div>
        </div>
        <div class="form-group"><label>Notlar</label><textarea name="notes" rows="3"><?= e($brand['notes'] ?? '') ?></textarea></div>
        <button class="btn btn-primary">Kaydet</button>
    </form>

    <div>
        <div class="card">
            <div class="card-head"><h3>Briefler</h3></div>
            <?php if (empty($briefs)): ?><p class="muted mb-0" style="font-size:.88rem">Bu marka için brief yok.</p>
            <?php else: foreach ($briefs as $bf): ?>
                <a href="<?= url('/briefs/' . (int)$bf['id']) ?>" class="flex-between" style="padding:6px 0"><span><?= e(str_limit($bf['campaign_goal'] ?? 'Brief', 24)) ?></span><span class="badge <?= $bf['is_approved']?'badge-success':'badge-warn' ?>"><?= $bf['is_approved']?'Onaylı':'Taslak' ?></span></a>
            <?php endforeach; endif; ?>
        </div>
        <div class="card">
            <div class="card-head"><h3>UGC Projeleri</h3></div>
            <?php if (empty($ugc)): ?><p class="muted mb-0" style="font-size:.88rem">Bu marka için UGC yok.</p>
            <?php else: foreach ($ugc as $u): ?><div style="padding:6px 0"><?= e($u['name']) ?></div><?php endforeach; endif; ?>
        </div>
        <form method="post" action="<?= url('/brands/' . (int)$brand['id'] . '/delete') ?>" data-confirm="Marka silinsin mi?" class="card">
            <?= csrf_field() ?><button class="btn btn-danger btn-block">🗑 Markayı sil</button>
        </form>
    </div>
</div>
