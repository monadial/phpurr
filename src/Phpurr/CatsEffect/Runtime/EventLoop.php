<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Runtime;

/**
 * Interface for event-loop based execution contexts.
 */
interface EventLoop
{
    /**
     * Execute a task on the event loop.
     */
    public function execute(callable $task): void;

    /**
     * Schedule a task to run after a delay.
     * @param float $delay Delay in seconds
     * @return mixed A handle that can be used to cancel the scheduled task
     */
    public function schedule(float $delay, callable $task): mixed;

    /**
     * Cancel a scheduled task.
     */
    public function cancel(mixed $handle): void;

    /**
     * Run the event loop until empty.
     */
    public function run(): void;

    /**
     * Shut down the event loop.
     */
    public function shutdown(): void;
}
