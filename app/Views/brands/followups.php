<?php /** @var array $due */ /** @var array $upcoming */ /** @var array $active */ /** @var array $statuses */ ?>
<div class="page-head">
    <div><h1>İletişim Takibi</h1><p class="sub">Takip tarihi gelen ve devam eden marka görüşmeleri.</p></div>
    <a href="<?= url('/brands') ?>" class="btn btn-ghost">🏢 Tüm markalar</a>
</div>

<div class="card">
    <div class="card-head"><h3>🔴 Takip tarihi gelenler</h3></div>
    <?php if (empty($due)): ?><p class="muted mb-0">Bugün takip edilmesi gereken marka yok.</p>
    <?php else: ?>
        <div class="task-list">
            <?php foreach ($due as $b): ?>
                <div class="task-item">
                    <div class="task-main">
                        <div class="task-title"><?= e($b['name']) ?></div>
                        <div class="task-meta"><span class="badge badge-danger">Takip: <?= format_date($b['followup_date']) ?></span><span class="badge"><?= e($statuses[$b['status']] ?? '') ?></span></div>
                    </div>
                    <div class="flex gap-8">
                        <a href="<?= url('/robot/brand_message') ?>" class="btn btn-ghost btn-sm">✉️ Mesaj</a>
                        <a href="<?= url('/brands/' . (int)$b['id']) ?>" class="btn btn-primary btn-sm">Aç</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-head"><h3>⏳ Devam eden görüşmeler</h3></div>
        <?php if (empty($active)): ?><p class="muted mb-0">Aktif görüşme yok.</p>
        <?php else: foreach ($active as $b): ?>
            <a href="<?= url('/brands/' . (int)$b['id']) ?>" class="flex-between" style="padding:8px 0; border-bottom:1px solid var(--border)">
                <span><?= e($b['name']) ?></span><span class="badge badge-warn"><?= e($statuses[$b['status']] ?? '') ?></span>
            </a>
        <?php endforeach; endif; ?>
    </div>
    <div class="card">
        <div class="card-head"><h3>📅 Yaklaşan takipler</h3></div>
        <?php if (empty($upcoming)): ?><p class="muted mb-0">Yaklaşan takip yok.</p>
        <?php else: foreach ($upcoming as $b): ?>
            <a href="<?= url('/brands/' . (int)$b['id']) ?>" class="flex-between" style="padding:8px 0; border-bottom:1px solid var(--border)">
                <span><?= e($b['name']) ?></span><span class="badge"><?= format_date($b['followup_date']) ?></span>
            </a>
        <?php endforeach; endif; ?>
    </div>
</div>
