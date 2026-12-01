<?php

declare(strict_types=1);

namespace Damoony\Core\Session;

final class NativeSession implements SessionInterface
{
    /** @var 'Lax'|'lax'|'None'|'none'|'Strict'|'strict' */
    private readonly string $sameSite;

    public function __construct(
        private readonly string $name = 'DSESSID',
        private readonly bool $secure = true,
        string $sameSite = 'Lax',
        private readonly ?string $domain = null,
    ) {
        $this->sameSite = match ($sameSite) {
            'Lax' => 'Lax',
            'lax' => 'lax',
            'None' => 'None',
            'none' => 'none',
            'Strict' => 'Strict',
            'strict' => 'strict',
            default => 'Lax',
        };
    }

    public function start(): void
    {
        if ($this->isStarted()) {
            return;
        }

        session_name($this->name);
        $cookie = [
            'path' => '/',
            'secure' => $this->secure,
            'httponly' => true,
            'samesite' => $this->sameSite,
        ];
        if ($this->domain !== null && $this->domain !== '') {
            $cookie['domain'] = $this->domain;
        }

        session_set_cookie_params($cookie);

        if (!@session_start()) {
            throw new \RuntimeException('Failed to start session');
        }
    }

    public function isStarted(): bool
    {
        return session_status() === PHP_SESSION_ACTIVE;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public function regenerate(): void
    {
        if ($this->isStarted()) {
            session_regenerate_id(true);
        }
    }

    /**
     * Продлевает cookie сессии (remember me) и время жизни server-side сессии.
     */
    public function remember(int $seconds): void
    {
        if (!$this->isStarted()) {
            $this->start();
        }
        if (headers_sent()) {
            return;
        }

        $seconds = max(1, $seconds);
        $current = (int) ini_get('session.gc_maxlifetime');
        @ini_set('session.gc_maxlifetime', (string) max($seconds, $current));

        $params = session_get_cookie_params();
        $cookie = [
            'expires' => time() + $seconds,
            'path' => $params['path'],
            'secure' => (bool) $params['secure'],
            'httponly' => (bool) $params['httponly'],
            'samesite' => $params['samesite'],
        ];
        if ($params['domain'] !== '') {
            $cookie['domain'] = $params['domain'];
        }

        $name = session_name();
        $id = session_id();
        if ($name === false || $id === false || $id === '') {
            return;
        }

        setcookie($name, $id, $cookie);
    }

    public function destroy(): void
    {
        if (!$this->isStarted()) {
            return;
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            $samesite = match ($params['samesite']) {
                'Lax' => 'Lax',
                'lax' => 'lax',
                'None' => 'None',
                'none' => 'none',
                'Strict' => 'Strict',
                default => 'Lax',
            };

            setcookie(session_name() ?: '', '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $samesite,
            ]);
        }
        session_destroy();
    }
}
