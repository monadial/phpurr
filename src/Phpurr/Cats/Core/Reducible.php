<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * Foldable for non-empty structures. Can reduce without an initial value.
 *
 * @template F
 * @extends Foldable<F>
 */
interface Reducible extends Foldable
{
    /**
     * @template A
     * @template B
     * @param Kind<F, A> $fa
     * @param callable(A): B $f
     * @param callable(B, A): B $g
     * @return B
     */
    public function reduceLeftTo(Kind $fa, callable $f, callable $g): mixed;
}
