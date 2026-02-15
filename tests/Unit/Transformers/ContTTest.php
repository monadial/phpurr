<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Transformers;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Data\Id;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Some;
use Phpurr\Cats\Data\Instances\IdInstances;
use Phpurr\Cats\Data\Instances\OptionInstances;
use Phpurr\Cats\Transformers\ContT;
use Phpurr\Cats\Transformers\ContTKind;
use Phpurr\Cats\Transformers\Instances\ContTInstances;

final class ContTTest extends TestCase
{
    private IdInstances $idMonad;
    private OptionInstances $optionMonad;

    protected function setUp(): void
    {
        $this->idMonad = new IdInstances();
        $this->optionMonad = new OptionInstances();
    }

    // -------------------------------------------------------
    // Helper: evaluate ContT over Id and extract the value
    // -------------------------------------------------------

    /**
     * Evaluate a ContT<Id, R, A> with the identity continuation and extract.
     */
    private function evalId(ContT $ct): mixed
    {
        return Id::fix($ct->eval($this->idMonad))->value;
    }

    // -------------------------------------------------------
    // Construction
    // -------------------------------------------------------

    public function testOfWrapsCallable(): void
    {
        $ct = ContT::of(fn(callable $k) => $k(42));

        $this->assertInstanceOf(ContT::class, $ct);
        $this->assertInstanceOf(Kind::class, $ct);
    }

    public function testPureLiftsValue(): void
    {
        $ct = ContT::pure($this->idMonad, 42);
        $result = $this->evalId($ct);

        $this->assertSame(42, $result);
    }

    public function testPureWithStringValue(): void
    {
        $ct = ContT::pure($this->idMonad, 'hello');
        $result = $this->evalId($ct);

        $this->assertSame('hello', $result);
    }

    public function testLiftFLiftsKindIntoContT(): void
    {
        $fa = Id::of(42);
        $ct = ContT::liftF($this->idMonad, $fa);
        $result = $this->evalId($ct);

        $this->assertSame(42, $result);
    }

    public function testFixDowncasts(): void
    {
        $ct = ContT::pure($this->idMonad, 42);
        /** @var Kind $kind */
        $kind = $ct;
        $fixed = ContT::fix($kind);
        $this->assertInstanceOf(ContT::class, $fixed);
    }

    public function testBrand(): void
    {
        $this->assertSame(ContTKind::class, ContT::brand());
    }

    // -------------------------------------------------------
    // run
    // -------------------------------------------------------

    public function testRunWithContinuation(): void
    {
        $ct = ContT::pure($this->idMonad, 10);
        $result = $ct->run(fn(int $a) => Id::of($a * 2));

        $this->assertSame(20, Id::fix($result)->value);
    }

    public function testRunWithCustomContinuation(): void
    {
        $ct = ContT::of(fn(callable $k) => $k(5));
        $result = $ct->run(fn(int $a) => Id::of($a + 100));

        $this->assertSame(105, Id::fix($result)->value);
    }

    public function testRunWithStringContinuation(): void
    {
        $ct = ContT::pure($this->idMonad, 42);
        $result = $ct->run(fn(int $a) => Id::of("value is $a"));

        $this->assertSame('value is 42', Id::fix($result)->value);
    }

    // -------------------------------------------------------
    // eval
    // -------------------------------------------------------

    public function testEvalUsesIdentityContinuation(): void
    {
        $ct = ContT::pure($this->idMonad, 42);
        $result = $ct->eval($this->idMonad);

        $this->assertSame(42, Id::fix($result)->value);
    }

    public function testEvalWithLiftF(): void
    {
        $ct = ContT::liftF($this->idMonad, Id::of(99));
        $result = $ct->eval($this->idMonad);

        $this->assertSame(99, Id::fix($result)->value);
    }

    // -------------------------------------------------------
    // map
    // -------------------------------------------------------

    public function testMapTransformsValue(): void
    {
        $ct = ContT::pure($this->idMonad, 10);
        $mapped = $ct->map(fn(int $x) => $x * 3);
        $result = $this->evalId($mapped);

        $this->assertSame(30, $result);
    }

