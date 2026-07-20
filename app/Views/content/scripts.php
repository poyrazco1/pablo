<?php /** @var array $scripts */
$toolNames = ['quick_ideas'=>'Fikir','reels_script'=>'Reels senaryo','hook_generator'=>'Kanca','caption_generator'=>'Caption','thirty_day_plan'=>'30 gün plan','weekly_shoot_plan'=>'Çekim planı','content_series'=>'Seri','ugc_script'=>'UGC','brand_message'=>'Marka mesajı','content_converter'=>'Dönüştürme'];
?>
<div class="page-head">
    <div><h1>Senaryolar</h1><p class="sub">İçerik Robotu ile ürettiğin ve kaydettiğin tüm senaryolar.</p></div>
    <a href="<?= url('/robot') ?>" class="btn btn-primary">🤖 Yeni üret</a>
</div>

<?php if (empty($scripts)): ?>
    <div class="card"><div class="empty-state"><span class="emoji">🎬</span>Henüz kayıtlı senaryon yok. İçerik Robotu ile üret ve kaydet.</div></div>
<?php else: ?>
    <div class="grid grid-auto">
        <?php foreach ($scripts as $s): ?>
            <div class="card" style="display:flex; flex-direction:column">
                <div class="flex-between">
                    <span class="badge badge-primary"><?= e($toolNames[$s['tool']] ?? $s['tool']) ?></span>
                    <?php if ((int)$s['is_fallback']): ?><span class="badge badge-warn">Şablon</span><?php else: ?><span class="badge badge-success">AI</span><?php endif; ?>
                </div>
                <h3 style="margin:8px 0 4px"><?= e(str_limit($s['title'], 46)) ?></h3>
                <div class="task-meta" style="margin-bottom:8px">
                    <?php if ($s['platform']): ?><span class="badge"><?= e($s['platform']) ?></span><?php endif; ?>
                    <span class="badge badge-<?= $s['status']==='published'?'success':'info' ?>"><?= e($s['status']) ?></span>
                </div>
                <p class="muted" style="font-size:.85rem; flex:1"><?= e(str_limit($s['output_text'] ?? '', 90)) ?></p>
                <small><?= time_ago($s['created_at']) ?></small>
                <div class="flex gap-8" style="margin-top:10px">
                    <a href="<?= url('/content/script/' . (int)$s['id']) ?>" class="btn btn-ghost btn-sm">Aç</a>
                    <form method="post" action="<?= url('/content/script/' . (int)$s['id'] . '/delete') ?>" data-confirm="Silinsin mi?" style="margin:0"><?= csrf_field() ?><button class="btn btn-ghost btn-sm">🗑</button></form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
