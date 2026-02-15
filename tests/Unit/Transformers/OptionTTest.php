<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Transformers;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Data\Either;
use Phpurr\Cats\Data\Left;
use Phpurr\Cats\Data\Right;
use Phpurr\Cats\Data\Id;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Some;
use Phpurr\Cats\Data\None;
use Phpurr\Cats\Data\Instances\IdInstances;
use Phpurr\Cats\Data\Instances\OptionInstances;
use Phpurr\Cats\Transformers\OptionT;
use Phpurr\Cats\Transformers\OptionTKind;
use Phpurr\Cats\Transformers\EitherT;
use Phpurr\Cats\Transformers\Instances\OptionTInstances;

final class OptionTTest extends TestCase
{
    private IdInstances $idMonad;
    private OptionInstances $optionMonad;

    protected function setUp(): void
    {
        $this->idMonad = new IdInstances();
        $this->optionMonad = new OptionInstances();
    }

    // -------------------------------------------------------
    // Construction
    // -------------------------------------------------------

    public function testOfWrapsKindOfOption(): void
    {
        $inner = Id::of(Option::some(42));
        $ot = OptionT::of($inner);

        $this->assertInstanceOf(OptionT::class, $ot);
        $this->assertInstanceOf(Kind::class, $ot);
    }

    public function testSomeLiftsValueIntoFAndOption(): void
    {
        $ot = OptionT::some($this->idMonad, 42);
        $inner = Id::fix($ot->value());

        $option = Option::fix($inner->value);
        $this->assertInstanceOf(Some::class, $option);
        $this->assertSame(42, $option->getOrElse(null));
    }

    public function testNoneLiftsEmptyIntoFAndOption(): void
    {
        $ot = OptionT::none($this->idMonad);
        $inner = Id::fix($ot->value());

        $option = Option::fix($inner->value);
        $this->assertInstanceOf(None::class, $option);
    }

    public function testFromOptionSome(): void
    {
        $option = Option::some(42);
        $ot = OptionT::fromOption($this->idMonad, $option);
        $inner = Id::fix($ot->value());

        $this->assertSame(42, Option::fix($inner->value)->getOrElse(null));
    }

    public function testFromOptionNone(): void
    {
        $option = Option::none();
        $ot = OptionT::fromOption($this->idMonad, $option);
        $inner = Id::fix($ot->value());

        $this->assertInstanceOf(None::class, Option::fix($inner->value));
    }

    public function testLiftFLiftsKindFAIntoOptionTAsSome(): void
    {
        $fa = Id::of(42);
        $ot = OptionT::liftF($this->idMonad, $fa);
        $inner = Id::fix($ot->value());

        $option = Option::fix($inner->value);
        $this->assertInstanceOf(Some::class, $option);
        $this->assertSame(42, $option->getOrElse(null));
    }

    public function testValueUnwrapsToKindOfOption(): void
    {
        $inner = Id::of(Option::some(42));
        $ot = OptionT::of($inner);

        $this->assertInstanceOf(Kind::class, $ot->value());
        $unwrapped = Id::fix($ot->value());
        $this->assertSame(42, Option::fix($unwrapped->value)->getOrElse(null));
    }

    public function testFixDowncasts(): void
    {
        $ot = OptionT::some($this->idMonad, 42);
        /** @var Kind $kind */
        $kind = $ot;
        $fixed = OptionT::fix($kind);
        $this->assertInstanceOf(OptionT::class, $fixed);
    }

    public function testBrand(): void
    {
        $this->assertSame(OptionTKind::class, OptionT::brand());
    }

    // -------------------------------------------------------
    // map
    // -------------------------------------------------------

    public function testMapOverSomeValue(): void
    {
        $ot = OptionT::some($this->idMonad, 10);
        $mapped = $ot->map($this->idMonad, fn(int $x) => $x * 2);

        $result = Option::fix(Id::fix($mapped->value())->value);
        $this->assertSame(20, $result->getOrElse(null));
    }

