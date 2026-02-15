<?php

declare(strict_types=1);

namespace Phpurr\Cats\Registry;

use Phpurr\Cats\Core\Instance;
use Phpurr\Cats\Derive\Derive;
use Phpurr\Cats\Derive\DerivationEngine;
use Phpurr\Cats\Derive\Derivers\EqDeriver;
use Phpurr\Cats\Derive\Derivers\HashDeriver;
use Phpurr\Cats\Derive\Derivers\OrderDeriver;
use Phpurr\Cats\Derive\Derivers\SemigroupDeriver;
use Phpurr\Cats\Derive\Derivers\ShowDeriver;
use Phpurr\Cats\Kernel\Eq;
use Phpurr\Cats\Kernel\Hash;
use Phpurr\Cats\Kernel\Order;
use Phpurr\Cats\Kernel\Semigroup;
use Phpurr\Cats\Kernel\Show;
use ReflectionClass;

/**
 * Ergonomic static facade for value-level typeclass instance resolution.
 *
 * This is the primary API for resolving kernel-level typeclasses
 * (Eq, Show, Order, Semigroup, Monoid, Hash) for concrete types.
 *
 * Resolution order (coldResolve):
 *   1. Manual registration (via register())
 *   2. #[Instance] self-instance (class IS the instance, for: null)
 *   3. #[Instance(for: ...)] external instances (scanned known classes)
 *   4. #[Derives] / #[Derive] attribute derivation (via DerivationEngine)
 *   5. Ancestor walking (parent classes, interfaces)
 *   6. Throw InstanceNotFoundException
 *
 * The existing TypeclassRegistry remains for HKT-level instances
 * (Functor, Monad, etc.) that use brand resolution.
 */
final class Instances
{
    /** @var array<string, object> Manual registrations keyed by cache key */
    private static array $manual = [];

    /** @var array<string, list<class-string>> External instance class index: typeClass => [provider class names] */
    private static array $externalIndex = [];

    private static ?DerivationEngine $derivationEngine = null;

    private static bool $booted = false;

    // -----------------------------------------------------------------
    // Primary API
    // -----------------------------------------------------------------

    /**
     * Resolve a typeclass instance for a given type name (class-string or scalar name).
     *
     * @template TC of object
     * @param class-string<TC> $typeClass
     * @param string $forType  Class name or scalar type name (int, string, float, bool)
     * @return TC
     * @throws InstanceNotFoundException
     */
    public static function resolve(string $typeClass, string $forType, ?string $strategy = null): object
    {
        self::boot();

        $key = InstanceCache::key($typeClass, $forType, $strategy);

        // Check string cache (covers manual + previously resolved)
        $cached = InstanceCache::getByKey($key);
        if ($cached !== null) {
            /** @var TC */
            return $cached;
        }

        $instance = self::coldResolve($typeClass, $forType, $strategy);
        InstanceCache::setByKey($key, $instance);

        /** @var TC */
        return $instance;
    }

    /**
     * Resolve a typeclass instance for a given object target.
     *
     * Uses the object's class name and also caches per-object via WeakMap.
     *
     * @template TC of object
     * @param class-string<TC> $typeClass
     * @return TC
     * @throws InstanceNotFoundException
     */
    public static function for_(string $typeClass, object $target, ?string $strategy = null): object
    {
        self::boot();

        // Layer 1: WeakMap per-object cache
        $cached = InstanceCache::getForObject($typeClass, $target, $strategy);
        if ($cached !== null) {
            /** @var TC */
            return $cached;
        }

        $forType = $target::class;
        $instance = self::resolve($typeClass, $forType, $strategy);

        InstanceCache::setForObject($typeClass, $target, $instance, $strategy);

        /** @var TC */
        return $instance;
    }

    /**
     * Check whether a typeclass instance can be resolved for a type.
     *
     * @param class-string $typeClass
     * @param object|string $forType  An object or a type name string
     */
    public static function has(string $typeClass, object|string $forType, ?string $strategy = null): bool
    {
        try {
            $typeName = is_object($forType) ? $forType::class : $forType;
            self::resolve($typeClass, $typeName, $strategy);

            return true;
        } catch (InstanceNotFoundException) {
            return false;
        }
    }

    // -----------------------------------------------------------------
    // Registration
    // -----------------------------------------------------------------

    /**
     * Manually register a typeclass instance for a type.
     * Manual registrations have the highest priority.
     *
     * @param class-string $typeClass
     */
    public static function register(string $typeClass, string $forType, object $instance, ?string $strategy = null): void
    {
        $key = InstanceCache::key($typeClass, $forType, $strategy);
        self::$manual[$key] = $instance;
        InstanceCache::setByKey($key, $instance);
    }

