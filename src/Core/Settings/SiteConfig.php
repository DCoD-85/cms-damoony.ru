<?php

declare(strict_types=1);

namespace Damoony\Core\Settings;

use JsonException;
use RuntimeException;

/**
 * Ридер config/site.config (схема domains_app).
 *
 * Заменяет тройку старых ключей domains_real / domains_mirrors /
 * domains_mirrors_available:
 *
 *   старый key                 -> новый путь
 *   domains_real[key]          -> domains_app[key].namespace
 *   (папка = key)              -> domains_app[key].folder
 *   domains_mirrors[host]      -> domains_app[?].mirrors[host]
 *   domains_mirrors_available  -> domains_app[?].mirrors[host].available
 *   alliases[key]              -> domains_app[key].aliases (алиасы внутри проекта)
 *
 * Строгая валидация при загрузке: дубликат хоста между проектами, кривой
 * folder/namespace ловятся сразу, а не в рантайме. Разбор и валидация полей
 * проекта вынесены в SiteConfigParser / ProjectSpecParser.
 */
final class SiteConfig
{
    private const HOSTNAME_RE = '/^(?=.{1,253}$)[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?(\.[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)+$/i';

    /** @param array<string, ProjectSettings> $projects */
    private function __construct(private readonly array $projects)
    {
    }

    /**
     * Пустой конфиг для свежей установки (файла ещё нет).
     */
    public static function empty(): self
    {
        return new self([]);
    }

    public static function fromFile(string $path): self
    {
        if (!is_file($path)) {
            throw new RuntimeException("site.config не найден: {$path}");
        }

        $raw = file_get_contents($path);
        if ($raw === false) {
            throw new RuntimeException("site.config не читается: {$path}");
        }

        return self::fromJson($raw);
    }

    public static function fromJson(string $json): self
    {
        if (str_starts_with($json, "\xEF\xBB\xBF")) {
            $json = substr($json, 3);
        }

        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException('site.config: некорректный JSON: ' . $e->getMessage(), 0, $e);
        }

        if (!is_array($data)) {
            throw new RuntimeException('site.config: ожидался JSON-объект');
        }

        /** @var array<string, mixed> $data */
        return self::fromArray($data);
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(SiteConfigParser::parse($data));
    }

    /** @return list<string> */
    public function projectKeys(): array
    {
        return array_keys($this->projects);
    }

    /** @return array<string, ProjectSettings> */
    public function projects(): array
    {
        return $this->projects;
    }

    public function has(string $key): bool
    {
        return isset($this->projects[$key]);
    }

    public function project(string $key): ?ProjectSettings
    {
        return $this->projects[$key] ?? null;
    }

    public function requireProject(string $key): ProjectSettings
    {
        return $this->projects[$key]
            ?? throw new RuntimeException("site.config: проект \"{$key}\" не найден в domains_app");
    }

    /**
     * Резолв пользовательского ввода (--domain): сначала ключ проекта, затем хост-миррор.
     *
     * @throws UnknownProjectException
     */
    public function resolve(string $hostOrKey): ProjectSettings
    {
        $project = $this->project($hostOrKey) ?? $this->projectByHost($hostOrKey);

        return $project ?? throw UnknownProjectException::forInput($hostOrKey);
    }

    /**
     * Папка проекта по пользовательскому вводу — realDomain для Paths.
     *
     * @throws UnknownProjectException
     */
    public function resolveFolder(string $hostOrKey): string
    {
        return $this->resolve($hostOrKey)->folder;
    }

    /**
     * Проект по входному хосту (точный матч миррора).
     */
    public function projectByHost(string $host): ?ProjectSettings
    {
        $host = self::normalizeHost($host);
        foreach ($this->projects as $project) {
            if ($project->mirrors() !== [] && array_key_exists($host, $project->mirrors())) {
                return $project;
            }
        }

        return null;
    }

    /**
     * Папка проекта по хосту — это realDomain для Paths::domain() / algoritm() / media().
     */
    public function folderByHost(string $host): ?string
    {
        return $this->projectByHost($host)?->folder;
    }

    /**
     * Папка проекта по ключу domains_app.
     */
    public function folder(string $key): ?string
    {
        return ($this->projects[$key] ?? null)?->folder;
    }

    public function namespace(string $key): ?string
    {
        return ($this->projects[$key] ?? null)?->namespace;
    }

    /**
     * @return array<string, string> host => ключ проекта
     */
    public function hostMap(): array
    {
        $map = [];
        foreach ($this->projects as $key => $project) {
            foreach ($project->hostNames() as $host) {
                $map[$host] = $key;
            }
        }

        return $map;
    }

    public function isHostAvailable(string $host): bool
    {
        $host = self::normalizeHost($host);
        $project = $this->projectByHost($host);

        return $project !== null && $project->isHostAvailable($host);
    }

    public static function normalizeHost(string $host): string
    {
        $host = preg_replace('/:\d+$/', '', $host) ?? $host;

        return strtolower(rtrim($host, '.'));
    }

    public static function isValidHost(string $host): bool
    {
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return true;
        }

        return preg_match(self::HOSTNAME_RE, $host) === 1
            && preg_match('/\.[a-z]{2,}$/i', $host) === 1;
    }
}