    public function testMapOverNoneDoesNothing(): void
    {
        $ot = OptionT::none($this->idMonad);
        $mapped = $ot->map($this->idMonad, fn(int $x) => $x * 2);

        $result = Option::fix(Id::fix($mapped->value())->value);
        $this->assertInstanceOf(None::class, $result);
    }

    // -------------------------------------------------------
    // flatMap
    // -------------------------------------------------------

    public function testFlatMapSome(): void
    {
        $ot = OptionT::some($this->idMonad, 10);
        $result = $ot->flatMap(
            $this->idMonad,
            fn(int $x) => OptionT::some($this->idMonad, $x + 5),
        );

        $option = Option::fix(Id::fix($result->value())->value);
        $this->assertSame(15, $option->getOrElse(null));
    }

    public function testFlatMapNoneShortCircuits(): void
    {
        $ot = OptionT::none($this->idMonad);
        $called = false;
        $result = $ot->flatMap(
            $this->idMonad,
            function (int $x) use (&$called) {
                $called = true;
                return OptionT::some($this->idMonad, $x + 5);
            },
        );

        $this->assertFalse($called);
        $option = Option::fix(Id::fix($result->value())->value);
        $this->assertInstanceOf(None::class, $option);
    }

    public function testFlatMapChaining(): void
    {
        $ot = OptionT::some($this->idMonad, 5);
        $result = $ot
            ->flatMap($this->idMonad, fn(int $x) => OptionT::some($this->idMonad, $x * 2))
            ->flatMap($this->idMonad, fn(int $x) => OptionT::some($this->idMonad, $x + 3));

        $option = Option::fix(Id::fix($result->value())->value);
        $this->assertSame(13, $option->getOrElse(null));
    }

    public function testFlatMapChainingShortCircuitsOnNone(): void
    {
        $ot = OptionT::some($this->idMonad, 5);
        $result = $ot
            ->flatMap($this->idMonad, fn(int $x) => OptionT::none($this->idMonad))
            ->flatMap($this->idMonad, fn(int $x) => OptionT::some($this->idMonad, $x + 100));

        $option = Option::fix(Id::fix($result->value())->value);
        $this->assertInstanceOf(None::class, $option);
    }

    // -------------------------------------------------------
    // flatMapF
    // -------------------------------------------------------

    public function testFlatMapFSome(): void
    {
        $ot = OptionT::some($this->idMonad, 10);
        $result = $ot->flatMapF(
            $this->idMonad,
            fn(int $x) => Id::of(Option::some($x + 5)),
        );

        $option = Option::fix(Id::fix($result->value())->value);
        $this->assertSame(15, $option->getOrElse(null));
    }

    public function testFlatMapFNone(): void
    {
        $ot = OptionT::none($this->idMonad);
        $result = $ot->flatMapF(
            $this->idMonad,
            fn(int $x) => Id::of(Option::some($x + 5)),
        );

        $option = Option::fix(Id::fix($result->value())->value);
        $this->assertInstanceOf(None::class, $option);
    }

    // -------------------------------------------------------
    // fold
    // -------------------------------------------------------

    public function testFoldSome(): void
    {
        $ot = OptionT::some($this->idMonad, 42);
        $result = $ot->fold(
            $this->idMonad,
            fn() => 'empty',
            fn(int $a) => "value: $a",
        );

        $this->assertSame('value: 42', Id::fix($result)->value);
    }

    public function testFoldNone(): void
    {
        $ot = OptionT::none($this->idMonad);
        $result = $ot->fold(
            $this->idMonad,
            fn() => 'empty',
            fn(int $a) => "value: $a",
        );

        $this->assertSame('empty', Id::fix($result)->value);
    }

    // -------------------------------------------------------
    // getOrElse
    // -------------------------------------------------------

