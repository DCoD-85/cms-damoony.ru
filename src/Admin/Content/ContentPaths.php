<?php

declare(strict_types=1);

namespace Damoony\Admin\Content;

use Damoony\Core\Files\Paths;
use Damoony\Core\Settings\ProjectSettings;
use Damoony\UI\Page\PagePath;
use RuntimeException;

/**
 * Резолв путей страниц и блоков админки с проверкой сегментов.
 */
final class ContentPaths
{
    public function __construct(private readonly Paths $paths)
    {
    }

    public function page(ProjectSettings $project, string $alias, string $path): PagePath
    {
        $path = trim($path, '/');
        if ($path !== '') {
            foreach (explode('/', $path) as $segment) {
                if (preg_match('/^[a-z][a-z0-9_]*$/', $segment) !== 1) {
                    throw new RuntimeException('Некорректный путь страницы');
                }
            }
        }
        $parts = $path === '' ? [] : explode('/', $path);
        $name = $parts === [] ? '' : (string) array_pop($parts);
        $parent = implode('/', $parts);

        return PagePath::resolve($this->paths, $project->folder, $alias, $name, $parent);
    }

    /**
     * @return array{dir: string, php: string, editor: string}
     */
    public function block(ProjectSettings $project, string $alias, string $scope, string $name): array
    {
        if (preg_match('/^[a-z][a-z0-9_]*$/', $name) !== 1 || !in_array($scope, ['global', 'local'], true)) {
            throw new RuntimeException('Некорректный блок');
        }
        $dir = $scope === 'global'
            ? $this->paths->appRoot() . '/' . $project->folder . '/.blocksglobal/' . $name
            : $this->paths->appRoot() . '/' . $project->folder . '/' . $alias . '/.blockslocal/' . $name;
        if (!is_dir($dir)) {
            throw new RuntimeException('Блок не найден');
        }

        return ['dir' => $dir, 'php' => $dir . '/' . $name . '.php', 'editor' => $dir . '/' . $name . '.editor.json'];
    }
}
