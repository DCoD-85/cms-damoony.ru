<?php

declare(strict_types=1);

namespace Damoony\Cli\Scaffold;

use Damoony\Core\Files\Fs;
use Damoony\Core\Files\Paths;

/**
 * Создание файлов скина из базовых шаблонов.
 */
final class SkinScaffolder
{
    /** @param list<string> $slots */
    public function __construct(
        private readonly Paths $paths,
        private readonly array $slots,
    ) {
    }

    /** @return list<string> */
    public function skin(string $folder, string $alias, string $name = 'default'): array
    {
        $skinDir = $this->paths->media($folder, $alias) . '/skin/' . $name;

        if (Fs::isDir($skinDir)) {
            return [];
        }

        Fs::mkdir($skinDir . '/css');
        Fs::mkdir($skinDir . '/js');
        Fs::mkdir($skinDir . '/img');

        $created = [];
        foreach (array_merge(['main', 'blocks', 'components', 'mobile'], $this->slots) as $file) {
            $created[] = $this->write(
                $skinDir . '/css/' . $file . '.css',
                $this->template('css/' . $file . '.css', "/* Skin: {$name} — {$file} */\n"),
            );
        }

        $created[] = $this->write(
            $skinDir . '/js/main.js',
            $this->template('js/main.js', "// Skin: {$name}\n"),
        );
        $created[] = $this->write(
            $skinDir . '/skin.json',
            json_encode(
                ['name' => $name, 'version' => '1.0', 'created_at' => gmdate('Y-m-d\TH:i:s\Z')],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE,
            ) . "\n",
        );

        return $created;
    }

    private function template(string $file, string $fallback): string
    {
        $path = $this->paths->root() . '/stubs/skins/base/' . $file;

        return is_file($path) ? (string) file_get_contents($path) : $fallback;
    }

    private function write(string $path, string $content): string
    {
        Fs::writeAtomic($path, $content);

        return $path;
    }
}