    public function testGetOrElseSome(): void
    {
        $ot = OptionT::some($this->idMonad, 42);
        $result = $ot->getOrElse($this->idMonad, 0);

        $this->assertSame(42, Id::fix($result)->value);
    }

    public function testGetOrElseNone(): void
    {
        $ot = OptionT::none($this->idMonad);
        $result = $ot->getOrElse($this->idMonad, 0);

        $this->assertSame(0, Id::fix($result)->value);
    }

    // -------------------------------------------------------
    // getOrElseF
    // -------------------------------------------------------

    public function testGetOrElseFSome(): void
    {
        $ot = OptionT::some($this->idMonad, 42);
        $result = $ot->getOrElseF($this->idMonad, fn() => Id::of(0));

        $this->assertSame(42, Id::fix($result)->value);
    }

    public function testGetOrElseFNone(): void
    {
        $ot = OptionT::none($this->idMonad);
        $result = $ot->getOrElseF($this->idMonad, fn() => Id::of(99));

        $this->assertSame(99, Id::fix($result)->value);
    }

    public function testGetOrElseFIsLazy(): void
    {
        $ot = OptionT::some($this->idMonad, 42);
        $called = false;
        $result = $ot->getOrElseF($this->idMonad, function () use (&$called) {
            $called = true;
            return Id::of(0);
        });

        $this->assertFalse($called);
        $this->assertSame(42, Id::fix($result)->value);
    }

    // -------------------------------------------------------
    // mapK — natural transformation on F
    // -------------------------------------------------------

    public function testMapKTransformsOuterEffect(): void
    {
        // Id -> Option via natural transformation
        $ot = OptionT::some($this->idMonad, 42);
        $transformed = $ot->mapK(fn(Kind $idKind) => Option::some(Id::fix($idKind)->value));

        $outerOption = Option::fix($transformed->value());
        $this->assertInstanceOf(Some::class, $outerOption);
        $innerOption = Option::fix($outerOption->getOrElse(null));
        $this->assertInstanceOf(Some::class, $innerOption);
        $this->assertSame(42, $innerOption->getOrElse(null));
    }

    // -------------------------------------------------------
    // isDefined
    // -------------------------------------------------------

    public function testIsDefinedSome(): void
    {
        $ot = OptionT::some($this->idMonad, 42);
        $result = $ot->isDefined($this->idMonad);

        $this->assertTrue(Id::fix($result)->value);
    }

    public function testIsDefinedNone(): void
    {
        $ot = OptionT::none($this->idMonad);
        $result = $ot->isDefined($this->idMonad);

        $this->assertFalse(Id::fix($result)->value);
    }

    // -------------------------------------------------------
    // toEitherT
    // -------------------------------------------------------

    public function testToEitherTSome(): void
    {
        $ot = OptionT::some($this->idMonad, 42);
        $et = $ot->toEitherT($this->idMonad, 'was none');

        $this->assertInstanceOf(EitherT::class, $et);
        $either = Either::fix(Id::fix($et->value())->value);
        $this->assertInstanceOf(Right::class, $either);
        $this->assertSame(42, $either->getOrElse(null));
    }

    public function testToEitherTNone(): void
    {
        $ot = OptionT::none($this->idMonad);
        $et = $ot->toEitherT($this->idMonad, 'was none');

        $either = Either::fix(Id::fix($et->value())->value);
        $this->assertInstanceOf(Left::class, $either);
        $this->assertSame('was none', $either->swap()->getOrElse(null));
    }

    // -------------------------------------------------------
    // OptionTInstances — Monad
    // -------------------------------------------------------

    public function testInstancesPure(): void
    {
        $instances = new OptionTInstances($this->idMonad);
        $ot = OptionT::fix($instances->pure(42));

        $option = Option::fix(Id::fix($ot->value())->value);
        $this->assertInstanceOf(Some::class, $option);
        $this->assertSame(42, $option->getOrElse(null));
    }

