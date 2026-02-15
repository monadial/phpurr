<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Derive;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Derive\DerivationEngine;
use Phpurr\Cats\Derive\Derives;
use Phpurr\Cats\Derive\Derivers\EqDeriver;
use Phpurr\Cats\Derive\Derivers\ShowDeriver;
use Phpurr\Cats\Derive\Derivers\OrderDeriver;
use Phpurr\Cats\Derive\Derivers\SemigroupDeriver;
use Phpurr\Cats\Kernel\Eq;
use Phpurr\Cats\Kernel\Show;
use Phpurr\Cats\Kernel\Order;
use Phpurr\Cats\Kernel\Semigroup;
use Phpurr\Cats\Registry\TypeclassRegistry;
use Phpurr\Cats\Registry\TypeclassNotFound;
use Phpurr\Cats\Tests\Unit\Derive\Fixtures\Point;
use Phpurr\Cats\Tests\Unit\Derive\Fixtures\Point3D;
use Phpurr\Cats\Tests\Unit\Derive\Fixtures\Segment;
use Phpurr\Cats\Tests\Unit\Derive\Fixtures\Empty_;
use Phpurr\Cats\Tests\Unit\Derive\Fixtures\Person;
use Phpurr\Cats\Tests\Unit\Derive\Fixtures\Stats;
use Phpurr\Cats\Tests\Unit\Derive\Fixtures\NoDerivesClass;
use Phpurr\Cats\Tests\Unit\Derive\Fixtures\Color;
use RuntimeException;

final class DerivationTest extends TestCase
{
    private DerivationEngine $engine;

    protected function setUp(): void
    {
        $this->engine = new DerivationEngine();
        $this->engine->registerDeriver(new EqDeriver());
        $this->engine->registerDeriver(new ShowDeriver());
        $this->engine->registerDeriver(new OrderDeriver());
        $this->engine->registerDeriver(new SemigroupDeriver());
    }

    // -------------------------------------------------------
    // Derives attribute
    // -------------------------------------------------------

    public function testDerivesAttributeStoresTypeclasses(): void
    {
        $derives = new Derives(Eq::class, Show::class);
        $this->assertSame([Eq::class, Show::class], $derives->typeclasses);
    }

    public function testDerivesAttributeEmptyList(): void
    {
        $derives = new Derives();
        $this->assertSame([], $derives->typeclasses);
    }

    // -------------------------------------------------------
    // DerivationEngine — canDerive
    // -------------------------------------------------------

    public function testCanDeriveReturnsTrueForListedTypeclass(): void
    {
        $this->assertTrue($this->engine->canDerive(Point::class, Eq::class));
        $this->assertTrue($this->engine->canDerive(Point::class, Show::class));
        $this->assertTrue($this->engine->canDerive(Point::class, Order::class));
    }

    public function testCanDeriveReturnsFalseForUnlistedTypeclass(): void
    {
        $this->assertFalse($this->engine->canDerive(Point::class, Semigroup::class));
    }

    public function testCanDeriveReturnsFalseForClassWithoutDerives(): void
    {
        $this->assertFalse($this->engine->canDerive(NoDerivesClass::class, Eq::class));
    }

    public function testCanDeriveReturnsFalseForNonExistentClass(): void
    {
        $this->assertFalse($this->engine->canDerive('NonExistent\\Foo', Eq::class));
    }

    // -------------------------------------------------------
    // DerivationEngine — derive + caching
    // -------------------------------------------------------

    public function testDeriveThrowsForUnlistedTypeclass(): void
    {
        $this->expectException(RuntimeException::class);
        $this->engine->derive(Point::class, Semigroup::class);
    }

    public function testDeriveThrowsForClassWithoutDerives(): void
    {
        $this->expectException(RuntimeException::class);
        $this->engine->derive(NoDerivesClass::class, Eq::class);
    }

    public function testDeriveCachesResult(): void
    {
        $first = $this->engine->derive(Point::class, Eq::class);
        $second = $this->engine->derive(Point::class, Eq::class);
        $this->assertSame($first, $second);
    }

    public function testDeriveThrowsWhenNoDeriverRegistered(): void
    {
        $engine = new DerivationEngine();
        // No derivers registered
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No deriver registered');
        $engine->derive(Point::class, Eq::class);
    }

    // -------------------------------------------------------
    // EqDeriver
    // -------------------------------------------------------

