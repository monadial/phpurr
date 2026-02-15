<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel;

/**
 * A type class for types that have an associative binary operation.
 *
 * Laws:
 * - Associativity: combine(combine(x, y), z) === combine(x, combine(y, z))
 *
 * @template A
 */
interface Semigroup
{
    /**
     * @param A $x
     * @param A $y
     * @return A
     */
    public function combine(mixed $x, mixed $y): mixed;
}
