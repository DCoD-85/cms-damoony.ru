<?php

declare(strict_types=1);

namespace Damoony\Ainet;

/**
 * HTTP-запросы AINET с кэшем и rate limit.
 */
final class AinetFetcher
{
    public function __construct(
        private readonly HttpClient $http,
        private readonly Cache $cache,
        private readonly ?RateLimiter $rateLimiter = null,
    ) {
    }

    /** @return array<string, mixed> */
    public function fetchJson(string $url): array
    {
        try {
            [$response, $cached] = $this->get($url);
        } catch (AinetException $e) {
            return AinetResult::error($e->getMessage(), $e->hint, ['url' => $url]);
        }

        if (!$response->isSuccess()) {
            return AinetResult::error(
                "HTTP {$response->status}",
                'Server returned error status',
                ['url' => $url, 'status' => $response->status],
            );
        }

        $decoded = json_decode($response->body, true);
        if (!is_array($decoded)) {
            return AinetResult::error('Invalid JSON', 'Response body is not valid JSON', ['url' => $url]);
        }

        return [
            'ok' => true,
            'data' => [
                'json' => $decoded,
                'status' => $response->status,
                'cached' => $cached,
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function fetchText(string $url): array
    {
        try {
            [$response, $cached] = $this->get($url);
        } catch (AinetException $e) {
            return AinetResult::error($e->getMessage(), $e->hint, ['url' => $url]);
        }

        if (!$response->isSuccess()) {
            return AinetResult::error(
                "HTTP {$response->status}",
                'Server returned error status',
                ['url' => $url, 'status' => $response->status],
            );
        }

        return [
            'ok' => true,
            'data' => [
                'text' => $response->body,
                'status' => $response->status,
                'size' => $response->size(),
                'cached' => $cached,
            ],
        ];
    }

    /** @return array{0: HttpResponse, 1: bool} */
    public function get(string $url): array
    {
        $cached = $this->cache->get($url);
        if ($cached !== null) {
            return [$cached, true];
        }

        $this->assertRateLimit($url);

        try {
            $response = $this->http->get($url);
        } catch (UrlGuardException|HttpClientException $e) {
            throw AinetException::wrap($e, ['url' => $url]);
        }

        if ($response->isSuccess() && !$response->truncated) {
            $this->cache->put($url, $response);
        }

        return [$response, false];
    }

    private function assertRateLimit(string $url): void
    {
        if ($this->rateLimiter === null) {
            return;
        }
        if ($this->rateLimiter->allow()) {
            return;
        }
        $stats = $this->rateLimiter->stats();

        throw new AinetException(
            'Rate limit exceeded',
            'Wait ' . $this->rateLimiter->waitSeconds() . 's (limit: ' . $stats['max'] . '/min)',
            ['url' => $url, 'max' => $stats['max'], 'used' => $stats['used'], 'reset_in' => $stats['reset_in']],
        );
    }
}
