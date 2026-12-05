<?php

declare(strict_types=1);

namespace Damoony\Core\Settings;

use RuntimeException;

/**
 * Сборка SiteConfig из массива domains_app.
 *
 * Валидация отдельного проекта — в ProjectSpecParser; здесь обход проектов
 * и проверка уникальности хостов между ними.
 */
final class SiteConfigParser
{
    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, ProjectSettings>
     */
    public static function parse(array $data): array
    {
        $apps = $data['domains_app'] ?? null;
        if (!is_array($apps)) {
            throw new RuntimeException('site.config: отсутствует domains_app (ожидается схема domains_app)');
        }

        if (isset($data['alliases'])) {
            throw new RuntimeException(
                'site.config: устаревший ключ alliases — алиасы живут в domains_app.{project}.aliases (запустите site:config:migrate)',
            );
        }

        /** @var array<string, ProjectSettings> $projects */
        $projects = [];

        foreach ($apps as $key => $spec) {
            if (!is_string($key)) {
                throw new RuntimeException('site.config: ключ domains_app должен быть строкой');
            }
            if (str_starts_with($key, '_')) {
                continue;
            }
            if (!is_array($spec)) {
                throw new RuntimeException("site.config: domains_app.{$key} должен быть объектом");
            }

            $descriptor = ProjectSpecParser::parseProject($key, $spec);
            $aliases = ProjectSpecParser::parseAliases($key, $spec['aliases'] ?? []);

            ProjectSpecParser::assertAliasLangsWithinProject($key, $descriptor['langs'], $aliases);

            $projects[$key] = new ProjectSettings(
                key: $key,
                folder: $descriptor['folder'],
                namespace: $descriptor['namespace'],
                scheme: $descriptor['scheme'],
                stub: $descriptor['stub'],
                defaultAlias: $descriptor['default_alias'],
                langs: $descriptor['langs'],
                aliasesStorage: $descriptor['aliases_storage'],
                mirrors: $descriptor['mirrors'],
                aliases: $aliases,
                policyMode: $descriptor['policy']['mode'],
                policyCookieScope: $descriptor['policy']['cookie_scope'],
            );
        }

        self::assertUniqueHosts($projects);

        return $projects;
    }

    /**
     * @param array<string, ProjectSettings> $projects
     */
    private static function assertUniqueHosts(array $projects): void
    {
        /** @var array<string, string> $seen */
        $seen = [];

        foreach ($projects as $key => $project) {
            foreach ($project->hostNames() as $host) {
                if (isset($seen[$host])) {
                    throw new RuntimeException(
                        "site.config: хост \"{$host}\" уже принадлежит проекту \"{$seen[$host]}\"",
                    );
                }
                $seen[$host] = $key;
            }
        }
    }
}
