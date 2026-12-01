<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Cli;

use Damoony\Cli\CommandInterface;
use Damoony\Cli\Commands\AlertNotifyCommand;
use Damoony\Cli\Commands\CronRunCommand;
use Damoony\Cli\Context;
use Damoony\Cli\Result;
use Damoony\Core\Files\Paths;
use Damoony\Core\Settings\MaintenanceConfig;
use Damoony\Core\Settings\ObservabilityConfig;
use Damoony\Core\Settings\SiteConfig;
use Damoony\Core\Settings\SiteConfigWriter;

/**
 * Фикстура и стабы задач для тестов CronRunCommand.
 */
abstract class CronRunTestSupport extends CliCommandsTestSupport
{
    protected function rootPrefix(): string
    {
        return 'damoony_cron';
    }

    protected function prepareFixtures(): void
    {
        mkdir($this->root . '/var', 0o775, true);

        $writer = SiteConfigWriter::forRoot($this->root);
        $writer->ensureProject('damoony.ru', 'damoony.ru', 'damoony_ru');
        $writer->ensureMirror('damoony.ru', 'damoony.ru');
        $writer->ensureAlias('damoony.ru', 'www');
    }

    /**
     * @param array<string, bool> $tasks
     * @param array<string, CommandInterface> $commands
     */
    protected function cron(array $tasks, array $commands): CronRunCommand
    {
        $observability = ObservabilityConfig::defaults();

        // Явно выключаем всё, что не просили: MaintenanceConfig мержит с дефолтами.
        $tasks = array_merge([
            'cleanup' => false,
            'content_gc' => false,
            'backup' => false,
            'structure' => false,
            'health' => false,
        ], $tasks);

        return new CronRunCommand(
            new Paths($this->root),
            SiteConfig::fromFile($this->root . '/config/site.config'),
            MaintenanceConfig::fromArray(['cron' => ['tasks' => $tasks]]),
            new AlertNotifyCommand(new Paths($this->root), $observability),
            $commands,
        );
    }

    /**
     * @param list<string> $calls
     */
    protected function okTask(string $name, array &$calls): CommandInterface
    {
        return new class ($name, $calls) implements CommandInterface {
            /** @param list<string> $calls */
            public function __construct(private readonly string $taskName, private array &$calls)
            {
            }

            public function name(): string
            {
                return $this->taskName;
            }

            public function description(): string
            {
                return 'stub';
            }

            public function run(array $args, Context $context): Result
            {
                $this->calls[] = $this->taskName;

                return new Result();
            }
        };
    }

    /**
     * @param list<string> $calls
     */
    protected function failTask(string $error, array &$calls): CommandInterface
    {
        return new class ($error, $calls) implements CommandInterface {
            /** @param list<string> $calls */
            public function __construct(private readonly string $error, private array &$calls)
            {
            }

            public function name(): string
            {
                return 'failing';
            }

            public function description(): string
            {
                return 'stub';
            }

            public function run(array $args, Context $context): Result
            {
                $this->calls[] = 'failing';
                $r = new Result();
                $r->error($this->error);

                return $r;
            }
        };
    }

    /** @return list<array<string, mixed>> */
    protected function journal(): array
    {
        $files = glob($this->root . '/var/log/cron-*.jsonl') ?: [];
        if ($files === []) {
            return [];
        }

        $rows = [];
        foreach (file($files[0], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $decoded = json_decode($line, true);
            if (is_array($decoded)) {
                $rows[] = $decoded;
            }
        }

        return $rows;
    }

    /** @return list<array<string, mixed>> */
    protected function alerts(): array
    {
        $file = $this->root . '/var/alerts.log';
        if (!is_file($file)) {
            return [];
        }

        $rows = [];
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $decoded = json_decode($line, true);
            if (is_array($decoded)) {
                $rows[] = $decoded;
            }
        }

        return $rows;
    }
}
