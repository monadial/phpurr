<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * A monad — combines Applicative (pure) and FlatMap (flatMap).
 *
 * Laws:
 * - Left identity: flatMap(pure(a), f) === f(a)
 * - Right identity: flatMap(fa, pure) === fa
 * - Associativity (from FlatMap)
 *
 * @template F
 * @extends FlatMap<F>
 * @extends Applicative<F>
 */
interface Monad extends FlatMap, Applicative
{
}
