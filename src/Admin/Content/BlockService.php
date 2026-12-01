<?php

declare(strict_types=1);

namespace Damoony\Admin\Content;

use Damoony\Core\Files\Fs;
use Damoony\Core\Files\Paths;
use Damoony\Core\Settings\ProjectSettings;
use RuntimeException;

/**
 * Глобальные и локальные блоки проекта для админки.
 */
final class BlockService
{
    public function __construct(
        private readonly Paths $paths,
        private readonly ContentPaths $contentPaths,
        private readonly SourceBackup $backup,
        private readonly PhpSourceGuard $guard,
    ) {
    }

    /**
     * @return list<array{scope: string, name: string, enabled: bool, file: string}>
     */
    public function blocks(ProjectSettings $project, string $alias): array
    {
        $items = [];
        $sources = [
            'global' => $project->folder . '/.blocksglobal',
            'local' => $project->folder . '/' . $alias . '/.blockslocal',
        ];

        foreach ($sources as $scope => $relative) {
            $base = $this->paths->appRoot() . '/' . $relative;
            foreach (glob($base . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
                $name = basename($dir);
                if (preg_match('/^[a-z][a-z0-9_]*$/', $name) !== 1) {
                    continue;
                }
                $php = $dir . '/' . $name . '.php';
                if (!is_file($php)) {
                    continue;
                }
                $rules = $dir . '/' . $name . '.rules.json';
                $data = is_file($rules) ? json_decode((string) file_get_contents($rules), true) : [];
                $items[] = [
                    'scope' => $scope,
                    'name' => $name,
                    'enabled' => !is_array($data) || !array_key_exists('enabled', $data) || (bool) $data['enabled'],
                    'file' => $scope . ':' . $name,
                ];
            }
        }

        usort($items, static fn (array $a, array $b): int => [$a['scope'], $a['name']] <=> [$b['scope'], $b['name']]);

        return $items;
    }

    public function toggle(ProjectSettings $project, string $alias, string $scope, string $name, bool $enabled): void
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
        $rules = $dir . '/' . $name . '.rules.json';
        $data = is_file($rules) ? json_decode((string) file_get_contents($rules), true) : [];
        if (!is_array($data)) {
            $data = [];
        }
        $data['enabled'] = $enabled;
        Fs::writeAtomic($rules, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n");
    }

    /**
     * @return array{blocks: list<array<string, mixed>>, source: string, editable: bool}
     */
    public function read(ProjectSettings $project, string $alias, string $scope, string $name): array
    {
        $paths = $this->contentPaths->block($project, $alias, $scope, $name);
        $blocks = [];
        if (is_file($paths['editor'])) {
            $decoded = json_decode((string) file_get_contents($paths['editor']), true);
            if (is_array($decoded) && array_is_list($decoded) && $decoded !== []) {
                /** @var list<array<string, mixed>> $blocks */
                $blocks = $decoded;
            }
        }

        return [
            'blocks' => $blocks,
            'source' => (string) file_get_contents($paths['php']),
            'editable' => $blocks !== [],
        ];
    }

    /**
     * @param list<array<string, mixed>> $blocks
     */
    public function save(ProjectSettings $project, string $alias, string $scope, string $name, array $blocks): void
    {
        $paths = $this->contentPaths->block($project, $alias, $scope, $name);
        $className = $scope === 'global' ? 'blocksglobal_' . $name : 'blockslocal_' . $alias . '_' . $name;
        /** @var list<array{type: string, content?: string, items?: mixed, url?: string, class?: string, id?: string, style?: string, alt?: string}> $compiled */
        $compiled = $blocks;
        $php = new \Damoony\UI\Region\BlockCompiler()->compile($project->namespace, $className, $name, $compiled);
        Fs::writeAtomic($paths['php'], $php);
        Fs::writeAtomic(
            $paths['editor'],
            json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n",
        );
    }

    public function saveSource(ProjectSettings $project, string $alias, string $scope, string $name, string $code): void
    {
        $paths = $this->contentPaths->block($project, $alias, $scope, $name);
        $this->guard->validate($code);
        $this->backup->copy($paths['php'], basename($paths['php']));
        Fs::writeAtomic($paths['php'], $code);
    }
}
