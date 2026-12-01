<?php

declare(strict_types=1);

namespace Damoony\Ainet;

use Damoony\Ainet\ImageSearch\ImageResult;
use Damoony\Ainet\ImageSearch\OpenverseProvider;
use Damoony\Ainet\ImageSearch\ProviderException;
use Damoony\Ainet\ImageSearch\ProviderInterface;
use Damoony\Ainet\ImageSearch\WikimediaProvider;

/**
 * Публичный API библиотеки AINET для AICLI.
 *
 * Все методы возвращают array в формате {ok, data} или {ok: false, error, hint, context}.
 * AinetFacade НЕ пишет на диск. downloadImage возвращает bytes + meta,
 * запись в /content/ — через cli.php content:store (вызывает AICLI).
 *
 * Rate limit (30 req/min по умолчанию): применяется к «логическим операциям»
 * (searchImages = 1 hit независимо от fallback, fetchJson/fetchText/downloadImage = 1 hit).
 * Кэш-хит лимит НЕ тратит.
 */
final class AinetFacade
{
    private readonly AinetFetcher $fetcher;
    private readonly ImageDownloader $downloader;

    /** @param array<string, ProviderInterface> $providers */
    public function __construct(
        private readonly AinetConfig $config,
        HttpClient $http,
        private readonly Cache $cache,
        private readonly array $providers,
        private readonly ?RateLimiter $rateLimiter = null,
    ) {
        $this->fetcher = new AinetFetcher($http, $cache, $rateLimiter);
        $this->downloader = new ImageDownloader($config, $this->fetcher);
    }

    public static function createFromConfig(string $configFile, string $cacheDir): self
    {
        $config = AinetConfig::fromFile($configFile);
        $whitelist = new DomainWhitelist($config->allowedDomains);
        $guard = new UrlGuard(
            $whitelist,
            $config->allowedSchemes,
            $config->allowedPorts,
            $config->blockPrivateIps,
        );
        $http = new HttpClient(
            $guard,
            new CurlTransport(),
            $config->connectTimeout,
            $config->readTimeout,
            $config->maxSize,
            $config->maxRedirects,
        );
        $cache = new Cache($cacheDir, $config->cacheTtlDays * 86400);

        // Лимитер — рядом с кэшем, но не в нём: Cache::clear() не должен сбрасывать лимит.
        $rateLimiter = new RateLimiter(
            dirname($cacheDir) . '/ainet-ratelimit.json',
            $config->ratePerMin,
            60,
        );

        $providers = [
            'openverse' => new OpenverseProvider($http),
            'wikimedia' => new WikimediaProvider($http),
        ];

        return new self($config, $http, $cache, $providers, $rateLimiter);
    }

    /** @return array<string, mixed> */
    public function status(): array
    {
        $stats = $this->cacheStats();

        $rateLimit = $this->rateLimiterStats();

        return [
            'ok' => true,
            'data' => [
                'providers' => array_keys($this->providers),
                'default_provider' => $this->config->defaultProvider,
                'whitelist_count' => count($this->config->allowedDomains),
                'cache_size_mb' => $stats['size_mb'],
                'cache_entries' => $stats['entries'],
                'rate_limit' => $rateLimit,
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function searchImages(string $query, int $count, ?string $providerName = null): array
    {
        $primary = $providerName ?? $this->config->defaultProvider;

        if (!isset($this->providers[$primary])) {
            return $this->error(
                "Unknown provider '{$primary}'",
                'Available: ' . implode(', ', array_keys($this->providers)),
                ['provider' => $primary],
            );
        }

        // 1 логический поиск = 1 hit (fallback внутри — внутренняя деталь реализации)
        if ($this->rateLimiter !== null && !$this->rateLimiter->allow()) {
            $stats = $this->rateLimiter->stats();

            return $this->error(
                'Rate limit exceeded',
                'Wait ' . $this->rateLimiter->waitSeconds() . 's (limit: ' . $stats['max'] . '/min)',
                ['max' => $stats['max'], 'used' => $stats['used'], 'reset_in' => $stats['reset_in']],
            );
        }

        // Автофоллбэк только для дефолтного провайдера (явный provider = без fallback)
        $attempts = [$primary];
        if ($providerName === null) {
            foreach (array_keys($this->providers) as $name) {
                if ($name !== $primary) {
                    $attempts[] = $name;
                }
            }
        }

        $lastError = null;
        foreach ($attempts as $name) {
            try {
                $results = $this->providers[$name]->search($query, $count);
                if ($results !== []) {
                    return [
                        'ok' => true,
                        'data' => [
                            'provider' => $name,
                            'query' => $query,
                            'results' => array_map(
                                static fn (ImageResult $r): array => $r->toArray(),
                                $results,
                            ),
                            'fallback_from' => $name !== $primary ? $primary : null,
                        ],
                    ];
                }
            } catch (ProviderException $e) {
                $lastError = $e;
            }
        }

        if ($lastError !== null) {
            return $this->error(
                $lastError->getMessage(),
                $lastError->hint,
                ['provider' => $primary, 'attempted' => $attempts],
            );
        }

        return [
            'ok' => true,
            'data' => [
                'provider' => $primary,
                'query' => $query,
                'results' => [],
                'fallback_from' => null,
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function fetchJson(string $url): array
    {
        return $this->fetcher->fetchJson($url);
    }

    /** @return array<string, mixed> */
    public function fetchText(string $url): array
    {
        return $this->fetcher->fetchText($url);
    }

    /**
     * Скачать картинку. НЕ пишет на диск — возвращает bytes + meta.
     * Запись в /content/ — через cli.php content:store (в AICLI).
     *
     * @return array<string, mixed>
     */
    public function downloadImage(
        string $url,
        string $domain,
        string $allias,
        string $category,
        string $alt = '',
    ): array {
        return $this->downloader->download($url, $domain, $allias, $category, $alt);
    }

    /** @return array<string, mixed> */
    private function rateLimiterStats(): array
    {
        return $this->rateLimiter !== null ? $this->rateLimiter->stats() : [
            'used' => 0,
            'max' => $this->config->ratePerMin,
            'window' => 60,
            'remaining' => $this->config->ratePerMin,
            'reset_in' => 0,
        ];
    }

    /** @return array<string, mixed> */
    private function cacheStats(): array
    {
        return $this->cache->stats();
    }

    /**
     * @param array<string, mixed> $context
     *
     * @return array<string, mixed>
     */
    private function error(string $message, string $hint = '', array $context = []): array
    {
        return AinetResult::error($message, $hint, $context);
    }
}
