<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Std\Supervisor;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

final class SupervisorTest extends TestCase
{
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->runtime = new FiberRuntime();
    }

    public function testSupervisedFiberRuns(): void
    {
        $io = Supervisor::apply(function (Supervisor $sup) {
            return $sup->supervise(IO::pure(42))->flatMap(function ($fiber) {
                // Wait for the supervised fiber to complete
                $poll = null;
                $poll = function () use ($fiber, &$poll): IO {
                    return IO::delay(fn() => $fiber->getOutcome())
                        ->flatMap(function ($outcome) use (&$poll) {
                            if ($outcome !== null) {
                                return $outcome->match(
                                    fn(IO $r) => $r,
                                    fn(\Throwable $e) => IO::raiseError($e),
                                    fn() => IO::pure(null),
                                );
                            }
                            return IO::cede()->flatMap(fn() => ($poll)());
                        });
                };
                return $poll();
            });
        });

        $this->assertSame(42, $this->runtime->unsafeRunSync($io));
    }

    public function testFibersCanceledWhenScopeExits(): void
    {
        $log = new \ArrayObject();

        $io = Supervisor::apply(function (Supervisor $sup) use ($log) {
            // Supervise a long-running fiber
            $longRunning = IO::delay(function () use ($log) {
                $log[] = 'started';
                return null;
            })
            ->flatMap(fn() => IO::sleep(10.0)) // would run for 10s
            ->flatMap(function () use ($log) {
                return IO::delay(function () use ($log) {
                    $log[] = 'completed'; // should never reach here
                    return null;
                });
            });

            return $sup->supervise($longRunning)->flatMap(function () use ($log) {
                // Let the supervised fiber start
                return IO::cede()
                    ->flatMap(fn() => IO::cede())
                    ->flatMap(function () use ($log) {
                        $log[] = 'scope-exiting';
                        return IO::pure('result');
                    });
            });
            // Scope exits here — supervised fibers should be canceled
        });

        $result = $this->runtime->unsafeRunSync($io);
        $this->assertSame('result', $result);
        $entries = $log->getArrayCopy();
        $this->assertContains('started', $entries);
        $this->assertContains('scope-exiting', $entries);
        $this->assertNotContains('completed', $entries);
    }

    public function testMultipleSupervisedFibers(): void
    {
        $io = Supervisor::apply(function (Supervisor $sup) {
            return $sup->supervise(IO::pure('a'))->flatMap(function ($f1) {
                return IO::delay(fn() => $f1);
            })->flatMap(function ($f1) use ($sup) {
                return $sup->supervise(IO::pure('b'))->flatMap(function ($f2) use ($f1) {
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

        $this->assertSame(['a', 'b'], $this->runtime->unsafeRunSync($io));
    }

    public function testScopeErrorCancelsFibers(): void
    {
        $log = new \ArrayObject();

        $io = Supervisor::apply(function (Supervisor $sup) use ($log) {
            return $sup->supervise(
                IO::sleep(10.0)->flatMap(function () use ($log) {
                    return IO::delay(function () use ($log) {
                        $log[] = 'should-not-run';
                        return null;
                    });
                })
            )->flatMap(function () {
                return IO::cede()->flatMap(fn() => IO::raiseError(new \RuntimeException('scope error')));
            });
        })->attempt();

        $result = $this->runtime->unsafeRunSync($io);
        $this->assertTrue($result->isLeft());
        $this->assertNotContains('should-not-run', $log->getArrayCopy());
    }
}
