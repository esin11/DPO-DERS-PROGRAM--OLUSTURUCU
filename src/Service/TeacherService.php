<?php
declare(strict_types=1);
namespace App\Service;

use App\Entity\Teacher;
use App\Repository\TeacherRepository;

class TeacherService
{
    public function __construct(
        private readonly TeacherRepository $repo,
    ) {}

    /** @return Teacher[] */
    public function getAll(): array
    {
        return $this->repo->findAll();
    }

    public function getById(int $id): ?Teacher
    {
        return $this->repo->findById($id);
    }

    public function create(array $data): Teacher
    {
        $this->validate($data);
        $teacher = new Teacher(
            id:         0,
            name:       trim($data['name']),
            email:      trim($data['email']),
            department: trim($data['department']),
        );
        return $this->repo->save($teacher);
    }

    public function update(int $id, array $data): Teacher
    {
        $existing = $this->repo->findById($id);
        if (!$existing) {
            throw new \InvalidArgumentException("Hoca bulunamadı: #{$id}");
        }
        $this->validate($data, $id);
        $teacher = new Teacher(
            id:         $id,
            name:       trim($data['name']),
            email:      trim($data['email']),
            department: trim($data['department']),
        );
        return $this->repo->save($teacher);
    }

    public function delete(int $id): bool
    {
        return $this->repo->delete($id);
    }

    private function validate(array $data, int $id = 0): void
    {
        Validator::text($data, 'name', 'Hoca adı');
        $email = Validator::text($data, 'email', 'E-posta', 150);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Geçerli bir e-posta adresi giriniz.');
        }
        Validator::text($data, 'department', 'Bölüm adı');
        foreach ($this->repo->findAll() as $other) {
            if ($other->id !== $id && strcasecmp($other->email, $email) === 0) {
                throw new \InvalidArgumentException('Bu e-posta adresi başka bir hocaya ait.');
            }
        }
    }
}
