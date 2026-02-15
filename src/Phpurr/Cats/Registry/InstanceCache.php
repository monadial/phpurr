<?php

declare(strict_types=1);

namespace Phpurr\Cats\Registry;

use WeakMap;

/**
 * Multi-layer cache for typeclass instance resolution.
 *
 * Layer 1: WeakMap<object, array<string, object>> — GC-safe per-object cache
 * Layer 2: ClassMeta with WeakReference<ReflectionClass> — metadata cache
 * Layer 3: String-keyed cache — for scalars and explicit registrations
 */
final class InstanceCache
{
    /** @var ?WeakMap<object, array<string, object>> */
    private static ?WeakMap $objectCache = null;

    /** @var array<string, ClassMeta<object>> */
    private static array $metaCache = [];

    /** @var array<string, object> */
    private static array $stringCache = [];

    /** @var int */
    private static int $hits = 0;

    /** @var int */
    private static int $misses = 0;

    /**
     * @return WeakMap<object, array<string, object>>
     */
    private static function objectMap(): WeakMap
    {
        if (self::$objectCache === null) {
            /** @var WeakMap<object, array<string, object>> */
            self::$objectCache = new WeakMap();
        }

        return self::$objectCache;
    }

    /**
     * Get a cached instance for an object target.
     *
     * @param class-string $typeClass
     */
    public static function getForObject(string $typeClass, object $target, ?string $strategy = null): ?object
    {
        $map = self::objectMap();
        $k = self::key($typeClass, '', $strategy);

        if (isset($map[$target][$k])) {
            self::$hits++;
            return $map[$target][$k];
        }

        self::$misses++;
        return null;
    }

    /**
     * Cache an instance for an object target.
     *
     * @param class-string $typeClass
     */
    public static function setForObject(string $typeClass, object $target, object $instance, ?string $strategy = null): void
    {
        $map = self::objectMap();
        $k = self::key($typeClass, '', $strategy);

        $existing = isset($map[$target]) ? $map[$target] : [];
        $existing[$k] = $instance;
        $map[$target] = $existing;
    }

    /**
     * Get cached ClassMeta for a class name.
     *
     * @template T of object
     * @param class-string<T> $className
     * @return ClassMeta<T>
     */
    public static function getClassMeta(string $className): ClassMeta
    {
        if (!isset(self::$metaCache[$className])) {
            self::$metaCache[$className] = ClassMeta::create($className);
        }

        /** @var ClassMeta<T> */
        return self::$metaCache[$className];
    }

    /**
     * Get an instance from the string-keyed cache.
     */
    public static function getByKey(string $key): ?object
    {
        if (isset(self::$stringCache[$key])) {
            self::$hits++;
            return self::$stringCache[$key];
        }

        self::$misses++;
        return null;
    }

    /**
     * Store an instance in the string-keyed cache.
     */
    public static function setByKey(string $key, object $instance): void
    {
        self::$stringCache[$key] = $instance;
    }

    /**
     * Build a cache key from typeclass, target type, and optional strategy.
     *
     * @param class-string $typeClass
     */
    public static function key(string $typeClass, string $forType, ?string $strategy = null): string
    {
        $key = $typeClass . '@' . $forType;
        if ($strategy !== null) {
            $key .= '#' . $strategy;
        }

        return $key;
    }

    /**
     * Return cache statistics for diagnostics.
     *
     * @return array{hits: int, misses: int, meta_entries: int, string_entries: int}
     */
    public static function stats(): array
    {
        return [
            'hits' => self::$hits,
            'misses' => self::$misses,
            'meta_entries' => count(self::$metaCache),
            'string_entries' => count(self::$stringCache),
        ];
    }

    /**
     * Reset all caches. Intended for testing.
     */
    public static function reset(): void
    {
        self::$objectCache = null;
        self::$metaCache = [];
        self::$stringCache = [];
        self::$hits = 0;
        self::$misses = 0;
    }
}
