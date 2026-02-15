<?php

declare(strict_types=1);

namespace Phpurr\Cats\Derive;

use ReflectionClass;
use RuntimeException;

/**
 * Inspects #[Derives] attributes on classes and dispatches to the
 * appropriate Deriver to generate typeclass instances.
 *
 * Results are cached so derivation happens only once per class/typeclass pair.
 */
final class DerivationEngine
{
    /** @var array<string, Deriver> typeclass interface => deriver */
    private array $derivers = [];

    /** @var array<string, array<string, object>> class => typeclass => instance */
    private array $cache = [];

    /**
     * Register a deriver for a typeclass interface.
     */
    public function registerDeriver(Deriver $deriver): void
    {
        $this->derivers[$deriver->typeclassInterface()] = $deriver;
    }

    /**
     * Check whether a class has #[Derives] with the given typeclass listed.
     *
     * Returns false safely for non-existent class names.
     */
    public function canDerive(string $className, string $typeclass): bool
    {
        if (!class_exists($className)) {
            return false;
        }

        $ref = new ReflectionClass($className);
        $attributes = $ref->getAttributes(Derives::class);

        if ($attributes === []) {
            return false;
        }

        foreach ($attributes as $attribute) {
            /** @var Derives $derives */
            $derives = $attribute->newInstance();

            if (in_array($typeclass, $derives->typeclasses, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Derive a typeclass instance for the given class.
     *
     * @param class-string $className
     * @param class-string $typeclass
     * @return object The derived typeclass instance
     * @throws RuntimeException If derivation is not possible
     */
    public function derive(string $className, string $typeclass): object
    {
        if (isset($this->cache[$className][$typeclass])) {
            return $this->cache[$className][$typeclass];
        }

        if (!$this->canDerive($className, $typeclass)) {
            throw new RuntimeException(
                sprintf(
                    'Cannot derive %s for %s: class does not have #[Derives] listing that typeclass',
                    $typeclass,
                    $className,
                ),
            );
        }

        if (!isset($this->derivers[$typeclass])) {
            throw new RuntimeException(
                sprintf('No deriver registered for typeclass %s', $typeclass),
            );
        }

        $ref = new ReflectionClass($className);
        $instance = $this->derivers[$typeclass]->derive($ref, $this);
        $this->cache[$className][$typeclass] = $instance;

        return $instance;
    }
}
