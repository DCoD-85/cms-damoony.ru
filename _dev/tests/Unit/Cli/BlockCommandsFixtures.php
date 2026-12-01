<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Cli;

use Damoony\Cli\Commands\BlockEditCommand;
use Damoony\Cli\Commands\BlockListCommand;
use Damoony\Cli\Commands\BlockNewCommand;
use Damoony\Cli\Commands\BlockRemoveCommand;
use Damoony\Cli\Commands\BlockWriteCommand;
use Damoony\Cli\Context;
use Damoony\Cli\Support\BlockFileEditor;
use Damoony\Cli\Support\Quarantine;
use Damoony\Cli\Support\SessionGuard;
use Damoony\Core\Files\Paths;
use Damoony\Core\Settings\SiteConfig;
use Damoony\Core\Settings\SiteConfigWriter;

trait BlockCommandsFixtures
{
    private string $root;
    private string $blocksDir;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/damoony_cli_block_' . bin2hex(random_bytes(6));
        mkdir($this->root . '/config', 0o775, true);

        $writer = SiteConfigWriter::forRoot($this->root);
        $writer->ensureProject('damoony.ru', 'damoony.ru', 'damoony_ru');
        $writer->ensureMirror('damoony.ru', 'damoony.ru');
        $writer->ensureAlias('damoony.ru', 'www');

        $this->blocksDir = $this->root . '/app/damoony.ru/.blocksglobal';
        mkdir($this->blocksDir, 0o775, true);
        mkdir($this->blocksDir . '/center', 0o775, true);
        file_put_contents($this->blocksDir . '/center/center.php', "<?php\n");
        file_put_contents(
            $this->blocksDir . '/center/center.rules.json',
            json_encode(['enabled' => true, 'type' => 'mixed']),
        );
    }

    protected function tearDown(): void
    {
        $this->rrmdir($this->root);
    }

    private function site(): SiteConfig
    {
        return SiteConfig::fromFile($this->root . '/config/site.config');
    }

    private function blockList(): BlockListCommand
    {
        return new BlockListCommand(new Paths($this->root), $this->site());
    }

    private function blockNew(): BlockNewCommand
    {
        return new BlockNewCommand(new Paths($this->root), $this->site());
    }

    private function blockWrite(): BlockWriteCommand
    {
        $paths = new Paths($this->root);

        return new BlockWriteCommand($paths, $this->site(), new SessionGuard($paths));
    }

    private function blockEdit(): BlockEditCommand
    {
        $paths = new Paths($this->root);

        return new BlockEditCommand($paths, $this->site(), new BlockFileEditor($paths));
    }

    private function blockRemove(): BlockRemoveCommand
    {
        return new BlockRemoveCommand(new Paths($this->root), $this->site(), new Quarantine());
    }

    private function context(): Context
    {
        return new Context(static function (string $m, bool $ok = true, string $d = ''): void {
        });
    }

    private function rrmdir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir);
        if ($items === false) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            is_dir($path) ? $this->rrmdir($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}
