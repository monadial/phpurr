<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Kind2;
use Phpurr\Cats\Core\BrandAware;

/**
 * Either represents a value of one of two possible types: Left<E> or Right<A>.
 * Right-biased: map/flatMap operate on the Right value.
 *
 * @template E The left (error) type
 * @template A The right (success) type
 * @implements Kind2<EitherKind, E, A>
 */
abstract class Either implements Kind2, BrandAware
{
    /**
     * @return class-string The brand class for Either.
     */
    public static function brand(): string
    {
        return EitherKind::class;
    }

    /**
     * @template B
     * @param B $value
     * @return Either<never, B>
     */
    public static function right(mixed $value): self
    {
        return new Right($value);
    }

    /**
     * @template F
     * @param F $value
     * @return Either<F, never>
     */
    public static function left(mixed $value): self
    {
        return new Left($value);
    }

    /**
     * Exhaustive pattern match.
     *
     * @template B
     * @param callable(E): B $left
     * @param callable(A): B $right
     * @return B
     */
    abstract public function match(callable $left, callable $right): mixed;

    /**
     * @return bool
     */
    abstract public function isRight(): bool;

    /**
     * @return bool
     */
    public function isLeft(): bool
    {
        return !$this->isRight();
    }

    /**
     * @param A $default
     * @return A
     */
    abstract public function getOrElse(mixed $default): mixed;

    /**
     * Safe downcast from Kind<Kind<EitherKind, E>, A> to Either<E, A>.
     *
     * @template F
     * @template B
     * @param Kind<Kind<EitherKind, F>, B> $kind
     * @return Either<F, B>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }

    /**
     * Swap Left and Right.
     *
     * @return Either<A, E>
     */
    abstract public function swap(): self;
}
