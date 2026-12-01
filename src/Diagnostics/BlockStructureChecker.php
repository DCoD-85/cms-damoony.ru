<?php

declare(strict_types=1);

namespace Damoony\Diagnostics;

/**
 * Проверка схем и блоков проекта: наличие rules/editor рядом с php.
 */
final class BlockStructureChecker
{
    /**
     * @param list<array{level: string, message: string}> $issues
     */
    public function checkSchemes(string $schemesDir, array &$issues): void
    {
        if (!is_dir($schemesDir)) {
            return;
        }

        foreach (glob($schemesDir . '/*.php') ?: [] as $file) {
            $name = basename($file, '.php');
            if (!is_file($schemesDir . '/' . $name . '.rules.json')) {
                $issues[] = ['level' => 'warning', 'message' => "Отсутствует {$name}.rules.json для схемы {$name}"];
            }
        }
    }

    /**
     * @param list<array{level: string, message: string}> $issues
     */
    public function checkBlocks(string $blocksDir, array &$issues): void
    {
        foreach ($this->blockNames($blocksDir) as $name) {
            if (!is_file($blocksDir . '/' . $name . '/' . $name . '.rules.json')) {
                $issues[] = ['level' => 'warning', 'message' => "Отсутствует {$name}.rules.json для блока {$name}"];
            }
            if (!is_file($blocksDir . '/' . $name . '/' . $name . '.editor.json')) {
                $issues[] = ['level' => 'warning', 'message' => "Отсутствует {$name}.editor.json для блока {$name}"];
            }
        }
    }

    /**
     * @return list<string>
     */
    private function blockNames(string $blocksDir): array
    {
        if (!is_dir($blocksDir)) {
            return [];
        }

        $names = [];
        foreach (scandir($blocksDir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..' || str_starts_with($entry, '.')) {
                continue;
            }
            if (is_dir($blocksDir . '/' . $entry)) {
                $names[] = $entry;
            }
        }

        return $names;
    }
}
