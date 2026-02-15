<?php

declare(strict_types=1);

namespace Phpurr\Cats\Derive;

use ReflectionClass;

/**
 * Extension of Deriver that supports options like `by:` for single-field derivation.
 *
 * Derivers that want to support the #[Derive(Ord::class, by: 'x')] pattern
 * should implement this interface in addition to Deriver.
 */
interface OptionsAwareDeriver extends Deriver
{
    /**
     * Derive a typeclass instance with explicit options.
     *
     * @param ReflectionClass<object> $class
     * @param DerivationEngine $engine
     * @param ?string $by       Single-field derivation: derive based only on this property
     * @param array<string, mixed> $options Additional deriver-specific options
     * @return object The derived typeclass instance
     */
    public function deriveWithOptions(
        ReflectionClass $class,
        DerivationEngine $engine,
        ?string $by = null,
        array $options = [],
    ): object;
}
