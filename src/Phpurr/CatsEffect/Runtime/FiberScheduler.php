<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Runtime;

/**
 * Cooperative round-robin scheduler managing PHP Fibers.
 */
final class FiberScheduler
{
    /** @var \SplQueue<\Fiber> */
    private \SplQueue $ready;

    /** @var array<int, array{fiber: \Fiber, wakeTime: float}> */
    private array $sleeping = [];

    private int $sleepId = 0;

    public function __construct()
    {
        $this->ready = new \SplQueue();
    }

    /**
     * Enqueue a callable to be run as a Fiber.
     */
    public function enqueue(callable $task): \Fiber
    {
        $fiber = new \Fiber($task);
        $this->ready->enqueue($fiber);
        return $fiber;
    }

    /**
     * Enqueue an existing Fiber.
     */
    public function enqueueFiber(\Fiber $fiber): void
    {
        $this->ready->enqueue($fiber);
    }

    /**
     * Execute one ready fiber step.
     * @return bool True if work was done.
     */
    public function tick(): bool
    {
        $this->wakeSleepers();

        if ($this->ready->isEmpty()) {
            return false;
        }

        $fiber = $this->ready->dequeue();

        $suspendValue = null;
        if (!$fiber->isStarted()) {
            $suspendValue = $fiber->start();
        } elseif ($fiber->isSuspended()) {
            $suspendValue = $fiber->resume();
        }

        // Re-enqueue if fiber is still running and wasn't parked by sleep
        if ($fiber->isSuspended() && $suspendValue !== 'sleep') {
            $this->ready->enqueue($fiber);
        }

        return true;
    }

    /**
     * Run until all fibers complete (ready queue and sleeping are empty).
     */
    public function run(): void
    {
        while (!$this->isEmpty()) {
            if (!$this->ready->isEmpty()) {
                $this->tick();
            } elseif (!empty($this->sleeping)) {
                // Busy-wait for sleepers
                $this->wakeSleepers();
                if ($this->ready->isEmpty()) {
                    usleep(1000); // 1ms
                }
            }
        }
    }

    /**
     * Park the current fiber (must be called from within a fiber) for a duration.
     */
    public function sleepCurrentFor(float $seconds): void
    {
        $fiber = \Fiber::getCurrent();
        if ($fiber === null) {
            throw new \LogicException('sleepCurrentFor must be called from within a Fiber');
        }

        $id = $this->sleepId++;
        $this->sleeping[$id] = [
            'fiber' => $fiber,
            'wakeTime' => microtime(true) + $seconds,
        ];
        \Fiber::suspend('sleep');
    }

    public function isEmpty(): bool
    {
        return $this->ready->isEmpty() && empty($this->sleeping);
    }

    private function wakeSleepers(): void
    {
        $now = microtime(true);
        foreach ($this->sleeping as $id => $entry) {
            if ($now >= $entry['wakeTime']) {
                $this->ready->enqueue($entry['fiber']);
                unset($this->sleeping[$id]);
            }
        }
    }
}
