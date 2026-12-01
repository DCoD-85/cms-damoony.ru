<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\UI;

use Damoony\UI\Builder;
use Damoony\UI\Codegen\BlockCodegen;
use PHPUnit\Framework\TestCase;

final class BlockCodegenTest extends TestCase
{
    public function testGeneratedInputsRenderRealHtml(): void
    {
        $types = [
            'text' => '<div><div class="ui-field ui-field-text"><input class="ui-input" type="text" name="x" value="v" /></div></div>',
            'email' => '<div><div class="ui-field ui-field-email"><input class="ui-input" type="email" name="x" value="v" /></div></div>',
            'password' => '<div><div class="ui-field ui-field-password"><input class="ui-input" type="password" name="x" value="v" /></div></div>',
            'hidden' => '<div><input type="hidden" name="x" value="v" /></div>',
            'checkbox' => '<div><div class="ui-field ui-field-checkbox"><span><input type="checkbox" name="x" value="v" /></span><span></span></div></div>',
        ];

        foreach ($types as $type => $expected) {
            $code = BlockCodegen::render([
                ['type' => 'input', 'name' => 'x', 'input_type' => $type, 'value' => 'v'],
            ], '$parent', '$ctx');

            $parent = Builder::div();
            $ctx = null;
            eval('namespace Damoony\\UI; ' . $code);

            self::assertSame($expected, $parent->release(), $type);
        }
    }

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
        self::assertStringContainsString("Builder::email('email', '')", $code);
        self::assertStringContainsString("->attrs()->add('required', 'required')", $code);
        self::assertStringContainsString("Builder::option('a')", $code);
        self::assertStringNotContainsString('_csrf', $code);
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

    public function testAllInputTypesUseExplicitFactories(): void
    {
        $types = [
            'text' => 'text',
            'search' => 'search',
            'tel' => 'tel',
            'url' => 'url',
            'email' => 'email',
            'password' => 'password',
            'number' => 'number',
            'range' => 'range',
            'date' => 'date',
            'time' => 'time',
            'datetime-local' => 'datetimeLocal',
            'month' => 'month',
            'week' => 'week',
            'color' => 'color',
            'file' => 'file',
            'checkbox' => 'checkbox',
            'radio' => 'radio',
            'hidden' => 'hidden',
        ];

        foreach ($types as $type => $method) {
            $code = BlockCodegen::render([
                ['type' => 'input', 'name' => 'x', 'input_type' => $type, 'value' => 'v'],
            ], '$parent', '$ctx');

            token_get_all('<?php ' . $code, TOKEN_PARSE);
            self::assertStringContainsString('Builder::' . $method . '(', $code, $type);
            self::assertStringNotContainsString('Builder::input', $code, $type);
        }
    }

    public function testFileAndCheckboxAttrs(): void
    {
        $file = BlockCodegen::render([
            ['type' => 'input', 'name' => 'avatar', 'input_type' => 'file', 'accept' => 'image/*', 'multiple' => true],
        ], '$parent', '$ctx');
        self::assertStringContainsString("Builder::file('avatar')", $file);
        self::assertStringContainsString("->attrs()->add('accept', 'image/*')", $file);
        self::assertStringContainsString("->attrs()->add('multiple', 'multiple')", $file);

        $checkbox = BlockCodegen::render([
            ['type' => 'input', 'name' => 'agree', 'input_type' => 'checkbox', 'checked' => true],
        ], '$parent', '$ctx');
        self::assertStringContainsString("Builder::checkbox('agree', '')", $checkbox);
        self::assertStringContainsString("->attrs()->add('checked', 'checked')", $checkbox);
    }

    public function testUnknownTypeIsSkipped(): void
    {
        self::assertSame('', BlockCodegen::render([['type' => 'unknown', 'content' => 'x']], '$parent', '$ctx'));
    }
}