    public function testInstancesMap(): void
    {
        $instances = new OptionTInstances($this->idMonad);
        $ot = $instances->pure(10);
        $mapped = $instances->map($ot, fn(int $x) => $x * 3);

        $option = Option::fix(Id::fix(OptionT::fix($mapped)->value())->value);
        $this->assertSame(30, $option->getOrElse(null));
    }

    public function testInstancesFlatMap(): void
    {
        $instances = new OptionTInstances($this->idMonad);
        $ot = $instances->pure(10);
        $result = $instances->flatMap(
            $ot,
            fn(int $x) => OptionT::some($this->idMonad, $x + 7),
        );

        $option = Option::fix(Id::fix(OptionT::fix($result)->value())->value);
        $this->assertSame(17, $option->getOrElse(null));
    }

    public function testInstancesFlatten(): void
    {
        $instances = new OptionTInstances($this->idMonad);
        $inner = OptionT::some($this->idMonad, 42);
        $outer = OptionT::some($this->idMonad, $inner);

        $result = $instances->flatten($outer);

        $option = Option::fix(Id::fix(OptionT::fix($result)->value())->value);
        $this->assertSame(42, $option->getOrElse(null));
    }

    public function testInstancesAp(): void
    {
        $instances = new OptionTInstances($this->idMonad);
        $ff = OptionT::some($this->idMonad, fn(int $x) => $x * 2);
        $fa = $instances->pure(21);

        $result = $instances->ap($ff, $fa);

        $option = Option::fix(Id::fix(OptionT::fix($result)->value())->value);
        $this->assertSame(42, $option->getOrElse(null));
    }

    public function testInstancesMap2(): void
    {
        $instances = new OptionTInstances($this->idMonad);
        $fa = $instances->pure(10);
        $fb = $instances->pure(20);

        $result = $instances->map2($fa, $fb, fn(int $a, int $b) => $a + $b);

        $option = Option::fix(Id::fix(OptionT::fix($result)->value())->value);
        $this->assertSame(30, $option->getOrElse(null));
    }

    // -------------------------------------------------------
    // OptionTInstances — MonadError
    // -------------------------------------------------------

    public function testInstancesRaiseError(): void
    {
        $instances = new OptionTInstances($this->idMonad);
        $ot = OptionT::fix($instances->raiseError(null));

        $option = Option::fix(Id::fix($ot->value())->value);
        $this->assertInstanceOf(None::class, $option);
    }

    public function testInstancesHandleErrorWithRecovery(): void
    {
        $instances = new OptionTInstances($this->idMonad);
        $failed = $instances->raiseError(null);

        $recovered = $instances->handleErrorWith(
            $failed,
            fn(mixed $e) => OptionT::some($this->idMonad, 'recovered'),
        );

        $option = Option::fix(Id::fix(OptionT::fix($recovered)->value())->value);
        $this->assertSame('recovered', $option->getOrElse(null));
    }

    public function testInstancesHandleErrorWithNoErrorToHandle(): void
    {
        $instances = new OptionTInstances($this->idMonad);
        $success = $instances->pure(42);

        $result = $instances->handleErrorWith(
            $success,
            fn(mixed $e) => OptionT::some($this->idMonad, 0),
        );

        $option = Option::fix(Id::fix(OptionT::fix($result)->value())->value);
        $this->assertSame(42, $option->getOrElse(null));
    }

    public function testInstancesHandleError(): void
    {
        $instances = new OptionTInstances($this->idMonad);
        $failed = $instances->raiseError(null);

        $recovered = $instances->handleError(
            $failed,
            fn(mixed $e) => 'fixed',
        );

        $option = Option::fix(Id::fix(OptionT::fix($recovered)->value())->value);
        $this->assertSame('fixed', $option->getOrElse(null));
    }

