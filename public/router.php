<?php
declare(strict_types=1);

use App\Config\AppConfig;
use App\Config\Database;
use App\Controller\AuthController;
use App\Controller\AvailabilityController;
use App\Controller\CourseController;
use App\Controller\ImportController;
use App\Controller\ReportController;
use App\Controller\RoomController;
use App\Controller\ScheduleController;
use App\Controller\StudentGroupController;
use App\Controller\TeacherController;
use App\Repository\AvailabilityRepository;
use App\Repository\CourseRepository;
use App\Repository\ReportRepository;
use App\Repository\RoomRepository;
use App\Repository\ScheduleRepository;
use App\Repository\StudentGroupRepository;
use App\Repository\TeacherRepository;
use App\Repository\UserRepository;
use App\Service\AuthService;
use App\Service\ConflictCheckerService;
use App\Service\CourseImportService;
use App\Service\CourseService;
use App\Service\RoomService;
use App\Service\ScheduleViewService;
use App\Service\SchedulerService;
use App\Service\StudentGroupService;
use App\Service\TeacherService;

$path = (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// PHP'nin yerleşik sunucusunda CSS/JS gibi dosyaları sunucunun kendisi versin
if (PHP_SAPI === 'cli-server') {
    $file = realpath(__DIR__ . $path);
    if ($file && str_starts_with($file, __DIR__ . DIRECTORY_SEPARATOR) && is_file($file) && !str_ends_with($file, '.php')) {
        return false;
    }
} else {
    // Apache/WAMP: proje alt klasördeyse (ör. /dpo/public) o öneki at
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    $path = substr($path, strlen($base));
}
$uri    = rtrim($path, '/');
$method = $_SERVER['REQUEST_METHOD'];

// Composer kuruluysa onun yükleyicisi, değilse aynı işi yapan küçük yükleyici.
// Uygulamanın çalışmak için dış pakete ihtiyacı yoktur.
if (is_file(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
} else {
    spl_autoload_register(function (string $class): void {
        if (str_starts_with($class, 'App\\')) {
            require __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        }
    });
}
AppConfig::loadEnv();

// Ana sayfa → UI
if ($method === 'GET' && ($uri === '' || $uri === '/index.php')) {
    include __DIR__ . '/index.html';
    return;
}

function fail(int $status, string $message): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

set_exception_handler(function (\Throwable $e) {
    // 23000: yabancı anahtar / benzersizlik ihlali
    if ($e instanceof \PDOException && $e->getCode() === '23000') {
        fail(409, 'İşlem yapılamadı: bu kayıt başka kayıtlarla ilişkili ya da aynısı zaten var.');
    }
    error_log((string)$e); // ayrıntı yalnızca sunucu günlüğüne
    fail(500, $e instanceof \PDOException
        ? 'Veritabanı hatası. MySQL çalışıyor mu, port doğru mu, "php bin/setup-db.php" çalıştırıldı mı?'
        : 'Sunucuda beklenmeyen bir hata oluştu.');
});

// ─── Oturum, yetki, CSRF ──────────────────────────────────────────────────────
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict', 'use_strict_mode' => true]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

$public = in_array($uri, ['/api/auth/me', '/api/auth/login', '/api/auth/register'], true);
$user   = $_SESSION['user'] ?? null;

if ($method !== 'GET' && !hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    fail(403, 'Güvenlik anahtarı geçersiz. Sayfayı yenileyip tekrar deneyin.');
}
if (!$public && !$user) {
    fail(401, 'Önce giriş yapmalısınız.');
}
// Değiştiren her işlem yönetici ister
if (!$public && $method !== 'GET' && $uri !== '/api/auth/logout' && $user['role'] !== 'admin') {
    fail(403, 'Bu işlem için yönetici yetkisi gerekiyor.');
}
if ($method === 'GET') {
    session_write_close();
}

// ─── Bağımlılıklar ────────────────────────────────────────────────────────────
$teacherRepo  = new TeacherRepository();
$roomRepo     = new RoomRepository();
$groupRepo    = new StudentGroupRepository();
$courseRepo   = new CourseRepository();
$availRepo    = new AvailabilityRepository();
$scheduleRepo = new ScheduleRepository();
$pdo          = Database::connection(); // kullanıcılar ve raporlar yalnızca MySQL'de

$conflictChecker = new ConflictCheckerService($courseRepo, $roomRepo, $availRepo, $scheduleRepo);
$scheduler       = new SchedulerService($courseRepo, $roomRepo, $availRepo, $scheduleRepo, $teacherRepo);
$viewService     = new ScheduleViewService($scheduleRepo, $courseRepo, $teacherRepo, $roomRepo, $groupRepo);
$courseService   = new CourseService($courseRepo, $teacherRepo, $groupRepo);
$importPdo       = AppConfig::env('STORAGE', 'mysql') === 'json' ? null : $pdo;

$auth     = new AuthController(new AuthService(new UserRepository($pdo)));
$teachers = new TeacherController(new TeacherService($teacherRepo));
$courses  = new CourseController($courseService);
$rooms    = new RoomController($roomRepo, new RoomService($roomRepo));
$groups   = new StudentGroupController($groupRepo, new StudentGroupService($groupRepo));
$schedule = new ScheduleController($scheduler, $viewService, $conflictChecker, $courseRepo, $scheduleRepo, $roomRepo);
$avail    = new AvailabilityController($availRepo, $teacherRepo);
$report   = new ReportController(new ReportRepository($pdo), $scheduleRepo);
$import   = new ImportController(new CourseImportService($courseService, $teacherRepo, $groupRepo, $importPdo));

// ─── Rotalar ──────────────────────────────────────────────────────────────────
$routes = [
    ['GET',  '/api/auth/me',       $auth->me(...)],
    ['POST', '/api/auth/login',    $auth->login(...)],
    ['POST', '/api/auth/register', $auth->register(...)],
    ['POST', '/api/auth/logout',   $auth->logout(...)],

    ['GET',  '/api/schedule',            $schedule->index(...)],
    ['POST', '/api/schedule/generate',   $schedule->generate(...)],
    ['GET',  '/api/schedule/conflicts',  $schedule->conflicts(...)],
    ['POST', '/api/schedule/check',      $schedule->check(...)],
    ['GET',  '/api/schedule/view',       $schedule->view(...)],
    ['PUT',  '/api/schedule/entry/{id}', $schedule->updateEntry(...)],

    ['GET',  '/api/teachers/{id}/availability', $avail->show(...)],
    ['PUT',  '/api/teachers/{id}/availability', $avail->update(...)],
    ['POST', '/api/courses/import',             $import->courses(...)],
    ['GET',  '/api/reports',                    $report->index(...)],
];
foreach (['teachers' => $teachers, 'courses' => $courses, 'rooms' => $rooms, 'groups' => $groups] as $name => $ctrl) {
    array_push(
        $routes,
        ['GET',    "/api/{$name}",      $ctrl->index(...)],
        ['GET',    "/api/{$name}/{id}", $ctrl->show(...)],
        ['POST',   "/api/{$name}",      $ctrl->store(...)],
        ['PUT',    "/api/{$name}/{id}", $ctrl->update(...)],
        ['DELETE', "/api/{$name}/{id}", $ctrl->destroy(...)],
    );
}

foreach ($routes as [$routeMethod, $pattern, $handler]) {
    $regex = '#^' . str_replace('{id}', '(\d{1,9})', $pattern) . '$#';
    if ($routeMethod === $method && preg_match($regex, $uri, $matches)) {
        $handler(...array_map('intval', array_slice($matches, 1)));
        return;
    }
}

fail(404, 'Endpoint bulunamadı.');
