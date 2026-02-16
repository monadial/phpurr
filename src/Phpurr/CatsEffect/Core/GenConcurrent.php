<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Core;

use Phpurr\Cats\Core\Kind;

/**
 * A typeclass for effects that support concurrent primitives (Ref, Deferred).
 *
 * @template F
 * @extends GenSpawn<F>
 */
interface GenConcurrent extends GenSpawn
{
    /**
     * Create a mutable reference.
     * @template A
     * @param A $a Initial value
     * @return Kind<F, Ref<A>>
     */
    public function ref(mixed $a): Kind;

    /**
     * Create a single-assignment promise.
     * @template A
     * @return Kind<F, Deferred<A>>
     */
    public function deferred(): Kind;
}
