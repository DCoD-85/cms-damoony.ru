<?php

declare(strict_types=1);

namespace damoony_ru;

use Damoony\Data\Auth\AuthInterface;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Region\RegionContext;
use Damoony\UI\Region\RegionInterface;

final class blockslocal_id_left implements RegionInterface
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
        $auth = $context->service('auth');
        if (!$auth instanceof AuthInterface || !$auth->isAuthenticated()) {
            return Builder::div('dt_inner');
        }

        $lang = $context->domain->language;
        $menu = Builder::ul('dt_menu');
        $menu->append(Builder::li()->append(
            Builder::a('/' . $lang . '/profile/')->content($context->lang('profile.title')),
        ));
        $menu->append(Builder::li()->append(
            Builder::a('/' . $lang . '/security/')->content($context->lang('menu.security')),
        ));
        $menu->append(Builder::li()->append(
            Builder::a('/' . $lang . '/aliases/')->content($context->lang('menu.aliases')),
        ));

        $wrap = Builder::div('dt_inner');
        $wrap->append($menu);

        return $wrap;
    }
}
