<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * Dual of Monad. Has extract (dual of pure) and coflatMap (dual of flatMap).
 *
 * @template F
 * @extends CoflatMap<F>
 */
interface Comonad extends CoflatMap
{
    /**
     * @template A
     * @param Kind<F, A> $fa
     * @return A
     */
    public function extract(Kind $fa): mixed;
}
