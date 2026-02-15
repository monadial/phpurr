<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel\Instances;

use Phpurr\Cats\Kernel\Hash;

/**
 * @implements Hash<string>
 */
final class StringHash implements Hash
{
    public function hash(mixed $a): int
    {
        return crc32($a);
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
