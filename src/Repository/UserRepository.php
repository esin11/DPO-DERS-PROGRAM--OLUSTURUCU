<?php
declare(strict_types=1);
namespace App\Repository;

use PDO;

class UserRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public function create(string $name, string $email, string $hash, string $role): int
    {
        $this->pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)')
            ->execute([$name, $email, $hash, $role]);
        return (int)$this->pdo->lastInsertId();
    }
}
