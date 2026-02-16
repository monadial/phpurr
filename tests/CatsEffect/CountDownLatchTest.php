<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Std\CountDownLatch;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

final class CountDownLatchTest extends TestCase
{
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->runtime = new FiberRuntime();
    }

    public function testAwaitBlocksUntilZero(): void
    {
        $log = new \ArrayObject();

        $io = CountDownLatch::of(2)->flatMap(function (CountDownLatch $latch) use ($log) {
            // Fiber that releases twice after ceding
            $releaser = IO::cede()
                ->flatMap(function () use ($latch, $log) {
                    $log[] = 'release:1';
                    return $latch->release();
                })
                ->flatMap(fn() => IO::cede())
                ->flatMap(function () use ($latch, $log) {
                    $log[] = 'release:2';
                    return $latch->release();
                });

            // Main fiber awaits
            $waiter = $latch->await()->map(function () use ($log) {
                $log[] = 'unblocked';
                return 'done';
            });

            return $releaser->start()->flatMap(function () use ($waiter) {
                return $waiter;
            });
        });

        $this->assertSame('done', $this->runtime->unsafeRunSync($io));
        $entries = $log->getArrayCopy();
        $unblocked = array_search('unblocked', $entries);
        $release2 = array_search('release:2', $entries);
        $this->assertGreaterThan($release2, $unblocked);
    }

    public function testAwaitReturnsImmediatelyAtZero(): void
    {
        $io = CountDownLatch::of(0)->flatMap(fn(CountDownLatch $l) => $l->await()->map(fn() => 'instant'));
        $this->assertSame('instant', $this->runtime->unsafeRunSync($io));
    }

    public function testReleaseBelowZeroIsNoop(): void
    {
        $io = CountDownLatch::of(1)->flatMap(function (CountDownLatch $l) {
            return $l->release()
                ->flatMap(fn() => $l->release()) // extra release — should be no-op
                ->flatMap(fn() => $l->await())
                ->map(fn() => 'ok');
        });
        $this->assertSame('ok', $this->runtime->unsafeRunSync($io));
    }

    public function testMultipleWaiters(): void
    {
        $io = CountDownLatch::of(1)->flatMap(function (CountDownLatch $latch) {
            $waiter1 = $latch->await()->map(fn() => 'w1');
            $waiter2 = $latch->await()->map(fn() => 'w2');

            return $waiter1->start()->flatMap(function ($f1) use ($waiter2, $latch) {
                return $waiter2->start()->flatMap(function ($f2) use ($f1, $latch) {
                    return IO::cede()
                        ->flatMap(fn() => $latch->release())
                        ->flatMap(function () use ($f1, $f2) {
                            // Wait for both
                            $wait = null;
                            $wait = function () use ($f1, $f2, &$wait): IO {
                                return IO::delay(fn() => $f1->getOutcome() !== null && $f2->getOutcome() !== null)
                                    ->flatMap(fn($done) => $done ? IO::unit() : IO::cede()->flatMap(fn() => ($wait)()));
                            };
                            return $wait()->flatMap(function () use ($f1, $f2) {
                                $r1 = $f1->getOutcome()->match(fn(IO $r) => $r->unsafeRunSync(), fn($e) => throw $e, fn() => null);
                                $r2 = $f2->getOutcome()->match(fn(IO $r) => $r->unsafeRunSync(), fn($e) => throw $e, fn() => null);
                                return IO::pure([$r1, $r2]);
                            });
                        });
                });
            });
        });

        $result = $this->runtime->unsafeRunSync($io);
        $this->assertSame(['w1', 'w2'], $result);
    }

    public function testCount(): void
    {
        $io = CountDownLatch::of(3)->flatMap(function (CountDownLatch $l) {
            return $l->release()->flatMap(fn() => $l->count());
        });
        $this->assertSame(2, $this->runtime->unsafeRunSync($io));
    }
}
