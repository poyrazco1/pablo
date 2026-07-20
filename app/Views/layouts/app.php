<?php
/** @var string $content */
/** @var array|null $_user */
/** @var array $_flashes */
$theme = 'light';
if (!empty($_user)) {
    $us = \App\Core\Database::instance()->fetch('SELECT theme FROM user_settings WHERE user_id = :u', ['u' => $_user['id']]);
    $theme = $us['theme'] ?? 'light';
}
$active = $_active ?? '';
?>
<!DOCTYPE html>
<html lang="tr" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e($_csrf ?? '') ?>">
    <title><?= e($title ?? 'Panel') ?> · <?= e(config('app.name', 'İçerik Rehberi')) ?></title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🐾</text></svg>">
</head>
<body class="app-body">
<div class="layout">
    <?= \App\Core\View::renderPartial('partials/sidebar', ['active' => $active, '_user' => $_user ?? null]) ?>

    <div class="main">
        <header class="topbar">
            <button class="icon-btn menu-toggle" id="menuToggle" aria-label="Menü">☰</button>
            <div class="topbar-title"><?= e($title ?? '') ?></div>
            <div class="topbar-actions">
                <a href="<?= url('/notifications') ?>" class="icon-btn notif-btn" aria-label="Bildirimler" title="Bildirimler">
                    🔔
                    <?php if (!empty($_unread_notifications)): ?>
                        <span class="badge-dot"><?= (int)$_unread_notifications ?></span>
                    <?php endif; ?>
                </a>
                <button class="icon-btn" id="themeToggle" aria-label="Tema" title="Tema değiştir">🌓</button>
                <div class="topbar-user">
                    <span class="user-avatar"><?= e(mb_substr($_user['name'] ?? 'K', 0, 1)) ?></span>
                    <span class="user-name-sm"><?= e($_user['name'] ?? '') ?></span>
                </div>
            </div>
        </header>

        <main class="content">
            <?php foreach (($_flashes ?? []) as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
            <?php endforeach; ?>
            <?= $content ?>
        </main>
    </div>
</div>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<script src="<?= asset('js/app.js') ?>"></script>
<?php if (!empty($pageScripts)): ?><?= $pageScripts ?><?php endif; ?>
</body>
</html>
