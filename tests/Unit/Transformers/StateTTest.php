<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Transformers;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Data\Id;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Some;
use Phpurr\Cats\Data\None;
use Phpurr\Cats\Data\Instances\IdInstances;
use Phpurr\Cats\Data\Instances\OptionInstances;
use Phpurr\Cats\Transformers\StateT;
use Phpurr\Cats\Transformers\StateTKind;
use Phpurr\Cats\Transformers\Instances\StateTInstances;

final class StateTTest extends TestCase
{
    private IdInstances $idMonad;
    private OptionInstances $optionMonad;

    protected function setUp(): void
    {
        $this->idMonad = new IdInstances();
        $this->optionMonad = new OptionInstances();
    }

    // -------------------------------------------------------
    // Helper: extract result from StateT over Id
    // -------------------------------------------------------

    /**
     * Run a StateT<Id, S, A> with initial state and return the [A, S] pair.
     */
    private function runId(StateT $st, mixed $initialState): array
    {
        return Id::fix($st->run($initialState))->value;
    }

    // -------------------------------------------------------
    // Construction
    // -------------------------------------------------------

    public function testOfWrapsCallable(): void
    {
        $st = StateT::of(fn(int $s) => Id::of([42, $s]));

        $this->assertInstanceOf(StateT::class, $st);
        $this->assertInstanceOf(Kind::class, $st);
    }

    public function testPureLiftsValue(): void
    {
        $st = StateT::pure($this->idMonad, 42);
        $result = $this->runId($st, 0);

        $this->assertSame(42, $result[0]);
        $this->assertSame(0, $result[1]);
    }

    public function testPurePreservesState(): void
    {
        $st = StateT::pure($this->idMonad, 'hello');
        $result = $this->runId($st, 'world');

        $this->assertSame('hello', $result[0]);
        $this->assertSame('world', $result[1]);
    }

    public function testGetReturnsSateAsValue(): void
    {
        $st = StateT::get($this->idMonad);
        $result = $this->runId($st, 99);

        $this->assertSame(99, $result[0]);
        $this->assertSame(99, $result[1]);
    }

    public function testSetReplacesState(): void
    {
        $st = StateT::set($this->idMonad, 42);
        $result = $this->runId($st, 0);

        $this->assertNull($result[0]);
        $this->assertSame(42, $result[1]);
    }

    public function testModifyTransformsState(): void
    {
        $st = StateT::modify($this->idMonad, fn(int $s) => $s + 10);
        $result = $this->runId($st, 5);

        $this->assertNull($result[0]);
        $this->assertSame(15, $result[1]);
    }

    public function testInspectExaminesState(): void
    {
        $st = StateT::inspect($this->idMonad, fn(int $s) => $s * 2);
        $result = $this->runId($st, 7);

        $this->assertSame(14, $result[0]);
        $this->assertSame(7, $result[1]);
    }

    public function testLiftFLiftsKindIntoStateT(): void
    {
        $fa = Id::of(42);
        $st = StateT::liftF($this->idMonad, $fa);
        $result = $this->runId($st, 'state');

        $this->assertSame(42, $result[0]);
        $this->assertSame('state', $result[1]);
    }

    public function testFixDowncasts(): void
    {
        $st = StateT::pure($this->idMonad, 42);
        /** @var Kind $kind */
        $kind = $st;
        $fixed = StateT::fix($kind);
        $this->assertInstanceOf(StateT::class, $fixed);
    }

    public function testBrand(): void
    {
        $this->assertSame(StateTKind::class, StateT::brand());
    }

    // -------------------------------------------------------
    // run, runA, runS
    // -------------------------------------------------------

    public function testRunReturnsKindOfPair(): void
    {
        $st = StateT::pure($this->idMonad, 42);
        $result = $st->run(0);

        $this->assertInstanceOf(Kind::class, $result);
        $pair = Id::fix($result)->value;
        $this->assertSame(42, $pair[0]);
        $this->assertSame(0, $pair[1]);
    }

    public function testRunAExtractsValue(): void
    {
        $st = StateT::pure($this->idMonad, 42);
        $result = $st->runA($this->idMonad, 0);

        $this->assertSame(42, Id::fix($result)->value);
    }

    public function testRunSExtractsState(): void
    {
        $st = StateT::modify($this->idMonad, fn(int $s) => $s + 100);
        $result = $st->runS($this->idMonad, 5);

        $this->assertSame(105, Id::fix($result)->value);
    }

    // -------------------------------------------------------
    // map
    // -------------------------------------------------------

