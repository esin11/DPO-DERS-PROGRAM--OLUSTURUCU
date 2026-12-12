<?php
declare(strict_types=1);
namespace App\Service;

use App\Repository\StudentGroupRepository;
use App\Repository\TeacherRepository;
use InvalidArgumentException;
use PDO;

/** CSV'den toplu ders ekleme. Tek satır bile hatalıysa hiçbiri eklenmez. */
class CourseImportService
{
    public const HEADER = ['code', 'name', 'teacher_email', 'group_name', 'weekly_hours', 'required_capacity', 'course_type'];

    public function __construct(
        private readonly CourseService $courses,
        private readonly TeacherRepository $teachers,
        private readonly StudentGroupRepository $groups,
        private readonly ?PDO $pdo,
    ) {}

    public function import(string $csv): int
    {
        $csv   = preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? '';
        $lines = preg_split('/\r\n|\n|\r/', trim($csv)) ?: [];
        // Türkçe Excel ';' kullanır
        $delimiter = str_contains($lines[0] ?? '', ';') ? ';' : ',';
        $rows = array_map(fn($l) => str_getcsv($l, $delimiter, '"', ''), $lines);

        if (array_map('trim', array_shift($rows) ?? []) !== self::HEADER) {
            throw new InvalidArgumentException('İlk satır şu olmalı: ' . implode(',', self::HEADER));
        }
        if (!$rows) {
            throw new InvalidArgumentException('Dosyada ders satırı yok.');
        }

        $teacherIds = array_column(array_map(fn($t) => $t->toArray(), $this->teachers->findAll()), 'id', 'email');
        $groupIds   = array_column(array_map(fn($g) => $g->toArray(), $this->groups->findAll()), 'id', 'name');

        $this->pdo?->beginTransaction();
        try {
            foreach ($rows as $i => $row) {
                $line = $i + 2;
                if (count($row) !== count(self::HEADER)) {
                    throw new InvalidArgumentException("Satır {$line}: sütun sayısı hatalı.");
                }
                $data = array_combine(self::HEADER, array_map(fn($v) => trim((string)$v), $row));
                $data['teacher_id'] = $teacherIds[$data['teacher_email']]
                    ?? throw new InvalidArgumentException("Satır {$line}: hoca bulunamadı ({$data['teacher_email']}).");
                $data['student_group_id'] = $groupIds[$data['group_name']]
                    ?? throw new InvalidArgumentException("Satır {$line}: grup bulunamadı ({$data['group_name']}).");
                try {
                    $this->courses->create($data);
                } catch (InvalidArgumentException $e) {
                    throw new InvalidArgumentException("Satır {$line}: {$e->getMessage()}");
                }
            }
            $this->pdo?->commit();
        } catch (\Throwable $e) {
            $this->pdo?->rollBack();
            throw $e;
        }
        return count($rows);
    }
}
