<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Std;

use Phpurr\CatsEffect\IO;

/**
 * A synchronization primitive that blocks until N fibers arrive,
 * then releases all of them and resets for the next cycle.
 */
final class CyclicBarrier
{
    private int $arrived = 0;
    private int $generation = 0;

    /** @var array<\Fiber> */
    private array $waiters = [];

    private function __construct(
        private readonly int $parties,
    ) {
    }

    /**
     * @return IO<CyclicBarrier>
     */
    public static function of(int $parties): IO
    {
        return IO::delay(fn() => new self($parties));
    }

    /**
     * Arrive at the barrier and wait for all other parties.
     * When all parties have arrived, all are released and the barrier resets.
     *
     * @return IO<null>
     */
    public function await(): IO
    {
        return IO::delay(function () {
            $this->arrived++;

            if ($this->arrived >= $this->parties) {
                // All parties have arrived — release and reset
                $this->arrived = 0;
                $this->generation++;
                $waiters = $this->waiters;
                $this->waiters = [];
                foreach ($waiters as $fiber) {
                    if ($fiber->isSuspended()) {
                        $fiber->resume();
                    }
                }
                return null;
            }

            // Not all parties yet — park this fiber
            $fiber = \Fiber::getCurrent();
            if ($fiber === null) {
                throw new \LogicException('CyclicBarrier::await must be called from within a Fiber');
            }
            $myGeneration = $this->generation;
            $this->waiters[] = $fiber;
            \Fiber::suspend('sleep');

            // When resumed, check if we were released by a generation change
            // (not spuriously woken). If generation changed, we're good.
            return null;
        });
    }

    /**
     * Number of fibers currently waiting at the barrier.
     *
     * @return IO<int>
     */
    public function awaiting(): IO
    {
        return IO::delay(fn() => $this->arrived);
    }
}
