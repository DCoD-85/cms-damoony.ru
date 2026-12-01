<?php
declare(strict_types=1);
namespace {{namespace}};
use Damoony\Core\Flash;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Region\RegionContext;
use Damoony\UI\Region\RegionInterface;

final class blocksglobal_toast implements RegionInterface
{
    public function name(): string { return 'toast'; }
    public function enabled(): bool { return true; }

    public function render(RegionContext $context): Node
    {
        $flash = $context->service('flash');
        $toast = Builder::div();

        if ($flash instanceof Flash) {
            foreach ($flash->pull() as $message) {
                $type = in_array($message['type'], ['success', 'error', 'warning', 'info'], true)
                    ? $message['type']
                    : 'info';

                $toast->append(
                    Builder::div('toast-item ' . $type . ' show')->content($message['text']),
                );
            }
        }

        return $toast;
    }
}
