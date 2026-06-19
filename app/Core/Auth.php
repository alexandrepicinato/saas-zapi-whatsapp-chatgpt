<?php

namespace App\Core;

use App\Repositories\UserRepository;

class Auth
{
    public static function start(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    public static function user(): ?array
    {
        self::start();

        $id = $_SESSION['user_id'] ?? null;

        if (!$id) {
            return null;
        }

        return (new UserRepository())->findById((int)$id);
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function attempt(string $email, string $password): bool
    {
        self::start();

        $user = (new UserRepository())->findByEmail($email);

        if (!$user || !(int)$user['is_active']) {
            return false;
        }

        if (!password_verify($password, $user['password_hash'])) {
            return false;
        }

        $_SESSION['user_id'] = (int)$user['id'];

        return true;
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }

        session_destroy();
    }

    public static function requireLogin(): array
    {
        $user = self::user();

        if (!$user) {
            header('Location: /login.php');
            exit;
        }

        return $user;
    }
}
