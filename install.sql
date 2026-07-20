-- =====================================================================
--  İÇERİK ÜRETİCİSİ REHBERİ VE İÇERİK ROBOTU
--  install.sql — Tam veritabanı kurulumu (şema + başlangıç verileri)
-- ---------------------------------------------------------------------
--  Karakter seti: utf8mb4 (Türkçe ve emoji desteği)
--  PHP 8.2+ / MySQL 5.7+ / MariaDB 10.4+
--
--  KURULUM:
--    mysql -u KULLANICI -p VERITABANI < install.sql
--  veya Plesk > Veritabanları > phpMyAdmin > İçe Aktar üzerinden yükleyin.
--
--  Varsayılan yönetici girişi:
--    E-posta : admin@example.com
--    Şifre   : Admin1234!
--  (İlk girişten sonra şifrenizi Profil > Şifre Değiştir ile değiştirin.)
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- ---------------------------------------------------------------------
-- Tabloları temiz kur (varsa düşür) — dikkatli sırayla
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS ai_usage_logs;
DROP TABLE IF EXISTS ai_generations;
DROP TABLE IF EXISTS prompt_templates;
DROP TABLE IF EXISTS collaboration_briefs;
DROP TABLE IF EXISTS ugc_projects;
DROP TABLE IF EXISTS brand_followups;
DROP TABLE IF EXISTS brand_contacts;
DROP TABLE IF EXISTS brands;
DROP TABLE IF EXISTS weekly_reviews;
DROP TABLE IF EXISTS content_metrics;
DROP TABLE IF EXISTS content_calendar;
DROP TABLE IF EXISTS content_scripts;
DROP TABLE IF EXISTS content_ideas;
DROP TABLE IF EXISTS content_pillars;
DROP TABLE IF EXISTS user_achievements;
DROP TABLE IF EXISTS achievements;
DROP TABLE IF EXISTS user_progress;
DROP TABLE IF EXISTS daily_reflections;
DROP TABLE IF EXISTS task_templates;
DROP TABLE IF EXISTS tasks;
DROP TABLE IF EXISTS quiz_attempt_answers;
DROP TABLE IF EXISTS quiz_attempts;
DROP TABLE IF EXISTS quiz_answers;
DROP TABLE IF EXISTS quiz_questions;
DROP TABLE IF EXISTS quizzes;
DROP TABLE IF EXISTS user_notes;
DROP TABLE IF EXISTS lesson_progress;
DROP TABLE IF EXISTS lessons;
DROP TABLE IF EXISTS learning_modules;
DROP TABLE IF EXISTS onboarding_answers;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS user_settings;
DROP TABLE IF EXISTS user_profiles;
DROP TABLE IF EXISTS system_settings;
DROP TABLE IF EXISTS users;

-- =====================================================================
-- KULLANICI VE PROFİL
-- =====================================================================

