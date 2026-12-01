<?php

declare(strict_types=1);

namespace Damoony\Core\Settings;

use RuntimeException;

/**
 * Мутации site.config (схема domains_app) с сохранением неизвестных ключей.
 *
 * Каждая мутация начинается с чтения файла целиком и заканчивается атомарной
 * записью через SiteConfigStore (там же валидация до записи).
 */
final class SiteConfigWriter
{
    private readonly SiteConfigStore $store;

    public function __construct(string $path)
    {
        $this->store = new SiteConfigStore($path);
    }

    public static function forRoot(string $root): self
    {
        return new self($root . '/config/site.config');
    }

    public function path(): string
    {
        return $this->store->path();
    }

    /**
     * @return array<string, mixed>
     */
    public function load(): array
    {
        return $this->store->load();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function save(array $data): void
    {
        $this->store->save($data);
    }

    /**
     * Идемпотентно объявляет проект. Возвращает true, если проект создан.
     */
    public function ensureProject(string $key, string $folder, string $namespace): bool
    {
        $data = $this->load();
        $apps = $this->apps($data);

        if (isset($apps[$key])) {
            $existing = $this->projectApp($apps, $key);
            if (($existing['folder'] ?? null) !== $folder || ($existing['namespace'] ?? null) !== $namespace) {
                throw new RuntimeException(
                    "site.config: проект \"{$key}\" уже есть с другими folder/namespace",
                );
            }

            return false;
        }

        $data['domains_app'][$key] = [
            'folder' => $folder,
            'namespace' => $namespace,
            'mirrors' => [],
        ];
        $this->save($data);

        return true;
    }

    public function setProjectValue(string $key, string $field, mixed $value): void
    {
        $data = $this->load();
        $apps = $this->apps($data);
        if (!isset($apps[$key])) {
            throw new RuntimeException("site.config: проект \"{$key}\" не найден");
        }

        $data['domains_app'][$key][$field] = $value;
        $this->save($data);
    }

    public function ensureMirror(string $key, string $host, bool $available = true): bool
    {
        $host = SiteConfig::normalizeHost($host);
        $data = $this->load();
        $apps = $this->apps($data);

        $mirrors = $this->projectApp($apps, $key)['mirrors'] ?? [];
        if (!is_array($mirrors)) {
            throw new RuntimeException("site.config: domains_app.{$key}.mirrors испорчен");
        }

        $exists = isset($mirrors[$host]);
        $mirrors[$host] = ['available' => $available];
        $data['domains_app'][$key]['mirrors'] = $mirrors;
        $this->save($data);

        return !$exists;
    }

    public function setMirrorAvailable(string $key, string $host, bool $available): void
    {
        $host = SiteConfig::normalizeHost($host);
        $data = $this->load();
        $apps = $this->apps($data);
        $project = $this->projectApp($apps, $key);

        $mirrors = $project['mirrors'] ?? [];
        if (!is_array($mirrors) || !isset($mirrors[$host])) {
            throw new RuntimeException("site.config: миррор \"{$host}\" не найден у проекта \"{$key}\"");
        }

        $data['domains_app'][$key]['mirrors'][$host]['available'] = $available;
        $this->save($data);
    }

    /**
     * @param list<string> $langs
     */
    public function ensureAlias(
        string $key,
        string $alias,
        array $langs = ['ru', 'en'],
        bool $available = true,
    ): bool {
        $data = $this->load();
        $apps = $this->apps($data);
        $project = $this->projectApp($apps, $key);

        $aliases = $project['aliases'] ?? [];
        if (!is_array($aliases)) {
            throw new RuntimeException("site.config: domains_app.{$key}.aliases испорчен");
        }

        $exists = isset($aliases[$alias]);
        $aliases[$alias] = ['available' => $available, 'langs' => $langs];
        $data['domains_app'][$key]['aliases'] = $aliases;
        $this->save($data);

        return !$exists;
    }

    public function setAliasAvailable(string $key, string $alias, bool $available): void
    {
        $data = $this->load();
        $apps = $this->apps($data);
        $project = $this->projectApp($apps, $key);

        $aliases = $project['aliases'] ?? [];
        if (!is_array($aliases) || !isset($aliases[$alias])) {
            throw new RuntimeException("site.config: алиас \"{$key}.{$alias}\" не найден");
        }

        $data['domains_app'][$key]['aliases'][$alias]['available'] = $available;
        $this->save($data);
    }

    /**
     * @param list<string> $langs
     */
    public function setAliasLangs(string $key, string $alias, array $langs): void
    {
        $data = $this->load();
        $apps = $this->apps($data);
        $project = $this->projectApp($apps, $key);

        $aliases = $project['aliases'] ?? [];
        if (!is_array($aliases) || !isset($aliases[$alias])) {
            throw new RuntimeException("site.config: алиас \"{$key}.{$alias}\" не найден");
        }

        $data['domains_app'][$key]['aliases'][$alias]['langs'] = $langs;
        $this->save($data);
    }

    /**
     * @param list<string> $langs
     */
    public function setProjectLangs(string $key, array $langs): void
    {
        $data = $this->load();
        $apps = $this->apps($data);
        $this->projectApp($apps, $key);

        $data['domains_app'][$key]['langs'] = $langs;
        $this->save($data);
    }

    public function removeAlias(string $key, string $alias): bool
    {
        $data = $this->load();
        $apps = $this->apps($data);
        $project = $this->projectApp($apps, $key);

        $aliases = $project['aliases'] ?? [];
        if (!is_array($aliases) || !isset($aliases[$alias])) {
            return false;
        }

        unset($aliases[$alias]);
        $data['domains_app'][$key]['aliases'] = $aliases;
        $this->save($data);

        return true;
    }

    public function removeMirror(string $key, string $host): bool
    {
        $host = SiteConfig::normalizeHost($host);
        $data = $this->load();
        $apps = $this->apps($data);
        $project = $this->projectApp($apps, $key);

        $mirrors = $project['mirrors'] ?? [];
        if (!is_array($mirrors) || !isset($mirrors[$host])) {
            return false;
        }

        unset($data['domains_app'][$key]['mirrors'][$host]);
        $this->save($data);

        return true;
    }

    public function removeProject(string $key): bool
    {
        $data = $this->load();
        $apps = $this->apps($data);

        if (!isset($apps[$key])) {
            return false;
        }

        unset($data['domains_app'][$key]);
        $this->save($data);

        return true;
    }

    /**
     * @param array<string, array<string, mixed>> $apps
     *
     * @return array<string, mixed>
     */
    private function projectApp(array $apps, string $key): array
    {
        $project = $apps[$key] ?? null;
        if (!is_array($project)) {
            throw new RuntimeException("site.config: проект \"{$key}\" не найден в domains_app");
        }

        return $project;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, array<string, mixed>>
     */
    private function apps(array &$data): array
    {
        if (!isset($data['domains_app']) || !is_array($data['domains_app'])) {
            $data['domains_app'] = [];
        }

        /** @var array<string, array<string, mixed>> $apps */
        $apps = $data['domains_app'];

        return $apps;
    }
}
