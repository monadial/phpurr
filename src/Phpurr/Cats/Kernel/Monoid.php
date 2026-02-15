<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel;

/**
 * A Semigroup with an identity element.
 *
 * Laws:
 * - Left identity: combine(empty(), x) === x
 * - Right identity: combine(x, empty()) === x
 * - Associativity (inherited from Semigroup)
 *
 * @template A
 * @extends Semigroup<A>
 */
interface Monoid extends Semigroup
{
    /**
     * @return A
     */
    public function empty(): mixed;

    /**
     * Combine all values, using empty() as the starting value.
     *
     * @param iterable<A> $values
     * @return A
     */
    public function combineAll(iterable $values): mixed;
}
