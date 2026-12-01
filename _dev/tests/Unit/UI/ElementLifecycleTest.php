<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\UI;

use Damoony\UI\Builder;
use Damoony\UI\Element;
use Damoony\UI\Text;
use PHPUnit\Framework\TestCase;

final class ElementLifecycleTest extends TestCase
{
    public function testAppendAndPrependSetParent(): void
    {
        $root = new Element('div');
        $first = new Element('p');
        $last = new Element('span');

        $root->append($first)->prepend($last);

        self::assertSame($root, $first->parent());
        self::assertSame($root, $last->parent());
    }

    public function testClearDetachesChildren(): void
    {
        $root = new Element('div');
        $child = new Element('p');
        $root->append($child);

        $root->clear();

        self::assertSame([], $root->children());
        self::assertNull($child->parent());
    }

    public function testReplaceChildRebindsParent(): void
    {
        $root = new Element('div');
        $old = new Element('p');
        $new = new Element('span');
        $root->append($old);

        $root->replaceChild($old, $new);

        self::assertNull($old->parent());
        self::assertSame($root, $new->parent());
        self::assertSame([$new], $root->children());
    }

    public function testBuilderTagAddsAttrsAndEscapes(): void
    {
        $el = Builder::tag('a', ['href' => '/x?a=1&b=2'], false);
        $el->content('A & B');

        self::assertSame(
            '<a href="/x?a=1&amp;b=2">A &amp; B</a>',
            $el->release(),
        );
    }

    public function testBuilderTagSelfClosing(): void
    {
        $el = Builder::tag('input', ['type' => 'text'], true);

        self::assertSame('<input type="text" />', $el->release());
    }

    public function testTextRawIsNotEscaped(): void
    {
        self::assertSame('<b>x</b>', Text::raw('<b>x</b>')->release());
    }
}
