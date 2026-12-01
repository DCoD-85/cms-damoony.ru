<?php

declare(strict_types=1);

namespace Damoony\UI\Codegen;

use Damoony\UI\UrlSanitizer;

/**
 * Генерация кода для form/label/input/textarea/select.
 */
final class FormFieldEmitter
{
    public function __construct(private readonly EmitterCounter $counter)
    {
    }

    /**
     * @param array<string, mixed> $block
     * @param callable(list<array<string, mixed>>, string, string, int): string $renderChildren
     */
    public function emit(
        array $block,
        string $type,
        string $content,
        string $parentVar,
        string $var,
        string $contextVar,
        string $pad,
        string $attrs,
        int $indent,
        callable $renderChildren,
    ): string {
        return match ($type) {
            'form' => $this->form($block, $parentVar, $var, $contextVar, $pad, $attrs, $indent, $renderChildren),
            'label' => $this->label($block, $content, $parentVar, $var, $pad, $attrs),
            'input' => $this->input($block, $parentVar, $var, $pad, $attrs),
            'textarea' => $this->textarea($block, $content, $parentVar, $var, $pad, $attrs),
            'select' => $this->select($block, $parentVar, $var, $pad, $attrs),
            default => '',
        };
    }

    /**
     * @param array<string, mixed> $block
     * @param callable(list<array<string, mixed>>, string, string, int): string $renderChildren
     */
    private function form(
        array $block,
        string $parentVar,
        string $var,
        string $contextVar,
        string $pad,
        string $attrs,
        int $indent,
        callable $renderChildren,
    ): string {
        $action = $block['action'] ?? '#';
        $method = strtoupper((string) ($block['method'] ?? 'POST'));
        $children = $block['children'] ?? [];

        $options = "['action' => " . var_export(UrlSanitizer::forHref($action), true)
            . ", 'method' => " . var_export($method, true) . ']';

        $code = $pad . $var . ' = Builder::form(' . $options . ");\n";
        $code .= $attrs;

        if (is_array($children) && $children !== []) {
            /** @var list<array<string, mixed>> $children */
            $code .= $renderChildren($children, $var, $contextVar, $indent);
        }
        $code .= $pad . $parentVar . '->append(' . $var . ");\n\n";

        return $code;
    }

    /**
     * @param array<string, mixed> $block
     */
    private function label(array $block, string $content, string $parentVar, string $var, string $pad, string $attrs): string
    {
        $for = $block['for'] ?? '';

        $code = $pad . $var . " = Builder::label();\n";
        if ($for !== '') {
            $code .= $pad . $var . '->attrs()->add(\'for\', ' . var_export($for, true) . ");\n";
        }
        $code .= $attrs;
        $code .= $pad . $var . '->append(Text::raw(strip_tags(' . var_export($content, true) . ", '<a><strong>')));\n";
        $code .= $pad . $parentVar . '->append(' . $var . ");\n\n";

        return $code;
    }

    /**
     * @param array<string, mixed> $block
     */
    private function input(array $block, string $parentVar, string $var, string $pad, string $attrs): string
    {
        $inputType = $block['input_type'] ?? 'text';
        $name = $block['name'] ?? '';
        $value = $block['value'] ?? '';
        $placeholder = $block['placeholder'] ?? '';
        $required = $block['required'] ?? false;

        $method = match ($inputType) {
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
            default => null,
        };

        if ($method === null) {
            $wrapper = var_export('ui-field ui-field-' . $inputType, true);
            $code = $pad . $var . ' = Builder::el(\'input\', ['
                . "'type' => " . var_export($inputType, true) . ', '
                . "'name' => " . var_export($name, true) . ', '
                . "'value' => " . var_export($value, true) . ', '
                . "'class' => 'ui-input'], Builder::el('div', ['class' => " . $wrapper . "]));\n";
        } elseif ($method === 'file') {
            $code = $pad . $var . ' = Builder::file(' . var_export($name, true) . ");\n";
        } else {
            $code = $pad . $var . ' = Builder::' . $method . '('
                . var_export($name, true) . ', ' . var_export($value, true) . ");\n";
        }

        foreach (['min', 'max', 'step', 'accept'] as $attr) {
            $attrValue = $block[$attr] ?? '';
            if (is_scalar($attrValue) && (string) $attrValue !== '') {
                $code .= $pad . $var . '->attrs()->add(' . var_export($attr, true) . ', ' . var_export((string) $attrValue, true) . ");\n";
            }
        }
        if (!empty($block['multiple'])) {
            $code .= $pad . $var . "->attrs()->add('multiple', 'multiple');\n";
        }
        if (!empty($block['checked'])) {
            $code .= $pad . $var . "->attrs()->add('checked', 'checked');\n";
        }
        if ($placeholder !== '') {
            $code .= $pad . $var . '->attrs()->add(\'placeholder\', ' . var_export($placeholder, true) . ");\n";
        }
        if ($required) {
            $code .= $pad . $var . "->attrs()->add('required', 'required');\n";
        }
        $code .= $attrs;
        $code .= $pad . $parentVar . '->append(' . $var . ");\n\n";

        return $code;
    }

    /**
     * @param array<string, mixed> $block
     */
    private function textarea(array $block, string $content, string $parentVar, string $var, string $pad, string $attrs): string
    {
        $name = $block['name'] ?? '';
        $rows = (int) ($block['rows'] ?? 3);
        $placeholder = $block['placeholder'] ?? '';
        $required = $block['required'] ?? false;

        $code = $pad . $var . ' = Builder::textarea(' . var_export($name, true) . ', ' . var_export($content, true) . ', ' . $rows . ");\n";
        if ($placeholder !== '') {
            $code .= $pad . $var . '->attrs()->add(\'placeholder\', ' . var_export($placeholder, true) . ");\n";
        }
        if ($required) {
            $code .= $pad . $var . "->attrs()->add('required', 'required');\n";
        }
        $code .= $attrs;
        $code .= $pad . $parentVar . '->append(' . $var . ");\n\n";

        return $code;
    }

    /**
     * @param array<string, mixed> $block
     */
    private function select(array $block, string $parentVar, string $var, string $pad, string $attrs): string
    {
        $name = $block['name'] ?? '';
        $options = $block['options'] ?? [];
        $required = $block['required'] ?? false;

        $code = $pad . $var . ' = Builder::select(' . var_export($name, true) . ");\n";
        if ($required) {
            $code .= $pad . $var . "->attrs()->add('required', 'required');\n";
        }
        $code .= $attrs;

        foreach ((array) $options as $opt) {
            if (is_array($opt) && isset($opt['value'], $opt['label'])) {
                $optVar = $this->counter->next();
                $code .= $pad . $optVar . ' = Builder::option(' . var_export((string) $opt['value'], true) . ");\n";
                $code .= $pad . $optVar . '->append(Text::raw(strip_tags(' . var_export((string) $opt['label'], true) . ", '<a><strong>')));\n";
                $code .= $pad . $var . '->append(' . $optVar . ");\n";
            }
        }

        $code .= $pad . $parentVar . '->append(' . $var . ");\n\n";

        return $code;
    }
}
