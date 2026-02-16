<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Core;

use Phpurr\Cats\Core\Kind;

/**
 * A typeclass for effects that support asynchronous computations.
 *
 * Combines Sync (synchronous side effects) with GenTemporal (time + concurrency).
 *
 * @template F
 * @extends Sync<F>
 * @extends GenTemporal<F>
 */
interface Async extends Sync, GenTemporal
{
    /**
     * Create an asynchronous IO from a callback-based API.
     *
     * The callback receives a function `callable(Either): void` to signal completion.
     * It returns an optional finalizer `IO<mixed>|null`.
     *
     * @template A
     * @param callable(callable(\Phpurr\Cats\Data\Either): void): (\Phpurr\CatsEffect\IO|null) $cb
     * @return Kind<F, A>
     */
    public function async(callable $cb): Kind;
}
