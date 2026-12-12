<?php
declare(strict_types=1);
namespace App\Repository;

use App\Repository\Storage\StorageInterface;
use App\Entity\Course;

class CourseRepository extends AbstractRepository
{
    public function __construct(?StorageInterface $storage = null)
    {
        parent::__construct('courses', $storage);
    }

    public function findById(int $id): ?Course
    {
        $row = $this->storage->find($id);
        return $row ? Course::fromArray($row) : null;
    }

    /** @return Course[] */
    public function findAll(): array
    {
        return array_map(
            fn(array $row) => Course::fromArray($row),
            $this->storage->all()
        );
    }

    public function save(Course $course): Course
    {
        $saved = $this->storage->save($course->toArray());
        return Course::fromArray($saved);
    }
    public function findByTeacher(int $teacherId): array
    {
        return array_values(array_filter(
            $this->findAll(),
            fn(Course $c) => $c->teacherId === $teacherId
        ));
    }

    public function findByStudentGroup(int $groupId): array
    {
        return array_values(array_filter(
            $this->findAll(),
            fn(Course $c) => $c->studentGroupId === $groupId
        ));
    }
}
