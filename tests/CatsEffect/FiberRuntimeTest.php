<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\IOFiber;
use Phpurr\CatsEffect\Succeeded;
use Phpurr\CatsEffect\Errored;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

final class FiberRuntimeTest extends TestCase
{
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->runtime = new FiberRuntime();
    }

    public function testRunSyncPure(): void
    {
        $this->assertSame(42, $this->runtime->unsafeRunSync(IO::pure(42)));
    }

    public function testRunSyncDelay(): void
    {
        $this->assertSame(42, $this->runtime->unsafeRunSync(IO::delay(fn() => 42)));
    }

    public function testRunSyncFlatMap(): void
    {
        $io = IO::pure(21)->flatMap(fn($x) => IO::pure($x * 2));
        $this->assertSame(42, $this->runtime->unsafeRunSync($io));
    }

    public function testRunSyncError(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->runtime->unsafeRunSync(IO::raiseError(new \RuntimeException('boom')));
    }

    public function testRunSyncAttempt(): void
    {
        $result = $this->runtime->unsafeRunSync(
            IO::raiseError(new \RuntimeException('fail'))->attempt()
        );
        $this->assertInstanceOf(\Phpurr\Cats\Data\Left::class, $result);
    }

    public function testRunSyncHandleErrorWith(): void
    {
        $io = IO::raiseError(new \RuntimeException('fail'))
            ->handleErrorWith(fn($e) => IO::pure('recovered'));
        $this->assertSame('recovered', $this->runtime->unsafeRunSync($io));
    }

    public function testRunFiber(): void
    {
        $fiber = $this->runtime->unsafeRunFiber(IO::pure(42));
        $this->assertInstanceOf(IOFiber::class, $fiber);
        $outcome = $fiber->joinSync($this->runtime);
        $this->assertInstanceOf(Succeeded::class, $outcome);
        $this->assertSame(42, $outcome->value->unsafeRunSync());
    }

    public function testRunFiberError(): void
    {
        $fiber = $this->runtime->unsafeRunFiber(IO::raiseError(new \RuntimeException('boom')));
        $outcome = $fiber->joinSync($this->runtime);
        $this->assertInstanceOf(Errored::class, $outcome);
        $this->assertSame('boom', $outcome->error->getMessage());
    }

    public function testStackSafety(): void
    {
        $io = IO::pure(0);
        for ($i = 0; $i < 10000; $i++) {
            $io = $io->flatMap(fn(int $x) => IO::pure($x + 1));
        }
        $this->assertSame(10000, $this->runtime->unsafeRunSync($io));
    }
}
