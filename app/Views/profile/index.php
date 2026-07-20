<?php /** @var array $user */ /** @var array $profile */ ?>
<div class="page-head">
    <div><h1>Profilim</h1><p class="sub">Hesap ve marka bilgilerini güncelle.</p></div>
</div>

<div class="grid" style="grid-template-columns: 2fr 1fr">
    <div>
        <form method="post" action="<?= url('/profile') ?>" class="card">
            <?= csrf_field() ?>
            <div class="card-head"><h2>Hesap & Marka Bilgileri</h2></div>
            <div class="form-row">
                <div class="form-group"><label>Ad soyad *</label><input type="text" name="name" value="<?= e($user['name']) ?>" required></div>
                <div class="form-group"><label>Hesap / Marka adı</label><input type="text" name="account_name" value="<?= e($profile['account_name'] ?? '') ?>"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Evcil hayvan / karakter</label><input type="text" name="pet_name" value="<?= e($profile['pet_name'] ?? '') ?>"></div>
                <div class="form-group"><label>İçerik kategorisi</label><input type="text" name="content_category" value="<?= e($profile['content_category'] ?? '') ?>"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Instagram</label><input type="text" name="instagram_handle" value="<?= e($profile['instagram_handle'] ?? '') ?>"></div>
                <div class="form-group"><label>TikTok</label><input type="text" name="tiktok_handle" value="<?= e($profile['tiktok_handle'] ?? '') ?>"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>YouTube</label><input type="text" name="youtube_handle" value="<?= e($profile['youtube_handle'] ?? '') ?>"></div>
                <div class="form-group"><label>İçerik dili</label><input type="text" name="content_language" value="<?= e($profile['content_language'] ?? 'Türkçe') ?>"></div>
            </div>
            <div class="grid grid-3">
                <div class="form-group"><label>IG takipçi</label><input type="number" name="followers_instagram" min="0" value="<?= (int)($profile['followers_instagram'] ?? 0) ?>"></div>
                <div class="form-group"><label>TikTok takipçi</label><input type="number" name="followers_tiktok" min="0" value="<?= (int)($profile['followers_tiktok'] ?? 0) ?>"></div>
                <div class="form-group"><label>YouTube abone</label><input type="number" name="followers_youtube" min="0" value="<?= (int)($profile['followers_youtube'] ?? 0) ?>"></div>
            </div>

            <hr class="divider">
            <div class="card-head"><h3>Hedefler ve Plan</h3></div>
            <div class="form-group"><label>Ana hedef</label><input type="text" name="main_goal" value="<?= e($profile['main_goal'] ?? '') ?>"></div>
            <div class="form-group"><label>Hedef kitle</label><textarea name="target_audience" rows="2"><?= e($profile['target_audience'] ?? '') ?></textarea></div>
            <div class="form-row">
                <div class="form-group"><label>Marka tonu</label><input type="text" name="brand_tone" value="<?= e($profile['brand_tone'] ?? '') ?>"></div>
                <div class="form-group"><label>Marka iş birliği hedefi</label><input type="text" name="brand_collab_goal" value="<?= e($profile['brand_collab_goal'] ?? '') ?>"></div>
            </div>
            <div class="grid grid-3">
                <div class="form-group"><label>Haftalık süre (saat)</label><input type="number" name="weekly_hours" min="0" value="<?= (int)($profile['weekly_hours'] ?? 0) ?>"></div>
                <div class="form-group"><label>Haftalık paylaşım hedefi</label><input type="number" name="weekly_post_goal" min="1" value="<?= (int)($profile['weekly_post_goal'] ?? 3) ?>"></div>
                <div class="form-group"><label>Aylık gelir hedefi (TL)</label><input type="number" name="monthly_income_goal" min="0" value="<?= (int)($profile['monthly_income_goal'] ?? 0) ?>"></div>
            </div>
            <div class="form-group checkbox-row">
                <input type="checkbox" name="wants_ugc" id="wants_ugc" value="1" <?= !empty($profile['wants_ugc']) ? 'checked' : '' ?>>
                <label for="wants_ugc" style="margin:0">UGC üretmek istiyorum</label>
            </div>
            <button class="btn btn-primary">Kaydet</button>
        </form>
    </div>

    <div>
        <div class="card">
            <div class="card-head"><h3>Hesap</h3></div>
            <p class="muted mb-0" style="font-size:.9rem">E-posta</p>
            <p><strong><?= e($user['email']) ?></strong></p>
            <p class="muted mb-0" style="font-size:.9rem">Rol</p>
            <p><span class="badge badge-primary"><?= e($user['role'] === 'admin' ? 'Yönetici' : 'Kullanıcı') ?></span></p>
            <p class="muted mb-0" style="font-size:.9rem">Üyelik</p>
            <p><?= format_date($user['created_at']) ?></p>
        </div>

        <form method="post" action="<?= url('/profile/password') ?>" class="card">
            <?= csrf_field() ?>
            <div class="card-head"><h3>Şifre Değiştir</h3></div>
            <div class="form-group"><label>Mevcut şifre</label><input type="password" name="current_password" required autocomplete="current-password"></div>
            <div class="form-group"><label>Yeni şifre</label><input type="password" name="password" required minlength="8" autocomplete="new-password"></div>
            <div class="form-group"><label>Yeni şifre (tekrar)</label><input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></div>
            <button class="btn btn-ghost">Şifreyi Güncelle</button>
        </form>
    </div>
</div>
