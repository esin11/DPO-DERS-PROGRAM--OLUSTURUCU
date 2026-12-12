<?php
declare(strict_types=1);
namespace App\Repository;

use App\Config\AppConfig;
use App\Config\Database;
use App\Repository\Storage\JsonStorage;
use App\Repository\Storage\PdoStorage;
use App\Repository\Storage\StorageInterface;

/**
 * Ortak veri erişimi. Kayıtların nerede tutulduğunu (MySQL / JSON)
 * StorageInterface belirler; alt sınıflar satırları Entity'ye çevirir.
 */
abstract class AbstractRepository
{
    protected StorageInterface $storage;

    public function __construct(string $table, ?StorageInterface $storage = null)
    {
        $this->storage = $storage ?? (AppConfig::env('STORAGE', 'mysql') === 'json'
            ? new JsonStorage(AppConfig::dataDir() . "/{$table}.json")
            : new PdoStorage(Database::connection(), $table));
    }

    public function count(): int
    {
        return count($this->storage->all());
    }

    public function delete(int $id): bool
    {
        return $this->storage->delete($id);
    }
}
