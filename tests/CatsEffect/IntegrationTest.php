<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Resource;
use Phpurr\CatsEffect\Runtime\FiberRuntime;
use Phpurr\CatsEffect\Std\CountDownLatch;
use Phpurr\CatsEffect\Std\Deferred;
use Phpurr\CatsEffect\Std\Queue;
use Phpurr\CatsEffect\Std\Ref;
use Phpurr\CatsEffect\Std\Semaphore;
use Phpurr\CatsEffect\Std\Supervisor;

/**
 * Integration tests combining multiple cats-effect primitives
 * in real-world patterns.
 */
final class IntegrationTest extends TestCase
{
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->runtime = new FiberRuntime();
    }

    public function testProducerConsumerPattern(): void
    {
        $io = Queue::unbounded()->flatMap(function (Queue $queue) {
            // Producer: enqueue 1, 2, 3
            $producer = $queue->offer(1)
                ->flatMap(fn() => $queue->offer(2))
                ->flatMap(fn() => $queue->offer(3));

            return $producer->start()->flatMap(function ($producerFiber) use ($queue) {
                // Wait for producer to finish
                $waitProducer = null;
                $waitProducer = function () use ($producerFiber, &$waitProducer): IO {
                    return IO::delay(fn() => $producerFiber->getOutcome())
                        ->flatMap(fn($o) => $o !== null ? IO::unit() : IO::cede()->flatMap(fn() => ($waitProducer)()));
                };

                // Consumer: take first two and sum
                return $waitProducer()->flatMap(fn() =>
                    $queue->take()->flatMap(fn($a) =>
                        $queue->take()->map(fn($b) => $a + $b)
                    )
                );
            });
        });

        $this->assertSame(3, $this->runtime->unsafeRunSync($io));
    }

    public function testResourceWithConcurrentWorkers(): void
    {
        $log = new \ArrayObject();

        $io = Ref::of(0)->flatMap(function (Ref $counter) use ($log) {
            $pool = Resource::make(
                IO::delay(function () use ($log) {
                    $log[] = 'pool-open';
                    return 'connection-pool';
                }),
                function ($pool) use ($log) {
                    return IO::delay(function () use ($log) {
                        $log[] = 'pool-closed';
                    });
                },
            );

            return $pool->use(function ($pool) use ($counter, $log) {
                // Spawn two workers that each increment the counter 10 times
                $worker = function (string $name) use ($counter, $log): IO {
                    $loop = null;
                    $loop = function (int $i) use ($counter, $name, $log, &$loop): IO {
                        if ($i <= 0) {
                            return IO::delay(function () use ($name, $log) {
                                $log[] = "$name-done";
                                return null;
                            });
                        }
                        return $counter->update(fn($x) => $x + 1)
                            ->flatMap(fn() => IO::cede())
                            ->flatMap(fn() => ($loop)($i - 1));
                    };
                    return $loop(10);
                };

                return $worker('A')->start()->flatMap(function ($fA) use ($worker, $counter) {
                    return $worker('B')->start()->flatMap(function ($fB) use ($fA, $counter) {
                        // Wait for both workers
                        $wait = null;
                        $wait = function () use ($fA, $fB, &$wait): IO {
                            return IO::delay(fn() => $fA->getOutcome() !== null && $fB->getOutcome() !== null)
                                ->flatMap(fn($done) => $done ? IO::unit() : IO::cede()->flatMap(fn() => ($wait)()));
                        };
                        return $wait()->flatMap(fn() => $counter->get());
                    });
                });
            });
        });

        $result = $this->runtime->unsafeRunSync($io);
        $this->assertSame(20, $result);
        $entries = $log->getArrayCopy();
        $this->assertSame('pool-open', $entries[0]);
        $this->assertSame('pool-closed', end($entries));
        $this->assertContains('A-done', $entries);
        $this->assertContains('B-done', $entries);
    }

    public function testDeferredHandoff(): void
    {
        // Producer signals consumer via Deferred
        $io = Deferred::create()->flatMap(function (Deferred $deferred) {
            // Consumer waits for value
            $consumer = $deferred->get()->map(fn($v) => "received:$v");

            // Producer sends value after a cede
            $producer = IO::cede()
                ->flatMap(fn() => $deferred->complete(42))
                ->map(fn() => 'sent');

            return $consumer->start()->flatMap(function ($consumerFiber) use ($producer) {
                return $producer->start()->flatMap(function ($producerFiber) use ($consumerFiber) {
                    // Wait for both
                    $wait = null;
                    $wait = function () use ($consumerFiber, $producerFiber, &$wait): IO {
                        return IO::delay(fn() =>
                            $consumerFiber->getOutcome() !== null &&
                            $producerFiber->getOutcome() !== null
                        )->flatMap(fn($done) => $done ? IO::unit() : IO::cede()->flatMap(fn() => ($wait)()));
                    };
                    return $wait()->flatMap(function () use ($consumerFiber) {
                        return $consumerFiber->getOutcome()->match(
                            fn(IO $r) => $r,
                            fn(\Throwable $e) => IO::raiseError($e),
                            fn() => IO::pure(null),
                        );
                    });
                });
            });
        });

        $this->assertSame('received:42', $this->runtime->unsafeRunSync($io));
    }

    public function testSupervisorWithRefAndQueue(): void
    {
        $io = Ref::of(0)->flatMap(function (Ref $counter) {
            return Queue::unbounded()->flatMap(function (Queue $results) use ($counter) {
                return Supervisor::apply(function (Supervisor $sup) use ($counter, $results) {
                    // Spawn 3 workers under supervisor
                    $worker = function (int $id) use ($counter, $results): IO {
                        return $counter->update(fn($x) => $x + 1)
                            ->flatMap(fn() => $results->offer($id));
                    };

                    return $sup->supervise($worker(1))
                        ->flatMap(fn() => $sup->supervise($worker(2)))
                        ->flatMap(fn() => $sup->supervise($worker(3)))
                        ->flatMap(function () use ($counter, $results) {
                            // Wait for counter to reach 3
                            $waitAll = null;
                            $waitAll = function () use ($counter, &$waitAll): IO {
                                return $counter->get()->flatMap(function ($v) use (&$waitAll) {
                                    if ($v >= 3) {
                                        return IO::unit();
                                    }
                                    return IO::cede()->flatMap(fn() => ($waitAll)());
                                });
                            };

                            return $waitAll()->flatMap(fn() =>
                                $results->size()->flatMap(fn($s) =>
                                    $counter->get()->map(fn($c) => ['count' => $c, 'queue_size' => $s])
                                )
                            );
                        });
                });
            });
        });

        $result = $this->runtime->unsafeRunSync($io);
        $this->assertSame(3, $result['count']);
        $this->assertSame(3, $result['queue_size']);
    }

    public function testSemaphoreProtectedResource(): void
    {
        // Verify semaphore limits concurrent access
        $io = Semaphore::of(1)->flatMap(function (Semaphore $sem) {
            return Ref::of(0)->flatMap(function (Ref $counter) use ($sem) {
                $worker = function () use ($sem, $counter): IO {
                    return $sem->withPermit(
                        $counter->update(fn($x) => $x + 1)
                    );
                };

                return $worker()->start()->flatMap(function ($f1) use ($worker, $counter) {
                    return $worker()->start()->flatMap(function ($f2) use ($f1, $counter) {
                        $wait = null;
                        $wait = function () use ($f1, $f2, &$wait): IO {
                            return IO::delay(fn() => $f1->getOutcome() !== null && $f2->getOutcome() !== null)
                                ->flatMap(fn($done) => $done ? IO::unit() : IO::cede()->flatMap(fn() => ($wait)()));
                        };
                        return $wait()->flatMap(fn() => $counter->get());
                    });
                });
            });
        });

        $this->assertSame(2, $this->runtime->unsafeRunSync($io));
    }

    public function testCountDownLatchWithWorkers(): void
    {
        $io = CountDownLatch::of(3)->flatMap(function (CountDownLatch $latch) {
            return Ref::of(0)->flatMap(function (Ref $counter) use ($latch) {
                $worker = function () use ($counter, $latch): IO {
                    return $counter->update(fn($x) => $x + 1)
                        ->flatMap(fn() => $latch->release());
                };

                // Start 3 workers
                return $worker()->start()
                    ->flatMap(fn() => $worker()->start())
                    ->flatMap(fn() => $worker()->start())
                    ->flatMap(fn() => $latch->await())
                    ->flatMap(fn() => $counter->get());
            });
        });

        $this->assertSame(3, $this->runtime->unsafeRunSync($io));
    }

    public function testPipeOperatorWithConcurrency(): void
    {
        // Combine pipe syntax with IO concurrency
        $io = IO::pure(10)
            |> \Phpurr\CatsEffect\Syntax\io_map(fn($x) => $x * 2)
            |> \Phpurr\CatsEffect\Syntax\io_flatMap(function ($x) {
                return Ref::of($x)->flatMap(function (Ref $ref) {
                    return $ref->update(fn($v) => $v + 1)
                        ->flatMap(fn() => $ref->get());
                });
            });

        $this->assertSame(21, $this->runtime->unsafeRunSync($io));
    }
}
