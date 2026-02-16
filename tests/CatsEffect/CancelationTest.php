<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\CanceledOutcome;
use Phpurr\CatsEffect\Succeeded;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

final class CancelationTest extends TestCase
{
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->runtime = new FiberRuntime();
    }

    public function testCanceledIO(): void
    {
        $fiber = $this->runtime->unsafeRunFiber(IO::canceled());
        $this->runtime->getScheduler()->run();
        $this->assertInstanceOf(CanceledOutcome::class, $fiber->getOutcome());
    }

    public function testCanceledShortCircuits(): void
    {
        $called = false;
        $io = IO::canceled()
            ->flatMap(function () use (&$called) {
                $called = true;
                return IO::pure(42);
            });
        $fiber = $this->runtime->unsafeRunFiber($io);
        $this->runtime->getScheduler()->run();
        $this->assertFalse($called);
        $this->assertInstanceOf(CanceledOutcome::class, $fiber->getOutcome());
    }

    public function testOnCancelRunsFinalizer(): void
    {
        $finalized = false;
        $io = IO::canceled()
            ->onCancel(IO::delay(function () use (&$finalized) {
                $finalized = true;
            }));
        $fiber = $this->runtime->unsafeRunFiber($io);
        $this->runtime->getScheduler()->run();
        $this->assertTrue($finalized);
    }

    public function testOnCancelSkipsFinalizerOnSuccess(): void
    {
        $finalized = false;
        $io = IO::pure(42)
            ->onCancel(IO::delay(function () use (&$finalized) {
                $finalized = true;
            }));
        $result = $this->runtime->unsafeRunSync($io);
        $this->assertSame(42, $result);
        $this->assertFalse($finalized);
    }

    public function testUncancelablePreventsCancel(): void
    {
        $io = IO::uncancelable(function ($poll) {
            return IO::pure(42);
        });
        $result = $this->runtime->unsafeRunSync($io);
        $this->assertSame(42, $result);
    }

    public function testGuaranteeRunsOnSuccess(): void
    {
        $finalized = false;
        $io = IO::pure(42)
            ->guarantee(IO::delay(function () use (&$finalized) {
                $finalized = true;
            }));
        $result = $this->runtime->unsafeRunSync($io);
        $this->assertSame(42, $result);
        $this->assertTrue($finalized);
    }

    public function testGuaranteeRunsOnError(): void
    {
        $finalized = false;
        $io = IO::raiseError(new \RuntimeException('boom'))
            ->guarantee(IO::delay(function () use (&$finalized) {
                $finalized = true;
            }));
        try {
            $this->runtime->unsafeRunSync($io);
        } catch (\RuntimeException) {
        }
        $this->assertTrue($finalized);
    }
}
