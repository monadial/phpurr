<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel;

use Phpurr\Cats\Core\TypeClass;

/**
 * A type class for types that can be hashed.
 *
 * Laws:
 * - Consistency with Eq: if eqv(a, b) then hash(a) === hash(b)
 * - (The converse is NOT required: hash collisions are allowed)
 *
 * @template A
 * @extends Eq<A>
 */
#[TypeClass]
interface Hash extends Eq
{
    /**
     * Compute an integer hash code for the given value.
     *
     * @param A $a
     */
    public function hash(mixed $a): int;
}