    public function testMapTransformsResult(): void
    {
        $st = StateT::pure($this->idMonad, 10);
        $mapped = $st->map($this->idMonad, fn(int $x) => $x * 3);
        $result = $this->runId($mapped, 0);

        $this->assertSame(30, $result[0]);
        $this->assertSame(0, $result[1]);
    }

    public function testMapPreservesState(): void
    {
        $st = StateT::of(fn(int $s) => Id::of([10, $s + 1]));
        $mapped = $st->map($this->idMonad, fn(int $x) => $x * 2);
        $result = $this->runId($mapped, 5);

        $this->assertSame(20, $result[0]);
        $this->assertSame(6, $result[1]);
    }

    // -------------------------------------------------------
    // flatMap
    // -------------------------------------------------------

    public function testFlatMapChainsComputations(): void
    {
        $st = StateT::pure($this->idMonad, 10);
        $result = $st->flatMap(
            $this->idMonad,
            fn(int $a) => StateT::of(fn(int $s) => Id::of([$a + $s, $s + 1])),
        );
        $pair = $this->runId($result, 5);

        $this->assertSame(15, $pair[0]); // 10 + 5
        $this->assertSame(6, $pair[1]);  // 5 + 1
    }

    public function testFlatMapThreadsState(): void
    {
        // Each step increments the state
        $st = StateT::pure($this->idMonad, 'a')
            ->flatMap($this->idMonad, fn(string $a) => StateT::of(fn(int $s) => Id::of([$a . 'b', $s + 1])))
            ->flatMap($this->idMonad, fn(string $a) => StateT::of(fn(int $s) => Id::of([$a . 'c', $s + 1])));

        $pair = $this->runId($st, 0);

        $this->assertSame('abc', $pair[0]);
        $this->assertSame(2, $pair[1]);
    }

    // -------------------------------------------------------
    // mapK — natural transformation on F
    // -------------------------------------------------------

    public function testMapKTransformsOuterEffect(): void
    {
        // Id -> Option via natural transformation
        $st = StateT::pure($this->idMonad, 42);
        $transformed = $st->mapK(fn(Kind $idKind) => Option::some(Id::fix($idKind)->value));

        $optResult = $transformed->run(0);
        $opt = Option::fix($optResult);
        $this->assertInstanceOf(Some::class, $opt);
        $this->assertSame([42, 0], $opt->getOrElse(null));
    }

    // -------------------------------------------------------
    // StateTInstances — Monad
    // -------------------------------------------------------

    public function testInstancesPure(): void
    {
        $instances = new StateTInstances($this->idMonad);
        $st = StateT::fix($instances->pure(42));
        $result = $this->runId($st, 0);

        $this->assertSame(42, $result[0]);
        $this->assertSame(0, $result[1]);
    }

    public function testInstancesMap(): void
    {
        $instances = new StateTInstances($this->idMonad);
        $st = $instances->pure(10);
        $mapped = $instances->map($st, fn(int $x) => $x * 3);
        $result = $this->runId(StateT::fix($mapped), 0);

        $this->assertSame(30, $result[0]);
    }

    public function testInstancesFlatMap(): void
    {
        $instances = new StateTInstances($this->idMonad);
        $st = $instances->pure(10);
        $result = $instances->flatMap(
            $st,
            fn(int $x) => StateT::of(fn(int $s) => Id::of([$x + 7, $s])),
        );
        $pair = $this->runId(StateT::fix($result), 0);

        $this->assertSame(17, $pair[0]);
    }

    public function testInstancesFlatten(): void
    {
        $instances = new StateTInstances($this->idMonad);
        $inner = StateT::pure($this->idMonad, 42);
        $outer = StateT::pure($this->idMonad, $inner);

        $result = $instances->flatten($outer);
        $pair = $this->runId(StateT::fix($result), 0);

        $this->assertSame(42, $pair[0]);
    }

    public function testInstancesAp(): void
    {
        $instances = new StateTInstances($this->idMonad);
        $ff = StateT::pure($this->idMonad, fn(int $x) => $x * 2);
        $fa = $instances->pure(21);

        $result = $instances->ap($ff, $fa);
        $pair = $this->runId(StateT::fix($result), 0);

        $this->assertSame(42, $pair[0]);
    }

    public function testInstancesMap2(): void
    {
        $instances = new StateTInstances($this->idMonad);
        $fa = $instances->pure(10);
        $fb = $instances->pure(20);

        $result = $instances->map2($fa, $fb, fn(int $a, int $b) => $a + $b);
        $pair = $this->runId(StateT::fix($result), 0);

        $this->assertSame(30, $pair[0]);
    }

