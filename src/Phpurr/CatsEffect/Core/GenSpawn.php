<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Core;

use Phpurr\Cats\Core\Kind;

/**
 * A typeclass for effects that can spawn concurrent fibers.
 *
 * @template F
 * @extends MonadCancel<F, \Throwable>
 */
interface GenSpawn extends MonadCancel
{
    /**
     * Start a concurrent fiber.
     * @template A
     * @param Kind<F, A> $fa
     * @return Kind<F, IOFiber<A>>
     */
    public function start(Kind $fa): Kind;

    /**
     * Race two effects, returning the winner and the fiber of the loser.
     * @template A
     * @template B
     * @param Kind<F, A> $fa
     * @param Kind<F, B> $fb
     * @return Kind<F, Either<array{A, IOFiber<B>}, array{IOFiber<A>, B}>>
     */
    public function racePair(Kind $fa, Kind $fb): Kind;

    /**
     * An effect that never completes.
     * @return Kind<F, never>
     */
    public function never(): Kind;

    /**
     * Yield to the scheduler.
     * @return Kind<F, null>
     */
    public function cede(): Kind;
}
