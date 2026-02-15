<?php

declare(strict_types=1);

namespace Phpurr\Cats\Derive;

use ReflectionClass;

/**
 * Interface for typeclass derivers.
 *
 * A deriver inspects a class via reflection and produces a typeclass
 * instance (e.g., an Eq, Show, or Order implementation) automatically.
 */
interface Deriver
{
    /**
     * Returns the typeclass interface this deriver produces.
     *
     * @return class-string
     */
    public function typeclassInterface(): string;

    /**
     * Derive a typeclass instance for the given class.
     *
     * @param ReflectionClass<object> $class
     * @param DerivationEngine $engine Used to resolve nested instances
     * @return object The derived typeclass instance
     */
    public function derive(ReflectionClass $class, DerivationEngine $engine): object;
}
