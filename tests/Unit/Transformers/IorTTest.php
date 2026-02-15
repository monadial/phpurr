<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Transformers;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Data\Ior;
use Phpurr\Cats\Data\IorLeft;
use Phpurr\Cats\Data\IorRight;
use Phpurr\Cats\Data\IorBoth;
use Phpurr\Cats\Data\Either;
use Phpurr\Cats\Data\Left;
use Phpurr\Cats\Data\Right;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Some;
use Phpurr\Cats\Data\None;
use Phpurr\Cats\Data\Id;
use Phpurr\Cats\Data\Instances\IdInstances;
use Phpurr\Cats\Data\Instances\OptionInstances;
use Phpurr\Cats\Transformers\IorT;
use Phpurr\Cats\Transformers\IorTKind;
use Phpurr\Cats\Transformers\EitherT;
use Phpurr\Cats\Transformers\OptionT;
use Phpurr\Cats\Transformers\Instances\IorTInstances;

final class IorTTest extends TestCase
{
    private IdInstances $idMonad;
    private OptionInstances $optionMonad;

    /** @var callable(string, string): string */
    private $combine;

    protected function setUp(): void
    {
        $this->idMonad = new IdInstances();
        $this->optionMonad = new OptionInstances();
        $this->combine = fn(string $a, string $b) => $a . $b;
    }

    // Helper to extract the Ior from an IorT<Id, A, B>
    private function extractIor(IorT $iorT): Ior
    {
        return Ior::fix(Id::fix($iorT->value())->value);
    }

    // -------------------------------------------------------
    // Construction
    // -------------------------------------------------------

    public function testOfWrapsKindOfIor(): void
    {
        $inner = Id::of(Ior::right(42));
        $iorT = IorT::of($inner);

        $this->assertInstanceOf(IorT::class, $iorT);
        $this->assertInstanceOf(Kind::class, $iorT);
    }

    public function testRightLiftsValueIntoFAndIor(): void
    {
        $iorT = IorT::right($this->idMonad, 42);
        $ior = $this->extractIor($iorT);

        $this->assertInstanceOf(IorRight::class, $ior);
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testLeftLiftsErrorIntoFAndIor(): void
    {
        $iorT = IorT::left($this->idMonad, 'error');
        $ior = $this->extractIor($iorT);

        $this->assertInstanceOf(IorLeft::class, $ior);
        $this->assertSame('error', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a));
    }

