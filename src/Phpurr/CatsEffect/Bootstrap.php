<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect;

use Phpurr\Cats\Core\Applicative;
use Phpurr\Cats\Core\Apply;
use Phpurr\Cats\Core\FlatMap;
use Phpurr\Cats\Core\Functor;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Core\MonadError;
use Phpurr\Cats\Registry\TypeclassRegistry;
use Phpurr\CatsEffect\Instances\IOInstances;
use Phpurr\CatsEffect\Instances\ResourceInstances;

/**
 * Registers cats-effect typeclass instances with the global TypeclassRegistry.
 */
final class Bootstrap
{
    private static bool $registered = false;

    public static function register(): void
    {
        if (self::$registered) {
            return;
        }

        // Ensure cats-core instances are registered
        \Phpurr\Cats\Bootstrap::register();

        $registry = TypeclassRegistry::global();

        // IO instances
        $ioFactory = fn() => new IOInstances();
        foreach ([Functor::class, Apply::class, Applicative::class, FlatMap::class, Monad::class, MonadError::class] as $tc) {
            $registry->register(IOKind::class, $tc, $ioFactory);
        }

        // Resource instances
        $resourceFactory = fn() => new ResourceInstances();
        foreach ([Functor::class, Apply::class, Applicative::class, FlatMap::class, Monad::class] as $tc) {
            $registry->register(ResourceKind::class, $tc, $resourceFactory);
        }

        self::$registered = true;
    }

    public static function reset(): void
    {
        self::$registered = false;
        TypeclassRegistry::resetGlobal();
    }
}
