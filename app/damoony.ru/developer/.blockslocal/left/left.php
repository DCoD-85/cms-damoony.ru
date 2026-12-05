<?php

declare(strict_types=1);

namespace damoony_ru;

use Damoony\Core\App\IdRedirect;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Region\RegionContext;
use Damoony\UI\Region\RegionInterface;

final class blockslocal_developer_left implements RegionInterface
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
        $id = IdRedirect::base($context);

        $menu = Builder::ul('developer-menu');
        $menu->append(Builder::li()->append(
            Builder::a($id . '/' . $lang . '/profile/')->content($context->lang('profile.title')),
        ));
        $menu->append(Builder::li()->append(
            Builder::a($id . '/' . $lang . '/aliases/')->content($context->lang('menu.aliases')),
        ));
        $menu->append(Builder::li()->append(
            Builder::a($id . '/' . $lang . '/logout/')->content($context->lang('menu.logout')),
        ));

        $wrap = Builder::div('dt_inner');
        $wrap->append($menu);

        return $wrap;
    }
}
