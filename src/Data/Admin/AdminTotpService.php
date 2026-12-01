<?php

declare(strict_types=1);

namespace Damoony\Data\Admin;

use RuntimeException;

/**
 * TOTP-двухфакторка админки: состояние, включение, подтверждение, отключение.
 */
final class AdminTotpService
{
    public function __construct(private readonly AdminAuthRepository $repo)
    {
    }

    /**
     * @return array{enabled: bool, secret: string, uri: string}
     */
    public function state(int $accountId): array
    {
        $account = $this->repo->accountById($accountId);
        $secret = (string) ($account['totp_secret'] ?? '');

        return [
            'enabled' => (int) ($account['totp_enabled'] ?? 0) === 1 && $secret !== '',
            'secret' => $secret,
            'uri' => $secret === '' ? '' : Totp::uri($secret, (string) ($account['login'] ?? '')),
        ];
    }

    /**
     * @return array{secret: string, uri: string}
     */
    public function start(int $accountId): array
    {
        $account = $this->repo->accountById($accountId);
        if ($account === []) {
            throw new RuntimeException('Админ не найден');
        }
        $secret = Totp::generateSecret();
        $this->repo->setTotp($accountId, $secret, false);

        return ['secret' => $secret, 'uri' => Totp::uri($secret, (string) $account['login'])];
    }

    public function confirm(int $accountId, string $code): bool
    {
        $account = $this->repo->accountById($accountId);
        $secret = (string) ($account['totp_secret'] ?? '');
        if ($secret === '' || !Totp::verify($secret, $code)) {
            return false;
        }
        $this->repo->setTotp($accountId, $secret, true);
        $this->repo->audit($accountId, '2fa.enabled', '', '');

        return true;
    }

    public function disable(int $accountId): void
    {
        $this->repo->setTotp($accountId, null, false);
        $this->repo->audit($accountId, '2fa.disabled', '', '');
    }

    public function disableByLogin(string $login): void
    {
        $account = $this->repo->accountByLogin(trim($login));
        if ($account === []) {
            throw new RuntimeException('Админ не найден: ' . $login);
        }
        $this->disable((int) $account['id']);
    }
}
