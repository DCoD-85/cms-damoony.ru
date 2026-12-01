<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Cli;

use Damoony\Cli\Commands\SchemeCopyCommand;
use Damoony\Cli\Commands\SchemeListCommand;
use Damoony\Cli\Commands\SchemeNewCommand;
use Damoony\Cli\Commands\SchemeRemoveCommand;
use Damoony\Cli\Commands\SchemeSaveCommand;
use Damoony\Cli\Context;
use Damoony\Cli\Support\Quarantine;
use Damoony\Cli\Support\SessionGuard;
use Damoony\Core\Files\Paths;
use Damoony\Core\Settings\SiteConfig;
use Damoony\Core\Settings\SiteConfigWriter;

trait SchemeCommandsFixtures
{
    private string $root;
    private string $schemesDir;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/damoony_cli_scheme_' . bin2hex(random_bytes(6));
        mkdir($this->root . '/config', 0o775, true);

        $writer = SiteConfigWriter::forRoot($this->root);
        $writer->ensureProject('damoony.ru', 'damoony.ru', 'damoony_ru');
        $writer->ensureMirror('damoony.ru', 'damoony.ru');
        $writer->ensureMirror('damoony.ru', 'damoony3.ru');
        $writer->ensureAlias('damoony.ru', 'www');

        $this->schemesDir = $this->root . '/app/damoony.ru/.schemesglobal';
        mkdir($this->schemesDir, 0o775, true);
        mkdir($this->root . '/app/damoony.ru/.blocksglobal/top', 0o775, true);
        file_put_contents(
            $this->root . '/app/damoony.ru/.blocksglobal/top/top.rules.json',
            json_encode(['enabled' => true, 'type' => 'script']),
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

    private function list(): SchemeListCommand
    {
        return new SchemeListCommand(new Paths($this->root), $this->site());
    }

    private function newScheme(): SchemeNewCommand
    {
        return new SchemeNewCommand(new Paths($this->root), $this->site());
    }

    private function copy(): SchemeCopyCommand
    {
        return new SchemeCopyCommand(new Paths($this->root), $this->site());
    }

    private function remove(): SchemeRemoveCommand
    {
        return new SchemeRemoveCommand(new Paths($this->root), $this->site(), new Quarantine());
    }

    private function save(): SchemeSaveCommand
    {
        $paths = new Paths($this->root);

        return new SchemeSaveCommand($paths, $this->site(), new SessionGuard($paths));
    }

    private function context(): Context
    {
        return new Context(static function (string $m, bool $ok = true, string $d = ''): void {
        });
    }

    private function dryRunContext(): Context
    {
        return new Context(static function (string $m, bool $ok = true, string $d = ''): void {
        }, false, true);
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
