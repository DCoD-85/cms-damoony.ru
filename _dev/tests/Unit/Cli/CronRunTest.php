<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Cli;

final class CronRunTest extends CronRunTestSupport
{
    public function testRunsEnabledTasksAndWritesJournal(): void
    {
        $calls = [];
        $command = $this->cron(
            ['cleanup' => true, 'health' => true],
            [
                'cleanup' => $this->okTask('cleanup', $calls),
                'health' => $this->okTask('health', $calls),
                'backup' => $this->okTask('backup', $calls),
            ],
        );

        $result = $command->run([], $this->context());

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertSame(['cleanup', 'health'], $calls);
        self::assertSame(0, $result->data['failed']);

        $journal = $this->journal();
        self::assertCount(3, $journal); // 2 задачи + _cron
        self::assertSame('_cron', $journal[2]['task']);
        self::assertTrue($journal[2]['ok']);
    }

    public function testFailingTaskTriggersAlertAndExitError(): void
    {
        $calls = [];
        $command = $this->cron(
            ['cleanup' => true],
            ['cleanup' => $this->failTask('boom', $calls)],
        );

        $result = $command->run([], $this->context());

        self::assertFalse($result->ok);
        self::assertSame(1, $result->data['failed']);

        $alerts = $this->alerts();
        self::assertCount(1, $alerts);
        self::assertSame('error', $alerts[0]['level']);
        self::assertSame('cron', $alerts[0]['source']);
        self::assertStringContainsString('boom', $alerts[0]['message']);
    }

    public function testDisabledTasksAreSkipped(): void
    {
        $calls = [];
        $command = $this->cron(
            ['cleanup' => false, 'health' => true],
            [
                'cleanup' => $this->okTask('cleanup', $calls),
                'health' => $this->okTask('health', $calls),
            ],
        );

        $result = $command->run([], $this->context());

        self::assertTrue($result->ok);
        self::assertSame(['health'], $calls);
    }

    public function testSelectedTaskOnly(): void
    {
        $calls = [];
        $command = $this->cron(
            ['cleanup' => true, 'health' => true],
            [
                'cleanup' => $this->okTask('cleanup', $calls),
                'health' => $this->okTask('health', $calls),
            ],
        );

        $result = $command->run(['task' => 'health'], $this->context());

        self::assertTrue($result->ok);
        self::assertSame(['health'], $calls);
    }

    public function testUnknownTaskRejected(): void
    {
        $calls = [];
        $command = $this->cron(['cleanup' => true], ['cleanup' => $this->okTask('cleanup', $calls)]);

        $result = $command->run(['task' => 'ghost'], $this->context());

        self::assertFalse($result->ok);
        self::assertStringContainsString('Неизвестная задача', $result->errors[0]);
    }
}
