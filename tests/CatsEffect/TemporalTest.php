<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Core\GenSpawn;
use Phpurr\CatsEffect\Core\GenConcurrent;
use Phpurr\CatsEffect\Core\GenTemporal;
use Phpurr\CatsEffect\Instances\IOInstances;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

final class TemporalTest extends TestCase
{
    private IOInstances $inst;
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->inst = new IOInstances();
        $this->runtime = new FiberRuntime();
    }

    public function testImplementsGenSpawn(): void
    {
        $this->assertInstanceOf(GenSpawn::class, $this->inst);
    }

    public function testImplementsGenConcurrent(): void
    {
        $this->assertInstanceOf(GenConcurrent::class, $this->inst);
    }

    public function testImplementsGenTemporal(): void
    {
        $this->assertInstanceOf(GenTemporal::class, $this->inst);
    }

    public function testSleepCompletesAfterDuration(): void
    {
        $io = IO::sleep(0.01)->map(fn() => 'done');
        $this->assertSame('done', $this->runtime->unsafeRunSync($io));
    }

    public function testSleepIsLazy(): void
    {
        $start = microtime(true);
        $io = IO::sleep(0.01);
        $elapsed = microtime(true) - $start;
        // Construction should be instant
        $this->assertLessThan(0.005, $elapsed);
        $this->runtime->unsafeRunSync($io);
    }

    public function testSleepZero(): void
    {
        $io = IO::sleep(0.0)->map(fn() => 42);
        $this->assertSame(42, $this->runtime->unsafeRunSync($io));
    }

    public function testSleepThenFlatMap(): void
    {
        $io = IO::sleep(0.01)->flatMap(fn() => IO::pure('after sleep'));
        $this->assertSame('after sleep', $this->runtime->unsafeRunSync($io));
    }

    public function testTimeoutToSucceeds(): void
    {
        $fast = IO::pure('fast');
        $fallback = IO::pure('fallback');
        $io = IO::fix($this->inst->timeoutTo($fast, 1.0, $fallback));
        $this->assertSame('fast', $this->runtime->unsafeRunSync($io));
    }

    public function testTimeoutToFallback(): void
    {
        $slow = IO::never();
        $fallback = IO::pure('fallback');
        $io = IO::fix($this->inst->timeoutTo($slow, 0.01, $fallback));
        $this->assertSame('fallback', $this->runtime->unsafeRunSync($io));
    }

    public function testGenSpawnStart(): void
    {
        $io = IO::fix($this->inst->start(IO::pure(42)));
        $fiber = $this->runtime->unsafeRunSync($io);
        $outcome = $fiber->joinSync($this->runtime);
        $this->assertSame(42, $outcome->match(
            fn(IO $r) => $r->unsafeRunSync(),
            fn(\Throwable $e) => throw $e,
            fn() => null,
        ));
    }

    public function testGenSpawnNever(): void
    {
        $this->expectException(\LogicException::class);
        IO::fix($this->inst->never())->unsafeRunSync();
    }

    public function testGenSpawnCede(): void
    {
        $io = IO::fix($this->inst->cede())->map(fn() => 'yielded');
        $this->assertSame('yielded', $this->runtime->unsafeRunSync($io));
    }

    public function testGenConcurrentRef(): void
    {
        $io = IO::fix($this->inst->ref(42))->flatMap(fn($ref) => $ref->get());
        $this->assertSame(42, $this->runtime->unsafeRunSync($io));
    }

    public function testGenConcurrentDeferred(): void
    {
        $io = IO::fix($this->inst->deferred())->flatMap(function ($d) {
            return $d->complete(99)->flatMap(fn() => $d->get());
        });
        $this->assertSame(99, $this->runtime->unsafeRunSync($io));
    }

    public function testInstanceSleep(): void
    {
        $io = IO::fix($this->inst->sleep(0.01))->map(fn() => 'slept');
        $this->assertSame('slept', $this->runtime->unsafeRunSync($io));
    }
}
