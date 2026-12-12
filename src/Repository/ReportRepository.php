<?php
declare(strict_types=1);
namespace App\Repository;

use PDO;

/** JOIN ve GROUP BY ile özet raporlar */
class ReportRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function teacherLoad(int $version): array
    {
        return $this->query(
            'SELECT t.name, COUNT(s.id) AS hours, COUNT(DISTINCT c.id) AS courses
             FROM teachers t
             LEFT JOIN courses c ON c.teacher_id = t.id
             LEFT JOIN schedule_entries s ON s.course_id = c.id AND s.schedule_version = ?
             GROUP BY t.id, t.name ORDER BY hours DESC, t.name',
            $version
        );
    }

    public function roomUsage(int $version): array
    {
        return $this->query(
            'SELECT r.name, r.capacity, COUNT(s.id) AS hours
             FROM rooms r
             LEFT JOIN schedule_entries s ON s.room_id = r.id AND s.schedule_version = ?
             GROUP BY r.id, r.name, r.capacity ORDER BY hours DESC, r.name',
            $version
        );
    }

    public function groupLoad(int $version): array
    {
        return $this->query(
            'SELECT g.name, COUNT(s.id) AS hours, COUNT(DISTINCT s.day_of_week) AS days
             FROM student_groups g
             LEFT JOIN courses c ON c.student_group_id = g.id
             LEFT JOIN schedule_entries s ON s.course_id = c.id AND s.schedule_version = ?
             GROUP BY g.id, g.name ORDER BY g.name',
            $version
        );
    }

    private function query(string $sql, int $version): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$version]);
        return $stmt->fetchAll();
    }
}
