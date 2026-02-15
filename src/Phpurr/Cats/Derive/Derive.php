<?php

declare(strict_types=1);

namespace Phpurr\Cats\Derive;

use Attribute;

/**
 * Single-typeclass derivation with options.
 *
 * Use this when you need per-typeclass derivation options (e.g., by:).
 * For simple multi-typeclass derivation without options, use #[Derives].
 *
 * Usage:
 *   #[Derive(Ord::class, by: 'x')]    // Order by single field
 *   #[Derive(Hash::class)]             // Derive Hash for all fields
 *   final readonly class Point { ... }
 *
 * @param class-string $typeClass  The typeclass interface to derive
 * @param ?string $by              Single-field derivation: use only this property
 * @param array<string, mixed> $options  Additional deriver-specific options
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class Derive
{
    /**
     * @param class-string $typeClass
     * @param ?string $by
     * @param array<string, mixed> $options
     */
    public function __construct(
        public string $typeClass,
        public ?string $by = null,
        public array $options = [],
    ) {
    }
}
