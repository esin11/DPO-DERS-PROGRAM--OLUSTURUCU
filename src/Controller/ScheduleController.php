<?php
declare(strict_types=1);
namespace App\Controller;

use App\Config\AppConfig;
use App\Entity\ScheduleEntry;
use App\Exception\NoSolutionException;
use App\Repository\RoomRepository;
use App\Service\Validator;
use App\Service\ConflictCheckerService;
use App\Service\SchedulerService;
use App\Service\ScheduleViewService;
use App\Repository\CourseRepository;
use App\Repository\ScheduleRepository;

class ScheduleController extends BaseController
{
    public function __construct(
        private readonly SchedulerService      $scheduler,
        private readonly ScheduleViewService   $viewService,
        private readonly ConflictCheckerService $conflictChecker,
        private readonly CourseRepository       $courseRepo,
        private readonly ScheduleRepository     $scheduleRepo,
        private readonly RoomRepository         $roomRepo,
    ) {}

    /** GET /api/schedule?version=N  — haftalık grid */
    public function index(): void
    {
        $version = (int)($_GET['version'] ?? $this->viewService->getLatestVersion());
        $grid    = $this->viewService->getWeeklyGrid(max(1, $version));
        $this->jsonSuccess([
            'version' => $version,
            'grid'    => $this->serializeGrid($grid),
        ]);
    }

    /** POST /api/schedule/generate  — otomatik program üret */
    public function generate(): void
    {
        try {
            $start   = microtime(true);
            $entries = $this->scheduler->generate();
            $elapsed = round(microtime(true) - $start, 2);
            $this->jsonSuccess([
                'count'      => count($entries),
                'iterations' => $this->scheduler->getIterationCount(),
                'elapsed_s'  => $elapsed,
            ], "Program başarıyla oluşturuldu ({$elapsed}s).");
        } catch (NoSolutionException $e) {
            $this->jsonError($e->getMessage(), 422, ['reasons' => $e->getReasons()]);
        } catch (\Throwable $e) {
            $this->jsonError('Beklenmeyen hata: ' . $e->getMessage(), 500);
        }
    }

    /** GET /api/schedule/conflicts?version=N */
    public function conflicts(): void
    {
        $version   = (int)($_GET['version'] ?? $this->viewService->getLatestVersion());
        $conflicts = $this->conflictChecker->findAllConflicts(max(1, $version));
        $this->jsonSuccess([
            'version'   => $version,
            'count'     => count($conflicts),
            'conflicts' => array_map(fn($c) => $c->toArray(), $conflicts),
        ]);
    }

    /** POST /api/schedule/check  — anlık çakışma kontrolü (AJAX) */
    public function check(): void
    {
        $body    = $this->getBody();
        $entryId = (int)($body['entry_id'] ?? 0);
        $entry   = $this->scheduleRepo->findById($entryId);
        if (!$entry) {
            $this->jsonError("Kayıt bulunamadı: #{$entryId}", 404);
            return;
        }

        try {
            $conflicts = $this->conflictsForMove($entry, $body);
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage());
            return;
        }

        $this->jsonSuccess([
            'has_conflict' => !empty($conflicts),
            'conflicts'    => array_map(fn($c) => $c->toArray(), $conflicts),
        ]);
    }

    /** PUT /api/schedule/entry/{id}  — manuel düzenleme */
    public function updateEntry(int $id): void
    {
        $entry = $this->scheduleRepo->findById($id);
        if (!$entry) {
            $this->jsonError("Kayıt bulunamadı: #{$id}", 404);
            return;
        }
        $body = $this->getBody();

        try {
            // Kontrol ve kayıt aynı kilit altında: araya başka değişiklik giremez
            $conflicts = $this->scheduleRepo->withLock($entry->scheduleVersion, function () use ($entry, $body) {
                $conflicts = $this->conflictsForMove($entry, $body);
                if (!$conflicts) {
                    $entry->dayOfWeek = (string)($body['day'] ?? $entry->dayOfWeek);
                    $entry->timeSlot  = (int)($body['slot'] ?? $entry->timeSlot);
                    $entry->roomId    = (int)($body['room_id'] ?? $entry->roomId);
                    $this->scheduleRepo->save($entry);
                }
                return $conflicts;
            });
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage());
            return;
        }

        if ($conflicts) {
            $this->jsonError('Çakışma tespit edildi.', 409, [
                'conflicts' => array_map(fn($c) => $c->toArray(), $conflicts),
            ]);
            return;
        }
        $this->jsonSuccess($entry->toArray(), 'Kayıt güncellendi.');
    }

    /** Kaydın yeni gün/saat/dersliğe taşınmasının yol açacağı çakışmalar */
    private function conflictsForMove(ScheduleEntry $entry, array $body): array
    {
        $day  = Validator::oneOf(['day' => $body['day'] ?? $entry->dayOfWeek], 'day', 'gün', AppConfig::DAYS);
        $slot = Validator::int(['slot' => $body['slot'] ?? $entry->timeSlot], 'slot', 'Saat dilimi', 1, count(AppConfig::TIME_SLOTS));
        $room = (int)($body['room_id'] ?? $entry->roomId);

        if (!$this->roomRepo->findById($room)) {
            throw new \InvalidArgumentException("Derslik bulunamadı: #{$room}");
        }
        $course = $this->courseRepo->findById($entry->courseId)
            ?? throw new \InvalidArgumentException('Kaydın dersi bulunamadı.');

        $others = array_values(array_filter(
            $this->scheduleRepo->findByVersion($entry->scheduleVersion),
            fn(ScheduleEntry $e) => $e->id !== $entry->id
        ));
        return $this->conflictChecker->checkSingleAssignment($course, $room, $day, $slot, $others);
    }

    /** GET /api/schedule/view?by=teacher&id=1&version=1 */
    public function view(): void
    {
        $by      = $_GET['by']      ?? 'all';
        $id      = (int)($_GET['id'] ?? 0);
        $version = (int)($_GET['version'] ?? $this->viewService->getLatestVersion());

        $dtos = match($by) {
            'teacher' => $this->viewService->getByTeacher($id, $version),
            'group'   => $this->viewService->getByGroup($id, $version),
            'room'    => $this->viewService->getByRoom($id, $version),
            default   => $this->viewService->getAllDTOs($version),
        };

        $this->jsonSuccess(array_map(fn($d) => $d->toArray(), $dtos));
    }

    // ─────────────────────────────────────────────────────────────────

    private function serializeGrid(array $grid): array
    {
        $out = [];
        foreach ($grid as $day => $slots) {
            foreach ($slots as $slot => $dtos) {
                $out[$day][$slot] = array_map(fn($d) => $d->toArray(), $dtos);
            }
        }
        return $out;
    }
}
