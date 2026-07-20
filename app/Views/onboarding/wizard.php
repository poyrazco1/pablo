<?php /** @var array $user */ /** @var array $profile */ ?>
<div class="onb-shell">
<style>
.onb-shell { min-height: 100vh; background: var(--bg); padding: 24px 16px; }
.onb-card { max-width: 620px; margin: 0 auto; background: var(--surface); border-radius: var(--radius); box-shadow: var(--shadow-lg); overflow: hidden; }
.onb-head { padding: 24px 26px 0; }
.onb-progress { height: 8px; background: var(--surface-2); border-radius: 20px; margin: 16px 0 4px; overflow: hidden; }
.onb-progress span { display: block; height: 100%; background: var(--primary); width: 12.5%; transition: width .3s; }
.onb-step { display: none; padding: 10px 26px 26px; }
.onb-step.active { display: block; }
.onb-step h2 { margin-top: 8px; }
.onb-foot { display: flex; justify-content: space-between; padding: 18px 26px; border-top: 1px solid var(--border); }
.onb-emoji { font-size: 2rem; }
.opt-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 6px; }
.opt { border: 1px solid var(--border); border-radius: 10px; padding: 12px; cursor: pointer; text-align: center; font-weight: 600; font-size: .9rem; }
.opt input { display: none; }
.opt.sel { border-color: var(--primary); background: var(--primary-soft); color: var(--primary); }
</style>