    public function testInstancesAttemptSuccess(): void
    {
        $instances = new OptionTInstances($this->idMonad);
        $success = $instances->pure(42);

        $attempted = $instances->attempt($success);
        $option = Option::fix(Id::fix(OptionT::fix($attempted)->value())->value);

        // attempt wraps the result: Some(Right(42))
        $this->assertInstanceOf(Some::class, $option);
        $either = Either::fix($option->getOrElse(null));
        $this->assertInstanceOf(Right::class, $either);
        $this->assertSame(42, $either->getOrElse(null));
    }

    public function testInstancesAttemptFailure(): void
    {
        $instances = new OptionTInstances($this->idMonad);
        $failed = $instances->raiseError(null);

        $attempted = $instances->attempt($failed);
        $option = Option::fix(Id::fix(OptionT::fix($attempted)->value())->value);

        // attempt converts None to Some(Left(null))
        $this->assertInstanceOf(Some::class, $option);
        $either = Either::fix($option->getOrElse(null));
        $this->assertInstanceOf(Left::class, $either);
    }

    public function testInstancesEnsureSuccess(): void
    {
        $instances = new OptionTInstances($this->idMonad);
        $ot = $instances->pure(42);

        $result = $instances->ensure($ot, null, fn(int $x) => $x > 10);

        $option = Option::fix(Id::fix(OptionT::fix($result)->value())->value);
        $this->assertSame(42, $option->getOrElse(null));
    }

    public function testInstancesEnsureFailure(): void
    {
        $instances = new OptionTInstances($this->idMonad);
        $ot = $instances->pure(5);

        $result = $instances->ensure($ot, null, fn(int $x) => $x > 10);

        $option = Option::fix(Id::fix(OptionT::fix($result)->value())->value);
        $this->assertInstanceOf(None::class, $option);
    }

    // -------------------------------------------------------
    // OptionTInstances with Option base monad
    // -------------------------------------------------------

    public function testOptionInstancesPure(): void
    {
        $instances = new OptionTInstances($this->optionMonad);
        $ot = OptionT::fix($instances->pure(42));

        $outerOpt = Option::fix($ot->value());
        $this->assertInstanceOf(Some::class, $outerOpt);
        $innerOpt = Option::fix($outerOpt->getOrElse(null));
        $this->assertInstanceOf(Some::class, $innerOpt);
        $this->assertSame(42, $innerOpt->getOrElse(null));
    }

    public function testOptionInstancesFlatMapThroughNone(): void
    {
        $instances = new OptionTInstances($this->optionMonad);
        // Outer Option is None — flatMap should produce None at the F level
        $noneOT = OptionT::of(Option::none());

        $result = $instances->flatMap(
            $noneOT,
            fn(int $x) => OptionT::some($this->optionMonad, $x * 2),
        );

        $outerOpt = Option::fix(OptionT::fix($result)->value());
        $this->assertInstanceOf(None::class, $outerOpt);
    }

    public function testOptionInstancesHandleErrorRecovery(): void
    {
        $instances = new OptionTInstances($this->optionMonad);
        $noneOT = OptionT::none($this->optionMonad);

        $recovered = $instances->handleErrorWith(
            $noneOT,
            fn(mixed $e) => OptionT::some($this->optionMonad, 'recovered'),
        );

        $outerOpt = Option::fix(OptionT::fix($recovered)->value());
        $this->assertInstanceOf(Some::class, $outerOpt);
        $innerOpt = Option::fix($outerOpt->getOrElse(null));
        $this->assertSame('recovered', $innerOpt->getOrElse(null));
    }

    // -------------------------------------------------------
    // With Option as base monad — more tests
    // -------------------------------------------------------

    public function testWithOptionBaseSomeSome(): void
    {
        // OptionT<Option, Int> = Option<Option<Int>>
        $ot = OptionT::some($this->optionMonad, 42);

        $outerOpt = Option::fix($ot->value());
        $this->assertInstanceOf(Some::class, $outerOpt);
        $innerOpt = Option::fix($outerOpt->getOrElse(null));
        $this->assertSame(42, $innerOpt->getOrElse(null));
    }

