<?php
declare(strict_types=1);
namespace App\Controller;

use App\Service\CourseImportService;

class ImportController extends BaseController
{
    private const MAX_BYTES = 100_000;

    public function __construct(private readonly CourseImportService $service) {}

    /** POST /api/courses/import  {csv: "..."} — dosya sunucuya kaydedilmez */
    public function courses(): void
    {
        $csv = (string)($this->getBody()['csv'] ?? '');
        if ($csv === '' || strlen($csv) > self::MAX_BYTES || !mb_check_encoding($csv, 'UTF-8')) {
            $this->jsonError('UTF-8 kodlu, en fazla 100 KB bir CSV dosyası seçin.');
            return;
        }
        try {
            $count = $this->service->import($csv);
            $this->jsonSuccess(['count' => $count], "{$count} ders içe aktarıldı.");
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage());
        }
    }
}