    public function testInstancesImap(): void
    {
        $instances = new StateTInstances($this->idMonad);
        $st = $instances->pure(42);
        $result = $instances->imap($st, fn(int $x) => (string) $x, fn(string $s) => (int) $s);
        $pair = $this->runId(StateT::fix($result), 0);

        $this->assertSame('42', $pair[0]);
    }

    // -------------------------------------------------------
    // Monad laws via Instances
    // -------------------------------------------------------

    public function testMonadLeftIdentity(): void
    {
        // flatMap(pure(a), f) === f(a)
        $instances = new StateTInstances($this->idMonad);
        $a = 42;
        $f = fn(int $x) => StateT::pure($this->idMonad, $x * 2);

        $lhs = $instances->flatMap($instances->pure($a), $f);
        $rhs = $f($a);

        $this->assertSame(
            $this->runId(StateT::fix($lhs), 0),
            $this->runId(StateT::fix($rhs), 0),
        );
    }

    public function testMonadRightIdentity(): void
    {
        // flatMap(fa, pure) === fa
        $instances = new StateTInstances($this->idMonad);
        $fa = $instances->pure(42);

        $lhs = $instances->flatMap($fa, fn(mixed $a) => $instances->pure($a));

        $this->assertSame(
            $this->runId(StateT::fix($lhs), 0),
            $this->runId(StateT::fix($fa), 0),
        );
    }

    public function testMonadAssociativity(): void
    {
        // flatMap(flatMap(fa, f), g) === flatMap(fa, a => flatMap(f(a), g))
        $instances = new StateTInstances($this->idMonad);
        $fa = $instances->pure(5);
        $f = fn(int $x) => StateT::pure($this->idMonad, $x * 2);
        $g = fn(int $x) => StateT::pure($this->idMonad, $x + 3);

        $lhs = $instances->flatMap($instances->flatMap($fa, $f), $g);
        $rhs = $instances->flatMap($fa, fn(int $a) => $instances->flatMap($f($a), $g));

        $this->assertSame(
            $this->runId(StateT::fix($lhs), 0),
            $this->runId(StateT::fix($rhs), 0),
        );
    }

    // -------------------------------------------------------
    // State operations: get/set/modify combinations
    // -------------------------------------------------------

    public function testGetThenModify(): void
    {
        $instances = new StateTInstances($this->idMonad);

        // get the state, then modify it based on the value
        $st = $instances->flatMap(
            StateT::get($this->idMonad),
            fn(int $s) => StateT::modify($this->idMonad, fn(int $x) => $x + $s),
        );

        $pair = $this->runId(StateT::fix($st), 10);

        $this->assertNull($pair[0]);
        $this->assertSame(20, $pair[1]); // 10 + 10
    }

    public function testSetThenGet(): void
    {
        $instances = new StateTInstances($this->idMonad);

        $st = $instances->flatMap(
            StateT::set($this->idMonad, 42),
            fn(mixed $_) => StateT::get($this->idMonad),
        );

        $pair = $this->runId(StateT::fix($st), 0);

        $this->assertSame(42, $pair[0]);
        $this->assertSame(42, $pair[1]);
    }

    public function testModifyThenInspect(): void
    {
        $instances = new StateTInstances($this->idMonad);

        $st = $instances->flatMap(
            StateT::modify($this->idMonad, fn(int $s) => $s * 3),
            fn(mixed $_) => StateT::inspect($this->idMonad, fn(int $s) => "state is $s"),
        );

        $pair = $this->runId(StateT::fix($st), 7);

        $this->assertSame('state is 21', $pair[0]);
        $this->assertSame(21, $pair[1]);
    }

    // -------------------------------------------------------
    // Counter example: incrementing state
    // -------------------------------------------------------

    public function testCounterIncrement(): void
    {
        $instances = new StateTInstances($this->idMonad);

        $increment = StateT::modify($this->idMonad, fn(int $n) => $n + 1);

        // increment 3 times and then get the state
        $st = $instances->flatMap(
            $increment,
            fn(mixed $_) => $instances->flatMap(
                $increment,
                fn(mixed $_) => $instances->flatMap(
                    $increment,
                    fn(mixed $_) => StateT::get($this->idMonad),
                ),
            ),
        );

        $pair = $this->runId(StateT::fix($st), 0);

        $this->assertSame(3, $pair[0]);
        $this->assertSame(3, $pair[1]);
    }

