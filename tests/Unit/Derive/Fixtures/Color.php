<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Derive\Fixtures;

use Phpurr\Cats\Derive\Derives;
use Phpurr\Cats\Kernel\Eq;
use Phpurr\Cats\Kernel\Show;

#[Derives(Eq::class)]
#[Derives(Show::class)]
final readonly class Color
{
    public function __construct(
        public int $r,
        public int $g,
        public int $b,
    ) {
    }
}
