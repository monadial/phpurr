<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Data\Either;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Outcome;
use Phpurr\CatsEffect\Runtime\IORuntime;
use Phpurr\CatsEffect\Runtime\SwooleRuntime;
use Phpurr\CatsEffect\Std\Ref;
use Phpurr\CatsEffect\Std\Deferred;

/**
 * @requires extension swoole
 */
final class SwooleRuntimeTest extends TestCase
{
    private SwooleRuntime $runtime;

    protected function setUp(): void
    {
        $this->runtime = new SwooleRuntime();
    }

    protected function tearDown(): void
    {
        $this->runtime->shutdown();
    }

    public function testImplementsIORuntime(): void
    {
        $this->assertInstanceOf(IORuntime::class, $this->runtime);
    }

    public function testPure(): void
    {
        $this->assertSame(42, $this->runtime->unsafeRunSync(IO::pure(42)));
    }

    public function testDelay(): void
    {
        $this->assertSame(
            'hello',
            $this->runtime->unsafeRunSync(IO::delay(fn() => 'hello'))
        );
    }

    public function testMap(): void
    {
        $io = IO::pure(10)->map(fn($x) => $x * 3);
        $this->assertSame(30, $this->runtime->unsafeRunSync($io));
    }

    public function testFlatMap(): void
    {
        $io = IO::pure(5)->flatMap(fn($x) => IO::pure($x + 7));
        $this->assertSame(12, $this->runtime->unsafeRunSync($io));
    }

    public function testErrorHandling(): void
    {
        $io = IO::raiseError(new \RuntimeException('boom'))
            ->handleErrorWith(fn($e) => IO::pure('recovered: ' . $e->getMessage()));
        $this->assertSame('recovered: boom', $this->runtime->unsafeRunSync($io));
    }

    public function testAttemptSuccess(): void
    {
        $io = IO::pure(42)->attempt();
        $result = $this->runtime->unsafeRunSync($io);
        $this->assertTrue($result->isRight());
    }

    public function testAttemptError(): void
    {
        $io = IO::raiseError(new \RuntimeException('fail'))->attempt();
        $result = $this->runtime->unsafeRunSync($io);
        $this->assertTrue($result->isLeft());
    }

    public function testSleep(): void
    {
        $start = microtime(true);
        $io = IO::sleep(0.05)->map(fn() => 'done');
        $this->assertSame('done', $this->runtime->unsafeRunSync($io));
        $elapsed = microtime(true) - $start;
        $this->assertGreaterThan(0.04, $elapsed);
    }

    public function testCede(): void
    {
        $io = IO::cede()->map(fn() => 'yielded');
        $this->assertSame('yielded', $this->runtime->unsafeRunSync($io));
    }

    public function testBlocking(): void
    {
        $io = IO::blocking(fn() => 99);
        $this->assertSame(99, $this->runtime->unsafeRunSync($io));
    }

    public function testStartAndJoin(): void
    {
        $io = IO::pure(42)->start()->flatMap(function ($fiber) {
            // Poll for completion
            $poll = null;
            $poll = function () use ($fiber, &$poll): IO {
                return IO::delay(fn() => $fiber->getOutcome())
                    ->flatMap(function ($outcome) use (&$poll) {
                        if ($outcome !== null) {
                            return $outcome->match(
                                fn(IO $r) => $r,
                                fn(\Throwable $e) => IO::raiseError($e),
                                fn() => IO::raiseError(new \RuntimeException('canceled')),
                            );
                        }
                        return IO::cede()->flatMap(fn() => ($poll)());
                    });
            };
            return $poll();
        });

        $this->assertSame(42, $this->runtime->unsafeRunSync($io));
    }

    public function testConcurrentFibersWithRef(): void
    {
        $io = Ref::of(0)->flatMap(function ($ref) {
            $inc = function () use ($ref): IO {
                $loop = null;
                $loop = function (int $i) use ($ref, &$loop): IO {
                    if ($i <= 0) return IO::unit();
                    return $ref->update(fn($x) => $x + 1)
                        ->flatMap(fn() => IO::cede())
                        ->flatMap(fn() => ($loop)($i - 1));
                };
                return $loop(50);
            };

            return $inc()->start()->flatMap(function ($f1) use ($inc, $ref) {
                return $inc()->start()->flatMap(function ($f2) use ($f1, $ref) {
                    $waitBoth = null;
                    $waitBoth = function () use ($f1, $f2, &$waitBoth): IO {
                        return IO::delay(fn() => $f1->getOutcome() !== null && $f2->getOutcome() !== null)
                            ->flatMap(fn($done) => $done ? IO::unit() : IO::cede()->flatMap(fn() => ($waitBoth)()));
                    };
                    return $waitBoth()->flatMap(fn() => $ref->get());
                });
            });
        });

        $this->assertSame(100, $this->runtime->unsafeRunSync($io));
    }

    public function testRace(): void
    {
        $fast = IO::pure('fast');
        $slow = IO::sleep(1.0)->map(fn() => 'slow');

        $io = IO::race($fast, $slow);
        $result = $this->runtime->unsafeRunSync($io);
        $value = $result->match(fn($l) => $l, fn($r) => $r);
        $this->assertSame('fast', $value);
    }

    public function testBoth(): void
    {
        $io = IO::both(IO::pure('a'), IO::pure('b'));
        [$a, $b] = $this->runtime->unsafeRunSync($io);
        $this->assertSame('a', $a);
        $this->assertSame('b', $b);
    }

    public function testAsync(): void
    {
        $io = IO::async(function (callable $cb) {
            $cb(Either::right(77));
            return null;
        });
        $this->assertSame(77, $this->runtime->unsafeRunSync($io));
    }

    public function testErrorPropagation(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('swoole error');
        $this->runtime->unsafeRunSync(IO::raiseError(new \RuntimeException('swoole error')));
    }
}
