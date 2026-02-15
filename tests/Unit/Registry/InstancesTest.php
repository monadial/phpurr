<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Registry;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Instance;
use Phpurr\Cats\Derive\Derive;
use Phpurr\Cats\Derive\Derives;
use Phpurr\Cats\Kernel\Eq;
use Phpurr\Cats\Kernel\Hash;
use Phpurr\Cats\Kernel\Monoid;
use Phpurr\Cats\Kernel\Order;
use Phpurr\Cats\Kernel\Semigroup;
use Phpurr\Cats\Kernel\Show;
use Phpurr\Cats\Registry\ClassMeta;
use Phpurr\Cats\Registry\InstanceCache;
use Phpurr\Cats\Registry\InstanceNotFoundException;
use Phpurr\Cats\Registry\Instances;
use Phpurr\Cats\Tests\Unit\Registry\Fixtures\DateTimeOrd;
use Phpurr\Cats\Tests\Unit\Registry\Fixtures\Money;
use Phpurr\Cats\Tests\Unit\Registry\Fixtures\Pixel;
use Phpurr\Cats\Tests\Unit\Registry\Fixtures\PlainObject;
use Phpurr\Cats\Tests\Unit\Registry\Fixtures\Widget;
use Phpurr\Cats\Kernel\Instances\IntEq;
use Phpurr\Cats\Kernel\Instances\IntShow;
use Phpurr\Cats\Kernel\Instances\StringEq;

final class InstancesTest extends TestCase
{
    protected function setUp(): void
    {
        Instances::reset();
    }

    // =================================================================
    // Attributes
    // =================================================================

    public function testInstanceAttributeProperties(): void
    {
        $inst = new Instance(Eq::class, for: 'int', strategy: 'custom', priority: 10);
        $this->assertSame(Eq::class, $inst->typeClass);
        $this->assertSame('int', $inst->for);
        $this->assertSame('custom', $inst->strategy);
        $this->assertSame(10, $inst->priority);
    }

    public function testInstanceAttributeDefaults(): void
    {
        $inst = new Instance(Eq::class);
        $this->assertSame(Eq::class, $inst->typeClass);
        $this->assertNull($inst->for);
        $this->assertNull($inst->strategy);
        $this->assertSame(0, $inst->priority);
    }

    public function testDeriveAttributeProperties(): void
    {
        $d = new Derive(Order::class, by: 'x', options: ['foo' => 'bar']);
        $this->assertSame(Order::class, $d->typeClass);
        $this->assertSame('x', $d->by);
        $this->assertSame(['foo' => 'bar'], $d->options);
    }

    public function testDeriveAttributeDefaults(): void
    {
        $d = new Derive(Hash::class);
        $this->assertSame(Hash::class, $d->typeClass);
        $this->assertNull($d->by);
        $this->assertSame([], $d->options);
    }

    // =================================================================
    // Manual Registration + resolve()
    // =================================================================

    public function testManualRegistrationAndResolve(): void
    {
        $eq = new IntEq();
        Instances::register(Eq::class, 'int', $eq);

        $resolved = Instances::resolve(Eq::class, 'int');
        $this->assertSame($eq, $resolved);
    }

    public function testResolveThrowsWhenNotFound(): void
    {
        $this->expectException(InstanceNotFoundException::class);
        $this->expectExceptionMessage('No instance of');
        Instances::resolve(Eq::class, 'nonexistent');
    }

    public function testResolveThrowsWithStrategyInfo(): void
    {
        $this->expectException(InstanceNotFoundException::class);
        $this->expectExceptionMessage('strategy: custom');
        Instances::resolve(Eq::class, 'int', 'custom');
    }

    public function testRegisterWithStrategy(): void
    {
        $sumEq = new IntEq();
        $customEq = new class () implements Eq {
            public function eqv(mixed $x, mixed $y): bool
            {
                return false;
            }

            public function neqv(mixed $x, mixed $y): bool
            {
                return true;
            }
        };

        Instances::register(Eq::class, 'int', $sumEq);
        Instances::register(Eq::class, 'int', $customEq, 'custom');

        $this->assertSame($sumEq, Instances::resolve(Eq::class, 'int'));
        $this->assertSame($customEq, Instances::resolve(Eq::class, 'int', 'custom'));
    }

