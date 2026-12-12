<?php
declare(strict_types=1);
namespace App\Repository;

use App\Repository\Storage\StorageInterface;
use App\Entity\StudentGroup;

class StudentGroupRepository extends AbstractRepository
{
    public function __construct(?StorageInterface $storage = null)
    {
        parent::__construct('student_groups', $storage);
    }

    public function findById(int $id): ?StudentGroup
    {
        $row = $this->storage->find($id);
        return $row ? StudentGroup::fromArray($row) : null;
    }

    /** @return StudentGroup[] */
    public function findAll(): array
    {
        return array_map(
            fn(array $row) => StudentGroup::fromArray($row),
            $this->storage->all()
        );
    }

    public function save(StudentGroup $group): StudentGroup
    {
        $saved = $this->storage->save($group->toArray());
        return StudentGroup::fromArray($saved);
    }
    public function findByGrade(int $grade): array
    {
        return array_values(array_filter(
            $this->findAll(),
            fn(StudentGroup $g) => $g->grade === $grade
        ));
    }
}