    public function testWithOptionBaseNoneSome(): void
    {
        $ot = OptionT::none($this->optionMonad);

        $outerOpt = Option::fix($ot->value());
        $this->assertInstanceOf(Some::class, $outerOpt);
        $innerOpt = Option::fix($outerOpt->getOrElse(null));
        $this->assertInstanceOf(None::class, $innerOpt);
    }

    public function testWithOptionBaseMapOverOuterNone(): void
    {
        $ot = OptionT::of(Option::none());
        $mapped = $ot->map($this->optionMonad, fn(int $x) => $x * 2);

        $outerOpt = Option::fix($mapped->value());
        $this->assertInstanceOf(None::class, $outerOpt);
    }

    public function testWithOptionBaseFlatMapOverOuterNone(): void
    {
        $ot = OptionT::of(Option::none());
        $result = $ot->flatMap(
            $this->optionMonad,
            fn(int $x) => OptionT::some($this->optionMonad, $x * 2),
        );

        $outerOpt = Option::fix($result->value());
        $this->assertInstanceOf(None::class, $outerOpt);
    }

    public function testWithOptionBaseFoldOuterNone(): void
    {
        $ot = OptionT::of(Option::none());
        $result = $ot->fold(
            $this->optionMonad,
            fn() => 'empty',
            fn($a) => 'value',
        );

        $this->assertInstanceOf(None::class, Option::fix($result));
    }

    // -------------------------------------------------------
    // Monad Laws via Instances
    // -------------------------------------------------------

    public function testMonadLeftIdentity(): void
    {
        // flatMap(pure(a), f) === f(a)
        $instances = new OptionTInstances($this->idMonad);
        $a = 42;
        $f = fn(int $x) => OptionT::some($this->idMonad, $x * 2);

        $lhs = $instances->flatMap($instances->pure($a), $f);
        $rhs = $f($a);

        $this->assertSame(
            Option::fix(Id::fix(OptionT::fix($lhs)->value())->value)->getOrElse(null),
            Option::fix(Id::fix(OptionT::fix($rhs)->value())->value)->getOrElse(null),
        );
    }

    public function testMonadRightIdentity(): void
    {
        // flatMap(fa, pure) === fa
        $instances = new OptionTInstances($this->idMonad);
        $fa = $instances->pure(42);

        $lhs = $instances->flatMap($fa, fn(mixed $a) => $instances->pure($a));

        $this->assertSame(
            Option::fix(Id::fix(OptionT::fix($lhs)->value())->value)->getOrElse(null),
            Option::fix(Id::fix(OptionT::fix($fa)->value())->value)->getOrElse(null),
        );
    }

    public function testMonadAssociativity(): void
    {
        // flatMap(flatMap(fa, f), g) === flatMap(fa, a => flatMap(f(a), g))
        $instances = new OptionTInstances($this->idMonad);
        $fa = $instances->pure(5);
        $f = fn(int $x) => OptionT::some($this->idMonad, $x * 2);
        $g = fn(int $x) => OptionT::some($this->idMonad, $x + 3);

        $lhs = $instances->flatMap($instances->flatMap($fa, $f), $g);
        $rhs = $instances->flatMap($fa, fn(int $a) => $instances->flatMap($f($a), $g));

        $this->assertSame(
            Option::fix(Id::fix(OptionT::fix($lhs)->value())->value)->getOrElse(null),
            Option::fix(Id::fix(OptionT::fix($rhs)->value())->value)->getOrElse(null),
        );
    }

    // -------------------------------------------------------
    // imap (Invariant)
    // -------------------------------------------------------

