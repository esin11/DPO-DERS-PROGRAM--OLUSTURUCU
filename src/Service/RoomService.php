<?php
declare(strict_types=1);
namespace App\Service;

use App\Config\AppConfig;
use App\Entity\Room;
use App\Repository\RoomRepository;
use InvalidArgumentException;

class RoomService
{
    public function __construct(private readonly RoomRepository $repo) {}

    public function save(int $id, array $data): Room
    {
        if ($id !== 0 && !$this->repo->findById($id)) {
            throw new InvalidArgumentException("Derslik bulunamadı: #{$id}");
        }
        return $this->repo->save(new Room(
            $id,
            Validator::text($data, 'name', 'Derslik adı', 50),
            Validator::int($data, 'capacity', 'Kapasite', 1, 1000),
            Validator::text($data, 'building', 'Bina', 50, false),
            Validator::oneOf($data, 'room_type', 'derslik türü', AppConfig::ROOM_TYPES),
        ));
    }
}
