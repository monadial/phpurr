<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * SemigroupK — associative binary operation on type constructors.
 * Unlike Semigroup (kind *), SemigroupK operates on kind * -> *.
 *
 * @template F
 */
interface SemigroupK
{
    /**
     * @template A
     * @param Kind<F, A> $x
     * @param Kind<F, A> $y
     * @return Kind<F, A>
     */
    public function combineK(Kind $x, Kind $y): Kind;
}
