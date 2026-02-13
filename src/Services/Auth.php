<?php
declare(strict_types=1);

require_once __DIR__ . '/../Config/mongo.php';

final class Auth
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
        return $_SESSION['user'] ?? null;
    }

    public static function isLogged(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        $u = self::user();
        return $u && (($u['role'] ?? '') === 'admin');
    }

    public static function csrfToken(): string
    {
        self::start();
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
        }
        return (string)$_SESSION['csrf'];
    }

    public static function verifyCsrf(string $token): bool
    {
        self::start();
        return isset($_SESSION['csrf']) && hash_equals((string)$_SESSION['csrf'], $token);
    }

    public static function login(string $email, string $password): bool
    {
        self::start();

        $email = trim($email);
        if ($email === '' || $password === '') return false;

        $db = mongo_db();
        $u = $db->selectCollection('utilisateurs')->findOne(['email' => $email]);
        if (!$u) return false;

        $hash = (string)($u['mot_de_passe_hash'] ?? '');
        if ($hash === '' || !password_verify($password, $hash)) return false;

        $_SESSION['user'] = [
            'id' => (string)$u['_id'],
            'pseudo' => (string)($u['pseudo'] ?? ''),
            'email' => (string)($u['email'] ?? ''),
            'role' => (string)($u['role'] ?? 'user'),
        ];

        session_regenerate_id(true);
        return true;
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
        }
        session_destroy();
    }

    public static function requireLogin(string $redirectTo = '/login.php'): void
    {
        if (!self::isLogged()) {
            header('Location: ' . $redirectTo);
            exit;
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin('/login.php');
        if (!self::isAdmin()) {
            http_response_code(403);
            echo "Accès refusé";
            exit;
        }
    }
}
