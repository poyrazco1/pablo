<?php /** @var array $prompts */ ?>
<div class="page-head"><div><h1>Prompt Şablonları</h1><p class="sub">İçerik Robotunun promptları. Kod değiştirmeden düzenlenebilir.</p></div></div>
<?= \App\Core\View::renderPartial('admin/_nav', ['adminActive' => 'prompts']) ?>

<div class="table-wrap">
    <table class="data">
        <thead><tr><th>Araç</th><th>Ad</th><th>Sürüm</th><th>Durum</th><th>Güncelleme</th><th></th></tr></thead>
        <tbody>
            <?php foreach ($prompts as $p): ?>
                <tr>
                    <td><code><?= e($p['tool_key']) ?></code></td>
                    <td><?= e($p['name']) ?></td>
                    <td>v<?= (int)$p['version'] ?></td>
                    <td><span class="badge <?= (int)$p['is_active']?'badge-success':'badge-warn' ?>"><?= (int)$p['is_active']?'Aktif':'Pasif' ?></span></td>
                    <td><?= format_date($p['updated_at']) ?></td>
                    <td><a href="<?= url('/admin/prompts/' . (int)$p['id']) ?>" class="btn btn-ghost btn-sm">Düzenle</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
