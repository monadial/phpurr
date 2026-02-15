<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Core;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\{Invariant, Functor, Contravariant, Apply, Applicative, FlatMap, Monad, ApplicativeError, MonadError};

final class TypeclassInterfacesTest extends TestCase
{
    public function testFunctorExtendsInvariant(): void
    {
        $ref = new \ReflectionClass(Functor::class);
        $this->assertTrue($ref->implementsInterface(Invariant::class));
    }

    public function testContravariantExtendsInvariant(): void
    {
        $ref = new \ReflectionClass(Contravariant::class);
        $this->assertTrue($ref->implementsInterface(Invariant::class));
    }

    public function testApplyExtendsFunctor(): void
    {
        $ref = new \ReflectionClass(Apply::class);
        $this->assertTrue($ref->implementsInterface(Functor::class));
    }

    public function testApplicativeExtendsApply(): void
    {
        $ref = new \ReflectionClass(Applicative::class);
        $this->assertTrue($ref->implementsInterface(Apply::class));
    }

    public function testFlatMapExtendsApply(): void
    {
        $ref = new \ReflectionClass(FlatMap::class);
        $this->assertTrue($ref->implementsInterface(Apply::class));
    }

    public function testMonadExtendsFlatMapAndApplicative(): void
    {
        $ref = new \ReflectionClass(Monad::class);
        $this->assertTrue($ref->implementsInterface(FlatMap::class));
        $this->assertTrue($ref->implementsInterface(Applicative::class));
    }

    public function testApplicativeErrorExtendsApplicative(): void
    {
        $ref = new \ReflectionClass(ApplicativeError::class);
        $this->assertTrue($ref->implementsInterface(Applicative::class));
    }

    public function testMonadErrorExtendsMonadAndApplicativeError(): void
    {
        $ref = new \ReflectionClass(MonadError::class);
        $this->assertTrue($ref->implementsInterface(Monad::class));
        $this->assertTrue($ref->implementsInterface(ApplicativeError::class));
    }
}
