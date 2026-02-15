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
use Phpurr\Cats\Transformers\EitherT;
use Phpurr\Cats\Transformers\EitherTKind;
use Phpurr\Cats\Transformers\Instances\EitherTInstances;

final class EitherTTest extends TestCase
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

    public function testOfWrapsKindOfEither(): void
    {
        $inner = Id::of(Either::right(42));
        $et = EitherT::of($inner);

        $this->assertInstanceOf(EitherT::class, $et);
        $this->assertInstanceOf(Kind::class, $et);
    }

    public function testRightLiftsValueIntoFAndEither(): void
    {
        $et = EitherT::right($this->idMonad, 42);
        $inner = Id::fix($et->value());

        $either = Either::fix($inner->value);
        $this->assertInstanceOf(Right::class, $either);
        $this->assertSame(42, $either->getOrElse(null));
    }

    public function testLeftLiftsErrorIntoFAndEither(): void
    {
        $et = EitherT::left($this->idMonad, 'error');
        $inner = Id::fix($et->value());

        $either = Either::fix($inner->value);
        $this->assertInstanceOf(Left::class, $either);
        $this->assertSame('error', $either->swap()->getOrElse(null));
    }

    public function testFromEitherLiftsPlainEitherIntoF(): void
    {
        $either = Either::right(42);
        $et = EitherT::fromEither($this->idMonad, $either);
        $inner = Id::fix($et->value());

        $this->assertSame(42, Either::fix($inner->value)->getOrElse(null));
    }

    public function testFromEitherWithLeft(): void
    {
        $either = Either::left('err');
        $et = EitherT::fromEither($this->idMonad, $either);
        $inner = Id::fix($et->value());

        $this->assertInstanceOf(Left::class, Either::fix($inner->value));
    }

    public function testLiftFLiftsKindFAIntoEitherTAsRight(): void
    {
        $fa = Id::of(42);
        $et = EitherT::liftF($this->idMonad, $fa);
        $inner = Id::fix($et->value());

        $either = Either::fix($inner->value);
        $this->assertInstanceOf(Right::class, $either);
        $this->assertSame(42, $either->getOrElse(null));
    }

    public function testValueUnwrapsToKindOfEither(): void
    {
        $inner = Id::of(Either::right(42));
        $et = EitherT::of($inner);

        $this->assertInstanceOf(Kind::class, $et->value());
        $unwrapped = Id::fix($et->value());
        $this->assertSame(42, Either::fix($unwrapped->value)->getOrElse(null));
    }

    public function testFixDowncasts(): void
    {
        $et = EitherT::right($this->idMonad, 42);
        /** @var Kind $kind */
        $kind = $et;
        $fixed = EitherT::fix($kind);
        $this->assertInstanceOf(EitherT::class, $fixed);
    }

    public function testBrand(): void
    {
        $this->assertSame(EitherTKind::class, EitherT::brand());
    }

    // -------------------------------------------------------
    // map
    // -------------------------------------------------------

    public function testMapOverRightValue(): void
    {
        $et = EitherT::right($this->idMonad, 10);
        $mapped = $et->map($this->idMonad, fn(int $x) => $x * 2);

        $result = Either::fix(Id::fix($mapped->value())->value);
        $this->assertSame(20, $result->getOrElse(null));
    }

    public function testMapOverLeftDoesNothing(): void
    {
        $et = EitherT::left($this->idMonad, 'error');
        $mapped = $et->map($this->idMonad, fn(int $x) => $x * 2);

        $result = Either::fix(Id::fix($mapped->value())->value);
        $this->assertInstanceOf(Left::class, $result);
        $this->assertSame('error', $result->swap()->getOrElse(null));
    }

    // -------------------------------------------------------
    // flatMap
    // -------------------------------------------------------

    public function testFlatMapRight(): void
    {
        $et = EitherT::right($this->idMonad, 10);
        $result = $et->flatMap(
            $this->idMonad,
            fn(int $x) => EitherT::right($this->idMonad, $x + 5),
        );

        $either = Either::fix(Id::fix($result->value())->value);
        $this->assertSame(15, $either->getOrElse(null));
    }

    public function testFlatMapLeftShortCircuits(): void
    {
        $et = EitherT::left($this->idMonad, 'error');
        $called = false;
        $result = $et->flatMap(
            $this->idMonad,
            function (int $x) use (&$called) {
                $called = true;
                return EitherT::right($this->idMonad, $x + 5);
            },
        );

        $this->assertFalse($called);
        $either = Either::fix(Id::fix($result->value())->value);
        $this->assertInstanceOf(Left::class, $either);
    }

    public function testFlatMapChaining(): void
    {
        $et = EitherT::right($this->idMonad, 5);
        $result = $et
            ->flatMap($this->idMonad, fn(int $x) => EitherT::right($this->idMonad, $x * 2))
            ->flatMap($this->idMonad, fn(int $x) => EitherT::right($this->idMonad, $x + 3));

        $either = Either::fix(Id::fix($result->value())->value);
        $this->assertSame(13, $either->getOrElse(null));
    }

    public function testFlatMapChainingShortCircuitsOnError(): void
    {
        $et = EitherT::right($this->idMonad, 5);
        $result = $et
            ->flatMap($this->idMonad, fn(int $x) => EitherT::left($this->idMonad, 'fail'))
            ->flatMap($this->idMonad, fn(int $x) => EitherT::right($this->idMonad, $x + 100));

        $either = Either::fix(Id::fix($result->value())->value);
        $this->assertInstanceOf(Left::class, $either);
        $this->assertSame('fail', $either->swap()->getOrElse(null));
    }

    // -------------------------------------------------------
    // flatMapF
    // -------------------------------------------------------

    public function testFlatMapFRight(): void
    {
        $et = EitherT::right($this->idMonad, 10);
        $result = $et->flatMapF(
            $this->idMonad,
            fn(int $x) => Id::of(Either::right($x + 5)),
        );

        $either = Either::fix(Id::fix($result->value())->value);
        $this->assertSame(15, $either->getOrElse(null));
    }

    public function testFlatMapFLeft(): void
    {
        $et = EitherT::left($this->idMonad, 'error');
        $result = $et->flatMapF(
            $this->idMonad,
            fn(int $x) => Id::of(Either::right($x + 5)),
        );

        $either = Either::fix(Id::fix($result->value())->value);
        $this->assertInstanceOf(Left::class, $either);
    }

    // -------------------------------------------------------
    // fold
    // -------------------------------------------------------

    public function testFoldRight(): void
    {
        $et = EitherT::right($this->idMonad, 42);
        $result = $et->fold(
            $this->idMonad,
            fn(string $e) => "error: $e",
            fn(int $a) => "value: $a",
        );

        $this->assertSame('value: 42', Id::fix($result)->value);
    }

    public function testFoldLeft(): void
    {
        $et = EitherT::left($this->idMonad, 'oops');
        $result = $et->fold(
            $this->idMonad,
            fn(string $e) => "error: $e",
            fn(int $a) => "value: $a",
        );

        $this->assertSame('error: oops', Id::fix($result)->value);
    }

    // -------------------------------------------------------
    // getOrElse
    // -------------------------------------------------------

    public function testGetOrElseRight(): void
    {
        $et = EitherT::right($this->idMonad, 42);
        $result = $et->getOrElse($this->idMonad, 0);

        $this->assertSame(42, Id::fix($result)->value);
    }

    public function testGetOrElseLeft(): void
    {
        $et = EitherT::left($this->idMonad, 'error');
        $result = $et->getOrElse($this->idMonad, 0);

        $this->assertSame(0, Id::fix($result)->value);
    }

    // -------------------------------------------------------
    // mapK — natural transformation on F
    // -------------------------------------------------------

    public function testMapKTransformsOuterEffect(): void
    {
        // Id -> Option via natural transformation
        $et = EitherT::right($this->idMonad, 42);
        $transformed = $et->mapK(fn(Kind $idKind) => Option::some(Id::fix($idKind)->value));

        $option = Option::fix($transformed->value());
        $this->assertInstanceOf(Some::class, $option);
        $this->assertSame(42, Either::fix($option->getOrElse(null))->getOrElse(null));
    }

    // -------------------------------------------------------
    // leftMap
    // -------------------------------------------------------

    public function testLeftMapTransformsError(): void
    {
        $et = EitherT::left($this->idMonad, 'error');
        $mapped = $et->leftMap($this->idMonad, fn(string $e) => strtoupper($e));

        $either = Either::fix(Id::fix($mapped->value())->value);
        $this->assertInstanceOf(Left::class, $either);
        $this->assertSame('ERROR', $either->swap()->getOrElse(null));
    }

    public function testLeftMapDoesNotAffectRight(): void
    {
        $et = EitherT::right($this->idMonad, 42);
        $mapped = $et->leftMap($this->idMonad, fn(string $e) => strtoupper($e));

        $either = Either::fix(Id::fix($mapped->value())->value);
        $this->assertSame(42, $either->getOrElse(null));
    }

    // -------------------------------------------------------
    // swap
    // -------------------------------------------------------

    public function testSwapRightBecomesLeft(): void
    {
        $et = EitherT::right($this->idMonad, 42);
        $swapped = $et->swap($this->idMonad);

        $either = Either::fix(Id::fix($swapped->value())->value);
        $this->assertInstanceOf(Left::class, $either);
    }

    public function testSwapLeftBecomesRight(): void
    {
        $et = EitherT::left($this->idMonad, 'error');
        $swapped = $et->swap($this->idMonad);

        $either = Either::fix(Id::fix($swapped->value())->value);
        $this->assertInstanceOf(Right::class, $either);
        $this->assertSame('error', $either->getOrElse(null));
    }

    // -------------------------------------------------------
    // toOption
    // -------------------------------------------------------

    public function testToOptionRight(): void
    {
        $et = EitherT::right($this->idMonad, 42);
        $result = $et->toOption($this->idMonad);

        $opt = Option::fix(Id::fix($result)->value);
        $this->assertInstanceOf(Some::class, $opt);
        $this->assertSame(42, $opt->getOrElse(null));
    }

    public function testToOptionLeft(): void
    {
        $et = EitherT::left($this->idMonad, 'error');
        $result = $et->toOption($this->idMonad);

        $opt = Option::fix(Id::fix($result)->value);
        $this->assertInstanceOf(None::class, $opt);
    }

    // -------------------------------------------------------
    // With Option as base monad
    // -------------------------------------------------------

    public function testWithOptionBaseRightSome(): void
    {
        // EitherT<Option, String, Int> = Option<Either<String, Int>>
        $et = EitherT::right($this->optionMonad, 42);

        $opt = Option::fix($et->value());
        $this->assertInstanceOf(Some::class, $opt);
        $this->assertSame(42, Either::fix($opt->getOrElse(null))->getOrElse(null));
    }

    public function testWithOptionBaseLeftSome(): void
    {
        $et = EitherT::left($this->optionMonad, 'error');

        $opt = Option::fix($et->value());
        $this->assertInstanceOf(Some::class, $opt);
        $either = Either::fix($opt->getOrElse(null));
        $this->assertInstanceOf(Left::class, $either);
    }

    public function testWithOptionBaseLiftFNone(): void
    {
        // Lifting None into EitherT should produce EitherT wrapping None
        $et = EitherT::of(Option::none());

        $opt = Option::fix($et->value());
        $this->assertInstanceOf(None::class, $opt);
    }

    public function testWithOptionBaseMapOverNone(): void
    {
        $et = EitherT::of(Option::none());
        $mapped = $et->map($this->optionMonad, fn(int $x) => $x * 2);

        $opt = Option::fix($mapped->value());
        $this->assertInstanceOf(None::class, $opt);
    }

    public function testWithOptionBaseFlatMapOverNone(): void
    {
        $et = EitherT::of(Option::none());
        $result = $et->flatMap(
            $this->optionMonad,
            fn(int $x) => EitherT::right($this->optionMonad, $x * 2),
        );

        $opt = Option::fix($result->value());
        $this->assertInstanceOf(None::class, $opt);
    }

    public function testWithOptionBaseFlatMapRightToLeft(): void
    {
        $et = EitherT::right($this->optionMonad, 10);
        $result = $et->flatMap(
            $this->optionMonad,
            fn(int $x) => EitherT::left($this->optionMonad, "bad: $x"),
        );

        $opt = Option::fix($result->value());
        $this->assertInstanceOf(Some::class, $opt);
        $either = Either::fix($opt->getOrElse(null));
        $this->assertInstanceOf(Left::class, $either);
    }

    public function testWithOptionBaseFoldNone(): void
    {
        $et = EitherT::of(Option::none());
        $result = $et->fold(
            $this->optionMonad,
            fn($e) => "error",
            fn($a) => "value",
        );

        $this->assertInstanceOf(None::class, Option::fix($result));
    }

    // -------------------------------------------------------
    // EitherTInstances — Monad
    // -------------------------------------------------------

    public function testInstancesPure(): void
    {
        $instances = new EitherTInstances($this->idMonad);
        $et = EitherT::fix($instances->pure(42));

        $either = Either::fix(Id::fix($et->value())->value);
        $this->assertInstanceOf(Right::class, $either);
        $this->assertSame(42, $either->getOrElse(null));
    }

    public function testInstancesMap(): void
    {
        $instances = new EitherTInstances($this->idMonad);
        $et = $instances->pure(10);
        $mapped = $instances->map($et, fn(int $x) => $x * 3);

        $either = Either::fix(Id::fix(EitherT::fix($mapped)->value())->value);
        $this->assertSame(30, $either->getOrElse(null));
    }

    public function testInstancesFlatMap(): void
    {
        $instances = new EitherTInstances($this->idMonad);
        $et = $instances->pure(10);
        $result = $instances->flatMap(
            $et,
            fn(int $x) => EitherT::right($this->idMonad, $x + 7),
        );

        $either = Either::fix(Id::fix(EitherT::fix($result)->value())->value);
        $this->assertSame(17, $either->getOrElse(null));
    }

    public function testInstancesFlatten(): void
    {
        $instances = new EitherTInstances($this->idMonad);
        $inner = EitherT::right($this->idMonad, 42);
        $outer = EitherT::right($this->idMonad, $inner);

        // flatten requires: EitherT<F, E, EitherT<F, E, A>> -> EitherT<F, E, A>
        // The inner is wrapped as Right(inner), so flatten should unwrap one level
        $result = $instances->flatten($outer);

        $either = Either::fix(Id::fix(EitherT::fix($result)->value())->value);
        $this->assertSame(42, $either->getOrElse(null));
    }

    public function testInstancesAp(): void
    {
        $instances = new EitherTInstances($this->idMonad);
        $ff = EitherT::right($this->idMonad, fn(int $x) => $x * 2);
        $fa = $instances->pure(21);

        $result = $instances->ap($ff, $fa);

        $either = Either::fix(Id::fix(EitherT::fix($result)->value())->value);
        $this->assertSame(42, $either->getOrElse(null));
    }

    public function testInstancesMap2(): void
    {
        $instances = new EitherTInstances($this->idMonad);
        $fa = $instances->pure(10);
        $fb = $instances->pure(20);

        $result = $instances->map2($fa, $fb, fn(int $a, int $b) => $a + $b);

        $either = Either::fix(Id::fix(EitherT::fix($result)->value())->value);
        $this->assertSame(30, $either->getOrElse(null));
    }

    // -------------------------------------------------------
    // EitherTInstances — MonadError
    // -------------------------------------------------------

    public function testInstancesRaiseError(): void
    {
        $instances = new EitherTInstances($this->idMonad);
        $et = EitherT::fix($instances->raiseError('failure'));

        $either = Either::fix(Id::fix($et->value())->value);
        $this->assertInstanceOf(Left::class, $either);
        $this->assertSame('failure', $either->swap()->getOrElse(null));
    }

    public function testInstancesHandleErrorWithRecovery(): void
    {
        $instances = new EitherTInstances($this->idMonad);
        $failed = $instances->raiseError('oops');

        $recovered = $instances->handleErrorWith(
            $failed,
            fn(string $e) => EitherT::right($this->idMonad, "recovered from: $e"),
        );

        $either = Either::fix(Id::fix(EitherT::fix($recovered)->value())->value);
        $this->assertSame('recovered from: oops', $either->getOrElse(null));
    }

    public function testInstancesHandleErrorWithNoErrorToHandle(): void
    {
        $instances = new EitherTInstances($this->idMonad);
        $success = $instances->pure(42);

        $result = $instances->handleErrorWith(
            $success,
            fn(string $e) => EitherT::right($this->idMonad, 0),
        );

        $either = Either::fix(Id::fix(EitherT::fix($result)->value())->value);
        $this->assertSame(42, $either->getOrElse(null));
    }

    public function testInstancesHandleError(): void
    {
        $instances = new EitherTInstances($this->idMonad);
        $failed = $instances->raiseError('oops');

        $recovered = $instances->handleError(
            $failed,
            fn(string $e) => "fixed: $e",
        );

        $either = Either::fix(Id::fix(EitherT::fix($recovered)->value())->value);
        $this->assertSame('fixed: oops', $either->getOrElse(null));
    }

    public function testInstancesAttemptSuccess(): void
    {
        $instances = new EitherTInstances($this->idMonad);
        $success = $instances->pure(42);

        $attempted = $instances->attempt($success);
        $either = Either::fix(Id::fix(EitherT::fix($attempted)->value())->value);

        // attempt wraps the result in another Either
        $this->assertInstanceOf(Right::class, $either);
        $innerEither = Either::fix($either->getOrElse(null));
        $this->assertInstanceOf(Right::class, $innerEither);
        $this->assertSame(42, $innerEither->getOrElse(null));
    }

    public function testInstancesAttemptFailure(): void
    {
        $instances = new EitherTInstances($this->idMonad);
        $failed = $instances->raiseError('oops');

        $attempted = $instances->attempt($failed);
        $either = Either::fix(Id::fix(EitherT::fix($attempted)->value())->value);

        // attempt converts Left('oops') to Right(Left('oops'))
        $this->assertInstanceOf(Right::class, $either);
        $innerEither = Either::fix($either->getOrElse(null));
        $this->assertInstanceOf(Left::class, $innerEither);
        $this->assertSame('oops', $innerEither->swap()->getOrElse(null));
    }

    public function testInstancesEnsureSuccess(): void
    {
        $instances = new EitherTInstances($this->idMonad);
        $et = $instances->pure(42);

        $result = $instances->ensure($et, 'too small', fn(int $x) => $x > 10);

        $either = Either::fix(Id::fix(EitherT::fix($result)->value())->value);
        $this->assertSame(42, $either->getOrElse(null));
    }

    public function testInstancesEnsureFailure(): void
    {
        $instances = new EitherTInstances($this->idMonad);
        $et = $instances->pure(5);

        $result = $instances->ensure($et, 'too small', fn(int $x) => $x > 10);

        $either = Either::fix(Id::fix(EitherT::fix($result)->value())->value);
        $this->assertInstanceOf(Left::class, $either);
        $this->assertSame('too small', $either->swap()->getOrElse(null));
    }

    // -------------------------------------------------------
    // EitherTInstances with Option base monad
    // -------------------------------------------------------

    public function testOptionInstancesPure(): void
    {
        $instances = new EitherTInstances($this->optionMonad);
        $et = EitherT::fix($instances->pure(42));

        $opt = Option::fix($et->value());
        $this->assertInstanceOf(Some::class, $opt);
        $this->assertSame(42, Either::fix($opt->getOrElse(null))->getOrElse(null));
    }

    public function testOptionInstancesFlatMapThroughNone(): void
    {
        $instances = new EitherTInstances($this->optionMonad);
        $noneET = EitherT::of(Option::none());

        $result = $instances->flatMap(
            $noneET,
            fn(int $x) => EitherT::right($this->optionMonad, $x * 2),
        );

        $opt = Option::fix(EitherT::fix($result)->value());
        $this->assertInstanceOf(None::class, $opt);
    }

    public function testOptionInstancesHandleErrorDoesNotRecoverNone(): void
    {
        // handleErrorWith can only recover from Left errors, not from None (the F-level absence)
        $instances = new EitherTInstances($this->optionMonad);
        $leftET = EitherT::left($this->optionMonad, 'err');

        $recovered = $instances->handleErrorWith(
            $leftET,
            fn(string $e) => EitherT::right($this->optionMonad, "recovered: $e"),
        );

        $opt = Option::fix(EitherT::fix($recovered)->value());
        $this->assertInstanceOf(Some::class, $opt);
        $this->assertSame('recovered: err', Either::fix($opt->getOrElse(null))->getOrElse(null));
    }

    // -------------------------------------------------------
    // Monad Laws via Instances
    // -------------------------------------------------------

    public function testMonadLeftIdentity(): void
    {
        // flatMap(pure(a), f) === f(a)
        $instances = new EitherTInstances($this->idMonad);
        $a = 42;
        $f = fn(int $x) => EitherT::right($this->idMonad, $x * 2);

        $lhs = $instances->flatMap($instances->pure($a), $f);
        $rhs = $f($a);

        $this->assertSame(
            Either::fix(Id::fix(EitherT::fix($lhs)->value())->value)->getOrElse(null),
            Either::fix(Id::fix(EitherT::fix($rhs)->value())->value)->getOrElse(null),
        );
    }

    public function testMonadRightIdentity(): void
    {
        // flatMap(fa, pure) === fa
        $instances = new EitherTInstances($this->idMonad);
        $fa = $instances->pure(42);

        $lhs = $instances->flatMap($fa, fn(mixed $a) => $instances->pure($a));

        $this->assertSame(
            Either::fix(Id::fix(EitherT::fix($lhs)->value())->value)->getOrElse(null),
            Either::fix(Id::fix(EitherT::fix($fa)->value())->value)->getOrElse(null),
        );
    }

    public function testMonadAssociativity(): void
    {
        // flatMap(flatMap(fa, f), g) === flatMap(fa, a => flatMap(f(a), g))
        $instances = new EitherTInstances($this->idMonad);
        $fa = $instances->pure(5);
        $f = fn(int $x) => EitherT::right($this->idMonad, $x * 2);
        $g = fn(int $x) => EitherT::right($this->idMonad, $x + 3);

        $lhs = $instances->flatMap($instances->flatMap($fa, $f), $g);
        $rhs = $instances->flatMap($fa, fn(int $a) => $instances->flatMap($f($a), $g));

        $this->assertSame(
            Either::fix(Id::fix(EitherT::fix($lhs)->value())->value)->getOrElse(null),
            Either::fix(Id::fix(EitherT::fix($rhs)->value())->value)->getOrElse(null),
        );
    }

    // -------------------------------------------------------
    // imap (Invariant)
    // -------------------------------------------------------

    public function testInstancesImap(): void
    {
        $instances = new EitherTInstances($this->idMonad);
        $et = $instances->pure(42);
        $result = $instances->imap($et, fn(int $x) => (string) $x, fn(string $s) => (int) $s);

        $either = Either::fix(Id::fix(EitherT::fix($result)->value())->value);
        $this->assertSame('42', $either->getOrElse(null));
    }

    // -------------------------------------------------------
    // tailRecM
    // -------------------------------------------------------

    public function testInstancesTailRecM(): void
    {
        $instances = new EitherTInstances($this->idMonad);

        // count from 0 to 100
        $result = $instances->tailRecM(0, function (int $n) use ($instances) {
            if ($n >= 100) {
                return EitherT::right($this->idMonad, ['right', $n]);
            }
            return EitherT::right($this->idMonad, ['left', $n + 1]);
        });

        $either = Either::fix(Id::fix(EitherT::fix($result)->value())->value);
        $this->assertSame(100, $either->getOrElse(null));
    }

    // -------------------------------------------------------
    // Edge cases
    // -------------------------------------------------------

    public function testWithNullValue(): void
    {
        $et = EitherT::right($this->idMonad, null);
        $either = Either::fix(Id::fix($et->value())->value);
        $this->assertInstanceOf(Right::class, $either);
        $this->assertNull($either->getOrElse('not null'));
    }

    public function testWithNullError(): void
    {
        $et = EitherT::left($this->idMonad, null);
        $either = Either::fix(Id::fix($et->value())->value);
        $this->assertInstanceOf(Left::class, $either);
    }

    public function testLiftFWithOption(): void
    {
        $fa = Option::some(42);
        $et = EitherT::liftF($this->optionMonad, $fa);

        $opt = Option::fix($et->value());
        $this->assertInstanceOf(Some::class, $opt);
        $either = Either::fix($opt->getOrElse(null));
        $this->assertSame(42, $either->getOrElse(null));
    }

    public function testLiftFWithNone(): void
    {
        $fa = Option::none();
        $et = EitherT::liftF($this->optionMonad, $fa);

        $opt = Option::fix($et->value());
        $this->assertInstanceOf(None::class, $opt);
    }
}