    public function testManualOverridesTakePrecedence(): void
    {
        // Register a custom Eq for Money that always returns false
        $customEq = new class () implements Eq {
            public function eqv(mixed $x, mixed $y): bool
            {
                return false;
            }

            public function neqv(mixed $x, mixed $y): bool
            {
                return true;
            }
        };

        Instances::register(Eq::class, Money::class, $customEq);

        $resolved = Instances::resolve(Eq::class, Money::class);
        $this->assertSame($customEq, $resolved);

        // Should use custom (always false), not self-instance
        $m1 = new Money(100, 'USD');
        $this->assertFalse($resolved->eqv($m1, $m1));
    }

    // =================================================================
    // has()
    // =================================================================

    public function testHasReturnsTrueWhenRegistered(): void
    {
        Instances::register(Eq::class, 'int', new IntEq());
        $this->assertTrue(Instances::has(Eq::class, 'int'));
    }

    public function testHasReturnsFalseWhenNotRegistered(): void
    {
        $this->assertFalse(Instances::has(Eq::class, 'nonexistent'));
    }

    public function testHasWithObjectTarget(): void
    {
        // Money has self-instance
        $this->assertTrue(Instances::has(Eq::class, new Money(100, 'USD')));
    }

    public function testHasReturnsFalseForUnresolvable(): void
    {
        $this->assertFalse(Instances::has(Eq::class, new PlainObject(1)));
    }

    // =================================================================
    // Self-instance resolution (#[Instance])
    // =================================================================

    public function testSelfInstanceResolution(): void
    {
        $eq = Instances::resolve(Eq::class, Money::class);
        $this->assertInstanceOf(Eq::class, $eq);

        $m1 = new Money(100, 'USD');
        $m2 = new Money(100, 'USD');
        $m3 = new Money(200, 'USD');

        $this->assertTrue($eq->eqv($m1, $m2));
        $this->assertFalse($eq->eqv($m1, $m3));
    }

    public function testSelfInstanceSemigroup(): void
    {
        $sg = Instances::resolve(Semigroup::class, Money::class);
        $this->assertInstanceOf(Semigroup::class, $sg);

        $m1 = new Money(100, 'USD');
        $m2 = new Money(200, 'USD');
        $result = $sg->combine($m1, $m2);

        $this->assertInstanceOf(Money::class, $result);
        $this->assertSame(300, $result->cents);
    }

    public function testSelfInstanceShow(): void
    {
        $show = Instances::resolve(Show::class, Money::class);
        $this->assertInstanceOf(Show::class, $show);

        $this->assertSame('USD 100', $show->show(new Money(100, 'USD')));
    }

    public function testSelfInstanceIsCached(): void
    {
        $first = Instances::resolve(Eq::class, Money::class);
        $second = Instances::resolve(Eq::class, Money::class);
        $this->assertSame($first, $second);
    }

    // =================================================================
    // External instance resolution
    // =================================================================

    public function testExternalInstanceResolution(): void
    {
        Instances::registerProvider(DateTimeOrd::class);

        $ord = Instances::resolve(Order::class, DateTimeImmutable::class);
        $this->assertInstanceOf(Order::class, $ord);
        $this->assertInstanceOf(DateTimeOrd::class, $ord);

        $d1 = new DateTimeImmutable('2024-01-01');
        $d2 = new DateTimeImmutable('2024-12-31');

        $this->assertSame(-1, $ord->compare($d1, $d2));
        $this->assertSame(1, $ord->compare($d2, $d1));
        $this->assertSame(0, $ord->compare($d1, $d1));
    }

    public function testExternalInstanceIsCached(): void
    {
        Instances::registerProvider(DateTimeOrd::class);

        $first = Instances::resolve(Order::class, DateTimeImmutable::class);
        $second = Instances::resolve(Order::class, DateTimeImmutable::class);
        $this->assertSame($first, $second);
    }

    // =================================================================
    // #[Derives] resolution
    // =================================================================

