<?php

declare(strict_types=1);

namespace Damoony\Core\App;

use Damoony\UI\Region\RegionContext;

final class PolicyCookie
{
    public static function set(RegionContext $context): void
    {
        if (headers_sent()) {
            return;
        }

        $options = [
            'expires' => time() + 86400 * 365,
            'path' => '/',
            'secure' => ($_SERVER['HTTPS'] ?? '') === 'on',
            'httponly' => false,
            'samesite' => 'Lax',
        ];

        $domain = PolicyUrl::cookieDomain($context);
        if ($domain !== '') {
            $options['domain'] = $domain;
        }

        setcookie('damoony_policy', 'accepted', $options);
    }
}
