<?php
/** @var string $toolKey */ /** @var array $tool */ /** @var array $status */ /** @var string $pillarSuggestion */
?>
<div class="page-head">
    <div>
        <div class="muted" style="font-size:.82rem"><a href="<?= url('/robot') ?>">İçerik Robotu</a></div>
        <h1><?= $tool['icon'] ?> <?= e($tool['name']) ?></h1>
        <p class="sub"><?= e($tool['desc']) ?></p>
    </div>
</div>

<?php if (!$status['configured']): ?>
    <div class="alert alert-warn" style="font-size:.88rem">Şablon tabanlı mod: çıktı gerçek yapay zekâ değil, hazır şablonlardan üretilir.</div>
<?php endif; ?>

<div class="grid" style="grid-template-columns: 360px 1fr">
    <div>
        <form id="robotForm" class="card">
            <?= csrf_field() ?>
            <input type="hidden" name="tool" value="<?= e($toolKey) ?>">
            <?php foreach ($tool['fields'] as $f):
                [$key, $label, $type] = $f;
                $options = $f[3] ?? [];
                $placeholder = $f[4] ?? '';
                $prefill = ($key === 'pillars') ? $pillarSuggestion : '';
            ?>
                <div class="form-group">
                    <label><?= e($label) ?></label>
                    <?php if ($type === 'select'): ?>
                        <select name="<?= e($key) ?>">
                            <?php foreach ($options as $opt): ?><option value="<?= e($opt) ?>"><?= e($opt) ?></option><?php endforeach; ?>
                        </select>
                    <?php elseif ($type === 'textarea'): ?>
                        <textarea name="<?= e($key) ?>" rows="3" placeholder="<?= e($placeholder) ?>"></textarea>
                    <?php else: ?>
                        <input type="<?= $type==='number'?'number':'text' ?>" name="<?= e($key) ?>" placeholder="<?= e($placeholder) ?>" value="<?= e($prefill) ?>">
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <div class="form-group checkbox-row"><input type="checkbox" name="is_collab" id="is_collab" value="1"><label for="is_collab" style="margin:0">Marka iş birliği içeriği</label></div>
            <div class="form-group checkbox-row"><input type="checkbox" name="health_claim" id="health_claim" value="1"><label for="health_claim" style="margin:0">Sağlık/bakım iddiası içerebilir</label></div>
            <button type="submit" class="btn btn-primary btn-block" id="genBtn">✨ Üret</button>
        </form>
    </div>

    <div>
        <div class="card" id="outputCard" style="min-height:200px">
            <div class="empty-state" id="outputEmpty"><span class="emoji">🪄</span>Sol taraftan bilgileri gir ve "Üret" butonuna bas.</div>
            <div id="outputArea" style="display:none">
                <div class="flex-between" style="margin-bottom:12px; flex-wrap:wrap; gap:8px">
                    <span id="outputBadge"></span>
                    <div class="flex gap-8" style="flex-wrap:wrap">
                        <button class="btn btn-ghost btn-sm" id="copyBtn">📋 Kopyala</button>
                        <button class="btn btn-ghost btn-sm" id="varyBtn">🔀 Yeni varyasyon</button>
                        <button class="btn btn-primary btn-sm" id="saveBtn">💾 Kaydet</button>
                    </div>
                </div>
                <div id="outputNote"></div>
                <div id="outputHtml"></div>
                <div id="savedActions" style="display:none; margin-top:14px; padding-top:14px; border-top:1px solid var(--border)">
                    <span class="badge badge-success">✓ Senaryolarıma kaydedildi</span>
                    <a href="<?= url('/scripts') ?>" class="btn btn-ghost btn-sm">Senaryolarım</a>
                    <a href="#" id="toCalendarLink" class="btn btn-ghost btn-sm">🗓️ Takvime ekle</a>
                </div>
            </div>
        </div>
    </div>
</div>

<textarea id="rawText" style="display:none"></textarea>

<script>
window.App = window.App || {};
window.App.pageInit = function () {
    var form = document.getElementById('robotForm');
    var genBtn = document.getElementById('genBtn');
    var outEmpty = document.getElementById('outputEmpty');
    var outArea = document.getElementById('outputArea');
    var lastOutputJson = '', lastText = '', lastTitle = '';

    async function generate() {
        genBtn.disabled = true; genBtn.innerHTML = '<span class="spinner"></span> Üretiliyor...';
        document.getElementById('savedActions').style.display = 'none';
        var data = {};
        new FormData(form).forEach(function (v, k) { data[k] = v; });
        var res = await App.post(App.base() + '/robot/generate', data);
        genBtn.disabled = false; genBtn.innerHTML = '✨ Üret';
        if (!res.ok || !res.data.ok) { App.toast('Üretim başarısız: ' + (res.data.error || ''), 'error'); return; }
        var d = res.data;
        lastOutputJson = d.output_json; lastText = d.text; lastTitle = d.title;
        outEmpty.style.display = 'none'; outArea.style.display = 'block';
        document.getElementById('outputHtml').innerHTML = d.html;
        document.getElementById('outputBadge').innerHTML = d.is_fallback
            ? '<span class="badge badge-warn">Şablon tabanlı</span>'
            : '<span class="badge badge-success">Yapay zekâ · ' + (d.provider || '') + '</span>';
        document.getElementById('outputNote').innerHTML = d.note
            ? '<div class="alert alert-info" style="font-size:.85rem">' + d.note + '</div>' : '';
        window.scrollTo({ top: document.getElementById('outputCard').offsetTop - 20, behavior: 'smooth' });
    }

    form.addEventListener('submit', function (e) { e.preventDefault(); generate(); });
    document.getElementById('varyBtn').addEventListener('click', generate);
    document.getElementById('copyBtn').addEventListener('click', function () { App.copy(lastText, this); });

    document.getElementById('saveBtn').addEventListener('click', async function () {
        var res = await App.post(App.base() + '/content/script/save', {
            tool: form.tool.value, title: lastTitle,
            output_json: lastOutputJson, output_text: lastText,
            platform: (form.platform ? form.platform.value : ''),
            goal: (form.content_goal ? form.content_goal.value : '')
        });
        if (res.ok && res.data.ok) {
            document.getElementById('savedActions').style.display = 'block';
            document.getElementById('toCalendarLink').href = App.base() + '/calendar?from_script=' + res.data.id;
            App.toast('Kaydedildi (+puan)', 'success');
        } else { App.toast('Kaydedilemedi', 'error'); }
    });
};
</script>
