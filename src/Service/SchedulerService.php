<?php
declare(strict_types=1);
namespace App\Service;

use App\Config\AppConfig;
use App\Entity\Course;
use App\Entity\Room;
use App\Entity\ScheduleEntry;
use App\Exception\NoSolutionException;
use App\Repository\AvailabilityRepository;
use App\Repository\CourseRepository;
use App\Repository\RoomRepository;
use App\Repository\ScheduleRepository;
use App\Repository\TeacherRepository;

/**
 * Kısıt tabanlı ders programı üretici — Backtracking algoritması.
 *
 * Algoritma özeti:
 *  1. Dersler haftada weekly_hours kadar slot ister.
 *     Her ders weekly_hours adet atama ihtiyacı üretilir (assignment list).
 *  2. Backtrack(index, assignments[]):
 *     a. index == son → çözüm bulundu, döndür.
 *     b. Mevcut atama için tüm (gün, slot, oda) kombinasyonlarını dene.
 *     c. Kısıtları kontrol et (hoca, oda, grup, kapasite, müsaitlik).
 *     d. Geçerliyse ata → Backtrack(index+1) → çözüm bulunursa döndür.
 *     e. Yoksa geri al, bir sonraki kombinasyonu dene.
 *  3. Hiç kombinasyon kalmadıysa null döndür → üste çıkar.
 */
class SchedulerService
{
    private int $iterationCount = 0;
    private float $startTime    = 0;

    /** @var array[] Mevcut kısmi çözüm: ders, derslik, gün, saat satırları */
    private array $partial = [];

    public function __construct(
        private readonly CourseRepository       $courseRepo,
        private readonly RoomRepository         $roomRepo,
        private readonly AvailabilityRepository $availRepo,
        private readonly ScheduleRepository     $scheduleRepo,
        private readonly ?TeacherRepository     $teacherRepo = null,
    ) {}

    // ─────────────────────────────────────────────────────────────────
    //  PUBLIC API
    // ─────────────────────────────────────────────────────────────────

    /**
     * Yeni bir program üretir, kaydeder ve üretilen entry listesini döner.
     * @return ScheduleEntry[]
     * @throws NoSolutionException Çözüm bulunamazsa
     */
    public function generate(): array
    {
        $this->iterationCount = 0;
        $this->startTime      = microtime(true);
        $this->partial        = [];

        $assignments = $this->buildAssignmentList();

        if (empty($assignments)) {
            throw new NoSolutionException(
                reasons: ['Sistemde hiç ders tanımlanmamış.']
            );
        }

        // Aritmetik olarak imkânsız veri için aramaya hiç girme
        $impossible = $this->impossibilities();
        if ($impossible) {
            throw new NoSolutionException(reasons: $impossible);
        }

        $result = $this->backtrack($assignments, 0);

        if ($result === null) {
            throw new NoSolutionException(reasons: [
                'Arama sınırı içinde çakışmasız bir yerleşim bulunamadı. '
                . 'Hoca müsaitliklerini ya da derslik kısıtlarını gevşetin.',
            ]);
        }

        // Yeni versiyonu kaydet
        $version = $this->scheduleRepo->getLatestVersion() + 1;
        $entries = [];
        foreach ($result as $i => $row) {
            $entries[] = new ScheduleEntry(
                id:              0,
                courseId:        $row['course_id'],
                roomId:          $row['room_id'],
                dayOfWeek:       $row['day'],
                timeSlot:        $row['slot'],
                scheduleVersion: $version,
            );
        }
        $this->scheduleRepo->replaceAll($entries, $version);

        return $this->scheduleRepo->findByVersion($version);
    }

    public function getIterationCount(): int
    {
        return $this->iterationCount;
    }

    // ─────────────────────────────────────────────────────────────────
    //  BACKTRACKING
    // ─────────────────────────────────────────────────────────────────

    /**
     * @param  array[] $assignments  Atanacak (course, hour_index) listesi
     * @param  int     $index        Şu anki pozisyon
     * @return array[]|null          Çözüm (row dizileri) veya null
     */
    private function backtrack(array $assignments, int $index): ?array
    {
        // Zaman aşımı
        if (microtime(true) - $this->startTime > AppConfig::GENERATION_TIMEOUT) {
            return null;
        }
        // İterasyon limiti
        if (++$this->iterationCount > AppConfig::BACKTRACK_LIMIT) {
            return null;
        }
        // Temel durum: hepsi atandı
        if ($index === count($assignments)) {
            return $this->partial;
        }

        $assignment = $assignments[$index];
        /** @var Course $course */
        $course = $assignment['course'];
        $rooms  = $this->roomRepo->findByMinCapacity($course->requiredCapacity);

        foreach ($this->daysByLoad($course) as $day) {
            foreach (array_keys(AppConfig::TIME_SLOTS) as $slot) {
                // Hoca müsaitlik kısıtı
                if (!$this->availRepo->isTeacherAvailable($course->teacherId, $day, $slot)) {
                    continue;
                }

                foreach ($rooms as $room) {
                    if ($this->isAssignmentValid($course, $room, $day, $slot)) {
                        // Ata
                        $row = [
                            'course_id' => $course->id,
                            'room_id'   => $room->id,
                            'day'       => $day,
                            'slot'      => $slot,
                            'teacher_id'=> $course->teacherId,
                            'group_id'  => $course->studentGroupId,
                        ];
                        $this->partial[] = $row;

                        $result = $this->backtrack($assignments, $index + 1);
                        if ($result !== null) {
                            return $result;
                        }

                        // Geri al
                        array_pop($this->partial);
                    }
                }
            }
        }

        return null; // Bu dalda çözüm yok
    }

