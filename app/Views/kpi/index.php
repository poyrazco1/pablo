<?php
/** @var array $contents */ /** @var array $metricsByContent */ /** @var array $analytics */
/** @var int $editContentId */ /** @var array|null $editMetrics */
$a = $analytics;
?>
<div class="page-head">
    <div><h1>KPI Takibi</h1><p class="sub">Yayınladığın içeriklerin sonuçlarını gir. Başarı, içeriğin amacına göre değerlendirilir.</p></div>
</div>

<?php if ($a['total'] > 0): ?>
<div class="grid grid-4">
    <div class="stat"><span class="stat-icon">📊</span><span class="stat-value"><?= (int)$a['total'] ?></span><span class="stat-label">Ölçülen içerik</span></div>
    <div class="stat"><span class="stat-icon">👁</span><span class="stat-value"><?= number_format($a['last30']['views'],0,',','.') ?></span><span class="stat-label">Son 30 gün izlenme</span>
        <span class="stat-change <?= $a['change']>=0?'up':'down' ?>"><?= $a['change']>=0?'▲':'▼' ?> %<?= abs($a['change']) ?> (önceki 30 güne göre)</span></div>
    <div class="stat"><span class="stat-icon">🔖</span><span class="stat-value"><?= number_format($a['last30']['saves'],0,',','.') ?></span><span class="stat-label">Son 30 gün kaydetme</span></div>
    <div class="stat"><span class="stat-icon">➕</span><span class="stat-value"><?= number_format($a['last30']['new_followers'],0,',','.') ?></span><span class="stat-label">Son 30 gün yeni takipçi</span></div>
</div>
<?php endif; ?>

<div class="grid" style="grid-template-columns: 1.4fr 1fr">
    <div class="card">
        <div class="card-head"><h2>Yayınlanan içerikler</h2></div>
        <?php if (empty($contents)): ?>
            <div class="empty-state"><span class="emoji">📈</span>Henüz "Yayınlandı" durumunda içerik yok. Takvimde bir içeriği yayınlandı olarak işaretle, sonra sonuçlarını buraya gir.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>İçerik</th><th>Amaç metriği</th><th>Etkileşim</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($contents as $c): $wm = $metricsByContent[$c['id']] ?? null; ?>
                            <tr>
                                <td><strong><?= e(str_limit($c['title'],28)) ?></strong><br><small><?= e($c['platform'] ?? '') ?> · <?= e($c['goal'] ?? 'Amaç yok') ?></small></td>
                                <td><?php if ($wm): ?><strong>%<?= $wm['primary']['value'] ?></strong><br><small><?= e($wm['primary']['label']) ?></small><?php else: ?><span class="badge badge-warn">Girilmedi</span><?php endif; ?></td>
                                <td><?php if ($wm): ?>%<?= $wm['rates']['engagement_rate'] ?><?php else: ?>—<?php endif; ?></td>
                                <td><a href="<?= url('/kpi?content=' . (int)$c['id']) ?>#kpiForm" class="btn btn-ghost btn-sm"><?= $wm ? 'Güncelle' : 'Gir' ?></a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div>
        <?php if (!empty($a['best'])): ?>
        <div class="card">
            <div class="card-head"><h3>🏆 En iyi içerikler</h3></div>
            <?php foreach ($a['best'] as $r): ?>
                <div class="flex-between" style="padding:6px 0"><span><?= e(str_limit($r['title'],24)) ?></span><span class="badge badge-success">%<?= $r['rates']['engagement_rate'] ?></span></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php if (!empty($a['pillarStats'])): ?>
        <div class="card">
            <div class="card-head"><h3>🧱 En iyi içerik sütunları</h3></div>
            <?php foreach (array_slice($a['pillarStats'],0,5) as $p): ?>
                <div style="margin-bottom:8px">
                    <div class="flex-between" style="font-size:.85rem"><span><?= e($p['name']) ?></span><strong>%<?= $p['avg'] ?></strong></div>
                    <div class="progress"><div class="progress-bar" style="width: <?= min(100,$p['avg']*5) ?>%"></div></div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Metrik giriş formu -->
<div class="card" id="kpiForm">
    <div class="card-head"><h2>Sonuç gir</h2></div>
    <?php if ($editContentId): ?>
        <form method="post" action="<?= url('/kpi') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="content_id" value="<?= (int)$editContentId ?>">
            <p class="muted">Yalnızca beğeniyi değil; içeriğin amacına uygun metrikleri de gir. Sistem oranları senin için hesaplar.</p>
            <div class="grid grid-4">
                <div class="form-group"><label>İzlenme</label><input type="number" name="views" min="0" value="<?= (int)($editMetrics['views'] ?? 0) ?>"></div>
                <div class="form-group"><label>Erişim</label><input type="number" name="reach" min="0" value="<?= (int)($editMetrics['reach'] ?? 0) ?>"></div>
                <div class="form-group"><label>Beğeni</label><input type="number" name="likes" min="0" value="<?= (int)($editMetrics['likes'] ?? 0) ?>"></div>
                <div class="form-group"><label>Yorum</label><input type="number" name="comments" min="0" value="<?= (int)($editMetrics['comments'] ?? 0) ?>"></div>
                <div class="form-group"><label>Kaydetme</label><input type="number" name="saves" min="0" value="<?= (int)($editMetrics['saves'] ?? 0) ?>"></div>
                <div class="form-group"><label>Paylaşım</label><input type="number" name="shares" min="0" value="<?= (int)($editMetrics['shares'] ?? 0) ?>"></div>
                <div class="form-group"><label>Profil ziyareti</label><input type="number" name="profile_visits" min="0" value="<?= (int)($editMetrics['profile_visits'] ?? 0) ?>"></div>
                <div class="form-group"><label>Yeni takipçi</label><input type="number" name="new_followers" min="0" value="<?= (int)($editMetrics['new_followers'] ?? 0) ?>"></div>
                <div class="form-group"><label>Link tıklaması</label><input type="number" name="link_clicks" min="0" value="<?= (int)($editMetrics['link_clicks'] ?? 0) ?>"></div>
                <div class="form-group"><label>Ort. izlenme (sn)</label><input type="number" step="0.1" name="avg_watch_seconds" min="0" value="<?= (float)($editMetrics['avg_watch_seconds'] ?? 0) ?>"></div>
                <div class="form-group"><label>Tamamlanma (%)</label><input type="number" step="0.1" name="completion_rate" min="0" max="100" value="<?= (float)($editMetrics['completion_rate'] ?? 0) ?>"></div>
                <div class="form-group"><label>Yayın anı takipçi</label><input type="number" name="followers_at_post" min="0" value="<?= (int)($editMetrics['followers_at_post'] ?? 0) ?>"></div>
            </div>
            <button class="btn btn-primary">Kaydet</button>
        </form>
    <?php else: ?>
        <p class="muted mb-0">Yukarıdaki listeden bir içeriğe "Gir" diyerek sonuçlarını girebilirsin.</p>
    <?php endif; ?>
</div>
