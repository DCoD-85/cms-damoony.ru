<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Cli;

use Damoony\Cli\Commands\AlliasRemoveCommand;
use Damoony\Cli\Commands\DomainRemoveCommand;
use Damoony\Cli\Support\Quarantine;
use Damoony\Core\Files\Paths;
use Damoony\Core\Settings\SiteConfigWriter;

final class DomainLifecycleCommandsTest extends CliCommandsTestSupport
{
    protected function rootPrefix(): string
    {
        return 'damoony_cli_lifecycle';
    }

    protected function prepareFixtures(): void
    {
        mkdir($this->root . '/app/damoony.ru/www', 0o775, true);
        mkdir($this->root . '/app/damoony.ru/blog', 0o775, true);
        mkdir($this->root . '/www/media/damoony.ru/www', 0o775, true);
        mkdir($this->root . '/www/media/damoony.ru/blog', 0o775, true);

        $writer = SiteConfigWriter::forRoot($this->root);
        $writer->ensureProject('damoony.ru', 'damoony.ru', 'damoony_ru');
        $writer->ensureMirror('damoony.ru', 'damoony.ru');
        $writer->ensureMirror('damoony.ru', 'damoony3.ru');
        $writer->ensureAlias('damoony.ru', 'www');
        $writer->ensureAlias('damoony.ru', 'blog');
    }

    public function testDomainRemoveRequiresForce(): void
    {
        $result = $this->domainRemove()->run(['domain' => 'damoony.ru'], $this->context());

        self::assertFalse($result->ok);
        self::assertStringContainsString('--force', $result->errors[0]);
    }

    public function testDomainRemoveRequiresCascadeWithMirrors(): void
    {
        $result = $this->domainRemove()->run(['domain' => 'damoony.ru', 'force' => '1'], $this->context());

        self::assertFalse($result->ok);
        self::assertStringContainsString('--cascade', $result->errors[0]);
    }

    public function testDomainRemoveRejectsMirrorInput(): void
    {
        $result = $this->domainRemove()->run(['domain' => 'damoony3.ru', 'force' => '1', 'cascade' => '1'], $this->context());

        self::assertFalse($result->ok);
        self::assertStringContainsString('Укажите --domain=damoony.ru', $result->errors[0]);
    }

    public function testDomainRemoveDryRunKeepsEverything(): void
    {
        $result = $this->domainRemove()->run(
            ['domain' => 'damoony.ru', 'force' => '1', 'cascade' => '1'],
            $this->dryRunContext(),
        );

        self::assertTrue($result->ok);
        self::assertTrue($result->data['dry_run']);
        self::assertDirectoryExists($this->root . '/app/damoony.ru');
        self::assertTrue($this->site()->has('damoony.ru'));
    }

    public function testDomainRemoveQuarantinesAndCleansConfig(): void
    {
        $result = $this->domainRemove()->run(
            ['domain' => 'damoony.ru', 'force' => '1', 'cascade' => '1'],
            $this->context(),
        );

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertDirectoryDoesNotExist($this->root . '/app/damoony.ru');
        self::assertDirectoryDoesNotExist($this->root . '/www/media/damoony.ru');

        $trashApp = glob($this->root . '/app/damoony.ru_trash_*') ?: [];
        $trashMedia = glob($this->root . '/www/media/.trash/damoony.ru_trash_*') ?: [];
        self::assertNotEmpty($trashApp);
        self::assertNotEmpty($trashMedia);

        self::assertFalse($this->site()->has('damoony.ru'));
        self::assertSame([], $this->site()->hostMap());
    }

    public function testAlliasRemoveRequiresForce(): void
    {
        $result = $this->alliasRemove()->run(['domain' => 'damoony.ru', 'name' => 'blog'], $this->context());

        self::assertFalse($result->ok);
        self::assertStringContainsString('--force', $result->errors[0]);
    }

    public function testAlliasRemoveQuarantinesAndCleansConfig(): void
    {
        // Схема алиаса должна уйти в карантин вместе с ним, а не остаться сиротой.
        $schemesDir = $this->root . '/app/damoony.ru/.schemesglobal';
        mkdir($schemesDir, 0o775, true);
        file_put_contents($schemesDir . '/blog.php', "<?php\n\nreturn [];\n");
        file_put_contents($schemesDir . '/blog.rules.json', "{\"enabled\":true}\n");

        $result = $this->alliasRemove()->run(
            ['domain' => 'damoony.ru', 'name' => 'blog', 'force' => '1'],
            $this->context(),
        );

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertDirectoryDoesNotExist($this->root . '/app/damoony.ru/blog');
        self::assertDirectoryDoesNotExist($this->root . '/www/media/damoony.ru/blog');
        self::assertFalse($this->site()->requireProject('damoony.ru')->hasAlias('blog'));
        self::assertTrue($this->site()->requireProject('damoony.ru')->hasAlias('www'));

        self::assertFileDoesNotExist($schemesDir . '/blog.php');
        self::assertFileDoesNotExist($schemesDir . '/blog.rules.json');

        $trash = glob($this->root . '/app/damoony.ru/blog_trash_*') ?: [];
        self::assertCount(1, $trash);
        self::assertFileExists($trash[0] . '/.schemesglobal/blog.php');
    }

    public function testAlliasRemoveUnknownIsHarmless(): void
    {
        $result = $this->alliasRemove()->run(
            ['domain' => 'damoony.ru', 'name' => 'ghost', 'force' => '1'],
            $this->context(),
        );

        self::assertTrue($result->ok);
        self::assertCount(1, $result->warnings);
    }

    private function domainRemove(): DomainRemoveCommand
    {
        return new DomainRemoveCommand(
            new Paths($this->root),
            $this->site(),
            $this->writer(),
            new Quarantine(),
        );
    }

    private function alliasRemove(): AlliasRemoveCommand
    {
        return new AlliasRemoveCommand(
            new Paths($this->root),
            $this->site(),
            $this->writer(),
            new Quarantine(),
        );
    }
}
