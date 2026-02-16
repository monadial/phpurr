<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Std;

use Phpurr\CatsEffect\IO;

/**
 * Single-assignment promise for use in IO.
 *
 * @template A
 */
final class Deferred
{
    private bool $completed = false;
    /** @var A */
    private mixed $value = null;

    /** @var array<\Fiber> */
    private array $waiters = [];

    private function __construct() {}

    /**
     * @template B
     * @return IO<Deferred<B>>
     */
    public static function create(): IO
    {
        return IO::delay(fn() => new self());
    }

    /**
     * Get the value, blocking (suspending the fiber) until completed.
     * @return IO<A>
     */
    public function get(): IO
    {
        return IO::delay(function () {
            if ($this->completed) {
                return $this->value;
            }
            // Park the current fiber until complete() is called
            $fiber = \Fiber::getCurrent();
            if ($fiber === null) {
                throw new \LogicException('Deferred::get must be called from within a Fiber');
            }
            $this->waiters[] = $fiber;
            \Fiber::suspend('sleep');
            return $this->value;
        });
    }

    /**
     * Complete the deferred with a value. Only the first call succeeds.
     * @param A $a
     * @return IO<bool>
     */
    public function complete(mixed $a): IO
    {
        return IO::delay(function () use ($a) {
            if ($this->completed) {
                return false;
            }
            $this->completed = true;
            $this->value = $a;
            // Wake all waiting fibers
            foreach ($this->waiters as $fiber) {
                if ($fiber->isSuspended()) {
                    $fiber->resume();
                }
            }
            $this->waiters = [];
            return true;
        });
    }

    /**
     * Try to get the value without blocking.
     * @return IO<A|null>
     */
    public function tryGet(): IO
    {
        return IO::delay(fn() => $this->completed ? $this->value : null);
    }
}