<div class="onb-card">
    <div class="onb-head">
        <div class="onb-emoji">🐾</div>
        <div class="muted" style="font-size:.85rem">Başlangıç Sihirbazı · <span id="stepLabel">1</span>/8</div>
        <div class="onb-progress"><span id="onbBar"></span></div>
    </div>

    <form method="post" action="<?= url('/onboarding') ?>" id="onbForm">
        <?= csrf_field() ?>

        <!-- Adım 1: Hesabı tanıma -->
        <div class="onb-step active" data-step="1">
            <h2>Hesabını tanıyalım</h2>
            <p class="muted">Seni ve hesabını daha iyi anlamak için birkaç bilgi.</p>
            <div class="form-group">
                <label>Hesap / Marka adı</label>
                <input type="text" name="account_name" value="<?= e($profile['account_name'] ?? '') ?>" placeholder="Örn: Pati Günlüğü" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Evcil hayvan / karakter adı</label>
                    <input type="text" name="pet_name" value="<?= e($profile['pet_name'] ?? '') ?>" placeholder="Örn: Boncuk">
                </div>
                <div class="form-group">
                    <label>İçerik kategorisi</label>
                    <input type="text" name="content_category" value="<?= e($profile['content_category'] ?? '') ?>" placeholder="Örn: Kedi / Evcil Hayvan" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Instagram</label><input type="text" name="instagram_handle" placeholder="@kullaniciadi"></div>
                <div class="form-group"><label>TikTok</label><input type="text" name="tiktok_handle" placeholder="@kullaniciadi"></div>
            </div>
            <div class="form-group"><label>YouTube</label><input type="text" name="youtube_handle" placeholder="@kanal"></div>
        </div>

        <!-- Adım 2: Mevcut durum -->
        <div class="onb-step" data-step="2">
            <h2>Şu anki durumun</h2>
            <p class="muted">Mevcut takipçi sayıların (yoksa 0 bırak).</p>
            <div class="form-row">
                <div class="form-group"><label>Instagram takipçi</label><input type="number" name="followers_instagram" min="0" value="0"></div>
                <div class="form-group"><label>TikTok takipçi</label><input type="number" name="followers_tiktok" min="0" value="0"></div>
            </div>
            <div class="form-group"><label>YouTube abone</label><input type="number" name="followers_youtube" min="0" value="0"></div>
            <div class="form-group">
                <label>Deneyim seviyen</label>
                <div class="opt-grid" data-optgroup="experience_level">
                    <label class="opt sel"><input type="radio" name="experience_level" value="yeni" checked>Yeni başlıyorum</label>
                    <label class="opt"><input type="radio" name="experience_level" value="orta">Biraz denedim</label>
                    <label class="opt"><input type="radio" name="experience_level" value="deneyimli">Deneyimliyim</label>
                    <label class="opt"><input type="radio" name="experience_level" value="ara">Ara vermiştim</label>
                </div>
            </div>
            <div class="form-group">
                <label>Düzenli paylaşım yapıyor musun?</label>
                <div class="opt-grid" data-optgroup="posting_regularity">
                    <label class="opt sel"><input type="radio" name="posting_regularity" value="hayir" checked>Hayır / düzensiz</label>
                    <label class="opt"><input type="radio" name="posting_regularity" value="evet">Evet, düzenli</label>
                </div>
            </div>
        </div>

        <!-- Adım 3: Hedef belirleme -->
        <div class="onb-step" data-step="3">
            <h2>Ana hedefin ne?</h2>
            <p class="muted">Seni en çok motive eden hedefi seç.</p>
            <div class="form-group">
                <div class="opt-grid" data-optgroup="main_goal">
                    <label class="opt sel"><input type="radio" name="main_goal" value="Takipçi büyütmek" checked>Takipçi büyütmek</label>
                    <label class="opt"><input type="radio" name="main_goal" value="Gelir elde etmek">Gelir elde etmek</label>
                    <label class="opt"><input type="radio" name="main_goal" value="UGC üreticisi olmak">UGC üreticisi olmak</label>
                    <label class="opt"><input type="radio" name="main_goal" value="Marka iş birlikleri">Marka iş birlikleri</label>
                </div>
            </div>
            <div class="form-group">
                <label>Aylık gelir hedefin (TL, opsiyonel)</label>
                <input type="number" name="monthly_income_goal" min="0" value="0" placeholder="Örn: 5000">
            </div>
            <div class="form-group">
                <label>Marka iş birliği hedefin</label>
                <input type="text" name="brand_collab_goal" placeholder="Örn: 3 ayda ilk ücretli iş birliği">
            </div>
        </div>

        <!-- Adım 4: Hedef kitle -->
        <div class="onb-step" data-step="4">
            <h2>Hedef kitlen kim?</h2>
            <p class="muted">İçeriklerini kimin için üretiyorsun? Net tanımla.</p>
            <div class="form-group">
                <textarea name="target_audience" rows="4" placeholder="Örn: 20-35 yaş, kedi sahibi, gün içinde kısa eğlence molası arayan çalışanlar"></textarea>
                <div class="form-hint">Ne kadar net olursa içerik fikirlerin o kadar isabetli olur.</div>
            </div>
        </div>

        <!-- Adım 5: İçerik tarzı -->
        <div class="onb-step" data-step="5">
            <h2>İçerik tarzın ve tonun</h2>
            <div class="form-group">
                <label>Marka tonu</label>
                <div class="opt-grid" data-optgroup="brand_tone">
                    <label class="opt sel"><input type="radio" name="brand_tone" value="Samimi ve eğlenceli" checked>Samimi & eğlenceli</label>
                    <label class="opt"><input type="radio" name="brand_tone" value="Bilgilendirici">Bilgilendirici</label>
                    <label class="opt"><input type="radio" name="brand_tone" value="Duygusal / hikâye odaklı">Duygusal / hikâye</label>
                    <label class="opt"><input type="radio" name="brand_tone" value="Enerjik / trend odaklı">Enerjik / trend</label>
                </div>
            </div>
            <div class="form-group">
                <label>İçerik dili</label>
                <input type="text" name="content_language" value="Türkçe">
            </div>
        </div>

        <!-- Adım 6: Haftalık zaman planı -->
        <div class="onb-step" data-step="6">
            <h2>Haftalık zaman planın</h2>
            <div class="form-row">
                <div class="form-group">
                    <label>Haftada ayırabileceğin süre (saat)</label>
                    <input type="number" name="weekly_hours" min="0" value="5">
                </div>
                <div class="form-group">
                    <label>Haftalık paylaşım hedefin</label>
                    <input type="number" name="weekly_post_goal" min="1" value="4">
                </div>
            </div>
            <div class="form-group checkbox-row">
                <input type="checkbox" name="wants_ugc" id="wants_ugc" value="1">
                <label for="wants_ugc" style="margin:0">UGC (marka için içerik) üretmek istiyorum</label>
            </div>
        </div>

        <!-- Adım 7: İlk 30 gün hedefi -->
        <div class="onb-step" data-step="7">
            <h2>İlk 30 günlük hedefin</h2>
            <p class="muted">30 gün sonunda ulaşmak istediğin somut sonuç ne?</p>
            <div class="form-group">
                <textarea name="first_30_goal" rows="3" placeholder="Örn: 12 içerik yayınlamak, ilk 500 takipçiye ulaşmak ve 1 örnek UGC videosu üretmek"></textarea>
            </div>
        </div>

        <!-- Adım 8: Özet onayı -->
        <div class="onb-step" data-step="8">
            <h2>Neredeyse hazırsın! 🎉</h2>
            <p class="muted">Bilgilerini kaydedip sana kişisel bir başlangıç özeti oluşturacağız. Bu özet;
            mevcut durumuna göre <strong>ilk 3 önceliğini</strong> ve <strong>başlangıç seviyeni</strong> gösterir.</p>
            <div class="card" style="background:var(--surface-2)">
                <p style="margin:0"><strong>Sonraki adım:</strong> İlk 7 Gün programını başlat, ilk içerik sütunlarını belirle ve İçerik Robotu ile ilk senaryonu üret.</p>
            </div>
        </div>

        <div class="onb-foot">
            <button type="button" class="btn btn-ghost" id="onbPrev" style="visibility:hidden">← Geri</button>
            <button type="button" class="btn btn-primary" id="onbNext">Devam →</button>
            <button type="submit" class="btn btn-success" id="onbSubmit" style="display:none">Kurulumu Tamamla ✓</button>
        </div>
    </form>