    /**
     * Register a class as an external instance provider.
     *
     * The class must have #[Instance(for: ...)] attributes.
     * This is used to make the Instances facade aware of external
     * instance classes that aren't auto-discovered.
     *
     * @param class-string $providerClass
     */
    public static function registerProvider(string $providerClass): void
    {
        if (!class_exists($providerClass)) {
            return;
        }

        $ref = new ReflectionClass($providerClass);
        foreach ($ref->getAttributes(Instance::class) as $attr) {
            /** @var Instance $inst */
            $inst = $attr->newInstance();
            if ($inst->for !== null) {
                self::$externalIndex[$inst->typeClass][] = $providerClass;
            }
        }
    }

    // -----------------------------------------------------------------
    // Shorthand operations
    // -----------------------------------------------------------------

    /**
     * Test equality of two objects using their Eq instance.
     */
    public static function eq(object $a, object $b): bool
    {
        /** @var Eq<object> $inst */
        $inst = self::for_(Eq::class, $a);

        return $inst->eqv($a, $b);
    }

    /**
     * Compare two objects using their Order instance.
     *
     * @return int -1, 0, or 1
     */
    public static function compare(object $a, object $b): int
    {
        /** @var Order<object> $inst */
        $inst = self::for_(Order::class, $a);

        return $inst->compare($a, $b);
    }

    /**
     * Show an object using its Show instance.
     */
    public static function show(object $a): string
    {
        /** @var Show<object> $inst */
        $inst = self::for_(Show::class, $a);

        return $inst->show($a);
    }

    /**
     * Combine two objects using their Semigroup instance.
     */
    public static function combine(object $a, object $b): mixed
    {
        /** @var Semigroup<object> $inst */
        $inst = self::for_(Semigroup::class, $a);

        return $inst->combine($a, $b);
    }

    /**
     * Hash an object using its Hash instance.
     */
    public static function hash(object $a): int
    {
        /** @var Hash $inst */
        $inst = self::for_(Hash::class, $a);

        return $inst->hash($a);
    }

    // -----------------------------------------------------------------
    // Diagnostics & testing
    // -----------------------------------------------------------------

    /**
     * Return cache and registration statistics.
     *
     * @return array{cache: array{hits: int, misses: int, meta_entries: int, string_entries: int}, manual_count: int, external_providers: int}
     */
    public static function stats(): array
    {
        return [
            'cache' => InstanceCache::stats(),
            'manual_count' => count(self::$manual),
            'external_providers' => count(self::$externalIndex),
        ];
    }

    /**
     * Reset all state. Intended for testing.
     */
    public static function reset(): void
    {
        self::$manual = [];
        self::$externalIndex = [];
        self::$derivationEngine = null;
        self::$booted = false;
        InstanceCache::reset();
    }

    /**
     * Get or create the shared DerivationEngine.
     */
    public static function derivationEngine(): DerivationEngine
    {
        if (self::$derivationEngine === null) {
            self::$derivationEngine = new DerivationEngine();
            self::$derivationEngine->registerDeriver(new EqDeriver());
            self::$derivationEngine->registerDeriver(new ShowDeriver());
            self::$derivationEngine->registerDeriver(new OrderDeriver());
            self::$derivationEngine->registerDeriver(new SemigroupDeriver());
            self::$derivationEngine->registerDeriver(new HashDeriver());
        }

        return self::$derivationEngine;
    }

    /**
     * Set a custom DerivationEngine (useful for testing).
     */
    public static function setDerivationEngine(DerivationEngine $engine): void
    {
        self::$derivationEngine = $engine;
    }

    // -----------------------------------------------------------------
    // Internal
    // -----------------------------------------------------------------

    /**
     * Cold resolve: walk the resolution chain for a typeclass instance.
     *
     * @template TC of object
     * @param class-string<TC> $typeClass
     * @return TC
     * @throws InstanceNotFoundException
     */
    private static function coldResolve(string $typeClass, string $forType, ?string $strategy = null): object
    {
        // 1. Manual registration
        $key = InstanceCache::key($typeClass, $forType, $strategy);
        if (isset(self::$manual[$key])) {
            /** @var TC */
            return self::$manual[$key];
        }

        // For classes only (not scalars like int, string, etc.)
        if (class_exists($forType)) {
            // 2. #[Instance] self-instance (class IS the instance)
            $meta = InstanceCache::getClassMeta($forType);
            $selfInst = $meta->findSelfInstance($typeClass, $strategy);
            if ($selfInst !== null && $meta->implements($typeClass)) {
                // The target class itself is the instance.
                // Use newInstanceWithoutConstructor() to create a sentinel:
                // typeclass methods receive operands as parameters and typically
                // do not rely on $this state.
                $ref = $meta->reflection();
                $constructor = $ref->getConstructor();
                if ($constructor === null || $constructor->getNumberOfRequiredParameters() === 0) {
                    /** @var TC */
                    return $ref->newInstance();
                }

                // Class has required constructor params — create without constructor
                /** @var TC */
                return $ref->newInstanceWithoutConstructor();
            }

            // 3. #[Instance(for: ...)] external instances
            $external = self::findExternalInstance($typeClass, $forType, $strategy);
            if ($external !== null) {
                /** @var TC */
                return $external;
            }

            // 4. #[Derives] / #[Derive] attribute derivation
            $derived = self::tryDerive($typeClass, $forType);
            if ($derived !== null) {
                /** @var TC */
                return $derived;
            }

            // 5. Ancestor walking: check parent classes, then interfaces
            $ancestorInstance = self::walkAncestors($typeClass, $forType, $strategy);
            if ($ancestorInstance !== null) {
                /** @var TC */
                return $ancestorInstance;
            }
        }

        // 6. No instance found
        throw new InstanceNotFoundException($typeClass, $forType, $strategy);
    }

