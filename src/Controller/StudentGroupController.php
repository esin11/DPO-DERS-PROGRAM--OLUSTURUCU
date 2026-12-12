<?php
declare(strict_types=1);
namespace App\Controller;

use App\Repository\StudentGroupRepository;
use App\Service\StudentGroupService;

class StudentGroupController extends BaseController
{
    public function __construct(
        private readonly StudentGroupRepository $repo,
        private readonly StudentGroupService $service,
    ) {}

    public function index(): void
    {
        $this->jsonSuccess(array_map(fn($x) => $x->toArray(), $this->repo->findAll()));
    }

    public function show(int $id): void
    {
        $group = $this->repo->findById($id);
        $group ? $this->jsonSuccess($group->toArray()) : $this->jsonError("Grup bulunamadı: #{$id}", 404);
    }

    public function store(): void
    {
        $this->save(0, 'Grup eklendi.');
    }

    public function update(int $id): void
    {
        $this->save($id, 'Grup güncellendi.');
    }

    public function destroy(int $id): void
    {
        $this->repo->delete($id)
            ? $this->jsonSuccess(message: 'Grup silindi.')
            : $this->jsonError("Grup bulunamadı: #{$id}", 404);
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