-- Kullanıcılar: giriş kimlik bilgileri ve rol
CREATE TABLE users (
    id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name                 VARCHAR(120) NOT NULL,
    email                VARCHAR(190) NOT NULL,
    password_hash        VARCHAR(255) NOT NULL,
    role                 VARCHAR(20)  NOT NULL DEFAULT 'user',   -- user | admin
    is_active            TINYINT(1)   NOT NULL DEFAULT 1,
    onboarding_completed TINYINT(1)   NOT NULL DEFAULT 0,
    level_code           VARCHAR(40)  NOT NULL DEFAULT 'baslangic',
    total_points         INT UNSIGNED NOT NULL DEFAULT 0,
    streak_days          INT UNSIGNED NOT NULL DEFAULT 0,
    last_streak_date     DATE         NULL,
    reset_token          VARCHAR(100) NULL,
    reset_expires_at     DATETIME     NULL,
    last_login_at        DATETIME     NULL,
    created_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at           DATETIME     NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role),
    KEY idx_users_deleted (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kullanıcı profili: hesap/marka bilgileri ve hedefler
CREATE TABLE user_profiles (
    id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id              INT UNSIGNED NOT NULL,
    account_name         VARCHAR(150) NULL,           -- hesap veya marka adı
    pet_name             VARCHAR(100) NULL,           -- evcil hayvan adı
    content_category     VARCHAR(100) NULL,           -- içerik kategorisi
    instagram_handle     VARCHAR(100) NULL,
    tiktok_handle        VARCHAR(100) NULL,
    youtube_handle       VARCHAR(100) NULL,
    followers_instagram  INT UNSIGNED NULL DEFAULT 0,
    followers_tiktok     INT UNSIGNED NULL DEFAULT 0,
    followers_youtube    INT UNSIGNED NULL DEFAULT 0,
    main_goal            VARCHAR(150) NULL,           -- ana hedef
    target_audience      TEXT NULL,                   -- hedef kitle
    content_language     VARCHAR(50) NULL DEFAULT 'Türkçe',
    brand_tone           VARCHAR(100) NULL,           -- marka tonu
    weekly_hours         INT UNSIGNED NULL DEFAULT 0, -- haftalık ayrılabilen süre
    weekly_post_goal     INT UNSIGNED NULL DEFAULT 3, -- haftalık paylaşım hedefi
    wants_ugc            TINYINT(1) NOT NULL DEFAULT 0,
    brand_collab_goal    VARCHAR(150) NULL,
    monthly_income_goal  DECIMAL(12,2) NULL DEFAULT 0,
    avatar_path          VARCHAR(255) NULL,
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_profile_user (user_id),
    CONSTRAINT fk_profile_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kullanıcı ayarları (tema, bildirim tercihleri vb.)
CREATE TABLE user_settings (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id       INT UNSIGNED NOT NULL,
    theme         VARCHAR(20) NOT NULL DEFAULT 'light',  -- light | dark
    email_notify  TINYINT(1) NOT NULL DEFAULT 1,
    settings_json TEXT NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_settings_user (user_id),
    CONSTRAINT fk_settings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Onboarding cevapları (sihirbaz adımları)
CREATE TABLE onboarding_answers (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      INT UNSIGNED NOT NULL,
    step_key     VARCHAR(60) NOT NULL,
    answer_value TEXT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_onboarding_user (user_id),
    CONSTRAINT fk_onboarding_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- EĞİTİM: MODÜLLER, DERSLER, İLERLEME, NOTLAR
-- =====================================================================

CREATE TABLE learning_modules (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    position        INT UNSIGNED NOT NULL DEFAULT 0,
    title           VARCHAR(200) NOT NULL,
    slug            VARCHAR(200) NOT NULL,
    summary         TEXT NULL,                 -- kısa açıklama
    difficulty      VARCHAR(30) NOT NULL DEFAULT 'baslangic', -- baslangic|orta|ileri
    est_minutes     INT UNSIGNED NOT NULL DEFAULT 30,
    points          INT UNSIGNED NOT NULL DEFAULT 50,
    prerequisite_id INT UNSIGNED NULL,         -- ön koşul modül
    level_code      VARCHAR(40) NULL,          -- kazandırdığı seviye
    icon            VARCHAR(40) NULL,
    status          VARCHAR(20) NOT NULL DEFAULT 'published', -- draft|published|inactive
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at      DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_module_slug (slug),
    KEY idx_module_position (position),
    KEY idx_module_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lessons (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    module_id      INT UNSIGNED NOT NULL,
    position       INT UNSIGNED NOT NULL DEFAULT 0,
    title          VARCHAR(200) NOT NULL,
    slug           VARCHAR(200) NOT NULL,
    objective      TEXT NULL,          -- bu derste ne öğreneceksin
    est_minutes    INT UNSIGNED NOT NULL DEFAULT 10,
    body           MEDIUMTEXT NULL,    -- ana eğitim içeriği (markdown)
    good_example   TEXT NULL,
    bad_example    TEXT NULL,
    checklist      TEXT NULL,          -- satır başına bir madde
    task_prompt    TEXT NULL,          -- ders sonu görev metni
    points         INT UNSIGNED NOT NULL DEFAULT 10,
    status         VARCHAR(20) NOT NULL DEFAULT 'published',
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at     DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_lesson_module (module_id),
    KEY idx_lesson_position (position),
    CONSTRAINT fk_lesson_module FOREIGN KEY (module_id) REFERENCES learning_modules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lesson_progress (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id       INT UNSIGNED NOT NULL,
    lesson_id     INT UNSIGNED NOT NULL,
    status        VARCHAR(20) NOT NULL DEFAULT 'not_started', -- not_started|in_progress|completed
    scroll_pos    INT UNSIGNED NOT NULL DEFAULT 0,            -- kaldığı yer (%)
    task_output   TEXT NULL,                                  -- ders sonu somut çıktı
    completed_at  DATETIME NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_progress_user_lesson (user_id, lesson_id),
    KEY idx_progress_user (user_id),
    CONSTRAINT fk_progress_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_progress_lesson FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_notes (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED NOT NULL,
    lesson_id   INT UNSIGNED NULL,
    title       VARCHAR(200) NULL,
    body        TEXT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_notes_user (user_id),
    KEY idx_notes_lesson (lesson_id),
    CONSTRAINT fk_notes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_notes_lesson FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- QUIZ SİSTEMİ
-- =====================================================================

CREATE TABLE quizzes (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    module_id     INT UNSIGNED NULL,
    title         VARCHAR(200) NOT NULL,
    description   TEXT NULL,
    pass_score    INT UNSIGNED NOT NULL DEFAULT 70,  -- geçme notu %
    points        INT UNSIGNED NOT NULL DEFAULT 30,
    status        VARCHAR(20) NOT NULL DEFAULT 'published',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at    DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_quiz_module (module_id),
    CONSTRAINT fk_quiz_module FOREIGN KEY (module_id) REFERENCES learning_modules(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quiz_questions (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    quiz_id        INT UNSIGNED NOT NULL,
    position       INT UNSIGNED NOT NULL DEFAULT 0,
    question_type  VARCHAR(30) NOT NULL DEFAULT 'single', -- single|multiple|truefalse|scenario|ordering
    question_text  TEXT NOT NULL,
    explanation    TEXT NULL,      -- doğru cevap açıklaması
    points         INT UNSIGNED NOT NULL DEFAULT 1,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_qq_quiz (quiz_id),
    CONSTRAINT fk_qq_quiz FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quiz_answers (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    question_id  INT UNSIGNED NOT NULL,
    position     INT UNSIGNED NOT NULL DEFAULT 0,
    answer_text  TEXT NOT NULL,
    is_correct   TINYINT(1) NOT NULL DEFAULT 0,
    feedback     TEXT NULL,       -- bu şık neden doğru/yanlış
    PRIMARY KEY (id),
    KEY idx_qa_question (question_id),
    CONSTRAINT fk_qa_question FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quiz_attempts (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      INT UNSIGNED NOT NULL,
    quiz_id      INT UNSIGNED NOT NULL,
    score        INT UNSIGNED NOT NULL DEFAULT 0,    -- yüzde
    passed       TINYINT(1) NOT NULL DEFAULT 0,
    attempt_no   INT UNSIGNED NOT NULL DEFAULT 1,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_attempt_user (user_id),
    KEY idx_attempt_quiz (quiz_id),
    CONSTRAINT fk_attempt_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_attempt_quiz FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quiz_attempt_answers (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    attempt_id    INT UNSIGNED NOT NULL,
    question_id   INT UNSIGNED NOT NULL,
    selected_ids  VARCHAR(255) NULL,   -- seçilen şık id'leri (virgülle)
    is_correct    TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_aa_attempt (attempt_id),
    CONSTRAINT fk_aa_attempt FOREIGN KEY (attempt_id) REFERENCES quiz_attempts(id) ON DELETE CASCADE,
    CONSTRAINT fk_aa_question FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- GÖREVLER VE GÜNLÜK DEĞERLENDİRME
-- =====================================================================

CREATE TABLE task_templates (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    program       VARCHAR(40) NOT NULL DEFAULT 'daily', -- daily | seven_day | module
    day_no        INT UNSIGNED NULL,                    -- seven_day için gün numarası
    module_id     INT UNSIGNED NULL,
    title         VARCHAR(200) NOT NULL,
    description   TEXT NULL,
    category      VARCHAR(60) NOT NULL DEFAULT 'genel',
    priority      VARCHAR(20) NOT NULL DEFAULT 'orta',  -- dusuk|orta|yuksek
    est_minutes   INT UNSIGNED NOT NULL DEFAULT 30,
    output_hint   TEXT NULL,          -- beklenen somut çıktı
    position      INT UNSIGNED NOT NULL DEFAULT 0,
    status        VARCHAR(20) NOT NULL DEFAULT 'active',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tpl_program (program),
    KEY idx_tpl_day (day_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tasks (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id       INT UNSIGNED NOT NULL,
    template_id   INT UNSIGNED NULL,
    module_id     INT UNSIGNED NULL,
    content_id    INT UNSIGNED NULL,   -- ilgili içerik (calendar)
    source        VARCHAR(20) NOT NULL DEFAULT 'user', -- guide|user|robot|seven_day
    title         VARCHAR(200) NOT NULL,
    description   TEXT NULL,
    category      VARCHAR(60) NOT NULL DEFAULT 'genel',
    priority      VARCHAR(20) NOT NULL DEFAULT 'orta',
    est_minutes   INT UNSIGNED NULL,
    due_date      DATE NULL,
    day_no        INT UNSIGNED NULL,   -- seven_day günü
    status        VARCHAR(20) NOT NULL DEFAULT 'todo', -- todo|in_progress|done|postponed|cancelled
    result_note   TEXT NULL,           -- kullanıcının somut çıktısı/notu
    points        INT UNSIGNED NOT NULL DEFAULT 5,
    completed_at  DATETIME NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at    DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_tasks_user (user_id),
    KEY idx_tasks_status (status),
    KEY idx_tasks_due (due_date),
    CONSTRAINT fk_tasks_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE daily_reflections (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id        INT UNSIGNED NOT NULL,
    reflect_date   DATE NOT NULL,
    completed_text TEXT NULL,   -- bugün ne tamamladın
    struggle_text  TEXT NULL,   -- nerede zorlandın
    output_text    TEXT NULL,   -- bugünün somut çıktısı
    tomorrow_text  TEXT NULL,   -- yarın ilk yapacağın
    energy         TINYINT UNSIGNED NULL, -- 1..5
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reflection_user_date (user_id, reflect_date),
    CONSTRAINT fk_reflection_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- İLERLEME, PUAN VE ROZETLER
-- =====================================================================

CREATE TABLE user_progress (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id           INT UNSIGNED NOT NULL,
    lessons_completed INT UNSIGNED NOT NULL DEFAULT 0,
    quizzes_passed    INT UNSIGNED NOT NULL DEFAULT 0,
    tasks_completed   INT UNSIGNED NOT NULL DEFAULT 0,
    content_published INT UNSIGNED NOT NULL DEFAULT 0,
    scripts_created   INT UNSIGNED NOT NULL DEFAULT 0,
    brands_contacted  INT UNSIGNED NOT NULL DEFAULT 0,
    ugc_projects      INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_progress_user_only (user_id),
    CONSTRAINT fk_userprogress_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE achievements (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code         VARCHAR(60) NOT NULL,
    title        VARCHAR(150) NOT NULL,
    description  TEXT NULL,
    icon         VARCHAR(40) NULL,
    rule_type    VARCHAR(40) NOT NULL,   -- points|lessons|quizzes|tasks|content|brands|ugc
    threshold    INT UNSIGNED NOT NULL DEFAULT 1,
    points       INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ach_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_achievements (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id        INT UNSIGNED NOT NULL,
    achievement_id INT UNSIGNED NOT NULL,
    earned_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_user_ach (user_id, achievement_id),
    CONSTRAINT fk_ua_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_ua_ach FOREIGN KEY (achievement_id) REFERENCES achievements(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- İÇERİK: SÜTUNLAR, FİKİRLER, SENARYOLAR, TAKVİM, METRİKLER
-- =====================================================================

CREATE TABLE content_pillars (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED NULL,   -- NULL = sistem şablonu
    name            VARCHAR(120) NOT NULL,
    purpose         TEXT NULL,
    target_audience VARCHAR(200) NULL,
    weekly_freq     INT UNSIGNED NOT NULL DEFAULT 1,
    examples        TEXT NULL,
    color           VARCHAR(20) NULL DEFAULT '#6c5ce7',
    is_template     TINYINT(1) NOT NULL DEFAULT 0,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at      DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_pillar_user (user_id),
    CONSTRAINT fk_pillar_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE content_ideas (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      INT UNSIGNED NOT NULL,
    pillar_id    INT UNSIGNED NULL,
    title        VARCHAR(255) NOT NULL,
    platform     VARCHAR(60) NULL,
    goal         VARCHAR(60) NULL,
    hook         TEXT NULL,
    notes        TEXT NULL,
    source       VARCHAR(20) NOT NULL DEFAULT 'user', -- user|robot
    status       VARCHAR(20) NOT NULL DEFAULT 'idea',
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at   DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_ideas_user (user_id),
    KEY idx_ideas_status (status),
    CONSTRAINT fk_ideas_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE content_scripts (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      INT UNSIGNED NOT NULL,
    pillar_id    INT UNSIGNED NULL,
    idea_id      INT UNSIGNED NULL,
    tool         VARCHAR(40) NOT NULL DEFAULT 'reels_script', -- robot aracı türü
    title        VARCHAR(255) NOT NULL,
    platform     VARCHAR(60) NULL,
    content_type VARCHAR(60) NULL,
    goal         VARCHAR(60) NULL,
    output_json  MEDIUMTEXT NULL,   -- yapılandırılmış çıktı (JSON)
    output_text  MEDIUMTEXT NULL,   -- düz metin çıktı / düzenlenebilir
    ai_provider  VARCHAR(40) NULL,
    is_fallback  TINYINT(1) NOT NULL DEFAULT 0,  -- şablon tabanlı mı üretildi
    status       VARCHAR(20) NOT NULL DEFAULT 'draft',
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at   DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_scripts_user (user_id),
    KEY idx_scripts_tool (tool),
    CONSTRAINT fk_scripts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE content_calendar (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id       INT UNSIGNED NOT NULL,
    script_id     INT UNSIGNED NULL,
    idea_id       INT UNSIGNED NULL,
    pillar_id     INT UNSIGNED NULL,
    brand_id      INT UNSIGNED NULL,
    title         VARCHAR(255) NOT NULL,
    platform      VARCHAR(60) NULL,
    format        VARCHAR(60) NULL,
    goal          VARCHAR(60) NULL,
    publish_date  DATE NULL,
    publish_time  TIME NULL,
    status        VARCHAR(30) NOT NULL DEFAULT 'idea', -- idea|planned|script_ready|to_shoot|shot|editing|review|ready|published|cancelled
    caption       TEXT NULL,
    cta           VARCHAR(255) NULL,
    shoot_note    TEXT NULL,
    file_link     VARCHAR(500) NULL,
    published_url VARCHAR(500) NULL,
    is_collab     TINYINT(1) NOT NULL DEFAULT 0,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at    DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_cal_user (user_id),
    KEY idx_cal_date (publish_date),
    KEY idx_cal_status (status),
    CONSTRAINT fk_cal_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE content_metrics (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id            INT UNSIGNED NOT NULL,
    content_id         INT UNSIGNED NOT NULL,   -- content_calendar.id
    views              INT UNSIGNED NULL DEFAULT 0,
    reach              INT UNSIGNED NULL DEFAULT 0,
    likes              INT UNSIGNED NULL DEFAULT 0,
    comments           INT UNSIGNED NULL DEFAULT 0,
    saves              INT UNSIGNED NULL DEFAULT 0,
    shares             INT UNSIGNED NULL DEFAULT 0,
    profile_visits     INT UNSIGNED NULL DEFAULT 0,
    new_followers      INT UNSIGNED NULL DEFAULT 0,
    link_clicks        INT UNSIGNED NULL DEFAULT 0,
    avg_watch_seconds  DECIMAL(8,2) NULL DEFAULT 0,
    completion_rate    DECIMAL(5,2) NULL DEFAULT 0,   -- %
    followers_at_post  INT UNSIGNED NULL DEFAULT 0,
    recorded_at        DATE NULL,
    created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_metrics_user (user_id),
    KEY idx_metrics_content (content_id),
    CONSTRAINT fk_metrics_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_metrics_content FOREIGN KEY (content_id) REFERENCES content_calendar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE weekly_reviews (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id        INT UNSIGNED NOT NULL,
    week_start     DATE NOT NULL,
    published_count INT UNSIGNED NULL DEFAULT 0,
    best_content   TEXT NULL,
    worst_content  TEXT NULL,
    best_hook      TEXT NULL,
    most_saved     TEXT NULL,
    most_shared    TEXT NULL,
    retry_next     TEXT NULL,
    stop_doing     TEXT NULL,
    improve        TEXT NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_weekly_user_week (user_id, week_start),
    CONSTRAINT fk_weekly_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- MARKA VE UGC
-- =====================================================================

CREATE TABLE brands (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id       INT UNSIGNED NOT NULL,
    name          VARCHAR(200) NOT NULL,
    sector        VARCHAR(120) NULL,
    website       VARCHAR(255) NULL,
    instagram     VARCHAR(120) NULL,
    email         VARCHAR(190) NULL,
    contact_person VARCHAR(150) NULL,
    fit_score     TINYINT UNSIGNED NULL,   -- 1..5 marka uyumu
    status        VARCHAR(30) NOT NULL DEFAULT 'research', -- research|suitable|to_contact|dm_sent|email_sent|awaiting|negotiating|offer_sent|deal|rejected|not_suitable
    last_contact  DATE NULL,
    followup_date DATE NULL,
    notes         TEXT NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at    DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_brands_user (user_id),
    KEY idx_brands_status (status),
    KEY idx_brands_followup (followup_date),
    CONSTRAINT fk_brands_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE brand_contacts (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    brand_id    INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    channel     VARCHAR(30) NULL,   -- dm|email|call
    message     TEXT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_bc_brand (brand_id),
    CONSTRAINT fk_bc_brand FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE CASCADE,
    CONSTRAINT fk_bc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE brand_followups (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    brand_id     INT UNSIGNED NOT NULL,
    user_id      INT UNSIGNED NOT NULL,
    followup_date DATE NOT NULL,
    note         TEXT NULL,
    is_done      TINYINT(1) NOT NULL DEFAULT 0,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_bf_brand (brand_id),
    KEY idx_bf_date (followup_date),
    CONSTRAINT fk_bf_brand FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE CASCADE,
    CONSTRAINT fk_bf_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ugc_projects (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      INT UNSIGNED NOT NULL,
    brand_id     INT UNSIGNED NULL,
    name         VARCHAR(200) NOT NULL,
    brand_name   VARCHAR(200) NULL,
    product      VARCHAR(200) NULL,
    video_type   VARCHAR(60) NULL,
    script       TEXT NULL,
    video_link   VARCHAR(500) NULL,
    cover_path   VARCHAR(255) NULL,
    result       TEXT NULL,
    in_portfolio TINYINT(1) NOT NULL DEFAULT 1,
    is_paid      TINYINT(1) NOT NULL DEFAULT 0,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at   DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_ugc_user (user_id),
    CONSTRAINT fk_ugc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE collaboration_briefs (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id        INT UNSIGNED NOT NULL,
    brand_id       INT UNSIGNED NULL,
    brand_name     VARCHAR(200) NULL,
    campaign_goal  TEXT NULL,
    product        VARCHAR(200) NULL,
    target_audience TEXT NULL,
    platform       VARCHAR(60) NULL,
    deliverables   TEXT NULL,
    video_duration VARCHAR(60) NULL,
    key_message    TEXT NULL,
    must_say       TEXT NULL,
    forbidden      TEXT NULL,
    cta            VARCHAR(255) NULL,
    shoot_date     DATE NULL,
    delivery_date  DATE NULL,
    revisions      INT UNSIGNED NULL DEFAULT 2,
    usage_rights   VARCHAR(200) NULL,
    ad_usage_period VARCHAR(100) NULL,
    raw_footage    TINYINT(1) NOT NULL DEFAULT 0,
    fee            DECIMAL(12,2) NULL DEFAULT 0,
    payment_date   DATE NULL,
    is_approved    TINYINT(1) NOT NULL DEFAULT 0,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at     DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_brief_user (user_id),
    CONSTRAINT fk_brief_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- YAPAY ZEKÂ VE PROMPT ŞABLONLARI
-- =====================================================================

CREATE TABLE prompt_templates (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    tool_key      VARCHAR(60) NOT NULL,   -- ör: reels_script, hook_generator
    name          VARCHAR(200) NOT NULL,
    system_prompt TEXT NULL,
    user_prompt   MEDIUMTEXT NULL,
    variables     TEXT NULL,              -- kullanılabilir değişkenler (virgülle)
    version       INT UNSIGNED NOT NULL DEFAULT 1,
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_prompt_tool (tool_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ai_generations (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      INT UNSIGNED NOT NULL,
    tool_key     VARCHAR(60) NOT NULL,
    provider     VARCHAR(40) NULL,
    model        VARCHAR(80) NULL,
    input_json   MEDIUMTEXT NULL,
    output_json  MEDIUMTEXT NULL,
    is_fallback  TINYINT(1) NOT NULL DEFAULT 0,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_gen_user (user_id),
    CONSTRAINT fk_gen_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ai_usage_logs (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED NULL,
    tool_key        VARCHAR(60) NULL,
    provider        VARCHAR(40) NULL,
    model           VARCHAR(80) NULL,
    status          VARCHAR(20) NOT NULL DEFAULT 'success', -- success|error|fallback
    tokens_estimate INT UNSIGNED NULL DEFAULT 0,
    error_message   TEXT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_usage_user (user_id),
    KEY idx_usage_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- BİLDİRİMLER, AYARLAR, LOGLAR
-- =====================================================================

CREATE TABLE notifications (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      INT UNSIGNED NOT NULL,
    type         VARCHAR(40) NOT NULL DEFAULT 'info',
    title        VARCHAR(200) NOT NULL,
    body         TEXT NULL,
    link         VARCHAR(255) NULL,
    is_read      TINYINT(1) NOT NULL DEFAULT 0,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_notif_user (user_id),
    KEY idx_notif_read (is_read),
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE system_settings (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    setting_key   VARCHAR(80) NOT NULL,
    setting_value TEXT NULL,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_setting_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activity_logs (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED NULL,
    action      VARCHAR(80) NOT NULL,
    entity      VARCHAR(60) NULL,
    entity_id   INT UNSIGNED NULL,
    meta        TEXT NULL,
    ip_address  VARCHAR(45) NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_log_user (user_id),
    KEY idx_log_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- BAŞLANGIÇ VERİLERİ (SEED)
-- =====================================================================

-- ---- Yönetici kullanıcı ----
-- Şifre: Admin1234!  (password_hash / bcrypt)
INSERT INTO users (id, name, email, password_hash, role, is_active, onboarding_completed, level_code, total_points)
VALUES (1, 'Yönetici', 'admin@example.com', '$2y$12$gR4kJLf3W6zICoyyyhUD.eAuOH5.6oHUHe2VK6JVWT.iWQwkvUbbG', 'admin', 1, 1, 'profesyonel', 0);

INSERT INTO user_profiles (user_id, account_name, content_category, content_language, weekly_post_goal)
VALUES (1, 'Demo Kedi Hesabı', 'Evcil Hayvan / Kedi', 'Türkçe', 4);
INSERT INTO user_settings (user_id, theme) VALUES (1, 'light');
INSERT INTO user_progress (user_id) VALUES (1);

-- ---- Sistem ayarları ----
INSERT INTO system_settings (setting_key, setting_value) VALUES
('site_name', 'İçerik Üreticisi Rehberi'),
('ai_enabled', '1'),
('ai_default_provider', 'anthropic'),
('quiz_default_pass', '70'),
('levels_json', '[{"code":"baslangic","name":"Başlangıç","min_points":0},{"code":"duzen_kurucu","name":"Düzen Kurucu","min_points":150},{"code":"icerik_uretici","name":"İçerik Üreticisi","min_points":400},{"code":"seri_gelistirici","name":"Seri Geliştirici","min_points":700},{"code":"topluluk_kurucu","name":"Topluluk Kurucu","min_points":1100},{"code":"ugc_uretici","name":"UGC Üreticisi","min_points":1600},{"code":"marka_hazir","name":"Marka İş Birliği Hazır","min_points":2200},{"code":"profesyonel","name":"Profesyonel İçerik Üreticisi","min_points":3000}]');

-- ---- Rozetler (achievements) ----
INSERT INTO achievements (code, title, description, icon, rule_type, threshold, points) VALUES
('first_lesson', 'İlk Adım', 'İlk dersini tamamladın.', '📘', 'lessons', 1, 10),
('five_lessons', 'Öğrenmeye Aç', '5 ders tamamladın.', '📚', 'lessons', 5, 20),
('first_quiz', 'Sınav Kaşifi', 'İlk quizini geçtin.', '🧠', 'quizzes', 1, 15),
('first_task', 'Harekete Geçen', 'İlk görevini tamamladın.', '✅', 'tasks', 1, 10),
('ten_tasks', 'Disiplinli', '10 görev tamamladın.', '🏅', 'tasks', 10, 30),
('first_publish', 'Yayına Çıktı', 'İlk içeriğini yayınladın.', '🚀', 'content', 1, 25),
('first_brand', 'İlk Temas', 'İlk marka araştırmanı ekledin.', '🤝', 'brands', 1, 15),
('first_ugc', 'UGC Başlangıcı', 'İlk UGC projeni oluşturdun.', '🎬', 'ugc', 1, 20),
('points_500', 'Yükselen Yıldız', '500 puana ulaştın.', '⭐', 'points', 500, 0),
('points_1500', 'İçerik Ustası', '1500 puana ulaştın.', '🌟', 'points', 1500, 0);


-- =====================================================================
-- EĞİTİM MODÜLLERİ
-- =====================================================================
INSERT INTO learning_modules (id, position, title, slug, summary, difficulty, est_minutes, points, prerequisite_id, level_code, icon, status) VALUES
(1, 1, 'Temeller ve Marka Konumlandırma', 'temeller-marka-konumlandirma', 'Hesabının neden var olduğunu, kime hitap ettiğini ve rakiplerinden nasıl ayrıştığını netleştir. Her şeyin başladığı yer burasıdır.', 'baslangic', 40, 60, NULL, 'baslangic', '🎯', 'published'),
(2, 2, 'Profil ve Hesap Kurulumu', 'profil-hesap-kurulumu', 'Ziyaretçiyi 3 saniyede takipçiye çeviren bir profil kur: isim, biyografi, öne çıkanlar ve ilk izlenim.', 'baslangic', 35, 60, 1, 'duzen_kurucu', '👤', 'published'),
(3, 3, 'İçerik Stratejisi ve İçerik Sütunları', 'icerik-strateji-sutunlar', 'Rastgele paylaşmayı bırak. 3-5 içerik sütunuyla sürdürülebilir ve tanınabilir bir yayın düzeni kur.', 'orta', 45, 70, 2, 'icerik_uretici', '🧱', 'published'),
(4, 4, 'Kısa Video ve Kanca Sanatı', 'kisa-video-kanca-sanati', 'İlk 3 saniyede izleyiciyi durduran kancalar, kanca-gelişme-sonuç yapısı ve akıcı kurgu ile Reels/TikTok/Shorts üret.', 'orta', 50, 80, 3, 'icerik_uretici', '🎬', 'published'),
(5, 5, 'İçerik Takvimi ve Üretim Sistemi', 'icerik-takvimi-uretim-sistemi', 'Tek çekim gününde birden fazla içerik üret, takvimini doldur ve içerik stoğu oluştur. İlhamı sisteme bağla.', 'orta', 40, 70, 4, 'seri_gelistirici', '🗓️', 'published'),
(6, 6, 'Topluluk Büyütme ve Etkileşim', 'topluluk-buyutme-etkilesim', 'Takipçiyi izleyiciden topluluğa dönüştür. Yorum, kaydetme ve paylaşımı tetikleyen içerik tasarla.', 'orta', 35, 70, 5, 'topluluk_kurucu', '💬', 'published'),
(7, 7, 'UGC Temelleri ve Portföy', 'ugc-temelleri-portfoy', 'Kullanıcı üretimi içerik (UGC) nedir, markalar neden satın alır ve ilk portföyünü nasıl oluşturursun?', 'orta', 45, 80, 6, 'ugc_uretici', '📦', 'published'),
(8, 8, 'Marka İş Birlikleri ve Kırmızı Bayraklar', 'marka-isbirlikleri-kirmizi-bayraklar', 'İlk iletişimden sözleşmeye: kullanım hakları, ham görüntü, revizyon sınırı ve seni geriye götüren kırmızı bayraklar.', 'ileri', 55, 90, 7, 'marka_hazir', '🚩', 'published'),
(9, 9, 'Gelir Modelleri ve KPI Ölçümü', 'gelir-modelleri-kpi-olcumu', 'Beğeniye değil, amaca göre ölç. Etkileşim, kaydetme ve dönüşüm oranlarını okuyup gelir modelini kur.', 'ileri', 45, 90, 8, 'profesyonel', '📈', 'published');

-- =====================================================================
-- DERSLER
-- =====================================================================
-- Modül 1
INSERT INTO lessons (id, module_id, position, title, slug, objective, est_minutes, body, good_example, bad_example, checklist, task_prompt, points) VALUES
(1, 1, 1, 'Neden Bu Hesap Var? (Konumlandırma)', 'neden-bu-hesap-var',
'Hesabının tek cümlelik amacını ve kime hitap ettiğini netleştirmeyi öğreneceksin.', 12,
'## Ne öğreneceksin?\nBir hesabı büyüten şey algoritma numaraları değil, **net bir konumlandırmadır**. Konumlandırma; kim için, hangi duyguyu, hangi tekrar eden formatla ürettiğinin tek cümlelik özetidir.\n\n## Neden önemli?\nİzleyici seni 3 saniyede "anlamak" ister. Konumlandırma belirsizse takip etmek için bir sebep bulamaz. Net konumlandırma; içerik fikirlerini kolaylaştırır, marka iş birliklerinde seni aranır kılar.\n\n## Nasıl uygulanır?\nŞu şablonu doldur:\n\n> "Ben [hedef kitle] için [duygu/fayda] üreten bir [kategori] hesabıyım. Ayırt edici yanım [fark]."\n\nÖrnek: "Yoğun çalışan kedi severler için günün stresini alan, kısa ve komik anlar üreten bir kedi hesabıyım. Ayırt edici yanım her videoda mini bir hikâye anlatmam."\n\n**Terim:** *Niş* = hesabının odaklandığı dar konu alanı. Dar niş = daha sadık kitle.',
'"Sabah rutini olan tembel kediler" gibi dar ve tekrar edilebilir bir tema seçmek. Her içerik bu temanın bir varyasyonu olur.',
'"Her şeyi paylaşırım, bazen yemek bazen kedi bazen gezi" demek. Kitle neyi takip ettiğini bilemez ve büyüme durur.',
'Tek cümlelik konumlandırmanı yazdın\nHedef kitleni tanımladın\nAyırt edici yanını belirledin',
'Hesabın için tek cümlelik konumlandırma ifadeni yaz ve bu dersin çıktı alanına kaydet.', 12),

(2, 1, 2, 'Rakip Analizi ve Beyaz Alan', 'rakip-analizi-beyaz-alan',
'Rakiplerini inceleyerek senin doldurabileceğin boşluğu (beyaz alan) bulmayı öğreneceksin.', 13,
'## Ne öğreneceksin?\nRakiplerini kopyalamadan onlardan öğrenmeyi ve **beyaz alanı** (kimsenin iyi yapmadığı boşluk) bulmayı.\n\n## Neden önemli?\nBirebir kopya, algoritmada ve izleyici gözünde ikinci sınıf kalır. Amaç ilham almak, boşluğu görmek ve kendi sesini eklemek.\n\n## Nasıl uygulanır?\n1. Kendi nişinden 5-10 hesap seç.\n2. Her biri için not al: En çok izlenen 3 video türü, kullandıkları kanca tarzı, zayıf yanları.\n3. "Bunu daha iyi/farklı nasıl yaparım?" sorusunu yanıtla.\n\n**Terim:** *Beyaz alan* = rakiplerin ihmal ettiği, senin güçlü olabileceğin içerik boşluğu.',
'Rakibin en çok izlenen formatını alıp kendi karakterinle, farklı bir kanca ve daha iyi kurguyla yeniden yorumlamak.',
'Rakibin videosunu sahne sahne aynen taklit etmek; aynı ses, aynı metin, aynı çekim. İzleyici farkı anlar.',
'En az 5 rakip hesap belirledin\nHer biri için güçlü/zayıf yön notu aldın\nDoldurabileceğin bir beyaz alan buldun',
'En az 3 rakip hesabı ve tespit ettiğin beyaz alanı bu derse kaydet; ardından bunları Marka/İçerik notlarına aktar.', 13);

-- Modül 2
INSERT INTO lessons (id, module_id, position, title, slug, objective, est_minutes, body, good_example, bad_example, checklist, task_prompt, points) VALUES
(3, 2, 1, 'Biyografi ve İlk İzlenim', 'biyografi-ilk-izlenim',
'3 saniyede takip kararı verdiren bir profil biyografisi yazmayı öğreneceksin.', 12,
'## Ne öğreneceksin?\nProfilini bir "vitrin" gibi düşünüp, ziyaretçiyi takipçiye çeviren biyografi ve isim kurgusunu.\n\n## Neden önemli?\nKeşfetten gelen ziyaretçi önce profiline bakar. Bulanık bir profil, iyi içeriğe rağmen takip kaybettirir.\n\n## Nasıl uygulanır?\n- **İsim alanı:** Aranabilir kelime ekle (ör. "Pati | Komik Kedi Videoları").\n- **Biyografi 3 satır:** (1) Ne yaparsın, (2) İzleyici ne kazanır, (3) Net bir eylem çağrısı (CTA).\n- **Öne çıkanlar:** Yeni gelen biri için "Başla buradan" hikâyesi.\n\n**Terim:** *CTA (Call To Action)* = izleyiciyi belirli bir eyleme yönlendiren çağrı (ör. "Takip et, her gün gülümse").',
'"Her gün 1 dakikalık komik kedi molası 🐈\nStresini al, gülümse\n👇 En sevilen videolar" — net, faydalı, eylem içeren biyografi.',
'"Hoş geldiniz, hesabımıza bekleriz 🙏" — ziyaretçiye ne kazanacağını söylemeyen, jenerik biyografi.',
'İsim alanına aranabilir kelime ekledin\n3 satırlık fayda odaklı biyografi yazdın\nNet bir CTA koydun',
'Yeni profil biyografini (3 satır + CTA) yaz ve bu derse kaydet.', 12),

(4, 2, 2, 'Öne Çıkan Hikâyeler Sistemi', 'one-cikan-hikaye-sistemi',
'Yeni gelen ziyaretçiyi yönlendiren kalıcı bir "öne çıkanlar" sistemi kurmayı öğreneceksin.', 10,
'## Ne öğreneceksin?\nProfilini bir mini web sitesi gibi çalıştıran öne çıkan hikâye (highlight) düzenini.\n\n## Neden önemli?\nÖne çıkanlar, ziyaretçinin "bu hesap bana göre mi?" sorusunu saniyeler içinde yanıtlar ve sana güven kazandırır.\n\n## Nasıl uygulanır?\nEn az 3 öne çıkan oluştur:\n1. **Başla:** Hesabın konusu ve en iyi 3 içeriği.\n2. **Hakkında:** Sen/karakter kim, hikâye ne.\n3. **İş birlikleri / UGC:** Markalar için vitrin (ileride gelir kapısı).\n\nHer öne çıkana sade bir kapak koy; görsel tutarlılık profesyonel algı yaratır.',
'Sabit 3-4 öne çıkan: "Başla", "Hakkında", "İş birlikleri". Kapaklar aynı renk paletinde ve okunaklı.',
'20 tane dağınık, isimsiz öne çıkan. Ziyaretçi nereden başlayacağını bilemez, hemen çıkar.',
'En az 3 öne çıkan planladın\nHer biri için kapak/başlık belirledin\nBir İş birlikleri/UGC vitrini ayırdın',
'Kuracağın öne çıkan hikâyelerin listesini (başlık + içerik) yaz ve kaydet.', 10);

-- Modül 3
INSERT INTO lessons (id, module_id, position, title, slug, objective, est_minutes, body, good_example, bad_example, checklist, task_prompt, points) VALUES
(5, 3, 1, 'İçerik Sütunları Nedir?', 'icerik-sutunlari-nedir',
'İçeriklerini 3-5 tekrar eden temaya (sütun) ayırarak sürdürülebilir bir yayın düzeni kurmayı öğreneceksin.', 14,
'## Ne öğreneceksin?\n**İçerik sütunu**, düzenli olarak ürettiğin belirli bir içerik temasıdır. 3-5 sütun; hem üretimi kolaylaştırır hem de hesabını tanınabilir kılar.\n\n## Neden önemli?\nSütunsuz üretim = her gün sıfırdan fikir bulma stresi ve dağınık bir hesap. Sütunlar bir "menü" gibidir; her gün menüden seçersin.\n\n## Nasıl uygulanır?\nÖrnek kedi hesabı sütunları:\n- Eğlenceli anlar (komik klipler)\n- Günlük yaşam (rutin, arka plan hikâyesi)\n- Bilgilendirici (bakım ipuçları)\n- Ürün deneyimleri (UGC ön hazırlığı)\n- Topluluk (takipçi soruları, tekrar paylaşım)\n\nHer sütun için amaç ve haftalık sıklık belirle. Sistem, sütunları dengesiz kullandığında seni uyaracak.',
'Haftada 4 içerik: 2 eğlence, 1 bilgilendirici, 1 ürün deneyimi. Dengeli ve öngörülebilir bir ritim.',
'Bir hafta sadece trend dansı, sonra 10 gün sessizlik, sonra rastgele bir bilgi videosu. Ritim ve kimlik oluşmaz.',
'3-5 içerik sütunu belirledin\nHer sütuna bir amaç yazdın\nHaftalık sıklık atadın',
'Kendi 3-5 içerik sütununu belirle ve İçerik Sütunları sayfasından sisteme ekle.', 14),

(6, 3, 2, 'Format ve Tekrar Edilebilirlik', 'format-tekrar-edilebilirlik',
'Ölçeklenebilir, tekrar üretilebilir içerik formatları (seriler) tasarlamayı öğreneceksin.', 12,
'## Ne öğreneceksin?\nTek seferlik "viral olabilir" içerik yerine, tekrar üretilebilen **format/seri** kurmayı.\n\n## Neden önemli?\nSeriler izleyiciyi geri getirir ("bir sonraki bölüm"), üretimini kolaylaştırır ve markaya tanınırlık kazandırır.\n\n## Nasıl uygulanır?\nBir format = sabit bir kalıp + değişen içerik. Örnek: "Kedimin X saniyede verdiği tepki" serisi; her bölüm farklı bir durum.\n\nİyi bir seri en az 10 bölüm çıkarılabilir olmalı. İçerik Robotundaki *İçerik Serisi Üretici* ile 10+ bölümlük seri tasarlayabilirsin.',
'"Patinin haftalık halleri" adında, her hafta aynı formatta ama farklı temayla süren 12 bölümlük seri.',
'Her içerikte tamamen farklı bir format denemek. İzleyici ne bekleyeceğini bilemez, seri sadakati oluşmaz.',
'En az 1 tekrar edilebilir format tasarladın\nSeriden en az 10 bölüm türetilebiliyor\nSabit kalıp ile değişkeni ayırdın',
'En az 10 bölüm çıkacak bir içerik serisi fikri yaz; İçerik Robotu > İçerik Serisi Üretici ile geliştirebilirsin.', 12);

-- Modül 4
INSERT INTO lessons (id, module_id, position, title, slug, objective, est_minutes, body, good_example, bad_example, checklist, task_prompt, points) VALUES
(7, 4, 1, 'İlk 3 Saniye: Kanca', 'ilk-3-saniye-kanca',
'İzleyiciyi ilk 3 saniyede durduran güçlü kancalar yazmayı öğreneceksin.', 15,
'## Ne öğreneceksin?\n**Kanca (hook)**, videonun ilk 1-3 saniyesinde izleyiciyi durduran cümle veya görüntüdür. Kanca zayıfsa, gerisi ne kadar iyi olursa olsun izlenmez.\n\n## Neden önemli?\nKısa videoda algoritma önce "kaç kişi izlemeye devam etti" sorusuna bakar. Kanca, izlenme oranını (retention) belirleyen tek en önemli faktördür.\n\n## Nasıl uygulanır? — Kanca yaklaşımları\n- **Merak:** "Kedimin bunu neden yaptığına inanamayacaksın."\n- **Çatışma:** "Herkes yanlış biliyor: kediler aslında..."\n- **Beklenmedik sonuç:** güçlü bir görüntüyle aç.\n- **Hata:** "Kedi sahiplerinin %90ı bu hatayı yapıyor."\n- **Liste:** "Kedimin 3 komik huyu."\n- **Öncesi/sonrası:** dönüşümü ilk saniyede göster.\n\nHer içerik için 3 kanca yaz, en güçlüsünü seç. Robot > Kanca Üretici bunu senin için yapar.',
'"Bu videoyu sonuna kadar izle, çünkü 8. saniyede olacak şeyi tahmin edemezsin." + hemen aksiyon görüntüsü.',
'"Merhaba arkadaşlar, bugün sizlerle..." diye başlayan 10 saniyelik giriş. İzleyici çoktan kaydırıp gitti.',
'İçerik için en az 3 kanca yazdın\nFarklı psikolojik yaklaşımlar denedin\nEn güçlü kancayı seçtin',
'Bir içerik fikrin için 3 farklı kanca yaz, en güçlüsünü işaretle ve kaydet. Robot > Kanca Üretici ile çoğaltabilirsin.', 15),

(8, 4, 2, 'Kanca–Gelişme–Sonuç ve CTA', 'kanca-gelisme-sonuc-cta',
'Tam bir kısa video senaryosunu kanca-gelişme-sonuç-CTA yapısıyla kurmayı öğreneceksin.', 15,
'## Ne öğreneceksin?\nBir kısa videonun iskeleti: **Kanca → Gelişme → Sonuç → CTA**.\n\n## Neden önemli?\nBu yapı, izleyiciyi baştan sona taşır ve sonunda bir eylem (yorum, kaydet, takip) alır. Yapısız videolar ortada dağılır.\n\n## Nasıl uygulanır?\n1. **Kanca (0-3sn):** durdur.\n2. **Gelişme (3-15sn):** merakı besle, ritmi düşürme, gereksiz boşlukları kes.\n3. **Sonuç (son 3-5sn):** ödülü/çözümü ver.\n4. **CTA:** "Aynısını yaşayan varsa yorumla" gibi tek net çağrı.\n\n**Terim:** *B-roll* = ana görüntüyü destekleyen yardımcı çekimler. *Retention* = izleyicinin videoda kalma oranı.\n\nRobot > Reels Senaryo Üretici bu 4 parçalı yapıyı otomatik kurar.',
'Kanca ile açan, ortada tek bir merak sorusu taşıyan, sonda net ödül veren ve "kaydet" CTA''sı olan 20 saniyelik video.',
'Kancası olmayan, ortası dağınık, sonu aniden biten ve hiç CTA içermeyen 45 saniyelik video.',
'Kanca-gelişme-sonuç-CTA iskeletini kurdun\nTek net CTA belirledin\nGereksiz boşlukları kesmeyi planladın',
'Bir Reels için tam senaryo yaz (kanca, gelişme, sonuç, CTA). Robot > Reels Senaryo Üretici ile üretip kaydedebilirsin.', 15);

-- Modül 5
INSERT INTO lessons (id, module_id, position, title, slug, objective, est_minutes, body, good_example, bad_example, checklist, task_prompt, points) VALUES
(9, 5, 1, 'Toplu Çekim ve İçerik Stoğu', 'toplu-cekim-icerik-stogu',
'Tek çekim gününde birden fazla içerik üreterek stok oluşturmayı öğreneceksin.', 13,
'## Ne öğreneceksin?\nHer gün ayrı ayrı çekim yapmak yerine, tek oturumda birden çok içerik çeken **toplu çekim (batching)** yöntemini.\n\n## Neden önemli?\nİçerik stoğu, ilham gelmediği veya vaktin olmadığı günlerde bile düzenli yayını garantiler. Tutarlılık büyümenin motorudur.\n\n## Nasıl uygulanır?\n1. Çekim öncesi bir **çekim listesi** hazırla (hangi sahneler, hangi sütunlar).\n2. Aynı ışık/mekân kurulumunda arka arkaya çek.\n3. Çekilenleri "çekildi" olarak takvimde işaretle.\n\nRobot > Haftalık Çekim Planı, tek günde çekeceğin içeriklerin listesini üretir.',
'Cumartesi 1 saatte 5 farklı klip çekip hafta boyunca yayınlamak. Stok her zaman dolu.',
'Her gün "bugün ne çeksem?" diye düşünüp çoğu gün hiçbir şey yayınlamamak.',
'Bir çekim listesi hazırladın\nTek oturumda 3+ içerik planladın\nÇekilenleri takvimde işaretledin',
'Bir sonraki çekim günün için en az 3 içerikten oluşan çekim listeni oluştur. Robot > Haftalık Çekim Planı yardımcı olur.', 13),

(10, 5, 2, '30 Günlük İçerik Planı', 'otuz-gunluk-icerik-plani',
'İçerik sütunlarını dengeleyen 30 günlük bir yayın takvimi kurmayı öğreneceksin.', 12,
'## Ne öğreneceksin?\nSütunlarını 30 güne dengeli dağıtan bir yayın planı kurmayı ve takvim/kanban ile takip etmeyi.\n\n## Neden önemli?\nPlan, "bugün ne paylaşayım?" stresini yok eder ve sütunların dengeli kullanılmasını sağlar. Ölçüm de ancak düzenli yayında anlam kazanır.\n\n## Nasıl uygulanır?\n- Haftalık paylaşım hedefini belirle (ör. 4/hafta = ~17/ay).\n- Her içeriğe bir sütun ve bir amaç ata.\n- Takvimde durumları takip et: Fikir → Planlandı → Çekildi → Yayına hazır → Yayınlandı.\n\nRobot > 30 Günlük İçerik Planı bu takvimi otomatik oluşturur; sonra İçerik Takvimine aktarabilirsin.',
'4 sütunu 30 güne yayan, her güne net bir başlık ve amaç atanmış bir takvim.',
'İlk 5 gün 10 içerik yükleyip sonra ayın kalanında hiçbir şey paylaşmamak.',
'Haftalık paylaşım hedefini belirledin\nHer içeriğe sütun+amaç atadın\nTakvim durumlarını kullanıyorsun',
'Robot > 30 Günlük İçerik Planı ile bir plan üret ve en az ilk haftayı İçerik Takvimine ekle.', 12);

-- Modül 6
INSERT INTO lessons (id, module_id, position, title, slug, objective, est_minutes, body, good_example, bad_example, checklist, task_prompt, points) VALUES
(11, 6, 1, 'Kaydetme ve Paylaşımı Tetiklemek', 'kaydetme-paylasim-tetikleme',
'Beğeninin ötesine geçip kaydetme ve paylaşım gibi güçlü sinyalleri tetiklemeyi öğreneceksin.', 13,
'## Ne öğreneceksin?\nAlgoritmanın "değerli içerik" sinyali saydığı **kaydetme** ve **paylaşımı** bilinçli olarak tetiklemeyi.\n\n## Neden önemli?\nBeğeni yüzeyseldir; kaydetme "buna sonra döneceğim", paylaşım "bunu biri görmeli" demektir. Bunlar erişimi beğeniden çok büyütür.\n\n## Nasıl uygulanır?\n- **Kaydetme için:** listeler, ipuçları, "sonra lazım olacak" içerikler üret.\n- **Paylaşım için:** ilişkilendirilebilir (relatable) anlar, "bu tam sensin" dedirten içerik.\n- Videoda açıkça hatırlat: "Kaydet, unutma" / "Bunu yaşayan birine gönder".\n\nİçerik amacını "kaydetme" seçtiğinde, sistem başarını beğeniye göre değil kaydetme oranına göre değerlendirir.',
'"Kedini sakinleştiren 5 yöntem" listesi + "Kaydet, lazım olacak" hatırlatması. Kaydetme oranı yükselir.',
'Sadece "beğenirseniz sevinirim" demek. En zayıf sinyali istemiş olursun.',
'İçeriğe kaydetme/paylaşım amacı belirledin\nİçerikte net hatırlatma koydun\nBaşarıyı doğru metrikle ölçüyorsun',
'Kaydetme veya paylaşım almayı hedefleyen bir içerik fikri yaz ve amacını "kaydetme/paylaşım" olarak işaretle.', 13),

(12, 6, 2, 'Yorum Tetikleyici Sorular', 'yorum-tetikleyici-sorular',
'İzleyiciyi yorum yapmaya iten sorular ve etkileşim döngüleri kurmayı öğreneceksin.', 11,
'## Ne öğreneceksin?\nYorumu artıran soru tasarımını ve topluluk döngüsü kurmayı.\n\n## Neden önemli?\nYorumlar hem erişim sinyalidir hem de topluluk bağı kurar. Yorumlara cevap vermek yeni içerik fikri de üretir.\n\n## Nasıl uygulanır?\n- Kapalı uçlu, kolay yanıtlanır soru sor: "Seninki de böyle mi? Evet/Hayır".\n- İkilem sun: "A mı B mi?".\n- İlk yorumu sen sabitle ve tartışmayı başlat.\n- Gelen yorumları bir sonraki içeriğin konusu yap (döngü).',
'"Kediniz sabah kaçta sizi uyandırıyor? 😹" gibi herkesin kolayca cevaplayacağı bir soru. Yorumlar patlar.',
'"Ne düşünüyorsunuz?" gibi belirsiz, cevaplaması yorucu bir soru. Kimse yorum yazmaz.',
'İçeriğe kolay yanıtlanır bir soru ekledin\nİlk yorumu başlatmayı planladın\nYorumları içerik fikrine çevirdin',
'Bir içerik için yorum tetikleyici bir soru yaz ve içerik notlarına ekle.', 11);

-- Modül 7
INSERT INTO lessons (id, module_id, position, title, slug, objective, est_minutes, body, good_example, bad_example, checklist, task_prompt, points) VALUES
(13, 7, 1, 'UGC Nedir ve Markalar Neden Alır?', 'ugc-nedir-markalar-neden-alir',
'UGC kavramını ve markaların bu içerikleri neden satın aldığını öğreneceksin.', 13,
'## Ne öğreneceksin?\n**UGC (User Generated Content / Kullanıcı Üretimi İçerik)**, bir marka için ürettiğin, gerçek kullanıcı gibi görünen içeriktir. Genelde markanın kendi hesabında veya reklamlarında kullanılır.\n\n## Neden önemli?\nUGC, takipçi sayından bağımsız bir gelir kapısıdır. Marka senin kitleni değil, "gerçek kullanıcı" tarzı içeriğini satın alır. Bu yüzden az takipçiyle bile UGC üreticisi olabilirsin.\n\n## Nasıl uygulanır?\n- Reklam gibi değil, samimi bir deneyim gibi çek.\n- Problem → ürün → çözüm akışını göster.\n- Işık, ses ve netlik temel kalite ölçütlerindir.\n\n**Terim:** *Portföy* = markalara gösterdiğin örnek UGC videolarından oluşan vitrin.',
'Bir mama markası için "kedim yemek seçiyordu, bu mamayla değişti" tarzı 30 saniyelik samimi deneyim videosu.',
'Kurumsal, robotik bir reklam metnini kameraya okumak. UGC''nin samimiyet avantajını kaybedersin.',
'UGC ile normal içeriğin farkını anladın\nSamimi deneyim formatını kavradın\nKalite ölçütlerini not aldın',
'Elindeki bir ürünle (gerçek veya örnek) çekebileceğin bir UGC fikri yaz. Robot > UGC Senaryo Üretici ile geliştir.', 13),

(14, 7, 2, 'İlk UGC Portföyünü Kurmak', 'ilk-ugc-portfoy-kurmak',
'Henüz markan yokken bile örnek videolarla ilk UGC portföyünü oluşturmayı öğreneceksin.', 12,
'## Ne öğreneceksin?\nHiç ücretli iş almadan, **örnek (spec) videolarla** portföy kurmayı.\n\n## Neden önemli?\nMarkalar "daha önce ne yaptın?" diye sorar. Portföy, işi almadan önce yeteneğini kanıtlayan vitrindir.\n\n## Nasıl uygulanır?\n1. Evindeki 2-3 ürünü seç (mama, oyuncak, bakım ürünü).\n2. Her biri için farklı formatta örnek UGC çek: problem-çözüm, unboxing, günlük kullanım.\n3. UGC Portföyü modülüne kaydet, "portföyde göster" işaretle.\n4. En iyi 3-5 videoyu profilinde bir öne çıkan olarak sun.',
'3 örnek video: biri unboxing, biri problem-çözüm, biri günlük kullanım. Farklı formatları gösteren temiz bir vitrin.',
'Portföysüz şekilde markalara "bana iş verin" yazmak. İkna edici bir kanıtın olmaz.',
'En az 2 ürün seçtin\nFarklı formatlarda örnek çektin\nPortföy kayıtları oluşturdun',
'İlk UGC portföyün için en az 1 örnek proje kaydını UGC Portföyü sayfasından oluştur.', 12);

-- Modül 8
INSERT INTO lessons (id, module_id, position, title, slug, objective, est_minutes, body, good_example, bad_example, checklist, task_prompt, points) VALUES
(15, 8, 1, 'İlk İletişim: DM ve E-posta', 'ilk-iletisim-dm-eposta',
'Markalarla profesyonel ilk iletişimi kurmayı ve takip mesajı yazmayı öğreneceksin.', 14,
'## Ne öğreneceksin?\nMarkaya ilk DM/e-postayı nasıl yazacağını ve cevap gelmezse nasıl takip edeceğini.\n\n## Neden önemli?\nİlk mesaj, profesyonel algının ilk sınavıdır. Net, kısa ve değer odaklı mesaj cevap alma ihtimalini artırır.\n\n## Nasıl uygulanır? — 4 parçalı mesaj\n1. **Kim olduğun** (tek cümle konumlandırma).\n2. **Neden onlar** (markaya özel 1 detay — gerçekten incelediğini göster).\n3. **Ne sunuyorsun** (net teklif: UGC video / iş birliği).\n4. **Kolay bir sonraki adım** (portföy linki + "uygun mu?").\n\nCevap yoksa 5-7 gün sonra tek bir kibar takip mesajı. Robot > Marka İletişim Üretici tüm bu metinleri hazırlar.',
'"Merhaba, [marka]. Kedi bakımı içeriği üreten [hesap]. X ürününüzü gerçekten kullanıyorum; sizin için 30sn''lik bir UGC deneyim videosu hazırlayabilirim. Örnek portföyüm: [link]. Uygun olur mu?"',
'"Selam, iş birliği yapalım mı?" gibi kişiselleştirilmemiş, değer sunmayan tek satırlık mesaj.',
'4 parçalı mesaj yapısını kurdun\nMarkaya özel 1 detay ekledin\nPortföy linki ve net adım koydun\nTakip planı belirledin',
'Hedeflediğin bir marka için ilk DM veya e-posta metnini yaz. Robot > Marka İletişim Üretici ile üretebilirsin.', 14),

(16, 8, 2, 'Kırmızı Bayraklar: Haklar ve Ücretlendirme', 'kirmizi-bayraklar-haklar-ucret',
'Kullanım hakkı, ham görüntü ve revizyon gibi konularda seni koruyan sınırları öğreneceksin.', 16,
'## Ne öğreneceksin?\nBir iş birliğinde seni geriye götüren **kırmızı bayrakları** tanımayı ve haklarını korumayı.\n\n## Neden önemli?\nYanlış kabul edilen bir madde, aylarca ücretsiz reklam ya da haklarının kaybı anlamına gelebilir. Sınırlar baştan konur.\n\n## Kırmızı bayraklar\n- **Süresiz kullanım hakkını ücretsiz vermek:** Reklam kullanımı süreli ve ücretli olmalı.\n- **Ham görüntüleri ücretsiz teslim:** Ham çekimler ayrı ücretlendirilir.\n- **Brief olmadan çekime başlamak:** Onaylı brief olmadan çekme.\n- **Sınırsız revizyon:** Revizyon sayısını baştan yaz (ör. 2).\n- **Gizli reklam:** İş birliğini gizlemek hem etik dışı hem risklidir; açıkça belirt.\n- **Sağlık iddiaları:** "İyileştirir/tedavi eder" gibi ifadelerden kaçın.\n\n**Not:** Bu sistem hukuki veya veterinerlik tavsiyesi vermez; genel farkındalık kazandırır. Sistem, teklif/brief içinde bu risklerden birini algılarsa seni uyarır.',
'"Reklam kullanımı: 3 ay, [ücret]. Ham görüntü talep edilirse +[ücret]. Revizyon: 2." — sınırları net brief.',
'"Tabii, ürün karşılığı sınırsız süre kullanabilirsiniz, ham görüntüleri de yollarım." demek. Uzun vadeli hak kaybı.',
'Kullanım hakkı süresini/ücretini netleştirdin\nHam görüntü politikanı belirledin\nRevizyon sınırı koydun\nSağlık iddiasından kaçındın',
'Kabul edilebilir sınırlarını (kullanım hakkı, ham görüntü, revizyon) yazıya dök ve İş Birliği Brief şablonunda kullan.', 16);

-- Modül 9
INSERT INTO lessons (id, module_id, position, title, slug, objective, est_minutes, body, good_example, bad_example, checklist, task_prompt, points) VALUES
(17, 9, 1, 'Amaca Göre Ölçüm (KPI)', 'amaca-gore-olcum-kpi',
'İçerik başarısını beğeniye değil, içeriğin amacına göre ölçmeyi öğreneceksin.', 14,
'## Ne öğreneceksin?\nHer içeriği **amacına göre** ölçmeyi. Amaç "kaydetme" ise beğeni değil kaydetme oranı önemlidir.\n\n## Neden önemli?\nYanlış metrik, yanlış kararlar doğurur. İyi giden bir içeriği "az beğeni aldı" diye bırakmak büyük bir hata olur.\n\n## Temel oranlar\n- **Etkileşim oranı** = (beğeni+yorum+kaydet+paylaşım) / erişim.\n- **Kaydetme oranı** = kaydetme / erişim.\n- **Paylaşım oranı** = paylaşım / erişim.\n- **Takipçiye dönüşüm** = yeni takipçi / erişim.\n- **Ortalama izlenme oranı** = ort. izlenme süresi / video süresi.\n\nSistem bu oranları KPI girdiğinde otomatik hesaplar ve içeriği amacına göre değerlendirir.',
'"Bilgilendirici" içeriğini kaydetme oranına göre değerlendirmek; yüksek kaydetme = başarı, düşük beğeni önemli değil.',
'Tüm içerikleri sadece beğeni sayısıyla kıyaslamak ve düşük beğenili ama çok kaydedilen içeriği çöpe atmak.',
'İçeriğin amacını belirledin\nDoğru oranı takip ediyorsun\nKararı metriğe göre veriyorsun',
'Yayınlanmış bir içeriğin sonuçlarını KPI Takibi sayfasından gir; sistem oranları senin için hesaplasın.', 14),

(18, 9, 2, 'Haftalık Değerlendirme ve Gelir Modeli', 'haftalik-degerlendirme-gelir-modeli',
'Haftalık değerlendirme ile ne işe yaradığını görüp gelir modelini kurmayı öğreneceksin.', 13,
'## Ne öğreneceksin?\nHer hafta ne işe yaradığını gözden geçirip bir sonraki haftayı planlamayı ve gelir kapılarını.\n\n## Neden önemli?\nÖlçmeden gelişme olmaz. Haftalık değerlendirme; neyi tekrar edeceğini, neyi bırakacağını ve neyi geliştireceğini netleştirir.\n\n## Gelir modelleri\n- **UGC üretimi:** Markaya video üretimi (takipçiden bağımsız).\n- **Marka iş birlikleri:** Kendi hesabında tanıtım.\n- **Bağlı ürünler / kendi ürünün:** İleri aşama.\n\nÖnce sistem kur, sonra ölç, sonra gelir. Sıra bu.\n\nHaftalık Değerlendirme ekranında cevapların, gelecek hafta için içerik önerilerine dönüşür.',
'Her cuma 10 dakika: en iyi/kötü içerik, en güçlü kanca, gelecek hafta 1 deney. Sürekli iyileşen bir sistem.',
'Hiç değerlendirme yapmadan aynı şeyleri aylarca tekrarlamak ve neden büyümediğini anlamamak.',
'Haftalık değerlendirmeyi doldurdun\nEn iyi/kötü içeriği belirledin\nGelecek hafta için 1 deney seçtin',
'Bu haftanın Haftalık Değerlendirme formunu doldur ve gelecek hafta için 1 deney belirle.', 13);

-- =====================================================================
-- QUİZLER
-- =====================================================================
INSERT INTO quizzes (id, module_id, title, description, pass_score, points) VALUES
(1, 1, 'Temeller ve Konumlandırma Quizi', 'Konumlandırma ve rakip analizi konularını ölçer.', 70, 30),
(2, 4, 'Kanca ve Kısa Video Quizi', 'Kanca yazımı ve kanca-gelişme-sonuç yapısını ölçer.', 70, 30),
(3, 8, 'Marka İş Birlikleri ve Kırmızı Bayraklar Quizi', 'Haklar, ücretlendirme ve risk yönetimini ölçer.', 70, 40),
(4, 9, 'KPI ve Ölçüm Quizi', 'Amaca göre ölçüm ve oran hesaplamalarını ölçer.', 70, 30);

-- Quiz 1 soruları
INSERT INTO quiz_questions (id, quiz_id, position, question_type, question_text, explanation, points) VALUES
(1, 1, 1, 'single', 'İyi bir konumlandırma ifadesi öncelikle neyi netleştirmelidir?', 'Konumlandırma; kime, hangi duyguyu/faydayı, hangi tekrar eden formatla sunduğunu netleştirir.', 1),
(2, 1, 2, 'truefalse', 'Dar bir niş seçmek, genellikle daha sadık bir kitle oluşturur.', 'Doğru. Dar niş, kendini o konuya ait hisseden sadık bir kitle yaratır.', 1),
(3, 1, 3, 'single', 'Rakip analizinde asıl amaç nedir?', 'Amaç kopyalamak değil, beyaz alanı (boşluğu) bulup kendi sesini eklemektir.', 1),
(4, 1, 4, 'multiple', 'Aşağıdakilerden hangileri sağlıklı bir konumlandırmanın parçasıdır? (Birden fazla)', 'Hedef kitle, sunulan duygu/fayda ve ayırt edici yan; konumlandırmanın temel parçalarıdır. "Her konuda içerik" konumlandırmayı zayıflatır.', 1),
(5, 1, 5, 'scenario', 'Yeni bir kedi hesabısın ve büyüme durdu. Profiline bakan biri ne ürettiğini anlamıyor. İlk yapman gereken nedir?', 'Önce konumlandırmayı netleştirmek gerekir; belirsiz konumlandırma büyümeyi durduran ilk nedendir.', 1);

INSERT INTO quiz_answers (question_id, position, answer_text, is_correct, feedback) VALUES
(1, 1, 'Kime, hangi faydayı, hangi tekrar eden formatla sunduğunu', 1, 'Doğru. Konumlandırmanın özü budur.'),
(1, 2, 'Kaç gönderi paylaşacağını', 0, 'Paylaşım sıklığı önemlidir ama konumlandırmanın özü değildir.'),
(1, 3, 'Hangi filtreyi kullanacağını', 0, 'Görsel detaylar konumlandırmanın temeli değildir.'),
(1, 4, 'Kaç takipçin olduğunu', 0, 'Takipçi sayısı bir sonuçtur, konumlandırma değildir.'),
(2, 1, 'Doğru', 1, 'Dar niş sadakati artırır.'),
(2, 2, 'Yanlış', 0, 'Geniş, herkese hitap etme çabası çoğu zaman kimseye ulaşamaz.'),
(3, 1, 'Beyaz alanı bulup kendi sesini eklemek', 1, 'Doğru. İlham al, boşluğu gör, farkını koy.'),
(3, 2, 'En iyi rakibi birebir taklit etmek', 0, 'Birebir taklit ikinci sınıf algı yaratır.'),
(3, 3, 'Rakipleri yorumlarda eleştirmek', 0, 'Bu ne etik ne de faydalıdır.'),
(4, 1, 'Hedef kitle tanımı', 1, 'Evet, temel parçadır.'),
(4, 2, 'Sunulan duygu veya fayda', 1, 'Evet, temel parçadır.'),
(4, 3, 'Ayırt edici yan (fark)', 1, 'Evet, temel parçadır.'),
(4, 4, 'Her konuda içerik üretme sözü', 0, 'Bu konumlandırmayı zayıflatır.'),
(5, 1, 'Konumlandırmayı tek cümlede netleştirmek', 1, 'Doğru. Kök neden çoğunlukla belirsiz konumlandırmadır.'),
(5, 2, 'Hemen reklam vermek', 0, 'Belirsiz konumlandırmayla reklam parayı boşa harcar.'),
(5, 3, 'Günde 10 içerik paylaşmak', 0, 'Nicelik, yön belirsizken işe yaramaz.'),
(5, 4, 'Hesabı kapatıp yeniden açmak', 0, 'Sorun teknik değil, stratejiktir.');

-- Quiz 2 soruları
INSERT INTO quiz_questions (id, quiz_id, position, question_type, question_text, explanation, points) VALUES
(6, 2, 1, 'single', 'Kısa videoda izlenme oranını (retention) belirleyen en önemli faktör nedir?', 'İlk 1-3 saniyedeki kanca, izleyicinin kalıp kalmamasını belirleyen en kritik faktördür.', 1),
(7, 2, 2, 'single', 'Kanca-gelişme-sonuç-CTA yapısında "CTA" neyi ifade eder?', 'CTA, izleyiciyi net bir eyleme yönlendiren çağrıdır (yorum, kaydet, takip).', 1),
(8, 2, 3, 'truefalse', 'Videoya "Merhaba arkadaşlar, bugün sizlerle..." diye başlamak güçlü bir kancadır.', 'Yanlış. Uzun girişler izleyiciyi kaçırır; ilk saniyede durdurmak gerekir.', 1),
(9, 2, 4, 'multiple', 'Aşağıdakilerden hangileri geçerli kanca yaklaşımlarıdır? (Birden fazla)', 'Merak, çatışma, beklenmedik sonuç ve liste geçerli kanca yaklaşımlarıdır.', 1),
(10, 2, 5, 'scenario', 'Bir videon çok iyi çekilmiş ama ilk 3 saniyesi durağan. Ne yaparsın?', 'En güçlü an veya merak cümlesini başa alarak kancayı güçlendirmek gerekir.', 1);

INSERT INTO quiz_answers (question_id, position, answer_text, is_correct, feedback) VALUES
(6, 1, 'İlk 3 saniyedeki kanca', 1, 'Doğru. Kanca retention''ı belirler.'),
(6, 2, 'Videonun toplam süresi', 0, 'Süre tek başına belirleyici değildir.'),
(6, 3, 'Kullanılan filtre', 0, 'Filtre kancanın yerini tutmaz.'),
(6, 4, 'Hashtag sayısı', 0, 'Hashtag retention''ı belirlemez.'),
(7, 1, 'İzleyiciyi net bir eyleme yönlendiren çağrı', 1, 'Doğru.'),
(7, 2, 'Videonun kapak görseli', 0, 'O kapak/thumbnaildir.'),
(7, 3, 'Arka plan müziği', 0, 'Müzik CTA değildir.'),
(8, 1, 'Doğru', 0, 'Uzun giriş kanca değildir.'),
(8, 2, 'Yanlış', 1, 'Doğru cevap: bu zayıf bir açılıştır.'),
(9, 1, 'Merak uyandırma', 1, 'Geçerli bir yaklaşım.'),
(9, 2, 'Çatışma / yaygın yanlışı düzeltme', 1, 'Geçerli bir yaklaşım.'),
(9, 3, 'Beklenmedik sonuçla açma', 1, 'Geçerli bir yaklaşım.'),
(9, 4, 'Uzun bir selamlama yapma', 0, 'Bu kancayı zayıflatır.'),
(10, 1, 'En güçlü anı veya merak cümlesini başa almak', 1, 'Doğru. Kancayı güçlendirir.'),
(10, 2, 'Videoyu olduğu gibi bırakmak', 0, 'Zayıf açılış izlenmeyi düşürür.'),
(10, 3, 'Süreyi 3 dakikaya çıkarmak', 0, 'Uzatmak sorunu büyütür.'),
(10, 4, 'Daha fazla hashtag eklemek', 0, 'Kanca sorununu çözmez.');

-- Quiz 3 soruları (kırmızı bayraklar)
INSERT INTO quiz_questions (id, quiz_id, position, question_type, question_text, explanation, points) VALUES
(11, 3, 1, 'scenario', 'Bir marka ürün göndermeyi teklif ediyor fakat süresiz kullanım hakkı ve ham görüntüleri ücretsiz istiyor. Nasıl cevap vermelisin?', 'Kullanım hakkı süreli ve ücretli olmalı; ham görüntü ayrı ücretlendirilir. Nazikçe sınır koyup teklif sunmalısın.', 1),
(12, 3, 2, 'truefalse', 'Onaylı bir brief olmadan çekime başlamak güvenlidir.', 'Yanlış. Brief onaylanmadan çekime başlamak revizyon ve anlaşmazlık riskidir.', 1),
(13, 3, 3, 'single', 'Sınırsız revizyon talebine karşı en doğru yaklaşım nedir?', 'Revizyon sayısı baştan brief''te netleştirilmelidir (ör. 2).', 1),
(14, 3, 4, 'multiple', 'Aşağıdakilerden hangileri kırmızı bayraktır? (Birden fazla)', 'Süresiz ücretsiz kullanım hakkı, ücretsiz ham görüntü, gizli reklam ve sağlık iddiaları kırmızı bayraklardır.', 1),
(15, 3, 5, 'single', 'İş birliğini takipçilerinden gizlemek (gizli reklam) neden risklidir?', 'Gizli reklam hem güveni zedeler hem de etik/yasal açıdan risklidir; açıkça belirtilmelidir.', 1);

INSERT INTO quiz_answers (question_id, position, answer_text, is_correct, feedback) VALUES
(11, 1, 'Kullanım hakkını süreli/ücretli hale getirip ham görüntü için ayrı ücret öneren nazik bir karşı teklif sunmak', 1, 'Doğru. Sınırlarını koruyup profesyonel bir teklif verirsin.'),
(11, 2, 'Hemen kabul etmek, ürün bedava geliyor çünkü', 0, 'Uzun vadeli hak kaybı yaşarsın.'),
(11, 3, 'Cevap vermeyip teklifi görmezden gelmek', 0, 'İletişimi kapatmak fırsatı da kaybettirir; müzakere edilebilir.'),
(11, 4, 'Talebi kabul edip fazladan 10 revizyon da teklif etmek', 0, 'Bu durumunu daha da kötüleştirir.'),
(12, 1, 'Doğru', 0, 'Brief olmadan çekmek risklidir.'),
(12, 2, 'Yanlış', 1, 'Doğru cevap: önce brief onaylanmalı.'),
(13, 1, 'Revizyon sayısını brief''te baştan belirlemek (ör. 2)', 1, 'Doğru.'),
(13, 2, 'Marka memnun olana kadar sınırsız revizyon yapmak', 0, 'Bu emeğini sömürtür.'),
(13, 3, 'Hiç revizyon kabul etmemek', 0, 'Makul revizyon normaldir; sınır koymak esastır.'),
(14, 1, 'Süresiz kullanım hakkını ücretsiz vermek', 1, 'Kırmızı bayrak.'),
(14, 2, 'Ham görüntüleri ücretsiz teslim etmek', 1, 'Kırmızı bayrak.'),
(14, 3, 'Sağlık/tedavi iddiaları kullanmak', 1, 'Kırmızı bayrak.'),
(14, 4, 'Revizyon sayısını brief''te netleştirmek', 0, 'Bu doğru bir uygulamadır, kırmızı bayrak değildir.'),
(15, 1, 'Güveni zedeler ve etik/yasal risk taşır', 1, 'Doğru.'),
(15, 2, 'Hiçbir riski yoktur', 0, 'Gizli reklamın ciddi riskleri vardır.'),
(15, 3, 'Sadece takipçi kaybettirir', 0, 'Risk sadece takipçi kaybıyla sınırlı değildir.');

-- Quiz 4 soruları (KPI)
INSERT INTO quiz_questions (id, quiz_id, position, question_type, question_text, explanation, points) VALUES
(16, 4, 1, 'single', 'İçerik amacı "kaydetme" olan bir videoyu neye göre değerlendirmelisin?', 'Amaç kaydetme ise başarı kaydetme oranıyla ölçülür, beğeniyle değil.', 1),
(17, 4, 2, 'single', 'Etkileşim oranı nasıl hesaplanır?', 'Etkileşim oranı = (beğeni+yorum+kaydetme+paylaşım) / erişim.', 1),
(18, 4, 3, 'truefalse', 'Başarıyı yalnızca beğeni sayısıyla ölçmek doğru bir yaklaşımdır.', 'Yanlış. Beğeni yüzeysel bir sinyaldir; amaca göre metrik seçilmelidir.', 1),
(19, 4, 4, 'multiple', 'Aşağıdakilerden hangileri algoritmanın güçlü değer sinyalleri sayılır? (Birden fazla)', 'Kaydetme ve paylaşım, beğeniden daha güçlü değer sinyalleridir.', 1),
(20, 4, 5, 'single', 'Ortalama izlenme oranı (retention) neyi ölçer?', 'Ortalama izlenme süresinin video süresine oranını; yani izleyicinin ne kadar kaldığını.', 1);

INSERT INTO quiz_answers (question_id, position, answer_text, is_correct, feedback) VALUES
(16, 1, 'Kaydetme oranına göre', 1, 'Doğru. Amaç neyse metrik odur.'),
(16, 2, 'Sadece beğeni sayısına göre', 0, 'Amaç kaydetme iken beğeni yanıltır.'),
(16, 3, 'Takipçi sayısına göre', 0, 'Tek bir içeriğin başarısı bununla ölçülmez.'),
(17, 1, '(Beğeni+yorum+kaydetme+paylaşım) / erişim', 1, 'Doğru.'),
(17, 2, 'Beğeni / takipçi sayısı', 0, 'Bu etkileşim oranının tanımı değildir.'),
(17, 3, 'Yorum / paylaşım', 0, 'Eksik ve yanlış bir formül.'),
(18, 1, 'Doğru', 0, 'Beğeni tek başına yeterli değildir.'),
(18, 2, 'Yanlış', 1, 'Doğru cevap: amaca göre ölçmek gerekir.'),
(19, 1, 'Kaydetme', 1, 'Güçlü değer sinyali.'),
(19, 2, 'Paylaşım', 1, 'Güçlü değer sinyali.'),
(19, 3, 'Beğeni', 0, 'Görece yüzeysel bir sinyaldir.'),
(20, 1, 'İzleyicinin videoda ne kadar kaldığını', 1, 'Doğru.'),
(20, 2, 'Kaç kişinin beğendiğini', 0, 'O beğeni sayısıdır.'),
(20, 3, 'Kaç hashtag kullanıldığını', 0, 'Alakasız.');

-- =====================================================================
-- GÖREV ŞABLONLARI — GÜNLÜK ÖNERİLER
-- =====================================================================
INSERT INTO task_templates (program, day_no, module_id, title, description, category, priority, est_minutes, output_hint, position) VALUES
('daily', NULL, NULL, 'Bir içerik fikri üret', 'İçerik Robotu > Hızlı Fikir Üretici ile en az 1 yeni fikir çıkar ve kütüphaneye kaydet.', 'icerik', 'yuksek', 15, 'Kaydedilmiş 1 içerik fikri', 1),
('daily', NULL, NULL, 'Bir dersi tamamla', 'Yol haritanda kaldığın yerden 1 ders tamamla ve çıktı görevini yap.', 'egitim', 'orta', 20, 'Tamamlanmış ders + çıktı', 2),
('daily', NULL, NULL, '3 rakip içeriği incele', 'Nişinden 3 içerik izle, kancalarını not al.', 'arastirma', 'dusuk', 15, '3 kanca notu', 3),
('daily', NULL, NULL, 'Yorumlara yanıt ver', 'Son içeriklerinin yorumlarını yanıtla, 1 yorumu içerik fikrine çevir.', 'topluluk', 'orta', 10, 'Yorumlardan 1 fikir', 4),
('daily', NULL, NULL, 'Çekim stoğunu kontrol et', 'Yayına hazır içerik sayını kontrol et; azaldıysa çekim planı yap.', 'uretim', 'orta', 10, 'Güncel stok durumu', 5),
('daily', NULL, NULL, 'Gün sonu değerlendirmesi yap', 'Bugünkü Görevler sayfasından gün sonu değerlendirmeni doldur.', 'degerlendirme', 'dusuk', 5, 'Doldurulmuş değerlendirme', 6);

-- =====================================================================
-- İLK 7 GÜN PROGRAMI
-- =====================================================================
INSERT INTO task_templates (program, day_no, module_id, title, description, category, priority, est_minutes, output_hint, position) VALUES
-- Gün 1
('seven_day', 1, 1, 'Marka konumlandırmanı yaz', 'Tek cümlelik konumlandırma ifadeni oluştur (kim için, hangi duygu, hangi format).', 'strateji', 'yuksek', 20, 'Net marka konumlandırması', 1),
('seven_day', 1, 1, 'İçerik dilini ve tonunu belirle', 'Marka tonunu (samimi, eğlenceli, bilgilendirici vb.) ve içerik dilini kararlaştır.', 'strateji', 'orta', 10, 'Belirlenmiş ton', 2),
-- Gün 2
('seven_day', 2, 2, 'Profilini güncelle', 'İsim alanı + 3 satır biyografi + net CTA yaz ve uygula.', 'profil', 'yuksek', 25, 'Güncellenmiş profil', 1),
('seven_day', 2, 2, 'Öne çıkan hikâye sistemini kur', 'En az 3 öne çıkan planla (Başla, Hakkında, İş birlikleri).', 'profil', 'orta', 20, 'Hikâye öne çıkan sistemi', 2),
-- Gün 3
('seven_day', 3, 3, 'İçerik sütunlarını belirle', '3-5 içerik sütunu oluştur ve İçerik Sütunları sayfasına ekle.', 'strateji', 'yuksek', 25, 'İlk içerik serileri / sütunlar', 1),
('seven_day', 3, 5, 'İlk çekim listeni hazırla', 'Toplu çekim için en az 3 içeriklik liste çıkar.', 'uretim', 'orta', 15, 'Çekim listesi', 2),
-- Gün 4
('seven_day', 4, 4, 'İlk Reels senaryonu yaz', 'Robot > Reels Senaryo Üretici ile kanca-gelişme-sonuç-CTA senaryosu üret.', 'uretim', 'yuksek', 25, 'İlk Reels senaryosu', 1),
('seven_day', 4, 4, 'İkinci Reels senaryonu hazırla', 'Farklı bir sütundan ikinci senaryonu oluştur.', 'uretim', 'orta', 20, 'İkinci senaryo', 2),
-- Gün 5
('seven_day', 5, 4, 'İlk iki Reels içeriğini çek ve yayınla', 'Hazırladığın senaryoları çek, kurgula ve en az 2 Reels yayınla.', 'uretim', 'yuksek', 60, 'En az iki yayınlanmış Reels', 1),
('seven_day', 5, 5, 'Çekilmiş içerik stoğu oluştur', 'Aynı günde ekstra 1-2 içerik daha çekip stoğa al.', 'uretim', 'orta', 30, 'Çekilmiş içerik stoğu', 2),
-- Gün 6
('seven_day', 6, 7, 'Basit UGC portföy taslağı oluştur', 'Evindeki bir ürünle 1 örnek UGC fikri/kaydı oluştur.', 'ugc', 'orta', 30, 'Basit UGC portföy taslağı', 1),
('seven_day', 6, 8, 'Marka araştırma listesi çıkar', 'En az 5 uygun markayı Marka Araştırması sayfasına ekle.', 'marka', 'yuksek', 30, 'Marka araştırma listesi', 2),
-- Gün 7
('seven_day', 7, 8, 'İlk DM ve e-posta şablonunu hazırla', 'Robot > Marka İletişim Üretici ile ilk DM ve e-posta metnini oluştur.', 'marka', 'yuksek', 25, 'İlk DM + e-posta şablonu', 1),
('seven_day', 7, 9, 'KPI takip sistemini kur', 'Yayınladığın içeriklerin ilk KPI kayıtlarını KPI Takibi sayfasına gir.', 'analiz', 'orta', 20, 'KPI takip sistemi', 2);

-- =====================================================================
-- İÇERİK SÜTUNU ŞABLONLARI (is_template=1, user_id=NULL)
-- =====================================================================
INSERT INTO content_pillars (user_id, name, purpose, target_audience, weekly_freq, examples, color, is_template) VALUES
(NULL, 'Eğlenceli Anlar', 'Hızlı gülümseten, paylaşılabilir klipler', 'Genel kitle', 2, 'Komik tepkiler, beklenmedik anlar', '#e17055', 1),
(NULL, 'Günlük Yaşam', 'Karakteri ve arka plan hikâyesini tanıtmak', 'Sadık takipçiler', 1, 'Sabah rutini, gün içi anlar', '#0984e3', 1),
(NULL, 'Bilgilendirici İçerik', 'Fayda ve güven oluşturmak (kaydetme almak)', 'Yeni kedi sahipleri', 1, 'Bakım ipuçları, sık hatalar', '#00b894', 1),
(NULL, 'Ürün Deneyimleri', 'UGC ve marka iş birliği zemini hazırlamak', 'Satın alma niyeti olanlar', 1, 'Mama denemesi, oyuncak testi', '#6c5ce7', 1),
(NULL, 'Hikâye Anlatımı', 'Duygusal bağ kurmak', 'Topluluk', 1, 'Mini hikâyeler, dönüşüm anları', '#fdcb6e', 1),
(NULL, 'Trend Uyarlamaları', 'Erişimi artırmak (ölçülü kullanılmalı)', 'Keşfet kitlesi', 1, 'Popüler ses/format uyarlaması', '#fd79a8', 1),
(NULL, 'Topluluk İçerikleri', 'Etkileşim ve aidiyet', 'Aktif takipçiler', 1, 'Soru-cevap, takipçi paylaşımları', '#00cec9', 1),
(NULL, 'UGC Örnekleri', 'Marka vitrini oluşturmak', 'Markalar', 1, 'Problem-çözüm, unboxing', '#a29bfe', 1),
(NULL, 'Marka İş Birlikleri', 'Gelir üretmek', 'Anlaşmalı markalar', 1, 'Sponsorlu tanıtım (açık şekilde)', '#636e72', 1);

-- =====================================================================
-- PROMPT ŞABLONLARI (İÇERİK ROBOTU)
-- =====================================================================
INSERT INTO prompt_templates (tool_key, name, system_prompt, user_prompt, variables, version, is_active) VALUES
('quick_ideas', 'Hızlı Fikir Üretici',
'Sen deneyimli bir sosyal medya içerik stratejistisin. Türkçe, uygulanabilir ve nişe uygun içerik fikirleri üretirsin. Yasaklı kelimeleri kullanma ve sağlık/tedavi iddialarından kaçın.',
'Hesap: {{account_name}} ({{content_category}}). Karakter: {{pet_name}}. Platform: {{platform}}. Hedef kitle: {{target_audience}}. Marka tonu: {{brand_tone}}. Konu: {{topic}}. Amaç: {{content_goal}}.\n\n10 adet özgün içerik fikri üret. Her fikir tek satır, çekici ve uygulanabilir olsun. JSON döndür: {"ideas":["...","..."]}',
'account_name,pet_name,content_category,platform,target_audience,brand_tone,topic,content_goal', 1, 1),

('reels_script', 'Reels Senaryo Üretici',
'Sen kısa video uzmanısın. Kanca-gelişme-sonuç-CTA yapısında, ilk 3 saniyede durduran güçlü senaryolar yazarsın. Türkçe yaz. Sağlık iddialarından kaçın.',
'Hesap: {{account_name}} / {{pet_name}}. Platform: {{platform}}. Süre: {{duration}} sn. Konu: {{topic}}. Amaç: {{content_goal}}. Ton: {{brand_tone}}. CTA hedefi: {{cta}}.\n\nJSON döndür: {"title":"","hooks":["","",""],"best_hook":"","script":{"hook":"","build":"","payoff":"","cta":""},"shots":["sahne 1","sahne 2"],"on_screen_text":["",""],"voiceover":"","caption":"","hashtags":["",""],"music":"","duration_estimate":"","edit_notes":"","risks":""}',
'account_name,pet_name,platform,duration,topic,content_goal,brand_tone,cta', 1, 1),

('hook_generator', 'Kanca Üretici',
'Sen kanca (hook) uzmanısın. Farklı psikolojik yaklaşımlarla güçlü, ilk 3 saniyelik kancalar üretirsin. Türkçe yaz.',
'Konu: {{topic}}. Platform: {{platform}}. Hedef kitle: {{target_audience}}. Karakter: {{pet_name}}.\n\nŞu yaklaşımların her biri için birer kanca üret: merak, çatışma, beklenmedik sonuç, hata, liste, hikâye, meydan okuma, öncesi-sonrası. JSON döndür: {"hooks":[{"approach":"merak","text":""}, ...], "best_hook":""}',
'topic,platform,target_audience,pet_name', 1, 1),

('caption_generator', 'Caption Üretici',
'Sen sosyal medya metin yazarısın. Kısa, orta ve uzun caption seçenekleri üretirsin. Türkçe yaz.',
'Konu: {{topic}}. Platform: {{platform}}. Amaç: {{content_goal}}. Ton: {{brand_tone}}. CTA: {{cta}}.\n\nJSON döndür: {"short":"","medium":"","long":"","hashtags":["",""],"comment_starter":""}',
'topic,platform,content_goal,brand_tone,cta', 1, 1),

('thirty_day_plan', '30 Günlük İçerik Planı',
'Sen içerik planlama uzmanısın. İçerik sütunlarını dengeli dağıtan takvimler kurarsın. Türkçe yaz.',
'Hesap: {{account_name}} ({{content_category}}). Haftalık paylaşım hedefi: {{weekly_post_goal}}. Sütunlar: {{pillars}}. Ton: {{brand_tone}}.\n\n30 günlük dengeli bir plan üret. JSON döndür: {"plan":[{"day":1,"pillar":"","title":"","goal":"","format":""}, ...]}',
'account_name,content_category,weekly_post_goal,pillars,brand_tone', 1, 1),

('weekly_shoot_plan', 'Haftalık Çekim Planı',
'Sen üretim planlama uzmanısın. Tek çekim gününde birden çok içerik üretmeyi optimize edersin. Türkçe yaz.',
'Hesap: {{account_name}} / {{pet_name}}. Çekim ortamı: {{setting}}. Sütunlar: {{pillars}}. Hedef adet: {{count}}.\n\nTek günde çekilecek içeriklerin listesini üret. JSON döndür: {"shots":[{"title":"","pillar":"","setup":"","props":"","note":""}, ...]}',
'account_name,pet_name,setting,pillars,count', 1, 1),

('content_series', 'İçerik Serisi Üretici',
'Sen seri içerik tasarımcısısın. Aynı başlık altında en az 10 bölümlük tekrar edilebilir seriler kurarsın. Türkçe yaz.',
'Hesap: {{account_name}} / {{pet_name}}. Konu: {{topic}}. Platform: {{platform}}.\n\nEn az 10 bölümlük bir seri tasarla. JSON döndür: {"series_title":"","format":"","episodes":[{"no":1,"title":"","hook":""}, ...]}',
'account_name,pet_name,topic,platform', 1, 1),

('ugc_script', 'UGC Senaryo Üretici',
'Sen UGC (kullanıcı üretimi içerik) uzmanısın. Samimi, gerçek kullanıcı gibi görünen reklam senaryoları yazarsın. Abartılı sağlık iddialarından kaçınırsın. Türkçe yaz.',
'Marka: {{brand}}. Ürün: {{product}}. Format: {{ugc_format}}. Karakter: {{pet_name}}. Hedef kitle: {{target_audience}}. Amaç: {{content_goal}}.\n\nJSON döndür: {"format":"","script":{"hook":"","problem":"","solution":"","proof":"","cta":""},"shots":["",""],"on_screen_text":["",""],"risks":""}',
'brand,product,ugc_format,pet_name,target_audience,content_goal', 1, 1),

('brand_message', 'Marka İletişim Üretici',
'Sen profesyonel bir içerik üreticisi adına marka iletişimi yazarsın. Net, kısa, değer odaklı ve haklarını koruyan metinler üretirsin. Türkçe yaz.',
'Mesaj türü: {{message_type}}. Hesap: {{account_name}} ({{content_category}}). Marka: {{brand}}. Teklif/bağlam: {{context}}.\n\nİstenen türde profesyonel bir metin üret. Eğer türde hak/ücret pazarlığı varsa sınırları koru. JSON döndür: {"subject":"","message":"","tips":["",""]}',
'message_type,account_name,content_category,brand,context', 1, 1),

('content_converter', 'İçerik Dönüştürücü',
'Sen içerik yeniden kullanım uzmanısın. Bir formatı başka formatlara dönüştürürsün. Türkçe yaz.',
'Kaynak içerik: {{source_content}}. Hedef format: {{target_format}}. Platform: {{platform}}.\n\nKaynağı hedef formata dönüştür. JSON döndür: {"target_format":"","result":"","notes":""}',
'source_content,target_format,platform', 1, 1);
