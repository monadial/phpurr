<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Derive\Fixtures;

use Phpurr\Cats\Derive\Derives;
use Phpurr\Cats\Kernel\Eq;
use Phpurr\Cats\Kernel\Show;
use Phpurr\Cats\Kernel\Semigroup;

#[Derives(Eq::class, Show::class, Semigroup::class)]
final readonly class Person
{
    public function __construct(
        public string $name,
        public int $age,
    ) {
    }
}
