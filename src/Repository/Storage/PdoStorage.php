<?php
declare(strict_types=1);
namespace App\Repository\Storage;

use PDO;

/**
 * MySQL/MariaDB uygulaması. Değerler her zaman hazırlıklı ifadeyle bağlanır;
 * tablo ve sütun adları yalnızca uygulama kodundan gelir.
 */
class PdoStorage implements StorageInterface
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $table,
    ) {}

    public function all(): array
    {
        return $this->pdo->query("SELECT * FROM `{$this->table}` ORDER BY id")->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function save(array $record): array
    {
        $id = (int)($record['id'] ?? 0);
        unset($record['id']);
        $record = array_map(fn($v) => is_bool($v) ? (int)$v : $v, $record);
        $columns = array_keys($record);

        if ($id === 0) {
            $names = implode('`, `', $columns);
            $marks = implode(', ', array_fill(0, count($columns), '?'));
            $sql = "INSERT INTO `{$this->table}` (`{$names}`) VALUES ({$marks})";
            $this->pdo->prepare($sql)->execute(array_values($record));
            $id = (int)$this->pdo->lastInsertId();
        } else {
            $set = implode(', ', array_map(fn($c) => "`{$c}` = ?", $columns));
            $sql = "UPDATE `{$this->table}` SET {$set} WHERE id = ?";
            $this->pdo->prepare($sql)->execute([...array_values($record), $id]);
        }

        return ['id' => $id] + $record;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM `{$this->table}` WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public function replaceWhere(string $column, int $value, array $records): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare("DELETE FROM `{$this->table}` WHERE `{$column}` = ?")->execute([$value]);
            foreach ($records as $record) {
                $this->save($record);
            }
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
