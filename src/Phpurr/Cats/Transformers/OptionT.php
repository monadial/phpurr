<?php

declare(strict_types=1);

namespace Phpurr\Cats\Transformers;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\BrandAware;
use Phpurr\Cats\Core\Functor;
use Phpurr\Cats\Core\Applicative;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Either;

/**
 * OptionT<F, A> — a monad transformer that wraps Kind<F, Option<A>>.
 *
 * Adds Option-like optional value handling to any monad stack F.
 * When F is a Monad, OptionT<F, A> is also a Monad over A.
 *
 * @template F The outer effect type constructor
 * @template A The value type
 * @implements Kind<Kind<OptionTKind, F>, A>
 */
final class OptionT implements Kind, BrandAware
{
    /**
     * @param Kind<F, Option<A>> $value The wrapped value
     */
    private function __construct(
        private readonly Kind $value,
    ) {
    }

    /**
     * @return class-string The brand class for OptionT.
     */
    public static function brand(): string
    {
        return OptionTKind::class;
    }

    /**
     * Wrap a Kind<F, Option<A>> into an OptionT.
     *
     * @template G
     * @template B
     * @param Kind<G, Option<B>> $value
     * @return OptionT<G, B>
     */
    public static function of(Kind $value): self
    {
        return new self($value);
    }

    /**
     * Lift a value into OptionT: wraps in F->pure(Option::some($a)).
     *
     * @template G
     * @template B
     * @param Applicative<G> $F
     * @param B $a
     * @return OptionT<G, B>
     */
    public static function some(Applicative $F, mixed $a): self
    {
        return new self($F->pure(Option::some($a)));
    }

    /**
     * Lift an empty value into OptionT: wraps in F->pure(Option::none()).
     *
     * @template G
     * @param Applicative<G> $F
     * @return OptionT<G, never>
     */
    public static function none(Applicative $F): self
    {
        return new self($F->pure(Option::none()));
    }

    /**
     * Lift a plain Option<A> into F using F->pure.
     *
     * @template G
     * @template B
     * @param Applicative<G> $F
     * @param Option<B> $option
     * @return OptionT<G, B>
     */
    public static function fromOption(Applicative $F, Option $option): self
    {
        return new self($F->pure($option));
    }

    /**
     * Lift a Kind<F, A> into OptionT by mapping it into Some.
     *
     * @template G
     * @template B
     * @param Functor<G> $F
     * @param Kind<G, B> $fa
     * @return OptionT<G, B>
     */
    public static function liftF(Functor $F, Kind $fa): self
    {
        return new self($F->map($fa, fn(mixed $a) => Option::some($a)));
    }

    /**
     * Safe downcast from Kind to OptionT.
     *
     * @template G
     * @template B
     * @param Kind<Kind<OptionTKind, G>, B> $kind
     * @return OptionT<G, B>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }

    /**
     * Unwrap the OptionT, returning the raw Kind<F, Option<A>>.
     *
     * @return Kind<F, Option<A>>
     */
    public function value(): Kind
    {
        return $this->value;
    }

    /**
     * Map over the value A inside both F and Option.
     *
     * @template B
     * @param Functor<F> $F
     * @param callable(A): B $f
     * @return OptionT<F, B>
     */
    public function map(Functor $F, callable $f): self
    {
        return new self(
            $F->map($this->value, fn(Kind $option) => Option::fix($option)->match(
                fn(mixed $a) => Option::some($f($a)),
                fn() => Option::none(),
            )),
        );
    }

    /**
     * Monadic bind: fn(A) => OptionT<F, B>.
     *
     * @template B
     * @param Monad<F> $F
     * @param callable(A): OptionT<F, B> $f
     * @return OptionT<F, B>
     */
    public function flatMap(Monad $F, callable $f): self
    {
        return new self(
            $F->flatMap($this->value, fn(Kind $option) => Option::fix($option)->match(
                fn(mixed $a) => self::fix($f($a))->value(),
                fn() => $F->pure(Option::none()),
            )),
        );
    }

    /**
     * Bind with raw result: fn(A) => Kind<F, Option<B>>.
     *
     * @template B
     * @param Monad<F> $F
     * @param callable(A): Kind<F, Option<B>> $f
     * @return OptionT<F, B>
     */
    public function flatMapF(Monad $F, callable $f): self
    {
        return new self(
            $F->flatMap($this->value, fn(Kind $option) => Option::fix($option)->match(
                fn(mixed $a) => $f($a),
                fn() => $F->pure(Option::none()),
            )),
        );
    }

    /**
     * Pattern match on the Option inside F.
     *
     * @template B
     * @param Functor<F> $F
     * @param callable(): B $ifNone
     * @param callable(A): B $ifSome
     * @return Kind<F, B>
     */
    public function fold(Functor $F, callable $ifNone, callable $ifSome): Kind
    {
        return $F->map($this->value, fn(Kind $option) => Option::fix($option)->match(
            fn(mixed $a) => $ifSome($a),
            fn() => $ifNone(),
        ));
    }

    /**
     * Extract A or use default, inside F.
     *
     * @param Functor<F> $F
     * @param A $default
     * @return Kind<F, A>
     */
    public function getOrElse(Functor $F, mixed $default): Kind
    {
        return $F->map($this->value, fn(Kind $option) => Option::fix($option)->getOrElse($default));
    }

    /**
     * Extract A or use lazy default in F.
     *
     * @param Monad<F> $F
     * @param callable(): Kind<F, A> $default
     * @return Kind<F, A>
     */
    public function getOrElseF(Monad $F, callable $default): Kind
    {
        return $F->flatMap($this->value, fn(Kind $option) => Option::fix($option)->match(
            fn(mixed $a) => $F->pure($a),
            fn() => $default(),
        ));
    }

    /**
     * Apply a natural transformation on the outer effect F.
     *
     * @template G
     * @param callable(Kind<F, Option<A>>): Kind<G, Option<A>> $f
     * @return OptionT<G, A>
     */
    public function mapK(callable $f): self
    {
        return new self($f($this->value));
    }

    /**
     * Returns Kind<F, bool> indicating whether the Option is defined (Some).
     *
     * @param Functor<F> $F
     * @return Kind<F, bool>
     */
    public function isDefined(Functor $F): Kind
    {
        return $F->map($this->value, fn(Kind $option) => Option::fix($option)->isDefined());
    }

    /**
     * Convert to EitherT: Some(a) becomes Right(a), None becomes Left($leftValue).
     *
     * @template E
     * @param Functor<F> $F
     * @param E $leftValue
     * @return EitherT<F, E, A>
     */
    public function toEitherT(Functor $F, mixed $leftValue): EitherT
    {
        return EitherT::of(
            $F->map($this->value, fn(Kind $option) => Option::fix($option)->match(
                fn(mixed $a) => Either::right($a),
                fn() => Either::left($leftValue),
            )),
        );
    }
}
