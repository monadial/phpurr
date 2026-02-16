<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Std\Queue;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

final class QueueTest extends TestCase
{
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->runtime = new FiberRuntime();
    }

    // --- Unbounded ---

    public function testUnboundedOfferAndTake(): void
    {
        $io = Queue::unbounded()->flatMap(function (Queue $q) {
            return $q->offer(42)->flatMap(fn() => $q->take());
        });
        $this->assertSame(42, $this->runtime->unsafeRunSync($io));
    }

    public function testUnboundedFifo(): void
    {
        $io = Queue::unbounded()->flatMap(function (Queue $q) {
            return $q->offer(1)
                ->flatMap(fn() => $q->offer(2))
                ->flatMap(fn() => $q->offer(3))
                ->flatMap(fn() => $q->take()->flatMap(function ($a) use ($q) {
                    return $q->take()->flatMap(function ($b) use ($a, $q) {
                        return $q->take()->map(fn($c) => [$a, $b, $c]);
                    });
                }));
        });
        $this->assertSame([1, 2, 3], $this->runtime->unsafeRunSync($io));
    }

    public function testTakeBlocksUntilOffer(): void
    {
        $log = new \ArrayObject();

        $io = Queue::unbounded()->flatMap(function (Queue $q) use ($log) {
            // Start a taker fiber that blocks
            $taker = $q->take()->map(function ($v) use ($log) {
                $log[] = "took:$v";
                return $v;
            });

            return $taker->start()->flatMap(function ($f) use ($q, $log) {
                return IO::cede()
                    ->flatMap(function () use ($log) {
                        $log[] = 'offering';
                        return IO::unit();
                    })
                    ->flatMap(fn() => $q->offer(99))
                    ->flatMap(function () use ($f) {
                        // Wait for taker
                        $wait = null;
                        $wait = function () use ($f, &$wait): IO {
                            return IO::delay(fn() => $f->getOutcome() !== null)
                                ->flatMap(fn($done) => $done ? IO::unit() : IO::cede()->flatMap(fn() => ($wait)()));
                        };
                        return $wait();
                    })
                    ->flatMap(function () use ($f) {
                        return IO::delay(function () use ($f) {
                            return $f->getOutcome()->match(
                                fn(IO $r) => $r->unsafeRunSync(),
                                fn(\Throwable $e) => throw $e,
                                fn() => null,
                            );
                        });
                    });
            });
        });

        $result = $this->runtime->unsafeRunSync($io);
        $this->assertSame(99, $result);
        $entries = $log->getArrayCopy();
        $this->assertSame(['offering', 'took:99'], $entries);
    }

    public function testTryOfferAndTryTake(): void
    {
        $io = Queue::unbounded()->flatMap(function (Queue $q) {
            return $q->tryTake()->flatMap(function ($empty) use ($q) {
                return $q->tryOffer(10)->flatMap(function ($offered) use ($q, $empty) {
                    return $q->tryTake()->map(fn($val) => [$empty, $offered, $val]);
                });
            });
        });

        [$empty, $offered, $val] = $this->runtime->unsafeRunSync($io);
        $this->assertNull($empty);
        $this->assertTrue($offered);
        $this->assertSame(10, $val);
    }

    public function testSize(): void
    {
        $io = Queue::unbounded()->flatMap(function (Queue $q) {
            return $q->offer('a')
                ->flatMap(fn() => $q->offer('b'))
                ->flatMap(fn() => $q->size());
        });
        $this->assertSame(2, $this->runtime->unsafeRunSync($io));
    }

    // --- Bounded ---

    public function testBoundedOfferBlocksWhenFull(): void
    {
        $log = new \ArrayObject();

        $io = Queue::bounded(1)->flatMap(function (Queue $q) use ($log) {
            // Fill the queue
            return $q->offer('first')->flatMap(function () use ($q, $log) {
                // Start a fiber that offers (will block)
                $offerer = IO::delay(function () use ($log) {
                    $log[] = 'before-offer';
                    return null;
                })->flatMap(fn() => $q->offer('second'))->map(function () use ($log) {
                    $log[] = 'after-offer';
                    return null;
                });

                return $offerer->start()->flatMap(function ($f) use ($q, $log) {
                    // Cede to let offerer run and block
                    return IO::cede()
                        ->flatMap(fn() => IO::cede())
                        ->flatMap(function () use ($q, $log) {
                            $log[] = 'taking';
                            return $q->take(); // free up space
                        })
                        ->flatMap(function ($first) use ($f, $q, $log) {
                            // Wait for offerer to complete
                            $wait = null;
                            $wait = function () use ($f, &$wait): IO {
                                return IO::delay(fn() => $f->getOutcome() !== null)
                                    ->flatMap(fn($done) => $done ? IO::unit() : IO::cede()->flatMap(fn() => ($wait)()));
                            };
                            return $wait()->flatMap(fn() => $q->take()->map(fn($second) => [$first, $second]));
                        });
                });
            });
        });

        [$first, $second] = $this->runtime->unsafeRunSync($io);
        $this->assertSame('first', $first);
        $this->assertSame('second', $second);
        $entries = $log->getArrayCopy();
        $takeIdx = array_search('taking', $entries);
        $afterOfferIdx = array_search('after-offer', $entries);
        $this->assertGreaterThan($takeIdx, $afterOfferIdx);
    }

    public function testBoundedTryOfferReturnsFalseWhenFull(): void
    {
        $io = Queue::bounded(1)->flatMap(function (Queue $q) {
            return $q->offer('a')
                ->flatMap(fn() => $q->tryOffer('b'));
        });
        $this->assertFalse($this->runtime->unsafeRunSync($io));
    }

    public function testBoundedSize(): void
    {
        $io = Queue::bounded(5)->flatMap(function (Queue $q) {
            return $q->offer(1)
                ->flatMap(fn() => $q->offer(2))
                ->flatMap(fn() => $q->size());
        });
        $this->assertSame(2, $this->runtime->unsafeRunSync($io));
    }
}