    public function testMapComposition(): void
    {
        $ct = ContT::pure($this->idMonad, 5);
        $mapped = $ct->map(fn(int $x) => $x + 1)->map(fn(int $x) => $x * 10);
        $result = $this->evalId($mapped);

        $this->assertSame(60, $result);
    }

    public function testMapPreservesIdentity(): void
    {
        $ct = ContT::pure($this->idMonad, 42);
        $mapped = $ct->map(fn(mixed $x) => $x);
        $result = $this->evalId($mapped);

        $this->assertSame(42, $result);
    }

    // -------------------------------------------------------
    // flatMap
    // -------------------------------------------------------

    public function testFlatMapChainsComputations(): void
    {
        $ct = ContT::pure($this->idMonad, 10);
        $result = $ct->flatMap(fn(int $a) => ContT::pure($this->idMonad, $a + 7));

        $this->assertSame(17, $this->evalId($result));
    }

    public function testFlatMapChainsMultiple(): void
    {
        $ct = ContT::pure($this->idMonad, 1)
            ->flatMap(fn(int $a) => ContT::pure($this->idMonad, $a + 1))
            ->flatMap(fn(int $a) => ContT::pure($this->idMonad, $a + 1));

        $this->assertSame(3, $this->evalId($ct));
    }

    public function testFlatMapWithOf(): void
    {
        $ct = ContT::pure($this->idMonad, 'a')
            ->flatMap(fn(string $a) => ContT::of(fn(callable $k) => $k($a . 'b')))
            ->flatMap(fn(string $a) => ContT::of(fn(callable $k) => $k($a . 'c')));

        $this->assertSame('abc', $this->evalId($ct));
    }

    // -------------------------------------------------------
    // mapK -- natural transformation on F
    // -------------------------------------------------------

    public function testMapKTransformsOuterEffect(): void
    {
        // Id -> Option via natural transformation
        $ct = ContT::pure($this->idMonad, 42);
        $transformed = $ct->mapK(fn(Kind $idKind) => Option::some(Id::fix($idKind)->value));

        $optResult = $transformed->run(fn(int $a) => Id::of($a));
        $opt = Option::fix($optResult);
        $this->assertInstanceOf(Some::class, $opt);
        $this->assertSame(42, $opt->getOrElse(null));
    }

    // -------------------------------------------------------
    // ContTInstances -- Monad
    // -------------------------------------------------------

    public function testInstancesPure(): void
    {
        $instances = new ContTInstances($this->idMonad);
        $ct = ContT::fix($instances->pure(42));
        $result = $this->evalId($ct);

        $this->assertSame(42, $result);
    }

    public function testInstancesMap(): void
    {
        $instances = new ContTInstances($this->idMonad);
        $ct = $instances->pure(10);
        $mapped = $instances->map($ct, fn(int $x) => $x * 3);
        $result = $this->evalId(ContT::fix($mapped));

        $this->assertSame(30, $result);
    }

    public function testInstancesFlatMap(): void
    {
        $instances = new ContTInstances($this->idMonad);
        $ct = $instances->pure(10);
        $result = $instances->flatMap(
            $ct,
            fn(int $x) => ContT::pure($this->idMonad, $x + 7),
        );

        $this->assertSame(17, $this->evalId(ContT::fix($result)));
    }

    public function testInstancesFlatten(): void
    {
        $instances = new ContTInstances($this->idMonad);
        $inner = ContT::pure($this->idMonad, 42);
        $outer = ContT::pure($this->idMonad, $inner);

        $result = $instances->flatten($outer);

        $this->assertSame(42, $this->evalId(ContT::fix($result)));
    }

    public function testInstancesAp(): void
    {
        $instances = new ContTInstances($this->idMonad);
        $ff = ContT::pure($this->idMonad, fn(int $x) => $x * 2);
        $fa = $instances->pure(21);

        $result = $instances->ap($ff, $fa);

        $this->assertSame(42, $this->evalId(ContT::fix($result)));
    }

    public function testInstancesMap2(): void
    {
        $instances = new ContTInstances($this->idMonad);
        $fa = $instances->pure(10);
        $fb = $instances->pure(20);

        $result = $instances->map2($fa, $fb, fn(int $a, int $b) => $a + $b);

        $this->assertSame(30, $this->evalId(ContT::fix($result)));
    }

