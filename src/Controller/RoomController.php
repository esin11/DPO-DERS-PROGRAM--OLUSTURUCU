<?php
declare(strict_types=1);
namespace App\Controller;

use App\Repository\RoomRepository;
use App\Service\RoomService;

class RoomController extends BaseController
{
    public function __construct(
        private readonly RoomRepository $repo,
        private readonly RoomService $service,
    ) {}

    public function index(): void
    {
        $this->jsonSuccess(array_map(fn($x) => $x->toArray(), $this->repo->findAll()));
    }

    public function show(int $id): void
    {
        $room = $this->repo->findById($id);
        $room ? $this->jsonSuccess($room->toArray()) : $this->jsonError("Derslik bulunamadı: #{$id}", 404);
    }

    public function store(): void
    {
        $this->save(0, 'Derslik eklendi.');
    }

    public function update(int $id): void
    {
        $this->save($id, 'Derslik güncellendi.');
    }

    public function destroy(int $id): void
    {
        $this->repo->delete($id)
            ? $this->jsonSuccess(message: 'Derslik silindi.')
            : $this->jsonError("Derslik bulunamadı: #{$id}", 404);
    }

    private function save(int $id, string $message): void
    {
        try {
            $this->jsonSuccess($this->service->save($id, $this->getBody())->toArray(), $message);
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage());
        }
    }
}
