<?php

declare(strict_types=1);

namespace damoony_ru;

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
            $menu->append(Builder::li()->append(
                Builder::a('/' . $lang . '/profile/')->content($context->lang('profile.title')),
            ));
            $menu->append(Builder::li()->append(
                Builder::a('/' . $lang . '/security/')->content($context->lang('menu.security')),
            ));
            $menu->append(Builder::li()->append(
                Builder::a('/' . $lang . '/projects/')->content($context->lang('menu.projects')),
            ));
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
