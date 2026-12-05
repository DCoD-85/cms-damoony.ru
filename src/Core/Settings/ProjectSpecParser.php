<?php

declare(strict_types=1);

namespace Damoony\Core\Settings;

use RuntimeException;

/**
 * Разбор одного проекта из domains_app: валидация полей, мирроров, алиасов
 * и хранилищ алиасов. Выделено из SiteConfig, чтобы ридер конфига оставался
 * тонким, а правила валидации жили отдельно.
 */
final class ProjectSpecParser
{
    private const NAMESPACE_RE = '/^[a-z][a-z0-9_]*$/';
    private const ALIAS_RE = '/^[a-z][a-z0-9_]*$/';
    private const FOLDER_RE = '/^\.?[a-z0-9][a-z0-9._-]*$/i';
    private const LANG_RE = '/^[a-z]{2}$/';

    /**
     * @param array<mixed> $spec
     *
     * @return array{
     *     folder: string,
     *     namespace: string,
     *     scheme: string,
     *     stub: string,
     *     default_alias: string,
     *     langs: list<string>,
     *     aliases_storage: array<string, array{db: string, prefix: string}>,
     *     mirrors: array<string, bool>,
     *     policy: array{mode: string, cookie_scope: string}
     * }
     */
    public static function parseProject(string $key, array $spec): array
    {
        $folder = $spec['folder'] ?? null;
        if (!is_string($folder) || $folder === '') {
            throw new RuntimeException("site.config: domains_app.{$key}.folder обязателен");
        }
        if (str_contains($folder, '..') || str_contains($folder, '\\') || str_starts_with($folder, '/')) {
            throw new RuntimeException("site.config: domains_app.{$key}.folder недопустим: {$folder}");
        }
        if (preg_match(self::FOLDER_RE, $folder) !== 1) {
            throw new RuntimeException("site.config: domains_app.{$key}.folder недопустим: {$folder}");
        }

        $namespace = $spec['namespace'] ?? null;
        if (!is_string($namespace) || preg_match(self::NAMESPACE_RE, $namespace) !== 1) {
            throw new RuntimeException("site.config: domains_app.{$key}.namespace недопустим");
        }

        $mirrorsRaw = $spec['mirrors'] ?? [];
        if (!is_array($mirrorsRaw)) {
            throw new RuntimeException("site.config: domains_app.{$key}.mirrors должен быть объектом");
        }

        /** @var array<string, bool> $mirrors */
        $mirrors = [];
        foreach ($mirrorsRaw as $host => $options) {
            if (!is_string($host)) {
                throw new RuntimeException("site.config: domains_app.{$key}.mirrors — ключ должен быть строкой");
            }
            $normalized = SiteConfig::normalizeHost($host);
            if (!SiteConfig::isValidHost($normalized)) {
                throw new RuntimeException("site.config: domains_app.{$key}.mirrors — недопустимый хост: {$host}");
            }
            if (!is_array($options)) {
                throw new RuntimeException("site.config: domains_app.{$key}.mirrors.{$host} должен быть объектом");
            }

            $available = $options['available'] ?? true;
            $mirrors[$normalized] = is_bool($available) ? $available : (bool) $available;
        }

        return [
            'folder' => $folder,
            'namespace' => $namespace,
            'scheme' => self::optionalName($spec, 'scheme', 'www', $key),
            'stub' => self::optionalName($spec, 'stub', 'maintenance', $key),
            'default_alias' => self::optionalName($spec, 'default_alias', 'www', $key),
            'langs' => self::optionalLangs($spec, $key),
            'aliases_storage' => self::parseAliasesStorage($key, $spec),
            'mirrors' => $mirrors,
            'policy' => self::parsePolicy($spec, $key),
        ];
    }

    /**
     * @param array<mixed> $spec
     *
     * @return array{mode: string, cookie_scope: string}
     */
    private static function parsePolicy(array $spec, string $key): array
    {
        $raw = $spec['policy'] ?? [];
        if (!is_array($raw)) {
            throw new RuntimeException("site.config: domains_app.{$key}.policy должен быть объектом");
        }

        $mode = $raw['mode'] ?? 'modal';
        if (!is_string($mode) || !in_array($mode, ['banner', 'modal', 'link', 'off'], true)) {
            throw new RuntimeException("site.config: domains_app.{$key}.policy.mode должен быть banner|modal|link|off");
        }

        $scope = $raw['cookie_scope'] ?? 'host';
        if (!is_string($scope) || !in_array($scope, ['host', 'domain'], true)) {
            throw new RuntimeException("site.config: domains_app.{$key}.policy.cookie_scope должен быть host|domain");
        }

        return ['mode' => $mode, 'cookie_scope' => $scope];
    }

    /**
     * @param array<mixed> $spec
     */
    private static function optionalName(array $spec, string $field, string $default, string $key): string
    {
        $value = $spec[$field] ?? $default;
        if (!is_string($value) || preg_match(self::ALIAS_RE, $value) !== 1) {
            throw new RuntimeException("site.config: domains_app.{$key}.{$field} недопустим");
        }

        return $value;
    }

    /**
     * @param array<mixed> $spec
     *
     * @return list<string>
     */
    private static function optionalLangs(array $spec, string $key): array
    {
        $raw = $spec['langs'] ?? [];
        if (!is_array($raw)) {
            throw new RuntimeException("site.config: domains_app.{$key}.langs должен быть массивом");
        }

        /** @var list<string> $langs */
        $langs = [];
        foreach ($raw as $lang) {
            if (!is_string($lang) || preg_match(self::LANG_RE, $lang) !== 1) {
                throw new RuntimeException("site.config: domains_app.{$key}.langs — недопустимый код языка");
            }
            $langs[] = $lang;
        }

        return $langs;
    }

