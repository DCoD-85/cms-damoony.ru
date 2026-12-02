<?php

declare(strict_types=1);

namespace Damoony\Core\App;

use Damoony\Core\Http\Response;
use Damoony\UI\Region\RegionContext;

final class AccessGuard
{
    public function check(RegionContext $context, string $pathRel): ?Response
    {
        return new ApiAccessGuard()->check($context, $pathRel)
            ?? new AliasAccessGuard()->check($context, $pathRel);
    }
}
