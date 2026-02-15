<?php

declare(strict_types=1);

namespace Phpurr\Cats\Transformers;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\BrandAware;
use Phpurr\Cats\Core\Functor;
use Phpurr\Cats\Core\Applicative;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Data\Ior;
use Phpurr\Cats\Data\Either;
use Phpurr\Cats\Data\Option;

/**
 * IorT<F, A, B> — a monad transformer that wraps Kind<F, Ior<A, B>>.
 *
 * Adds Ior-like inclusive-or error handling to any monad stack F.
 * Unlike EitherT, IorT allows both errors and successes to coexist (the Both case),
 * enabling error accumulation alongside successful computation.
 *
 * @template F The outer effect type constructor
 * @template A The left (error) type
 * @template B The right (success) type
 * @implements Kind<Kind<Kind<IorTKind, F>, A>, B>
 */
final class IorT implements Kind, BrandAware
{
    /**
     * @param Kind<F, Ior<A, B>> $value The wrapped value
     */
    private function __construct(
        private readonly Kind $value,
    ) {
    }

    /**
     * @return class-string The brand class for IorT.
     */
    public static function brand(): string
    {
        return IorTKind::class;
    }

    /**
     * Wrap a Kind<F, Ior<A, B>> into an IorT.
     *
     * @template G
     * @template C
     * @template D
     * @param Kind<G, Ior<C, D>> $value
     * @return IorT<G, C, D>
     */
    public static function of(Kind $value): self
    {
        return new self($value);
    }

    /**
     * Lift a success value into IorT: wraps in F->pure(Ior::right($b)).
     *
     * @template G
     * @template C
     * @template D
     * @param Applicative<G> $F
     * @param D $b
     * @return IorT<G, C, D>
     */
    public static function right(Applicative $F, mixed $b): self
    {
        return new self($F->pure(Ior::right($b)));
    }

    /**
     * Lift an error value into IorT: wraps in F->pure(Ior::left($a)).
     *
     * @template G
     * @template C
     * @template D
     * @param Applicative<G> $F
     * @param C $a
     * @return IorT<G, C, D>
     */
    public static function left(Applicative $F, mixed $a): self
    {
        return new self($F->pure(Ior::left($a)));
    }

    /**
     * Lift both values into IorT: wraps in F->pure(Ior::both($a, $b)).
     *
     * @template G
     * @template C
     * @template D
     * @param Applicative<G> $F
     * @param C $a
     * @param D $b
     * @return IorT<G, C, D>
     */
    public static function both(Applicative $F, mixed $a, mixed $b): self
    {
        return new self($F->pure(Ior::both($a, $b)));
    }

    /**
     * Lift a plain Ior<A, B> into F using F->pure.
     *
     * @template G
     * @template C
     * @template D
     * @param Applicative<G> $F
     * @param Ior<C, D> $ior
     * @return IorT<G, C, D>
     */
    public static function fromIor(Applicative $F, Ior $ior): self
    {
        return new self($F->pure($ior));
    }

    /**
     * Lift a Kind<F, B> into IorT by mapping it into Ior::right.
     *
     * @template G
     * @template C
     * @template D
     * @param Functor<G> $F
     * @param Kind<G, D> $fb
     * @return IorT<G, C, D>
     */
    public static function liftF(Functor $F, Kind $fb): self
    {
        return new self($F->map($fb, fn(mixed $b) => Ior::right($b)));
    }

    /**
     * Safe downcast from Kind to IorT.
     *
     * @template G
     * @template C
     * @template D
     * @param Kind<Kind<Kind<IorTKind, G>, C>, D> $kind
     * @return IorT<G, C, D>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }

    /**
     * Unwrap the IorT, returning the raw Kind<F, Ior<A, B>>.
     *
     * @return Kind<F, Ior<A, B>>
     */
    public function value(): Kind
    {
        return $this->value;
    }

    /**
     * Map over the right (success) value B inside both F and Ior.
     *
     * @template C
     * @param Functor<F> $F
     * @param callable(B): C $f
     * @return IorT<F, A, C>
     */
    public function map(Functor $F, callable $f): self
    {
        return new self(
            $F->map($this->value, fn(Kind $ior) => Ior::fix($ior)->match(
                left: fn(mixed $a) => Ior::left($a),
                right: fn(mixed $b) => Ior::right($f($b)),
                both: fn(mixed $a, mixed $b) => Ior::both($a, $f($b)),
            )),
        );
    }

