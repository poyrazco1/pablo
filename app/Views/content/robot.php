<?php /** @var array $tools */ /** @var array $status */ ?>
<div class="page-head">
    <div><h1>🤖 İçerik Robotu</h1><p class="sub">Fikirden senaryoya, kancadan marka mesajına — içerik üretiminin tamamı.</p></div>
</div>

<?php if (!$status['configured']): ?>
    <div class="alert alert-warn">
        <strong>Şablon tabanlı mod aktif.</strong> Yapay zekâ API anahtarı tanımlı değil; robot şu an
        <strong>şablon tabanlı</strong> (gerçek yapay zekâ olmayan) çıktı üretir. Gerçek yapay zekâ üretimi için
        <?= e($status['provider']) ?> API anahtarını <code>config.php</code> veya Yönetim &gt; Yapay Zekâ Ayarları üzerinden girin.
    </div>
<?php else: ?>
    <div class="alert alert-success">Yapay zekâ aktif: <strong><?= e($status['provider']) ?></strong> · <?= e($status['model']) ?></div>
<?php endif; ?>

<div class="grid grid-auto">
    <?php foreach ($tools as $key => $t): ?>
        <a href="<?= url('/robot/' . $key) ?>" class="card" style="text-decoration:none; color:inherit; display:flex; flex-direction:column">
            <div style="font-size:2rem"><?= $t['icon'] ?></div>
            <h3 style="margin:8px 0 4px"><?= e($t['name']) ?></h3>
            <p class="muted" style="font-size:.88rem; flex:1"><?= e($t['desc']) ?></p>
            <span class="btn btn-ghost btn-sm" style="align-self:flex-start; margin-top:8px">Aç →</span>
        </a>
    <?php endforeach; ?>
</div>
