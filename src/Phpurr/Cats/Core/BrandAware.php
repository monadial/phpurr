<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * Interface for Kind instances that can report their brand.
 */
interface BrandAware
{
    /**
     * @return class-string The brand class for this type constructor.
     */
    public static function brand(): string;
}
