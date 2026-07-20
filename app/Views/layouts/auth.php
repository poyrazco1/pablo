<?php /** @var string $content */ /** @var array $_flashes */ ?>
<!DOCTYPE html>
<html lang="tr" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Giriş') ?> · <?= e(config('app.name', 'İçerik Rehberi')) ?></title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🐾</text></svg>">
</head>
<body class="auth-body">
    <div class="auth-wrap">
        <div class="auth-brand">
            <div class="auth-logo">🐾</div>
            <h1><?= e(config('app.name', 'İçerik Üreticisi Rehberi')) ?></h1>
            <p>Adım adım büyü, içerik üret, markalarla çalış.</p>
        </div>
        <?php foreach (($_flashes ?? []) as $f): ?>
            <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
        <?php endforeach; ?>
        <?= $content ?>
    </div>
    <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
