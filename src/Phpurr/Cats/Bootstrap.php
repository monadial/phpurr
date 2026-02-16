<?php

declare(strict_types=1);

namespace Phpurr\Cats;

use Phpurr\Cats\Kernel\Eq;
use Phpurr\Cats\Kernel\Hash;
use Phpurr\Cats\Kernel\Monoid;
use Phpurr\Cats\Kernel\Order;
use Phpurr\Cats\Kernel\Semigroup;
use Phpurr\Cats\Kernel\Show;
use Phpurr\Cats\Kernel\Instances\BoolEq;
use Phpurr\Cats\Kernel\Instances\BoolHash;
use Phpurr\Cats\Kernel\Instances\BoolShow;
use Phpurr\Cats\Kernel\Instances\FloatEq;
use Phpurr\Cats\Kernel\Instances\FloatHash;
use Phpurr\Cats\Kernel\Instances\FloatShow;
use Phpurr\Cats\Kernel\Instances\IntEq;
use Phpurr\Cats\Kernel\Instances\IntHash;
use Phpurr\Cats\Kernel\Instances\IntOrder;
use Phpurr\Cats\Kernel\Instances\IntProductMonoid;
use Phpurr\Cats\Kernel\Instances\IntShow;
use Phpurr\Cats\Kernel\Instances\IntSumMonoid;
use Phpurr\Cats\Kernel\Instances\StringEq;
use Phpurr\Cats\Kernel\Instances\StringHash;
use Phpurr\Cats\Kernel\Instances\StringMonoid;
use Phpurr\Cats\Kernel\Instances\StringOrder;
use Phpurr\Cats\Kernel\Instances\StringShow;
use Phpurr\Cats\Kernel\Instances\ArrayMonoid;
use Phpurr\Cats\Registry\Instances;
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
use Phpurr\Cats\Core\MonoidK;
use Phpurr\Cats\Data\ChainKind;
use Phpurr\Cats\Data\EitherKind;
use Phpurr\Cats\Data\IdKind;
use Phpurr\Cats\Data\NonEmptyChainKind;
use Phpurr\Cats\Data\NonEmptyListKind;
use Phpurr\Cats\Data\OptionKind;
use Phpurr\Cats\Data\Instances\ChainInstances;
use Phpurr\Cats\Data\Instances\EitherInstances;
use Phpurr\Cats\Data\Instances\IdInstances;
use Phpurr\Cats\Data\Instances\NonEmptyChainInstances;
use Phpurr\Cats\Data\Instances\NonEmptyListInstances;
use Phpurr\Cats\Data\Instances\OptionInstances;
use Phpurr\Cats\Free\FreeKind;
use Phpurr\Cats\Free\FreeApplicativeKind;
use Phpurr\Cats\Free\Instances\FreeInstances;
use Phpurr\Cats\Free\Instances\FreeApplicativeInstances;

/**
 * Registers all built-in typeclass instances with the global TypeclassRegistry
 * and the new Instances facade.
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

        self::registerHktInstances();
        self::registerScalarInstances();

        self::$registered = true;
    }

    /**
     * Register scalar/primitive type instances with the Instances facade.
     *
     * These cover Eq, Show, Order, Semigroup, Monoid, and Hash for
     * int, string, float, bool, and array.
     */
    public static function registerScalarInstances(): void
    {
        // int
        Instances::register(Eq::class, 'int', new IntEq());
        Instances::register(Show::class, 'int', new IntShow());
        Instances::register(Order::class, 'int', new IntOrder());
        Instances::register(Hash::class, 'int', new IntHash());
        Instances::register(Semigroup::class, 'int', new IntSumMonoid());
        Instances::register(Monoid::class, 'int', new IntSumMonoid());
        Instances::register(Monoid::class, 'int', new IntProductMonoid(), 'product');

        // string
        Instances::register(Eq::class, 'string', new StringEq());
        Instances::register(Show::class, 'string', new StringShow());
        Instances::register(Order::class, 'string', new StringOrder());
        Instances::register(Hash::class, 'string', new StringHash());
        Instances::register(Semigroup::class, 'string', new StringMonoid());
        Instances::register(Monoid::class, 'string', new StringMonoid());

        // float
        Instances::register(Eq::class, 'float', new FloatEq());
        Instances::register(Show::class, 'float', new FloatShow());
        Instances::register(Hash::class, 'float', new FloatHash());

        // bool
        Instances::register(Eq::class, 'bool', new BoolEq());
        Instances::register(Show::class, 'bool', new BoolShow());
        Instances::register(Hash::class, 'bool', new BoolHash());

        // array
        Instances::register(Semigroup::class, 'array', new ArrayMonoid());
        Instances::register(Monoid::class, 'array', new ArrayMonoid());
    }

    /**
     * Register HKT-level instances with the TypeclassRegistry.
     */
    private static function registerHktInstances(): void
    {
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

        // Chain instances
        $chainFactory = fn() => new ChainInstances();
        foreach ([Functor::class, Apply::class, Applicative::class, FlatMap::class, Monad::class, Foldable::class, Traverse::class, Alternative::class, SemigroupK::class, MonoidK::class] as $tc) {
            $registry->register(ChainKind::class, $tc, $chainFactory);
        }

        // NonEmptyChain instances
        $necFactory = fn() => new NonEmptyChainInstances();
        foreach ([Functor::class, Apply::class, Applicative::class, FlatMap::class, Monad::class, Foldable::class, Comonad::class, CoflatMap::class, SemigroupK::class] as $tc) {
            $registry->register(NonEmptyChainKind::class, $tc, $necFactory);
        }

        // Free instances
        $freeFactory = fn() => new FreeInstances();
        foreach ([Functor::class, Apply::class, Applicative::class, FlatMap::class, Monad::class] as $tc) {
            $registry->register(FreeKind::class, $tc, $freeFactory);
        }

        // FreeApplicative instances
        $freeApFactory = fn() => new FreeApplicativeInstances();
        foreach ([Functor::class, Apply::class, Applicative::class] as $tc) {
            $registry->register(FreeApplicativeKind::class, $tc, $freeApFactory);
        }
    }

    /**
     * Reset registration state and clear all registries.
     */
    public static function reset(): void
    {
        self::$registered = false;
        TypeclassRegistry::resetGlobal();
        Instances::reset();
    }
}
