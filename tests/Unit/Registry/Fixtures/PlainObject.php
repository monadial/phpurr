<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Registry\Fixtures;

/**
 * Plain object with no attributes — used to test resolution failure.
 */
final readonly class PlainObject
{
    public function __construct(
        public int $value,
    ) {
    }
}
