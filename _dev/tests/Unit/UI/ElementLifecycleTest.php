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

    public function testWrapperIsSeparateAndRemovable(): void
    {
        $form = new Element('form');
        $form->attrs()->add('method', 'post');
        $wrapper = new Element('div', ['class' => 'ui-form']);

        $form->wrapWith($wrapper);

        self::assertTrue($form->hasWrapper());
        self::assertSame($wrapper, $form->wrapper());
        self::assertSame([], $form->children());
        self::assertSame('post', $form->attrs()->get('method'));
        self::assertSame(['ui-form'], $form->wrapper()->attrs()->classes());

        $form->withoutWrapper();

        self::assertFalse($form->hasWrapper());
        self::assertSame('<form method="post"></form>', $form->release());
    }

    public function testWrapperCanBeReplaced(): void
    {
        $form = new Element('form');
        $form->wrapWith(new Element('div', ['class' => 'old']));
        $form->wrapWith(new Element('section', ['class' => 'new']));

        self::assertSame('section', $form->wrapper()->tag());
        self::assertSame('<section class="new"><form></form></section>', $form->release());
    }

    public function testBuilderTagAddsAttrsAndEscapes(): void
    {
        $el = Builder::el('a', ['href' => '/x?a=1&b=2']);
        $el->content('A & B');

        self::assertSame(
            '<a href="/x?a=1&amp;b=2">A &amp; B</a>',
            $el->release(),
        );
    }

    public function testBuilderTagSelfClosing(): void
    {
        $el = Builder::el('input', ['type' => 'text']);

        self::assertSame('<input type="text" />', $el->release());
    }

    public function testTextRawIsNotEscaped(): void
    {
        self::assertSame('<b>x</b>', Text::raw('<b>x</b>')->release());
    }
}
