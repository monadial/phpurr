<?php

declare(strict_types=1);

namespace Phpurr\Cats\Registry;

use RuntimeException;

/**
 * Thrown when the Instances facade cannot resolve a typeclass instance.
 */
final class InstanceNotFoundException extends RuntimeException
{
    public function __construct(string $typeClass, string $forType, ?string $strategy = null)
    {
        $msg = sprintf(
            'No instance of %s found for type %s',
            $typeClass,
            $forType,
        );

        if ($strategy !== null) {
            $msg .= sprintf(' (strategy: %s)', $strategy);
        }

        parent::__construct($msg);
    }
}
