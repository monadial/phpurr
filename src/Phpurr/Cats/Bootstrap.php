<?php

declare(strict_types=1);

namespace Phpurr\Cats;

use Phpurr\Cats\Registry\TypeclassRegistry;
use Phpurr\Cats\Core\Functor;
use Phpurr\Cats\Core\Apply;
use Phpurr\Cats\Core\Applicative;
use Phpurr\Cats\Core\FlatMap;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Core\MonadError;
use Phpurr\Cats\Core\Foldable;
use Phpurr\Cats\Core\Traverse;
use Phpurr\Cats\Core\Alternative;
use Phpurr\Cats\Core\Comonad;
use Phpurr\Cats\Core\Bimonad;
use Phpurr\Cats\Core\CoflatMap;
use Phpurr\Cats\Core\SemigroupK;
use Phpurr\Cats\Core\Bifunctor;
use Phpurr\Cats\Data\OptionKind;
use Phpurr\Cats\Data\EitherKind;
use Phpurr\Cats\Data\IdKind;
use Phpurr\Cats\Data\NonEmptyListKind;
use Phpurr\Cats\Data\Instances\OptionInstances;
use Phpurr\Cats\Data\Instances\EitherInstances;
use Phpurr\Cats\Data\Instances\IdInstances;
use Phpurr\Cats\Data\Instances\NonEmptyListInstances;

/**
 * Registers all built-in typeclass instances with the global TypeclassRegistry.
 */
final class Bootstrap
{
    /** @var bool */
    private static bool $registered = false;

    /**
     * Register all built-in typeclass instances.
     */
    public static function register(): void
    {
        if (self::$registered) {
            return;
        }

        $registry = TypeclassRegistry::global();

        // Option instances -- single instance serves multiple typeclass interfaces
        $optionFactory = fn() => new OptionInstances();
        foreach ([Functor::class, Apply::class, Applicative::class, FlatMap::class, Monad::class, MonadError::class, Foldable::class, Traverse::class, Alternative::class, SemigroupK::class] as $tc) {
            $registry->register(OptionKind::class, $tc, $optionFactory);
        }

        // Either instances
        $eitherFactory = fn() => new EitherInstances();
        foreach ([Functor::class, Apply::class, Applicative::class, FlatMap::class, Monad::class, MonadError::class, Foldable::class, Traverse::class, Bifunctor::class] as $tc) {
            $registry->register(EitherKind::class, $tc, $eitherFactory);
        }

        // Id instances
        $idFactory = fn() => new IdInstances();
        foreach ([Functor::class, Apply::class, Applicative::class, FlatMap::class, Monad::class, Foldable::class, Traverse::class, Comonad::class, CoflatMap::class, Bimonad::class] as $tc) {
            $registry->register(IdKind::class, $tc, $idFactory);
        }

        // NonEmptyList instances
        $nelFactory = fn() => new NonEmptyListInstances();
        foreach ([Functor::class, Apply::class, Applicative::class, FlatMap::class, Monad::class, Foldable::class, Comonad::class, CoflatMap::class, SemigroupK::class] as $tc) {
            $registry->register(NonEmptyListKind::class, $tc, $nelFactory);
        }

        self::$registered = true;
    }

    /**
     * Reset registration state and clear the global registry.
     */
    public static function reset(): void
    {
        self::$registered = false;
        TypeclassRegistry::resetGlobal();
    }
}
