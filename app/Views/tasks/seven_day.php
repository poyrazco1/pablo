<?php /** @var bool $started */ /** @var array $program */
$dayTitles = [1=>'Konumlandırma',2=>'Profil',3=>'İçerik Stratejisi',4=>'İlk Senaryolar',5=>'Çekim & Yayın',6=>'UGC & Marka',7=>'İletişim & Ölçüm'];
?>
<div class="page-head">
    <div>
        <h1>İlk 7 Gün Programı</h1>
        <p class="sub">Hesabını sağlam bir temele oturtan 7 günlük yoğun başlangıç.</p>
    </div>
    <?php if (!$started): ?>
        <form method="post" action="<?= url('/seven-day/start') ?>" style="margin:0">
            <?= csrf_field() ?>
            <button class="btn btn-primary">🚀 Programı Başlat</button>
        </form>
    <?php else: ?>
        <span class="badge badge-success">✓ Program başlatıldı</span>
    <?php endif; ?>
</div>

<?php if (!$started): ?>
<div class="alert alert-info">Program başlatıldığında her madde gerçek bir görev olarak görev listene eklenir ve tarihleri otomatik atanır.</div>
<?php endif; ?>

<div class="card">
    <div class="card-head"><h3>7 gün sonunda elde edeceklerin</h3></div>
    <div class="chip-row">
        <?php foreach (['Net marka konumlandırması','Güncellenmiş profil','Hikâye öne çıkan sistemi','İlk içerik serileri','≥2 yayınlanmış Reels','Çekilmiş içerik stoğu','UGC portföy taslağı','Marka araştırma listesi','İlk DM şablonu','İlk e-posta şablonu','KPI takip sistemi'] as $out): ?>
            <span class="chip">✓ <?= e($out) ?></span>
        <?php endforeach; ?>
    </div>
</div>

<?php for ($day = 1; $day <= 7; $day++): ?>
    <?php $tasks = $program[$day] ?? []; ?>
    <div class="card">
        <div class="card-head">
            <h2>Gün <?= $day ?> · <?= e($dayTitles[$day] ?? '') ?></h2>
            <?php if ($started):
                $done = 0; foreach ($tasks as $t) if (($t['status'] ?? '')==='done') $done++;
            ?>
                <span class="badge <?= $done===count($tasks)&&count($tasks)>0?'badge-success':'' ?>"><?= $done ?>/<?= count($tasks) ?></span>
            <?php endif; ?>
        </div>
        <div class="task-list">
            <?php foreach ($tasks as $t): ?>
                <div class="task-item <?= ($t['status'] ?? '')==='done'?'completed':'' ?>">
                    <?php if ($started): ?>
                        <div class="task-check <?= ($t['status'] ?? '')==='done'?'done':'' ?>" data-toggle-task="<?= (int)$t['id'] ?>"></div>
                    <?php else: ?>
                        <div class="task-check"></div>
                    <?php endif; ?>
                    <div class="task-main">
                        <div class="task-title"><?= e($t['title']) ?></div>
                        <div class="muted" style="font-size:.85rem"><?= e($t['description']) ?></div>
                        <div class="task-meta">
                            <span class="badge badge-<?= ($t['priority']??'orta')==='yuksek'?'danger':'warn' ?>"><?= e(ucfirst($t['priority'] ?? 'orta')) ?></span>
                            <?php if (!empty($t['est_minutes'])): ?><span>⏱ <?= (int)$t['est_minutes'] ?> dk</span><?php endif; ?>
                            <?php if (!empty($t['output_hint'])): ?><span>🎯 <?= e($t['output_hint']) ?></span><?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endfor; ?>

<script>
window.App = window.App || {};
window.App.pageInit = function () {
    document.querySelectorAll('[data-toggle-task]').forEach(function (el) {
        el.addEventListener('click', async function () {
            var id = el.dataset.toggleTask, done = el.classList.contains('done');
            var res = await App.post(App.base() + '/tasks/' + id + '/status', { status: done ? 'todo' : 'done' });
            if (res.ok && res.data.ok) { location.reload(); } else { App.toast('İşlem başarısız', 'error'); }
        });
    });
};
</script>
