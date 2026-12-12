<?php
declare(strict_types=1);
namespace App\Repository;

use App\Repository\Storage\StorageInterface;
use App\Entity\Teacher;

class TeacherRepository extends AbstractRepository
{
    public function __construct(?StorageInterface $storage = null)
    {
        parent::__construct('teachers', $storage);
    }

    public function findById(int $id): ?Teacher
    {
        $row = $this->storage->find($id);
        return $row ? Teacher::fromArray($row) : null;
    }

    /** @return Teacher[] */
    public function findAll(): array
    {
        return array_map(
            fn(array $row) => Teacher::fromArray($row),
            $this->storage->all()
        );
    }

    public function save(Teacher $teacher): Teacher
    {
        $saved = $this->storage->save($teacher->toArray());
        return Teacher::fromArray($saved);
    }
    public function findByDepartment(string $department): array
    {
        return array_values(array_filter(
            $this->findAll(),
            fn(Teacher $t) => strcasecmp($t->department, $department) === 0
        ));
    }
}
