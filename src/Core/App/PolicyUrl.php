<?php

declare(strict_types=1);

namespace Damoony\Core\App;

use Damoony\UI\Region\RegionContext;

final class PolicyUrl
{
    public static function canonical(RegionContext $context): string
    {
        return self::base($context) . '/' . $context->domain->language . '/';
    }

    public static function base(RegionContext $context): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

        return $scheme . '://policy.' . self::baseHost($context);
    }

    public static function cookieDomain(RegionContext $context): string
    {
        $site = $context->service('site_config');
        if (!$site instanceof \Damoony\Core\Settings\SiteConfig) {
            return '';
        }
        $project = $site->project($context->domain->real);
        if ($project === null || $project->policyCookieScope !== 'domain') {
            return '';
        }

        return '.' . self::baseHost($context);
    }

    private static function baseHost(RegionContext $context): string
    {
        $host = $context->domain->domain;
        $alias = $context->domain->allias;
        if ($alias !== '' && str_starts_with($host, $alias . '.')) {
            $host = substr($host, strlen($alias) + 1);
        }

        return $host;
    }
}
