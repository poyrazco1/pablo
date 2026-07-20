<?php
/** @var array $user */ /** @var array $profile */ /** @var array $overall */
/** @var array|null $continue */ /** @var array $level */ /** @var array|null $nextLevel */
/** @var array $todayTasks */ /** @var array $planCounts */ /** @var array $last30 */
$firstName = explode(' ', trim($user['name']))[0];
$days = ['Pazar','Pazartesi','Salı','Çarşamba','Perşembe','Cuma','Cumartesi'];
$months = ['','Ocak','Şubat','Mart','Nisan','Mayıs','Haziran','Temmuz','Ağustos','Eylül','Ekim','Kasım','Aralık'];
$todayStr = $days[(int)date('w')] . ', ' . (int)date('j') . ' ' . $months[(int)date('n')] . ' ' . date('Y');
$pointsForNext = $nextLevel ? max(0, (int)$nextLevel['min_points'] - (int)$user['total_points']) : 0;
?>
<div class="page-head">
    <div>
        <h1>Hoş geldin, <?= e($firstName) ?> 👋</h1>
        <p class="sub"><?= e($todayStr) ?></p>
    </div>
    <a href="<?= url('/robot') ?>" class="btn btn-primary">🤖 Yeni içerik üret</a>
</div>

<!-- Üst kartlar -->
<div class="grid grid-4">
    <div class="card" style="display:flex; align-items:center; gap:16px">
        <div class="progress-ring" style="--val: <?= (int)$overall['percent'] ?>; --size: 84px">
            <div class="ring-label"><div class="ring-val" style="font-size:1.1rem"><?= (int)$overall['percent'] ?>%</div></div>
        </div>
        <div>
            <div class="stat-label">Genel ilerleme</div>
            <div style="font-weight:700"><?= (int)$overall['done'] ?>/<?= (int)$overall['total'] ?> ders</div>
        </div>
    </div>
    <div class="stat">
        <span class="stat-icon">🏆</span>
        <span class="stat-value" style="font-size:1.15rem"><?= e($level['name']) ?></span>
        <span class="stat-label">Mevcut seviye</span>
        <?php if ($nextLevel): ?><span class="stat-change up">Sonraki seviyeye <?= $pointsForNext ?> puan</span><?php endif; ?>
    </div>
    <div class="stat">
        <span class="stat-icon">⭐</span>
        <span class="stat-value"><?= (int)$user['total_points'] ?></span>
        <span class="stat-label">Toplam puan</span>
    </div>
    <div class="stat">
        <span class="stat-icon">🔥</span>
        <span class="stat-value"><?= (int)$user['streak_days'] ?> gün</span>
        <span class="stat-label">Günlük seri</span>
    </div>
</div>

