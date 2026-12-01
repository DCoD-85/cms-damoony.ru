<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Region;

use Damoony\Core\Domain\DomainContext;
use Damoony\Core\Files\Paths;
use Damoony\Core\Http\Request;
use Damoony\UI\Region\RegionContext;
use Damoony\UI\Region\RegionLoader;
use PHPUnit\Framework\TestCase;

final class RegionLoaderTest extends TestCase
{
    private const NS = 'Damoony\\Tests\\RegionLoader\\Fixture';

    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/damoony_region_' . bin2hex(random_bytes(4));
        $domain = $this->root . '/app/example.test';
        mkdir($domain . '/.blocksglobal/left', 0o777, true);
        mkdir($domain . '/www/.blockslocal/left', 0o777, true);

        $this->writeBlock(
            $domain . '/.blocksglobal/left/left.php',
            'blocksglobal_left',
            'global',
        );
        $this->writeBlock(
            $domain . '/www/.blockslocal/left/left.php',
            'blockslocal_www_left',
            'local',
        );
    }

    protected function tearDown(): void
    {
        $this->rmrf($this->root);
    }

    public function testLocalOverridesGlobal(): void
    {
        $registry = $this->loader()->load($this->domain());

        self::assertSame('<div class="block">local</div>', $this->render($registry->get('left')));
    }

    public function testDisabledFillerFallsBackToGlobal(): void
    {
        file_put_contents(
            $this->root . '/app/example.test/www/.blockslocal/left/left.rules.json',
            json_encode(['enabled' => false]),
        );

        $registry = $this->loader()->load($this->domain());

        self::assertSame('<div class="block">global</div>', $this->render($registry->get('left')));
    }

    public function testUseGlobalForcesBase(): void
    {
        $registry = $this->loader()->load($this->domain());
        $registry->useGlobal('left');

        self::assertSame('<div class="block">global</div>', $this->render($registry->get('left')));
    }

    public function testDisabledGlobalWithEnabledLocalStillUsesLocal(): void
    {
        file_put_contents(
            $this->root . '/app/example.test/.blocksglobal/left/left.rules.json',
            json_encode(['enabled' => false]),
        );

        $registry = $this->loader()->load($this->domain());

        self::assertSame('<div class="block">local</div>', $this->render($registry->get('left')));
    }

    public function testDisabledGlobalAndLocalGivesNoRegion(): void
    {
        file_put_contents(
            $this->root . '/app/example.test/.blocksglobal/left/left.rules.json',
            json_encode(['enabled' => false]),
        );
        file_put_contents(
            $this->root . '/app/example.test/www/.blockslocal/left/left.rules.json',
            json_encode(['enabled' => false]),
        );

        $registry = $this->loader()->load($this->domain());

        self::assertFalse($registry->has('left'));
        self::assertNull($registry->get('left'));
    }

    public function testDisabledRegionIsNotReturned(): void
    {
        $registry = $this->loader()->load($this->domain());
        $registry->disable('left');

        self::assertNull($registry->get('left'));
    }

    private function loader(): RegionLoader
    {
        return new RegionLoader(new Paths($this->root));
    }

    private function domain(): DomainContext
    {
        return new DomainContext(
            'example.test',
            'example.test',
            'www',
            'default',
            'ru',
            true,
            null,
            self::NS,
        );
    }

    private function render(?\Damoony\UI\Region\RegionInterface $region): string
    {
        if ($region === null) {
            return '';
        }

        $context = new RegionContext(
            new Request('GET', '/'),
            $this->domain(),
        );

        return $region->render($context)->release();
    }

    private function writeBlock(string $path, string $class, string $text): void
    {
        $code = <<<PHP
            <?php
            namespace %s;
            use Damoony\\UI\\Builder;
            use Damoony\\UI\\Node;
            use Damoony\\UI\\Region\\RegionContext;
            use Damoony\\UI\\Region\\RegionInterface;
            final class %s implements RegionInterface {
                public function name(): string { return 'left'; }
                public function enabled(): bool { return true; }
                public function render(RegionContext \$context): Node {
                    return Builder::div('block')->content('%s');
                }
            }
            PHP;

        file_put_contents($path, sprintf($code, self::NS, $class, $text));
    }

    private function rmrf(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            is_dir($path) ? $this->rmrf($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}
