<?php

declare(strict_types=1);

namespace Damoony\Data\Account;

use DateTimeImmutable;

final readonly class AliasAccess
{
    public function __construct(
        public string $state,
        public string $plan,
        public ?DateTimeImmutable $endsAt = null,
    ) {
    }

    public function isOpen(): bool
    {
        return in_array($this->state, ['trial', 'free', 'subscription'], true);
    }
}
