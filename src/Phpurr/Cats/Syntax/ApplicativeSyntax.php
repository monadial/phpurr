<?php

declare(strict_types=1);

namespace Phpurr\Cats\Syntax;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Apply;
use Phpurr\Cats\Registry\TypeclassRegistry;

/**
 * Apply a function in context to a value in context.
 *
 * @return callable(Kind): Kind
 */
function ap(Kind $ff): \Closure
{
    return function (Kind $fa) use ($ff): Kind {
        $brand = brandOf($fa);
        /** @var Apply $apply */
        $apply = TypeclassRegistry::global()->resolve($brand, Apply::class);
        return $apply->ap($ff, $fa);
    };
}
