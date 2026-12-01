<?php

declare(strict_types=1);

namespace Damoony\Diagnostics;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Проверка страниц алиаса: три файла на страницу, отсутствие устаревших rules.
 */
final class PageStructureChecker
{
    /**
     * @param list<array{level: string, message: string}> $issues
     */
    public function check(string $algoritmDir, array &$issues): void
    {
        foreach ($this->dirs($algoritmDir) as $dir) {
            $rel = str_replace('\\', '/', trim(substr($dir, strlen($algoritmDir)), '/\\'));
            if ($rel === '') {
                continue; // root проверен отдельно
            }

            $classChain = 'algoritm_' . str_replace('/', '_', $rel);

            if (!is_file($dir . '/' . $classChain . '.php')) {
                $issues[] = ['level' => 'error', 'message' => "Нет файла {$classChain}.php в папке /{$rel}"];
            }
            if (!is_file($dir . '/' . $classChain . '.rules.json')) {
                $issues[] = ['level' => 'warning', 'message' => "Нет файла {$classChain}.rules.json в папке /{$rel}"];
            }
            if (!is_file($dir . '/' . $classChain . '.editor.json')) {
                $issues[] = ['level' => 'warning', 'message' => "Нет файла {$classChain}.editor.json в папке /{$rel}"];
            }
            if (is_file($dir . '/.rules.json')) {
                $issues[] = ['level' => 'warning', 'message' => "Устаревший /{$rel}/.rules.json — запустите migrate:page-rules"];
            }
        }
    }

    /**
     * @return list<string>
     */
    private function dirs(string $base): array
    {
        $out = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST,
        );

        foreach ($iterator as $file) {
            if ($file instanceof SplFileInfo && $file->isDir()) {
                $out[] = $file->getPathname();
            }
        }

        return $out;
    }
}
