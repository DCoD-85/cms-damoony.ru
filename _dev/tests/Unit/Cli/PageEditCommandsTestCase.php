<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Cli;

use Damoony\Cli\Commands\PageNewCommand;
use Damoony\Cli\Commands\PageWriteCommand;
use Damoony\Cli\Context;
use Damoony\Cli\Registry;
use Damoony\Cli\Support\ContentRefs;
use Damoony\Cli\Support\SessionGuard;
use Damoony\Cli\Support\TargetResolver;
use Damoony\Core\Files\Paths;
use Damoony\Core\Settings\SiteConfig;
use Damoony\Core\Settings\SiteConfigWriter;
use PHPUnit\Framework\TestCase;

abstract class PageEditCommandsTestCase extends TestCase
{
    protected const HASH = '0123456789abcdef';

    protected string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/damoony_cli_edit_' . bin2hex(random_bytes(6));
        mkdir($this->root . '/config', 0o775, true);

        $writer = SiteConfigWriter::forRoot($this->root);
        $writer->ensureProject('damoony.ru', 'damoony.ru', 'damoony_ru');
        $writer->ensureMirror('damoony.ru', 'damoony.ru');
        $writer->ensureAlias('damoony.ru', 'www', ['ru', 'en']);

        $alg = $this->root . '/app/damoony.ru/www/algoritm';
        mkdir($alg . '/about', 0o775, true);

        file_put_contents($alg . '/algoritm.php', "<?php\n\nfinal class algoritm\n{\n}\n");
        file_put_contents(
            $alg . '/algoritm.rules.json',
            json_encode(['available' => ['' => '^$', 'lang' => '^([a-z]{2})$', 'about' => '^about$'], 'auth' => false], JSON_PRETTY_PRINT),
        );
        file_put_contents($alg . '/algoritm.editor.json', "[]\n");
        file_put_contents($alg . '/about/algoritm_about.php', "<?php\n\nfinal class algoritm_about\n{\n}\n");
        file_put_contents($alg . '/about/algoritm_about.rules.json', json_encode(['available' => ['' => '^$'], 'auth' => false], JSON_PRETTY_PRINT));
        file_put_contents($alg . '/about/algoritm_about.editor.json', "[]\n");
    }

    protected function tearDown(): void
    {
        $this->rrmdir($this->root);
    }

    protected function resolver(): TargetResolver
    {
        return new TargetResolver(SiteConfig::fromFile(Registry::configPath($this->root)));
    }

    protected function pageNew(): PageNewCommand
    {
        $paths = new Paths($this->root);

        return new PageNewCommand($paths, $this->resolver(), new SessionGuard($paths));
    }

    protected function pageWrite(): PageWriteCommand
    {
        $paths = new Paths($this->root);

        return new PageWriteCommand($paths, $this->resolver(), new ContentRefs($paths), new SessionGuard($paths));
    }

    protected function context(): Context
    {
        return new Context(static function (string $m, bool $ok = true, string $d = ''): void {
        });
    }

    protected function dryRunContext(): Context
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
