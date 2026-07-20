<?php /** @var array $todayTasks */ /** @var array $upcoming */ /** @var array|null $reflection */ ?>
<div class="page-head">
    <div>
        <h1>Bugünkü Görevler</h1>
        <p class="sub"><?= (int)$doneCount ?>/<?= (int)$totalCount ?> tamamlandı · <?= format_date(date('Y-m-d')) ?></p>
    </div>
    <button class="btn btn-primary" data-modal-open="taskModal">➕ Görev Ekle</button>
</div>

<?php if ($totalCount > 0): ?>
<div class="progress mb-0" style="margin-bottom:18px"><div class="progress-bar accent" style="width: <?= percent($doneCount,$totalCount) ?>%"></div></div>
<?php endif; ?>

<div class="grid" style="grid-template-columns: 2fr 1fr">
    <div>
        <div class="card">
            <div class="card-head"><h2>Görev listesi</h2></div>
            <?php if (empty($todayTasks)): ?>
                <div class="empty-state"><span class="emoji">📭</span>Bugün için görev yok. Yeni görev ekle veya İlk 7 Gün programını başlat.</div>
            <?php else: ?>
                <div class="task-list">
                    <?php foreach ($todayTasks as $t): ?>
                        <div class="task-item <?= $t['status']==='done'?'completed':'' ?>" data-task="<?= (int)$t['id'] ?>">
                            <div class="task-check <?= $t['status']==='done'?'done':'' ?>" data-toggle-task="<?= (int)$t['id'] ?>"></div>
                            <div class="task-main">
                                <div class="task-title"><?= e($t['title']) ?></div>
                                <?php if ($t['description']): ?><div class="muted" style="font-size:.85rem"><?= e($t['description']) ?></div><?php endif; ?>
                                <div class="task-meta">
                                    <span class="badge badge-<?= $t['priority']==='yuksek'?'danger':($t['priority']==='orta'?'warn':'info') ?>"><?= e(ucfirst($t['priority'])) ?></span>
                                    <span class="badge">📂 <?= e($t['category']) ?></span>
                                    <?php if ($t['source']==='seven_day'): ?><span class="badge badge-primary">7 Gün · <?= (int)$t['day_no'] ?>. gün</span><?php endif; ?>
                                    <?php if ($t['source']==='guide'): ?><span class="badge">🧭 Rehber</span><?php endif; ?>
                                    <?php if ($t['est_minutes']): ?><span>⏱ <?= (int)$t['est_minutes'] ?> dk</span><?php endif; ?>
                                </div>
                                <?php if ($t['result_note']): ?><div class="muted" style="font-size:.82rem; margin-top:4px">📌 <?= e($t['result_note']) ?></div><?php endif; ?>
                            </div>
                            <div class="flex gap-8" style="align-items:flex-start">
                                <select class="task-status" data-task-status="<?= (int)$t['id'] ?>" style="width:auto; padding:5px 8px; font-size:.8rem">
                                    <?php foreach (['todo'=>'Yapılacak','in_progress'=>'Devam ediyor','done'=>'Tamamlandı','postponed'=>'Ertelendi','cancelled'=>'İptal'] as $k=>$lbl): ?>
                                        <option value="<?= $k ?>" <?= $t['status']===$k?'selected':'' ?>><?= $lbl ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-ghost btn-sm" data-note-task="<?= (int)$t['id'] ?>" title="Çıktı/not ekle">📝</button>
                                <form method="post" action="<?= url('/tasks/'.(int)$t['id'].'/delete') ?>" data-confirm="Bu görev silinsin mi?" style="margin:0">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-ghost btn-sm" title="Sil">🗑</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($upcoming)): ?>
        <div class="card">
            <div class="card-head"><h3>Yaklaşan görevler</h3></div>
            <div class="task-list">
                <?php foreach ($upcoming as $t): ?>
                    <div class="task-item">
                        <div class="task-check <?= $t['status']==='done'?'done':'' ?>" data-toggle-task="<?= (int)$t['id'] ?>"></div>
                        <div class="task-main">
                            <div class="task-title"><?= e($t['title']) ?></div>
                            <div class="task-meta"><span>📅 <?= format_date($t['due_date']) ?></span><span class="badge">📂 <?= e($t['category']) ?></span></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div>
        <!-- Gün sonu değerlendirmesi -->
        <form method="post" action="<?= url('/reflection') ?>" class="card">
            <?= csrf_field() ?>
            <div class="card-head"><h3>🌙 Gün sonu değerlendirmesi</h3></div>
            <div class="form-group"><label>Bugün ne tamamladın?</label><textarea name="completed_text" rows="2"><?= e($reflection['completed_text'] ?? '') ?></textarea></div>
            <div class="form-group"><label>Nerede zorlandın?</label><textarea name="struggle_text" rows="2"><?= e($reflection['struggle_text'] ?? '') ?></textarea></div>
            <div class="form-group"><label>Bugünün somut çıktısı neydi?</label><textarea name="output_text" rows="2"><?= e($reflection['output_text'] ?? '') ?></textarea></div>
            <div class="form-group"><label>Yarın ilk yapacağın şey?</label><input type="text" name="tomorrow_text" value="<?= e($reflection['tomorrow_text'] ?? '') ?>"></div>
            <div class="form-group">
                <label>Bugünkü enerjin (1-5)</label>
                <div class="chip-row" data-energy>
                    <?php for ($i=1;$i<=5;$i++): ?>
                        <span class="chip <?= (int)($reflection['energy'] ?? 0)===$i?'selected':'' ?>" data-val="<?= $i ?>"><?= $i ?></span>
                    <?php endfor; ?>
                    <input type="hidden" name="energy" value="<?= (int)($reflection['energy'] ?? 0) ?>">
                </div>
            </div>
            <button class="btn btn-primary btn-block">Kaydet</button>
        </form>

        <div class="card">
            <div class="card-head"><h3>💡 İpucu</h3></div>
            <p class="muted mb-0" style="font-size:.9rem">Sadece eğitim sayfasını açmak görevi tamamlamaz. Görevin gerçekten bittiğinde durumu "Tamamlandı" yap ve çıktını not olarak ekle — böylece ilerlemen gerçeği yansıtır.</p>
        </div>
    </div>
