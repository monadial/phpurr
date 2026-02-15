<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel\Instances;

use Phpurr\Cats\Kernel\Hash;

/**
 * @implements Hash<bool>
 */
final class BoolHash implements Hash
{
    public function hash(mixed $a): int
    {
        return $a ? 1 : 0;
    }

    public function eqv(mixed $x, mixed $y): bool
    {
        return $x === $y;
    }

    public function neqv(mixed $x, mixed $y): bool
    {
        return $x !== $y;
    }
}
