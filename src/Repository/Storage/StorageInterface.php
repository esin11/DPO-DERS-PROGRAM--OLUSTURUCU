<?php
declare(strict_types=1);
namespace App\Repository\Storage;

/** Bir tablonun (ya da JSON dosyasının) satır bazlı okunup yazılması. */
interface StorageInterface
{
    /** @return array<int, array> */
    public function all(): array;

    public function find(int $id): ?array;

    /** id boşsa ekler, doluysa günceller; kaydın son halini döner. */
    public function save(array $record): array;

    public function delete(int $id): bool;

    /** $column = $value olan satırları siler ve yenilerini tek işlemde yazar. */
    public function replaceWhere(string $column, int $value, array $records): void;
}
