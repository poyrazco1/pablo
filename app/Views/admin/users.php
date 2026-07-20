<?php /** @var array $users */ ?>
<div class="page-head"><div><h1>Kullanıcılar</h1></div><button class="btn btn-primary" data-modal-open="userModal">➕ Kullanıcı ekle</button></div>
<?= \App\Core\View::renderPartial('admin/_nav', ['adminActive' => 'users']) ?>

<div class="table-wrap">
    <table class="data">
        <thead><tr><th>Ad</th><th>E-posta</th><th>Rol</th><th>Seviye</th><th>Puan</th><th>Ders</th><th>Durum</th><th></th></tr></thead>
        <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="badge <?= $u['role']==='admin'?'badge-primary':'' ?>"><?= e($u['role']) ?></span></td>
                    <td><?= e($u['level_code']) ?></td>
                    <td><?= (int)$u['total_points'] ?></td>
                    <td><?= (int)$u['lessons_done'] ?></td>
                    <td><span class="badge <?= (int)$u['is_active']?'badge-success':'badge-danger' ?>"><?= (int)$u['is_active']?'Aktif':'Pasif' ?></span></td>
                    <td><form method="post" action="<?= url('/admin/users/' . (int)$u['id'] . '/toggle') ?>" style="margin:0"><?= csrf_field() ?><button class="btn btn-ghost btn-sm"><?= (int)$u['is_active']?'Pasifleştir':'Aktifleştir' ?></button></form></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="modal-backdrop" id="userModal">
    <div class="modal">
        <div class="modal-head"><h3>Yeni Kullanıcı</h3><button class="icon-btn" data-modal-close>✕</button></div>
        <form method="post" action="<?= url('/admin/users') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group"><label>Ad soyad *</label><input type="text" name="name" required></div>
                <div class="form-group"><label>E-posta *</label><input type="email" name="email" required></div>
                <div class="form-group"><label>Şifre * (en az 8)</label><input type="text" name="password" required minlength="8"></div>
                <div class="form-group"><label>Rol</label><select name="role"><option value="user">Kullanıcı</option><option value="admin">Yönetici</option></select></div>
            </div>
            <div class="modal-foot"><button type="button" class="btn btn-ghost" data-modal-close>İptal</button><button class="btn btn-primary">Oluştur</button></div>
        </form>
    </div>
</div>
