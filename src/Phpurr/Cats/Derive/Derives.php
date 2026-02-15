<?php

declare(strict_types=1);

namespace Phpurr\Cats\Derive;

use Attribute;

/**
 * Marks a class for automatic typeclass instance derivation.
 *
 * Usage:
 *   #[Derives(Eq::class, Show::class)]
 *   final readonly class Point { ... }
 *
 * @param list<class-string> $typeclasses The typeclass interfaces to derive
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final class Derives
{
    /** @var list<class-string> */
    public readonly array $typeclasses;

    public function __construct(string ...$typeclasses)
    {
        $this->typeclasses = array_values($typeclasses);
    }
}
