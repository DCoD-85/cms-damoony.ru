<?php

declare(strict_types=1);

namespace Damoony\Cli\Commands;

use RuntimeException;

/**
 * Конвертация legacy site.config.old (domains_real/domains_mirrors/...) в domains_app.
 */
final class SiteConfigLegacyConverter
{
    /**
     * @param array<string, mixed> $legacy
     *
     * @return array{0: array<string, mixed>, 1: list<string>}
     */
    public function convert(array $legacy): array
    {
        $realMap = $legacy['domains_real'] ?? [];
        if (!is_array($realMap) || $realMap === []) {
            throw new RuntimeException('в источнике нет domains_real');
        }

        $mirrors = is_array($legacy['domains_mirrors'] ?? null) ? $legacy['domains_mirrors'] : [];
        $mirrorsAvailable = is_array($legacy['domains_mirrors_available'] ?? null)
            ? $legacy['domains_mirrors_available']
            : [];
        $aliases = is_array($legacy['alliases'] ?? null) ? $legacy['alliases'] : [];
        $scheme = is_array($legacy['domains_scheme'] ?? null) ? $legacy['domains_scheme'] : [];
        $stub = is_array($legacy['domains_stub'] ?? null) ? $legacy['domains_stub'] : [];
        $langs = is_array($legacy['domains_langs'] ?? null) ? $legacy['domains_langs'] : [];
        $storage = is_array($legacy['domains_aliases_storage'] ?? null) ? $legacy['domains_aliases_storage'] : [];

        $warnings = [];
        $projects = [];

        $usedHosts = [];

        foreach ($realMap as $real => $namespaceValue) {
            if (!is_string($real) || $real === '') {
                continue;
            }

            // Самоописание (self-mapping) содержит реальный домен, а не namespace.
            $namespace = is_string($namespaceValue) && $namespaceValue !== $real && $namespaceValue !== ''
                ? $namespaceValue
                : str_replace(['.', '-'], '_', $real);

            $projectMirrors = [];
            foreach ($mirrors as $host => $mapped) {
                if (!is_string($host) || $host === '' || $mapped !== $real) {
                    continue;
                }
                if (isset($usedHosts[$host])) {
                    $warnings[] = sprintf('Хост %s пропущен: уже принадлежит проекту %s', $host, $usedHosts[$host]);

                    continue;
                }
                $usedHosts[$host] = $real;
                $projectMirrors[$host] = ['available' => (bool) ($mirrorsAvailable[$host] ?? true)];
            }

            if ($projectMirrors === []) {
                $usedHosts[$real] = $real;
                $projectMirrors[$real] = ['available' => (bool) ($mirrorsAvailable[$real] ?? true)];
            }

            $projectAliases = [];
            foreach ($aliases[$real] ?? [] as $alias => $settings) {
                if (!is_string($alias) || $alias === '') {
                    continue;
                }
                $langsValue = is_array($settings) && is_array($settings['langs'] ?? null)
                    ? array_values(array_filter($settings['langs'], 'is_string'))
                    : [];

                $entry = [
                    'available' => (bool) ($settings['available'] ?? true),
                    'langs' => $langsValue,
                ];
                if (is_array($settings) && is_string($settings['stub'] ?? null) && $settings['stub'] !== '') {
                    $entry['stub'] = $settings['stub'];
                }
                $projectAliases[$alias] = $entry;
            }

            $projectLangs = [];
            if (is_array($langs[$real] ?? null)) {
                $projectLangs = array_values(array_filter($langs[$real], 'is_string'));
            }
            if ($projectLangs === []) {
                // Инвариант alias ⊆ project: подтягиваем языки алиасов.
                foreach ($projectAliases as $entry) {
                    $projectLangs = array_merge($projectLangs, $entry['langs']);
                }
                $projectLangs = array_values(array_unique($projectLangs));
            }

            $project = [
                'folder' => $real,
                'namespace' => $namespace,
                'mirrors' => $projectMirrors,
            ];

            if (is_string($scheme[$real] ?? null) && $scheme[$real] !== '') {
                $project['scheme'] = $scheme[$real];
            }
            $stubCurrent = is_array($stub[$real] ?? null) ? ($stub[$real]['current'] ?? null) : null;
            if (is_string($stubCurrent) && $stubCurrent !== '') {
                $project['stub'] = $stubCurrent;
            }
            if ($projectLangs !== []) {
                $project['langs'] = $projectLangs;
            }
            if (is_array($storage[$real] ?? null)) {
                $projectStorage = [];
                foreach ($storage[$real] as $alias => $options) {
                    if (!is_string($alias) || !is_array($options)) {
                        continue;
                    }
                    $projectStorage[$alias] = [
                        'db' => is_string($options['db'] ?? null) ? $options['db'] : '',
                        'prefix' => is_string($options['prefix'] ?? null) ? $options['prefix'] : '',
                    ];
                }
                if ($projectStorage !== []) {
                    $project['aliases_storage'] = $projectStorage;
                }
            }

            if ($projectAliases !== []) {
                $project['aliases'] = $projectAliases;
            }

            $projects[$real] = $project;
        }

        foreach ($aliases as $real => $list) {
            if (!is_string($real) || isset($projects[$real])) {
                continue;
            }
            $warnings[] = sprintf('Алиасы для неизвестного проекта %s пропущены', $real);
        }

        return [['domains_app' => $projects], $warnings];
    }

    /**
     * @param array<string, mixed> $projects
     */
    public function hostsCount(array $projects): int
    {
        $count = 0;
        foreach ($projects as $project) {
            $mirrors = is_array($project['mirrors'] ?? null) ? $project['mirrors'] : [];
            $count += count($mirrors);
        }

        return $count;
    }

    /**
     * @param array<string, mixed> $projects
     */
    public function aliasesCount(array $projects): int
    {
        $count = 0;
        foreach ($projects as $project) {
            $aliases = is_array($project['aliases'] ?? null) ? $project['aliases'] : [];
            $count += count($aliases);
        }

        return $count;
    }
}
