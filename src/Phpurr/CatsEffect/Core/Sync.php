<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Core;

use Phpurr\Cats\Core\Kind;

/**
 * A typeclass for synchronous side-effectful computations.
 *
 * @template F
 * @extends MonadCancel<F, \Throwable>
 */
interface Sync extends MonadCancel
{
    /**
     * Suspend a side-effectful computation.
     * @template A
     * @param callable(): A $thunk
     * @return Kind<F, A>
     */
    public function delay(callable $thunk): Kind;

    /**
     * Suspend a blocking side-effectful computation.
     * @template A
     * @param callable(): A $thunk
     * @return Kind<F, A>
     */
    public function blocking(callable $thunk): Kind;
}
