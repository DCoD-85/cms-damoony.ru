<?php

declare(strict_types=1);

namespace damoony_ru;

use Damoony\Core\App\IdRedirect;
use Damoony\Data\Auth\AuthInterface;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Region\RegionContext;
use Damoony\UI\Region\RegionInterface;

final class blocksglobal_left implements RegionInterface
{
    public function name(): string
    {
        return 'left';
    }

    public function enabled(): bool
    {
        return true;
    }

    public function render(RegionContext $context): Node
    {
        $lang = $context->domain->language;
        $alias = $context->domain->allias;
        $auth = $context->service('auth');
        $authenticated = $auth instanceof AuthInterface && $auth->isAuthenticated();

        $menu = Builder::ul('dt_menu');

        if (in_array($alias, ['id', 'developer'], true)) {
            if (!$authenticated) {
                return Builder::div('dt_inner');
            }
            $base = IdRedirect::base($context);
            $path = $context->request->path;
            foreach ([
                ['profile', 'profile.title'],
                ['security', 'menu.security'],
                ['projects', 'menu.projects'],
            ] as [$slug, $labelKey]) {
                $link = Builder::a($base . '/' . $lang . '/' . $slug . '/')->content($context->lang($labelKey));
                if (str_contains($path, '/' . $slug . '/')) {
                    $link->attrs()->classAdd('active');
                }
                $menu->append(Builder::li()->append($link));
            }
        } elseif ($alias === 'admin') {
            $path = $context->request->path;
            foreach ([
                ['', 'Админка'],
                ['projects', 'Проекты'],
                ['settings', 'Настройки'],
            ] as [$slug, $label]) {
                $href = '/' . $lang . '/' . ($slug === '' ? '' : $slug . '/');
                $link = Builder::a($href)->content($label);
                if ($slug === '' ? rtrim($path, '/') === '/' . $lang : str_contains($path, '/' . $slug . '/')) {
                    $link->attrs()->classAdd('active');
                }
                $menu->append(Builder::li()->append($link));
            }
        } else {
            $menu->append(Builder::li()->append(
                Builder::a('/' . $lang . '/')->content($context->lang('menu.home')),
            ));
        }

        $wrap = Builder::div('dt_inner');
        $wrap->append($menu);

        return $wrap;
    }
}
