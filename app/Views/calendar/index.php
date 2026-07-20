<?php
/** @var string $month */ /** @var string $gridStart */ /** @var array $byDate */
/** @var array $statuses */ /** @var array|null $prefill */ /** @var array $pillars */
$monthTs = strtotime($month . '-01');
$months = ['','Ocak','Şubat','Mart','Nisan','Mayıs','Haziran','Temmuz','Ağustos','Eylül','Ekim','Kasım','Aralık'];
$prevMonth = date('Y-m', strtotime($month . '-01 -1 month'));
$nextMonth = date('Y-m', strtotime($month . '-01 +1 month'));
$dow = ['Pzt','Sal','Çar','Per','Cum','Cmt','Paz'];
$today = date('Y-m-d');
$statusColors = ['idea'=>'#9aa0ad','planned'=>'#0984e3','script_ready'=>'#6c5ce7','to_shoot'=>'#e17055','shot'=>'#00cec9','editing'=>'#fdcb6e','review'=>'#a29bfe','ready'=>'#00b894','published'=>'#0a7a5a','cancelled'=>'#e74c3c'];
?>
<div class="page-head">
    <div><h1>İçerik Takvimi</h1><p class="sub">İçeriklerini planla. Sürükleyerek tarihini değiştirebilirsin.</p></div>
    <div class="flex gap-8">
        <a href="<?= url('/kanban') ?>" class="btn btn-ghost">📋 Kanban</a>
        <button class="btn btn-primary" data-modal-open="calModal" id="addCalBtn">➕ İçerik ekle</button>
    </div>
</div>

<div class="card">
    <div class="flex-between" style="margin-bottom:14px">
        <a href="<?= url('/calendar?month=' . $prevMonth) ?>" class="btn btn-ghost btn-sm">← Önceki</a>
        <h3 style="margin:0"><?= $months[(int)date('n', $monthTs)] ?> <?= date('Y', $monthTs) ?></h3>
        <a href="<?= url('/calendar?month=' . $nextMonth) ?>" class="btn btn-ghost btn-sm">Sonraki →</a>
    </div>
    <div class="calendar">
        <?php foreach ($dow as $d): ?><div class="cal-dow"><?= $d ?></div><?php endforeach; ?>
        <?php
        $cur = strtotime($gridStart);
        for ($i = 0; $i < 42; $i++):
            $date = date('Y-m-d', $cur);
            $inMonth = date('Y-m', $cur) === $month;
            $isToday = $date === $today;
        ?>
            <div class="cal-cell <?= $inMonth?'':'other' ?> <?= $isToday?'today':'' ?>" data-date="<?= $date ?>"
                 ondragover="event.preventDefault(); this.style.background='var(--primary-soft)'"
                 ondragleave="this.style.background=''"
                 ondrop="App.calDrop(event, '<?= $date ?>')">
                <div class="cal-date"><?= (int)date('j', $cur) ?></div>
                <?php foreach ($byDate[$date] ?? [] as $ev): ?>
                    <div class="cal-event" draggable="true"
                         style="background: <?= $statusColors[$ev['status']] ?? '#6c5ce7' ?>22; color: <?= $statusColors[$ev['status']] ?? '#6c5ce7' ?>; border-left:3px solid <?= $statusColors[$ev['status']] ?? '#6c5ce7' ?>"
                         ondragstart="App.calDrag(event, <?= (int)$ev['id'] ?>)"
                         data-event='<?= e(json_encode($ev, JSON_UNESCAPED_UNICODE)) ?>'
                         onclick="App.editCal(this)">
                        <?= e(str_limit($ev['title'], 22)) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php $cur = strtotime('+1 day', $cur); endfor; ?>
    </div>
</div>

<div class="card">
    <div class="chip-row">
        <?php foreach ($statuses as $k => $lbl): ?>
            <span class="chip" style="cursor:default; border-left:3px solid <?= $statusColors[$k] ?? '#6c5ce7' ?>"><?= e($lbl) ?></span>
        <?php endforeach; ?>
    </div>
</div>

