<?php

declare(strict_types=1);

namespace App;

/**
 * Small helper around the session-based admin login flag and a matching
 * CSRF token, used by login.php/admin.php instead of every script
 * re-implementing its own `isset($_SESSION['logged_in']) ...` check.
 */
class Auth
{
    public static function isLoggedIn(): bool
    {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    public static function login(): void
    {
        $_SESSION['logged_in'] = true;
    }

    public static function logout(): void
    {
        unset($_SESSION['logged_in'], $_SESSION['csrf_token']);
    }

    /**
     * Redirects to the login page and exits when there is no active
     * admin session.
     */
    public static function requireLogin(string $redirectTo = 'login.php'): void
    {
        if (!self::isLoggedIn()) {
            header('Location: ' . $redirectTo);
            exit;
        }
    }

    /**
     * Returns the CSRF token for the current session, generating one on
     * first use.
     */
    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrfToken(?string $token): bool
    {
        return is_string($token)
            && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }
}
