<?php
/**
 * routes.php — Uygulama yönlendirme tablosu.
 * $router değişkeni index.php'den gelir.
 */

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\OnboardingController;
use App\Controllers\DashboardController;
use App\Controllers\ProfileController;
use App\Controllers\LearningController;
use App\Controllers\QuizController;
use App\Controllers\TaskController;
use App\Controllers\RobotController;
use App\Controllers\ContentController;
use App\Controllers\CalendarController;
use App\Controllers\PillarController;
use App\Controllers\BrandController;
use App\Controllers\BriefController;
use App\Controllers\UgcController;
use App\Controllers\KpiController;
use App\Controllers\NotificationController;
use App\Controllers\SettingsController;
use App\Controllers\HomeController;
use App\Controllers\Admin\AdminController;

/** @var \App\Core\Router $router */

// ---- Genel ----
$router->get('/', [HomeController::class, 'index']);

// ---- Kimlik doğrulama ----
$router->get('/login', [AuthController::class, 'showLogin'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest']);
$router->get('/logout', [AuthController::class, 'logout']);
$router->get('/forgot-password', [AuthController::class, 'showForgot'], ['guest']);
$router->post('/forgot-password', [AuthController::class, 'forgot'], ['guest']);
$router->get('/reset-password', [AuthController::class, 'showReset'], ['guest']);
$router->post('/reset-password', [AuthController::class, 'reset'], ['guest']);

// ---- Onboarding ----
$router->get('/onboarding', [OnboardingController::class, 'index'], ['auth']);
$router->post('/onboarding', [OnboardingController::class, 'save'], ['auth']);
$router->get('/onboarding/summary', [OnboardingController::class, 'summary'], ['auth']);

// ---- Dashboard ----
$router->get('/dashboard', [DashboardController::class, 'index'], ['auth', 'onboarded']);

// ---- Profil ----
$router->get('/profile', [ProfileController::class, 'index'], ['auth']);
$router->post('/profile', [ProfileController::class, 'update'], ['auth']);
$router->post('/profile/password', [ProfileController::class, 'changePassword'], ['auth']);

// ---- Eğitim / Yol haritası ----
$router->get('/roadmap', [LearningController::class, 'roadmap'], ['auth', 'onboarded']);
$router->get('/guide', [LearningController::class, 'modules'], ['auth', 'onboarded']);
$router->get('/modules/{id}', [LearningController::class, 'module'], ['auth', 'onboarded']);
$router->get('/lessons/{id}', [LearningController::class, 'lesson'], ['auth', 'onboarded']);
$router->post('/lessons/{id}/complete', [LearningController::class, 'complete'], ['auth']);
$router->post('/lessons/{id}/progress', [LearningController::class, 'saveProgress'], ['auth']);
$router->post('/lessons/{id}/note', [LearningController::class, 'saveNote'], ['auth']);
$router->get('/notes', [LearningController::class, 'notes'], ['auth', 'onboarded']);
$router->post('/notes/{id}/delete', [LearningController::class, 'deleteNote'], ['auth']);

// ---- Quizler ----
$router->get('/quizzes', [QuizController::class, 'index'], ['auth', 'onboarded']);
$router->get('/quizzes/{id}', [QuizController::class, 'show'], ['auth', 'onboarded']);
$router->post('/quizzes/{id}/submit', [QuizController::class, 'submit'], ['auth']);
$router->get('/attempts/{id}', [QuizController::class, 'result'], ['auth', 'onboarded']);

// ---- Görevler ----
$router->get('/tasks', [TaskController::class, 'index'], ['auth', 'onboarded']);
$router->post('/tasks', [TaskController::class, 'store'], ['auth']);
$router->post('/tasks/{id}/status', [TaskController::class, 'updateStatus'], ['auth']);
$router->post('/tasks/{id}/delete', [TaskController::class, 'delete'], ['auth']);
$router->get('/seven-day', [TaskController::class, 'sevenDay'], ['auth', 'onboarded']);
$router->post('/seven-day/start', [TaskController::class, 'startSevenDay'], ['auth']);
$router->post('/reflection', [TaskController::class, 'saveReflection'], ['auth']);

// ---- İçerik Robotu ----
$router->get('/robot', [RobotController::class, 'index'], ['auth', 'onboarded']);
$router->get('/robot/{tool}', [RobotController::class, 'tool'], ['auth', 'onboarded']);
$router->post('/robot/generate', [RobotController::class, 'generate'], ['auth']);

// ---- İçerik ----
$router->get('/ideas', [ContentController::class, 'ideas'], ['auth', 'onboarded']);
$router->get('/scripts', [ContentController::class, 'scripts'], ['auth', 'onboarded']);
$router->get('/library', [ContentController::class, 'library'], ['auth', 'onboarded']);
$router->post('/content/idea', [ContentController::class, 'storeIdea'], ['auth']);
$router->post('/content/script/save', [ContentController::class, 'saveScript'], ['auth']);
$router->get('/content/script/{id}', [ContentController::class, 'showScript'], ['auth', 'onboarded']);
$router->post('/content/script/{id}/update', [ContentController::class, 'updateScript'], ['auth']);
$router->post('/content/script/{id}/delete', [ContentController::class, 'deleteScript'], ['auth']);
$router->post('/content/idea/{id}/delete', [ContentController::class, 'deleteIdea'], ['auth']);
$router->post('/content/idea/{id}/to-calendar', [ContentController::class, 'ideaToCalendar'], ['auth']);
$router->post('/content/idea/{id}/to-task', [ContentController::class, 'ideaToTask'], ['auth']);

// ---- Takvim / Kanban ----
$router->get('/calendar', [CalendarController::class, 'index'], ['auth', 'onboarded']);
$router->get('/kanban', [CalendarController::class, 'kanban'], ['auth', 'onboarded']);
$router->post('/calendar', [CalendarController::class, 'store'], ['auth']);
$router->post('/calendar/{id}/update', [CalendarController::class, 'update'], ['auth']);
$router->post('/calendar/{id}/status', [CalendarController::class, 'updateStatus'], ['auth']);
$router->post('/calendar/{id}/delete', [CalendarController::class, 'delete'], ['auth']);

// ---- İçerik Sütunları ----
$router->get('/pillars', [PillarController::class, 'index'], ['auth', 'onboarded']);
$router->post('/pillars', [PillarController::class, 'store'], ['auth']);
$router->post('/pillars/import', [PillarController::class, 'importTemplates'], ['auth']);
$router->post('/pillars/{id}/delete', [PillarController::class, 'delete'], ['auth']);

// ---- Markalar ----
$router->get('/brands', [BrandController::class, 'index'], ['auth', 'onboarded']);
$router->post('/brands', [BrandController::class, 'store'], ['auth']);
$router->get('/brands/followups', [BrandController::class, 'followups'], ['auth', 'onboarded']);
$router->get('/brands/{id}', [BrandController::class, 'show'], ['auth', 'onboarded']);
$router->post('/brands/{id}/update', [BrandController::class, 'update'], ['auth']);
$router->post('/brands/{id}/delete', [BrandController::class, 'delete'], ['auth']);

// ---- Briefler ----
$router->get('/briefs', [BriefController::class, 'index'], ['auth', 'onboarded']);
$router->post('/briefs', [BriefController::class, 'store'], ['auth']);
$router->get('/briefs/{id}', [BriefController::class, 'show'], ['auth', 'onboarded']);
$router->post('/briefs/{id}/update', [BriefController::class, 'update'], ['auth']);
$router->post('/briefs/{id}/approve', [BriefController::class, 'approve'], ['auth']);
$router->post('/briefs/{id}/delete', [BriefController::class, 'delete'], ['auth']);

// ---- UGC ----
$router->get('/ugc', [UgcController::class, 'index'], ['auth', 'onboarded']);
$router->post('/ugc', [UgcController::class, 'store'], ['auth']);
$router->post('/ugc/{id}/delete', [UgcController::class, 'delete'], ['auth']);

// ---- KPI / Analiz ----
$router->get('/kpi', [KpiController::class, 'index'], ['auth', 'onboarded']);
$router->post('/kpi', [KpiController::class, 'store'], ['auth']);
$router->get('/weekly-review', [KpiController::class, 'weekly'], ['auth', 'onboarded']);
$router->post('/weekly-review', [KpiController::class, 'saveWeekly'], ['auth']);
$router->get('/reports', [KpiController::class, 'reports'], ['auth', 'onboarded']);

// ---- Bildirimler ----
$router->get('/notifications', [NotificationController::class, 'index'], ['auth']);
$router->post('/notifications/{id}/read', [NotificationController::class, 'markRead'], ['auth']);
$router->post('/notifications/read-all', [NotificationController::class, 'markAllRead'], ['auth']);

// ---- Ayarlar ----
$router->get('/settings', [SettingsController::class, 'index'], ['auth']);
$router->post('/settings', [SettingsController::class, 'update'], ['auth']);

// ---- Yönetim Paneli ----
$router->get('/admin', [AdminController::class, 'dashboard'], ['admin']);
$router->get('/admin/users', [AdminController::class, 'users'], ['admin']);
$router->post('/admin/users', [AdminController::class, 'createUser'], ['admin']);
$router->post('/admin/users/{id}/toggle', [AdminController::class, 'toggleUser'], ['admin']);
$router->get('/admin/modules', [AdminController::class, 'modules'], ['admin']);
$router->post('/admin/modules/new', [AdminController::class, 'newModule'], ['admin']);
$router->get('/admin/modules/{id}', [AdminController::class, 'editModule'], ['admin']);
$router->post('/admin/modules/{id}', [AdminController::class, 'saveModule'], ['admin']);
$router->post('/admin/modules/{id}/add-lesson', [AdminController::class, 'addLesson'], ['admin']);
$router->get('/admin/lessons/{id}', [AdminController::class, 'editLesson'], ['admin']);
$router->post('/admin/lessons/{id}', [AdminController::class, 'saveLesson'], ['admin']);
$router->get('/admin/prompts', [AdminController::class, 'prompts'], ['admin']);
$router->get('/admin/prompts/{id}', [AdminController::class, 'editPrompt'], ['admin']);
$router->post('/admin/prompts/{id}', [AdminController::class, 'savePrompt'], ['admin']);
$router->get('/admin/ai', [AdminController::class, 'aiSettings'], ['admin']);
$router->post('/admin/ai', [AdminController::class, 'saveAiSettings'], ['admin']);
$router->get('/admin/settings', [AdminController::class, 'settings'], ['admin']);
$router->post('/admin/settings', [AdminController::class, 'saveSettings'], ['admin']);
