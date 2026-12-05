<?php

declare(strict_types=1);

namespace Damoony\Core\Settings;

use RuntimeException;

final class MediaConfig
{
    /** @param list<array{title: string, url: string}> $tracks */
    public function __construct(
        public readonly string $streamUrl = '',
        public readonly array $tracks = [],
    ) {
    }

    public static function empty(): self
    {
        return new self();
    }

    public static function fromFile(string $path): self
    {
        if (!is_file($path)) {
            return self::empty();
        }

        $raw = file_get_contents($path);
        if ($raw === false) {
            throw new RuntimeException('media.config не читается: ' . $path);
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new RuntimeException('media.config: ожидался JSON-объект');
        }

        $stream = $data['stream_url'] ?? '';
        $tracks = [];
        $rawTracks = $data['tracks'] ?? [];
        if (!is_array($rawTracks)) {
            $rawTracks = [];
        }
        foreach ($rawTracks as $track) {
            if (!is_array($track)) {
                continue;
            }
            $title = (string) ($track['title'] ?? '');
            $url = (string) ($track['url'] ?? '');
            if ($url !== '') {
                $tracks[] = ['title' => $title !== '' ? $title : $url, 'url' => $url];
            }
        }

        return new self(is_string($stream) ? $stream : '', $tracks);
    }
}
