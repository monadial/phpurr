<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel\Instances;

use Phpurr\Cats\Kernel\Order;

/**
 * @implements Order<string>
 */
final class StringOrder implements Order
{
    public function compare(mixed $x, mixed $y): int
    {
        $result = strcmp($x, $y);

        if ($result < 0) {
            return -1;
        }

        if ($result > 0) {
            return 1;
        }

        return 0;
    }

    public function eqv(mixed $x, mixed $y): bool
    {
        return $x === $y;
    }

    public function neqv(mixed $x, mixed $y): bool
    {
        return $x !== $y;
    }

    public function max(mixed $x, mixed $y): mixed
    {
        return $this->compare($x, $y) >= 0 ? $x : $y;
    }

    public function min(mixed $x, mixed $y): mixed
    {
        return $this->compare($x, $y) <= 0 ? $x : $y;
    }
}
