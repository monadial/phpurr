<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests\Laws;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Instances\IOInstances;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

/**
 * Comprehensive Functor, Applicative, and Monad law tests for IO.
 */
final class IOMonadLawsTest extends TestCase
{
    private IOInstances $inst;
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->inst = new IOInstances();
        $this->runtime = new FiberRuntime();
    }

    private function eval(IO $io): mixed
    {
        return $this->runtime->unsafeRunSync($io);
    }

    // --- Functor laws ---

    public function testFunctorIdentity(): void
    {
        // map(fa, id) == fa
        $fa = IO::delay(fn() => 42);
        $this->assertSame(
            $this->eval(IO::fix($this->inst->map($fa, fn($x) => $x))),
            $this->eval($fa),
        );
    }

    public function testFunctorComposition(): void
    {
        // map(fa, g . f) == map(map(fa, f), g)
        $fa = IO::pure(5);
        $f = fn(int $x) => $x + 1;
        $g = fn(int $x) => $x * 3;

        $lhs = $this->eval(IO::fix($this->inst->map($fa, fn($x) => $g($f($x)))));
        $rhs = $this->eval(IO::fix($this->inst->map($this->inst->map($fa, $f), $g)));
        $this->assertSame($lhs, $rhs); // 18
    }

    // --- Applicative laws ---

    public function testApplicativeIdentity(): void
    {
        // ap(pure(id), v) == v
        $v = IO::pure(42);
        $result = IO::fix($this->inst->ap($this->inst->pure(fn($x) => $x), $v));
        $this->assertSame(42, $this->eval($result));
    }

    public function testApplicativeHomomorphism(): void
    {
        // ap(pure(f), pure(x)) == pure(f(x))
        $f = fn(int $x) => $x * 2;
        $lhs = IO::fix($this->inst->ap($this->inst->pure($f), $this->inst->pure(21)));
        $rhs = IO::fix($this->inst->pure($f(21)));
        $this->assertSame($this->eval($lhs), $this->eval($rhs)); // 42
    }

    public function testApplicativeInterchange(): void
    {
        // ap(ff, pure(x)) == ap(pure(fn(f) => f(x)), ff)
        $ff = IO::pure(fn(int $x) => $x + 10);
        $x = 5;
        $lhs = IO::fix($this->inst->ap($ff, $this->inst->pure($x)));
        $rhs = IO::fix($this->inst->ap($this->inst->pure(fn($f) => $f($x)), $ff));
        $this->assertSame($this->eval($lhs), $this->eval($rhs)); // 15
    }

    public function testApplicativeComposition(): void
    {
        // ap(ap(ap(pure(compose), u), v), w) == ap(u, ap(v, w))
        $compose = fn($f) => fn($g) => fn($x) => $f($g($x));
        $u = IO::pure(fn(int $x) => $x * 2);
        $v = IO::pure(fn(int $x) => $x + 3);
        $w = IO::pure(5);

        $lhs = IO::fix($this->inst->ap(
            $this->inst->ap(
                $this->inst->ap($this->inst->pure($compose), $u),
                $v,
            ),
            $w,
        ));
        $rhs = IO::fix($this->inst->ap($u, $this->inst->ap($v, $w)));
        $this->assertSame($this->eval($lhs), $this->eval($rhs)); // 16
    }

    // --- Monad laws ---

    public function testMonadLeftIdentity(): void
    {
        // flatMap(pure(a), f) == f(a)
        $a = 42;
        $f = fn(int $x) => IO::pure($x * 2);
        $lhs = $this->eval(IO::fix($this->inst->flatMap($this->inst->pure($a), $f)));
        $rhs = $this->eval(IO::fix($f($a)));
        $this->assertSame($lhs, $rhs);
    }

    public function testMonadRightIdentity(): void
    {
        // flatMap(fa, pure) == fa
        $fa = IO::delay(fn() => 42);
        $lhs = $this->eval(IO::fix($this->inst->flatMap($fa, fn($a) => $this->inst->pure($a))));
        $rhs = $this->eval($fa);
        $this->assertSame($lhs, $rhs);
    }

    public function testMonadAssociativity(): void
    {
        // flatMap(flatMap(fa, f), g) == flatMap(fa, x => flatMap(f(x), g))
        $fa = IO::pure(3);
        $f = fn(int $x) => IO::pure($x + 1);
        $g = fn(int $x) => IO::pure($x * 2);
        $lhs = $this->eval(IO::fix($this->inst->flatMap($this->inst->flatMap($fa, $f), $g)));
        $rhs = $this->eval(IO::fix($this->inst->flatMap($fa, fn($a) => $this->inst->flatMap($f($a), $g))));
        $this->assertSame($lhs, $rhs); // 8
    }

    public function testMonadConsistencyWithMap(): void
    {
        // map(fa, f) == flatMap(fa, x => pure(f(x)))
        $fa = IO::pure(10);
        $f = fn(int $x) => $x + 5;
        $lhs = $this->eval(IO::fix($this->inst->map($fa, $f)));
        $rhs = $this->eval(IO::fix($this->inst->flatMap($fa, fn($x) => $this->inst->pure($f($x)))));
        $this->assertSame($lhs, $rhs); // 15
    }

    public function testMonadLeftIdentityWithDelay(): void
    {
        // Same law but with side-effectful functions
        $sideEffect = 0;
        $f = function (int $x) use (&$sideEffect) {
            return IO::delay(function () use ($x, &$sideEffect) {
                $sideEffect++;
                return $x * 3;
            });
        };
        $lhs = $this->eval(IO::fix($this->inst->flatMap($this->inst->pure(7), $f)));
        $this->assertSame(1, $sideEffect);
        $sideEffect = 0;
        $rhs = $this->eval(IO::fix($f(7)));
        $this->assertSame(1, $sideEffect);
        $this->assertSame($lhs, $rhs); // 21
    }

    public function testFlattenIsConsistentWithFlatMap(): void
    {
        // flatten(ffa) == flatMap(ffa, id)
        $ffa = IO::pure(IO::pure(42));
        $lhs = $this->eval(IO::fix($this->inst->flatten($ffa)));
        $rhs = $this->eval(IO::fix($this->inst->flatMap($ffa, fn($x) => $x)));
        $this->assertSame($lhs, $rhs);
    }
}
