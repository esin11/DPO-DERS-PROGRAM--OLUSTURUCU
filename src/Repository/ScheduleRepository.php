<?php
declare(strict_types=1);
namespace App\Repository;

use App\Repository\Storage\StorageInterface;
use App\Entity\ScheduleEntry;
use App\Repository\Storage\PdoStorage;

class ScheduleRepository extends AbstractRepository
{
    public function __construct(?StorageInterface $storage = null)
    {
        parent::__construct('schedule_entries', $storage);
    }

    public function findById(int $id): ?ScheduleEntry
    {
        $row = $this->storage->find($id);
        return $row ? ScheduleEntry::fromArray($row) : null;
    }

    /** @return ScheduleEntry[] */
    public function findAll(): array
    {
        return array_map(
            fn(array $row) => ScheduleEntry::fromArray($row),
            $this->storage->all()
        );
    }

    public function save(ScheduleEntry $entry): ScheduleEntry
    {
        $saved = $this->storage->save($entry->toArray());
        return ScheduleEntry::fromArray($saved);
    }

    /** Verilen versiyonun programını tek işlemde yenisiyle değiştirir */
    public function replaceAll(array $entries, int $version = 1): void
    {
        $rows = array_map(
            fn(ScheduleEntry $e) => ['schedule_version' => $version] + $e->toArray(),
            $entries
        );
        $this->storage->replaceWhere('schedule_version', $version, $rows);
    }
    /** Verilen versiyonu kilitleyip $work'ü çalıştırır (JSON modunda doğrudan) */
    public function withLock(int $version, callable $work): mixed
    {
        return $this->storage instanceof PdoStorage
            ? $this->storage->locked('schedule_version', $version, $work)
            : $work();
    }

    public function findByVersion(int $version): array
    {
        return array_values(array_filter(
            $this->findAll(),
            fn(ScheduleEntry $e) => $e->scheduleVersion === $version
        ));
    }

    public function findByCourse(int $courseId): array
    {
        return array_values(array_filter(
            $this->findAll(),
            fn(ScheduleEntry $e) => $e->courseId === $courseId
        ));
    }

    public function findByRoom(int $roomId): array
    {
        return array_values(array_filter(
            $this->findAll(),
            fn(ScheduleEntry $e) => $e->roomId === $roomId
        ));
    }

    public function getLatestVersion(): int
    {
        $versions = array_column($this->storage->all(), 'schedule_version');
        return $versions ? (int)max($versions) : 0;
    }
}
