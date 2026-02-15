<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel;

/**
 * A type class used to determine equality between two instances of the same type.
 *
 * Laws:
 * - Reflexivity: eqv(x, x) === true
 * - Symmetry: eqv(x, y) === eqv(y, x)
 * - Transitivity: if eqv(x, y) && eqv(y, z) then eqv(x, z)
 *
 * @template A
 */
interface Eq
{
    /**
     * @param A $x
     * @param A $y
     */
    public function eqv(mixed $x, mixed $y): bool;

    /**
     * @param A $x
     * @param A $y
     */
    public function neqv(mixed $x, mixed $y): bool;
}
