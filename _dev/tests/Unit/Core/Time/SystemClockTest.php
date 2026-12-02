<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Core\Time;

use Damoony\Core\Time\SystemClock;
use PHPUnit\Framework\TestCase;

final class SystemClockTest extends TestCase
{
    public function testNowIsUtc(): void
    {
        $now = new SystemClock()->now();

        self::assertSame('UTC', $now->getTimezone()->getName());
    }

    public function testNowIsCloseToSystemTime(): void
    {
        $before = time();
        $now = new SystemClock()->now()->getTimestamp();
        $after = time();

        self::assertGreaterThanOrEqual($before, $now);
        self::assertLessThanOrEqual($after, $now);
    }
}
