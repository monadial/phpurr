<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * Covariant functor — lifts a function into a context.
 *
 * Laws:
 * - Identity: map(fa, id) === fa
 * - Composition: map(map(fa, f), g) === map(fa, g ∘ f)
 *
 * @template F
 * @extends Invariant<F>
 */
interface Functor extends Invariant
{
    /**
     * @template A
     * @template B
     * @param Kind<F, A> $fa
     * @param callable(A): B $f
     * @return Kind<F, B>
     */
    public function map(Kind $fa, callable $f): Kind;
}
