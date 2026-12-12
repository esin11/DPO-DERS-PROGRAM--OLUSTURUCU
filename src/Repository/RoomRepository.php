<?php
declare(strict_types=1);
namespace App\Repository;

use App\Repository\Storage\StorageInterface;
use App\Entity\Room;

class RoomRepository extends AbstractRepository
{
    public function __construct(?StorageInterface $storage = null)
    {
        parent::__construct('rooms', $storage);
    }

    public function findById(int $id): ?Room
    {
        $row = $this->storage->find($id);
        return $row ? Room::fromArray($row) : null;
    }

    /** @return Room[] */
    public function findAll(): array
    {
        return array_map(
            fn(array $row) => Room::fromArray($row),
            $this->storage->all()
        );
    }

    public function save(Room $room): Room
    {
        $saved = $this->storage->save($room->toArray());
        return Room::fromArray($saved);
    }
    /** Minimum kapasiteye sahip odaları filtrele */
    public function findByMinCapacity(int $minCapacity): array
    {
        return array_values(array_filter(
            $this->findAll(),
            fn(Room $r) => $r->capacity >= $minCapacity
        ));
    }
}
