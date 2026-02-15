<?php

declare(strict_types=1);

namespace Phpurr\Cats\Syntax;

use Phpurr\Cats\Kernel\Eq;

/**
 * Create a closure that checks equality against a fixed value.
 *
 * @param Eq $eqInstance
 * @param mixed $other
 * @return callable(mixed): bool
 */
function eqTo(Eq $eqInstance, mixed $other): \Closure
{
    return fn(mixed $a) => $eqInstance->eqv($a, $other);
}
