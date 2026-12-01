<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\UI;

use Damoony\Core\Security\Csrf;
use Damoony\Core\Session\SessionInterface;
use Damoony\UI\Builder;
use PHPUnit\Framework\TestCase;

final class BuilderCsrfTest extends TestCase
{
    protected function tearDown(): void
    {
        Builder::withCsrf(null);
    }

    public function testFormGetsCsrfFieldAutomatically(): void
    {
        $session = $this->session();
        $csrf = new Csrf($session);
        Builder::withCsrf($csrf);

        $form = Builder::form(['action' => '/save/', 'method' => 'post']);
        $html = $form->release();

        self::assertStringContainsString('<input type="hidden" name="_csrf" value="' . $csrf->token() . '" />', $html);
        self::assertStringStartsWith('<div class="ui-form"><form action="/save/" method="post">', $html);
    }

    public function testNoCsrfFieldWithoutRequestService(): void
    {
        $form = Builder::form(['method' => 'post']);

        self::assertStringNotContainsString('_csrf', $form->release());
    }

    private function session(): SessionInterface
    {
        return new class () implements SessionInterface {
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
    }
}
