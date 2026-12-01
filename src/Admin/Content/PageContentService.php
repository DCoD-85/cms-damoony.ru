<?php

declare(strict_types=1);

namespace Damoony\Admin\Content;

use Damoony\Cli\Support\ContentRefs;
use Damoony\Core\Files\Fs;
use Damoony\Core\Files\Paths;
use Damoony\Core\Settings\ProjectSettings;
use Damoony\UI\Page\PageCompiler;
use RuntimeException;

/**
 * Страницы проекта для админки: список, JSON-блоки, исходник, превью.
 */
final class PageContentService
{
    public function __construct(
        private readonly Paths $paths,
        private readonly ContentPaths $contentPaths,
        private readonly SourceBackup $backup,
        private readonly PhpSourceGuard $guard,
    ) {
    }

    /**
     * @return list<array{path: string, title: string, url: string, editable: bool}>
     */
    public function pages(ProjectSettings $project, string $alias, string $lang): array
    {
        $base = rtrim($this->paths->algoritm($project->folder, $alias), '/');
        if (!is_dir($base)) {
            return [];
        }

        $pages = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS),
        );
        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($base) + 1));
            $dir = dirname($relative);
            $dir = $dir === '.' ? '' : $dir;
            if ($dir === '') {
                continue;
            }
            $editor = $base . '/' . $dir . '/' . pathinfo($relative, PATHINFO_FILENAME) . '.editor.json';
            $editable = false;
            if (is_file($editor)) {
                $decoded = json_decode((string) file_get_contents($editor), true);
                $editable = is_array($decoded) && $decoded !== [];
            }
            $pages[] = [
                'path' => $dir,
                'title' => '/' . $dir . '/',
                'url' => '/' . $lang . '/' . $dir . '/',
                'editable' => $editable,
            ];
        }

        usort($pages, static fn (array $a, array $b): int => strcmp($a['path'], $b['path']));

        return $pages;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function read(ProjectSettings $project, string $alias, string $path): array
    {
        $page = $this->contentPaths->page($project, $alias, $path);
        if ($path === '' || !is_file($page->editorFile)) {
            throw new RuntimeException('У страницы нет editor.json — редактирование только через CLI');
        }

        $raw = file_get_contents($page->editorFile);
        $data = json_decode((string) $raw, true);
        if (!is_array($data) || !array_is_list($data)) {
            throw new RuntimeException('editor.json не является массивом блоков');
        }

        return $data;
    }

    /**
     * @param list<array<string, mixed>> $blocks
     */
    public function save(ProjectSettings $project, string $alias, string $path, array $blocks): void
    {
        $page = $this->contentPaths->page($project, $alias, $path);
        if ($path === '' || !is_file($page->phpFile) || !is_file($page->editorFile)) {
            throw new RuntimeException('Страница недоступна для редактирования');
        }

        $namespace = $project->namespace . '\\' . $alias;
        /** @var list<array{type: string, content?: string, items?: mixed, url?: string, class?: string, id?: string, style?: string, alt?: string}> $compiled */
        $compiled = $blocks;
        $php = new PageCompiler()->compile($namespace, $page->classChain, $compiled);
        $old = (string) file_get_contents($page->phpFile);

        Fs::writeAtomic($page->phpFile, $php);
        Fs::writeAtomic(
            $page->editorFile,
            json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n",
        );
        new ContentRefs($this->paths)->sync($project->folder, $alias, $path, $old, $php);
    }

    public function readSource(ProjectSettings $project, string $alias, string $path): string
    {
        $page = $this->contentPaths->page($project, $alias, $path);
        if ($path === '' || !is_file($page->phpFile)) {
            throw new RuntimeException('Страница не найдена');
        }

        return (string) file_get_contents($page->phpFile);
    }

    public function saveSource(ProjectSettings $project, string $alias, string $path, string $code): void
    {
        $page = $this->contentPaths->page($project, $alias, $path);
        if ($path === '' || !is_file($page->phpFile)) {
            throw new RuntimeException('Страница не найдена');
        }
        $this->guard->validate($code);
        $this->backup->copy($page->phpFile, $page->classChain);

        $old = (string) file_get_contents($page->phpFile);
        Fs::writeAtomic($page->phpFile, $code);
        new ContentRefs($this->paths)->sync($project->folder, $alias, $path, $old, $code);
    }

    public function previewUrl(ProjectSettings $project, string $alias, string $path, string $lang): string
    {
        $hosts = $project->hostNames();
        $host = $hosts[0] ?? '';
        if ($alias !== 'www' && $host !== '') {
            $host = $alias . '.' . $host;
        }

        return ($host === '' ? '' : 'http://' . $host) . '/' . $lang . '/' . ($path === '' ? '' : $path . '/');
    }
}
