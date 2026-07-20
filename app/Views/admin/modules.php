<?php /** @var array $modules */ ?>
<div class="page-head"><div><h1>Modüller</h1></div>
    <form method="post" action="<?= url('/admin/modules/new') ?>" style="margin:0"><?= csrf_field() ?><button class="btn btn-primary">➕ Modül ekle</button></form>
</div>
<?= \App\Core\View::renderPartial('admin/_nav', ['adminActive' => 'modules']) ?>

<div class="table-wrap">
    <table class="data">
        <thead><tr><th>#</th><th>Modül</th><th>Ders</th><th>Zorluk</th><th>Durum</th><th></th></tr></thead>
        <tbody>
            <?php foreach ($modules as $m): ?>
                <tr>
                    <td><?= (int)$m['position'] ?></td>
                    <td><?= $m['icon'] ?> <?= e($m['title']) ?></td>
                    <td><?= (int)$m['lesson_count'] ?></td>
                    <td><?= e($m['difficulty']) ?></td>
                    <td><span class="badge <?= $m['status']==='published'?'badge-success':'badge-warn' ?>"><?= e($m['status']) ?></span></td>
                    <td><a href="<?= url('/admin/modules/' . (int)$m['id']) ?>" class="btn btn-ghost btn-sm">Düzenle</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
