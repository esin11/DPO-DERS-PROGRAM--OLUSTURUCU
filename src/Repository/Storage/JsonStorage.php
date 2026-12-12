<?php
declare(strict_types=1);
namespace App\Repository\Storage;

use App\Exception\RepositoryException;

/** JSON dosyası uygulaması (testlerde ve DB olmayan ortamda kullanılır). */
class JsonStorage implements StorageInterface
{
    /** İlk erişimde yüklenir */
    private ?array $data = null;

    public function __construct(private readonly string $filePath) {}

    private function load(): void
    {
        if ($this->data !== null) {
            return;
        }
        $this->data = [];
        if (!file_exists($this->filePath)) {
            return;
        }
        $decoded = json_decode((string)file_get_contents($this->filePath), true);
        if (!is_array($decoded)) {
            throw new RepositoryException("JSON parse hatası ({$this->filePath}): " . json_last_error_msg());
        }
        foreach ($decoded as $item) {
            $this->data[(int)$item['id']] = $item;
        }
    }

    public function all(): array
    {
        $this->load();
        return array_values($this->data);
    }

    public function find(int $id): ?array
    {
        $this->load();
        return $this->data[$id] ?? null;
    }

    public function save(array $record): array
    {
        $this->load();
        $record = $this->put($record);
        $this->persist();
        return $record;
    }

    public function delete(int $id): bool
    {
        $this->load();
        if (!isset($this->data[$id])) {
            return false;
        }
        unset($this->data[$id]);
        $this->persist();
        return true;
    }

    public function replaceWhere(string $column, int $value, array $records): void
    {
        $this->load();
        $this->data = array_filter($this->data, fn(array $r) => (int)$r[$column] !== $value);
        foreach ($records as $record) {
            $this->put($record);
        }
        $this->persist();
    }

    private function put(array $record): array
    {
        if (empty($record['id'])) {
            $record['id'] = empty($this->data) ? 1 : max(array_keys($this->data)) + 1;
        }
        $this->data[$record['id']] = $record;
        return $record;
    }

    private function persist(): void
    {
        $json = json_encode(array_values($this->data), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (file_put_contents($this->filePath, $json, LOCK_EX) === false) {
            throw new RepositoryException("JSON dosyasına yazılamadı: {$this->filePath}");
        }
    }
}
