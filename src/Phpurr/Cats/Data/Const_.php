<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Kind2;
use Phpurr\Cats\Core\BrandAware;

/**
 * Const_ holds a value of type C with a phantom type parameter A.
 *
 * This is useful for accumulating values during traversal while
 * ignoring the element type. The underscore suffix avoids conflict
 * with PHP's `const` keyword.
 *
 * In Scala Cats this is `Const[C, A]`.
 *
 * @template C The constant value type
 * @template A The phantom type parameter
 * @implements Kind2<Const_Kind, C, A>
 */
final class Const_ implements Kind2, BrandAware
{
    /**
     * @param C $value
     */
    private function __construct(
        private readonly mixed $value,
    ) {
    }

    /**
     * @return class-string The brand class for Const_.
     */
    public static function brand(): string
    {
        return Const_Kind::class;
    }

    /**
     * Create a Const_ wrapping the given value.
     *
     * @template D
     * @param D $value
     * @return Const_<D, never>
     */
    public static function of(mixed $value): self
    {
        return new self($value);
    }

    /**
     * Extract the constant value.
     *
     * @return C
     */
    public function getConst(): mixed
    {
        return $this->value;
    }

    /**
     * Change the phantom type parameter A.
     *
     * Since A is phantom (not used), this is an identity on the value.
     *
     * @template B
     * @return Const_<C, B>
     */
    public function retag(): self
    {
        /** @var Const_<C, B> $this */
        return $this;
    }

    /**
     * Safe downcast from Kind<Kind<Const_Kind, C>, A> to Const_<C, A>.
     *
     * @template D
     * @template B
     * @param Kind<Kind<Const_Kind, D>, B> $kind
     * @return Const_<D, B>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }
}