    public function testDerivesResolution(): void
    {
        $eq = Instances::resolve(Eq::class, Widget::class);
        $this->assertInstanceOf(Eq::class, $eq);

        $w1 = new Widget('bolt', 10);
        $w2 = new Widget('bolt', 10);
        $w3 = new Widget('nut', 5);

        $this->assertTrue($eq->eqv($w1, $w2));
        $this->assertFalse($eq->eqv($w1, $w3));
    }

    public function testDerivesShowResolution(): void
    {
        $show = Instances::resolve(Show::class, Widget::class);
        $this->assertSame("Widget(name='bolt', weight=10)", $show->show(new Widget('bolt', 10)));
    }

    // =================================================================
    // #[Derive] with by: option
    // =================================================================

    public function testDeriveWithByOption(): void
    {
        // Pixel has #[Derive(Order::class, by: 'x')]
        $ord = Instances::resolve(Order::class, Pixel::class);
        $this->assertInstanceOf(Order::class, $ord);

        // Same x, different y and color — should be equal in Order
        $p1 = new Pixel(10, 20, 'red');
        $p2 = new Pixel(10, 99, 'blue');
        $this->assertSame(0, $ord->compare($p1, $p2));

        // Different x
        $p3 = new Pixel(5, 20, 'red');
        $this->assertSame(1, $ord->compare($p1, $p3));
        $this->assertSame(-1, $ord->compare($p3, $p1));
    }

    public function testDeriveWithByDoesNotAffectOtherTypeclasses(): void
    {
        // Eq should still compare ALL fields (derived via #[Derives])
        $eq = Instances::resolve(Eq::class, Pixel::class);

        $p1 = new Pixel(10, 20, 'red');
        $p2 = new Pixel(10, 99, 'blue');
        $this->assertFalse($eq->eqv($p1, $p2)); // Different y and color

        $p3 = new Pixel(10, 20, 'red');
        $this->assertTrue($eq->eqv($p1, $p3));
    }

    // =================================================================
    // Hash typeclass
    // =================================================================

    public function testHashDerived(): void
    {
        $hash = Instances::resolve(Hash::class, Widget::class);
        $this->assertInstanceOf(Hash::class, $hash);

        $w1 = new Widget('bolt', 10);
        $w2 = new Widget('bolt', 10);
        $w3 = new Widget('nut', 5);

        // Same values => same hash
        $this->assertSame($hash->hash($w1), $hash->hash($w2));

        // Different values => likely different hash
        $this->assertNotSame($hash->hash($w1), $hash->hash($w3));

        // Eq consistency
        $this->assertTrue($hash->eqv($w1, $w2));
        $this->assertFalse($hash->eqv($w1, $w3));
    }

    public function testHashDeriveViaDerive(): void
    {
        // Pixel has #[Derive(Hash::class)]
        $hash = Instances::resolve(Hash::class, Pixel::class);
        $this->assertInstanceOf(Hash::class, $hash);

        $p1 = new Pixel(10, 20, 'red');
        $p2 = new Pixel(10, 20, 'red');
        $this->assertSame($hash->hash($p1), $hash->hash($p2));
    }

    // =================================================================
    // for_() — object-level resolution
    // =================================================================

    public function testForObjectResolution(): void
    {
        $m = new Money(100, 'USD');
        $eq = Instances::for_(Eq::class, $m);
        $this->assertInstanceOf(Eq::class, $eq);
        $this->assertTrue($eq->eqv($m, new Money(100, 'USD')));
    }

    public function testForObjectCachesPerObject(): void
    {
        $m = new Money(100, 'USD');
        $first = Instances::for_(Eq::class, $m);
        $second = Instances::for_(Eq::class, $m);
        $this->assertSame($first, $second);
    }

    public function testForObjectThrowsForUnresolvable(): void
    {
        $this->expectException(InstanceNotFoundException::class);
        Instances::for_(Eq::class, new PlainObject(1));
    }

    // =================================================================
    // Shorthand operations
    // =================================================================

    public function testEqShorthand(): void
    {
        $m1 = new Money(100, 'USD');
        $m2 = new Money(100, 'USD');
        $m3 = new Money(200, 'USD');

        $this->assertTrue(Instances::eq($m1, $m2));
        $this->assertFalse(Instances::eq($m1, $m3));
    }

    public function testShowShorthand(): void
    {
        $m = new Money(100, 'USD');
        $this->assertSame('USD 100', Instances::show($m));
    }