    public function testInstancesImap(): void
    {
        $instances = new OptionTInstances($this->idMonad);
        $ot = $instances->pure(42);
        $result = $instances->imap($ot, fn(int $x) => (string) $x, fn(string $s) => (int) $s);

        $option = Option::fix(Id::fix(OptionT::fix($result)->value())->value);
        $this->assertSame('42', $option->getOrElse(null));
    }

    // -------------------------------------------------------
    // tailRecM
    // -------------------------------------------------------

    public function testInstancesTailRecM(): void
    {
        $instances = new OptionTInstances($this->idMonad);

        // count from 0 to 100
        $result = $instances->tailRecM(0, function (int $n) {
            if ($n >= 100) {
                return OptionT::some($this->idMonad, ['right', $n]);
            }
            return OptionT::some($this->idMonad, ['left', $n + 1]);
        });

        $option = Option::fix(Id::fix(OptionT::fix($result)->value())->value);
        $this->assertSame(100, $option->getOrElse(null));
    }

    public function testInstancesTailRecMNone(): void
    {
        $instances = new OptionTInstances($this->idMonad);

        // Immediately return None
        $result = $instances->tailRecM(0, function (int $n) {
            return OptionT::none($this->idMonad);
        });

        $option = Option::fix(Id::fix(OptionT::fix($result)->value())->value);
        $this->assertInstanceOf(None::class, $option);
    }

    // -------------------------------------------------------
    // Edge cases
    // -------------------------------------------------------

    public function testWithNullValue(): void
    {
        $ot = OptionT::some($this->idMonad, null);
        $option = Option::fix(Id::fix($ot->value())->value);
        $this->assertInstanceOf(Some::class, $option);
        $this->assertNull($option->getOrElse('not null'));
    }

    public function testLiftFWithOption(): void
    {
        $fa = Option::some(42);
        $ot = OptionT::liftF($this->optionMonad, $fa);

        $outerOpt = Option::fix($ot->value());
        $this->assertInstanceOf(Some::class, $outerOpt);
        $innerOpt = Option::fix($outerOpt->getOrElse(null));
        $this->assertSame(42, $innerOpt->getOrElse(null));
    }

    public function testLiftFWithNone(): void
    {
        $fa = Option::none();
        $ot = OptionT::liftF($this->optionMonad, $fa);

        $outerOpt = Option::fix($ot->value());
        $this->assertInstanceOf(None::class, $outerOpt);
    }

    // -------------------------------------------------------
    // Integration: OptionT with Id monad full pipeline
    // -------------------------------------------------------

    public function testFullPipelineWithId(): void
    {
        $instances = new OptionTInstances($this->idMonad);

        // Simulates: Some(5) >>= (x => Some(x * 2)) >>= (x => if x > 8 then Some(x + 1) else None)
        $result = $instances->flatMap(
            $instances->pure(5),
            fn(int $x) => $instances->flatMap(
                OptionT::some($this->idMonad, $x * 2),
                fn(int $y) => $y > 8
                    ? OptionT::some($this->idMonad, $y + 1)
                    : OptionT::none($this->idMonad),
            ),
        );

        $option = Option::fix(Id::fix(OptionT::fix($result)->value())->value);
        $this->assertSame(11, $option->getOrElse(null));
    }

    public function testFullPipelineWithIdShortCircuit(): void
    {
        $instances = new OptionTInstances($this->idMonad);

        // Simulates: Some(3) >>= (x => Some(x * 2)) >>= (x => if x > 8 then Some(x + 1) else None)
        $result = $instances->flatMap(
            $instances->pure(3),
            fn(int $x) => $instances->flatMap(
                OptionT::some($this->idMonad, $x * 2),
                fn(int $y) => $y > 8
                    ? OptionT::some($this->idMonad, $y + 1)
                    : OptionT::none($this->idMonad),
            ),
        );

        $option = Option::fix(Id::fix(OptionT::fix($result)->value())->value);
        $this->assertInstanceOf(None::class, $option);
    }
}
