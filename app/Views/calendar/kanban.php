<?php /** @var array $columns */ /** @var array $statuses */ ?>
<div class="page-head">
    <div><h1>Kanban</h1><p class="sub">İçerik kartlarını sürükleyerek durumlarını değiştir.</p></div>
    <a href="<?= url('/calendar') ?>" class="btn btn-ghost">🗓️ Takvim</a>
</div>

<div class="kanban">
    <?php foreach ($columns as $key => $col): ?>
        <div class="kanban-col" data-status="<?= e($key) ?>"
             ondragover="event.preventDefault(); this.classList.add('drop-active')"
             ondragleave="this.classList.remove('drop-active')"
             ondrop="App.kanbanDrop(event, '<?= e($key) ?>')">
            <h4><?= e($col['label']) ?> <span class="badge"><?= count($col['items']) ?></span></h4>
            <div class="kanban-items">
                <?php foreach ($col['items'] as $c): ?>
                    <div class="kanban-card" draggable="true" ondragstart="App.kanbanDrag(event, <?= (int)$c['id'] ?>)">
                        <strong style="font-size:.9rem"><?= e(str_limit($c['title'], 40)) ?></strong>
                        <div class="task-meta" style="margin-top:6px">
                            <?php if ($c['platform']): ?><span class="badge"><?= e($c['platform']) ?></span><?php endif; ?>
                            <?php if ($c['publish_date']): ?><span>📅 <?= format_date($c['publish_date']) ?></span><?php endif; ?>
                            <?php if ((int)$c['is_collab']): ?><span class="badge badge-warn">İş birliği</span><?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script>
window.App = window.App || {};
window.App.kanbanDrag = function (e, id) { e.dataTransfer.setData('id', id); };
window.App.kanbanDrop = async function (e, status) {
    e.preventDefault();
    e.currentTarget.classList.remove('drop-active');
    var id = e.dataTransfer.getData('id');
    if (!id) return;
    var res = await App.post(App.base() + '/calendar/' + id + '/status', { status: status });
    if (res.ok && res.data.ok) location.reload(); else App.toast('Güncellenemedi', 'error');
};
</script>
