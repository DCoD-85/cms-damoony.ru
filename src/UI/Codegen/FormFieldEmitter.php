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

        if ($method === 'POST') {
            $csrfVar = $this->counter->next();
            $code .= $pad . $csrfVar . " = Builder::input('hidden', '_csrf', '');\n";
            $code .= $pad . $csrfVar . "->attrs()->add('value', " . $contextVar . "->service('csrf')->token());\n";
            $code .= $pad . $var . '->append(' . $csrfVar . ");\n";
        }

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

        $code = $pad . $var . ' = Builder::input(' . var_export($inputType, true) . ', ' . var_export($name, true) . ', ' . var_export($value, true) . ");\n";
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