    public function testInstancesImap(): void
    {
        $instances = new ContTInstances($this->idMonad);
        $ct = $instances->pure(42);
        $result = $instances->imap($ct, fn(int $x) => (string) $x, fn(string $s) => (int) $s);

        $this->assertSame('42', $this->evalId(ContT::fix($result)));
    }

    // -------------------------------------------------------
    // Monad laws via Instances
    // -------------------------------------------------------

    public function testMonadLeftIdentity(): void
    {
        // flatMap(pure(a), f) === f(a)
        $instances = new ContTInstances($this->idMonad);
        $a = 42;
        $f = fn(int $x) => ContT::pure($this->idMonad, $x * 2);

        $lhs = $instances->flatMap($instances->pure($a), $f);
        $rhs = $f($a);

        $this->assertSame(
            $this->evalId(ContT::fix($lhs)),
            $this->evalId(ContT::fix($rhs)),
        );
    }

    public function testMonadRightIdentity(): void
    {
        // flatMap(fa, pure) === fa
        $instances = new ContTInstances($this->idMonad);
        $fa = $instances->pure(42);

        $lhs = $instances->flatMap($fa, fn(mixed $a) => $instances->pure($a));

        $this->assertSame(
            $this->evalId(ContT::fix($lhs)),
            $this->evalId(ContT::fix($fa)),
        );
    }

    public function testMonadAssociativity(): void
    {
        // flatMap(flatMap(fa, f), g) === flatMap(fa, a => flatMap(f(a), g))
        $instances = new ContTInstances($this->idMonad);
        $fa = $instances->pure(5);
        $f = fn(int $x) => ContT::pure($this->idMonad, $x * 2);
        $g = fn(int $x) => ContT::pure($this->idMonad, $x + 3);

        $lhs = $instances->flatMap($instances->flatMap($fa, $f), $g);
        $rhs = $instances->flatMap($fa, fn(int $a) => $instances->flatMap($f($a), $g));

        $this->assertSame(
            $this->evalId(ContT::fix($lhs)),
            $this->evalId(ContT::fix($rhs)),
        );
    }

    // -------------------------------------------------------
    // CPS patterns
    // -------------------------------------------------------

    public function testCallCCLikeEarlyExit(): void
    {
        // Simulate callCC-like early exit: the computation ignores the normal
        // continuation and directly returns a result.
        $ct = ContT::of(function (callable $k) {
            // "Early exit": ignore $k entirely and return a fixed result
            return Id::of('exited early');
        });

        $result = $ct->run(fn(mixed $a) => Id::of("normal: $a"));
        $this->assertSame('exited early', Id::fix($result)->value);
    }

    public function testCallCCLikeConditionalExit(): void
    {
        // Conditionally exit early based on the value
        $computation = fn(int $threshold) => ContT::pure($this->idMonad, 10)
            ->flatMap(function (int $a) use ($threshold) {
                if ($a > $threshold) {
                    // "Early exit": bypass continuation
                    return ContT::of(fn(callable $_k) => Id::of(-1));
                }
                return ContT::pure($this->idMonad, $a * 2);
            });

        // threshold 5: 10 > 5, so early exit
        $this->assertSame(-1, Id::fix($computation(5)->eval($this->idMonad))->value);

        // threshold 20: 10 <= 20, so normal path
        $this->assertSame(20, Id::fix($computation(20)->eval($this->idMonad))->value);
    }

    public function testCPSAccumulation(): void
    {
        // Use CPS to accumulate a result: each step wraps the continuation
        $ct = ContT::of(function (callable $k) {
            $result = $k(1);
            return Id::of(Id::fix($result)->value + 100);
        })->flatMap(function (int $a) {
            return ContT::of(function (callable $k) use ($a) {
                $result = $k($a + 10);
                return Id::of(Id::fix($result)->value + 200);
            });
        });

        // eval with identity: k = fn($a) => Id::of($a)
        // Inner step: k(1 + 10) = Id::of(11), then + 200 = Id::of(211)
        // Outer step: receives 211, then + 100 = Id::of(311)
        $result = $ct->eval($this->idMonad);
        $this->assertSame(311, Id::fix($result)->value);
    }

