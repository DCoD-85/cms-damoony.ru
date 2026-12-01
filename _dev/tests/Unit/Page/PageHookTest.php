<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Page;

use Damoony\Core\Http\Response;
use Damoony\UI\Builder;
use Damoony\UI\Element;
use Damoony\UI\Node;
use Damoony\UI\Page\Page;
use Damoony\UI\Region\RegionContext;
use Damoony\UI\Region\RegionRegistry;
use PHPUnit\Framework\TestCase;

final class PageHookTest extends TestCase
{
    public function testBeforeRenderCanModifyAssembledTree(): void
    {
        $page = new class ($this->context(), new RegionRegistry()) extends Page {
            public bool $called = false;

            protected function content(): Node
            {
                return Builder::div()->append(Builder::input('email', 'email'));
            }

            protected function beforeRender(Node $node): void
            {
                $this->called = true;

                $input = $node->findByTag('input');
                if ($input instanceof Element) {
                    $input->attrs()->classAdd('has-error');
                }
            }
        };

        $result = $page->default();

        self::assertTrue($page->called);
        self::assertInstanceOf(Element::class, $result);
        self::assertNotNull($result->findByClass('has-error'));
    }

    public function testBeforeRenderIsSkippedForResponse(): void
    {
        $page = new class ($this->context(), new RegionRegistry()) extends Page {
            public bool $called = false;

            protected function content(): Response
            {
                return Response::redirect('/next');
            }

            protected function beforeRender(Node $node): void
            {
                $this->called = true;
            }
        };

        $result = $page->default();

        self::assertFalse($page->called);
        self::assertInstanceOf(Response::class, $result);
    }

    private function context(): RegionContext
    {
        /** @var RegionContext $context */
        $context = new \ReflectionClass(RegionContext::class)->newInstanceWithoutConstructor();

        return $context;
    }
}
