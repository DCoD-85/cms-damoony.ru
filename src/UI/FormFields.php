<?php

declare(strict_types=1);

namespace Damoony\UI;

/**
 * Фабрики полей формы. Подключается в Builder; публичный API — Builder::*.
 */
trait FormFields
{
    public static function hidden(string $name, string $value = ''): Element
    {
        return self::el('input', [
            'type' => 'hidden',
            'name' => $name,
            'value' => $value,
        ]);
    }

    public static function text(string $name, string $value = '', string $class = ''): Element
    {
        return self::inputField('text', $name, $value, $class);
    }

    public static function search(string $name, string $value = '', string $class = ''): Element
    {
        return self::inputField('search', $name, $value, $class);
    }

    public static function tel(string $name, string $value = '', string $class = ''): Element
    {
        return self::inputField('tel', $name, $value, $class);
    }

    public static function url(string $name, string $value = '', string $class = ''): Element
    {
        return self::inputField('url', $name, $value, $class);
    }

    public static function email(string $name, string $value = '', string $class = ''): Element
    {
        return self::inputField('email', $name, $value, $class);
    }

    public static function password(string $name, string $value = '', string $class = ''): Element
    {
        return self::inputField('password', $name, $value, $class);
    }

    public static function number(
        string $name,
        string $value = '',
        string $min = '',
        string $max = '',
        string $step = '',
        string $class = '',
    ): Element {
        return self::withLimits(self::inputField('number', $name, $value, $class), $min, $max, $step);
    }

    public static function range(
        string $name,
        string $value = '',
        string $min = '',
        string $max = '',
        string $step = '',
        string $class = '',
    ): Element {
        return self::withLimits(self::inputField('range', $name, $value, $class), $min, $max, $step);
    }

    public static function date(
        string $name,
        string $value = '',
        string $min = '',
        string $max = '',
        string $class = '',
    ): Element {
        return self::withLimits(self::inputField('date', $name, $value, $class), $min, $max);
    }

    public static function time(
        string $name,
        string $value = '',
        string $min = '',
        string $max = '',
        string $class = '',
    ): Element {
        return self::withLimits(self::inputField('time', $name, $value, $class), $min, $max);
    }

    public static function datetimeLocal(
        string $name,
        string $value = '',
        string $min = '',
        string $max = '',
        string $class = '',
    ): Element {
        return self::withLimits(self::inputField('datetime-local', $name, $value, $class), $min, $max);
    }

    public static function month(
        string $name,
        string $value = '',
        string $min = '',
        string $max = '',
        string $class = '',
    ): Element {
        return self::withLimits(self::inputField('month', $name, $value, $class), $min, $max);
    }

    public static function week(
        string $name,
        string $value = '',
        string $min = '',
        string $max = '',
        string $class = '',
    ): Element {
        return self::withLimits(self::inputField('week', $name, $value, $class), $min, $max);
    }

    public static function color(string $name, string $value = '', string $class = ''): Element
    {
        return self::inputField('color', $name, $value, $class);
    }

    public static function file(
        string $name,
        string $accept = '',
        bool $multiple = false,
        string $class = '',
    ): Element {
        $attrs = ['type' => 'file', 'name' => $name]
            + ($accept !== '' ? ['accept' => $accept] : [])
            + ($multiple ? ['multiple' => 'multiple'] : [])
            + self::classAttr(self::mergeClass('ui-file', $class));

        return self::branch('input', self::fieldWrapper('file'), $attrs);
    }

    public static function checkbox(
        string $name,
        string $value = '1',
        bool $checked = false,
        string $class = '',
        Node|string $text = '',
    ): Element {
        return self::toggle('checkbox', $name, $value, $checked, $class, $text);
    }

    public static function radio(
        string $name,
        string $value = '1',
        bool $checked = false,
        string $class = '',
        Node|string $text = '',
    ): Element {
        return self::toggle('radio', $name, $value, $checked, $class, $text);
    }

    public static function select(string $name = '', string $class = ''): Element
    {
        $attrs = ($name !== '' ? ['name' => $name] : [])
            + self::classAttr(self::mergeClass('ui-select', $class));

        return self::branch('select', self::fieldWrapper('select'), $attrs);
    }

    public static function textarea(string $name = '', string $value = '', int $rows = 3, string $class = ''): Element
    {
        $attrs = ['rows' => (string) $rows]
            + ($name !== '' ? ['name' => $name] : [])
            + self::classAttr(self::mergeClass('ui-textarea', $class));

        return self::branch('textarea', self::fieldWrapper('textarea'), $attrs, ...($value === '' ? [] : [$value]));
    }

    public static function label(string $text = '', string $for = '', string $class = ''): Element
    {
        $attrs = ($for !== '' ? ['for' => $for] : [])
            + self::classAttr(self::mergeClass('ui-label', $class));

        return self::branch('label', self::fieldWrapper('label'), $attrs, ...($text === '' ? [] : [$text]));
    }

    public static function option(string $value, string $text = '', bool $selected = false): Element
    {
        $attrs = ['value' => $value] + ($selected ? ['selected' => 'selected'] : []);

        // option обязан быть прямым ребёнком select — без обёртки
        return self::branch('option', null, $attrs, ...($text === '' ? [] : [$text]));
    }

    private static function inputField(string $type, string $name, string $value, string $class): Element
    {
        $attrs = ['type' => $type, 'name' => $name]
            + ($value !== '' ? ['value' => $value] : [])
            + self::classAttr(self::mergeClass('ui-input', $class));

        return self::branch('input', self::fieldWrapper($type), $attrs);
    }

    private static function toggle(
        string $type,
        string $name,
        string $value,
        bool $checked,
        string $class,
        Node|string $text,
    ): Element {
        $aria = is_string($text) ? $text : trim(strip_tags($text->release()));
        $attrs = ['type' => $type, 'name' => $name, 'value' => $value]
            + ($checked ? ['checked' => 'checked'] : [])
            + ($aria !== '' ? ['aria-label' => $aria] : [])
            + self::classAttr($class);

        $input = self::el('input', $attrs);
        $label = self::el('span');
        if ($text !== '') {
            $label->append($text);
        }

        return self::el('div', ['class' => self::fieldWrapper($type)])
            ->append(
                self::el('span')->append($input),
                $label,
            );
    }

    private static function withLimits(Element $input, string $min, string $max, string $step = ''): Element
    {
        if ($min !== '') {
            $input->attrs()->add('min', $min);
        }
        if ($max !== '') {
            $input->attrs()->add('max', $max);
        }
        if ($step !== '') {
            $input->attrs()->add('step', $step);
        }

        return $input;
    }
}