    // -------------------------------------------------------
    // tailRecM
    // -------------------------------------------------------

    public function testInstancesTailRecM(): void
    {
        $instances = new ContTInstances($this->idMonad);

        // Count from 0 to 100 using tailRecM
        $result = $instances->tailRecM(0, function (int $n) {
            if ($n >= 100) {
                return ContT::pure($this->idMonad, ['right', $n]);
            }
            return ContT::pure($this->idMonad, ['left', $n + 1]);
        });

        $this->assertSame(100, $this->evalId(ContT::fix($result)));
    }

    public function testTailRecMWithAccumulation(): void
    {
        $instances = new ContTInstances($this->idMonad);

        // Sum from 1 to 10 using tailRecM
        $result = $instances->tailRecM([1, 0], function (array $pair) {
            [$n, $acc] = $pair;
            if ($n > 10) {
                return ContT::pure($this->idMonad, ['right', $acc]);
            }
            return ContT::pure($this->idMonad, ['left', [$n + 1, $acc + $n]]);
        });

        $this->assertSame(55, $this->evalId(ContT::fix($result)));
    }

    // -------------------------------------------------------
    // Integration with Option monad as base
    // -------------------------------------------------------

    public function testWithOptionBase(): void
    {
        $ct = ContT::pure($this->optionMonad, 42);
        $result = $ct->eval($this->optionMonad);

        $opt = Option::fix($result);
        $this->assertInstanceOf(Some::class, $opt);
        $this->assertSame(42, $opt->getOrElse(null));
    }

    public function testWithOptionBaseLiftF(): void
    {
        $ct = ContT::liftF($this->optionMonad, Option::some(99));
        $result = $ct->eval($this->optionMonad);

        $opt = Option::fix($result);
        $this->assertInstanceOf(Some::class, $opt);
        $this->assertSame(99, $opt->getOrElse(null));
    }

    public function testWithOptionBaseMap(): void
    {
        $instances = new ContTInstances($this->optionMonad);
        $ct = ContT::pure($this->optionMonad, 10);
        $mapped = $instances->map($ct, fn(int $x) => $x * 5);

        $result = ContT::fix($mapped)->eval($this->optionMonad);
        $opt = Option::fix($result);
        $this->assertInstanceOf(Some::class, $opt);
        $this->assertSame(50, $opt->getOrElse(null));
    }

    public function testWithOptionBaseFlatMap(): void
    {
        $instances = new ContTInstances($this->optionMonad);
        $ct = ContT::pure($this->optionMonad, 10);
        $result = $instances->flatMap(
            $ct,
            fn(int $x) => ContT::pure($this->optionMonad, $x + 5),
        );

        $opt = Option::fix(ContT::fix($result)->eval($this->optionMonad));
        $this->assertInstanceOf(Some::class, $opt);
        $this->assertSame(15, $opt->getOrElse(null));
    }

    // -------------------------------------------------------
    // Edge cases
    // -------------------------------------------------------

    public function testWithNullValue(): void
    {
        $ct = ContT::pure($this->idMonad, null);
        $result = $this->evalId($ct);

        $this->assertNull($result);
    }

    public function testMapOverNullValue(): void
    {
        $ct = ContT::pure($this->idMonad, null);
        $mapped = $ct->map(fn(mixed $x) => $x === null ? 'was null' : 'not null');
        $result = $this->evalId($mapped);

        $this->assertSame('was null', $result);
    }

    public function testMultipleMapPreservesRunSemantics(): void
    {
        $ct = ContT::pure($this->idMonad, 1)
            ->map(fn(int $x) => $x + 1)
            ->map(fn(int $x) => $x * 10);

        // When run with identity continuation
        $result = $ct->eval($this->idMonad);
        $this->assertSame(20, Id::fix($result)->value);

        // When run with a custom continuation
        $result2 = $ct->run(fn(int $a) => Id::of($a + 100));
        $this->assertSame(120, Id::fix($result2)->value);
    }
}
