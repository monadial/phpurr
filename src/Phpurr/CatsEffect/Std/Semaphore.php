<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Std;

use Phpurr\CatsEffect\IO;

/**
 * Semaphore — a concurrency primitive for limiting access to a shared resource.
 */
final class Semaphore
{
    private int $permits;

    /** @var array<\Fiber> */
    private array $waiters = [];

    private function __construct(int $permits)
    {
        $this->permits = $permits;
    }

    /**
     * Create a semaphore with the given number of permits.
     *
     * @return IO<Semaphore>
     */
    public static function of(int $permits): IO
    {
        return IO::delay(fn() => new self($permits));
    }

    /**
     * Acquire a permit. Blocks (suspends the fiber) if none available.
     *
     * @return IO<null>
     */
    public function acquire(): IO
    {
        return IO::delay(function () {
            if ($this->permits > 0) {
                $this->permits--;
                return null;
            }

            // Park the current fiber until a permit is released
            $fiber = \Fiber::getCurrent();
            if ($fiber === null) {
                throw new \LogicException('Semaphore::acquire must be called from within a Fiber');
            }
            $this->waiters[] = $fiber;
            \Fiber::suspend('sleep');

            // When we resume, a permit has been reserved for us
            return null;
        });
    }

    /**
     * Release a permit. Wakes a blocked waiter if any.
     *
     * @return IO<null>
     */
    public function release(): IO
    {
        return IO::delay(function () {
            if (!empty($this->waiters)) {
                // Wake the first waiter — the permit goes directly to them
                $fiber = array_shift($this->waiters);
                if ($fiber->isSuspended()) {
                    $fiber->resume();
                }
            } else {
                $this->permits++;
            }
            return null;
        });
    }

    /**
     * Run an IO with a permit acquired, releasing on completion or error.
     *
     * @template A
     * @param IO<A> $io
     * @return IO<A>
     */
    public function withPermit(IO $io): IO
    {
        return $this->acquire()->flatMap(function () use ($io) {
            return $io->guarantee($this->release());
        });
    }

    /**
     * Number of permits currently available.
     *
     * @return IO<int>
     */
    public function available(): IO
    {
        return IO::delay(fn() => $this->permits);
    }

    /**
     * Current count: positive = available permits, negative = number of waiters.
     *
     * @return IO<int>
     */
    public function count(): IO
    {
        return IO::delay(fn() => $this->permits - count($this->waiters));
    }
}