    public function testEqDeriveEqualPoints(): void
    {
        /** @var Eq<Point> $eq */
        $eq = $this->engine->derive(Point::class, Eq::class);
        $this->assertTrue($eq->eqv(new Point(1, 2), new Point(1, 2)));
    }

    public function testEqDeriveDifferentPoints(): void
    {
        /** @var Eq<Point> $eq */
        $eq = $this->engine->derive(Point::class, Eq::class);
        $this->assertFalse($eq->eqv(new Point(1, 2), new Point(1, 3)));
    }

    public function testEqDeriveNeqv(): void
    {
        /** @var Eq<Point> $eq */
        $eq = $this->engine->derive(Point::class, Eq::class);
        $this->assertTrue($eq->neqv(new Point(1, 2), new Point(3, 4)));
        $this->assertFalse($eq->neqv(new Point(1, 2), new Point(1, 2)));
    }

    public function testEqDeriveSameInstanceIsEqual(): void
    {
        /** @var Eq<Point> $eq */
        $eq = $this->engine->derive(Point::class, Eq::class);
        $p = new Point(1, 2);
        $this->assertTrue($eq->eqv($p, $p));
    }

    public function testEqDeriveEmptyClassAlwaysEqual(): void
    {
        /** @var Eq<Empty_> $eq */
        $eq = $this->engine->derive(Empty_::class, Eq::class);
        $this->assertTrue($eq->eqv(new Empty_(), new Empty_()));
    }

    public function testEqDeriveNestedObjects(): void
    {
        /** @var Eq<Segment> $eq */
        $eq = $this->engine->derive(Segment::class, Eq::class);
        $s1 = new Segment(new Point(0, 0), new Point(1, 1));
        $s2 = new Segment(new Point(0, 0), new Point(1, 1));
        $s3 = new Segment(new Point(0, 0), new Point(2, 2));

        $this->assertTrue($eq->eqv($s1, $s2));
        $this->assertFalse($eq->eqv($s1, $s3));
    }

    public function testEqDeriveWithStringProperty(): void
    {
        /** @var Eq<Person> $eq */
        $eq = $this->engine->derive(Person::class, Eq::class);
        $this->assertTrue($eq->eqv(new Person('Alice', 30), new Person('Alice', 30)));
        $this->assertFalse($eq->eqv(new Person('Alice', 30), new Person('Bob', 30)));
        $this->assertFalse($eq->eqv(new Person('Alice', 30), new Person('Alice', 31)));
    }

    // -------------------------------------------------------
    // ShowDeriver
    // -------------------------------------------------------

    public function testShowDerivePoint(): void
    {
        /** @var Show<Point> $show */
        $show = $this->engine->derive(Point::class, Show::class);
        $this->assertSame('Point(x=1, y=2)', $show->show(new Point(1, 2)));
    }

    public function testShowDeriveEmptyClass(): void
    {
        /** @var Show<Empty_> $show */
        $show = $this->engine->derive(Empty_::class, Show::class);
        $this->assertSame('Empty_()', $show->show(new Empty_()));
    }

    public function testShowDeriveWithString(): void
    {
        /** @var Show<Person> $show */
        $show = $this->engine->derive(Person::class, Show::class);
        $this->assertSame("Person(name='Alice', age=30)", $show->show(new Person('Alice', 30)));
    }

    public function testShowDeriveNestedObjects(): void
    {
        /** @var Show<Segment> $show */
        $show = $this->engine->derive(Segment::class, Show::class);
        $result = $show->show(new Segment(new Point(0, 0), new Point(1, 1)));
        $this->assertSame('Segment(start=Point(x=0, y=0), end=Point(x=1, y=1))', $result);
    }

    public function testShowDeriveWithBool(): void
    {
        /** @var Show<Point3D> $show */
        $show = $this->engine->derive(Point3D::class, Show::class);
        $this->assertSame('Point3D(x=1, y=2, z=3)', $show->show(new Point3D(1, 2, 3)));
    }

    // -------------------------------------------------------
    // OrderDeriver
    // -------------------------------------------------------

    public function testOrderDeriveEqualPoints(): void
    {
        /** @var Order<Point> $order */
        $order = $this->engine->derive(Point::class, Order::class);
        $this->assertSame(0, $order->compare(new Point(1, 2), new Point(1, 2)));
    }

