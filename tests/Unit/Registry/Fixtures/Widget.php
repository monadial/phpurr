<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Registry\Fixtures;

use Phpurr\Cats\Derive\Derives;
use Phpurr\Cats\Kernel\Eq;
use Phpurr\Cats\Kernel\Hash;
use Phpurr\Cats\Kernel\Show;

/**
 * Fixture for testing derived Hash.
 */
#[Derives(Eq::class, Show::class, Hash::class)]
final readonly class Widget
{
    public function __construct(
        public string $name,
        public int $weight,
    ) {
    }
}
