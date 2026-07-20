<?php /** @var array $user */ /** @var array $profile */ /** @var array $level */ /** @var array $priorities */ /** @var array $answers */ ?>
<div class="page-head">
    <div>
        <h1>Merhaba <?= e($user['name']) ?>! 🎉</h1>
        <p class="sub">Başlangıç kurulumun tamamlandı. İşte kişisel yol haritan.</p>
    </div>
</div>

<div class="grid grid-3">
    <div class="stat">
        <span class="stat-icon">🏆</span>
        <span class="stat-value"><?= e($level['name']) ?></span>
        <span class="stat-label">Başlangıç seviyen</span>
    </div>
    <div class="stat">
        <span class="stat-icon">🎯</span>
        <span class="stat-value"><?= e($profile['main_goal'] ?? '—') ?></span>
        <span class="stat-label">Ana hedefin</span>
    </div>
    <div class="stat">
        <span class="stat-icon">📅</span>
        <span class="stat-value"><?= (int)($profile['weekly_post_goal'] ?? 0) ?> / hafta</span>
        <span class="stat-label">Paylaşım hedefin</span>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2>🔑 İlk 3 önceliğin</h2></div>
    <p class="muted">Mevcut durumuna göre en yüksek etkiyi yaratacak ilk üç adım:</p>
    <ol style="padding-left:1.2em; line-height:1.9">
        <?php foreach ($priorities as $pr): ?>
            <li><?= e($pr) ?></li>
        <?php endforeach; ?>
    </ol>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-head"><h3>⛔ İlk 30 günde yapma</h3></div>
        <ul style="padding-left:1.1em; line-height:1.8; margin:0">
            <li>Başka hesapları birebir kopyalama.</li>
            <li>Haklarını (süresiz kullanım, ham görüntü) ücretsiz verme.</li>
            <li>İlk düşük performansta konsepti bırakma.</li>
        </ul>
    </div>
    <div class="card">
        <div class="card-head"><h3>💡 Kabul edilmesi gereken gerçek</h3></div>
        <p style="margin:0">Büyümeni engelleyen algoritma değil; <strong>tutarsızlık</strong> ve <strong>net olmayan konumlandırmadır</strong>.
        Sistem kurmadan "viral" aramak, temeli olmayan bir eve çatı aramak gibidir.</p>
    </div>
</div>

<div class="card text-center">
    <h3>Hazırsan başlayalım</h3>
    <p class="muted">İlk 7 Gün programını başlat veya doğrudan panele geç.</p>
    <div class="flex gap-12" style="justify-content:center; flex-wrap:wrap">
        <form method="post" action="<?= url('/seven-day/start') ?>" style="margin:0">
            <?= csrf_field() ?>
            <button class="btn btn-primary btn-lg">🚀 İlk 7 Günü Başlat</button>
        </form>
        <a href="<?= url('/dashboard') ?>" class="btn btn-ghost btn-lg">Panele Git →</a>
    </div>
</div>
