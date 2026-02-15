<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Core;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\{
    SemigroupK, MonoidK, Alternative, Foldable, Reducible, Traverse, NonEmptyTraverse,
    Bifunctor, Bifoldable, CoflatMap, Comonad, Bimonad, Parallel, NonEmptyParallel,
    Applicative, Functor, MonoidK as MonoidKAlias
};
use Phpurr\Cats\Core\Arrow\{Category, Arrow, ArrowChoice};

final class RemainingInterfacesTest extends TestCase
{
    public function testMonoidKExtendsSemigroupK(): void
    {
        $ref = new \ReflectionClass(MonoidK::class);
        $this->assertTrue($ref->implementsInterface(SemigroupK::class));
    }

    public function testAlternativeExtendsApplicativeAndMonoidK(): void
    {
        $ref = new \ReflectionClass(Alternative::class);
        $this->assertTrue($ref->implementsInterface(Applicative::class));
        $this->assertTrue($ref->implementsInterface(MonoidK::class));
    }

    public function testTraverseExtendsFunctorAndFoldable(): void
    {
        $ref = new \ReflectionClass(Traverse::class);
        $this->assertTrue($ref->implementsInterface(Functor::class));
        $this->assertTrue($ref->implementsInterface(Foldable::class));
    }

    public function testNonEmptyTraverseExtendsTraverseAndReducible(): void
    {
        $ref = new \ReflectionClass(NonEmptyTraverse::class);
        $this->assertTrue($ref->implementsInterface(Traverse::class));
        $this->assertTrue($ref->implementsInterface(Reducible::class));
    }

    public function testComonadExtendsCoflatMap(): void
    {
        $ref = new \ReflectionClass(Comonad::class);
        $this->assertTrue($ref->implementsInterface(CoflatMap::class));
    }

    public function testParallelExtendsNonEmptyParallel(): void
    {
        $ref = new \ReflectionClass(Parallel::class);
        $this->assertTrue($ref->implementsInterface(NonEmptyParallel::class));
    }

    public function testArrowExtendsCategory(): void
    {
        $ref = new \ReflectionClass(Arrow::class);
        $this->assertTrue($ref->implementsInterface(Category::class));
    }

    public function testArrowChoiceExtendsArrow(): void
    {
        $ref = new \ReflectionClass(ArrowChoice::class);
        $this->assertTrue($ref->implementsInterface(Arrow::class));
    }
}
