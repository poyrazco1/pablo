<?php
/** @var string $active */
/** @var array|null $_user */
$isAdmin = ($_user['role'] ?? '') === 'admin';
$nav = [
    'Ana Menü' => [
        ['dashboard', '/dashboard', '🏠', 'Dashboard'],
        ['tasks', '/tasks', '✅', 'Bugünkü Görevler'],
        ['roadmap', '/roadmap', '🗺️', 'Yol Haritam'],
    ],
    'Eğitim' => [
        ['guide', '/guide', '📚', 'Rehber'],
        ['quizzes', '/quizzes', '🧠', 'Quizler'],
        ['notes', '/notes', '📝', 'Notlarım'],
        ['seven_day', '/seven-day', '📅', 'İlk 7 Gün'],
    ],
    'İçerik Üretimi' => [
        ['robot', '/robot', '🤖', 'İçerik Robotu'],
        ['ideas', '/ideas', '💡', 'Fikirler'],
        ['scripts', '/scripts', '🎬', 'Senaryolar'],
        ['library', '/library', '📁', 'İçerik Kütüphanesi'],
        ['pillars', '/pillars', '🧱', 'İçerik Sütunları'],
        ['calendar', '/calendar', '🗓️', 'İçerik Takvimi'],
        ['kanban', '/kanban', '📋', 'Kanban'],
    ],
    'Marka ve UGC' => [
        ['brands', '/brands', '🏢', 'Marka Araştırması'],
        ['followups', '/brands/followups', '📞', 'İletişim Takibi'],
        ['briefs', '/briefs', '📄', 'Briefler'],
        ['ugc', '/ugc', '📦', 'UGC Portföyü'],
    ],
    'Analiz' => [
        ['kpi', '/kpi', '📊', 'KPI Takibi'],
        ['weekly', '/weekly-review', '🔁', 'Haftalık Değerlendirme'],
        ['reports', '/reports', '📈', 'Gelişim Raporları'],
    ],
    'Sistem' => [
        ['notifications', '/notifications', '🔔', 'Bildirimler'],
        ['profile', '/profile', '👤', 'Profil'],
        ['settings', '/settings', '⚙️', 'Ayarlar'],
    ],
];
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-head">
        <a href="<?= url('/dashboard') ?>" class="sidebar-logo">
            <span class="logo-mark">🐾</span>
            <span class="logo-text">İçerik Rehberi</span>
        </a>
    </div>
    <nav class="sidebar-nav">
        <?php foreach ($nav as $group => $items): ?>
            <div class="nav-group">
                <button class="nav-group-title" type="button"><?= e($group) ?><span class="chev">▾</span></button>
                <div class="nav-group-items">
                    <?php foreach ($items as [$key, $path, $icon, $label]): ?>
                        <a href="<?= url($path) ?>" class="nav-item <?= $active === $key ? 'active' : '' ?>">
                            <span class="nav-icon"><?= $icon ?></span>
                            <span class="nav-label"><?= e($label) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if ($isAdmin): ?>
            <div class="nav-group">
                <button class="nav-group-title" type="button">Yönetim<span class="chev">▾</span></button>
                <div class="nav-group-items">
                    <a href="<?= url('/admin') ?>" class="nav-item <?= $active === 'admin' ? 'active' : '' ?>">
                        <span class="nav-icon">🛠️</span><span class="nav-label">Yönetim Paneli</span>
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </nav>
    <div class="sidebar-foot">
        <a href="<?= url('/logout') ?>" class="nav-item logout"><span class="nav-icon">🚪</span><span class="nav-label">Çıkış Yap</span></a>
    </div>
</aside>
