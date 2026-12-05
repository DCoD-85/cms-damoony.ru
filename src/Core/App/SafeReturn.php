<?php

declare(strict_types=1);

namespace Damoony\Core\App;

use Damoony\Core\Http\Response;
use Damoony\Core\Settings\SiteConfig;
use Damoony\UI\Region\RegionContext;

/**
 * Безопасный return: локальный путь или URL хоста текущего проекта.
 */
final class SafeReturn
{
    public static function resolve(RegionContext $context, string $return, string $fallback): string
    {
        if (Response::isLocalPath($return)) {
            return $return;
        }

        $parts = parse_url($return);
        if (!is_array($parts)) {
            return $fallback;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');
        if (!in_array($scheme, ['http', 'https'], true) || $host === '' || !str_starts_with($path, '/')) {
            return $fallback;
        }

        $site = $context->service('site_config');
        $project = $site instanceof SiteConfig ? $site->project($context->domain->real) : null;
        if ($project === null) {
            return $fallback;
        }

        $allowed = [];
        foreach ($project->hostNames() as $mirror) {
            $allowed[$mirror] = true;
            foreach ($project->aliasNames() as $alias) {
                $allowed[$alias . '.' . $mirror] = true;
            }
        }

        if (!isset($allowed[$host])) {
            return $fallback;
        }

        $query = isset($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '';

        return $scheme . '://' . $host . $path . $query;
    }
}
