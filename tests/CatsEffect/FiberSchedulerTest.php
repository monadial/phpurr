<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\Runtime\FiberScheduler;

final class FiberSchedulerTest extends TestCase
{
    public function testCanCreate(): void
    {
        $scheduler = new FiberScheduler();
        $this->assertInstanceOf(FiberScheduler::class, $scheduler);
    }

    public function testIsEmptyInitially(): void
    {
        $scheduler = new FiberScheduler();
        $this->assertTrue($scheduler->isEmpty());
    }

    public function testEnqueueRunnable(): void
    {
        $scheduler = new FiberScheduler();
        $executed = false;
        $scheduler->enqueue(function () use (&$executed) {
            $executed = true;
        });
        $this->assertFalse($scheduler->isEmpty());
    }

    public function testTickExecutesOneRunnable(): void
    {
        $scheduler = new FiberScheduler();
        $executed = false;
        $scheduler->enqueue(function () use (&$executed) {
            $executed = true;
        });
        $scheduler->tick();
        $this->assertTrue($executed);
    }

    public function testRunExecutesAll(): void
    {
        $scheduler = new FiberScheduler();
        $results = [];
        $scheduler->enqueue(function () use (&$results) {
            $results[] = 'a';
        });
        $scheduler->enqueue(function () use (&$results) {
            $results[] = 'b';
        });
        $scheduler->run();
        $this->assertSame(['a', 'b'], $results);
    }

    public function testSleepUntilParksAndWakes(): void
    {
        $scheduler = new FiberScheduler();
        $woke = false;
        $scheduler->enqueue(function () use ($scheduler, &$woke) {
            $scheduler->sleepCurrentFor(0.0); // Sleep for 0 seconds
            $woke = true;
        });
        $scheduler->run();
        $this->assertTrue($woke);
    }
}
