<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\CanceledOutcome;
use Phpurr\CatsEffect\Succeeded;
use Phpurr\CatsEffect\Errored;
use Phpurr\CatsEffect\Instances\IOInstances;
use Phpurr\CatsEffect\Core\MonadCancel;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

final class MonadCancelTest extends TestCase
{
    private IOInstances $inst;
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->inst = new IOInstances();
        $this->runtime = new FiberRuntime();
    }

    public function testImplementsMonadCancel(): void
    {
        $this->assertInstanceOf(MonadCancel::class, $this->inst);
    }

    public function testCanceled(): void
    {
        $io = IO::fix($this->inst->canceled());
        $fiber = $this->runtime->unsafeRunFiber($io);
        $this->runtime->getScheduler()->run();
        $this->assertInstanceOf(CanceledOutcome::class, $fiber->getOutcome());
    }

    public function testOnCancel(): void
    {
        $finalized = false;
        $io = IO::fix($this->inst->onCancel(
            IO::canceled(),
            IO::delay(function () use (&$finalized) { $finalized = true; })
        ));
        $fiber = $this->runtime->unsafeRunFiber($io);
        $this->runtime->getScheduler()->run();
        $this->assertTrue($finalized);
    }

    public function testUncancelable(): void
    {
        $io = IO::fix($this->inst->uncancelable(function ($poll) {
            return IO::pure(42);
        }));
        $this->assertSame(42, $this->runtime->unsafeRunSync($io));
    }

    public function testForceR(): void
    {
        $called = false;
        $io = IO::fix($this->inst->forceR(
            IO::delay(function () use (&$called) { $called = true; }),
            IO::pure(42)
        ));
        $this->assertSame(42, $this->runtime->unsafeRunSync($io));
        $this->assertTrue($called);
    }

    public function testGuaranteeCaseOnSuccess(): void
    {
        $outcomeType = null;
        $io = IO::fix($this->inst->guaranteeCase(
            IO::pure(42),
            function ($outcome) use (&$outcomeType) {
                $outcomeType = get_class($outcome);
                return IO::unit();
            }
        ));
        $this->assertSame(42, $this->runtime->unsafeRunSync($io));
        $this->assertSame(Succeeded::class, $outcomeType);
    }

    public function testGuaranteeCaseOnError(): void
    {
        $outcomeType = null;
        $io = IO::fix($this->inst->guaranteeCase(
            IO::raiseError(new \RuntimeException('boom')),
            function ($outcome) use (&$outcomeType) {
                $outcomeType = get_class($outcome);
                return IO::unit();
            }
        ));
        try {
            $this->runtime->unsafeRunSync($io);
        } catch (\RuntimeException) {
        }
        $this->assertSame(Errored::class, $outcomeType);
    }

    public function testBracket(): void
    {
        $released = false;
        $io = IO::fix($this->inst->bracket(
            IO::pure('resource'),
            fn($r) => IO::pure("used: $r"),
            function ($r) use (&$released) {
                $released = true;
                return IO::unit();
            }
        ));
        $this->assertSame('used: resource', $this->runtime->unsafeRunSync($io));
        $this->assertTrue($released);
    }

    public function testBracketReleasesOnError(): void
    {
        $released = false;
        $io = IO::fix($this->inst->bracket(
            IO::pure('resource'),
            fn($r) => IO::raiseError(new \RuntimeException('fail')),
            function ($r) use (&$released) {
                $released = true;
                return IO::unit();
            }
        ));
        try {
            $this->runtime->unsafeRunSync($io);
        } catch (\RuntimeException) {
        }
        $this->assertTrue($released);
    }
}