    /**
     * Monadic bind with error accumulation: fn(B) => IorT<F, A, C>.
     *
     * The $combine callable is used as a semigroup to accumulate left values
     * when Both cases are encountered during the bind chain.
     *
     * @template C
     * @param Monad<F> $F
     * @param callable(A, A): A $combine Semigroup combine for the left type
     * @param callable(B): IorT<F, A, C> $f
     * @return IorT<F, A, C>
     */
    public function flatMap(Monad $F, callable $combine, callable $f): self
    {
        return new self(
            $F->flatMap($this->value, fn(Kind $ior) => Ior::fix($ior)->match(
                left: fn(mixed $a) => $F->pure(Ior::left($a)),
                right: fn(mixed $b) => self::fix($f($b))->value(),
                both: fn(mixed $a, mixed $b) => $F->map(
                    self::fix($f($b))->value(),
                    fn(Kind $innerIor) => Ior::fix($innerIor)->match(
                        left: fn(mixed $a2) => Ior::left($combine($a, $a2)),
                        right: fn(mixed $b2) => Ior::both($a, $b2),
                        both: fn(mixed $a2, mixed $b2) => Ior::both($combine($a, $a2), $b2),
                    ),
                ),
            )),
        );
    }

    /**
     * Pattern match on the Ior inside F.
     *
     * @template C
     * @param Functor<F> $F
     * @param callable(A): C $onLeft
     * @param callable(B): C $onRight
     * @param callable(A, B): C $onBoth
     * @return Kind<F, C>
     */
    public function fold(Functor $F, callable $onLeft, callable $onRight, callable $onBoth): Kind
    {
        return $F->map($this->value, fn(Kind $ior) => Ior::fix($ior)->match($onLeft, $onRight, $onBoth));
    }

    /**
     * Extract the right value or use a default, inside F.
     *
     * Returns the right value from Right or Both, or the default from Left.
     *
     * @param Functor<F> $F
     * @param B $default
     * @return Kind<F, B>
     */
    public function getOrElse(Functor $F, mixed $default): Kind
    {
        return $F->map($this->value, fn(Kind $ior) => Ior::fix($ior)->match(
            left: fn(mixed $_) => $default,
            right: fn(mixed $b) => $b,
            both: fn(mixed $_, mixed $b) => $b,
        ));
    }

    /**
     * Apply a natural transformation on the outer effect F.
     *
     * @template G
     * @param callable(Kind<F, Ior<A, B>>): Kind<G, Ior<A, B>> $f
     * @return IorT<G, A, B>
     */
    public function mapK(callable $f): self
    {
        return new self($f($this->value));
    }

    /**
     * Convert to EitherT: Left => Left, Right => Right, Both => Right (keeping the right value).
     *
     * Left and Both-without-right map to Left; Right and Both map to Right.
     * Specifically: Left(a) => Left(a), Right(b) => Right(b), Both(a, b) => Right(b).
     *
     * @param Functor<F> $F
     * @return EitherT<F, A, B>
     */
    public function toEitherT(Functor $F): EitherT
    {
        return EitherT::of(
            $F->map($this->value, fn(Kind $ior) => Ior::fix($ior)->match(
                left: fn(mixed $a) => Either::left($a),
                right: fn(mixed $b) => Either::right($b),
                both: fn(mixed $a, mixed $b) => Either::right($b),
            )),
        );
    }

    /**
     * Convert to OptionT: Right/Both => Some (of right value), Left => None.
     *
     * @param Functor<F> $F
     * @return OptionT<F, B>
     */
    public function toOptionT(Functor $F): OptionT
    {
        return OptionT::of(
            $F->map($this->value, fn(Kind $ior) => Ior::fix($ior)->match(
                left: fn(mixed $_) => Option::none(),
                right: fn(mixed $b) => Option::some($b),
                both: fn(mixed $_, mixed $b) => Option::some($b),
            )),
        );
    }
}
