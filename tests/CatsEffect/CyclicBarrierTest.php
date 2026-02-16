<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Std\CyclicBarrier;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

final class CyclicBarrierTest extends TestCase
{
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->runtime = new FiberRuntime();
    }

    public function testBarrierUnblocksWhenAllArrive(): void
    {
        $log = new \ArrayObject();

        $io = CyclicBarrier::of(3)->flatMap(function (CyclicBarrier $barrier) use ($log) {
            $worker = function (string $name) use ($barrier, $log): IO {
                return IO::delay(function () use ($name, $log) {
                    $log[] = "$name:before";
                    return null;
                })
                ->flatMap(fn() => $barrier->await())
                ->flatMap(function () use ($name, $log) {
                    return IO::delay(function () use ($name, $log) {
                        $log[] = "$name:after";
                        return null;
                    });
                });
            };

            return $worker('A')->start()->flatMap(function ($fA) use ($worker, $barrier, $log) {
                return $worker('B')->start()->flatMap(function ($fB) use ($fA, $worker) {
                    return $worker('C')->start()->flatMap(function ($fC) use ($fA, $fB) {
                        // Wait for all three
                        $wait = null;
                        $wait = function () use ($fA, $fB, $fC, &$wait): IO {
                            return IO::delay(fn() =>
                                $fA->getOutcome() !== null &&
                                $fB->getOutcome() !== null &&
                                $fC->getOutcome() !== null
                            )->flatMap(fn($done) => $done ? IO::unit() : IO::cede()->flatMap(fn() => ($wait)()));
                        };
                        return $wait();
                    });
                });
            });
        });

        $this->runtime->unsafeRunSync($io);
        $entries = $log->getArrayCopy();

        // All "before" entries should appear before any "after" entry
        $befores = array_filter($entries, fn($e) => str_contains($e, ':before'));
        $afters = array_filter($entries, fn($e) => str_contains($e, ':after'));
        $this->assertCount(3, $befores);
        $this->assertCount(3, $afters);

        $lastBefore = max(array_keys($befores));
        $firstAfter = min(array_keys($afters));
        $this->assertLessThan($firstAfter, $lastBefore);
    }

    public function testBarrierIsCyclic(): void
    {
        // After the barrier trips, it resets and can be used again
        $io = CyclicBarrier::of(2)->flatMap(function (CyclicBarrier $barrier) {
            $counter = new \ArrayObject([0]);

            $worker = function () use ($barrier, $counter): IO {
                // Phase 1
                return $barrier->await()
                    ->flatMap(function () use ($counter) {
                        $counter[0]++;
                        return IO::unit();
                    })
                    // Phase 2
                    ->flatMap(fn() => $barrier->await())
                    ->flatMap(function () use ($counter) {
                        $counter[0]++;
                        return IO::unit();
                    });
            };

            return $worker()->start()->flatMap(function ($f1) use ($worker, $counter) {
                return $worker()->start()->flatMap(function ($f2) use ($f1, $counter) {
                    $wait = null;
                    $wait = function () use ($f1, $f2, &$wait): IO {
                        return IO::delay(fn() => $f1->getOutcome() !== null && $f2->getOutcome() !== null)
                            ->flatMap(fn($done) => $done ? IO::unit() : IO::cede()->flatMap(fn() => ($wait)()));
                    };
                    return $wait()->map(fn() => $counter[0]);
                });
            });
        });

        // 2 workers x 2 phases = 4 increments
        $this->assertSame(4, $this->runtime->unsafeRunSync($io));
    }

    public function testBarrierOfOne(): void
    {
        $io = CyclicBarrier::of(1)->flatMap(fn(CyclicBarrier $b) => $b->await()->map(fn() => 'pass'));
        $this->assertSame('pass', $this->runtime->unsafeRunSync($io));
    }

    public function testAwaitingCount(): void
    {
        $io = CyclicBarrier::of(3)->flatMap(function (CyclicBarrier $b) {
            return $b->awaiting();
        });
        $this->assertSame(0, $this->runtime->unsafeRunSync($io));
    }
}