<!-- Ekle/Düzenle modalı -->
<div class="modal-backdrop" id="calModal">
    <div class="modal lg">
        <div class="modal-head"><h3 id="calModalTitle">İçerik Ekle</h3><button class="icon-btn" data-modal-close>✕</button></div>
        <form method="post" id="calForm" action="<?= url('/calendar') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="script_id" id="cal_script_id" value="<?= $prefill['script_id'] ?? '' ?>">
            <div class="modal-body">
                <div class="form-group"><label>Başlık *</label><input type="text" name="title" id="cal_title" required value="<?= e($prefill['title'] ?? '') ?>"></div>
                <div class="form-row">
                    <div class="form-group"><label>Platform</label>
                        <select name="platform" id="cal_platform"><option value="">—</option>
                            <?php foreach (\App\Helpers\RobotTools::platforms() as $p): ?><option <?= (($prefill['platform']??'')===$p)?'selected':'' ?>><?= e($p) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Durum</label>
                        <select name="status" id="cal_status"><?php foreach ($statuses as $k=>$lbl): ?><option value="<?= $k ?>" <?= $k==='planned'?'selected':'' ?>><?= e($lbl) ?></option><?php endforeach; ?></select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Sütun</label>
                        <select name="pillar_id" id="cal_pillar"><option value="">—</option>
                            <?php foreach ($pillars as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Format</label><input type="text" name="format" id="cal_format" placeholder="Reels, Carousel..."></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Yayın tarihi</label><input type="date" name="publish_date" id="cal_date" value="<?= date('Y-m-d') ?>"></div>
                    <div class="form-group"><label>Yayın saati</label><input type="time" name="publish_time" id="cal_time"></div>
                </div>
                <div class="form-group"><label>Amaç</label><input type="text" name="goal" id="cal_goal" value="<?= e($prefill['goal'] ?? '') ?>"></div>
                <div class="form-group"><label>Caption</label><textarea name="caption" id="cal_caption" rows="2"></textarea></div>
                <div class="form-row">
                    <div class="form-group"><label>CTA</label><input type="text" name="cta" id="cal_cta"></div>
                    <div class="form-group"><label>Çekim notu</label><input type="text" name="shoot_note" id="cal_shoot"></div>
                </div>
                <div class="form-group"><label>Yayın URL'si</label><input type="url" name="published_url" id="cal_url" placeholder="Yayınlandıysa link"></div>
                <div class="form-group checkbox-row"><input type="checkbox" name="is_collab" id="cal_collab" value="1"><label for="cal_collab" style="margin:0">Marka iş birliği</label></div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-danger" id="calDeleteBtn" style="display:none; margin-right:auto">Sil</button>
                <button type="button" class="btn btn-ghost" data-modal-close>İptal</button>
                <button class="btn btn-primary">Kaydet</button>
            </div>
        </form>
    </div>
</div>

<script>
window.App = window.App || {};
window.App.calDrag = function (e, id) { e.dataTransfer.setData('id', id); };
window.App.calDrop = async function (e, date) {
    e.preventDefault();
    var cell = e.currentTarget; cell.style.background = '';
    var id = e.dataTransfer.getData('id');
    if (!id) return;
    var res = await App.post(App.base() + '/calendar/' + id + '/update', { _only: 'date', publish_date: date });
    if (res.ok && res.data.ok) location.reload(); else App.toast('Taşınamadı', 'error');
};
window.App.editCal = function (el) {
    var ev = JSON.parse(el.dataset.event);
    document.getElementById('calModalTitle').textContent = 'İçerik Düzenle';
    document.getElementById('calForm').action = App.base() + '/calendar/' + ev.id + '/update';
    document.getElementById('cal_title').value = ev.title || '';
    document.getElementById('cal_platform').value = ev.platform || '';
    document.getElementById('cal_status').value = ev.status || 'planned';
    document.getElementById('cal_pillar').value = ev.pillar_id || '';
    document.getElementById('cal_format').value = ev.format || '';
    document.getElementById('cal_date').value = ev.publish_date || '';
    document.getElementById('cal_time').value = ev.publish_time || '';
    document.getElementById('cal_goal').value = ev.goal || '';
    document.getElementById('cal_caption').value = ev.caption || '';
    document.getElementById('cal_cta').value = ev.cta || '';
    document.getElementById('cal_shoot').value = ev.shoot_note || '';
    document.getElementById('cal_url').value = ev.published_url || '';
    document.getElementById('cal_collab').checked = ev.is_collab == 1;
    var del = document.getElementById('calDeleteBtn');
    del.style.display = 'inline-flex';
    del.onclick = function () { if (confirm('Silinsin mi?')) App.post(App.base() + '/calendar/' + ev.id + '/delete', {}).then(function(){ location.reload(); }); };
    App.openModal('calModal');
};
window.App.pageInit = function () {
    document.getElementById('addCalBtn').addEventListener('click', function () {
        document.getElementById('calModalTitle').textContent = 'İçerik Ekle';
        document.getElementById('calForm').action = App.base() + '/calendar';
        document.getElementById('calForm').reset();
        document.getElementById('calDeleteBtn').style.display = 'none';
    });
    <?php if ($prefill): ?>App.openModal('calModal');<?php endif; ?>
};
</script>