    public function testOrderDeriveFirstPropertyDiffers(): void
    {
        /** @var Order<Point> $order */
        $order = $this->engine->derive(Point::class, Order::class);
        $this->assertSame(1, $order->compare(new Point(2, 0), new Point(1, 5)));
        $this->assertSame(-1, $order->compare(new Point(1, 5), new Point(2, 0)));
    }

    public function testOrderDeriveSecondPropertyDiffers(): void
    {
        /** @var Order<Point> $order */
        $order = $this->engine->derive(Point::class, Order::class);
        $this->assertSame(-1, $order->compare(new Point(1, 2), new Point(1, 3)));
        $this->assertSame(1, $order->compare(new Point(1, 3), new Point(1, 2)));
    }

    public function testOrderDeriveMax(): void
    {
        /** @var Order<Point> $order */
        $order = $this->engine->derive(Point::class, Order::class);
        $a = new Point(1, 2);
        $b = new Point(1, 3);
        $this->assertSame($b, $order->max($a, $b));
    }

    public function testOrderDeriveMin(): void
    {
        /** @var Order<Point> $order */
        $order = $this->engine->derive(Point::class, Order::class);
        $a = new Point(1, 2);
        $b = new Point(1, 3);
        $this->assertSame($a, $order->min($a, $b));
    }

    public function testOrderDeriveEqvFromOrder(): void
    {
        /** @var Order<Point> $order */
        $order = $this->engine->derive(Point::class, Order::class);
        $this->assertTrue($order->eqv(new Point(1, 2), new Point(1, 2)));
        $this->assertFalse($order->eqv(new Point(1, 2), new Point(1, 3)));
    }

    public function testOrderDeriveNeqvFromOrder(): void
    {
        /** @var Order<Point> $order */
        $order = $this->engine->derive(Point::class, Order::class);
        $this->assertTrue($order->neqv(new Point(1, 2), new Point(1, 3)));
        $this->assertFalse($order->neqv(new Point(1, 2), new Point(1, 2)));
    }

    public function testOrderDeriveEmptyClassAlwaysEqual(): void
    {
        /** @var Order<Empty_> $order */
        $order = $this->engine->derive(Empty_::class, Order::class);
        $this->assertSame(0, $order->compare(new Empty_(), new Empty_()));
    }

    public function testOrderDeriveNestedObjects(): void
    {
        /** @var Order<Segment> $order */
        $order = $this->engine->derive(Segment::class, Order::class);
        $s1 = new Segment(new Point(0, 0), new Point(1, 1));
        $s2 = new Segment(new Point(0, 0), new Point(1, 2));
        $this->assertSame(-1, $order->compare($s1, $s2));
    }

    // -------------------------------------------------------
    // SemigroupDeriver
    // -------------------------------------------------------

    public function testSemigroupDeriveInts(): void
    {
        /** @var Semigroup<Stats> $sg */
        $sg = $this->engine->derive(Stats::class, Semigroup::class);
        $result = $sg->combine(new Stats(1, 2), new Stats(3, 4));
        $this->assertInstanceOf(Stats::class, $result);
        $this->assertSame(4, $result->hits);
        $this->assertSame(6, $result->misses);
    }

    public function testSemigroupDeriveStrings(): void
    {
        /** @var Semigroup<Person> $sg */
        $sg = $this->engine->derive(Person::class, Semigroup::class);
        $result = $sg->combine(new Person('Alice', 30), new Person('Bob', 10));
        $this->assertInstanceOf(Person::class, $result);
        $this->assertSame('AliceBob', $result->name);
        $this->assertSame(40, $result->age);
    }

    public function testSemigroupDeriveAssociativity(): void
    {
        /** @var Semigroup<Stats> $sg */
        $sg = $this->engine->derive(Stats::class, Semigroup::class);
        /** @var Eq<Stats> $eq */
        $eq = $this->engine->derive(Stats::class, Eq::class);
        $a = new Stats(1, 2);
        $b = new Stats(3, 4);
        $c = new Stats(5, 6);

        $left = $sg->combine($sg->combine($a, $b), $c);
        $right = $sg->combine($a, $sg->combine($b, $c));
        $this->assertTrue($eq->eqv($left, $right));
    }

    public function testSemigroupDeriveEmptyClass(): void
    {
        /** @var Semigroup<Empty_> $sg */
        $sg = $this->engine->derive(Empty_::class, Semigroup::class);
        $result = $sg->combine(new Empty_(), new Empty_());
        $this->assertInstanceOf(Empty_::class, $result);
    }

