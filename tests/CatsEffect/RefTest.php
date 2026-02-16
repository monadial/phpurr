<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Std\Ref;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

final class RefTest extends TestCase
{
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->runtime = new FiberRuntime();
    }

    public function testRefGetReturnsInitialValue(): void
    {
        $io = Ref::of(42)->flatMap(fn($ref) => $ref->get());
        $this->assertSame(42, $this->runtime->unsafeRunSync($io));
    }

    public function testRefSetAndGet(): void
    {
        $io = Ref::of(0)->flatMap(function ($ref) {
            return $ref->set(99)->flatMap(fn() => $ref->get());
        });
        $this->assertSame(99, $this->runtime->unsafeRunSync($io));
    }

    public function testRefUpdate(): void
    {
        $io = Ref::of(10)->flatMap(function ($ref) {
            return $ref->update(fn($x) => $x + 5)->flatMap(fn() => $ref->get());
        });
        $this->assertSame(15, $this->runtime->unsafeRunSync($io));
    }

    public function testRefModify(): void
    {
        $io = Ref::of('hello')->flatMap(function ($ref) {
            return $ref->modify(fn($s) => [strtoupper($s), strlen($s)]);
        });
        $this->assertSame(5, $this->runtime->unsafeRunSync($io));
    }

    public function testRefModifyUpdatesValue(): void
    {
        $io = Ref::of('hello')->flatMap(function ($ref) {
            return $ref->modify(fn($s) => [strtoupper($s), strlen($s)])
                ->flatMap(fn() => $ref->get());
        });
        $this->assertSame('HELLO', $this->runtime->unsafeRunSync($io));
    }

    public function testRefGetAndSet(): void
    {
        $io = Ref::of('old')->flatMap(function ($ref) {
            return $ref->getAndSet('new');
        });
        $this->assertSame('old', $this->runtime->unsafeRunSync($io));
    }

    public function testRefGetAndSetUpdatesValue(): void
    {
        $io = Ref::of('old')->flatMap(function ($ref) {
            return $ref->getAndSet('new')->flatMap(fn() => $ref->get());
        });
        $this->assertSame('new', $this->runtime->unsafeRunSync($io));
    }

    public function testRefGetAndUpdate(): void
    {
        $io = Ref::of(10)->flatMap(function ($ref) {
            return $ref->getAndUpdate(fn($x) => $x * 2);
        });
        $this->assertSame(10, $this->runtime->unsafeRunSync($io));
    }

    public function testRefGetAndUpdateUpdatesValue(): void
    {
        $io = Ref::of(10)->flatMap(function ($ref) {
            return $ref->getAndUpdate(fn($x) => $x * 2)->flatMap(fn() => $ref->get());
        });
        $this->assertSame(20, $this->runtime->unsafeRunSync($io));
    }

    public function testRefUpdateAndGet(): void
    {
        $io = Ref::of(10)->flatMap(function ($ref) {
            return $ref->updateAndGet(fn($x) => $x + 7);
        });
        $this->assertSame(17, $this->runtime->unsafeRunSync($io));
    }

    public function testRefConcurrentUpdates(): void
    {
        // Two fibers each increment a shared Ref 100 times
        $io = Ref::of(0)->flatMap(function ($ref) {
            $increment = function () use ($ref): IO {
                $loop = null;
                $loop = function (int $i) use ($ref, &$loop): IO {
                    if ($i <= 0) {
                        return IO::unit();
                    }
                    return $ref->update(fn($x) => $x + 1)
                        ->flatMap(fn() => IO::cede())
                        ->flatMap(fn() => ($loop)($i - 1));
                };
                return $loop(100);
            };

            // Start both fibers, then poll until both complete
            return $increment()->start()->flatMap(function ($fiber1) use ($increment, $ref) {
                return $increment()->start()->flatMap(function ($fiber2) use ($fiber1, $ref) {
                    // Poll loop: cede until both fibers have completed
                    $waitBoth = null;
                    $waitBoth = function () use ($fiber1, $fiber2, &$waitBoth): IO {
                        return IO::delay(function () use ($fiber1, $fiber2) {
                            return $fiber1->getOutcome() !== null && $fiber2->getOutcome() !== null;
                        })->flatMap(function ($done) use (&$waitBoth) {
                            if ($done) {
                                return IO::unit();
                            }
                            return IO::cede()->flatMap(fn() => ($waitBoth)());
                        });
                    };

                    return $waitBoth()->flatMap(fn() => $ref->get());
                });
            });
        });

        $this->assertSame(200, $this->runtime->unsafeRunSync($io));
    }

    public function testRefIsLazy(): void
    {
        $created = false;
        $io = Ref::of(0)->map(function ($ref) use (&$created) {
            $created = true;
            return $ref;
        });
        $this->assertFalse($created);
    }
}
