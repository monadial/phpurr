<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\IOFiber;
use Phpurr\CatsEffect\Succeeded;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

final class ConcurrencyTest extends TestCase
{
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->runtime = new FiberRuntime();
    }

    public function testCede(): void
    {
        // Note: use regular closures (not arrow functions) in flatMap
        // when inner closures need to capture by reference, because
        // arrow functions capture outer variables by value.
        $log = [];
        $io = IO::delay(function () use (&$log) { $log[] = 'a'; })
            ->flatMap(function () { return IO::cede(); })
            ->flatMap(function () use (&$log) {
                return IO::delay(function () use (&$log) { $log[] = 'b'; });
            });
        $this->runtime->unsafeRunSync($io);
        $this->assertSame(['a', 'b'], $log);
    }

    public function testStartSpawnsFiber(): void
    {
        $io = IO::pure(42)->start()
            ->flatMap(fn(IOFiber $fiber) =>
                IO::delay(fn() => $fiber->getOutcome())
                    ->flatMap(function (?object $outcome) use ($fiber): IO {
                        if ($outcome === null) {
                            return IO::cede()->flatMap(fn() =>
                                IO::delay(fn() => $fiber->getOutcome())
                            );
                        }
                        return IO::pure($outcome);
                    })
            );
        $result = $this->runtime->unsafeRunSync($io);
        $this->assertInstanceOf(Succeeded::class, $result);
    }

    public function testTwoFibersRunConcurrently(): void
    {
        $log = new \ArrayObject();
        $fiber1 = IO::delay(function () use ($log) { $log[] = '1a'; })
            ->flatMap(function () { return IO::cede(); })
            ->flatMap(function () use ($log) {
                return IO::delay(function () use ($log) { $log[] = '1b'; });
            });

        $fiber2 = IO::delay(function () use ($log) { $log[] = '2a'; })
            ->flatMap(function () { return IO::cede(); })
            ->flatMap(function () use ($log) {
                return IO::delay(function () use ($log) { $log[] = '2b'; });
            });

        $io = $fiber1->start()
            ->flatMap(function (IOFiber $f1) use ($fiber2, $log) {
                return $fiber2->start()
                    ->flatMap(function (IOFiber $f2) use ($log) {
                        return IO::cede()
                            ->flatMap(function () { return IO::cede(); })
                            ->flatMap(function () { return IO::cede(); })
                            ->flatMap(function () { return IO::cede(); })
                            ->map(function () use ($log) { return $log->getArrayCopy(); });
                    });
            });

        $result = $this->runtime->unsafeRunSync($io);
        // Both fibers should have run — exact interleaving depends on scheduler
        $this->assertContains('1a', $result);
        $this->assertContains('2a', $result);
    }
}
