<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\App;

use Damoony\Core\App\PageHandler;
use Damoony\Core\Domain\DomainContext;
use Damoony\Core\Domain\DomainResolverInterface;
use Damoony\Core\Error\ErrorPage;
use Damoony\Core\Flash;
use Damoony\Core\Http\Request;
use Damoony\Core\Routing\RouteMatch;
use Damoony\Core\Session\SessionInterface;
use Damoony\UI\Region\RegionContext;
use PHPUnit\Framework\TestCase;

final class PageHandlerTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        ErrorPage::bootstrap(
            fallback: 'ru',
            langDir: dirname(__DIR__, 4) . '/lang',
        );

        $this->root = sys_get_temp_dir() . '/damoony_ph_' . bin2hex(random_bytes(4));
        mkdir($this->root, 0o777, true);
    }

    protected function tearDown(): void
    {
        $this->rmrf($this->root);
    }

    private function rmrf(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $i) {
            if ($i === '.' || $i === '..') {
                continue;
            }
            $p = $dir . '/' . $i;
            is_dir($p) ? $this->rmrf($p) : @unlink($p);
        }
        @rmdir($dir);
    }

    private function resolver(): DomainResolverInterface
    {
        return new class () implements DomainResolverInterface {
            public function resolve(string $host): DomainContext
            {
                throw new \LogicException('not used');
            }

            public function exists(string $domain): bool
            {
                return true;
            }

            public function real(string $domain): string
            {
                return $domain;
            }

            public function namespace(string $domain): string
            {
                return 'example';
            }
        };
    }

    private function ctx(): RegionContext
    {
        $paths = new \Damoony\Core\Files\Paths(sys_get_temp_dir());

        return new RegionContext(
            new Request('GET', '/'),
            new DomainContext('example.ru', 'example.ru', 'www', 'default', 'ru-RU', true),
            null,
            ['paths' => $paths],
        );
    }

    private function ajaxCtx(): RegionContext
    {
        $session = new class () implements SessionInterface {
            /** @var array<string, mixed> */
            private array $data = [];

            public function start(): void
            {
            }

            public function isStarted(): bool
            {
                return true;
            }

            public function get(string $key, mixed $default = null): mixed
            {
                return $this->data[$key] ?? $default;
            }

            public function set(string $key, mixed $value): void
            {
                $this->data[$key] = $value;
            }

            public function remove(string $key): void
            {
                unset($this->data[$key]);
            }

            public function regenerate(): void
            {
            }

            public function destroy(): void
            {
                $this->data = [];
            }
        };

        return new RegionContext(
            new Request('POST', '/ajax', [], [], ['x-requested-with' => 'XMLHttpRequest']),
            new DomainContext('example.ru', 'example.ru', 'www', 'default', 'ru-RU', true),
            null,
            [
                'paths' => new \Damoony\Core\Files\Paths(sys_get_temp_dir()),
                'flash' => new Flash($session),
            ],
        );
    }

    private function writePage(string $rel, string $chain, string $code): void
    {
        $dir = $this->root . '/app/example.ru/www/algoritm'
            . ($rel === '' ? '' : '/' . $rel);
        if (!is_dir($dir)) {
            mkdir($dir, 0o777, true);
        }
        file_put_contents($dir . '/' . $chain . '.php', $code);
    }

    public function testRendersNodeViaDocument(): void
    {
        $this->writePage('ph_about', 'algoritm_ph_about', <<<'PHP'
            <?php
            namespace example\www;
            use Damoony\UI\Page\Page;
            use Damoony\Core\Http\Response;
            use Damoony\UI\Builder;
            use Damoony\UI\Node;
            final class algoritm_ph_about extends Page {
                protected function content(): Node|Response|null {
                    return Builder::div('page')->content('about');
                }
            }
            PHP);

        $h = new PageHandler($this->root, $this->resolver());
        $r = $h->handle(RouteMatch::found('algoritm_ph_about', 'ph_about'), $this->ctx());

        self::assertSame(200, $r->status);
        self::assertStringContainsString('<div class="page">about</div>', $r->body);
    }

    public function testReturnsResponseDirectly(): void
    {
        $this->writePage('ph_api', 'algoritm_ph_api', <<<'PHP'
            <?php
            namespace example\www;
            use Damoony\UI\Page\Page;
            use Damoony\Core\Http\Response;
            use Damoony\UI\Node;
            final class algoritm_ph_api extends Page {
                protected function content(): Node|Response|null {
                    return Response::json(['ok' => true]);
                }
            }
            PHP);

        $h = new PageHandler($this->root, $this->resolver());
        $r = $h->handle(RouteMatch::found('algoritm_ph_api', 'ph_api'), $this->ctx());

        self::assertSame(200, $r->status);
        self::assertSame('application/json; charset=utf-8', $r->headers['content-type']);
    }

    public function testMissingFileReturns404(): void
    {
        $h = new PageHandler($this->root, $this->resolver());
        $r = $h->handle(RouteMatch::found('algoritm_ph_nope', 'ph_nope'), $this->ctx());
        self::assertSame(404, $r->status);
    }

    public function testNullResultReturns204NoContent(): void
    {
        $this->writePage('ph_nul', 'algoritm_ph_nul', <<<'PHP'
            <?php
            namespace example\www;
            use Damoony\UI\Page\Page;
            final class algoritm_ph_nul extends Page {
            }
            PHP);

        $h = new PageHandler($this->root, $this->resolver());
        $r = $h->handle(RouteMatch::found('algoritm_ph_nul', 'ph_nul'), $this->ctx());
        self::assertSame(204, $r->status);
    }

    public function testAjaxFlashErrorBecomesMessage(): void
    {
        $this->writePage('ph_ajax', 'algoritm_ph_ajax', <<<'PHP'
            <?php
            namespace example\www;
            use Damoony\Core\Flash;
            use Damoony\UI\Builder;
            use Damoony\UI\Node;
            use Damoony\UI\Page\Page;
            final class algoritm_ph_ajax extends Page {
                protected function content(): Node {
                    $flash = $this->context->service('flash');
                    if ($flash instanceof Flash) {
                        $flash->add('error', 'bad');
                    }
                    return Builder::div('page');
                }
            }
            PHP);

        $r = new PageHandler($this->root, $this->resolver())
            ->handle(RouteMatch::found('algoritm_ph_ajax', 'ph_ajax'), $this->ajaxCtx());

        self::assertSame(200, $r->status);
        $data = json_decode($r->body, true, 512, JSON_THROW_ON_ERROR);
        self::assertFalse($data['ok']);
        self::assertSame([['type' => 'error', 'text' => 'bad']], $data['messages']);
        self::assertStringNotContainsString('toast-item', $data['blocks']['toast'] ?? '');
    }

    public function testProdHidesExceptionMessage(): void
    {
        $this->writePage('test', 'algoritm_test', <<<'PHP'
            <?php
            declare(strict_types=1);
            namespace example\www;
            use Damoony\UI\Page\Page;
            use Damoony\UI\Node;
            use Damoony\Core\Http\Response;
            final class algoritm_test extends Page {
                protected function content(): Node|Response|null {
                    throw new \RuntimeException('SUPER_SECRET_ERROR_MESSAGE');
                }
            }
            PHP);

        $handler = new PageHandler($this->root, $this->resolver());
        $match = RouteMatch::found('algoritm_test', 'test');
        $context = $this->ctx();

        // 1. PROD: сообщение скрыто, локализованный fallback
        putenv('APP_ENV=prod');
        $_ENV['APP_ENV'] = 'prod';
        $response = $handler->handle($match, $context);
        self::assertSame(500, $response->status);
        self::assertStringNotContainsString('SUPER_SECRET_ERROR_MESSAGE', $response->body);
        self::assertStringContainsString('Ошибка сервера', $response->body);
        self::assertStringContainsString('Что-то пошло не так', $response->body);

        // 2. DEV: сообщение видно
        putenv('APP_ENV=dev');
        $_ENV['APP_ENV'] = 'dev';
        $response = $handler->handle($match, $context);
        self::assertStringContainsString('SUPER_SECRET_ERROR_MESSAGE', $response->body);

        // Очистка
        putenv('APP_ENV');
        unset($_ENV['APP_ENV']);
    }
}
