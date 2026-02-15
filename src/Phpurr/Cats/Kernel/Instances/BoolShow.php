<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel\Instances;

use Phpurr\Cats\Kernel\Show;

/**
 * @implements Show<bool>
 */
final class BoolShow implements Show
{
    public function show(mixed $a): string
    {
        return $a ? 'true' : 'false';
    }
}
