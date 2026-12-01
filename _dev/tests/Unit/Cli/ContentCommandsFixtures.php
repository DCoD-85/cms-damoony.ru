<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Cli;

use Damoony\Cli\Commands\ContentGcCommand;
use Damoony\Cli\Commands\ContentListCommand;
use Damoony\Cli\Commands\ContentRemoveCommand;
use Damoony\Cli\Commands\ContentStoreCommand;
use Damoony\Cli\Context;
use Damoony\Cli\Support\ContentLayout;
use Damoony\Cli\Support\TargetResolver;
use Damoony\Core\Files\Paths;
use Damoony\Core\Settings\MaintenanceConfig;
use Damoony\Core\Settings\SiteConfig;
use Damoony\Core\Settings\SiteConfigWriter;

trait ContentCommandsFixtures
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/damoony_cli_content_' . bin2hex(random_bytes(6));
        mkdir($this->root . '/config', 0o775, true);

        $writer = SiteConfigWriter::forRoot($this->root);
        $writer->ensureProject('damoony.ru', 'damoony.ru', 'damoony_ru');
        $writer->ensureMirror('damoony.ru', 'damoony.ru');
        $writer->ensureMirror('damoony.ru', 'damoony3.ru');
        $writer->ensureAlias('damoony.ru', 'www');

        file_put_contents(
            $this->root . '/config/agent.config',
            json_encode(['allowed_domains' => ['damoony.ru']]),
        );

        mkdir($this->root . '/app/damoony.ru/www/algoritm', 0o775, true);
        file_put_contents($this->root . '/app/damoony.ru/www/algoritm/algoritm.php', "<?php\n");
    }

    protected function tearDown(): void
    {
        $this->rrmdir($this->root);
    }

    private function png(int $width = 200, int $height = 200): string
    {
        $image = imagecreatetruecolor($width, $height);
        self::assertNotFalse($image);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 10, 20, 30));

        ob_start();
        imagepng($image);
        $bytes = (string) ob_get_clean();

        return $bytes;
    }

    private function site(): SiteConfig
    {
        return SiteConfig::fromFile($this->root . '/config/site.config');
    }

    private function resolver(): TargetResolver
    {
        return new TargetResolver($this->site());
    }

    private function layout(): ContentLayout
    {
        return new ContentLayout(new Paths($this->root));
    }

    /** @param array<string, mixed> $config */
    private function store(array $config = []): ContentStoreCommand
    {
        return new ContentStoreCommand(new Paths($this->root), $this->resolver(), $this->layout(), MaintenanceConfig::fromArray($config));
    }

    private function remove(): ContentRemoveCommand
    {
        return new ContentRemoveCommand(new Paths($this->root), $this->resolver(), $this->layout());
    }

    private function listContent(): ContentListCommand
    {
        return new ContentListCommand(new Paths($this->root), $this->resolver(), $this->layout());
    }

    /** @param array<string, mixed> $config */
    private function gc(array $config = []): ContentGcCommand
    {
        return new ContentGcCommand(new Paths($this->root), $this->layout(), MaintenanceConfig::fromArray($config));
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
        foreach (scandir($dir) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            is_dir($path) ? $this->rrmdir($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}
