<?php

declare(strict_types=1);

namespace Phpurr\Cats\Transformers;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\BrandAware;
use Phpurr\Cats\Core\Functor;
use Phpurr\Cats\Core\Applicative;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Data\Either;
use Phpurr\Cats\Data\Option;

/**
 * EitherT<F, E, A> — a monad transformer that wraps Kind<F, Either<E, A>>.
 *
 * Adds Either-like error handling to any monad stack F.
 * When F is a Monad, EitherT<F, E, A> is also a Monad over A (with E fixed as the error type).
 *
 * @template F The outer effect type constructor
 * @template E The error type
 * @template A The success type
 * @implements Kind<Kind<Kind<EitherTKind, F>, E>, A>
 */
final class EitherT implements Kind, BrandAware
{
    /**
     * @param Kind<F, Either<E, A>> $value The wrapped value
     */
    private function __construct(
        private readonly Kind $value,
    ) {
    }

    /**
     * @return class-string The brand class for EitherT.
     */
    public static function brand(): string
    {
        return EitherTKind::class;
    }

    /**
     * Wrap a Kind<F, Either<E, A>> into an EitherT.
     *
     * @template G
     * @template F2
     * @template B
     * @param Kind<G, Either<F2, B>> $value
     * @return EitherT<G, F2, B>
     */
    public static function of(Kind $value): self
    {
        return new self($value);
    }

    /**
     * Lift a success value into EitherT: wraps in F->pure(Either::right($a)).
     *
     * @template G
     * @template F2
     * @template B
     * @param Applicative<G> $F
     * @param B $a
     * @return EitherT<G, F2, B>
     */
    public static function right(Applicative $F, mixed $a): self
    {
        return new self($F->pure(Either::right($a)));
    }

    /**
     * Lift an error value into EitherT: wraps in F->pure(Either::left($e)).
     *
     * @template G
     * @template F2
     * @template B
     * @param Applicative<G> $F
     * @param F2 $e
     * @return EitherT<G, F2, B>
     */
    public static function left(Applicative $F, mixed $e): self
    {
        return new self($F->pure(Either::left($e)));
    }

    /**
     * Lift a plain Either<E, A> into F using F->pure.
     *
     * @template G
     * @template F2
     * @template B
     * @param Applicative<G> $F
     * @param Either<F2, B> $either
     * @return EitherT<G, F2, B>
     */
    public static function fromEither(Applicative $F, Either $either): self
    {
        return new self($F->pure($either));
    }

    /**
     * Lift a Kind<F, A> into EitherT by mapping it into Right.
     *
     * @template G
     * @template F2
     * @template B
     * @param Functor<G> $F
     * @param Kind<G, B> $fa
     * @return EitherT<G, F2, B>
     */
    public static function liftF(Functor $F, Kind $fa): self
    {
        return new self($F->map($fa, fn(mixed $a) => Either::right($a)));
    }

    /**
     * Safe downcast from Kind to EitherT.
     *
     * @template G
     * @template F2
     * @template B
     * @param Kind<Kind<Kind<EitherTKind, G>, F2>, B> $kind
     * @return EitherT<G, F2, B>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }

    /**
     * Unwrap the EitherT, returning the raw Kind<F, Either<E, A>>.
     *
     * @return Kind<F, Either<E, A>>
     */
    public function value(): Kind
    {
        return $this->value;
    }

    /**
     * Map over the success value A inside both F and Either.
     *
     * @template B
     * @param Functor<F> $F
     * @param callable(A): B $f
     * @return EitherT<F, E, B>
     */
    public function map(Functor $F, callable $f): self
    {
        return new self(
            $F->map($this->value, fn(Kind $either) => Either::fix($either)->match(
                fn(mixed $e) => Either::left($e),
                fn(mixed $a) => Either::right($f($a)),
            )),
        );
    }

    /**
     * Monadic bind: fn(A) => EitherT<F, E, B>.
     *
     * @template B
     * @param Monad<F> $F
     * @param callable(A): EitherT<F, E, B> $f
     * @return EitherT<F, E, B>
     */
    public function flatMap(Monad $F, callable $f): self
    {
        return new self(
            $F->flatMap($this->value, fn(Kind $either) => Either::fix($either)->match(
                fn(mixed $e) => $F->pure(Either::left($e)),
                fn(mixed $a) => self::fix($f($a))->value(),
            )),
        );
    }

    /**
     * Bind with raw result: fn(A) => Kind<F, Either<E, B>>.
     *
     * @template B
     * @param Monad<F> $F
     * @param callable(A): Kind<F, Either<E, B>> $f
     * @return EitherT<F, E, B>
     */
    public function flatMapF(Monad $F, callable $f): self
    {
        return new self(
            $F->flatMap($this->value, fn(Kind $either) => Either::fix($either)->match(
                fn(mixed $e) => $F->pure(Either::left($e)),
                fn(mixed $a) => $f($a),
            )),
        );
    }

    /**
     * Pattern match on the Either inside F.
     *
     * @template B
     * @param Functor<F> $F
     * @param callable(E): B $onLeft
     * @param callable(A): B $onRight
     * @return Kind<F, B>
     */
    public function fold(Functor $F, callable $onLeft, callable $onRight): Kind
    {
        return $F->map($this->value, fn(Kind $either) => Either::fix($either)->match($onLeft, $onRight));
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
        return $F->map($this->value, fn(Kind $either) => Either::fix($either)->getOrElse($default));
    }

    /**
     * Apply a natural transformation on the outer effect F.
     *
     * @template G
     * @param callable(Kind<F, Either<E, A>>): Kind<G, Either<E, A>> $f
     * @return EitherT<G, E, A>
     */
    public function mapK(callable $f): self
    {
        return new self($f($this->value));
    }

    /**
     * Map over the error E inside F and Either.
     *
     * @template F2
     * @param Functor<F> $F
     * @param callable(E): F2 $f
     * @return EitherT<F, F2, A>
     */
    public function leftMap(Functor $F, callable $f): self
    {
        return new self(
            $F->map($this->value, fn(Kind $either) => Either::fix($either)->match(
                fn(mixed $e) => Either::left($f($e)),
                fn(mixed $a) => Either::right($a),
            )),
        );
    }

    /**
     * Swap Left and Right inside F.
     *
     * @param Functor<F> $F
     * @return EitherT<F, A, E>
     */
    public function swap(Functor $F): self
    {
        return new self(
            $F->map($this->value, fn(Kind $either) => Either::fix($either)->swap()),
        );
    }

    /**
     * Convert to Kind<F, Option<A>>: Right becomes Some, Left becomes None.
     *
     * @param Functor<F> $F
     * @return Kind<F, Option<A>>
     */
    public function toOption(Functor $F): Kind
    {
        return $F->map($this->value, fn(Kind $either) => Either::fix($either)->match(
            fn(mixed $_) => Option::none(),
            fn(mixed $a) => Option::some($a),
        ));
    }
}
