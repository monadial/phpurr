<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\BrandAware;

/**
 * Nested wraps Kind<F, Kind<G, A>> to provide composed Functor/Applicative instances.
 *
 * Given Functor<F> and Functor<G>, we can derive Functor<Nested<F, G, _>>.
 * Given Applicative<F> and Applicative<G>, we can derive Applicative<Nested<F, G, _>>.
 *
 * This type encodes the composition of two type constructors F and G.
 *
 * @template F The outer type constructor brand
 * @template G The inner type constructor brand
 * @template A The value type
 * @implements Kind<NestedKind, A>
 */
final class Nested implements Kind, BrandAware
{
    /**
     * @param Kind<F, Kind<G, A>> $value
     */
    private function __construct(
        private readonly Kind $value,
    ) {
    }

    /**
     * @return class-string The brand class for Nested.
     */
    public static function brand(): string
    {
        return NestedKind::class;
    }

    /**
     * Wrap a Kind<F, Kind<G, A>> into a Nested.
     *
     * @template H The outer type constructor brand
     * @template I The inner type constructor brand
     * @template B The value type
     * @param Kind<H, Kind<I, B>> $value
     * @return Nested<H, I, B>
     */
    public static function of(Kind $value): self
    {
        return new self($value);
    }

    /**
     * Unwrap to get Kind<F, Kind<G, A>>.
     *
     * @return Kind<F, Kind<G, A>>
     */
    public function value(): Kind
    {
        return $this->value;
    }

    /**
     * Safe downcast from Kind<NestedKind, A> to Nested<F, G, A>.
     *
     * @template H
     * @template I
     * @template B
     * @param Kind<NestedKind, B> $kind
     * @return Nested<H, I, B>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }
}
