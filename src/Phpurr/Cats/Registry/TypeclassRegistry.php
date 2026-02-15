<?php

declare(strict_types=1);

namespace Phpurr\Cats\Registry;

final class TypeclassRegistry
{
    private static ?self $globalInstance = null;

    /** @var array<string, array<string, callable>> */
    private array $factories = [];

    /** @var array<string, array<string, object>> */
    private array $cache = [];

    public function register(string $brand, string $typeclass, callable $factory): void
    {
        $this->factories[$brand][$typeclass] = $factory;
        unset($this->cache[$brand][$typeclass]);
    }

    /**
     * @template TC of object
     * @param class-string<TC> $typeclass
     * @return TC
     * @throws TypeclassNotFound
     */
    public function resolve(string $brand, string $typeclass): object
    {
        if (isset($this->cache[$brand][$typeclass])) {
            /** @var TC */
            return $this->cache[$brand][$typeclass];
        }

        if (!isset($this->factories[$brand][$typeclass])) {
            throw new TypeclassNotFound($brand, $typeclass);
        }

        $instance = ($this->factories[$brand][$typeclass])();
        $this->cache[$brand][$typeclass] = $instance;

        /** @var TC */
        return $instance;
    }

    public static function global(): self
    {
        if (self::$globalInstance === null) {
            self::$globalInstance = new self();
        }

        return self::$globalInstance;
    }

    public static function resetGlobal(): void
    {
        self::$globalInstance = null;
    }
}
