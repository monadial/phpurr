<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * Foldable — type class for data structures that can be folded.
 *
 * @template F
 */
interface Foldable
{
    /**
     * Left-associative eager fold.
     *
     * @template A
     * @template B
     * @param Kind<F, A> $fa
     * @param B $b
     * @param callable(B, A): B $f
     * @return B
     */
    public function foldLeft(Kind $fa, mixed $b, callable $f): mixed;

    /**
     * Right-associative lazy fold using Eval for stack safety.
     *
     * @template A
     * @template B
     * @param Kind<F, A> $fa
     * @param \Phpurr\Cats\Data\Eval_ $lb
     * @param callable(A, \Phpurr\Cats\Data\Eval_): \Phpurr\Cats\Data\Eval_ $f
     * @return \Phpurr\Cats\Data\Eval_
     */
    public function foldRight(Kind $fa, mixed $lb, callable $f): mixed;
}
