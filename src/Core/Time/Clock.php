<?php

declare(strict_types=1);

namespace Damoony\Core\Time;

/**
 * Единый источник текущего времени. Все бизнес-сравнения — в UTC.
 */
interface Clock
{
    public function now(): \DateTimeImmutable;
}
