<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

use Attribute;

/**
 * Declares a class as a typeclass instance.
 *
 * Self-instance pattern (class IS its own instance):
 *   #[Instance(Eq::class)]
 *   final readonly class Money implements Eq { ... }
 *
 * External instance (for types you don't own):
 *   #[Instance(Ord::class, for: DateTimeImmutable::class)]
 *   final class DateTimeOrd implements Ord { ... }
 *
 * Named strategy (multiple instances of same typeclass for same type):
 *   #[Instance(Monoid::class, for: 'int', strategy: 'product')]
 *   final class IntProductMonoid implements Monoid { ... }
 *
 * @template TC of object
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class Instance
{
    /**
     * @param class-string<TC> $typeClass  The typeclass interface
     * @param ?string $for                 Target type (null = self, class IS the instance)
     * @param ?string $strategy            Named strategy for multiple instances
     * @param int $priority                Higher wins when multiple match
     */
    public function __construct(
        public string $typeClass,
        public ?string $for = null,
        public ?string $strategy = null,
        public int $priority = 0,
    ) {
    }
}