    public function testCounterWithValueAccumulation(): void
    {
        $instances = new StateTInstances($this->idMonad);

        // Each step: increment counter (state) and return current step label
        $step = fn(string $label) => StateT::of(
            fn(int $s) => Id::of([$label, $s + 1]),
        );

        $st = $instances->flatMap(
            $step('a'),
            fn(string $a) => $instances->flatMap(
                $step('b'),
                fn(string $b) => $instances->map(
                    $step('c'),
                    fn(string $c) => "$a-$b-$c",
                ),
            ),
        );

        $pair = $this->runId(StateT::fix($st), 0);

        $this->assertSame('a-b-c', $pair[0]);
        $this->assertSame(3, $pair[1]);
    }

    // -------------------------------------------------------
    // tailRecM
    // -------------------------------------------------------

    public function testInstancesTailRecM(): void
    {
        $instances = new StateTInstances($this->idMonad);

        // Count from 0 to 100 using tailRecM, accumulating state
        $result = $instances->tailRecM(0, function (int $n) {
            if ($n >= 100) {
                return StateT::pure($this->idMonad, ['right', $n]);
            }
            return StateT::pure($this->idMonad, ['left', $n + 1]);
        });

        $pair = $this->runId(StateT::fix($result), 'initial');

        $this->assertSame(100, $pair[0]);
        $this->assertSame('initial', $pair[1]);
    }

    public function testTailRecMWithStateModification(): void
    {
        $instances = new StateTInstances($this->idMonad);

        // Sum from 1 to 10 by accumulating in state
        $result = $instances->tailRecM(1, function (int $n) {
            if ($n > 10) {
                return StateT::of(fn(int $s) => Id::of([['right', $s], $s]));
            }
            return StateT::of(fn(int $s) => Id::of([['left', $n + 1], $s + $n]));
        });

        $pair = $this->runId(StateT::fix($result), 0);

        $this->assertSame(55, $pair[0]); // sum 1..10
        $this->assertSame(55, $pair[1]);
    }

    // -------------------------------------------------------
    // Integration with Option monad
    // -------------------------------------------------------

    public function testWithOptionBase(): void
    {
        $st = StateT::pure($this->optionMonad, 42);
        $result = $st->run(0);

        $opt = Option::fix($result);
        $this->assertInstanceOf(Some::class, $opt);
        $this->assertSame([42, 0], $opt->getOrElse(null));
    }

    public function testWithOptionBaseRunA(): void
    {
        $st = StateT::pure($this->optionMonad, 42);
        $result = $st->runA($this->optionMonad, 0);

        $opt = Option::fix($result);
        $this->assertInstanceOf(Some::class, $opt);
        $this->assertSame(42, $opt->getOrElse(null));
    }

    public function testWithOptionBaseRunS(): void
    {
        $st = StateT::modify($this->optionMonad, fn(int $s) => $s + 10);
        $result = $st->runS($this->optionMonad, 5);

        $opt = Option::fix($result);
        $this->assertInstanceOf(Some::class, $opt);
        $this->assertSame(15, $opt->getOrElse(null));
    }

    public function testWithOptionBaseNoneShortCircuits(): void
    {
        // A computation that produces None in the middle
        $instances = new StateTInstances($this->optionMonad);

        $noneStep = StateT::of(fn(mixed $s) => Option::none());
        $st = $instances->flatMap(
            StateT::pure($this->optionMonad, 10),
            fn(int $_) => $noneStep,
        );

        $result = StateT::fix($st)->run(0);
        $this->assertInstanceOf(None::class, Option::fix($result));
    }

    // -------------------------------------------------------
    // Edge cases
    // -------------------------------------------------------

    public function testWithNullValue(): void
    {
        $st = StateT::pure($this->idMonad, null);
        $pair = $this->runId($st, 0);

        $this->assertNull($pair[0]);
        $this->assertSame(0, $pair[1]);
    }

    public function testWithNullState(): void
    {
        $st = StateT::set($this->idMonad, null);
        $pair = $this->runId($st, 42);

        $this->assertNull($pair[0]);
        $this->assertNull($pair[1]);
    }

    public function testMapPreservesStateThroughMultipleOperations(): void
    {
        $instances = new StateTInstances($this->idMonad);

        $st = $instances->map(
            $instances->map(
                StateT::of(fn(int $s) => Id::of([1, $s + 10])),
                fn(int $x) => $x + 1,
            ),
            fn(int $x) => $x * 10,
        );

        $pair = $this->runId(StateT::fix($st), 0);

        $this->assertSame(20, $pair[0]);  // (1 + 1) * 10
        $this->assertSame(10, $pair[1]);  // 0 + 10
    }
}
