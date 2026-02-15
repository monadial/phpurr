<?php

declare(strict_types=1);

namespace Phpurr\Cats\Registry;

final class TypeclassNotFound extends \RuntimeException
{
    public function __construct(string $brand, string $typeclass)
    {
        parent::__construct(
            sprintf('No instance of %s found for brand %s', $typeclass, $brand),
        );
    }
}
