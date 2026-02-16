<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests\Laws;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Resource;
use Phpurr\CatsEffect\Instances\ResourceInstances;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

/**
 * Monad laws and resource safety laws for Resource.
 */
final class ResourceMonadLawsTest extends TestCase
{
    private ResourceInstances $inst;
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->inst = new ResourceInstances();
        $this->runtime = new FiberRuntime();
    }

    private function useResource(Resource $r): mixed
    {
        return $this->runtime->unsafeRunSync($r->use(fn($x) => IO::pure($x)));
    }

    // --- Functor laws ---

    public function testFunctorIdentity(): void
    {
        $r = Resource::pure(42);
        $mapped = Resource::fix($this->inst->map($r, fn($x) => $x));
        $this->assertSame($this->useResource($r), $this->useResource($mapped));
    }

    public function testFunctorComposition(): void
    {
        $r = Resource::pure(5);
        $f = fn(int $x) => $x + 1;
        $g = fn(int $x) => $x * 3;
        $lhs = $this->useResource(Resource::fix($this->inst->map($r, fn($x) => $g($f($x)))));
        $rhs = $this->useResource(Resource::fix($this->inst->map($this->inst->map($r, $f), $g)));
        $this->assertSame($lhs, $rhs); // 18
    }

    // --- Monad laws ---

    public function testLeftIdentity(): void
    {
        $f = fn(int $x) => Resource::pure($x * 2);
        $lhs = $this->useResource(Resource::fix($this->inst->flatMap($this->inst->pure(21), $f)));
        $rhs = $this->useResource(Resource::fix($f(21)));
        $this->assertSame($lhs, $rhs); // 42
    }

    public function testRightIdentity(): void
    {
        $m = Resource::pure(42);
        $result = Resource::fix($this->inst->flatMap($m, fn($x) => $this->inst->pure($x)));
        $this->assertSame($this->useResource(Resource::fix($m)), $this->useResource($result));
    }

    public function testAssociativity(): void
    {
        $m = Resource::pure(3);
        $f = fn(int $x) => Resource::pure($x + 1);
        $g = fn(int $x) => Resource::pure($x * 2);
        $lhs = $this->useResource(Resource::fix($this->inst->flatMap($this->inst->flatMap($m, $f), $g)));
        $rhs = $this->useResource(Resource::fix($this->inst->flatMap($m, fn($x) => $this->inst->flatMap($f($x), $g))));
        $this->assertSame($lhs, $rhs); // 8
    }

    // --- Resource safety laws ---

    public function testReleaseRunsOnNormalUse(): void
    {
        $log = new \ArrayObject();
        $r = Resource::make(
            IO::delay(function () use ($log) {
                $log[] = 'acquire';
                return 'handle';
            }),
            function ($h) use ($log) {
                return IO::delay(function () use ($h, $log) {
                    $log[] = "release:$h";
                });
            },
        );
        $result = $this->runtime->unsafeRunSync($r->use(fn($h) => IO::pure("used:$h")));
        $this->assertSame('used:handle', $result);
        $this->assertSame(['acquire', 'release:handle'], $log->getArrayCopy());
    }

    public function testReleaseRunsOnError(): void
    {
        $log = new \ArrayObject();
        $r = Resource::make(
            IO::delay(function () use ($log) {
                $log[] = 'acquire';
                return 'h';
            }),
            function ($h) use ($log) {
                return IO::delay(function () use ($log) {
                    $log[] = 'release';
                });
            },
        );
        $io = $r->use(fn($h) => IO::raiseError(new \RuntimeException('use-error')))->attempt();
        $result = $this->runtime->unsafeRunSync($io);
        $this->assertTrue($result->isLeft());
        $this->assertSame(['acquire', 'release'], $log->getArrayCopy());
    }

    public function testFlatMapReleasesInReverseOrder(): void
    {
        $log = new \ArrayObject();
        $r1 = Resource::make(
            IO::delay(function () use ($log) { $log[] = 'acquire-1'; return 'a'; }),
            function ($h) use ($log) { return IO::delay(function () use ($log) { $log[] = 'release-1'; }); },
        );
        $r2 = Resource::make(
            IO::delay(function () use ($log) { $log[] = 'acquire-2'; return 'b'; }),
            function ($h) use ($log) { return IO::delay(function () use ($log) { $log[] = 'release-2'; }); },
        );
        $combined = $r1->flatMap(fn($a) => $r2->map(fn($b) => "$a+$b"));
        $result = $this->runtime->unsafeRunSync($combined->use(fn($v) => IO::pure($v)));
        $this->assertSame('a+b', $result);
        // Releases should be in reverse order (LIFO)
        $this->assertSame(['acquire-1', 'acquire-2', 'release-2', 'release-1'], $log->getArrayCopy());
    }

    public function testOnFinalizeRunsAtEnd(): void
    {
        $log = new \ArrayObject();
        $r = Resource::pure('val')
            ->onFinalize(IO::delay(function () use ($log) { $log[] = 'finalized'; }));
        $result = $this->runtime->unsafeRunSync($r->use(fn($v) => IO::pure($v)));
        $this->assertSame('val', $result);
        $this->assertSame(['finalized'], $log->getArrayCopy());
    }

    public function testSurroundExecutesBeforeAndAfter(): void
    {
        $log = new \ArrayObject();
        $r = Resource::make(
            IO::delay(function () use ($log) { $log[] = 'acquire'; return 'res'; }),
            function ($h) use ($log) { return IO::delay(function () use ($log) { $log[] = 'release'; }); },
        );
        $body = IO::delay(function () use ($log) {
            $log[] = 'body';
            return 'result';
        });
        $result = $this->runtime->unsafeRunSync($r->surround($body));
        $this->assertSame('result', $result);
        $this->assertSame(['acquire', 'body', 'release'], $log->getArrayCopy());
    }

    public function testAllocatedGivesAccessToReleaser(): void
    {
        $log = new \ArrayObject();
        $r = Resource::make(
            IO::delay(function () use ($log) { $log[] = 'acquire'; return 42; }),
            function ($h) use ($log) { return IO::delay(function () use ($log) { $log[] = 'release'; }); },
        );
        $io = $r->allocated()->flatMap(function (array $pair) use ($log) {
            [$value, $release] = $pair;
            $log[] = "use:$value";
            return $release->map(fn() => $value);
        });
        $result = $this->runtime->unsafeRunSync($io);
        $this->assertSame(42, $result);
        $this->assertSame(['acquire', 'use:42', 'release'], $log->getArrayCopy());
    }
}
