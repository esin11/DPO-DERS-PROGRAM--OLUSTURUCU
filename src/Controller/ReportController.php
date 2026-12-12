<?php
declare(strict_types=1);
namespace App\Controller;

use App\Repository\ReportRepository;
use App\Repository\ScheduleRepository;

class ReportController extends BaseController
{
    public function __construct(
        private readonly ReportRepository $reports,
        private readonly ScheduleRepository $schedule,
    ) {}

    public function index(): void
    {
        $version = $this->schedule->getLatestVersion();
        $this->jsonSuccess([
            'teachers' => $this->reports->teacherLoad($version),
            'rooms'    => $this->reports->roomUsage($version),
            'groups'   => $this->reports->groupLoad($version),
        ]);
    }
}
