<?php
declare(strict_types=1);
namespace App\Repository;

use App\Repository\Storage\StorageInterface;
use App\Entity\Availability;

class AvailabilityRepository extends AbstractRepository
{
    public function __construct(?StorageInterface $storage = null)
    {
        parent::__construct('availability', $storage);
    }

    public function findById(int $id): ?Availability
    {
        $row = $this->storage->find($id);
        return $row ? Availability::fromArray($row) : null;
    }

    /** @return Availability[] */
    public function findAll(): array
    {
        return array_map(
            fn(array $row) => Availability::fromArray($row),
            $this->storage->all()
        );
    }

    public function save(Availability $av): Availability
    {
        // Aynı teacher+day+slot varsa güncelle
        foreach ($this->storage->all() as $existing) {
            if (
                (int)$existing['teacher_id']  === $av->teacherId &&
                $existing['day_of_week']       === $av->dayOfWeek &&
                (int)$existing['time_slot']    === $av->timeSlot
            ) {
                $av = new Availability(
                    id:          (int)$existing['id'],
                    teacherId:   $av->teacherId,
                    dayOfWeek:   $av->dayOfWeek,
                    timeSlot:    $av->timeSlot,
                    isAvailable: $av->isAvailable,
                );
                break;
            }
        }
        $saved = $this->storage->save($av->toArray());
        return Availability::fromArray($saved);
    }
    /** Hocanın müsait olmadığı saatleri verilen listeyle değiştirir */
    public function replaceForTeacher(int $teacherId, array $blocked): void
    {
        $rows = array_map(
            fn(array $b) => (new Availability(0, $teacherId, $b['day'], $b['slot'], false))->toArray(),
            $blocked
        );
        $this->storage->replaceWhere('teacher_id', $teacherId, $rows);
    }

    /**
     * Hoca için engellenen (müsait olmayan) gün+slot çiftlerini döner.
     * @return array<string, int[]>  ['Pazartesi' => [1,2], ...]
     */
    public function getBlockedSlots(int $teacherId): array
    {
        $blocked = [];
        foreach ($this->findAll() as $av) {
            if ($av->teacherId === $teacherId && !$av->isAvailable) {
                $blocked[$av->dayOfWeek][] = $av->timeSlot;
            }
        }
        return $blocked;
    }

    /**
     * Hoca belirtilen gün+slot'ta müsait mi?
     */
    public function isTeacherAvailable(int $teacherId, string $day, int $slot): bool
    {
        foreach ($this->findAll() as $av) {
            if (
                $av->teacherId === $teacherId &&
                $av->dayOfWeek === $day &&
                $av->timeSlot  === $slot &&
                !$av->isAvailable
            ) {
                return false;
            }
        }
        return true; // kayıt yoksa müsait kabul et
    }
}
