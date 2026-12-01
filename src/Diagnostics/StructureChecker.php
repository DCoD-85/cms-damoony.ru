<?php

declare(strict_types=1);

namespace Damoony\Diagnostics;

use Damoony\Core\Files\Paths;
use Damoony\Core\Settings\ProjectSettings;
use Damoony\Core\Settings\SiteConfig;
use Damoony\UI\Region\FillerState;
use RuntimeException;

/**
 * Проверка целостности структуры проекта по схеме domains_app.
 *
 * Severity-aware: `error` блокирует (exit 1), `warning` — информативно.
 * Проверки разложены: SchemeStructureChecker, PageStructureChecker, BlockStructureChecker.
 */
final class StructureChecker
{
    private readonly SchemeStructureChecker $schemes;
    private readonly PageStructureChecker $pages;
    private readonly BlockStructureChecker $blocks;

    public function __construct(
        private readonly Paths $paths,
        private readonly SiteConfig $site,
        FillerState $fillerState,
    ) {
        $this->schemes = new SchemeStructureChecker($paths, $fillerState);
        $this->pages = new PageStructureChecker();
        $this->blocks = new BlockStructureChecker();
    }

    /**
     * @return list<array{level: string, message: string}>
     */
    public function checkAllias(string $domain, string $alias): array
    {
        try {
            $project = $this->site->resolve($domain);
        } catch (RuntimeException $e) {
            return [['level' => 'error', 'message' => $e->getMessage()]];
        }

        return $this->checkProjectAllias($project, $alias);
    }

    /**
     * @return list<array{level: string, message: string}>
     */
    public function checkProjectAllias(ProjectSettings $project, string $alias): array
    {
        $issues = [];

        $algoritmDir = $this->paths->algoritm($project->folder, $alias);
        if (!is_dir($algoritmDir)) {
            return [['level' => 'error', 'message' => "Папка algoritm/{$alias} не найдена"]];
        }

        if (!is_file($algoritmDir . '/algoritm.rules.json')) {
            $issues[] = ['level' => 'error', 'message' => "Отсутствует algoritm.rules.json (root алиаса {$alias})"];
        }
        if (!is_file($algoritmDir . '/algoritm.php')) {
            $issues[] = ['level' => 'error', 'message' => "Отсутствует algoritm.php (root алиаса {$alias})"];
        }

        $issues = array_merge($issues, $this->schemes->check($project, $alias));

        $this->pages->check($algoritmDir, $issues);
        $this->blocks->checkSchemes($this->paths->schemesGlobal($project->folder), $issues);
        $this->blocks->checkBlocks($this->paths->blocksGlobal($project->folder), $issues);
        $this->blocks->checkBlocks($this->paths->blocksLocal($project->folder, $alias), $issues);

        return $issues;
    }
}
