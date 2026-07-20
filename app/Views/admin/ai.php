<?php /** @var bool $enabled */ /** @var string $default */ /** @var array $providers */ ?>
<div class="page-head"><div><h1>Yapay Zekâ Ayarları</h1><p class="sub">Sağlayıcı ve model seçimi. API anahtarları yalnızca <code>config.php</code> üzerinden yönetilir.</p></div></div>
<?= \App\Core\View::renderPartial('admin/_nav', ['adminActive' => 'ai']) ?>

<div class="alert alert-info">
    <strong>Güvenlik:</strong> API anahtarları hiçbir zaman tarayıcıya gönderilmez ve bu ekranda gösterilmez.
    Anahtarları sunucudaki <code>config.php</code> dosyasından girin.
</div>

<form method="post" action="<?= url('/admin/ai') ?>" class="card" style="max-width:640px">
    <?= csrf_field() ?>
    <div class="form-group checkbox-row"><input type="checkbox" name="ai_enabled" id="ai_enabled" value="1" <?= $enabled?'checked':'' ?>><label for="ai_enabled" style="margin:0">Yapay zekâ üretimi aktif (kapalıysa şablon tabanlı üretim kullanılır)</label></div>
    <div class="form-group">
        <label>Varsayılan sağlayıcı</label>
        <select name="default_provider">
            <?php foreach (['openai'=>'OpenAI','anthropic'=>'Anthropic','gemini'=>'Gemini','custom'=>'Özel (OpenAI uyumlu)'] as $k=>$v): ?>
                <option value="<?= $k ?>" <?= $default===$k?'selected':'' ?>><?= $v ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="btn btn-primary">Kaydet</button>
</form>

<div class="card">
    <div class="card-head"><h3>Sağlayıcı durumu</h3></div>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Sağlayıcı</th><th>Model</th><th>API anahtarı</th><th>Base URL</th></tr></thead>
            <tbody>
                <?php foreach ($providers as $name => $p): ?>
                    <tr>
                        <td><?= e($name) ?> <?= $name===$default?'<span class="badge badge-primary">varsayılan</span>':'' ?></td>
                        <td><?= e($p['model']) ?></td>
                        <td><?php if ($p['has_key']): ?><span class="badge badge-success">Tanımlı ✓</span><?php else: ?><span class="badge badge-warn">Yok</span><?php endif; ?></td>
                        <td><small><?= e($p['base_url']) ?></small></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
