<?php

declare(strict_types=1);

namespace damoony_ru;

use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Region\RegionContext;
use Damoony\UI\Region\RegionInterface;

final class blockslocal_id_footer implements RegionInterface
{
    public function name(): string
    {
        return 'footer';
    }

    public function enabled(): bool
    {
        return true;
    }

    public function render(RegionContext $context): Node
    {
        $lang = $context->domain->language;

        $wrap = Builder::div('dt_inner dt_footer_inner');
        $wrap->append(Builder::p()->content('© ' . date('Y') . ' Damoony'));

        $nav = Builder::ul('dt_footer_nav');
        $nav->append(Builder::li()->append(
            Builder::a('/' . $lang . '/')->content($context->lang('menu.home')),
        ));
        $nav->append(Builder::li()->append(
            Builder::a('/' . $lang . '/policy/')->content($context->lang('policy.title')),
        ));
        $wrap->append($nav);

        return $wrap;
    }
}
