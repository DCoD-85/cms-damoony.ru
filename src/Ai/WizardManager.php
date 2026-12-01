<?php

declare(strict_types=1);

namespace Damoony\Ai;

use Damoony\Cli\Result;
use Damoony\Core\Files\Paths;

/**
 * Диспетчер мастера: делегирует шаги в WizardSteps, фиксацию — в WizardCommitter.
 */
final class WizardManager
{
    private readonly WizardSteps $steps;
    private readonly WizardCommitter $committer;

    public function __construct(
        private readonly Paths $paths,
        callable $cliRunner,
        callable $cliJsonRunner,
    ) {
        $this->steps = new WizardSteps($paths);
        $this->committer = new WizardCommitter($paths, $cliRunner, $cliJsonRunner);
    }

    /**
     * @param array<string, mixed> $args
     */
    public function handle(WizardSession $session, string $action, array $args): Result
    {
        $r = new Result();

        try {
            match ($action) {
                'domain' => $this->steps->setDomain($session, (string) ($args['domain'] ?? ''), $r),
                'allias' => $this->steps->setAllias($session, (string) ($args['allias'] ?? ''), $r),
                'plan' => $this->steps->setPlan($session, $args['pages'] ?? [], $r),
                'content' => $this->steps->setContent($session, (string) ($args['page'] ?? ''), $args['blocks'] ?? [], $r),
                'skin' => $this->steps->setSkin($session, (string) ($args['file'] ?? ''), (string) ($args['content'] ?? ''), $r),
                'widgets' => $this->steps->setWidgets($session, $args['widgets'] ?? [], $r),
                'finish' => $this->steps->finish($session, $r),
                'commit' => $this->committer->commit($session, $r),
                default => $r->error("Unknown wizard action: {$action}"),
            };
        } catch (\Throwable $e) {
            $r->error($e->getMessage());
        }

        if ($r->ok) {
            $session->save($this->paths);
        }

        return $r;
    }
}
