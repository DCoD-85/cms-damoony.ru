<?php

declare(strict_types=1);

namespace Damoony\Core\App;

use Damoony\Core\Http\Response;
use Damoony\Core\Time\Clock;
use Damoony\Core\Time\SystemClock;
use Damoony\Data\Account\AccountAliasProvider;
use Damoony\Data\Account\AccountAliasService;
use Damoony\Data\Auth\AuthInterface;
use Damoony\Data\Db\Connection;
use Damoony\UI\Region\RegionContext;

/**
 * Trial-доступ к алиасу: guest -> login на www, expired -> paywall.
 * docs/news/www/api обрабатываются отдельно.
 */
final class AliasAccessGuard
{
    /** @var list<string> */
    private const PUBLIC_PATHS = ['login', 'logout', 'paywall', 'request', 'policy', 'accept', 'ajax'];

    public function check(RegionContext $context, string $pathRel): ?Response
    {
        $alias = $context->domain->allias;
        $site = $context->service('site_config');
        $project = $site instanceof \Damoony\Core\Settings\SiteConfig
            ? $site->project($context->domain->real)
            : null;
        $settings = $project?->alias($alias);
        if ($alias === 'api' || $settings === null || !$settings->isTrial()) {
            return null;
        }

        $path = trim($pathRel, '/');
        if ($path === 'policy' || str_starts_with($path, 'policy/')) {
            return null;
        }
        $last = explode('/', $path);
        if (in_array(end($last), self::PUBLIC_PATHS, true)) {
            return null;
        }

        $auth = $context->service('auth');
        if (!$auth instanceof AuthInterface) {
            return null;
        }

        $lang = $this->language($context);
        if (!$auth->isAuthenticated()) {
            return Response::redirect($this->loginUrl($context, $lang));
        }

        $user = $auth->user();
        $userId = is_array($user) ? (int) ($user['id'] ?? 0) : 0;
        if ($userId < 1) {
            return Response::redirect($this->loginUrl($context, $lang));
        }

        $db = $context->service('db');
        if (!$db instanceof Connection) {
            return null;
        }

        $clock = $context->service('clock');
        $access = new AccountAliasService(
            new AccountAliasProvider($db, $alias . '_', $context->domain->real, $alias),
            $clock instanceof Clock ? $clock : new SystemClock(),
            $settings->trialDays,
        )->access($userId);

        if ($access->state === 'blocked') {
            return Response::text('403 Forbidden', 403);
        }
        if (!$access->isOpen()) {
            return Response::redirect('/' . $lang . '/paywall/');
        }

        return null;
    }

    private function language(RegionContext $context): string
    {
        $segment = explode('/', trim($context->request->path, '/'))[0];
        if (in_array($segment, $context->domain->supportedLanguages, true)) {
            return $segment;
        }

        return $context->domain->language;
    }

    private function loginUrl(RegionContext $context, string $lang): string
    {
        $host = $context->domain->domain;
        $alias = $context->domain->allias;
        if ($alias !== '' && str_starts_with($host, $alias . '.')) {
            $host = substr($host, strlen($alias) + 1);
        }
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $target = $scheme . '://' . $context->domain->domain . $context->request->path;

        return $scheme . '://www.' . $host . '/' . $lang . '/login/?return=' . rawurlencode($target);
    }
}