    public function testCombineShorthand(): void
    {
        $m1 = new Money(100, 'USD');
        $m2 = new Money(200, 'USD');
        $result = Instances::combine($m1, $m2);

        $this->assertInstanceOf(Money::class, $result);
        $this->assertSame(300, $result->cents);
    }

    public function testCompareShorthand(): void
    {
        Instances::registerProvider(DateTimeOrd::class);

        $d1 = new DateTimeImmutable('2024-01-01');
        $d2 = new DateTimeImmutable('2024-12-31');

        $this->assertSame(-1, Instances::compare($d1, $d2));
    }

    public function testHashShorthand(): void
    {
        $w1 = new Widget('bolt', 10);
        $w2 = new Widget('bolt', 10);

        $this->assertSame(Instances::hash($w1), Instances::hash($w2));
    }

    // =================================================================
    // Scalar instances
    // =================================================================

    public function testScalarEqResolution(): void
    {
        \Phpurr\Cats\Bootstrap::registerScalarInstances();

        $intEq = Instances::resolve(Eq::class, 'int');
        $this->assertInstanceOf(Eq::class, $intEq);
        $this->assertTrue($intEq->eqv(42, 42));
        $this->assertFalse($intEq->eqv(42, 43));

        $strEq = Instances::resolve(Eq::class, 'string');
        $this->assertInstanceOf(Eq::class, $strEq);
        $this->assertTrue($strEq->eqv('hello', 'hello'));
    }

    public function testScalarShowResolution(): void
    {
        \Phpurr\Cats\Bootstrap::registerScalarInstances();

        $intShow = Instances::resolve(Show::class, 'int');
        $this->assertSame('42', $intShow->show(42));

        $strShow = Instances::resolve(Show::class, 'string');
        $this->assertSame('"hello"', $strShow->show('hello'));
    }

    public function testScalarOrderResolution(): void
    {
        \Phpurr\Cats\Bootstrap::registerScalarInstances();

        $intOrd = Instances::resolve(Order::class, 'int');
        $this->assertSame(-1, $intOrd->compare(1, 2));
        $this->assertSame(0, $intOrd->compare(5, 5));
        $this->assertSame(1, $intOrd->compare(3, 1));
    }

    public function testScalarMonoidWithStrategy(): void
    {
        \Phpurr\Cats\Bootstrap::registerScalarInstances();

        $sum = Instances::resolve(Monoid::class, 'int');
        $this->assertSame(0, $sum->empty());
        $this->assertSame(6, $sum->combineAll([1, 2, 3]));

        $product = Instances::resolve(Monoid::class, 'int', 'product');
        $this->assertSame(1, $product->empty());
        $this->assertSame(6, $product->combineAll([1, 2, 3]));
    }

    public function testScalarHashResolution(): void
    {
        \Phpurr\Cats\Bootstrap::registerScalarInstances();

        $intHash = Instances::resolve(Hash::class, 'int');
        $this->assertSame(42, $intHash->hash(42));

        $strHash = Instances::resolve(Hash::class, 'string');
        $this->assertIsInt($strHash->hash('hello'));
    }

    // =================================================================
    // ClassMeta
    // =================================================================

    public function testClassMetaInstanceAttributes(): void
    {
        $meta = ClassMeta::create(Money::class);

        $this->assertCount(3, $meta->instances);
        $this->assertSame(Eq::class, $meta->instances[0]->typeClass);
        $this->assertSame(Semigroup::class, $meta->instances[1]->typeClass);
        $this->assertSame(Show::class, $meta->instances[2]->typeClass);
    }

    public function testClassMetaDerivesAttributes(): void
    {
        $meta = ClassMeta::create(Widget::class);
        $this->assertCount(1, $meta->derives);
        $this->assertContains(Eq::class, $meta->derives[0]->typeclasses);
        $this->assertContains(Show::class, $meta->derives[0]->typeclasses);
        $this->assertContains(Hash::class, $meta->derives[0]->typeclasses);
    }

