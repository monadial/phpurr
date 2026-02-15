<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Registry;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Registry\TypeclassRegistry;
use Phpurr\Cats\Registry\TypeclassNotFound;
use Phpurr\Cats\Kernel\Eq;
use Phpurr\Cats\Kernel\Instances\IntEq;

final class TypeclassRegistryTest extends TestCase
{
    private TypeclassRegistry $registry;

    protected function setUp(): void
    {
        $this->registry = new TypeclassRegistry();
    }

    public function testRegisterAndResolve(): void
    {
        $this->registry->register('IntBrand', Eq::class, fn() => new IntEq());
        $instance = $this->registry->resolve('IntBrand', Eq::class);
        $this->assertInstanceOf(IntEq::class, $instance);
    }

    public function testResolveCachesInstance(): void
    {
        $callCount = 0;
        $this->registry->register('IntBrand', Eq::class, function () use (&$callCount) {
            $callCount++;
            return new IntEq();
        });

        $first = $this->registry->resolve('IntBrand', Eq::class);
        $second = $this->registry->resolve('IntBrand', Eq::class);

        $this->assertSame($first, $second);
        $this->assertSame(1, $callCount);
    }

    public function testResolveThrowsWhenNotRegistered(): void
    {
        $this->expectException(TypeclassNotFound::class);
        $this->registry->resolve('UnknownBrand', Eq::class);
    }

    public function testGlobalSingleton(): void
    {
        TypeclassRegistry::resetGlobal();
        $a = TypeclassRegistry::global();
        $b = TypeclassRegistry::global();
        $this->assertSame($a, $b);
    }

    public function testGlobalCanBeReset(): void
    {
        $a = TypeclassRegistry::global();
        TypeclassRegistry::resetGlobal();
        $b = TypeclassRegistry::global();
        $this->assertNotSame($a, $b);
    }

    public function testReRegisterInvalidatesCache(): void
    {
        $this->registry->register('IntBrand', Eq::class, fn() => new IntEq());
        $first = $this->registry->resolve('IntBrand', Eq::class);

        $newEq = new IntEq();
        $this->registry->register('IntBrand', Eq::class, fn() => $newEq);
        $second = $this->registry->resolve('IntBrand', Eq::class);

        $this->assertNotSame($first, $second);
        $this->assertSame($newEq, $second);
    }
}
