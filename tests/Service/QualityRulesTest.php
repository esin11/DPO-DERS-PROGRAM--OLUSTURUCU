<?php
declare(strict_types=1);
namespace Tests\Service;

use App\Exception\NoSolutionException;
use App\Repository\AvailabilityRepository;
use App\Repository\CourseRepository;
use App\Repository\RoomRepository;
use App\Repository\ScheduleRepository;
use App\Service\SchedulerService;
use App\Service\Validator;
use InvalidArgumentException;
use Tests\BaseTestCase;

class QualityRulesTest extends BaseTestCase
{
    protected function seedFixtures(): void
    {
        $this->writeFixture('rooms.json', [['id' => 1, 'name' => 'D-1', 'capacity' => 40]]);
        $this->writeFixture('courses.json', [
            ['id' => 1, 'code' => 'A', 'name' => 'A', 'teacher_id' => 1, 'student_group_id' => 1, 'weekly_hours' => 2],
            ['id' => 2, 'code' => 'B', 'name' => 'B', 'teacher_id' => 2, 'student_group_id' => 1, 'weekly_hours' => 2],
        ]);
        $this->writeFixture('availability.json', []);
        $this->writeFixture('schedule_entries.json', []);
    }

    private function scheduler(): SchedulerService
    {
        return new SchedulerService(
            new CourseRepository(),
            new RoomRepository(),
            new AvailabilityRepository(),
            new ScheduleRepository()
        );
    }

    public function test_group_hours_are_spread_over_the_week(): void
    {
        $days = array_map(fn($e) => $e->dayOfWeek, $this->scheduler()->generate());
        $this->assertCount(4, array_unique($days));
    }

    public function test_reports_teacher_without_enough_free_hours(): void
    {
        $blocked = [];
        foreach (['Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma'] as $day) {
            for ($slot = 1; $slot <= 9; $slot++) {
                $blocked[] = ['id' => count($blocked) + 1, 'teacher_id' => 1, 'day_of_week' => $day,
                    'time_slot' => $slot, 'is_available' => false];
            }
        }
        $this->writeFixture('availability.json', $blocked);

        try {
            $this->scheduler()->generate();
            $this->fail('NoSolutionException bekleniyor.');
        } catch (NoSolutionException $e) {
            $this->assertStringContainsString('yalnızca 0 saat müsait', $e->getReasons()[0]);
        }
    }

    public function test_validator_rejects_negative_capacity(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Validator::int(['capacity' => '-5'], 'capacity', 'Kapasite', 1, 1000);
    }

    public function test_validator_rejects_unknown_day(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Validator::oneOf(['day' => 'Pazar'], 'day', 'gün', ['Pazartesi']);
    }
}
