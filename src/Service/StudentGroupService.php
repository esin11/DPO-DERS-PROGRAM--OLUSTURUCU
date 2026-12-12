<?php
declare(strict_types=1);
namespace App\Service;

use App\Entity\StudentGroup;
use App\Repository\StudentGroupRepository;
use InvalidArgumentException;

class StudentGroupService
{
    public function __construct(private readonly StudentGroupRepository $repo) {}

    public function save(int $id, array $data): StudentGroup
    {
        if ($id !== 0 && !$this->repo->findById($id)) {
            throw new InvalidArgumentException("Grup bulunamadı: #{$id}");
        }
        return $this->repo->save(new StudentGroup(
            $id,
            Validator::text($data, 'name', 'Grup adı', 50),
            Validator::int($data, 'grade', 'Sınıf', 1, 4),
            Validator::int($data, 'student_count', 'Öğrenci sayısı', 1, 1000),
            Validator::text($data, 'department', 'Bölüm', 100, false),
        ));
    }
}
