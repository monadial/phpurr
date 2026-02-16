<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Free;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Data\Id;
use Phpurr\Cats\Data\Instances\IdInstances;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Instances\OptionInstances;
use Phpurr\Cats\Free\Free;
use Phpurr\Cats\Free\Instances\FreeInstances;

final class FreeInstancesTest extends TestCase
{
    private FreeInstances $inst;
    private IdInstances $idM;

    protected function setUp(): void
    {
        $this->inst = new FreeInstances();
        $this->idM = new IdInstances();
    }

    /**
     * Helper: interpret a Free program via foldMap into Id.
     */
    private function runFree(Free $free): mixed
    {
        return Id::fix($free->foldMap($this->idM, fn(Kind $fa) => $fa))->value;
    }

    // --- Functor ---

    public function testMap(): void
    {
        $fa = Free::pure(21);
        $result = $this->inst->map($fa, fn(int $x) => $x * 2);
        $this->assertSame(42, $this->runFree(Free::fix($result)));
    }

    public function testMapIdentityLaw(): void
    {
        $fa = Free::pure(42);
        $result = $this->inst->map($fa, fn($x) => $x);
        $this->assertSame(42, $this->runFree(Free::fix($result)));
    }

    public function testMapCompositionLaw(): void
    {
        $f = fn(int $x) => $x + 1;
        $g = fn(int $x) => $x * 3;

        $fa = Free::pure(10);
        $left = $this->inst->map($this->inst->map($fa, $f), $g);
        $right = $this->inst->map($fa, fn(int $x) => $g($f($x)));

        $this->assertSame(
            $this->runFree(Free::fix($left)),
            $this->runFree(Free::fix($right)),
        );
    }

    // --- Invariant ---

    public function testImap(): void
    {
        $fa = Free::pure(21);
        $result = $this->inst->imap($fa, fn(int $x) => $x * 2, fn(int $x) => intdiv($x, 2));
        $this->assertSame(42, $this->runFree(Free::fix($result)));
    }

    // --- Applicative ---

    public function testPure(): void
    {
        $result = $this->inst->pure(42);
        $this->assertSame(42, $this->runFree(Free::fix($result)));
    }

    // --- Apply ---

    public function testAp(): void
    {
        $ff = Free::pure(fn(int $x) => $x * 2);
        $fa = Free::pure(21);
        $result = $this->inst->ap($ff, $fa);
        $this->assertSame(42, $this->runFree(Free::fix($result)));
    }

    public function testMap2(): void
    {
        $fa = Free::pure(10);
        $fb = Free::pure(32);
        $result = $this->inst->map2($fa, $fb, fn(int $a, int $b) => $a + $b);
        $this->assertSame(42, $this->runFree(Free::fix($result)));
    }

    // --- FlatMap ---

    public function testFlatMap(): void
    {
        $fa = Free::pure(21);
        $result = $this->inst->flatMap($fa, fn(int $x) => Free::pure($x * 2));
        $this->assertSame(42, $this->runFree(Free::fix($result)));
    }

    public function testFlatten(): void
    {
        $ffa = Free::pure(Free::pure(42));
        $result = $this->inst->flatten($ffa);
        $this->assertSame(42, $this->runFree(Free::fix($result)));
    }

    public function testTailRecM(): void
    {
        // Count up from 0 to 100 using tailRecM
        $result = $this->inst->tailRecM(0, fn(int $x) =>
            $x >= 100
                ? Free::pure(['right', $x])
                : Free::pure(['left', $x + 1])
        );
        $this->assertSame(100, $this->runFree(Free::fix($result)));
    }

    public function testTailRecMStackSafety(): void
    {
        // Ensure tailRecM can handle deep recursion
        $result = $this->inst->tailRecM(0, fn(int $x) =>
            $x >= 10000
                ? Free::pure(['right', $x])
                : Free::pure(['left', $x + 1])
        );
        $this->assertSame(10000, $this->runFree(Free::fix($result)));
    }

    // --- Monad laws ---

    public function testLeftIdentity(): void
    {
        // flatMap(pure(a), f) === f(a)
        $f = fn(int $x) => Free::pure($x * 2);
        $left = $this->inst->flatMap($this->inst->pure(21), $f);
        $right = $f(21);
        $this->assertSame(
            $this->runFree(Free::fix($left)),
            $this->runFree(Free::fix($right)),
        );
    }

    public function testRightIdentity(): void
    {
        // flatMap(fa, pure) === fa
        $fa = Free::pure(42);
        $result = $this->inst->flatMap($fa, fn(mixed $a) => $this->inst->pure($a));
        $this->assertSame(
            $this->runFree($fa),
            $this->runFree(Free::fix($result)),
        );
    }

    public function testAssociativity(): void
    {
        // flatMap(flatMap(fa, f), g) === flatMap(fa, a => flatMap(f(a), g))
        $fa = Free::pure(5);
        $f = fn(int $x) => Free::pure($x + 10);
        $g = fn(int $x) => Free::pure($x * 2);

        $left = $this->inst->flatMap($this->inst->flatMap($fa, $f), $g);
        $right = $this->inst->flatMap($fa, fn(int $a) => $this->inst->flatMap($f($a), $g));

        $this->assertSame(
            $this->runFree(Free::fix($left)),
            $this->runFree(Free::fix($right)),
        );
    }

    // --- Integration: Free as DSL interpreter ---

    public function testFreeAsDslWithFoldMap(): void
    {
        // Build a simple program: pure(10) >>= (\x -> suspend(Id(x+5))) >>= (\x -> pure(x*2))
        $program = Free::pure(10)
            ->flatMap(fn(int $x) => Free::suspend(Id::of($x + 5)))
            ->flatMap(fn(int $x) => Free::pure($x * 2));

        // Interpret into Id monad
        $result = $program->foldMap($this->idM, fn(Kind $fa) => $fa);
        $this->assertSame(30, Id::fix($result)->value);
    }

    public function testFreeAsDslWithDifferentInterpreter(): void
    {
        // Same program, different interpreter: Id ~> Option
        $optM = new OptionInstances();
        $nt = fn(Kind $idA) => Option::some(Id::fix($idA)->value);

        $program = Free::pure(10)
            ->flatMap(fn(int $x) => Free::suspend(Id::of($x + 5)))
            ->flatMap(fn(int $x) => Free::pure($x * 2));

        $result = $program->foldMap($optM, $nt);
        $opt = Option::fix($result);
        $this->assertSame(30, $opt->match(
            some: fn($v) => $v,
            none: fn() => null,
        ));
    }

    // --- Instance with suspended effects ---

    public function testMapOverSuspendedEffect(): void
    {
        $fa = Free::suspend(Id::of(21));
        $result = $this->inst->map($fa, fn(int $x) => $x * 2);
        $this->assertSame(42, $this->runFree(Free::fix($result)));
    }

    public function testFlatMapOverSuspendedEffect(): void
    {
        $fa = Free::suspend(Id::of(21));
        $result = $this->inst->flatMap($fa, fn(int $x) => Free::pure($x * 2));
        $this->assertSame(42, $this->runFree(Free::fix($result)));
    }

    public function testApOverSuspendedEffects(): void
    {
        $ff = Free::suspend(Id::of(fn(int $x) => $x * 2));
        $fa = Free::suspend(Id::of(21));
        $result = $this->inst->ap($ff, $fa);
        $this->assertSame(42, $this->runFree(Free::fix($result)));
    }
}
