<?php

declare(strict_types=1);

namespace Phpurr\Cats\Registry;

use Phpurr\Cats\Core\Instance;
use Phpurr\Cats\Derive\Derive;
use Phpurr\Cats\Derive\Derives;
use ReflectionClass;
use ReflectionProperty;
use WeakReference;

/**
 * Cached class metadata: attributes, properties, and a WeakReference
 * to the ReflectionClass so the reflection can be GC'd when not in use.
 *
 * @template T of object
 */
final class ClassMeta
{
    /** @var list<Instance> */
    public readonly array $instances;

    /** @var list<Derives> */
    public readonly array $derives;

    /** @var list<Derive> */
    public readonly array $singleDerives;

    /** @var list<ReflectionProperty> */
    public readonly array $readonlyProperties;

    /** @var WeakReference<ReflectionClass<T>> */
    private WeakReference $weakRef;

    /** @var ?ReflectionClass<T> */
    private ?ReflectionClass $strongRef;

    /**
     * @param class-string<T> $className
     */
    private function __construct(
        public readonly string $className,
    ) {
        $ref = new ReflectionClass($className);
        $this->strongRef = $ref;
        $this->weakRef = WeakReference::create($ref);

        // Parse #[Instance] attributes
        $instances = [];
        foreach ($ref->getAttributes(Instance::class) as $attr) {
            $instances[] = $attr->newInstance();
        }
        $this->instances = $instances;

        // Parse #[Derives] attributes
        $derives = [];
        foreach ($ref->getAttributes(Derives::class) as $attr) {
            $derives[] = $attr->newInstance();
        }
        $this->derives = $derives;

        // Parse #[Derive] attributes (single-typeclass with options)
        $singleDerives = [];
        foreach ($ref->getAttributes(Derive::class) as $attr) {
            $singleDerives[] = $attr->newInstance();
        }
        $this->singleDerives = $singleDerives;

        // Collect readonly properties
        $props = [];
        foreach ($ref->getProperties() as $prop) {
            if ($prop->isReadOnly()) {
                $props[] = $prop;
            }
        }
        $this->readonlyProperties = $props;
    }

    /**
     * @template U of object
     * @param class-string<U> $className
     * @return self<U>
     */
    public static function create(string $className): self
    {
        /** @var self<U> */
        return new self($className);
    }

    /**
     * @return ReflectionClass<T>
     */
    public function reflection(): ReflectionClass
    {
        $ref = $this->weakRef->get();
        if ($ref !== null) {
            return $ref;
        }

        $ref = new ReflectionClass($this->className);
        $this->weakRef = WeakReference::create($ref);

        return $ref;
    }

    /**
     * Check whether the class implements a given interface.
     *
     * @param class-string $interface
     */
    public function implements(string $interface): bool
    {
        return $this->reflection()->implementsInterface($interface);
    }

    /**
     * Find a self-instance declaration (for: null) matching the given typeclass
     * and optional strategy.
     *
     * @param class-string $typeClass
     */
    public function findSelfInstance(string $typeClass, ?string $strategy = null): ?Instance
    {
        foreach ($this->instances as $inst) {
            if ($inst->typeClass === $typeClass && $inst->for === null && $inst->strategy === $strategy) {
                return $inst;
            }
        }

        return null;
    }

    /**
     * Find external instance declarations (for: != null) matching the given typeclass,
     * target type, and optional strategy.
     *
     * @param class-string $typeClass
     * @return ?Instance
     */
    public function findExternalInstance(string $typeClass, string $forType, ?string $strategy = null): ?Instance
    {
        $best = null;
        foreach ($this->instances as $inst) {
            if ($inst->typeClass === $typeClass && $inst->for === $forType && $inst->strategy === $strategy) {
                if ($best === null || $inst->priority > $best->priority) {
                    $best = $inst;
                }
            }
        }

        return $best;
    }

    /**
     * Find a #[Derives] or #[Derive] listing for the given typeclass.
     *
     * Returns the Derives attribute if found in multi-typeclass form,
     * or synthesizes one from a matching Derive attribute.
     */
    public function findDerive(string $typeClass): ?Derives
    {
        // Check #[Derives(...)] (multi-typeclass)
        foreach ($this->derives as $d) {
            if (in_array($typeClass, $d->typeclasses, true)) {
                return $d;
            }
        }

        // Check #[Derive(typeClass: ...)] (single-typeclass)
        foreach ($this->singleDerives as $d) {
            if ($d->typeClass === $typeClass) {
                return new Derives($typeClass);
            }
        }

        return null;
    }

    /**
     * Find a #[Derive] attribute for the given typeclass, returning
     * the full Derive object with options (by:, etc.).
     *
     * @param class-string $typeClass
     */
    public function findDeriveWithOptions(string $typeClass): ?Derive
    {
        foreach ($this->singleDerives as $d) {
            if ($d->typeClass === $typeClass) {
                return $d;
            }
        }

        return null;
    }

    /**
     * Release the strong reference to allow the ReflectionClass to be
     * collected when no other code holds it.
     */
    public function releaseStrongRef(): void
    {
        $this->strongRef = null;
    }
}
