<?php

declare(strict_types=1);

namespace Phpurr\Cats\Syntax;

use Phpurr\Cats\Kernel\Show;

/**
 * Create a closure that shows a value using the given Show instance.
 *
 * @param Show $showInstance
 * @return callable(mixed): string
 */
function show(Show $showInstance): \Closure
{
    return fn(mixed $a) => $showInstance->show($a);
}