    /**
     * @param array<mixed> $spec
     *
     * @return array<string, array{db: string, prefix: string}>
     */
    private static function parseAliasesStorage(string $key, array $spec): array
    {
        $raw = $spec['aliases_storage'] ?? [];
        if (!is_array($raw)) {
            throw new RuntimeException("site.config: domains_app.{$key}.aliases_storage должен быть объектом");
        }

        /** @var array<string, array{db: string, prefix: string}> $storage */
        $storage = [];

        foreach ($raw as $alias => $options) {
            if (!is_string($alias) || preg_match(self::ALIAS_RE, $alias) !== 1) {
                throw new RuntimeException(
                    "site.config: domains_app.{$key}.aliases_storage — недопустимое имя алиаса",
                );
            }
            if (!is_array($options)) {
                throw new RuntimeException(
                    "site.config: domains_app.{$key}.aliases_storage.{$alias} должен быть объектом",
                );
            }

            $db = $options['db'] ?? '';
            $prefix = $options['prefix'] ?? '';

            if (!is_string($db)) {
                throw new RuntimeException(
                    "site.config: domains_app.{$key}.aliases_storage.{$alias}.db должен быть строкой",
                );
            }
            if (!is_string($prefix) || preg_match('/^[a-z0-9_]*$/', $prefix) !== 1) {
                throw new RuntimeException(
                    "site.config: domains_app.{$key}.aliases_storage.{$alias}.prefix недопустим",
                );
            }

            $storage[$alias] = ['db' => $db, 'prefix' => $prefix];
        }

        return $storage;
    }

    /**
     * @param array<mixed> $list
     *
     * @return array<string, AliasSettings>
     */
    public static function parseAliases(string $projectKey, array $list): array
    {
        /** @var array<string, AliasSettings> $aliases */
        $aliases = [];

        foreach ($list as $name => $options) {
            if (!is_string($name) || preg_match(self::ALIAS_RE, $name) !== 1) {
                if (is_string($name) && str_starts_with($name, '_')) {
                    continue; // служебный ключ
                }

                throw new RuntimeException("site.config: domains_app.{$projectKey}.aliases — недопустимое имя алиаса");
            }
            if (!is_array($options)) {
                throw new RuntimeException("site.config: domains_app.{$projectKey}.aliases.{$name} должен быть объектом");
            }

            $available = $options['available'] ?? true;
            $langsRaw = $options['langs'] ?? [];
            $access = $options['access'] ?? 'public';
            $trialDays = $options['trial_days'] ?? 14;

            if (!is_string($access) || !in_array($access, ['public', 'trial'], true)) {
                throw new RuntimeException(
                    "site.config: domains_app.{$projectKey}.aliases.{$name}.access должен быть public или trial",
                );
            }
            if (!is_int($trialDays) || $trialDays < 1 || $trialDays > 365) {
                throw new RuntimeException(
                    "site.config: domains_app.{$projectKey}.aliases.{$name}.trial_days должен быть 1..365",
                );
            }

            if (!is_array($langsRaw)) {
                throw new RuntimeException("site.config: domains_app.{$projectKey}.aliases.{$name}.langs должен быть массивом");
            }

            /** @var list<string> $langs */
            $langs = [];
            foreach ($langsRaw as $lang) {
                if (!is_string($lang) || preg_match(self::LANG_RE, $lang) !== 1) {
                    throw new RuntimeException("site.config: domains_app.{$projectKey}.aliases.{$name}.langs — недопустимый код языка");
                }
                $langs[] = $lang;
            }

            $aliases[$name] = new AliasSettings(
                name: $name,
                available: is_bool($available) ? $available : (bool) $available,
                langs: $langs,
                stub: self::optionalAliasStub($projectKey, $name, $options),
                access: $access,
                trialDays: $trialDays,
            );
        }

        return $aliases;
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function optionalAliasStub(string $projectKey, string $alias, array $options): ?string
    {
        $stub = $options['stub'] ?? null;
        if ($stub === null) {
            return null;
        }
        if (!is_string($stub) || preg_match(self::ALIAS_RE, $stub) !== 1) {
            throw new RuntimeException(
                "site.config: domains_app.{$projectKey}.aliases.{$alias}.stub недопустим",
            );
        }

        return $stub;
    }

    /**
     * Языки алиаса обязаны быть подмножеством языков проекта.
     *
     * Проверяем только если у проекта языки объявлены: конфиги, где языки заданы
     * лишь на алиасах, остаются валидными (обратная совместимость данных).
     *
     * @param list<string> $projectLangs
     * @param array<string, AliasSettings> $aliases
     */
    public static function assertAliasLangsWithinProject(string $key, array $projectLangs, array $aliases): void
    {
        if ($projectLangs === []) {
            return;
        }

        foreach ($aliases as $alias => $settings) {
            $extra = array_diff($settings->langs, $projectLangs);
            if ($extra !== []) {
                throw new RuntimeException(sprintf(
                    'site.config: языки алиаса "%s.%s" (%s) не объявлены у проекта (%s)',
                    $key,
                    $alias,
                    implode(', ', $extra),
                    implode(', ', $projectLangs),
                ));
            }
        }
    }
}
