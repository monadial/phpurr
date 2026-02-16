<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Core;

use Phpurr\Cats\Core\Kind;

/**
 * A typeclass for effects that support time-based operations.
 *
 * @template F
 * @extends GenConcurrent<F>
 */
interface GenTemporal extends GenConcurrent
{
    /**
     * Suspend for a given duration.
     * @param float $seconds Duration in seconds
     * @return Kind<F, null>
     */
    public function sleep(float $seconds): Kind;

    /**
     * Run an effect with a timeout, falling back if it doesn't complete in time.
     * @template A
     * @param Kind<F, A> $fa
     * @param float $seconds Timeout in seconds
     * @param Kind<F, A> $fallback
     * @return Kind<F, A>
     */
    public function timeoutTo(Kind $fa, float $seconds, Kind $fallback): Kind;
}
