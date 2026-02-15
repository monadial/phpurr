<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Derive\Fixtures;

use Phpurr\Cats\Derive\Derives;
use Phpurr\Cats\Kernel\Eq;
use Phpurr\Cats\Kernel\Show;
use Phpurr\Cats\Kernel\Order;

#[Derives(Eq::class, Show::class, Order::class)]
final readonly class Segment
{
    public function __construct(
        public Point $start,
        public Point $end,
    ) {
    }
}
