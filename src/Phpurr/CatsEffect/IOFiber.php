<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect;

use Phpurr\CatsEffect\Runtime\FiberRuntime;
use Phpurr\CatsEffect\Runtime\IORuntime;

/**
 * Handle to a running IO computation on a Fiber.
 *
 * @template A
 */
final class IOFiber
{
    private ?Outcome $outcome = null;
    private bool $cancelRequested = false;

    /** @var array<callable(Outcome): void> */
    private array $joinCallbacks = [];

    public function __construct(
        private readonly \Fiber $fiber,
    ) {
    }

    /**
     * Complete this fiber with an outcome.
     * @internal Called by the runtime.
     */
    public function complete(Outcome $outcome): void
    {
        $this->outcome = $outcome;
        foreach ($this->joinCallbacks as $cb) {
            $cb($outcome);
        }
        $this->joinCallbacks = [];
    }

    /**
     * Get the outcome if completed, null otherwise.
     */
    public function getOutcome(): ?Outcome
    {
        return $this->outcome;
    }

    /**
     * Check if cancelation has been requested.
     */
    public function isCancelRequested(): bool
    {
        return $this->cancelRequested;
    }

    /**
     * Request cancelation.
     */
    public function requestCancel(): void
    {
        $this->cancelRequested = true;
    }

    /**
     * Register a callback to be called when the fiber completes.
     * If already completed, calls immediately.
     * @param callable(Outcome): void $cb
     */
    public function onComplete(callable $cb): void
    {
        if ($this->outcome !== null) {
            $cb($this->outcome);
        } else {
            $this->joinCallbacks[] = $cb;
        }
    }

    /**
     * Synchronously wait for the outcome.
     * Uses the runtime to drive the scheduler until this fiber completes.
     */
    public function joinSync(IORuntime $runtime): Outcome
    {
        if ($this->outcome !== null) {
            return $this->outcome;
        }

        // Drive the scheduler until this fiber completes
        if ($runtime instanceof FiberRuntime) {
            $scheduler = $runtime->getScheduler();
            while ($this->outcome === null) {
                if (!$scheduler->isEmpty()) {
                    $scheduler->tick();
                } else {
                    usleep(100);
                }
            }
        } else {
            while ($this->outcome === null) {
                usleep(100);
            }
        }

        return $this->outcome;
    }

    /**
     * Get the underlying PHP Fiber.
     * @internal
     */
    public function getFiber(): \Fiber
    {
        return $this->fiber;
    }
}
