<div class="auth-card">
    <h2>Giriş Yap</h2>
    <form method="post" action="<?= url('/login') ?>" class="form">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="email">E-posta</label>
            <input type="email" id="email" name="email" value="<?= e(old('email')) ?>" required autofocus autocomplete="username" placeholder="ornek@eposta.com">
        </div>
        <div class="form-group">
            <label for="password">Şifre</label>
            <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="••••••••">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Giriş Yap</button>
    </form>
    <div class="auth-links">
        <a href="<?= url('/forgot-password') ?>">Şifremi unuttum</a>
    </div>
</div>
<?php unset($_SESSION['_old']); ?>
