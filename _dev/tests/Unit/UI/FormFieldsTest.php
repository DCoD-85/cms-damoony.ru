<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\UI;

use Damoony\UI\Builder;
use Damoony\UI\Element;
use PHPUnit\Framework\TestCase;

final class FormFieldsTest extends TestCase
{
    public function testTextLikeFactories(): void
    {
        $types = [
            'text' => 'text',
            'search' => 'search',
            'tel' => 'tel',
            'url' => 'url',
            'email' => 'email',
            'password' => 'password',
            'color' => 'color',
        ];

        foreach ($types as $method => $type) {
            $input = Builder::$method('field', 'value');

            self::assertSame($type, $input->attrs()->get('type'), $method);
            self::assertContains('ui-input', $input->attrs()->classes(), $method);
            self::assertSame('ui-field ui-field-' . $type, $this->wrapperClasses($input), $method);
        }
    }

    public function testDateLikeFactories(): void
    {
        $types = [
            'date' => 'date',
            'time' => 'time',
            'datetimeLocal' => 'datetime-local',
            'month' => 'month',
            'week' => 'week',
        ];

        foreach ($types as $method => $type) {
            $input = Builder::$method('field', '2026-01-01', '2026-02-01', '2026-03-01');

            self::assertSame($type, $input->attrs()->get('type'), $method);
            self::assertSame('2026-02-01', $input->attrs()->get('min'), $method);
            self::assertSame('2026-03-01', $input->attrs()->get('max'), $method);
            self::assertSame('ui-field ui-field-' . $type, $this->wrapperClasses($input), $method);
        }
    }

    public function testNumberAndRangeLimits(): void
    {
        foreach (['number', 'range'] as $method) {
            $input = Builder::$method('field', '5', '1', '10', '2');

            self::assertSame('1', $input->attrs()->get('min'));
            self::assertSame('10', $input->attrs()->get('max'));
            self::assertSame('2', $input->attrs()->get('step'));
            self::assertSame('ui-field ui-field-' . $method, $this->wrapperClasses($input));
        }
    }

    public function testFile(): void
    {
        $file = Builder::file('avatar', 'image/*', true);

        self::assertSame('file', $file->attrs()->get('type'));
        self::assertSame('image/*', $file->attrs()->get('accept'));
        self::assertSame('multiple', $file->attrs()->get('multiple'));
        self::assertContains('ui-file', $file->attrs()->classes());
        self::assertSame('ui-field ui-field-file', $this->wrapperClasses($file));
    }

    public function testCheckboxAndRadio(): void
    {
        foreach (['checkbox', 'radio'] as $method) {
            $wrapper = Builder::$method('field', 'yes', true);
            $input = $wrapper->findByTag('input');

            self::assertNotNull($input);
            self::assertSame($method, $input->attrs()->get('type'));
            self::assertSame('yes', $input->attrs()->get('value'));
            self::assertSame('checked', $input->attrs()->get('checked'));
            self::assertSame('ui-field ui-field-' . $method, $this->wrapperClasses($wrapper));
            self::assertCount(2, $wrapper->children());
        }
    }

    public function testCheckboxWithText(): void
    {
        $wrapper = Builder::checkbox('agree', '1', false, text: 'Согласен');

        self::assertSame(
            '<div class="ui-field ui-field-checkbox">'
            . '<span><input type="checkbox" name="agree" value="1" aria-label="Согласен" /></span>'
            . '<span>Согласен</span></div>',
            $wrapper->release(),
        );
    }

    public function testCheckboxTextAcceptsNode(): void
    {
        $text = Builder::span()->append(
            'Текст ',
            Builder::a('/wda', 'wda'),
        );
        $wrapper = Builder::checkbox('agree', '1', false, text: $text);

        $html = $wrapper->release();
        self::assertStringContainsString('<a href="/wda">wda</a>', $html);
        self::assertStringNotContainsString('&lt;a', $html);
    }

    public function testHiddenHasNoWrapper(): void
    {
        $hidden = Builder::hidden('op', 'confirm');

        self::assertNull($hidden->wrapper());
        self::assertSame('<input type="hidden" name="op" value="confirm" />', $hidden->release());
    }

    private function wrapperClasses(Element $input): string
    {
        $wrapper = $input->wrapper() ?? $input;

        return implode(' ', $wrapper->attrs()->classes());
    }
}
