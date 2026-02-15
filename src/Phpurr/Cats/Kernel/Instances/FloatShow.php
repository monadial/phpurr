<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel\Instances;

use Phpurr\Cats\Kernel\Show;

/**
 * @implements Show<float>
 */
final class FloatShow implements Show
{
    public function show(mixed $a): string
    {
        return (string) $a;
    }
}
