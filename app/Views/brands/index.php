<?php /** @var array $brands */ /** @var array $statuses */ /** @var array $counts */ /** @var string $filter */
$badge = ['research'=>'','suitable'=>'badge-info','to_contact'=>'badge-info','dm_sent'=>'badge-warn','email_sent'=>'badge-warn','awaiting'=>'badge-warn','negotiating'=>'badge-primary','offer_sent'=>'badge-primary','deal'=>'badge-success','rejected'=>'badge-danger','not_suitable'=>'badge-danger'];
?>
<div class="page-head">
    <div><h1>Marka Araştırması</h1><p class="sub">Uygun markaları keşfet, iletişim durumunu takip et.</p></div>
    <button class="btn btn-primary" data-modal-open="brandModal">➕ Marka ekle</button>
</div>

<div class="card">
    <div class="chip-row">
        <a href="<?= url('/brands') ?>" class="chip <?= $filter===''?'selected':'' ?>">Tümü</a>
        <?php foreach ($statuses as $k => $lbl): if ($counts[$k] > 0): ?>
            <a href="<?= url('/brands?status=' . $k) ?>" class="chip <?= $filter===$k?'selected':'' ?>"><?= e($lbl) ?> (<?= $counts[$k] ?>)</a>
        <?php endif; endforeach; ?>
    </div>
</div>

<?php if (empty($brands)): ?>
    <div class="card"><div class="empty-state"><span class="emoji">🏢</span>Henüz marka eklemedin. Nişine uygun markaları araştırıp ekle.</div></div>
<?php else: ?>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Marka</th><th>Sektör</th><th>Uyum</th><th>Durum</th><th>Takip</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($brands as $b): ?>
                    <tr>
                        <td><strong><?= e($b['name']) ?></strong><?php if ($b['instagram']): ?><br><small><?= e($b['instagram']) ?></small><?php endif; ?></td>
                        <td><?= e($b['sector'] ?? '—') ?></td>
                        <td><?= $b['fit_score'] ? str_repeat('★', (int)$b['fit_score']) : '—' ?></td>
                        <td><span class="badge <?= $badge[$b['status']] ?? '' ?>"><?= e($statuses[$b['status']] ?? $b['status']) ?></span></td>
                        <td><?php if ($b['followup_date']): ?><span class="badge <?= $b['followup_date']<=date('Y-m-d')?'badge-danger':'badge-warn' ?>"><?= format_date($b['followup_date']) ?></span><?php else: ?>—<?php endif; ?></td>
                        <td><a href="<?= url('/brands/' . (int)$b['id']) ?>" class="btn btn-ghost btn-sm">Aç</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<div class="modal-backdrop" id="brandModal">
    <div class="modal lg">
        <div class="modal-head"><h3>Yeni Marka</h3><button class="icon-btn" data-modal-close>✕</button></div>
        <form method="post" action="<?= url('/brands') ?>">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group"><label>Marka adı *</label><input type="text" name="name" required></div>
                    <div class="form-group"><label>Sektör</label><input type="text" name="sector"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Web sitesi</label><input type="text" name="website"></div>
                    <div class="form-group"><label>Instagram</label><input type="text" name="instagram" placeholder="@marka"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>İletişim e-postası</label><input type="email" name="email"></div>
                    <div class="form-group"><label>İletişim kişisi</label><input type="text" name="contact_person"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Marka uyumu (1-5)</label><input type="number" name="fit_score" min="1" max="5"></div>
                    <div class="form-group"><label>Durum</label><select name="status"><?php foreach ($statuses as $k=>$lbl): ?><option value="<?= $k ?>"><?= e($lbl) ?></option><?php endforeach; ?></select></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Son görüşme</label><input type="date" name="last_contact"></div>
                    <div class="form-group"><label>Takip tarihi</label><input type="date" name="followup_date"></div>
                </div>
                <div class="form-group"><label>Notlar</label><textarea name="notes" rows="2"></textarea></div>
            </div>
            <div class="modal-foot"><button type="button" class="btn btn-ghost" data-modal-close>İptal</button><button class="btn btn-primary">Ekle</button></div>
        </form>
    </div>
</div>
