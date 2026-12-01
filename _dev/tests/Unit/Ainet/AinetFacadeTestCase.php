<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Ainet;

use Damoony\Ainet\AinetConfig;
use Damoony\Ainet\AinetFacade;
use Damoony\Ainet\Cache;
use Damoony\Ainet\DomainWhitelist;
use Damoony\Ainet\HttpClient;
use Damoony\Ainet\ImageSearch\OpenverseProvider;
use Damoony\Ainet\ImageSearch\WikimediaProvider;
use Damoony\Ainet\RateLimiter;
use Damoony\Ainet\UrlGuard;
use PHPUnit\Framework\TestCase;

abstract class AinetFacadeTestCase extends TestCase
{
    protected string $cacheDir;
    protected FakeTransport $transport;
    protected AinetConfig $config;

    protected function setUp(): void
    {
        $this->cacheDir = sys_get_temp_dir() . '/damoony_ainet_facade_' . bin2hex(random_bytes(4));
        $this->transport = new FakeTransport();
        $this->config = AinetConfig::fromArray([
            'allowed_domains' => [
                'api.openverse.org',
                'api.openverse.engineering',
                'commons.wikimedia.org',
                'upload.wikimedia.org',
                'ru.wikipedia.org',
                'api.github.com',
            ],
            'providers' => ['default' => 'openverse'], // явно, тесты не зависят от defaults
            'cache_ttl_days' => 7,
            'limits' => ['min_image_dimension' => 200],
        ]);
    }

    protected function tearDown(): void
    {
        $this->rmrf($this->cacheDir);
        $this->rmrf($this->cacheDir . '-rl');
    }

    protected function facade(): AinetFacade
    {
        $whitelist = new DomainWhitelist($this->config->allowedDomains);
        $guard = new UrlGuard(
            $whitelist,
            $this->config->allowedSchemes,
            $this->config->allowedPorts,
            $this->config->blockPrivateIps,
        );
        $http = new HttpClient(
            $guard,
            $this->transport,
            $this->config->connectTimeout,
            $this->config->readTimeout,
            $this->config->maxSize,
            $this->config->maxRedirects,
        );
        $cache = new Cache($this->cacheDir, $this->config->cacheTtlDays * 86400);

        return new AinetFacade($this->config, $http, $cache, [
            'openverse' => new OpenverseProvider($http),
            'wikimedia' => new WikimediaProvider($http),
        ]);
    }

    protected function facadeWithRateLimit(int $maxPerMin): AinetFacade
    {
        $whitelist = new DomainWhitelist($this->config->allowedDomains);
        $guard = new UrlGuard(
            $whitelist,
            $this->config->allowedSchemes,
            $this->config->allowedPorts,
            $this->config->blockPrivateIps,
        );
        $http = new HttpClient(
            $guard,
            $this->transport,
            $this->config->connectTimeout,
            $this->config->readTimeout,
            $this->config->maxSize,
            $this->config->maxRedirects,
        );
        $cache = new Cache($this->cacheDir, $this->config->cacheTtlDays * 86400);

        // Изолированный per-test каталог для лимитера (не пересекается между прогонами)
        $rlDir = $this->cacheDir . '-rl';
        if (!is_dir($rlDir)) {
            mkdir($rlDir, 0o777, true);
        }
        $rl = new RateLimiter($rlDir . '/ainet-ratelimit.json', $maxPerMin, 60);

        return new AinetFacade($this->config, $http, $cache, [
            'openverse' => new OpenverseProvider($http),
            'wikimedia' => new WikimediaProvider($http),
        ], $rl);
    }

    /** @return array{bytes: string, width: int, height: int} */
    protected function makePng(int $width = 200, int $height = 200): array
    {
        $im = imagecreatetruecolor($width, $height);
        if ($im === false) {
            self::fail('imagecreatetruecolor() failed — GD extension is required');
        }
        $bg = imagecolorallocate($im, 200, 100, 50);
        imagefilledrectangle($im, 0, 0, $width - 1, $height - 1, $bg);

        ob_start();
        imagepng($im);
        $bytes = (string) ob_get_clean();

        return ['bytes' => $bytes, 'width' => $width, 'height' => $height];
    }

    private function rmrf(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $e) {
            if ($e === '.' || $e === '..') {
                continue;
            }
            $p = $dir . '/' . $e;
            is_dir($p) ? $this->rmrf($p) : @unlink($p);
        }
        @rmdir($dir);
    }
}
