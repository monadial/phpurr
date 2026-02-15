<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel;

/**
 * A type class for types that have a total ordering.
 *
 * Laws:
 * - Totality: compare(x, y) returns -1, 0, or 1
 * - Transitivity: if compare(x, y) <= 0 && compare(y, z) <= 0 then compare(x, z) <= 0
 * - Antisymmetry: if compare(x, y) <= 0 && compare(y, x) <= 0 then eqv(x, y)
 *
 * @template A
 * @extends Eq<A>
 */
interface Order extends Eq
{
    /**
     * @param A $x
     * @param A $y
     * @return int -1, 0, or 1
     */
    public function compare(mixed $x, mixed $y): int;

    /**
     * @param A $x
     * @param A $y
     * @return A
     */
    public function max(mixed $x, mixed $y): mixed;

    /**
     * @param A $x
     * @param A $y
     * @return A
     */
    public function min(mixed $x, mixed $y): mixed;
}
