<?php

declare(strict_types=1);

namespace BlendShelf\Http;

final class Session
{
    public function __construct()
    {
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        if (!session_start()) {
            throw new \RuntimeException('Session could not start.');
        }
    }

    public function token(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public function verify(mixed $token): void
    {
        if (!is_string($token) || !hash_equals($this->token(), $token)) {
            throw new HttpError(403, 'Форма устарела. Обнови страницу и повтори действие.');
        }
    }

    public function userId(): ?int
    {
        return $_SESSION['user'] ?? null;
    }

    public function login(int $id): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = $id;
        unset($_SESSION['csrf']);
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public function flash(string $message, bool $error = false): void
    {
        $_SESSION['flash'] = ['message' => $message, 'error' => $error];
    }

    public function notice(): ?array
    {
        $notice = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        return $notice;
    }
}