</div>

<!-- Görev ekle modalı -->
<div class="modal-backdrop" id="taskModal">
    <div class="modal">
        <div class="modal-head"><h3>Yeni Görev</h3><button class="icon-btn" data-modal-close>✕</button></div>
        <form method="post" action="<?= url('/tasks') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group"><label>Başlık *</label><input type="text" name="title" required></div>
                <div class="form-group"><label>Açıklama</label><textarea name="description" rows="2"></textarea></div>
                <div class="form-row">
                    <div class="form-group"><label>Kategori</label><input type="text" name="category" value="genel"></div>
                    <div class="form-group"><label>Öncelik</label>
                        <select name="priority"><option value="dusuk">Düşük</option><option value="orta" selected>Orta</option><option value="yuksek">Yüksek</option></select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Tahmini süre (dk)</label><input type="number" name="est_minutes" min="0"></div>
                    <div class="form-group"><label>Son tarih</label><input type="date" name="due_date" value="<?= date('Y-m-d') ?>"></div>
                </div>
            </div>
            <div class="modal-foot"><button type="button" class="btn btn-ghost" data-modal-close>İptal</button><button class="btn btn-primary">Ekle</button></div>
        </form>
    </div>
</div>

<!-- Not modalı -->
<div class="modal-backdrop" id="noteModal">
    <div class="modal">
        <div class="modal-head"><h3>Görev çıktısı / notu</h3><button class="icon-btn" data-modal-close>✕</button></div>
        <form id="noteForm" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="status" id="noteStatusField">
            <div class="modal-body">
                <div class="form-group"><label>Bu görevin somut çıktısı neydi?</label><textarea name="result_note" id="noteText" rows="4"></textarea></div>
            </div>
            <div class="modal-foot"><button type="button" class="btn btn-ghost" data-modal-close>İptal</button><button class="btn btn-primary">Kaydet</button></div>
        </form>
    </div>
</div>

<script>
window.App = window.App || {};
window.App.pageInit = function () {
    // Toggle checkbox
    document.querySelectorAll('[data-toggle-task]').forEach(function (el) {
        el.addEventListener('click', async function () {
            var id = el.dataset.toggleTask, done = el.classList.contains('done');
            var res = await App.post(App.base() + '/tasks/' + id + '/status', { status: done ? 'todo' : 'done' });
            if (res.ok && res.data.ok) { location.reload(); } else { App.toast('İşlem başarısız', 'error'); }
        });
    });
    // Status dropdown
    document.querySelectorAll('[data-task-status]').forEach(function (sel) {
        sel.addEventListener('change', async function () {
            var res = await App.post(App.base() + '/tasks/' + sel.dataset.taskStatus + '/status', { status: sel.value });
            if (res.ok && res.data.ok) { location.reload(); } else { App.toast('İşlem başarısız', 'error'); }
        });
    });
    // Note modal
    document.querySelectorAll('[data-note-task]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('noteForm').action = App.base() + '/tasks/' + btn.dataset.noteTask + '/status';
            document.getElementById('noteStatusField').value = 'in_progress';
            App.openModal('noteModal');
        });
    });
    // Energy chips
    document.querySelectorAll('[data-energy] .chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            var wrap = chip.closest('[data-energy]');
            wrap.querySelectorAll('.chip').forEach(function (c) { c.classList.remove('selected'); });
            chip.classList.add('selected');
            wrap.querySelector('input').value = chip.dataset.val;
        });
    });
};
</script>