    public function testClassMetaSingleDeriveAttributes(): void
    {
        $meta = ClassMeta::create(Pixel::class);
        $this->assertCount(2, $meta->singleDerives);

        $orderDerive = null;
        foreach ($meta->singleDerives as $d) {
            if ($d->typeClass === Order::class) {
                $orderDerive = $d;
            }
        }

        $this->assertNotNull($orderDerive);
        $this->assertSame('x', $orderDerive->by);
    }

    public function testClassMetaReadonlyProperties(): void
    {
        $meta = ClassMeta::create(Money::class);
        $this->assertCount(2, $meta->readonlyProperties);

        $names = array_map(
            fn($p) => $p->getName(),
            $meta->readonlyProperties,
        );
        $this->assertContains('cents', $names);
        $this->assertContains('currency', $names);
    }

    public function testClassMetaFindSelfInstance(): void
    {
        $meta = ClassMeta::create(Money::class);
        $inst = $meta->findSelfInstance(Eq::class);
        $this->assertNotNull($inst);
        $this->assertSame(Eq::class, $inst->typeClass);
        $this->assertNull($inst->for);
    }

    public function testClassMetaFindSelfInstanceReturnsNullForMissing(): void
    {
        $meta = ClassMeta::create(Money::class);
        $this->assertNull($meta->findSelfInstance(Order::class));
    }

    public function testClassMetaImplements(): void
    {
        $meta = ClassMeta::create(Money::class);
        $this->assertTrue($meta->implements(Eq::class));
        $this->assertTrue($meta->implements(Semigroup::class));
        $this->assertFalse($meta->implements(Order::class));
    }

    public function testClassMetaFindDerive(): void
    {
        $meta = ClassMeta::create(Widget::class);
        $this->assertNotNull($meta->findDerive(Eq::class));
        $this->assertNotNull($meta->findDerive(Show::class));
        $this->assertNull($meta->findDerive(Order::class));
    }

    public function testClassMetaFindDeriveForSingleDeriveAttribute(): void
    {
        $meta = ClassMeta::create(Pixel::class);
        // Order is in #[Derive], not #[Derives]
        $this->assertNotNull($meta->findDerive(Order::class));
        // Eq is in #[Derives]
        $this->assertNotNull($meta->findDerive(Eq::class));
    }

    public function testClassMetaFindDeriveWithOptions(): void
    {
        $meta = ClassMeta::create(Pixel::class);
        $derive = $meta->findDeriveWithOptions(Order::class);
        $this->assertNotNull($derive);
        $this->assertSame('x', $derive->by);

        // findDeriveWithOptions should return null for Eq (which is in #[Derives])
        $this->assertNull($meta->findDeriveWithOptions(Eq::class));
    }

    public function testClassMetaReflection(): void
    {
        $meta = ClassMeta::create(Money::class);
        $ref = $meta->reflection();
        $this->assertSame(Money::class, $ref->getName());
    }

    public function testClassMetaReleaseStrongRef(): void
    {
        $meta = ClassMeta::create(Money::class);
        $meta->releaseStrongRef();
        // Reflection should still work (recreated from WeakReference or fresh)
        $ref = $meta->reflection();
        $this->assertSame(Money::class, $ref->getName());
    }

    // =================================================================
    // InstanceCache
    // =================================================================

    public function testInstanceCacheObjectLayer(): void
    {
        InstanceCache::reset();

        $obj = new Money(100, 'USD');
        $eq = new IntEq();

        $this->assertNull(InstanceCache::getForObject(Eq::class, $obj));
        InstanceCache::setForObject(Eq::class, $obj, $eq);
        $this->assertSame($eq, InstanceCache::getForObject(Eq::class, $obj));
    }

    public function testInstanceCacheStringLayer(): void
    {
        InstanceCache::reset();

        $key = InstanceCache::key(Eq::class, 'int');
        $eq = new IntEq();

        $this->assertNull(InstanceCache::getByKey($key));
        InstanceCache::setByKey($key, $eq);
        $this->assertSame($eq, InstanceCache::getByKey($key));
    }

    public function testInstanceCacheKeyFormat(): void
    {
        $key1 = InstanceCache::key(Eq::class, 'int');
        $key2 = InstanceCache::key(Eq::class, 'int', 'custom');

        $this->assertSame(Eq::class . '@int', $key1);
        $this->assertSame(Eq::class . '@int#custom', $key2);
    }

