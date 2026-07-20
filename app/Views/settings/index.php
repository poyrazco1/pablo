<?php /** @var array $settings */ ?>
<div class="page-head">
    <div><h1>Ayarlar</h1><p class="sub">Kişisel tercihlerin.</p></div>
</div>

<form method="post" action="<?= url('/settings') ?>" class="card" style="max-width:560px">
    <?= csrf_field() ?>
    <div class="card-head"><h3>Görünüm</h3></div>
    <div class="form-group">
        <label>Tema</label>
        <select name="theme">
            <option value="light" <?= ($settings['theme'] ?? 'light')==='light'?'selected':'' ?>>Açık</option>
            <option value="dark" <?= ($settings['theme'] ?? '')==='dark'?'selected':'' ?>>Koyu</option>
        </select>
        <div class="form-hint">Sağ üstteki 🌓 düğmesiyle de hızlıca değiştirebilirsin.</div>
    </div>
    <div class="form-group checkbox-row">
        <input type="checkbox" name="email_notify" id="email_notify" value="1" <?= !empty($settings['email_notify'])?'checked':'' ?>>
        <label for="email_notify" style="margin:0">E-posta bildirimleri (yapılandırıldığında)</label>
    </div>
    <button class="btn btn-primary">Kaydet</button>
</form>

<div class="card" style="max-width:560px">
    <div class="card-head"><h3>Hesap</h3></div>
    <p class="muted mb-0">Profil bilgilerini <a href="<?= url('/profile') ?>">Profil</a> sayfasından güncelleyebilirsin. Yapay zekâ sağlayıcı ayarları yönetici panelindedir.</p>
</div>
