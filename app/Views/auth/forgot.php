<div class="auth-card">
    <h2>Şifremi Unuttum</h2>
    <p class="muted">E-posta adresinizi girin. Kayıtlıysa bir sıfırlama bağlantısı oluşturulur.</p>
    <form method="post" action="<?= url('/forgot-password') ?>" class="form">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="email">E-posta</label>
            <input type="email" id="email" name="email" required autofocus placeholder="ornek@eposta.com">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Sıfırlama Bağlantısı Oluştur</button>
    </form>
    <div class="auth-links">
        <a href="<?= url('/login') ?>">← Giriş ekranına dön</a>
    </div>
</div>
