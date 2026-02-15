<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * Invariant functor — the root of the variance hierarchy.
 *
 * @template F The brand
 */
interface Invariant
{
    /**
     * @template A
     * @template B
     * @param Kind<F, A> $fa
     * @param callable(A): B $f
     * @param callable(B): A $g
     * @return Kind<F, B>
     */
    public function imap(Kind $fa, callable $f, callable $g): Kind;
}
