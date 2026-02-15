<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * Relates a sequential Monad M to a parallel Applicative F.
 *
 * @template M
 * @template F
 */
interface NonEmptyParallel
{
    /**
     * @template A
     * @param Kind<M, A> $ma
     * @return Kind<F, A>
     */
    public function parallel(Kind $ma): Kind;

    /**
     * @template A
     * @param Kind<F, A> $fa
     * @return Kind<M, A>
     */
    public function sequential(Kind $fa): Kind;
}
