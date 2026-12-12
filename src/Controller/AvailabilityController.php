<?php
declare(strict_types=1);
namespace App\Controller;

use App\Config\AppConfig;
use App\Repository\AvailabilityRepository;
use App\Repository\TeacherRepository;
use App\Service\Validator;

class AvailabilityController extends BaseController
{
    public function __construct(
        private readonly AvailabilityRepository $repo,
        private readonly TeacherRepository $teachers,
    ) {}

    /** GET /api/teachers/{id}/availability — müsait olunmayan saatler */
    public function show(int $teacherId): void
    {
        $blocked = [];
        foreach ($this->repo->getBlockedSlots($teacherId) as $day => $slots) {
            foreach ($slots as $slot) {
                $blocked[] = ['day' => $day, 'slot' => $slot];
            }
        }
        $this->jsonSuccess($blocked);
    }

    /** PUT /api/teachers/{id}/availability  {blocked: [{day, slot}]} */
    public function update(int $teacherId): void
    {
        if (!$this->teachers->findById($teacherId)) {
            $this->jsonError("Hoca bulunamadı: #{$teacherId}", 404);
            return;
        }
        try {
            $blocked = [];
            foreach ((array)($this->getBody()['blocked'] ?? []) as $item) {
                $item = (array)$item;
                $day  = Validator::oneOf($item, 'day', 'gün', AppConfig::DAYS);
                $slot = Validator::int($item, 'slot', 'Saat dilimi', 1, count(AppConfig::TIME_SLOTS));
                $blocked["{$day}-{$slot}"] = ['day' => $day, 'slot' => $slot];
            }
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage());
            return;
        }
        $this->repo->replaceForTeacher($teacherId, array_values($blocked));
        $this->jsonSuccess(message: 'Müsaitlik kaydedildi.');
    }
}
