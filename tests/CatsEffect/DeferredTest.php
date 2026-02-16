<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Std\Deferred;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

final class DeferredTest extends TestCase
{
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->runtime = new FiberRuntime();
    }

    public function testGetBlocksUntilComplete(): void
    {
        // Start a fiber that completes the deferred after ceding
        $io = Deferred::create()->flatMap(function (Deferred $d) {
            // Start a fiber that completes after cede
            $completer = IO::cede()
                ->flatMap(fn() => IO::cede())
                ->flatMap(fn() => $d->complete(42));

            return $completer->start()->flatMap(function () use ($d) {
                return $d->get();
            });
        });

        $this->assertSame(42, $this->runtime->unsafeRunSync($io));
    }

    public function testCompleteUnblocksWaiters(): void
    {
        // Two waiters on same deferred
        $io = Deferred::create()->flatMap(function (Deferred $d) {
            // Start two waiters
            $waiter1 = $d->get()->map(fn($v) => $v + 1);
            $waiter2 = $d->get()->map(fn($v) => $v + 2);

            return $waiter1->start()->flatMap(function ($f1) use ($waiter2, $d) {
                return $waiter2->start()->flatMap(function ($f2) use ($f1, $d) {
                    // Cede to let waiters start and block
                    return IO::cede()
                        ->flatMap(fn() => $d->complete(10))
                        ->flatMap(function () use ($f1, $f2) {
                            // Wait for both to complete
                            $waitBoth = null;
                            $waitBoth = function () use ($f1, $f2, &$waitBoth): IO {
                                return IO::delay(function () use ($f1, $f2) {
                                    return $f1->getOutcome() !== null && $f2->getOutcome() !== null;
                                })->flatMap(function ($done) use (&$waitBoth) {
                                    if ($done) {
                                        return IO::unit();
                                    }
                                    return IO::cede()->flatMap(fn() => ($waitBoth)());
                                });
                            };

                            return $waitBoth()->flatMap(function () use ($f1, $f2) {
                                $r1 = $f1->getOutcome()->match(
                                    fn(IO $r) => $r->unsafeRunSync(),
                                    fn(\Throwable $e) => throw $e,
                                    fn() => null,
                                );
                                $r2 = $f2->getOutcome()->match(
                                    fn(IO $r) => $r->unsafeRunSync(),
                                    fn(\Throwable $e) => throw $e,
                                    fn() => null,
                                );
                                return IO::pure([$r1, $r2]);
                            });
                        });
                });
            });
        });

        $result = $this->runtime->unsafeRunSync($io);
        $this->assertSame([11, 12], $result);
    }

    public function testTryGetReturnsNullBeforeComplete(): void
    {
        $io = Deferred::create()->flatMap(fn(Deferred $d) => $d->tryGet());
        $this->assertNull($this->runtime->unsafeRunSync($io));
    }

    public function testTryGetReturnsValueAfterComplete(): void
    {
        $io = Deferred::create()->flatMap(function (Deferred $d) {
            return $d->complete(77)->flatMap(fn() => $d->tryGet());
        });
        $this->assertSame(77, $this->runtime->unsafeRunSync($io));
    }

    public function testCompleteOnlyOnce(): void
    {
        $io = Deferred::create()->flatMap(function (Deferred $d) {
            return $d->complete('first')
                ->flatMap(fn($r1) => $d->complete('second')->map(fn($r2) => [$r1, $r2]));
        });
        $result = $this->runtime->unsafeRunSync($io);
        $this->assertSame([true, false], $result);
    }

    public function testCompleteOnlyOncePreservesFirstValue(): void
    {
        $io = Deferred::create()->flatMap(function (Deferred $d) {
            return $d->complete('first')
                ->flatMap(fn() => $d->complete('second'))
                ->flatMap(fn() => $d->get());
        });
        $this->assertSame('first', $this->runtime->unsafeRunSync($io));
    }

    public function testGetAfterCompleteReturnsImmediately(): void
    {
        $io = Deferred::create()->flatMap(function (Deferred $d) {
            return $d->complete(99)->flatMap(fn() => $d->get());
        });
        $this->assertSame(99, $this->runtime->unsafeRunSync($io));
    }

    public function testDeferredIsLazy(): void
    {
        $created = false;
        $io = Deferred::create()->map(function ($d) use (&$created) {
            $created = true;
            return $d;
        });
        $this->assertFalse($created);
    }
}
