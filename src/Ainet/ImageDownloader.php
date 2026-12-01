<?php

declare(strict_types=1);

namespace Damoony\Ainet;

/**
 * Скачивание и валидация картинок (bytes + meta, без записи на диск).
 */
final class ImageDownloader
{
    public function __construct(
        private readonly AinetConfig $config,
        private readonly AinetFetcher $fetcher,
    ) {
    }

    /**
     * Скачать картинку. НЕ пишет на диск — возвращает bytes + meta.
     * Запись в /content/ — через cli.php content:store (в AICLI).
     *
     * @return array<string, mixed>
     */
    public function download(
        string $url,
        string $domain,
        string $allias,
        string $category,
        string $alt = '',
    ): array {
        if (!preg_match('/^[a-z0-9][a-z0-9.-]*\.[a-z]{2,}$/', $domain) || str_contains($domain, '..')) {
            return AinetResult::error('Invalid domain', 'Must match FQDN (a-z0-9.-), no ".."', ['domain' => $domain]);
        }
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $allias)) {
            return AinetResult::error('Invalid allias', 'Must match [a-z][a-z0-9_]*', ['allias' => $allias]);
        }
        if (!preg_match('/^[a-z0-9_-]{1,32}$/', $category)) {
            return AinetResult::error('Invalid category', 'Must match [a-z0-9_-]{1,32}', ['category' => $category]);
        }

        try {
            [$response, $cached] = $this->fetcher->get($url);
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
        if ($response->truncated) {
            return AinetResult::error(
                'Image too large',
                "Max size {$this->config->maxSize} bytes",
                ['url' => $url, 'size' => $response->size()],
            );
        }

        $mime = $response->mime();
        if (!in_array($mime, $this->config->allowedMimes, true)) {
            return AinetResult::error(
                "Blocked MIME '{$mime}'",
                'Allowed: ' . implode(', ', $this->config->allowedMimes),
                ['url' => $url, 'mime' => $mime],
            );
        }

        $dims = $this->imageDimensions($response->body);
        if ($dims === null) {
            return AinetResult::error('Cannot read image dimensions', 'Image may be corrupted or not a real image', ['url' => $url]);
        }
        [$width, $height] = $dims;
        $min = $this->config->minImageDimension;
        if ($width < $min || $height < $min) {
            return AinetResult::error(
                "Image too small ({$width}x{$height})",
                "Minimum {$min}x{$min}",
                ['url' => $url, 'width' => $width, 'height' => $height],
            );
        }

        $hash = substr(hash('sha256', $response->body), 0, 16);
        $ext = $this->extFromMime($mime);

        $meta = [
            'source_url' => $url,
            'alt' => $alt,
            'size' => $response->size(),
            'mime' => $mime,
            'width' => $width,
            'height' => $height,
            'hash' => $hash,
            'downloaded_at' => gmdate('Y-m-d\TH:i:s\Z'),
        ];

        return [
            'ok' => true,
            'data' => [
                'bytes' => $response->body,   // НЕ сериализуется в JSON, используется AICLI для content:store
                'hash' => $hash,
                'ext' => $ext,
                'mime' => $mime,
                'width' => $width,
                'height' => $height,
                'size' => $response->size(),
                'cached' => $cached,
                'meta' => $meta,
            ],
        ];
    }

    /** @return array{0: int, 1: int}|null */
    private function imageDimensions(string $bytes): ?array
    {
        $info = @getimagesizefromstring($bytes);
        if ($info === false) {
            return null;
        }

        return [(int) $info[0], (int) $info[1]];
    }

    private function extFromMime(string $mime): string
    {
        return match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'image/svg+xml' => 'svg',
            default => 'bin',
        };
    }
}