    public function testBothLiftsBothValuesIntoFAndIor(): void
    {
        $iorT = IorT::both($this->idMonad, 'warning', 42);
        $ior = $this->extractIor($iorT);

        $this->assertInstanceOf(IorBoth::class, $ior);
        $this->assertSame('warning', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a));
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testFromIorLiftsPlainIorIntoF(): void
    {
        $ior = Ior::both('warn', 42);
        $iorT = IorT::fromIor($this->idMonad, $ior);
        $result = $this->extractIor($iorT);

        $this->assertInstanceOf(IorBoth::class, $result);
        $this->assertSame(42, $result->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testFromIorWithRight(): void
    {
        $ior = Ior::right(42);
        $iorT = IorT::fromIor($this->idMonad, $ior);

        $this->assertInstanceOf(IorRight::class, $this->extractIor($iorT));
    }

    public function testFromIorWithLeft(): void
    {
        $ior = Ior::left('err');
        $iorT = IorT::fromIor($this->idMonad, $ior);

        $this->assertInstanceOf(IorLeft::class, $this->extractIor($iorT));
    }

    public function testLiftFLiftsKindFBIntoIorTAsRight(): void
    {
        $fb = Id::of(42);
        $iorT = IorT::liftF($this->idMonad, $fb);
        $ior = $this->extractIor($iorT);

        $this->assertInstanceOf(IorRight::class, $ior);
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testValueUnwrapsToKindOfIor(): void
    {
        $inner = Id::of(Ior::right(42));
        $iorT = IorT::of($inner);

        $this->assertInstanceOf(Kind::class, $iorT->value());
        $unwrapped = Id::fix($iorT->value());
        $ior = Ior::fix($unwrapped->value);
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testFixDowncasts(): void
    {
        $iorT = IorT::right($this->idMonad, 42);
        /** @var Kind $kind */
        $kind = $iorT;
        $fixed = IorT::fix($kind);
        $this->assertInstanceOf(IorT::class, $fixed);
    }

    public function testBrand(): void
    {
        $this->assertSame(IorTKind::class, IorT::brand());
    }

    // -------------------------------------------------------
    // map
    // -------------------------------------------------------

    public function testMapOverRightValue(): void
    {
        $iorT = IorT::right($this->idMonad, 10);
        $mapped = $iorT->map($this->idMonad, fn(int $x) => $x * 2);

        $ior = $this->extractIor($mapped);
        $this->assertInstanceOf(IorRight::class, $ior);
        $this->assertSame(20, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testMapOverLeftDoesNothing(): void
    {
        $iorT = IorT::left($this->idMonad, 'error');
        $mapped = $iorT->map($this->idMonad, fn(int $x) => $x * 2);

        $ior = $this->extractIor($mapped);
        $this->assertInstanceOf(IorLeft::class, $ior);
        $this->assertSame('error', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a));
    }

    public function testMapOverBothMapsRightPreservesLeft(): void
    {
        $iorT = IorT::both($this->idMonad, 'warn', 10);
        $mapped = $iorT->map($this->idMonad, fn(int $x) => $x * 2);

        $ior = $this->extractIor($mapped);
        $this->assertInstanceOf(IorBoth::class, $ior);
        $this->assertSame('warn', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a));
        $this->assertSame(20, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    // -------------------------------------------------------
    // flatMap
    // -------------------------------------------------------

    public function testFlatMapRightToRight(): void
    {
        $iorT = IorT::right($this->idMonad, 10);
        $result = $iorT->flatMap(
            $this->idMonad,
            $this->combine,
            fn(int $x) => IorT::right($this->idMonad, $x + 5),
        );

        $ior = $this->extractIor($result);
        $this->assertInstanceOf(IorRight::class, $ior);
        $this->assertSame(15, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testFlatMapLeftShortCircuits(): void
    {
        $iorT = IorT::left($this->idMonad, 'error');
        $called = false;
        $result = $iorT->flatMap(
            $this->idMonad,
            $this->combine,
            function (int $x) use (&$called) {
                $called = true;
                return IorT::right($this->idMonad, $x + 5);
            },
        );

        $this->assertFalse($called);
        $ior = $this->extractIor($result);
        $this->assertInstanceOf(IorLeft::class, $ior);
    }

    public function testFlatMapBothToRightAccumulatesLeft(): void
    {
        // Both("w1", 10) flatMap (x => Right(x+5)) => Both("w1", 15)
        $iorT = IorT::both($this->idMonad, 'w1', 10);
        $result = $iorT->flatMap(
            $this->idMonad,
            $this->combine,
            fn(int $x) => IorT::right($this->idMonad, $x + 5),
        );

        $ior = $this->extractIor($result);
        $this->assertInstanceOf(IorBoth::class, $ior);
        $this->assertSame('w1', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a));
        $this->assertSame(15, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testFlatMapBothToBothAccumulatesErrors(): void
    {
        // Both("w1", 10) flatMap (x => Both("w2", x+5)) => Both("w1w2", 15)
        $iorT = IorT::both($this->idMonad, 'w1', 10);
        $result = $iorT->flatMap(
            $this->idMonad,
            $this->combine,
            fn(int $x) => IorT::both($this->idMonad, 'w2', $x + 5),
        );

        $ior = $this->extractIor($result);
        $this->assertInstanceOf(IorBoth::class, $ior);
        $this->assertSame('w1w2', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a));
        $this->assertSame(15, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testFlatMapBothToLeftAccumulatesErrors(): void
    {
        // Both("w1", 10) flatMap (x => Left("e1")) => Left("w1e1")
        $iorT = IorT::both($this->idMonad, 'w1', 10);
        $result = $iorT->flatMap(
            $this->idMonad,
            $this->combine,
            fn(int $x) => IorT::left($this->idMonad, 'e1'),
        );

        $ior = $this->extractIor($result);
        $this->assertInstanceOf(IorLeft::class, $ior);
        $this->assertSame('w1e1', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a));
    }

    public function testFlatMapRightToBoth(): void
    {
        // Right(10) flatMap (x => Both("w", x+5)) => Both("w", 15)
        $iorT = IorT::right($this->idMonad, 10);
        $result = $iorT->flatMap(
            $this->idMonad,
            $this->combine,
            fn(int $x) => IorT::both($this->idMonad, 'w', $x + 5),
        );

        $ior = $this->extractIor($result);
        $this->assertInstanceOf(IorBoth::class, $ior);
        $this->assertSame('w', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a));
        $this->assertSame(15, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testFlatMapRightToLeft(): void
    {
        // Right(10) flatMap (x => Left("err")) => Left("err")
        $iorT = IorT::right($this->idMonad, 10);
        $result = $iorT->flatMap(
            $this->idMonad,
            $this->combine,
            fn(int $x) => IorT::left($this->idMonad, 'err'),
        );

        $ior = $this->extractIor($result);
        $this->assertInstanceOf(IorLeft::class, $ior);
        $this->assertSame('err', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a));
    }

    public function testFlatMapChainingWithErrorAccumulation(): void
    {
        // Both("w1", 5) -> Both("w2", 10) -> Both("w3", 30) => Both("w1w2w3", 30)
        $iorT = IorT::both($this->idMonad, 'w1', 5);
        $result = $iorT
            ->flatMap(
                $this->idMonad,
                $this->combine,
                fn(int $x) => IorT::both($this->idMonad, 'w2', $x * 2),
            )
            ->flatMap(
                $this->idMonad,
                $this->combine,
                fn(int $x) => IorT::both($this->idMonad, 'w3', $x * 3),
            );

        $ior = $this->extractIor($result);
        $this->assertInstanceOf(IorBoth::class, $ior);
        $this->assertSame('w1w2w3', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a));
        $this->assertSame(30, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testFlatMapChainingShortCircuitsOnLeft(): void
    {
        $iorT = IorT::right($this->idMonad, 5);
        $result = $iorT
            ->flatMap(
                $this->idMonad,
                $this->combine,
                fn(int $x) => IorT::left($this->idMonad, 'fail'),
            )
            ->flatMap(
                $this->idMonad,
                $this->combine,
                fn(int $x) => IorT::right($this->idMonad, $x + 100),
            );

        $ior = $this->extractIor($result);
        $this->assertInstanceOf(IorLeft::class, $ior);
        $this->assertSame('fail', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a));
    }

    // -------------------------------------------------------
    // fold
    // -------------------------------------------------------

    public function testFoldRight(): void
    {
        $iorT = IorT::right($this->idMonad, 42);
        $result = $iorT->fold(
            $this->idMonad,
            fn(string $a) => "left: $a",
            fn(int $b) => "right: $b",
            fn(string $a, int $b) => "both: $a, $b",
        );

        $this->assertSame('right: 42', Id::fix($result)->value);
    }

    public function testFoldLeft(): void
    {
        $iorT = IorT::left($this->idMonad, 'oops');
        $result = $iorT->fold(
            $this->idMonad,
            fn(string $a) => "left: $a",
            fn(int $b) => "right: $b",
            fn(string $a, int $b) => "both: $a, $b",
        );

        $this->assertSame('left: oops', Id::fix($result)->value);
    }

    public function testFoldBoth(): void
    {
        $iorT = IorT::both($this->idMonad, 'warn', 42);
        $result = $iorT->fold(
            $this->idMonad,
            fn(string $a) => "left: $a",
            fn(int $b) => "right: $b",
            fn(string $a, int $b) => "both: $a, $b",
        );

        $this->assertSame('both: warn, 42', Id::fix($result)->value);
    }

    // -------------------------------------------------------
    // getOrElse
    // -------------------------------------------------------

    public function testGetOrElseRight(): void
    {
        $iorT = IorT::right($this->idMonad, 42);
        $result = $iorT->getOrElse($this->idMonad, 0);

        $this->assertSame(42, Id::fix($result)->value);
    }

    public function testGetOrElseLeft(): void
    {
        $iorT = IorT::left($this->idMonad, 'error');
        $result = $iorT->getOrElse($this->idMonad, 0);

        $this->assertSame(0, Id::fix($result)->value);
    }

    public function testGetOrElseBoth(): void
    {
        $iorT = IorT::both($this->idMonad, 'warn', 42);
        $result = $iorT->getOrElse($this->idMonad, 0);

        $this->assertSame(42, Id::fix($result)->value);
    }

    // -------------------------------------------------------
    // mapK — natural transformation on F
    // -------------------------------------------------------

    public function testMapKTransformsOuterEffect(): void
    {
        // Id -> Option via natural transformation
        $iorT = IorT::right($this->idMonad, 42);
        $transformed = $iorT->mapK(fn(Kind $idKind) => Option::some(Id::fix($idKind)->value));

        $option = Option::fix($transformed->value());
        $this->assertInstanceOf(Some::class, $option);
        $ior = Ior::fix($option->getOrElse(null));
        $this->assertInstanceOf(IorRight::class, $ior);
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    // -------------------------------------------------------
    // toEitherT
    // -------------------------------------------------------

    public function testToEitherTRight(): void
    {
        $iorT = IorT::right($this->idMonad, 42);
        $eitherT = $iorT->toEitherT($this->idMonad);

        $either = Either::fix(Id::fix($eitherT->value())->value);
        $this->assertInstanceOf(Right::class, $either);
        $this->assertSame(42, $either->getOrElse(null));
    }

    public function testToEitherTLeft(): void
    {
        $iorT = IorT::left($this->idMonad, 'error');
        $eitherT = $iorT->toEitherT($this->idMonad);

        $either = Either::fix(Id::fix($eitherT->value())->value);
        $this->assertInstanceOf(Left::class, $either);
        $this->assertSame('error', $either->swap()->getOrElse(null));
    }

    public function testToEitherTBothBecomesRight(): void
    {
        $iorT = IorT::both($this->idMonad, 'warn', 42);
        $eitherT = $iorT->toEitherT($this->idMonad);

        $either = Either::fix(Id::fix($eitherT->value())->value);
        $this->assertInstanceOf(Right::class, $either);
        $this->assertSame(42, $either->getOrElse(null));
    }

    // -------------------------------------------------------
    // toOptionT
    // -------------------------------------------------------

    public function testToOptionTRight(): void
    {
        $iorT = IorT::right($this->idMonad, 42);
        $optionT = $iorT->toOptionT($this->idMonad);

        $option = Option::fix(Id::fix($optionT->value())->value);
        $this->assertInstanceOf(Some::class, $option);
        $this->assertSame(42, $option->getOrElse(null));
    }

    public function testToOptionTLeft(): void
    {
        $iorT = IorT::left($this->idMonad, 'error');
        $optionT = $iorT->toOptionT($this->idMonad);

        $option = Option::fix(Id::fix($optionT->value())->value);
        $this->assertInstanceOf(None::class, $option);
    }

    public function testToOptionTBothBecomesSome(): void
    {
        $iorT = IorT::both($this->idMonad, 'warn', 42);
        $optionT = $iorT->toOptionT($this->idMonad);

        $option = Option::fix(Id::fix($optionT->value())->value);
        $this->assertInstanceOf(Some::class, $option);
        $this->assertSame(42, $option->getOrElse(null));
    }

    // -------------------------------------------------------
    // With Option as base monad
    // -------------------------------------------------------

    public function testWithOptionBaseRightSome(): void
    {
        $iorT = IorT::right($this->optionMonad, 42);

        $opt = Option::fix($iorT->value());
        $this->assertInstanceOf(Some::class, $opt);
        $ior = Ior::fix($opt->getOrElse(null));
        $this->assertInstanceOf(IorRight::class, $ior);
    }

    public function testWithOptionBaseMapOverNone(): void
    {
        $iorT = IorT::of(Option::none());
        $mapped = $iorT->map($this->optionMonad, fn(int $x) => $x * 2);

        $opt = Option::fix($mapped->value());
        $this->assertInstanceOf(None::class, $opt);
    }

    public function testWithOptionBaseFlatMapOverNone(): void
    {
        $iorT = IorT::of(Option::none());
        $result = $iorT->flatMap(
            $this->optionMonad,
            $this->combine,
            fn(int $x) => IorT::right($this->optionMonad, $x * 2),
        );

        $opt = Option::fix($result->value());
        $this->assertInstanceOf(None::class, $opt);
    }

    // -------------------------------------------------------
    // IorTInstances — Monad
    // -------------------------------------------------------

    public function testInstancesPure(): void
    {
        $instances = new IorTInstances($this->idMonad, $this->combine);
        $iorT = IorT::fix($instances->pure(42));

        $ior = $this->extractIor($iorT);
        $this->assertInstanceOf(IorRight::class, $ior);
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testInstancesMap(): void
    {
        $instances = new IorTInstances($this->idMonad, $this->combine);
        $et = $instances->pure(10);
        $mapped = $instances->map($et, fn(int $x) => $x * 3);

        $ior = $this->extractIor(IorT::fix($mapped));
        $this->assertSame(30, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testInstancesFlatMap(): void
    {
        $instances = new IorTInstances($this->idMonad, $this->combine);
        $et = $instances->pure(10);
        $result = $instances->flatMap(
            $et,
            fn(int $x) => IorT::right($this->idMonad, $x + 7),
        );

        $ior = $this->extractIor(IorT::fix($result));
        $this->assertSame(17, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testInstancesFlatMapWithErrorAccumulation(): void
    {
        $instances = new IorTInstances($this->idMonad, $this->combine);
        $iorT = IorT::both($this->idMonad, 'w1', 10);

        $result = $instances->flatMap(
            $iorT,
            fn(int $x) => IorT::both($this->idMonad, 'w2', $x + 5),
        );

        $ior = $this->extractIor(IorT::fix($result));
        $this->assertInstanceOf(IorBoth::class, $ior);
        $this->assertSame('w1w2', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a));
        $this->assertSame(15, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testInstancesFlatten(): void
    {
        $instances = new IorTInstances($this->idMonad, $this->combine);
        $inner = IorT::right($this->idMonad, 42);
        $outer = IorT::right($this->idMonad, $inner);

        $result = $instances->flatten($outer);

        $ior = $this->extractIor(IorT::fix($result));
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testInstancesAp(): void
    {
        $instances = new IorTInstances($this->idMonad, $this->combine);
        $ff = IorT::right($this->idMonad, fn(int $x) => $x * 2);
        $fa = $instances->pure(21);

        $result = $instances->ap($ff, $fa);

        $ior = $this->extractIor(IorT::fix($result));
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testInstancesMap2(): void
    {
        $instances = new IorTInstances($this->idMonad, $this->combine);
        $fa = $instances->pure(10);
        $fb = $instances->pure(20);

        $result = $instances->map2($fa, $fb, fn(int $a, int $b) => $a + $b);

        $ior = $this->extractIor(IorT::fix($result));
        $this->assertSame(30, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    // -------------------------------------------------------
    // IorTInstances — imap (Invariant)
    // -------------------------------------------------------

    public function testInstancesImap(): void
    {
        $instances = new IorTInstances($this->idMonad, $this->combine);
        $et = $instances->pure(42);
        $result = $instances->imap($et, fn(int $x) => (string) $x, fn(string $s) => (int) $s);

        $ior = $this->extractIor(IorT::fix($result));
        $this->assertSame('42', $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    // -------------------------------------------------------
    // IorTInstances — tailRecM
    // -------------------------------------------------------

    public function testInstancesTailRecM(): void
    {
        $instances = new IorTInstances($this->idMonad, $this->combine);

        // count from 0 to 100
        $result = $instances->tailRecM(0, function (int $n) {
            if ($n >= 100) {
                return IorT::right($this->idMonad, ['right', $n]);
            }
            return IorT::right($this->idMonad, ['left', $n + 1]);
        });

        $ior = $this->extractIor(IorT::fix($result));
        $this->assertSame(100, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    // -------------------------------------------------------
    // Monad Laws via Instances
    // -------------------------------------------------------

    public function testMonadLeftIdentity(): void
    {
        // flatMap(pure(a), f) === f(a)
        $instances = new IorTInstances($this->idMonad, $this->combine);
        $a = 42;
        $f = fn(int $x) => IorT::right($this->idMonad, $x * 2);

        $lhs = $instances->flatMap($instances->pure($a), $f);
        $rhs = $f($a);

        $lhsIor = $this->extractIor(IorT::fix($lhs));
        $rhsIor = $this->extractIor(IorT::fix($rhs));

        $this->assertSame(
            $lhsIor->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b),
            $rhsIor->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b),
        );
    }

    public function testMonadRightIdentity(): void
    {
        // flatMap(fa, pure) === fa
        $instances = new IorTInstances($this->idMonad, $this->combine);
        $fa = $instances->pure(42);

        $lhs = $instances->flatMap($fa, fn(mixed $a) => $instances->pure($a));

        $lhsIor = $this->extractIor(IorT::fix($lhs));
        $faIor = $this->extractIor(IorT::fix($fa));

        $this->assertSame(
            $lhsIor->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b),
            $faIor->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b),
        );
    }

    public function testMonadAssociativity(): void
    {
        // flatMap(flatMap(fa, f), g) === flatMap(fa, a => flatMap(f(a), g))
        $instances = new IorTInstances($this->idMonad, $this->combine);
        $fa = $instances->pure(5);
        $f = fn(int $x) => IorT::right($this->idMonad, $x * 2);
        $g = fn(int $x) => IorT::right($this->idMonad, $x + 3);

        $lhs = $instances->flatMap($instances->flatMap($fa, $f), $g);
        $rhs = $instances->flatMap($fa, fn(int $a) => $instances->flatMap($f($a), $g));

        $lhsIor = $this->extractIor(IorT::fix($lhs));
        $rhsIor = $this->extractIor(IorT::fix($rhs));

        $this->assertSame(
            $lhsIor->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b),
            $rhsIor->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b),
        );
    }

    public function testMonadAssociativityWithBoth(): void
    {
        // Associativity must hold even with error accumulation via Both
        $instances = new IorTInstances($this->idMonad, $this->combine);
        $fa = IorT::both($this->idMonad, 'a', 5);
        $f = fn(int $x) => IorT::both($this->idMonad, 'b', $x * 2);
        $g = fn(int $x) => IorT::both($this->idMonad, 'c', $x + 3);

        $lhs = $instances->flatMap($instances->flatMap($fa, $f), $g);
        $rhs = $instances->flatMap($fa, fn(int $a) => $instances->flatMap($f($a), $g));

        $lhsIor = $this->extractIor(IorT::fix($lhs));
        $rhsIor = $this->extractIor(IorT::fix($rhs));

        // Both right values should be equal
        $this->assertSame(
            $lhsIor->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b),
            $rhsIor->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b),
        );
        // Both left values should be equal (accumulated)
        $this->assertSame(
            $lhsIor->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a),
            $rhsIor->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a),
        );
    }

    // -------------------------------------------------------
    // Edge cases
    // -------------------------------------------------------

    public function testWithNullRightValue(): void
    {
        $iorT = IorT::right($this->idMonad, null);
        $ior = $this->extractIor($iorT);
        $this->assertInstanceOf(IorRight::class, $ior);
        $this->assertNull($ior->match(fn($a) => 'not null', fn($b) => $b, fn($a, $b) => $b));
    }

    public function testWithNullLeftValue(): void
    {
        $iorT = IorT::left($this->idMonad, null);
        $ior = $this->extractIor($iorT);
        $this->assertInstanceOf(IorLeft::class, $ior);
    }

    public function testLiftFWithOption(): void
    {
        $fa = Option::some(42);
        $iorT = IorT::liftF($this->optionMonad, $fa);

        $opt = Option::fix($iorT->value());
        $this->assertInstanceOf(Some::class, $opt);
        $ior = Ior::fix($opt->getOrElse(null));
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testLiftFWithNone(): void
    {
        $fa = Option::none();
        $iorT = IorT::liftF($this->optionMonad, $fa);

        $opt = Option::fix($iorT->value());
        $this->assertInstanceOf(None::class, $opt);
    }

    // -------------------------------------------------------
    // Error accumulation integration test
    // -------------------------------------------------------

    public function testErrorAccumulationChain(): void
    {
        // Simulate a validation pipeline where each step may produce warnings
        $instances = new IorTInstances($this->idMonad, fn(array $a, array $b) => array_merge($a, $b));

        $step1 = IorT::both($this->idMonad, ['field1 is deprecated'], 10);
        $step2 = fn(int $x) => IorT::both($this->idMonad, ['field2 is unusual'], $x + 20);
        $step3 = fn(int $x) => IorT::right($this->idMonad, $x * 2);

        $result = $instances->flatMap(
            $instances->flatMap($step1, $step2),
            $step3,
        );

        $ior = $this->extractIor(IorT::fix($result));
        $this->assertInstanceOf(IorBoth::class, $ior);
        $this->assertSame(
            ['field1 is deprecated', 'field2 is unusual'],
            $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a),
        );
        $this->assertSame(60, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testErrorAccumulationChainEndingInLeft(): void
    {
        $instances = new IorTInstances($this->idMonad, fn(array $a, array $b) => array_merge($a, $b));

        $step1 = IorT::both($this->idMonad, ['warning1'], 10);
        $step2 = fn(int $x) => IorT::left($this->idMonad, ['fatal error']);

        $result = $instances->flatMap($step1, $step2);

        $ior = $this->extractIor(IorT::fix($result));
        $this->assertInstanceOf(IorLeft::class, $ior);
        $this->assertSame(
            ['warning1', 'fatal error'],
            $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a),
        );
    }
}
