<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Monad;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Resource;
use Phpurr\CatsEffect\Instances\ResourceInstances;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

final class ResourceInstancesTest extends TestCase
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

    public function testImplementsMonad(): void
    {
        $this->assertInstanceOf(Monad::class, $this->inst);
    }

    public function testPure(): void
    {
        $r = Resource::fix($this->inst->pure(42));
        $this->assertSame(42, $this->useResource($r));
    }

    public function testMap(): void
    {
        $r = Resource::fix($this->inst->map(Resource::pure(10), fn($x) => $x * 3));
        $this->assertSame(30, $this->useResource($r));
    }

    public function testFlatMap(): void
    {
        $r = Resource::fix($this->inst->flatMap(
            Resource::pure(5),
            fn($x) => Resource::pure($x + 7)
        ));
        $this->assertSame(12, $this->useResource($r));
    }

    public function testAp(): void
    {
        $ff = Resource::pure(fn($x) => $x * 2);
        $fa = Resource::pure(21);
        $r = Resource::fix($this->inst->ap($ff, $fa));
        $this->assertSame(42, $this->useResource($r));
    }

    public function testMap2(): void
    {
        $fa = Resource::pure(10);
        $fb = Resource::pure(20);
        $r = Resource::fix($this->inst->map2($fa, $fb, fn($a, $b) => $a + $b));
        $this->assertSame(30, $this->useResource($r));
    }

    public function testFlatten(): void
    {
        $inner = Resource::pure(99);
        $outer = Resource::pure($inner);
        $r = Resource::fix($this->inst->flatten($outer));
        $this->assertSame(99, $this->useResource($r));
    }

    public function testMonadLeftIdentity(): void
    {
        $f = fn($x) => Resource::pure($x + 1);
        $r1 = Resource::fix($this->inst->flatMap($this->inst->pure(10), $f));
        $r2 = Resource::fix($f(10));
        $this->assertSame($this->useResource($r1), $this->useResource($r2));
    }

    public function testMonadRightIdentity(): void
    {
        $m = Resource::pure(42);
        $r = Resource::fix($this->inst->flatMap($m, fn($x) => $this->inst->pure($x)));
        $this->assertSame($this->useResource(Resource::fix($m)), $this->useResource($r));
    }

    public function testMonadAssociativity(): void
    {
        $m = Resource::pure(5);
        $f = fn($x) => Resource::pure($x * 2);
        $g = fn($x) => Resource::pure($x + 3);

        $left = Resource::fix($this->inst->flatMap(
            $this->inst->flatMap($m, $f),
            $g
        ));
        $right = Resource::fix($this->inst->flatMap(
            $m,
            fn($x) => $this->inst->flatMap($f($x), $g)
        ));
        $this->assertSame($this->useResource($left), $this->useResource($right));
    }

    public function testTailRecM(): void
    {
        // Sum 1..100 using tailRecM
        $r = Resource::fix($this->inst->tailRecM(
            [0, 0], // [sum, counter]
            function (array $state) {
                [$sum, $i] = $state;
                if ($i >= 100) {
                    return Resource::pure(['right', $sum]);
                }
                return Resource::pure(['left', [$sum + $i + 1, $i + 1]]);
            }
        ));
        $this->assertSame(5050, $this->useResource($r));
    }

    public function testImapIsConsistentWithMap(): void
    {
        $r1 = Resource::fix($this->inst->imap(Resource::pure(10), fn($x) => $x * 2, fn($x) => $x / 2));
        $r2 = Resource::fix($this->inst->map(Resource::pure(10), fn($x) => $x * 2));
        $this->assertSame($this->useResource($r1), $this->useResource($r2));
    }
}
