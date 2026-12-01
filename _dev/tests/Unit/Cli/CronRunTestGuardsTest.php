<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Cli;

use Damoony\Core\Files\Fs;

final class CronRunTestGuardsTest extends CronRunTestSupport
{
    public function testDryRunDoesNotExecute(): void
    {
        $calls = [];
        $command = $this->cron(['cleanup' => true], ['cleanup' => $this->okTask('cleanup', $calls)]);

        $result = $command->run([], $this->dryRunContext());

        self::assertTrue($result->ok);
        self::assertSame([], $calls);
        self::assertTrue($result->data['dry_run']);
    }

    public function testSkipsWhenLocked(): void
    {
        $lockDir = $this->root . '/var/locks';
        Fs::mkdir($lockDir);
        $handle = fopen($lockDir . '/cron.lock', 'c');
        self::assertIsResource($handle);
        self::assertTrue(flock($handle, LOCK_EX | LOCK_NB));

        $calls = [];
        $command = $this->cron(['cleanup' => true], ['cleanup' => $this->okTask('cleanup', $calls)]);

        $result = $command->run([], $this->context());

        self::assertTrue($result->ok);
        self::assertSame([], $calls);
        self::assertTrue($result->data['skipped']);
        self::assertNotEmpty($result->warnings);

        flock($handle, LOCK_UN);
        fclose($handle);
    }
}
