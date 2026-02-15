<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Registry\Fixtures;

use DateTimeImmutable;
use Phpurr\Cats\Core\Instance;
use Phpurr\Cats\Kernel\Order;

/**
 * External instance fixture: provides Order for DateTimeImmutable.
 */
#[Instance(Order::class, for: DateTimeImmutable::class)]
final class DateTimeOrd implements Order
{
    public function compare(mixed $x, mixed $y): int
    {
        return $x <=> $y;
    }

    public function eqv(mixed $x, mixed $y): bool
    {
        return $this->compare($x, $y) === 0;
    }

    public function neqv(mixed $x, mixed $y): bool
    {
        return $this->compare($x, $y) !== 0;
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
