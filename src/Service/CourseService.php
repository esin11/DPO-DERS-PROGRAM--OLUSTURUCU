<?php
declare(strict_types=1);
namespace App\Service;

use App\Config\AppConfig;
use App\Entity\Course;
use App\Repository\CourseRepository;
use App\Repository\TeacherRepository;
use App\Repository\StudentGroupRepository;

class CourseService
{
    public function __construct(
        private readonly CourseRepository       $courseRepo,
        private readonly TeacherRepository      $teacherRepo,
        private readonly StudentGroupRepository $groupRepo,
    ) {}

    /** @return Course[] */
    public function getAll(): array
    {
        return $this->courseRepo->findAll();
    }

    public function getById(int $id): ?Course
    {
        return $this->courseRepo->findById($id);
    }

    public function create(array $data): Course
    {
        return $this->courseRepo->save($this->build(0, $data));
    }

    public function update(int $id, array $data): Course
    {
        if (!$this->courseRepo->findById($id)) {
            throw new \InvalidArgumentException("Ders bulunamadı: #{$id}");
        }
        return $this->courseRepo->save($this->build($id, $data));
    }

    /** @return Course[] ada/koda göre arama ve tür filtresi */
    public function search(string $query, string $type): array
    {
        $needle = mb_strtolower($query);
        return array_values(array_filter(
            $this->courseRepo->findAll(),
            fn(Course $c) => ($type === '' || $c->courseType === $type)
                && ($needle === '' || str_contains(mb_strtolower("{$c->code} {$c->name}"), $needle))
        ));
    }

    public function delete(int $id): bool
    {
        return $this->courseRepo->delete($id);
    }

    private function build(int $id, array $data): Course
    {
        $course = new Course(
            id:               $id,
            code:             Validator::text($data, 'code', 'Ders kodu', 20),
            name:             Validator::text($data, 'name', 'Ders adı'),
            teacherId:        Validator::int($data, 'teacher_id', 'Öğretmen', 1, PHP_INT_MAX),
            studentGroupId:   Validator::int($data, 'student_group_id', 'Öğrenci grubu', 1, PHP_INT_MAX),
            weeklyHours:      Validator::int($data, 'weekly_hours', 'Haftalık saat', 1, AppConfig::MAX_WEEKLY_HOURS),
            requiredCapacity: Validator::int($data, 'required_capacity', 'Gerekli kapasite', 1, 1000),
            courseType:       Validator::oneOf($data, 'course_type', 'ders türü', AppConfig::COURSE_TYPES),
        );

        if (!$this->teacherRepo->findById($course->teacherId)) {
            throw new \InvalidArgumentException("Öğretmen bulunamadı: #{$course->teacherId}");
        }
        if (!$this->groupRepo->findById($course->studentGroupId)) {
            throw new \InvalidArgumentException("Grup bulunamadı: #{$course->studentGroupId}");
        }
        foreach ($this->courseRepo->findAll() as $other) {
            if ($other->id !== $id && strcasecmp($other->code, $course->code) === 0) {
                throw new \InvalidArgumentException("'{$course->code}' ders kodu zaten kullanılıyor.");
            }
        }
        return $course;
    }
}
