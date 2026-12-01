<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Cli;

use Damoony\Cli\Commands\SystemCleanCommand;
use Damoony\Cli\Context;
use Damoony\Cli\Support\TrashScanner;
use Damoony\Core\Files\Paths;
use Damoony\Core\Settings\MaintenanceConfig;
use Damoony\Core\Settings\ObservabilityConfig;
use PHPUnit\Framework\TestCase;

final class SystemCleanWizardTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/damoony_clean_' . bin2hex(random_bytes(6));
        mkdir($this->root . '/var/wizard', 0o775, true);
        mkdir($this->root . '/app', 0o775, true);
        mkdir($this->root . '/www/media', 0o775, true);
        mkdir($this->root . '/config', 0o775, true);
    }

    protected function tearDown(): void
    {
        $this->rrmdir($this->root);
    }

    public function testPrunesOnlyStaleWizardSessions(): void
    {
        $paths = new Paths($this->root);
        $old = $this->root . '/var/wizard/old.json';
        $fresh = $this->root . '/var/wizard/fresh.json';
        file_put_contents($old, '{"stage":"init"}');
        file_put_contents($fresh, '{"stage":"init"}');
        touch($old, time() - 3 * 86400);

        $command = new SystemCleanCommand(
            $paths,
            new TrashScanner($paths),
            MaintenanceConfig::defaults(),
            ObservabilityConfig::defaults(),
        );

        $result = $command->run(['force' => '1'], new Context(static function (): void {
        }));

        self::assertTrue($result->ok);
        self::assertFileDoesNotExist($old);
        self::assertFileExists($fresh);
    }

    private function rrmdir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . '/' . $entry;
            is_dir($path) ? $this->rrmdir($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}
