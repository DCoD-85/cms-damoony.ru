<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\UI;

use Damoony\UI\Codegen\BlockCodegen;
use PHPUnit\Framework\TestCase;

final class BlockCodegenTest extends TestCase
{
    public function testHeadingWithAttrs(): void
    {
        $code = BlockCodegen::render([
            ['type' => 'h2', 'content' => 'Title <b>x</b>', 'class' => 'hero', 'id' => 'top', 'style' => 'color:red'],
        ], '$parent', '$ctx');

        self::assertStringContainsString("Builder::h(2)->append(Text::raw(strip_tags('Title <b>x</b>', '<a><strong>')))", $code);
        self::assertStringContainsString("->attrs()->classAdd('hero')", $code);
        self::assertStringContainsString("->attrs()->add('id', 'top')", $code);
        self::assertStringContainsString("->attrs()->styleAdd('color:red')", $code);
        self::assertStringContainsString('$parent->append($el1);', $code);
    }

    public function testNestedSectionsShareCounter(): void
    {
        $code = BlockCodegen::render([
            ['type' => 'section', 'children' => [
                ['type' => 'div', 'children' => [['type' => 'p', 'content' => 'nested']]],
            ]],
        ], '$parent', '$ctx');

        self::assertStringContainsString('$el1 = Builder::el(\'section\');', $code);
        self::assertStringContainsString('$el2 = Builder::div();', $code);
        self::assertStringContainsString('$el3 = Builder::p()', $code);
    }

    public function testFormAddsCsrfAndFields(): void
    {
        $code = BlockCodegen::render([
            ['type' => 'form', 'action' => '/send', 'method' => 'post', 'children' => [
                ['type' => 'input', 'name' => 'email', 'input_type' => 'email', 'required' => true],
                ['type' => 'select', 'name' => 'topic', 'options' => [['value' => 'a', 'label' => 'A']]],
            ]],
        ], '$parent', '$ctx');

        self::assertStringContainsString("Builder::form(['action' => '/send', 'method' => 'POST'])", $code);
        self::assertStringContainsString("Builder::input('hidden', '_csrf', '')", $code);
        self::assertStringContainsString("->service('csrf')->token()", $code);
        self::assertStringContainsString("Builder::input('email', 'email', '')", $code);
        self::assertStringContainsString("->attrs()->add('required', 'required')", $code);
        self::assertStringContainsString("Builder::option('a')", $code);
    }

    public function testTableRendersHeadAndBody(): void
    {
        $code = BlockCodegen::render([
            ['type' => 'table', 'headers' => ['A'], 'rows' => [['1']]],
        ], '$parent', '$ctx');

        self::assertStringContainsString('Builder::table();', $code);
        self::assertStringContainsString('Builder::thead();', $code);
        self::assertStringContainsString('Builder::tbody();', $code);
        self::assertStringContainsString("Builder::th('A')", $code);
        self::assertStringContainsString('Builder::td();', $code);
    }

    public function testUnknownTypeIsSkipped(): void
    {
        self::assertSame('', BlockCodegen::render([['type' => 'unknown', 'content' => 'x']], '$parent', '$ctx'));
    }
}
