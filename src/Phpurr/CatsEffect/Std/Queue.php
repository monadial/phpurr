<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Std;

use Phpurr\CatsEffect\IO;

/**
 * Concurrent FIFO queue with optional bounding.
 */
final class Queue
{
    /** @var \SplQueue<mixed> */
    private \SplQueue $buffer;

    /** @var array<\Fiber> Fibers waiting to take */
    private array $takers = [];

    /** @var array<array{fiber: \Fiber, value: mixed}> Fibers waiting to offer */
    private array $offerers = [];

    private function __construct(
        private readonly ?int $capacity,
    ) {
        $this->buffer = new \SplQueue();
    }

    /**
     * Create an unbounded queue.
     *
     * @return IO<Queue>
     */
    public static function unbounded(): IO
    {
        return IO::delay(fn() => new self(null));
    }

    /**
     * Create a bounded queue with the given capacity.
     *
     * @return IO<Queue>
     */
    public static function bounded(int $capacity): IO
    {
        return IO::delay(fn() => new self($capacity));
    }

    /**
     * Enqueue a value. Blocks if bounded and full.
     *
     * @return IO<null>
     */
    public function offer(mixed $a): IO
    {
        return IO::delay(function () use ($a) {
            // If there's a waiting taker, hand off directly
            if (!empty($this->takers)) {
                $fiber = array_shift($this->takers);
                // Store the value for the taker to pick up
                $this->buffer->enqueue($a);
                if ($fiber->isSuspended()) {
                    $fiber->resume();
                }
                return null;
            }

            // If bounded and full, block
            if ($this->capacity !== null && $this->buffer->count() >= $this->capacity) {
                $fiber = \Fiber::getCurrent();
                if ($fiber === null) {
                    throw new \LogicException('Queue::offer must be called from within a Fiber when blocking');
                }
                $this->offerers[] = ['fiber' => $fiber, 'value' => $a];
                \Fiber::suspend('sleep');
                return null;
            }

            $this->buffer->enqueue($a);
            return null;
        });
    }

    /**
     * Dequeue a value. Blocks if empty.
     *
     * @return IO<mixed>
     */
    public function take(): IO
    {
        return IO::delay(function () {
            if (!$this->buffer->isEmpty()) {
                $value = $this->buffer->dequeue();
                // If there are blocked offerers, let one through
                $this->wakeOfferer();
                return $value;
            }

            // Block until a value is available
            $fiber = \Fiber::getCurrent();
            if ($fiber === null) {
                throw new \LogicException('Queue::take must be called from within a Fiber when blocking');
            }
            $this->takers[] = $fiber;
            \Fiber::suspend('sleep');

            // When we resume, a value was enqueued for us
            $value = $this->buffer->dequeue();
            $this->wakeOfferer();
            return $value;
        });
    }

    /**
     * Try to enqueue without blocking.
     *
     * @return IO<bool> True if successful
     */
    public function tryOffer(mixed $a): IO
    {
        return IO::delay(function () use ($a) {
            if ($this->capacity !== null && $this->buffer->count() >= $this->capacity) {
                return false;
            }

            if (!empty($this->takers)) {
                $fiber = array_shift($this->takers);
                $this->buffer->enqueue($a);
                if ($fiber->isSuspended()) {
                    $fiber->resume();
                }
                return true;
            }

            $this->buffer->enqueue($a);
            return true;
        });
    }

    /**
     * Try to dequeue without blocking.
     *
     * @return IO<mixed|null> The value, or null if empty
     */
    public function tryTake(): IO
    {
        return IO::delay(function () {
            if ($this->buffer->isEmpty()) {
                return null;
            }
            $value = $this->buffer->dequeue();
            $this->wakeOfferer();
            return $value;
        });
    }

    /**
     * Number of items currently in the queue.
     *
     * @return IO<int>
     */
    public function size(): IO
    {
        return IO::delay(fn() => $this->buffer->count());
    }

    /**
     * Wake a blocked offerer and enqueue its value.
     */
    private function wakeOfferer(): void
    {
        if (!empty($this->offerers)) {
            $entry = array_shift($this->offerers);
            $this->buffer->enqueue($entry['value']);
            if ($entry['fiber']->isSuspended()) {
                $entry['fiber']->resume();
            }
        }
    }
}
