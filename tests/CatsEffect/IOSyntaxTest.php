<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

use function Phpurr\CatsEffect\Syntax\io_map;
use function Phpurr\CatsEffect\Syntax\io_flatMap;
use function Phpurr\CatsEffect\Syntax\io_attempt;
use function Phpurr\CatsEffect\Syntax\io_handleErrorWith;
use function Phpurr\CatsEffect\Syntax\io_start;
use function Phpurr\CatsEffect\Syntax\io_onCancel;
use function Phpurr\CatsEffect\Syntax\io_guarantee;
use function Phpurr\CatsEffect\Syntax\io_as;
use function Phpurr\CatsEffect\Syntax\io_void;

final class IOSyntaxTest extends TestCase
{
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->runtime = new FiberRuntime();
    }

    public function testIoMap(): void
    {
        $io = IO::pure(21) |> io_map(fn(int $x) => $x * 2);
        $this->assertSame(42, $this->runtime->unsafeRunSync($io));
    }

    public function testIoMapChained(): void
    {
        $io = IO::pure(10)
            |> io_map(fn(int $x) => $x + 5)
            |> io_map(fn(int $x) => $x * 2);
        $this->assertSame(30, $this->runtime->unsafeRunSync($io));
    }

    public function testIoFlatMap(): void
    {
        $io = IO::pure(21)
            |> io_flatMap(fn(int $x) => IO::pure($x * 2));
        $this->assertSame(42, $this->runtime->unsafeRunSync($io));
    }

    public function testIoFlatMapChained(): void
    {
        $io = IO::pure(1)
            |> io_flatMap(fn(int $x) => IO::pure($x + 1))
            |> io_flatMap(fn(int $x) => IO::pure($x * 10));
        $this->assertSame(20, $this->runtime->unsafeRunSync($io));
    }

    public function testIoAttemptSuccess(): void
    {
        $io = IO::pure(42) |> io_attempt();
        $result = $this->runtime->unsafeRunSync($io);
        $this->assertTrue($result->isRight());
        $this->assertSame(42, $result->match(fn($e) => null, fn($v) => $v));
    }

    public function testIoAttemptError(): void
    {
        $io = IO::raiseError(new \RuntimeException('boom')) |> io_attempt();
        $result = $this->runtime->unsafeRunSync($io);
        $this->assertTrue($result->isLeft());
    }

    public function testIoHandleErrorWith(): void
    {
        $io = IO::raiseError(new \RuntimeException('fail'))
            |> io_handleErrorWith(fn(\Throwable $e) => IO::pure('recovered: ' . $e->getMessage()));
        $this->assertSame('recovered: fail', $this->runtime->unsafeRunSync($io));
    }

    public function testIoHandleErrorWithNoOp(): void
    {
        $io = IO::pure(42)
            |> io_handleErrorWith(fn(\Throwable $e) => IO::pure(0));
        $this->assertSame(42, $this->runtime->unsafeRunSync($io));
    }

    public function testIoStart(): void
    {
        $io = IO::pure(42) |> io_start();
        $fiber = $this->runtime->unsafeRunSync($io);
        $this->assertNotNull($fiber);
    }

    public function testIoGuarantee(): void
    {
        $log = new \ArrayObject();
        $io = IO::pure(42)
            |> io_guarantee(IO::delay(function () use ($log) {
                $log[] = 'finalized';
                return null;
            }));
        $result = $this->runtime->unsafeRunSync($io);
        $this->assertSame(42, $result);
        $this->assertContains('finalized', $log->getArrayCopy());
    }

    public function testIoOnCancel(): void
    {
        $finalized = false;
        $io = IO::canceled()
            |> io_onCancel(IO::delay(function () use (&$finalized) {
                $finalized = true;
                return null;
            }));
        $fiber = $this->runtime->unsafeRunFiber($io);
        $this->runtime->getScheduler()->run();
        $this->assertTrue($finalized);
    }

    public function testIoAs(): void
    {
        $io = IO::pure(42) |> io_as('hello');
        $this->assertSame('hello', $this->runtime->unsafeRunSync($io));
    }

    public function testIoVoid(): void
    {
        $io = IO::pure(42) |> io_void();
        $this->assertNull($this->runtime->unsafeRunSync($io));
    }

    public function testComplexPipeline(): void
    {
        $io = IO::pure(5)
            |> io_map(fn(int $x) => $x * 3)
            |> io_flatMap(fn(int $x) => $x > 10
                ? IO::pure($x)
                : IO::raiseError(new \RuntimeException('too small')))
            |> io_handleErrorWith(fn(\Throwable $e) => IO::pure(-1))
            |> io_map(fn(int $x) => "result: $x");

        $this->assertSame('result: 15', $this->runtime->unsafeRunSync($io));
    }

    public function testPipelineWithAttempt(): void
    {
        $io = IO::raiseError(new \RuntimeException('err'))
            |> io_attempt()
            |> io_map(fn($either) => $either->match(
                fn(\Throwable $e) => 'error: ' . $e->getMessage(),
                fn($v) => "ok: $v",
            ));

        $this->assertSame('error: err', $this->runtime->unsafeRunSync($io));
    }
}
