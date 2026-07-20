<?php
/** @var array $lesson */ /** @var array $progress */ /** @var array $siblings */
/** @var array|null $prev */ /** @var array|null $next */ /** @var array $notes */
$isDone = ($progress['status'] ?? '') === 'completed';
$checklist = array_filter(array_map('trim', explode("\n", (string)($lesson['checklist'] ?? ''))));
?>
<div id="lessonProgressBar" style="position:fixed; top:0; left:0; height:3px; background:var(--primary); width:0; z-index:50; transition:width .1s"></div>

<div class="page-head">
    <div>
        <div class="muted" style="font-size:.82rem"><a href="<?= url('/modules/' . (int)$lesson['module_id']) ?>"><?= e($lesson['module_title']) ?></a></div>
        <h1><?= e($lesson['title']) ?></h1>
        <p class="sub">⏱ <?= (int)$lesson['est_minutes'] ?> dk okuma <?php if ($isDone): ?>· <span class="badge badge-success">Tamamlandı</span><?php endif; ?></p>
    </div>
</div>

<div class="grid" style="grid-template-columns: 1fr 260px">
    <div>
        <?php if (!empty($lesson['objective'])): ?>
        <div class="card" style="background:var(--primary-soft); border-color:transparent">
            <strong>🎯 Bu derste ne öğreneceksin?</strong>
            <p class="mb-0" style="margin-top:6px"><?= e($lesson['objective']) ?></p>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="lesson-content"><?= markdown_light($lesson['body']) ?></div>

            <?php if (!empty($lesson['good_example'])): ?>
            <div class="example-box good"><div class="label">✅ İyi örnek</div><?= nl2br(e($lesson['good_example'])) ?></div>
            <?php endif; ?>
            <?php if (!empty($lesson['bad_example'])): ?>
            <div class="example-box bad"><div class="label">⛔ Kötü örnek</div><?= nl2br(e($lesson['bad_example'])) ?></div>
            <?php endif; ?>

            <?php if ($checklist): ?>
            <hr class="divider">
            <strong>✔️ Kontrol listesi</strong>
            <div class="task-list" style="margin-top:8px">
                <?php foreach ($checklist as $ci => $c): ?>
                    <label class="task-item" style="cursor:pointer">
                        <input type="checkbox" class="lesson-check" style="width:20px; height:20px; margin-top:2px">
                        <div class="task-main"><span><?= e($c) ?></span></div>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Ders sonu görev + tamamlama -->
        <div class="card" id="completeCard" style="border:2px solid var(--primary)">
            <div class="card-head"><h3>📝 Ders görevi</h3></div>
            <?php if (!empty($lesson['task_prompt'])): ?>
                <p><?= e($lesson['task_prompt']) ?></p>
            <?php endif; ?>
            <form id="completeForm">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label>Somut çıktın (bu görevi yapınca ortaya çıkan sonuç)</label>
                    <textarea name="task_output" rows="3" placeholder="Örn: konumlandırma cümlem, 3 kanca, profil biyografim..."><?= e($progress['task_output'] ?? '') ?></textarea>
                    <div class="form-hint">Sadece sayfayı açmak dersi tamamlamaz. Görevini yaz ve dersi bitir.</div>
                </div>
                <button type="submit" class="btn btn-success" <?= $isDone?'':'' ?>>
                    <?= $isDone ? '✓ Tamamlandı — güncelle' : 'Dersi Tamamla ✓' ?>
                </button>
            </form>
        </div>

        <!-- Navigasyon -->
        <div class="flex-between">
            <?php if ($prev): ?><a href="<?= url('/lessons/' . (int)$prev['id']) ?>" class="btn btn-ghost">← <?= e(str_limit($prev['title'],24)) ?></a><?php else: ?><span></span><?php endif; ?>
            <?php if ($next): ?><a href="<?= url('/lessons/' . (int)$next['id']) ?>" class="btn btn-primary"><?= e(str_limit($next['title'],24)) ?> →</a>
            <?php else: ?><a href="<?= url('/modules/' . (int)$lesson['module_id']) ?>" class="btn btn-primary">Modüle dön →</a><?php endif; ?>
        </div>
    </div>

    <!-- Yan panel: içindekiler + notlar -->
    <div>
        <div class="card" style="position:sticky; top:80px">
            <div class="card-head"><h3>İçindekiler</h3></div>
            <ul style="list-style:none; padding:0; margin:0; font-size:.88rem; line-height:1.9">
                <?php foreach ($siblings as $s): ?>
                    <li>
                        <a href="<?= url('/lessons/' . (int)$s['id']) ?>" style="<?= (int)$s['id']===(int)$lesson['id']?'font-weight:700;color:var(--primary)':'color:var(--text-soft)' ?>">
                            <?= (int)$s['id']===(int)$lesson['id']?'▸ ':'' ?><?= e($s['title']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <hr class="divider">
            <div class="card-head"><h3>📓 Notlarım</h3></div>
            <form id="noteForm" style="margin-bottom:10px">
                <?= csrf_field() ?>
                <textarea name="body" rows="2" placeholder="Bu ders için not al..." style="font-size:.85rem"></textarea>
                <button class="btn btn-ghost btn-sm btn-block" style="margin-top:6px">Not Ekle</button>
            </form>
            <div id="noteList" style="font-size:.83rem">
                <?php foreach ($notes as $n): ?>
                    <div class="example-box" style="margin:6px 0; padding:8px 10px"><?= nl2br(e($n['body'])) ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script>
window.App = window.App || {};
window.App.pageInit = function () {
    var lessonId = <?= (int)$lesson['id'] ?>;
    var bar = document.getElementById('lessonProgressBar');
    var lastSaved = 0, saveTimer = null;

    function onScroll() {
        var h = document.documentElement.scrollHeight - document.documentElement.clientHeight;
        var pct = h > 0 ? Math.round(window.scrollY / h * 100) : 0;
        bar.style.width = pct + '%';
        if (Math.abs(pct - lastSaved) >= 10) {
            lastSaved = pct;
            clearTimeout(saveTimer);
            saveTimer = setTimeout(function () {
                App.post(App.base() + '/lessons/' + lessonId + '/progress', { scroll_pos: pct });
            }, 800);
        }
    }
    window.addEventListener('scroll', onScroll, { passive: true });

    // Tamamla
    document.getElementById('completeForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        var out = this.querySelector('[name=task_output]').value;
        var res = await App.post(App.base() + '/lessons/' + lessonId + '/complete', { task_output: out });
        if (res.ok && res.data.ok) {
            App.toast('Ders tamamlandı! +' + res.data.points + ' puan', 'success');
            <?php if ($next): ?>setTimeout(function(){ location.href = App.base() + '/lessons/<?= (int)$next['id'] ?>'; }, 900);
            <?php else: ?>setTimeout(function(){ location.href = App.base() + '/modules/<?= (int)$lesson['module_id'] ?>'; }, 900);<?php endif; ?>
        } else { App.toast('İşlem başarısız', 'error'); }
    });

    // Not ekle
    document.getElementById('noteForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        var ta = this.querySelector('[name=body]');
        if (!ta.value.trim()) return;
        var res = await App.post(App.base() + '/lessons/' + lessonId + '/note', { body: ta.value });
        if (res.ok && res.data.ok) {
            var div = document.createElement('div');
            div.className = 'example-box';
            div.style.cssText = 'margin:6px 0; padding:8px 10px';
            div.textContent = res.data.body;
            document.getElementById('noteList').prepend(div);
            ta.value = '';
            App.toast('Not kaydedildi', 'success');
        }
    });
};
</script>
