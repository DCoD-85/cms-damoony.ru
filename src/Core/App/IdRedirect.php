<?php

declare(strict_types=1);

namespace Damoony\Core\App;

use Damoony\Core\Http\Response;
use Damoony\UI\Region\RegionContext;

/**
 * Редирект auth-страниц проекта на id.{domain} текущего зеркала.
 */
final class IdRedirect
{
    public static function to(RegionContext $context, string $path, bool $preserveReturn = false): Response
    {
        $host = $context->domain->domain;
        $alias = $context->domain->allias;
        if ($alias !== '' && str_starts_with($host, $alias . '.')) {
            $host = substr($host, strlen($alias) + 1);
        }

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $lang = $context->domain->language;
        $url = $scheme . '://id.' . $host . '/' . $lang . $path;

        if ($preserveReturn) {
            $return = $context->request->query['return'] ?? null;
            if (is_string($return) && $return !== '') {
                $url .= '?return=' . rawurlencode($return);
            }
        }

        return Response::redirect($url);
    }
}
