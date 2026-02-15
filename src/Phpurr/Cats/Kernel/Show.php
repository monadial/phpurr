<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel;

/**
 * A type class providing a human-readable string representation.
 *
 * Unlike PHP's __toString(), Show is type-safe and explicit.
 *
 * @template A
 */
interface Show
{
    /**
     * @param A $a
     */
    public function show(mixed $a): string;
}
