<?php /** @var string $content */ ?>
<!DOCTYPE html>
<html lang="tr" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? '') ?> · <?= e(config('app.name', 'İçerik Rehberi')) ?></title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="blank-body">
    <div class="blank-wrap">
        <?= $content ?>
    </div>
</body>
</html>
