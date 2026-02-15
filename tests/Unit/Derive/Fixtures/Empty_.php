<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Derive\Fixtures;

use Phpurr\Cats\Derive\Derives;
use Phpurr\Cats\Kernel\Eq;
use Phpurr\Cats\Kernel\Show;
use Phpurr\Cats\Kernel\Order;
use Phpurr\Cats\Kernel\Semigroup;

#[Derives(Eq::class, Show::class, Order::class, Semigroup::class)]
final readonly class Empty_
{
    public function __construct()
    {
    }
}
