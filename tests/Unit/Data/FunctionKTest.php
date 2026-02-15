<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Data\FunctionK;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Some;
use Phpurr\Cats\Data\None;
use Phpurr\Cats\Data\Either;
use Phpurr\Cats\Data\Right;
use Phpurr\Cats\Data\Left;
use Phpurr\Cats\Data\Id;

final class FunctionKTest extends TestCase
{
    // --- Creation and Apply ---

    public function testOptionToEitherSome(): void
    {
        $optionToEither = FunctionK::of(
            fn(Kind $option) => Option::fix($option)->match(
                some: fn(mixed $v) => Either::right($v),
                none: fn() => Either::left('none'),
            ),
        );

        $result = $optionToEither->apply(Option::some(42));
        $either = Either::fix($result);
        $this->assertTrue($either->isRight());
        $this->assertSame(42, $either->getOrElse(0));
    }

    public function testOptionToEitherNone(): void
    {
        $optionToEither = FunctionK::of(
            fn(Kind $option) => Option::fix($option)->match(
                some: fn(mixed $v) => Either::right($v),
                none: fn() => Either::left('none'),
            ),
        );

        $result = $optionToEither->apply(Option::none());
        $either = Either::fix($result);
        $this->assertTrue($either->isLeft());
        $this->assertSame('none', $either->match(fn($e) => $e, fn($a) => $a));
    }

    public function testIdToOption(): void
    {
        $idToOption = FunctionK::of(
            fn(Kind $id) => Option::some(Id::fix($id)->value),
        );

        $result = $idToOption->apply(Id::of(42));
        $option = Option::fix($result);
        $this->assertTrue($option->isDefined());
        $this->assertSame(42, $option->getOrElse(0));
    }

    // --- AndThen (composition) ---

    public function testAndThenComposition(): void
    {
        // Id ~> Option
        $idToOption = FunctionK::of(
            fn(Kind $id) => Option::some(Id::fix($id)->value),
        );

        // Option ~> Either
        $optionToEither = FunctionK::of(
            fn(Kind $option) => Option::fix($option)->match(
                some: fn(mixed $v) => Either::right($v),
                none: fn() => Either::left('none'),
            ),
        );

        // Id ~> Either (composed)
        $idToEither = $idToOption->andThen($optionToEither);

        $result = $idToEither->apply(Id::of(42));
        $either = Either::fix($result);
        $this->assertTrue($either->isRight());
        $this->assertSame(42, $either->getOrElse(0));
    }

    public function testAndThenPreservesSemantics(): void
    {
        // Option ~> Either
        $optionToEither = FunctionK::of(
            fn(Kind $option) => Option::fix($option)->match(
                some: fn(mixed $v) => Either::right($v),
                none: fn() => Either::left('empty'),
            ),
        );

        // Either ~> Option (right becomes Some, left becomes None)
        $eitherToOption = FunctionK::of(
            fn(Kind $either) => Either::fix($either)->match(
                fn(mixed $e) => Option::none(),
                fn(mixed $a) => Option::some($a),
            ),
        );

        // Option ~> Either ~> Option (roundtrip for Some)
        $roundtrip = $optionToEither->andThen($eitherToOption);

        $result = $roundtrip->apply(Option::some(42));
        $option = Option::fix($result);
        $this->assertTrue($option->isDefined());
        $this->assertSame(42, $option->getOrElse(0));
    }

    public function testAndThenNoneRoundtrip(): void
    {
        $optionToEither = FunctionK::of(
            fn(Kind $option) => Option::fix($option)->match(
                some: fn(mixed $v) => Either::right($v),
                none: fn() => Either::left('empty'),
            ),
        );

        $eitherToOption = FunctionK::of(
            fn(Kind $either) => Either::fix($either)->match(
                fn(mixed $e) => Option::none(),
                fn(mixed $a) => Option::some($a),
            ),
        );

        $roundtrip = $optionToEither->andThen($eitherToOption);

        $result = $roundtrip->apply(Option::none());
        $option = Option::fix($result);
        $this->assertFalse($option->isDefined());
    }

    // --- Identity-like FunctionK ---

    public function testIdentityFunctionK(): void
    {
        $identity = FunctionK::of(fn(Kind $fa) => $fa);

        $result = $identity->apply(Option::some(42));
        $option = Option::fix($result);
        $this->assertSame(42, $option->getOrElse(0));
    }

    public function testAndThenWithIdentity(): void
    {
        $optionToEither = FunctionK::of(
            fn(Kind $option) => Option::fix($option)->match(
                some: fn(mixed $v) => Either::right($v),
                none: fn() => Either::left('none'),
            ),
        );

        $identity = FunctionK::of(fn(Kind $fa) => $fa);

        // f . id = f
        $composed = $optionToEither->andThen($identity);
        $result = $composed->apply(Option::some(42));
        $either = Either::fix($result);
        $this->assertSame(42, $either->getOrElse(0));
    }
}
