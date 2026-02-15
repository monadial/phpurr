<?php

declare(strict_types=1);

namespace Phpurr\Cats\Syntax;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\BrandAware;

/**
 * Extract the brand from a Kind instance.
 *
 * @param Kind $kind
 * @return class-string
 */
function brandOf(Kind $kind): string
{
    if ($kind instanceof BrandAware) {
        return $kind::brand();
    }

    throw new \RuntimeException('Cannot determine brand for ' . get_class($kind) . '. Implement BrandAware.');
}
