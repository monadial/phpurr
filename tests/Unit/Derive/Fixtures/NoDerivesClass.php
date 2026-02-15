<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Derive\Fixtures;

final readonly class NoDerivesClass
{
    public function __construct(
        public int $value,
    ) {
    }
}
