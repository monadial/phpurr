<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Kind2;
use Phpurr\Cats\Core\BrandAware;

/**
 * Ior (Inclusive-Or) represents a value that is one of:
 * - Left(A): only the left value
 * - Right(B): only the right value
 * - Both(A, B): both left and right values
 *
 * This is useful for computations that can produce both warnings/errors (left)
 * and results (right) simultaneously.
 *
 * @template A The left type
 * @template B The right type
 * @implements Kind2<IorKind, A, B>
 */
abstract class Ior implements Kind2, BrandAware
{
    /**
     * @return class-string The brand class for Ior.
     */
    public static function brand(): string
    {
        return IorKind::class;
    }

    /**
     * Create an Ior containing only a left value.
     *
     * @template C
     * @param C $value
     * @return Ior<C, never>
     */
    public static function left(mixed $value): self
    {
        return new IorLeft($value);
    }

    /**
     * Create an Ior containing only a right value.
     *
     * @template D
     * @param D $value
     * @return Ior<never, D>
     */
    public static function right(mixed $value): self
    {
        return new IorRight($value);
    }

    /**
     * Create an Ior containing both left and right values.
     *
     * @template C
     * @template D
     * @param C $left
     * @param D $right
     * @return Ior<C, D>
     */
    public static function both(mixed $left, mixed $right): self
    {
        return new IorBoth($left, $right);
    }

    /**
     * Exhaustive three-way pattern match.
     *
     * @template C
     * @param callable(A): C $left
     * @param callable(B): C $right
     * @param callable(A, B): C $both
     * @return C
     */
    abstract public function match(callable $left, callable $right, callable $both): mixed;

    /**
     * @return bool
     */
    abstract public function isLeft(): bool;

    /**
     * @return bool
     */
    abstract public function isRight(): bool;

    /**
     * @return bool
     */
    abstract public function isBoth(): bool;

    /**
     * Safe downcast from Kind<Kind<IorKind, A>, B> to Ior<A, B>.
     *
     * @template C
     * @template D
     * @param Kind<Kind<IorKind, C>, D> $kind
     * @return Ior<C, D>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }
}