</div>
</div>

<script>
(function () {
    var step = 1, total = 8;
    var steps = document.querySelectorAll('.onb-step');
    var bar = document.getElementById('onbBar');
    var prev = document.getElementById('onbPrev');
    var next = document.getElementById('onbNext');
    var submit = document.getElementById('onbSubmit');
    var label = document.getElementById('stepLabel');

    function show() {
        steps.forEach(function (s) { s.classList.toggle('active', +s.dataset.step === step); });
        bar.style.width = (step / total * 100) + '%';
        label.textContent = step;
        prev.style.visibility = step === 1 ? 'hidden' : 'visible';
        next.style.display = step === total ? 'none' : 'inline-flex';
        submit.style.display = step === total ? 'inline-flex' : 'none';
    }
    function validStep() {
        var cur = document.querySelector('.onb-step[data-step="' + step + '"]');
        var reqs = cur.querySelectorAll('[required]');
        for (var i = 0; i < reqs.length; i++) {
            if (!reqs[i].value.trim()) { reqs[i].focus(); reqs[i].reportValidity(); return false; }
        }
        return true;
    }
    next.addEventListener('click', function () { if (validStep() && step < total) { step++; show(); } });
    prev.addEventListener('click', function () { if (step > 1) { step--; show(); } });

    // Seçenek butonları
    document.querySelectorAll('[data-optgroup]').forEach(function (g) {
        g.querySelectorAll('.opt').forEach(function (opt) {
            opt.addEventListener('click', function () {
                g.querySelectorAll('.opt').forEach(function (o) { o.classList.remove('sel'); });
                opt.classList.add('sel');
            });
        });
    });
    show();
})();
</script>
