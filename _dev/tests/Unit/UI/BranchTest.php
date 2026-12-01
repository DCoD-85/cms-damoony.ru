<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\UI;

use Damoony\UI\Builder;
use PHPUnit\Framework\TestCase;

final class BranchTest extends TestCase
{
    public function testFormBranchesWrapperElementAndInside(): void
    {
        $form = Builder::form(['action' => '/save/', 'method' => 'post']);
        $form->append(Builder::input('email', 'email'));

        self::assertSame('form', $form->tag());
        self::assertSame('div', $form->wrapper()?->tag());
        self::assertSame('ui-form', $form->wrapper()?->attrs()->get('class') ?? implode(' ', $form->wrapper()->attrs()->classes()));
        self::assertSame(
            '<div class="ui-form"><form action="/save/" method="post">'
            . '<input class="ui-input" type="email" name="email" /></form></div>',
            $form->release(),
        );
    }

    public function testWrapperIsSeparateFromElement(): void
    {
        $form = Builder::form();
        $form->attrs()->add('action', '/a/');
        $form->wrapper()?->attrs()->classAdd('ui-card');

        self::assertSame('/a/', $form->attrs()->get('action'));
        self::assertSame(['ui-form', 'ui-card'], $form->wrapper()?->attrs()->classes());
        self::assertStringStartsWith('<div class="ui-form ui-card"><form action="/a/">', $form->release());
    }

    public function testTableBranchesRowsBottomUp(): void
    {
        $table = Builder::table()->append(
            Builder::tr()->append(
                Builder::td('Аня'),
                Builder::td('a@x'),
            ),
        );

        self::assertSame('table', $table->tag());
        self::assertSame(
            '<div class="ui-table"><table><tr class="ui-tr">'
            . '<td class="ui-td">Аня</td><td class="ui-td">a@x</td>'
            . '</tr></table></div>',
            $table->release(),
        );
    }

    public function testVoidCannotHaveChildren(): void
    {
        $this->expectException(\LogicException::class);
        Builder::el('img', ['src' => '/x.png'])->append('x');
    }

    public function testWrapperShellCannotHaveChildren(): void
    {
        $form = Builder::form();

        $this->expectException(\LogicException::class);
        $form->wrapper()?->append('x');
    }

    public function testUrlsAreSanitizedByDefault(): void
    {
        self::assertSame('<a href="#">x</a>', Builder::a('javascript:alert(1)', 'x')->release());
        self::assertSame('<img src="" />', Builder::img('javascript:alert(1)')->release());
        self::assertSame('<form action="#"></form>', Builder::el('form', ['action' => 'javascript:alert(1)'])->release());
    }

    public function testTextLeafIsEscapedByDefault(): void
    {
        self::assertSame('&lt;b&gt;', Builder::text('<b>')->release());
        self::assertSame('<b>', Builder::text('<b>', true)->release());
    }
}
