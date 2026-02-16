<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Std;

use Phpurr\CatsEffect\IO;

/**
 * A synchronization primitive that blocks until a counter reaches zero.
 */
final class CountDownLatch
{
    private int $count;

    /** @var array<\Fiber> */
    private array $waiters = [];

    private function __construct(int $count)
    {
        $this->count = max(0, $count);
    }

    /**
     * @return IO<CountDownLatch>
     */
    public static function of(int $count): IO
    {
        return IO::delay(fn() => new self($count));
    }

    /**
     * Decrement the counter. When it reaches zero, all waiters are unblocked.
     *
     * @return IO<null>
     */
    public function release(): IO
    {
        return IO::delay(function () {
            if ($this->count <= 0) {
                return null;
            }

            $this->count--;

            if ($this->count === 0) {
                foreach ($this->waiters as $fiber) {
                    if ($fiber->isSuspended()) {
                        $fiber->resume();
                    }
                }
                $this->waiters = [];
            }

            return null;
        });
    }

    /**
     * Block until the counter reaches zero.
     *
     * @return IO<null>
     */
    public function await(): IO
    {
        return IO::delay(function () {
            if ($this->count <= 0) {
                return null;
            }

            $fiber = \Fiber::getCurrent();
            if ($fiber === null) {
                throw new \LogicException('CountDownLatch::await must be called from within a Fiber');
            }
            $this->waiters[] = $fiber;
            \Fiber::suspend('sleep');
            return null;
        });
    }

    /**
     * Current count value.
     *
     * @return IO<int>
     */
    public function count(): IO
    {
        return IO::delay(fn() => $this->count);
    }
}
