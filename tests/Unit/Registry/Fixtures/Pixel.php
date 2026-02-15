<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Registry\Fixtures;

use Phpurr\Cats\Derive\Derive;
use Phpurr\Cats\Derive\Derives;
use Phpurr\Cats\Kernel\Eq;
use Phpurr\Cats\Kernel\Hash;
use Phpurr\Cats\Kernel\Order;
use Phpurr\Cats\Kernel\Show;

/**
 * Fixture using both #[Derives] and #[Derive] with by: option.
 *
 * Order is derived by 'x' only (single-field derivation).
 * Eq, Show, Hash are derived across all properties.
 */
#[Derives(Eq::class, Show::class)]
#[Derive(Order::class, by: 'x')]
#[Derive(Hash::class)]
final readonly class Pixel
{
    public function __construct(
        public int $x,
        public int $y,
        public string $color,
    ) {
    }
}
