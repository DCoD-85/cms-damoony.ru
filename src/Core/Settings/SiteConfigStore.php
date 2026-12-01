<?php

declare(strict_types=1);

namespace Damoony\Core\Settings;

use Damoony\Core\Files\Fs;
use JsonException;
use RuntimeException;

/**
 * Чтение/запись site.config с валидацией до записи.
 */
final class SiteConfigStore
{
    public function __construct(private readonly string $path)
    {
    }

    public function path(): string
    {
        return $this->path;
    }

    /**
     * @return array<string, mixed>
     */
    public function load(): array
    {
        if (!is_file($this->path)) {
            return ['domains_app' => []];
        }

        $raw = Fs::read($this->path);

        try {
            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException('site.config: некорректный JSON: ' . $e->getMessage(), 0, $e);
        }

        if (!is_array($data)) {
            throw new RuntimeException('site.config: ожидался JSON-объект');
        }

        /** @var array<string, mixed> $data */
        return $data;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function save(array $data): void
    {
        if (!isset($data['domains_app']) || !is_array($data['domains_app'])) {
            $data['domains_app'] = [];
        }

        // Валидация до записи: битый конфиг не должен попасть на диск.
        SiteConfig::fromArray($data);

        Fs::writeAtomic(
            $this->path,
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n",
        );
    }
}
