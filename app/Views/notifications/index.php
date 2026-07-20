<?php /** @var array $notifications */
$icons = ['quiz'=>'🧠','calendar'=>'🗓️','brand'=>'🤝','warn'=>'⚠️','kpi'=>'📊','info'=>'💡','achievement'=>'🏆'];
?>
<div class="page-head">
    <div><h1>Bildirimler</h1><p class="sub">Sistemin sana hatırlattıkları.</p></div>
    <?php if (!empty($notifications)): ?>
    <form method="post" action="<?= url('/notifications/read-all') ?>" style="margin:0"><?= csrf_field() ?><button class="btn btn-ghost">Tümünü okundu işaretle</button></form>
    <?php endif; ?>
</div>

<?php if (empty($notifications)): ?>
    <div class="card"><div class="empty-state"><span class="emoji">🔔</span>Bildirim yok. Görevlerini tamamladıkça burada hatırlatmalar göreceksin.</div></div>
<?php else: ?>
    <div class="card">
        <?php foreach ($notifications as $n): ?>
            <div class="task-item" style="<?= (int)$n['is_read']?'opacity:.6':'' ?>">
                <div style="font-size:1.4rem"><?= $icons[$n['type']] ?? '🔔' ?></div>
                <div class="task-main">
                    <div class="flex-between">
                        <strong><?= e($n['title']) ?></strong>
                        <small><?= time_ago($n['created_at']) ?></small>
                    </div>
                    <?php if ($n['body']): ?><div class="muted" style="font-size:.88rem"><?= e($n['body']) ?></div><?php endif; ?>
                    <div class="flex gap-8" style="margin-top:6px">
                        <?php if ($n['link']): ?><a href="<?= url($n['link']) ?>" class="btn btn-ghost btn-sm">Git →</a><?php endif; ?>
                        <?php if (!(int)$n['is_read']): ?>
                            <form method="post" action="<?= url('/notifications/' . (int)$n['id'] . '/read') ?>" style="margin:0"><?= csrf_field() ?><button class="btn btn-ghost btn-sm">Okundu</button></form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
