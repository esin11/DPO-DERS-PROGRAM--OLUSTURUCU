<?php
declare(strict_types=1);
namespace App\Service;

use App\Repository\UserRepository;
use InvalidArgumentException;

/** Oturum tabanlı kimlik doğrulama. Roller: admin (düzenler), viewer (yalnızca görür). */
class AuthService
{
    public function __construct(private readonly UserRepository $users) {}

    /** Yeni kayıtlar her zaman 'viewer' olur */
    public function register(array $data): array
    {
        $name  = Validator::text($data, 'name', 'Ad soyad');
        $email = Validator::text($data, 'email', 'E-posta', 150);
        $password = (string)($data['password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Geçerli bir e-posta adresi giriniz.');
        }
        if (strlen($password) < 8) {
            throw new InvalidArgumentException('Şifre en az 8 karakter olmalı.');
        }
        if ($this->users->findByEmail($email)) {
            throw new InvalidArgumentException('Bu e-posta ile zaten bir hesap var.');
        }
        $id = $this->users->create($name, $email, password_hash($password, PASSWORD_DEFAULT), 'viewer');
        return $this->startSession(['id' => $id, 'name' => $name, 'role' => 'viewer']);
    }

    public function login(string $email, string $password): array
    {
        $user = $this->users->findByEmail(trim($email));
        if (!$user || !password_verify($password, $user['password_hash'])) {
            throw new InvalidArgumentException('E-posta veya şifre hatalı.');
        }
        return $this->startSession($user);
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    private function startSession(array $user): array
    {
        session_regenerate_id(true); // oturum sabitlemeye karşı
        $_SESSION['user'] = ['id' => (int)$user['id'], 'name' => $user['name'], 'role' => $user['role']];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['user'];
    }
}
