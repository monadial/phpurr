<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * Allows lifting a value into a context and combining independent computations.
 *
 * @template F
 * @extends Apply<F>
 */
interface Applicative extends Apply
{
    /**
     * @template A
     * @param A $a
     * @return Kind<F, A>
     */
    public function pure(mixed $a): Kind;
}
