<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Derive\Fixtures;

use Phpurr\Cats\Derive\Derives;
use Phpurr\Cats\Kernel\Eq;
use Phpurr\Cats\Kernel\Semigroup;

#[Derives(Eq::class, Semigroup::class)]
final readonly class Stats
{
    public function __construct(
        public int $hits,
        public int $misses,
    ) {
    }
}
