<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Std\Semaphore;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

final class SemaphoreTest extends TestCase
{
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->runtime = new FiberRuntime();
    }

    public function testAcquireAndRelease(): void
    {
        $io = Semaphore::of(1)->flatMap(function (Semaphore $sem) {
            return $sem->acquire()
                ->flatMap(fn() => $sem->available())
                ->flatMap(function ($avail) use ($sem) {
                    return $sem->release()->map(fn() => $avail);
                });
        });

        $this->assertSame(0, $this->runtime->unsafeRunSync($io));
    }

    public function testAvailableReturnsInitialCount(): void
    {
        $io = Semaphore::of(3)->flatMap(fn(Semaphore $sem) => $sem->available());
        $this->assertSame(3, $this->runtime->unsafeRunSync($io));
    }

    public function testAcquireDecrementsAvailable(): void
    {
        $io = Semaphore::of(3)->flatMap(function (Semaphore $sem) {
            return $sem->acquire()
                ->flatMap(fn() => $sem->acquire())
                ->flatMap(fn() => $sem->available());
        });

        $this->assertSame(1, $this->runtime->unsafeRunSync($io));
    }

    public function testReleaseIncrementsAvailable(): void
    {
        $io = Semaphore::of(1)->flatMap(function (Semaphore $sem) {
            return $sem->acquire()
                ->flatMap(fn() => $sem->release())
                ->flatMap(fn() => $sem->available());
        });

        $this->assertSame(1, $this->runtime->unsafeRunSync($io));
    }

    public function testAcquireBlocksWhenNoPermits(): void
    {
        // One permit. Fiber 1 acquires, Fiber 2 blocks, Fiber 1 releases, Fiber 2 proceeds.
        $log = new \ArrayObject();

        $io = Semaphore::of(1)->flatMap(function (Semaphore $sem) use ($log) {
            $fiber1 = $sem->acquire()
                ->flatMap(function () use ($log) {
                    $log[] = 'f1:acquired';
                    return IO::cede();
                })
                ->flatMap(function () use ($log) {
                    $log[] = 'f1:working';
                    return IO::cede();
                })
                ->flatMap(function () use ($sem, $log) {
                    $log[] = 'f1:releasing';
                    return $sem->release();
                });

            $fiber2 = $sem->acquire()
                ->flatMap(function () use ($log) {
                    $log[] = 'f2:acquired';
                    return IO::unit();
                })
                ->flatMap(function () use ($sem, $log) {
                    return $sem->release();
                });

            return $fiber1->start()->flatMap(function ($f1) use ($fiber2) {
                return $fiber2->start()->flatMap(function ($f2) use ($f1) {
                    // Wait for both
                    $wait = null;
                    $wait = function () use ($f1, $f2, &$wait): IO {
                        return IO::delay(fn() => $f1->getOutcome() !== null && $f2->getOutcome() !== null)
                            ->flatMap(function ($done) use (&$wait) {
                                return $done ? IO::unit() : IO::cede()->flatMap(fn() => ($wait)());
                            });
                    };
                    return $wait();
                });
            });
        });

        $this->runtime->unsafeRunSync($io);

        $entries = $log->getArrayCopy();
        // f2 should acquire AFTER f1 releases
        $f1Release = array_search('f1:releasing', $entries);
        $f2Acquire = array_search('f2:acquired', $entries);
        $this->assertGreaterThan($f1Release, $f2Acquire);
    }

    public function testWithPermit(): void
    {
        $log = new \ArrayObject();

        $io = Semaphore::of(1)->flatMap(function (Semaphore $sem) use ($log) {
            return $sem->withPermit(IO::delay(function () use ($log) {
                $log[] = 'inside';
                return 42;
            }))->flatMap(function ($result) use ($sem, $log) {
                return $sem->available()->map(function ($avail) use ($result, $log) {
                    $log[] = "after:avail=$avail";
                    return $result;
                });
            });
        });

        $result = $this->runtime->unsafeRunSync($io);
        $this->assertSame(42, $result);
        $this->assertContains('inside', $log->getArrayCopy());
        $this->assertContains('after:avail=1', $log->getArrayCopy());
    }

    public function testWithPermitReleasesOnError(): void
    {
        $io = Semaphore::of(1)->flatMap(function (Semaphore $sem) {
            return $sem->withPermit(
                IO::raiseError(new \RuntimeException('boom'))
            )->attempt()->flatMap(fn() => $sem->available());
        });

        $this->assertSame(1, $this->runtime->unsafeRunSync($io));
    }

    public function testCountShowsWaiters(): void
    {
        $io = Semaphore::of(0)->flatMap(function (Semaphore $sem) {
            return $sem->count();
        });

        $this->assertSame(0, $this->runtime->unsafeRunSync($io));
    }
}