    /**
     * Search registered external instance providers.
     */
    private static function findExternalInstance(string $typeClass, string $forType, ?string $strategy = null): ?object
    {
        $providers = self::$externalIndex[$typeClass] ?? [];
        $best = null;
        $bestPriority = PHP_INT_MIN;

        foreach ($providers as $providerClass) {
            $meta = InstanceCache::getClassMeta($providerClass);
            $inst = $meta->findExternalInstance($typeClass, $forType, $strategy);

            if ($inst !== null && $inst->priority > $bestPriority) {
                $best = $providerClass;
                $bestPriority = $inst->priority;
            }
        }

        if ($best !== null) {
            $ref = new ReflectionClass($best);
            $constructor = $ref->getConstructor();
            if ($constructor === null || $constructor->getNumberOfRequiredParameters() === 0) {
                return $ref->newInstance();
            }
        }

        return null;
    }

    /**
     * Try to derive an instance using the DerivationEngine.
     *
     * Checks both #[Derives] and #[Derive] attributes.
     */
    private static function tryDerive(string $typeClass, string $forType): ?object
    {
        $engine = self::derivationEngine();

        // Check #[Derive] with options first (has higher specificity)
        if (class_exists($forType)) {
            $meta = InstanceCache::getClassMeta($forType);
            $deriveAttr = $meta->findDeriveWithOptions($typeClass);
            if ($deriveAttr !== null) {
                return $engine->deriveWithOptions(
                    $forType,
                    $typeClass,
                    $deriveAttr->by,
                    $deriveAttr->options,
                );
            }
        }

        // Check #[Derives] (multi-typeclass)
        if ($engine->canDerive($forType, $typeClass)) {
            return $engine->derive($forType, $typeClass);
        }

        return null;
    }

    /**
     * Walk the class hierarchy (parent classes then interfaces)
     * looking for a registered instance.
     */
    private static function walkAncestors(string $typeClass, string $forType, ?string $strategy = null): ?object
    {
        if (!class_exists($forType)) {
            return null;
        }

        $ref = new ReflectionClass($forType);

        // Walk parent classes
        $parent = $ref->getParentClass();
        while ($parent !== false) {
            $parentName = $parent->getName();
            $key = InstanceCache::key($typeClass, $parentName, $strategy);

            // Check manual registrations for ancestor
            if (isset(self::$manual[$key])) {
                return self::$manual[$key];
            }

            // Check if ancestor has self-instance
            if (class_exists($parentName)) {
                $parentMeta = InstanceCache::getClassMeta($parentName);
                $selfInst = $parentMeta->findSelfInstance($typeClass, $strategy);
                if ($selfInst !== null && $parentMeta->implements($typeClass)) {
                    $parentRef = $parentMeta->reflection();
                    $constructor = $parentRef->getConstructor();
                    if ($constructor === null || $constructor->getNumberOfRequiredParameters() === 0) {
                        return $parentRef->newInstance();
                    }
                }

                // Check derivation for ancestor
                $derived = self::tryDerive($typeClass, $parentName);
                if ($derived !== null) {
                    return $derived;
                }
            }

            $parent = $parent->getParentClass();
        }

        // Walk interfaces
        foreach ($ref->getInterfaceNames() as $interfaceName) {
            $key = InstanceCache::key($typeClass, $interfaceName, $strategy);
            if (isset(self::$manual[$key])) {
                return self::$manual[$key];
            }
        }

        return null;
    }

    /**
     * Bootstrap the default scalar instances if not already done.
     */
    private static function boot(): void
    {
        if (self::$booted) {
            return;
        }

        self::$booted = true;
        // Scalar instances are registered via Bootstrap::registerScalarInstances()
        // which is called from init.php
    }
}
