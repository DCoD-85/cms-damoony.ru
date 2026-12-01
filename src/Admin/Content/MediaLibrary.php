<?php

declare(strict_types=1);

namespace Damoony\Admin\Content;

use Damoony\Core\Files\Fs;
use Damoony\Core\Files\Paths;
use Damoony\Core\Settings\ProjectSettings;
use RuntimeException;

/**
 * Медиа-библиотека проекта: загрузка картинок, список, удаление.
 */
final class MediaLibrary
{
    public function __construct(private readonly Paths $paths)
    {
    }

    /**
     * @param array{tmp_name?: string, error?: int, size?: int, name?: string} $file
     *
     * @return array{url: string, file: string, width: int, height: int}
     */
    public function upload(ProjectSettings $project, string $alias, array $file, string $category = 'upload', string $alt = '', string $target = 'content'): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Ошибка загрузки файла');
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new RuntimeException('Файл не загружен');
        }
        if (preg_match('/^[a-z0-9_-]{1,32}$/', $category) !== 1) {
            throw new RuntimeException('Некорректная категория');
        }
        if ((int) ($file['size'] ?? 0) > 25 * 1024 * 1024) {
            throw new RuntimeException('Файл больше 25 MB');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower((string) $finfo->file($tmp));
        $map = [
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];
        if (!isset($map[$mime])) {
            throw new RuntimeException('Разрешены PNG, JPEG, GIF, WebP');
        }
        $bytes = (string) file_get_contents($tmp);
        $info = @getimagesizefromstring($bytes);
        if ($info === false || $info[0] < 200 || $info[1] < 200) {
            throw new RuntimeException('Изображение минимум 200×200');
        }

        $hash = substr(hash('sha256', $bytes), 0, 16);
        $ext = $map[$mime];
        $skin = '';
        if (str_starts_with($target, 'skin:')) {
            $skin = substr($target, 5);
            if (preg_match('/^[a-z][a-z0-9_-]*$/', $skin) !== 1
                || !is_dir($this->paths->root() . '/www/media/' . $project->folder . '/' . $alias . '/skin/' . $skin)
            ) {
                throw new RuntimeException('Скин не найден');
            }
            $dir = $this->paths->root() . '/www/media/' . $project->folder . '/' . $alias . '/skin/' . $skin . '/img';
            $urlBase = '/media/' . $project->folder . '/' . $alias . '/skin/' . $skin . '/img';
        } else {
            $dir = $this->paths->content($project->folder, $alias) . '/' . $category;
            $urlBase = '/content/' . $project->folder . '/' . $alias . '/' . $category;
        }
        if (!is_dir($dir)) {
            mkdir($dir, 0o775, true);
        }
        $filePath = $dir . '/' . $hash . '.' . $ext;
        Fs::writeAtomic($filePath, $bytes);
        Fs::writeAtomic($dir . '/' . $hash . '.meta.json', json_encode([
            'source_url' => '',
            'alt' => $alt,
            'size' => strlen($bytes),
            'mime' => $mime,
            'width' => (int) $info[0],
            'height' => (int) $info[1],
            'hash' => $hash,
            'downloaded_at' => gmdate('Y-m-d\TH:i:s\Z'),
            'page_refs' => [],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");

        return [
            'url' => $urlBase . '/' . $hash . '.' . $ext,
            'file' => $hash . '.' . $ext,
            'width' => (int) $info[0],
            'height' => (int) $info[1],
        ];
    }

    public function delete(ProjectSettings $project, string $alias, string $target, string $category, string $name): void
    {
        if (preg_match('/^[a-f0-9]{16}\.(png|jpg|jpeg|gif|webp)$/', $name) !== 1) {
            throw new RuntimeException('Некорректное имя файла');
        }

        if (str_starts_with($target, 'skin:')) {
            $skin = substr($target, 5);
            if (preg_match('/^[a-z][a-z0-9_-]*$/', $skin) !== 1) {
                throw new RuntimeException('Некорректный скин');
            }
            $dir = $this->paths->root() . '/www/media/' . $project->folder . '/' . $alias . '/skin/' . $skin . '/img';
        } else {
            if (preg_match('/^[a-z0-9_-]{1,32}$/', $category) !== 1) {
                throw new RuntimeException('Некорректная категория');
            }
            $dir = $this->paths->content($project->folder, $alias) . '/' . $category;
        }

        $file = rtrim($dir, '/') . '/' . $name;
        $real = realpath($file);
        $prefix = realpath($dir);
        if ($real === false || $prefix === false || !str_starts_with($real, $prefix . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Файл не найден');
        }
        if (!unlink($real)) {
            throw new RuntimeException('Не удалось удалить файл');
        }
        @unlink($dir . '/' . pathinfo($name, PATHINFO_FILENAME) . '.meta.json');
    }

    /**
     * @return list<array{url: string, absolute: string, category: string, file: string, name: string, target: string, size: int, alt: string}>
     */
    public function all(ProjectSettings $project, string $alias): array
    {
        $base = rtrim($this->paths->content($project->folder, $alias), '/');
        if (!is_dir($base)) {
            return [];
        }

        $hosts = $project->hostNames();
        $host = $hosts[0] ?? '';
        if ($alias !== 'www' && $host !== '') {
            $host = $alias . '.' . $host;
        }

        $items = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS),
        );
        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isFile()) {
                continue;
            }
            $ext = strtolower($file->getExtension());
            if (!in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'], true)) {
                continue;
            }
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($base) + 1));
            $category = dirname($relative);
            if ($category === '.') {
                $category = '';
            }
            $hash = pathinfo($relative, PATHINFO_FILENAME);
            $metaFile = dirname($file->getPathname()) . '/' . $hash . '.meta.json';
            $meta = is_file($metaFile) ? json_decode((string) file_get_contents($metaFile), true) : [];
            $alt = is_array($meta) ? (string) ($meta['alt'] ?? '') : '';
            $url = '/content/' . $project->folder . '/' . $alias . '/' . $relative;
            $items[] = [
                'url' => $url,
                'absolute' => $host === '' ? $url : 'http://' . $host . $url,
                'category' => $category,
                'file' => $relative,
                'name' => basename($relative),
                'target' => 'content',
                'size' => (int) $file->getSize(),
                'alt' => $alt,
            ];
        }

        $skinRoot = $this->paths->root() . '/www/media/' . $project->folder . '/' . $alias . '/skin';
        foreach (glob($skinRoot . '/*', GLOB_ONLYDIR) ?: [] as $skinDir) {
            $skin = basename($skinDir);
            if (preg_match('/^[a-z][a-z0-9_-]*$/', $skin) !== 1) {
                continue;
            }
            foreach (glob($skinDir . '/img/*.{png,jpg,jpeg,gif,webp}', GLOB_BRACE) ?: [] as $file) {
                $name = basename($file);
                if (preg_match('/^[a-f0-9]{16}\.(png|jpg|jpeg|gif|webp)$/', $name) !== 1) {
                    continue;
                }
                $url = '/media/' . $project->folder . '/' . $alias . '/skin/' . $skin . '/img/' . $name;
                $items[] = [
                    'url' => $url,
                    'absolute' => $host === '' ? $url : 'http://' . $host . $url,
                    'category' => 'img',
                    'file' => $skin . '/' . $name,
                    'name' => $name,
                    'target' => 'skin:' . $skin,
                    'size' => (int) filesize($file),
                    'alt' => '',
                ];
            }
        }

        usort($items, static fn (array $a, array $b): int => strcmp($a['file'], $b['file']));

        return $items;
    }
}