<div class="grid" style="grid-template-columns: 2fr 1fr">
    <div>
        <!-- Bugünün görevleri -->
        <div class="card">
            <div class="card-head">
                <h2>✅ Bugünün görevleri</h2>
                <a href="<?= url('/tasks') ?>" class="btn btn-ghost btn-sm">Tümü</a>
            </div>
            <?php if (empty($todayTasks)): ?>
                <div class="empty-state"><span class="emoji">🎉</span>Bugün için görevin yok. Yeni görev ekleyebilir veya İlk 7 Gün programını başlatabilirsin.</div>
            <?php else: ?>
                <div class="task-list">
                    <?php foreach ($todayTasks as $t): ?>
                        <div class="task-item <?= $t['status']==='done'?'completed':'' ?>" data-task="<?= (int)$t['id'] ?>">
                            <div class="task-check <?= $t['status']==='done'?'done':'' ?>" data-toggle-task="<?= (int)$t['id'] ?>"></div>
                            <div class="task-main">
                                <div class="task-title"><?= e($t['title']) ?></div>
                                <div class="task-meta">
                                    <span class="badge badge-<?= $t['priority']==='yuksek'?'danger':($t['priority']==='orta'?'warn':'info') ?>"><?= e(ucfirst($t['priority'])) ?> öncelik</span>
                                    <?php if ($t['est_minutes']): ?><span>⏱ <?= (int)$t['est_minutes'] ?> dk</span><?php endif; ?>
                                    <span>📂 <?= e($t['category']) ?></span>
                                </div>
                            </div>
                            <a href="<?= url('/tasks') ?>" class="btn btn-ghost btn-sm">Göreve git</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Kaldığın yerden devam et -->
        <?php if ($continue): ?>
        <div class="card">
            <div class="card-head"><h2>▶️ Kaldığın yerden devam et</h2></div>
            <div class="flex-between" style="flex-wrap:wrap; gap:12px">
                <div>
                    <div class="muted" style="font-size:.82rem"><?= e($continue['module_title']) ?></div>
                    <div style="font-weight:700; font-size:1.05rem"><?= e($continue['title']) ?></div>
                    <p class="muted mb-0" style="margin-top:4px"><?= e(str_limit($continue['objective'] ?? '', 90)) ?></p>
                </div>
                <a href="<?= url('/lessons/' . (int)$continue['id']) ?>" class="btn btn-primary">Derse devam et →</a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Bu haftanın içerik planı -->
        <div class="card">
            <div class="card-head">
                <h2>🗓️ Bu haftanın içerik planı</h2>
                <a href="<?= url('/kanban') ?>" class="btn btn-ghost btn-sm">Kanban</a>
            </div>
            <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(110px,1fr)); gap:10px">
                <?php foreach ($planCounts as $pc): ?>
                    <div class="stat" style="padding:12px; text-align:center">
                        <span class="stat-value" style="font-size:1.5rem"><?= (int)$pc['count'] ?></span>
                        <span class="stat-label"><?= e($pc['label']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <hr class="divider">
            <div class="flex-between">
                <span class="muted">Bu hafta yayınlanan</span>
                <strong><?= (int)$weekPublished ?> / <?= (int)$weekGoal ?> hedef</strong>
            </div>
            <div class="progress mt-1"><div class="progress-bar accent" style="width: <?= $weekGoal>0?min(100,(int)round($weekPublished/$weekGoal*100)):0 ?>%"></div></div>
        </div>
    </div>

    <div>
        <!-- Hızlı işlemler -->
        <div class="card">
            <div class="card-head"><h3>⚡ Hızlı işlemler</h3></div>
            <div class="grid" style="grid-template-columns:1fr 1fr; gap:8px">
                <a href="<?= url('/robot/quick_ideas') ?>" class="btn btn-ghost btn-sm">💡 İçerik fikri</a>
                <a href="<?= url('/robot/reels_script') ?>" class="btn btn-ghost btn-sm">🎬 Reels senaryo</a>
                <a href="<?= url('/tasks') ?>" class="btn btn-ghost btn-sm">➕ Görev oluştur</a>
                <a href="<?= url('/brands') ?>" class="btn btn-ghost btn-sm">🏢 Marka ekle</a>
                <a href="<?= url('/kpi') ?>" class="btn btn-ghost btn-sm">📊 KPI gir</a>
                <a href="<?= url('/calendar') ?>" class="btn btn-ghost btn-sm">🗓️ Takvime ekle</a>
                <a href="<?= url('/robot/ugc_script') ?>" class="btn btn-ghost btn-sm">📦 UGC brief</a>
                <a href="<?= url('/robot/hook_generator') ?>" class="btn btn-ghost btn-sm">🪝 Kanca üret</a>
            </div>
        </div>

        <!-- İlerleme kartları -->
        <div class="card">
            <div class="card-head"><h3>📈 Gelişimin</h3></div>
            <ul style="list-style:none; padding:0; margin:0; line-height:2.1">
                <li class="flex-between"><span>📘 Tamamlanan ders</span><strong><?= (int)$progress['lessons_completed'] ?></strong></li>
                <li class="flex-between"><span>🧠 Geçilen quiz</span><strong><?= (int)$progress['quizzes_passed'] ?></strong></li>
                <li class="flex-between"><span>🚀 Yayınlanan içerik</span><strong><?= (int)$progress['content_published'] ?></strong></li>
                <li class="flex-between"><span>🎬 Hazırlanan senaryo</span><strong><?= (int)$progress['scripts_created'] ?></strong></li>
                <li class="flex-between"><span>🤝 İletişilen marka</span><strong><?= (int)$progress['brands_contacted'] ?></strong></li>
            </ul>
            <hr class="divider">
            <div class="muted" style="font-size:.82rem">Son 30 gün: <?= (int)$last30['lessons'] ?> ders · <?= (int)$last30['tasks'] ?> görev · <?= (int)$last30['content'] ?> yayın</div>
        </div>

        <?php if (!empty($pendingQuizzes)): ?>
        <div class="card">
            <div class="card-head"><h3>🧠 Bekleyen quizler</h3></div>
            <?php foreach ($pendingQuizzes as $q): ?>
                <div class="flex-between" style="padding:6px 0">
                    <span><?= e(str_limit($q['title'], 30)) ?></span>
                    <a href="<?= url('/quizzes/' . (int)$q['id']) ?>" class="btn btn-ghost btn-sm">Çöz</a>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($followups)): ?>
        <div class="card">
            <div class="card-head"><h3>📞 Yaklaşan marka takipleri</h3></div>
            <?php foreach ($followups as $b): ?>
                <div class="flex-between" style="padding:6px 0">
                    <span><?= e(str_limit($b['name'], 24)) ?></span>
                    <span class="badge badge-warn"><?= format_date($b['followup_date']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
window.App = window.App || {};
window.App.pageInit = function () {
    document.querySelectorAll('[data-toggle-task]').forEach(function (el) {
        el.addEventListener('click', async function () {
            var id = el.dataset.toggleTask;
            var done = el.classList.contains('done');
            var res = await App.post(App.base() + '/tasks/' + id + '/status', { status: done ? 'todo' : 'done' });
            if (res.ok && res.data.ok) {
                el.classList.toggle('done');
                el.closest('.task-item').classList.toggle('completed');
                if (!done) App.toast('Görev tamamlandı (+' + (res.data.points || 5) + ' puan)', 'success');
            } else {
                App.toast('İşlem başarısız', 'error');
            }
        });
    });
};
</script>
