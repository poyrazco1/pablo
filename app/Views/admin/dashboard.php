<?php /** @var array $stats */ /** @var array $recent */ /** @var array $aiByStatus */ ?>
<div class="page-head"><div><h1>Yönetim Paneli</h1><p class="sub">Sistem yönetimi ve içerik düzenleme.</p></div></div>
<?= \App\Core\View::renderPartial('admin/_nav', ['adminActive' => 'dashboard']) ?>

<div class="grid grid-3">
    <div class="stat"><span class="stat-icon">👥</span><span class="stat-value"><?= (int)$stats['users'] ?></span><span class="stat-label">Kullanıcı</span></div>
    <div class="stat"><span class="stat-icon">📚</span><span class="stat-value"><?= (int)$stats['modules'] ?></span><span class="stat-label">Modül</span></div>
    <div class="stat"><span class="stat-icon">📖</span><span class="stat-value"><?= (int)$stats['lessons'] ?></span><span class="stat-label">Ders</span></div>
    <div class="stat"><span class="stat-icon">🧠</span><span class="stat-value"><?= (int)$stats['quizzes'] ?></span><span class="stat-label">Quiz</span></div>
    <div class="stat"><span class="stat-icon">🤖</span><span class="stat-value"><?= (int)$stats['ai_calls'] ?></span><span class="stat-label">AI çağrısı</span></div>
    <div class="stat"><span class="stat-icon">🎬</span><span class="stat-value"><?= (int)$stats['scripts'] ?></span><span class="stat-label">Senaryo</span></div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-head"><h3>Son etkinlikler</h3></div>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Kullanıcı</th><th>Eylem</th><th>Tarih</th></tr></thead>
                <tbody>
                    <?php foreach ($recent as $r): ?>
                        <tr><td><?= e($r['user_name'] ?? 'Sistem') ?></td><td><?= e($r['action']) ?></td><td><?= time_ago($r['created_at']) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-head"><h3>Yapay zekâ kullanımı</h3></div>
        <?php if (empty($aiByStatus)): ?><p class="muted mb-0">Henüz AI çağrısı yok.</p>
        <?php else: foreach ($aiByStatus as $s): ?>
            <div class="flex-between" style="padding:6px 0"><span class="badge <?= $s['status']==='success'?'badge-success':($s['status']==='error'?'badge-danger':'badge-warn') ?>"><?= e($s['status']) ?></span><strong><?= (int)$s['c'] ?></strong></div>
        <?php endforeach; endif; ?>
    </div>
</div>
