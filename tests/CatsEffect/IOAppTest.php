<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\IOApp;
use Phpurr\CatsEffect\Std\Deferred;
use Phpurr\CatsEffect\Std\Ref;

final class IOAppTest extends TestCase
{
    public function testPureExitCodeZero(): void
    {
        $app = new class extends IOApp {
            protected function run(array $args, Deferred $shutdown): IO
            {
                return IO::pure(0);
            }
        };

        $this->assertSame(0, $app->unsafeRunMain([]));
    }

    public function testPureExitCodeNonZero(): void
    {
        $app = new class extends IOApp {
            protected function run(array $args, Deferred $shutdown): IO
            {
                return IO::pure(42);
            }
        };

        $this->assertSame(42, $app->unsafeRunMain([]));
    }

    public function testExceptionResultsInExitCode1(): void
    {
        $app = new class extends IOApp {
            protected function run(array $args, Deferred $shutdown): IO
            {
                return IO::raiseError(new \RuntimeException('boom'));
            }
        };

        $this->assertSame(1, $app->unsafeRunMain([]));
    }

    public function testArgsPassedThrough(): void
    {
        $app = new class extends IOApp {
            protected function run(array $args, Deferred $shutdown): IO
            {
                return IO::pure(count($args));
            }
        };

        $this->assertSame(3, $app->unsafeRunMain(['a', 'b', 'c']));
    }

    public function testShutdownDeferredIsInitiallyIncomplete(): void
    {
        $app = new class extends IOApp {
            protected function run(array $args, Deferred $shutdown): IO
            {
                return $shutdown->tryGet()->map(fn($v) => $v === null ? 0 : 1);
            }
        };

        $this->assertSame(0, $app->unsafeRunMain([]));
    }

    public function testConcurrentIOWorks(): void
    {
        $app = new class extends IOApp {
            protected function run(array $args, Deferred $shutdown): IO
            {
                return Ref::of(0)->flatMap(function (Ref $ref) {
                    $inc = $ref->update(fn($n) => $n + 1);

                    return $inc->start()
                        ->flatMap(fn($f1) => $inc->start()->map(fn($f2) => [$f1, $f2]))
                        ->flatMap(function ($fibers) {
                            // Wait for both fibers
                            $poll = null;
                            $poll = function () use ($fibers, &$poll): IO {
                                return IO::delay(function () use ($fibers) {
                                    return $fibers[0]->getOutcome() !== null
                                        && $fibers[1]->getOutcome() !== null;
                                })->flatMap(function ($done) use (&$poll) {
                                    return $done ? IO::unit() : IO::cede()->flatMap(fn() => ($poll)());
                                });
                            };
                            return $poll();
                        })
                        ->flatMap(fn() => $ref->get())
                        ->map(fn($n) => $n === 2 ? 0 : 1);
                });
            }
        };

        $this->assertSame(0, $app->unsafeRunMain([]));
    }

    public function testShutdownDeferredStopsRace(): void
    {
        $app = new class extends IOApp {
            protected function run(array $args, Deferred $shutdown): IO
            {
                // Start a fiber that completes shutdown after a few cedes
                $completer = IO::cede()
                    ->flatMap(fn() => IO::cede())
                    ->flatMap(fn() => $shutdown->complete(null));

                return $completer->start()->flatMap(function () use ($shutdown) {
                    // Race IO::never against shutdown — shutdown should win
                    return IO::race(IO::never(), $shutdown->get())
                        ->map(fn() => 0);
                });
            }
        };

        $this->assertSame(0, $app->unsafeRunMain([]));
    }

    public function testDelayedComputation(): void
    {
        $sideEffect = false;
        $app = new class ($sideEffect) extends IOApp {
            private bool $ref;

            public function __construct(private bool &$sideEffect)
            {
                $this->ref = &$this->sideEffect;
            }

            protected function run(array $args, Deferred $shutdown): IO
            {
                return IO::delay(function () {
                    $this->sideEffect = true;
                    return 0;
                });
            }
        };

        $this->assertSame(0, $app->unsafeRunMain([]));
        $this->assertTrue($sideEffect);
    }
}