    public function testInstanceCacheStats(): void
    {
        InstanceCache::reset();

        InstanceCache::getByKey('nonexistent'); // miss
        InstanceCache::setByKey('test', new IntEq());
        InstanceCache::getByKey('test'); // hit

        $stats = InstanceCache::stats();
        $this->assertSame(1, $stats['hits']);
        $this->assertSame(1, $stats['misses']);
    }

    public function testInstanceCacheReset(): void
    {
        InstanceCache::setByKey('test', new IntEq());
        InstanceCache::reset();
        $this->assertNull(InstanceCache::getByKey('test'));
    }

    public function testInstanceCacheMetaLayer(): void
    {
        InstanceCache::reset();

        $meta1 = InstanceCache::getClassMeta(Money::class);
        $meta2 = InstanceCache::getClassMeta(Money::class);
        $this->assertSame($meta1, $meta2);
    }

    // =================================================================
    // stats() and reset()
    // =================================================================

    public function testStats(): void
    {
        Instances::reset();
        Instances::register(Eq::class, 'int', new IntEq());
        $stats = Instances::stats();

        $this->assertArrayHasKey('cache', $stats);
        $this->assertArrayHasKey('manual_count', $stats);
        $this->assertArrayHasKey('external_providers', $stats);
        $this->assertSame(1, $stats['manual_count']);
    }

    public function testResetClearsEverything(): void
    {
        Instances::register(Eq::class, 'int', new IntEq());
        Instances::reset();

        $this->expectException(InstanceNotFoundException::class);
        Instances::resolve(Eq::class, 'int');
    }

    // =================================================================
    // Multiple instances for same type (strategies)
    // =================================================================

    public function testMultipleStrategiesForSameType(): void
    {
        $eqStrict = new class () implements Eq {
            public function eqv(mixed $x, mixed $y): bool
            {
                return $x === $y;
            }

            public function neqv(mixed $x, mixed $y): bool
            {
                return $x !== $y;
            }
        };

        $eqLoose = new class () implements Eq {
            public function eqv(mixed $x, mixed $y): bool
            {
                return $x == $y;
            }

            public function neqv(mixed $x, mixed $y): bool
            {
                return $x != $y;
            }
        };

        Instances::register(Eq::class, 'custom', $eqStrict);
        Instances::register(Eq::class, 'custom', $eqLoose, 'loose');

        $this->assertSame($eqStrict, Instances::resolve(Eq::class, 'custom'));
        $this->assertSame($eqLoose, Instances::resolve(Eq::class, 'custom', 'loose'));
    }

    // =================================================================
    // Edge cases
    // =================================================================

    public function testMultipleTypeclassesFromSameClass(): void
    {
        // Money provides Eq, Semigroup, and Show
        $eq = Instances::resolve(Eq::class, Money::class);
        $sg = Instances::resolve(Semigroup::class, Money::class);
        $show = Instances::resolve(Show::class, Money::class);

        $this->assertInstanceOf(Eq::class, $eq);
        $this->assertInstanceOf(Semigroup::class, $sg);
        $this->assertInstanceOf(Show::class, $show);

        // They should all be Money instances (self-instance pattern)
        $this->assertInstanceOf(Money::class, $eq);
        $this->assertInstanceOf(Money::class, $sg);
        $this->assertInstanceOf(Money::class, $show);
    }

    public function testResolveSameInstanceTwiceReturnsCached(): void
    {
        $m = new Money(100, 'USD');
        $eq1 = Instances::for_(Eq::class, $m);
        $eq2 = Instances::for_(Eq::class, $m);
        $this->assertSame($eq1, $eq2);
    }

    public function testDerivationEngineIsShared(): void
    {
        $engine1 = Instances::derivationEngine();
        $engine2 = Instances::derivationEngine();
        $this->assertSame($engine1, $engine2);
    }

    public function testExternalInstanceFindInClassMeta(): void
    {
        $meta = ClassMeta::create(DateTimeOrd::class);
        $inst = $meta->findExternalInstance(Order::class, DateTimeImmutable::class);
        $this->assertNotNull($inst);
        $this->assertSame(Order::class, $inst->typeClass);
        $this->assertSame(DateTimeImmutable::class, $inst->for);
    }
}
