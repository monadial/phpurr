<?php

declare(strict_types=1);

namespace Phpurr\Cats\Registry;

use Phpurr\Cats\Derive\DerivationEngine;

final class TypeclassRegistry
{
    private static ?self $globalInstance = null;

    /** @var array<string, array<string, callable>> */
    private array $factories = [];

    /** @var array<string, array<string, object>> */
    private array $cache = [];

    private ?DerivationEngine $derivationEngine = null;

    public function register(string $brand, string $typeclass, callable $factory): void
    {
        $this->factories[$brand][$typeclass] = $factory;
        unset($this->cache[$brand][$typeclass]);
    }

    public function setDerivationEngine(DerivationEngine $engine): void
    {
        $this->derivationEngine = $engine;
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

        if (isset($this->factories[$brand][$typeclass])) {
            $instance = ($this->factories[$brand][$typeclass])();
            $this->cache[$brand][$typeclass] = $instance;

            /** @var TC */
            return $instance;
        }

        if ($this->derivationEngine !== null && $this->derivationEngine->canDerive($brand, $typeclass)) {
            $instance = $this->derivationEngine->derive($brand, $typeclass);
            $this->cache[$brand][$typeclass] = $instance;

            /** @var TC */
            return $instance;
        }

        throw new TypeclassNotFound($brand, $typeclass);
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
