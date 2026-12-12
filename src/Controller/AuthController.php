<?php
declare(strict_types=1);
namespace App\Controller;

use App\Service\AuthService;

class AuthController extends BaseController
{
    public function __construct(private readonly AuthService $auth) {}

    public function me(): void
    {
        $this->respond($_SESSION['user'] ?? null);
    }

    public function login(): void
    {
        $body = $this->getBody();
        try {
            $this->respond($this->auth->login((string)($body['email'] ?? ''), (string)($body['password'] ?? '')));
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage(), 401);
        }
    }

    public function register(): void
    {
        try {
            $this->respond($this->auth->register($this->getBody()));
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage());
        }
    }

    public function logout(): void
    {
        $this->auth->logout();
        $this->jsonSuccess(message: 'Çıkış yapıldı.');
    }

    private function respond(?array $user): void
    {
        $this->jsonSuccess(['user' => $user, 'csrf' => $_SESSION['csrf']]);
    }
}