    /** Grubun en boş günü önce denenir; dersler haftaya dengeli yayılır */
    private function daysByLoad(Course $course): array
    {
        $load = array_fill_keys(AppConfig::DAYS, 0);
        foreach ($this->partial as $row) {
            if ($row['group_id'] === $course->studentGroupId) {
                $load[$row['day']]++;
            }
        }
        asort($load); // eşitlikte hafta sırası korunur
        return array_keys($load);
    }

    // ─────────────────────────────────────────────────────────────────
    //  KISIT KONTROLÜ
    // ─────────────────────────────────────────────────────────────────

    private function isAssignmentValid(
        Course $course,
        Room   $room,
        string $day,
        int    $slot
    ): bool {
        foreach ($this->partial as $existing) {
            if ($existing['day'] !== $day || $existing['slot'] !== $slot) {
                continue;
            }
            // Hoca çakışması
            if ($existing['teacher_id'] === $course->teacherId) return false;
            // Oda çakışması
            if ($existing['room_id']    === $room->id)           return false;
            // Grup çakışması
            if ($existing['group_id']   === $course->studentGroupId) return false;
        }

        // Aynı ders, aynı gün'de birden fazla kez atanmasın
        $sameCourseSameDay = array_filter(
            $this->partial,
            fn($r) => $r['course_id'] === $course->id && $r['day'] === $day
        );
        if (count($sameCourseSameDay) >= 1) return false;

        return true;
    }

    // ─────────────────────────────────────────────────────────────────
    //  YARDIMCILAR
    // ─────────────────────────────────────────────────────────────────

    /**
     * Her dersin weekly_hours kadar atama ihtiyacını listeler.
     * weekly_hours=2 → aynı ders 2 slot ister.
     */
    private function buildAssignmentList(): array
    {
        $list    = [];
        $courses = $this->courseRepo->findAll();

        foreach ($courses as $course) {
            for ($h = 0; $h < $course->weeklyHours; $h++) {
                $list[] = ['course' => $course, 'hour_index' => $h];
            }
        }

        // Önce çok kısıtlıları (az uygun oda seçeneği olanları) sırala → verimliliği artırır
        usort($list, function ($a, $b) {
            $roomsA = count($this->roomRepo->findByMinCapacity($a['course']->requiredCapacity));
            $roomsB = count($this->roomRepo->findByMinCapacity($b['course']->requiredCapacity));
            return $roomsA <=> $roomsB; // az seçenekli önce
        });

        return $list;
    }

    /**
     * Çözümü baştan imkânsız kılan durumları açıklar.
     * @return string[]
     */
    private function impossibilities(): array
    {
        $reasons    = [];
        $courses    = $this->courseRepo->findAll();
        $totalSlots = count(AppConfig::DAYS) * count(AppConfig::TIME_SLOTS);
        $teacherHours = $groupHours = [];
        $roomHours    = 0;

        foreach ($courses as $course) {
            $teacherHours[$course->teacherId] = ($teacherHours[$course->teacherId] ?? 0) + $course->weeklyHours;
            $groupHours[$course->studentGroupId] = ($groupHours[$course->studentGroupId] ?? 0) + $course->weeklyHours;
            $roomHours += $course->weeklyHours;

            if (!$this->roomRepo->findByMinCapacity($course->requiredCapacity)) {
                $reasons[] = "'{$course->name}' dersi için yeterli kapasiteli derslik yok "
                           . "(gerekli: {$course->requiredCapacity}).";
            }
            if ($course->weeklyHours > count(AppConfig::DAYS)) {
                $reasons[] = "'{$course->name}' haftada {$course->weeklyHours} saat istiyor; "
                           . 'bir ders günde en fazla bir kez konabilir.';
            }
        }

        foreach ($teacherHours as $teacherId => $hours) {
            $blocked = $this->availRepo->getBlockedSlots($teacherId);
            $free    = $totalSlots - array_sum(array_map('count', $blocked));
            if ($hours > $free) {
                $name = $this->teacherName($teacherId);
                $reasons[] = "{$name}: {$hours} saat dersi var ama yalnızca {$free} saat müsait.";
            }
        }
        foreach ($groupHours as $groupId => $hours) {
            if ($hours > $totalSlots) {
                $reasons[] = "Grup #{$groupId}: {$hours} saatlik ders {$totalSlots} saate sığmaz.";
            }
        }
        $capacity = $totalSlots * count($this->roomRepo->findAll());
        if ($roomHours > $capacity) {
            $reasons[] = "Toplam {$roomHours} ders saati, dersliklerin {$capacity} saatlik kapasitesini aşıyor.";
        }

        return $reasons;
    }

    private function teacherName(int $id): string
    {
        return $this->teacherRepo?->findById($id)->name ?? "Hoca #{$id}";
    }
}
