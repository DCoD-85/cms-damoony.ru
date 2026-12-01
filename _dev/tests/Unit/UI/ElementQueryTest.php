<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\UI;

use Damoony\UI\Builder;
use Damoony\UI\Element;
use PHPUnit\Framework\TestCase;

final class ElementQueryTest extends TestCase
{
    public function testFindByTagAndClass(): void
    {
        $root = Builder::div('root')->append(
            Builder::el('section')->append(
                Builder::p('lead')->content('Text'),
                Builder::input('email', 'email'),
            ),
        );

        self::assertSame('p', $root->findByTag('p')?->tag());
        self::assertSame('input', $root->findByTag('input')?->tag());
        self::assertNull($root->findByTag('form'));

        self::assertSame('lead', implode(' ', $root->findByClass('lead')?->attrs()->classes() ?? []));
        self::assertNull($root->findByClass('missing'));
    }

    public function testFindAllReturnsNestedMatchesInOrder(): void
    {
        $root = Builder::div()->append(
            Builder::span('a'),
            Builder::div()->append(
                Builder::span('b'),
                Builder::span('a'),
            ),
        );

        $spans = $root->findAll(static fn (Element $el): bool => $el->tag() === 'span');

        self::assertCount(3, $spans);
        self::assertSame(['a', 'b', 'a'], array_map(
            static fn (Element $el): string => implode(' ', $el->attrs()->classes()),
            $spans,
        ));
    }

    public function testWrapperIsNotPartOfSearch(): void
    {
        $form = Builder::form();
        $form->wrapper()?->attrs()->classAdd('ui-form');

        self::assertNull($form->findByClass('ui-form'));
        self::assertNull($form->findByTag('div'));
        self::assertTrue(in_array('ui-form', $form->wrapper()?->attrs()->classes() ?? [], true));
    }

    public function testRootIsNotReturned(): void
    {
        $root = Builder::div('root');

        self::assertNull($root->findByClass('root'));
    }
}
