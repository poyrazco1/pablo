<?php /** @var array $scripts */ /** @var array $dupes */ /** @var array $filters */ ?>
<div class="page-head">
    <div><h1>İçerik Kütüphanesi</h1><p class="sub">Tüm üretilmiş içeriklerini ara ve filtrele.</p></div>
    <a href="<?= url('/robot') ?>" class="btn btn-primary">🤖 Yeni üret</a>
</div>

<?php if (!empty($dupes)): ?>
    <div class="alert alert-warn">
        <strong>Benzer içerik uyarısı:</strong> Aynı başlıkla birden fazla kayıt var —
        <?= e(implode(', ', array_map(fn($d) => $d['title'] . ' (' . $d['c'] . ')', array_slice($dupes, 0, 3)))) ?>.
        Gereksiz tekrarları temizlemeyi düşün.
    </div>
<?php endif; ?>

<form method="get" action="<?= url('/library') ?>" class="card">
    <div class="grid" style="grid-template-columns: 2fr 1fr 1fr auto; gap:10px; align-items:end">
        <div class="form-group mb-0"><label>Ara</label><input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Başlık..."></div>
        <div class="form-group mb-0"><label>Platform</label>
            <select name="platform"><option value="">Tümü</option>
                <?php foreach (\App\Helpers\RobotTools::platforms() as $p): ?><option value="<?= e($p) ?>" <?= $filters['platform']===$p?'selected':'' ?>><?= e($p) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="form-group mb-0"><label>Durum</label>
            <select name="status"><option value="">Tümü</option>
                <?php foreach (['draft'=>'Taslak','published'=>'Yayınlandı'] as $k=>$v): ?><option value="<?= $k ?>" <?= $filters['status']===$k?'selected':'' ?>><?= $v ?></option><?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-primary">Filtrele</button>
    </div>
</form>

<?php if (empty($scripts)): ?>
    <div class="card"><div class="empty-state"><span class="emoji">📁</span>Filtreye uygun içerik bulunamadı.</div></div>
<?php else: ?>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Başlık</th><th>Araç</th><th>Platform</th><th>Durum</th><th>Tarih</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($scripts as $s): ?>
                    <tr>
                        <td><?= e(str_limit($s['title'], 40)) ?> <?php if ((int)$s['is_fallback']): ?><span class="badge badge-warn">Şablon</span><?php endif; ?></td>
                        <td><?= e($s['tool']) ?></td>
                        <td><?= e($s['platform'] ?? '—') ?></td>
                        <td><span class="badge badge-<?= $s['status']==='published'?'success':'info' ?>"><?= e($s['status']) ?></span></td>
                        <td><?= format_date($s['created_at']) ?></td>
                        <td><a href="<?= url('/content/script/' . (int)$s['id']) ?>" class="btn btn-ghost btn-sm">Aç</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
