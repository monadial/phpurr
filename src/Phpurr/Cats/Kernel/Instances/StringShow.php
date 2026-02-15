<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel\Instances;

use Phpurr\Cats\Kernel\Show;

/**
 * @implements Show<string>
 */
final class StringShow implements Show
{
    public function show(mixed $a): string
    {
        return '"' . $a . '"';
    }
}