    // -------------------------------------------------------
    // TypeclassRegistry integration
    // -------------------------------------------------------

    public function testRegistryFallbackToDerivation(): void
    {
        $registry = new TypeclassRegistry();
        $registry->setDerivationEngine($this->engine);

        /** @var Eq<Point> $eq */
        $eq = $registry->resolve(Point::class, Eq::class);
        $this->assertInstanceOf(Eq::class, $eq);
        $this->assertTrue($eq->eqv(new Point(1, 2), new Point(1, 2)));
    }

    public function testRegistryExplicitTakesPrecedence(): void
    {
        $registry = new TypeclassRegistry();
        $registry->setDerivationEngine($this->engine);

        $customEq = new class () implements Eq {
            public function eqv(mixed $x, mixed $y): bool
            {
                return false; // always false
            }

            public function neqv(mixed $x, mixed $y): bool
            {
                return true;
            }
        };

        $registry->register(Point::class, Eq::class, fn() => $customEq);

        /** @var Eq<Point> $eq */
        $eq = $registry->resolve(Point::class, Eq::class);
        $this->assertSame($customEq, $eq);
        // Should use custom (always false), not derived
        $this->assertFalse($eq->eqv(new Point(1, 2), new Point(1, 2)));
    }

    public function testRegistryThrowsWhenNoDerivedNorRegistered(): void
    {
        $registry = new TypeclassRegistry();
        $registry->setDerivationEngine($this->engine);

        $this->expectException(TypeclassNotFound::class);
        $registry->resolve(NoDerivesClass::class, Eq::class);
    }

    public function testRegistryCachesDerivedInstance(): void
    {
        $registry = new TypeclassRegistry();
        $registry->setDerivationEngine($this->engine);

        $first = $registry->resolve(Point::class, Eq::class);
        $second = $registry->resolve(Point::class, Eq::class);
        $this->assertSame($first, $second);
    }

    public function testRegistryWithoutEnginePreservesOriginalBehavior(): void
    {
        $registry = new TypeclassRegistry();
        // No derivation engine set
        $this->expectException(TypeclassNotFound::class);
        $registry->resolve(Point::class, Eq::class);
    }

    // -------------------------------------------------------
    // Edge cases / Integration
    // -------------------------------------------------------

    public function testDeriveMultipleTypeclassesForSameClass(): void
    {
        /** @var Eq<Point> $eq */
        $eq = $this->engine->derive(Point::class, Eq::class);
        /** @var Show<Point> $show */
        $show = $this->engine->derive(Point::class, Show::class);
        /** @var Order<Point> $order */
        $order = $this->engine->derive(Point::class, Order::class);

        $p = new Point(1, 2);
        $this->assertTrue($eq->eqv($p, new Point(1, 2)));
        $this->assertSame('Point(x=1, y=2)', $show->show($p));
        $this->assertSame(0, $order->compare($p, new Point(1, 2)));
    }

    public function testRepeatableDerivesAttribute(): void
    {
        // Color uses two separate #[Derives] attributes
        $this->assertTrue($this->engine->canDerive(Color::class, Eq::class));
        $this->assertTrue($this->engine->canDerive(Color::class, Show::class));

        /** @var Eq<Color> $eq */
        $eq = $this->engine->derive(Color::class, Eq::class);
        $this->assertTrue($eq->eqv(new Color(255, 0, 0), new Color(255, 0, 0)));
        $this->assertFalse($eq->eqv(new Color(255, 0, 0), new Color(0, 255, 0)));

        /** @var Show<Color> $show */
        $show = $this->engine->derive(Color::class, Show::class);
        $this->assertSame('Color(r=255, g=0, b=0)', $show->show(new Color(255, 0, 0)));
    }

    public function testOrderDeriveThreeProperties(): void
    {
        /** @var Order<Point3D> $order */
        $order = $this->engine->derive(Point3D::class, Order::class);

        // All equal
        $this->assertSame(0, $order->compare(new Point3D(1, 2, 3), new Point3D(1, 2, 3)));

        // First property differs
        $this->assertSame(1, $order->compare(new Point3D(2, 0, 0), new Point3D(1, 9, 9)));

        // Second property differs
        $this->assertSame(-1, $order->compare(new Point3D(1, 2, 9), new Point3D(1, 3, 0)));

        // Third property differs
        $this->assertSame(1, $order->compare(new Point3D(1, 2, 4), new Point3D(1, 2, 3)));
    }
}
