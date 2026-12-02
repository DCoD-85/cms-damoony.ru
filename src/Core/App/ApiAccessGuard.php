<?php

declare(strict_types=1);

namespace Damoony\Core\App;

use Damoony\Core\Http\Response;
use Damoony\Core\Settings\SiteConfig;
use Damoony\Core\Time\Clock;
use Damoony\Core\Time\SystemClock;
use Damoony\Data\Account\AccountAliasProvider;
use Damoony\Data\Account\AccountAliasService;
use Damoony\Data\Auth\AuthInterface;
use Damoony\Data\Db\Connection;
use Damoony\UI\Region\RegionContext;

/**
 * Доступ к API-алиасу: guest → 401, expired/blocked → 402/403.
 * Health остаётся публичным.
 */
final class ApiAccessGuard
{
    public function check(RegionContext $context, string $pathRel): ?Response
    {
        if ($context->domain->allias !== 'api') {
            return null;
        }

        $path = trim($pathRel, '/');
        if ($path === 'health' || str_starts_with($path, 'health/')) {
            return null;
        }

        $auth = $context->service('auth');
        $db = $context->service('db');

        if (!$auth instanceof AuthInterface || !$db instanceof Connection) {
            return Response::json(['ok' => false, 'error' => 'server_error'], 500);
        }

        if (!$auth->isAuthenticated()) {
            return Response::json(['ok' => false, 'error' => 'unauthorized'], 401);
        }

        $user = $auth->user();
        $userId = is_array($user) ? (int) ($user['id'] ?? 0) : 0;
        if ($userId < 1) {
            return Response::json(['ok' => false, 'error' => 'unauthorized'], 401);
        }

        $site = $context->service('site_config');
        $project = $site instanceof SiteConfig ? $site->project($context->domain->real) : null;
        $prefix = $project?->storagePrefix($context->domain->allias) ?: 'api_';
        $clock = $context->service('clock');
        if (!$clock instanceof Clock) {
            $clock = new SystemClock();
        }

        $access = new AccountAliasService(
            new AccountAliasProvider($db, $prefix, $context->domain->real, $context->domain->allias),
            $clock,
        )->access($userId);

        if ($access->state === 'blocked') {
            return Response::json(['ok' => false, 'error' => 'blocked'], 403);
        }
        if (!$access->isOpen()) {
            return Response::json(['ok' => false, 'error' => 'payment_required'], 402);
        }

        return null;
    }
}
