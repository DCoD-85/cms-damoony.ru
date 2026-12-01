<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Cli;

use Damoony\Cli\Commands\AlliasListCommand;
use Damoony\Cli\Commands\AlliasNewCommand;
use Damoony\Cli\Registry;
use Damoony\Cli\Scaffold\Scaffolder;
use Damoony\Core\Files\Paths;
use Damoony\Core\Settings\SiteConfig;
use Damoony\Core\Settings\SiteConfigWriter;

final class AlliasCommandsTest extends CliCommandsTestSupport
{
    protected function rootPrefix(): string
    {
        return 'damoony_cli_next';
    }

    protected function prepareFixtures(): void
    {
        mkdir($this->root . '/app/damoony.ru/www', 0o775, true);

        $writer = SiteConfigWriter::forRoot($this->root);
        $writer->ensureProject('damoony.ru', 'damoony.ru', 'damoony_ru');
        $writer->ensureMirror('damoony.ru', 'damoony.ru');
        $writer->ensureMirror('damoony.ru', 'damoony3.ru', false);
        $writer->ensureAlias('damoony.ru', 'www', ['ru', 'en']);
        $writer->ensureAlias('damoony.ru', 'docs', ['ru']);
    }

    public function testAlliasListByMirrorHost(): void
    {
        $paths = new Paths($this->root);
        $site = SiteConfig::fromFile(Registry::configPath($this->root));
        $command = new AlliasListCommand($paths, $site);

        $result = $command->run(['domain' => 'damoony3.ru'], $this->context());

        self::assertTrue($result->ok);
        self::assertSame('damoony.ru', $result->data['project']);
        self::assertSame(['www', 'docs'], array_column($result->data['rows'], 'allias'));
        self::assertSame([true, false], array_column($result->data['rows'], 'dir_exists'));
    }

    public function testAlliasListRequiresDomain(): void
    {
        $paths = new Paths($this->root);
        $site = SiteConfig::fromFile(Registry::configPath($this->root));
        $command = new AlliasListCommand($paths, $site);

        $result = $command->run([], $this->context());

        self::assertFalse($result->ok);
        self::assertSame(['Укажите --domain'], $result->errors);
    }

    public function testAlliasListUnknownProject(): void
    {
        $paths = new Paths($this->root);
        $site = SiteConfig::fromFile(Registry::configPath($this->root));
        $command = new AlliasListCommand($paths, $site);

        $result = $command->run(['domain' => 'nope.ru'], $this->context());

        self::assertFalse($result->ok);
        self::assertStringContainsString('не найден в domains_app', $result->errors[0]);
    }

    public function testAlliasNewCreatesStructureAndConfig(): void
    {
        $result = $this->alliasNew()->run(['domain' => 'damoony3.ru', 'name' => 'blog'], $this->context());

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertSame('damoony.ru', $result->data['project']);

        $algoritm = $this->root . '/app/damoony.ru/blog/algoritm';
        self::assertFileExists($algoritm . '/algoritm.php');
        self::assertStringContainsString(
            'namespace damoony_ru\blog;',
            (string) file_get_contents($algoritm . '/algoritm.php'),
        );
        self::assertFileExists($this->root . '/app/damoony.ru/.schemesglobal/blog.php');
        self::assertFileExists($this->root . '/www/media/damoony.ru/blog/skin/default/css/main.css');
        self::assertFileExists($this->root . '/www/media/damoony.ru/blog/skin/default/css/blocks.css');
        self::assertFileExists($this->root . '/www/media/damoony.ru/blog/skin/default/css/top.css');

        // Схема ссылается на скин через токен, а не на несуществующий alias-level CSS.
        $scheme = (string) file_get_contents($this->root . '/app/damoony.ru/.schemesglobal/blog.php');
        self::assertStringContainsString('{skin_path}', $scheme);
        self::assertStringNotContainsString('/media/damoony.ru/blog/css/main.css', $scheme);

        $site = SiteConfig::fromFile(Registry::configPath($this->root));
        self::assertTrue($site->requireProject('damoony.ru')->hasAlias('blog'));
    }

    public function testAlliasNewRejectsExistingAlias(): void
    {
        $result = $this->alliasNew()->run(['domain' => 'damoony.ru', 'name' => 'www'], $this->context());

        self::assertFalse($result->ok);
        self::assertSame(['Алиас уже существует'], $result->errors);
    }

    public function testAlliasNewRestoresDeclaredAliasWithoutFolder(): void
    {
        // docs объявлен в конфиге (langs: ru), но папки нет — структура досоздаётся,
        // языки в конфиге не перетираются.
        $result = $this->alliasNew()->run(['domain' => 'damoony.ru', 'name' => 'docs'], $this->context());

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertFalse($result->data['config_updated']);
        self::assertFileExists($this->root . '/app/damoony.ru/docs/algoritm/algoritm.php');

        $project = SiteConfig::fromFile(Registry::configPath($this->root))->requireProject('damoony.ru');
        self::assertSame(['ru'], $project->aliasLangs('docs'));
    }

    public function testAlliasNewRejectsUnknownProject(): void
    {
        $result = $this->alliasNew()->run(['domain' => 'nope.ru', 'name' => 'blog'], $this->context());

        self::assertFalse($result->ok);
        self::assertStringContainsString('не найден в domains_app', $result->errors[0]);
    }

    public function testAlliasNewRejectsInvalidName(): void
    {
        $result = $this->alliasNew()->run(['domain' => 'damoony.ru', 'name' => 'Bad-Name'], $this->context());

        self::assertFalse($result->ok);
        self::assertSame(['Некорректный алиас'], $result->errors);
    }

    private function alliasNew(): AlliasNewCommand
    {
        $paths = new Paths($this->root);
        $configPath = Registry::configPath($this->root);

        return new AlliasNewCommand(
            $paths,
            SiteConfig::fromFile($configPath),
            new SiteConfigWriter($configPath),
            new Scaffolder($paths),
        );
    }
}
