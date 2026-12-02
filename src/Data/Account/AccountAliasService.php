<?php

declare(strict_types=1);

namespace Damoony\Data\Account;

use Damoony\Core\Time\Clock;

/**
 * Ленивый trial и проверка доступа к алиасу.
 */
final class AccountAliasService
{
    public function __construct(
        private readonly AccountAliasProvider $provider,
        private readonly Clock $clock,
        private readonly int $trialDays = 14,
    ) {
    }

    public function access(int $userId): AliasAccess
    {
        $now = $this->clock->now();
        $row = $this->provider->find($userId);

        if ($row === null) {
            $end = $now->modify('+' . max(1, $this->trialDays) . ' days');
            $this->provider->createTrial($userId, $now, $end);

            return new AliasAccess('trial', 'trial', $end);
        }

        $plan = (string) ($row['plan'] ?? 'trial');
        $status = (string) ($row['status'] ?? 'active');

        if ($status === 'blocked') {
            return new AliasAccess('blocked', $plan, null);
        }

        if ($plan === 'trial') {
            $ends = AccountAliasProvider::parse(
                is_string($row['trial_ends_at'] ?? null) ? $row['trial_ends_at'] : null,
            );
            if ($ends !== null && $ends <= $now) {
                $this->provider->markExpired($userId, $now);

                return new AliasAccess('expired', 'trial', $ends);
            }

            return new AliasAccess('trial', 'trial', $ends);
        }

        if ($plan === 'subscription') {
            $ends = AccountAliasProvider::parse(
                is_string($row['subscription_ends_at'] ?? null) ? $row['subscription_ends_at'] : null,
            );
            if ($ends !== null && $ends <= $now) {
                $this->provider->markExpired($userId, $now);

                return new AliasAccess('expired', 'subscription', $ends);
            }

            return new AliasAccess('subscription', 'subscription', $ends);
        }

        return new AliasAccess('free', 'free', null);
    }
}
