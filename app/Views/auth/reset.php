<?php /** @var string $token */ /** @var string $email */ ?>
<div class="auth-card">
    <h2>Yeni Şifre Belirle</h2>
    <form method="post" action="<?= url('/reset-password') ?>" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <input type="hidden" name="email" value="<?= e($email) ?>">
        <div class="form-group">
            <label for="password">Yeni Şifre</label>
            <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password" placeholder="En az 8 karakter">
        </div>
        <div class="form-group">
            <label for="password_confirmation">Yeni Şifre (Tekrar)</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Şifreyi Güncelle</button>
    </form>
    <div class="auth-links">
        <a href="<?= url('/login') ?>">← Giriş ekranına dön</a>
    </div>
</div>
