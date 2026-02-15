<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel\Instances;

use Phpurr\Cats\Kernel\Eq;

/**
 * @implements Eq<float>
 */
final class FloatEq implements Eq
{
    public function eqv(mixed $x, mixed $y): bool
    {
        return $x === $y;
    }

    public function neqv(mixed $x, mixed $y): bool
    {
        return $x !== $y;
    }
}
