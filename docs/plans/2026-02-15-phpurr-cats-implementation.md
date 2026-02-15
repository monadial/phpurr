# PHPurr Cats Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Implement a complete, typesafe Cats-faithful FP library for PHP 8.5 with HKTs, typeclasses, data types, monad transformers, and DSL.

**Architecture:** Lightweight HKT brand pattern (Kind<F,A>), standalone typeclass instances resolved via implicit WeakMap-backed registry, sealed class hierarchies for sum types, free functions + pipe operator for syntax.

**Tech Stack:** PHP 8.5, PHPStan max level, PHPUnit 11, Behat 3, Slevomat Coding Standard

**Design doc:** `docs/plans/2026-02-15-phpurr-cats-design.md`

---

## Phase 1: Foundation

### Task 1: Project Scaffolding

**Files:**
- Create: `composer.json`
- Create: `phpstan.neon`
- Create: `phpcs.xml`
- Create: `behat.yml`
- Create: `phpunit.xml`
- Create: `.gitignore`

**Step 1: Create composer.json**

```json
{
    "name": "monadial/phpurr",
    "description": "A typesafe functional programming library for PHP — port of Typelevel Cats",
    "type": "library",
    "license": "MIT",
    "minimum-stability": "stable",
    "require": {
        "php": "^8.5"
    },
    "require-dev": {
        "phpunit/phpunit": "^11.0",
        "phpstan/phpstan": "^2.0",
        "phpstan/phpstan-strict-rules": "^2.0",
        "slevomat/coding-standard": "^8.0",
        "squizlabs/php_codesniffer": "^3.0",
        "behat/behat": "^3.0"
    },
    "autoload": {
        "psr-4": {
            "Phpurr\\Cats\\": "src/Phpurr/Cats/"
        },
        "files": []
    },
    "autoload-dev": {
        "psr-4": {
            "Phpurr\\Cats\\Tests\\": "tests/"
        }
    }
}
```

**Step 2: Create phpstan.neon**

```neon
parameters:
    level: max
    paths:
        - src
    treatPhpDocTypesAsCertain: false
```

**Step 3: Create phpunit.xml**

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true"
         cacheDirectory=".phpunit.cache">
    <testsuites>
        <testsuite name="Unit">
            <directory>tests/Unit</directory>
        </testsuite>
        <testsuite name="Laws">
            <directory>tests/Laws</directory>
        </testsuite>
    </testsuites>
    <source>
        <include>
            <directory>src</directory>
        </include>
    </source>
</phpunit>
```

**Step 4: Create phpcs.xml**

```xml
<?xml version="1.0"?>
<ruleset name="PHPurr">
    <rule ref="SlevomatCodingStandard"/>
    <file>src</file>
    <file>tests</file>
    <arg name="extensions" value="php"/>
    <arg name="colors"/>
    <rule ref="SlevomatCodingStandard.TypeHints.DeclareStrictTypes">
        <properties>
            <property name="spacesCountAroundEqualsSign" value="0"/>
        </properties>
    </rule>
</ruleset>
```

**Step 5: Create behat.yml**

```yaml
default:
    suites:
        default:
            paths:
                - tests/Behat/features
            contexts:
                - Phpurr\Cats\Tests\Behat\FeatureContext
    extensions: ~
```

**Step 6: Create .gitignore**

```
/vendor/
/composer.lock
/.phpunit.cache/
/.phpcs-cache
```

**Step 7: Create directory structure**

```bash
mkdir -p src/Phpurr/Cats/{Kernel/Instances,Core/Arrow,Data/Instances,Transformers/Instances,Syntax,Derive/Derivers,Registry,Laws}
mkdir -p tests/{Unit/{Kernel,Core,Data,Transformers,Syntax,Derive,Registry},Laws,Behat/{features,bootstrap,contexts}}
mkdir -p phpstan
```

**Step 8: Install dependencies**

```bash
composer install
```

**Step 9: Commit**

```bash
git add composer.json phpstan.neon phpunit.xml phpcs.xml behat.yml .gitignore src/ tests/ phpstan/
git commit -m "chore: scaffold project structure with tooling config"
```

---

### Task 2: Kind System (HKT Foundation)

**Files:**
- Create: `src/Phpurr/Cats/Core/Kind.php`
- Create: `src/Phpurr/Cats/Core/Kind2.php`
- Test: `tests/Unit/Core/KindTest.php`

**Step 1: Write the test**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Core;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Kind2;

final class KindTest extends TestCase
{
    public function testKindIsMarkerInterface(): void
    {
        $this->assertTrue(interface_exists(Kind::class));
    }

    public function testKind2ExtendsKind(): void
    {
        $reflection = new \ReflectionClass(Kind2::class);
        $this->assertTrue($reflection->isInterface());
        $this->assertTrue($reflection->implementsInterface(Kind::class));
    }
}
```

**Step 2: Run test to verify it fails**

Run: `vendor/bin/phpunit tests/Unit/Core/KindTest.php`
Expected: FAIL — classes don't exist yet

**Step 3: Implement Kind**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * Marker interface for higher-kinded types.
 *
 * Kind<F, A> represents the application of type constructor F to type A.
 * In Haskell: F A. In Scala: F[A].
 *
 * @template F The brand (type constructor marker)
 * @template A The type parameter
 */
interface Kind
{
}
```

**Step 4: Implement Kind2**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * Higher-kinded type with two type parameters.
 *
 * Kind2<F, A, B> represents F[A, B] (e.g., Either<E, A>).
 * Encoded as Kind<Kind<F, A>, B> via currying.
 *
 * @template F The brand
 * @template A The first type parameter
 * @template B The second type parameter
 * @extends Kind<Kind<F, A>, B>
 */
interface Kind2 extends Kind
{
}
```

**Step 5: Run test to verify it passes**

Run: `vendor/bin/phpunit tests/Unit/Core/KindTest.php`
Expected: PASS

**Step 6: Run PHPStan**

Run: `vendor/bin/phpstan analyse`
Expected: No errors

**Step 7: Commit**

```bash
git add src/Phpurr/Cats/Core/Kind.php src/Phpurr/Cats/Core/Kind2.php tests/Unit/Core/KindTest.php
git commit -m "feat: add Kind and Kind2 HKT marker interfaces"
```

---

## Phase 2: Kernel Typeclasses

### Task 3: Eq Typeclass

**Files:**
- Create: `src/Phpurr/Cats/Kernel/Eq.php`
- Create: `src/Phpurr/Cats/Kernel/Instances/IntEq.php`
- Create: `src/Phpurr/Cats/Kernel/Instances/StringEq.php`
- Create: `src/Phpurr/Cats/Kernel/Instances/FloatEq.php`
- Create: `src/Phpurr/Cats/Kernel/Instances/BoolEq.php`
- Test: `tests/Unit/Kernel/EqTest.php`

**Step 1: Write tests**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Kernel;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Kernel\Eq;
use Phpurr\Cats\Kernel\Instances\IntEq;
use Phpurr\Cats\Kernel\Instances\StringEq;
use Phpurr\Cats\Kernel\Instances\FloatEq;
use Phpurr\Cats\Kernel\Instances\BoolEq;

final class EqTest extends TestCase
{
    public function testIntEqReflexive(): void
    {
        $eq = new IntEq();
        $this->assertTrue($eq->eqv(42, 42));
    }

    public function testIntEqSymmetric(): void
    {
        $eq = new IntEq();
        $this->assertSame($eq->eqv(1, 2), $eq->eqv(2, 1));
    }

    public function testIntNeqv(): void
    {
        $eq = new IntEq();
        $this->assertTrue($eq->neqv(1, 2));
        $this->assertFalse($eq->neqv(1, 1));
    }

    public function testStringEq(): void
    {
        $eq = new StringEq();
        $this->assertTrue($eq->eqv('hello', 'hello'));
        $this->assertFalse($eq->eqv('hello', 'world'));
    }

    public function testFloatEq(): void
    {
        $eq = new FloatEq();
        $this->assertTrue($eq->eqv(1.0, 1.0));
        $this->assertFalse($eq->eqv(1.0, 1.1));
    }

    public function testBoolEq(): void
    {
        $eq = new BoolEq();
        $this->assertTrue($eq->eqv(true, true));
        $this->assertFalse($eq->eqv(true, false));
    }
}
```

**Step 2: Run test to verify it fails**

Run: `vendor/bin/phpunit tests/Unit/Kernel/EqTest.php`
Expected: FAIL

**Step 3: Implement Eq interface**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel;

/**
 * A type class used to determine equality between two instances of the same type.
 *
 * Laws:
 * - Reflexivity: eqv(x, x) === true
 * - Symmetry: eqv(x, y) === eqv(y, x)
 * - Transitivity: if eqv(x, y) && eqv(y, z) then eqv(x, z)
 *
 * @template A
 */
interface Eq
{
    /**
     * @param A $x
     * @param A $y
     */
    public function eqv(mixed $x, mixed $y): bool;

    /**
     * @param A $x
     * @param A $y
     */
    public function neqv(mixed $x, mixed $y): bool;
}
```

**Step 4: Implement primitive Eq instances**

`IntEq.php`:
```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel\Instances;

use Phpurr\Cats\Kernel\Eq;

/**
 * @implements Eq<int>
 */
final class IntEq implements Eq
{
    public function eqv(mixed $x, mixed $y): bool
    {
        return $x === $y;
    }

    public function neqv(mixed $x, mixed $y): bool
    {
        return $x !== $y;
    }
}
```

`StringEq.php`:
```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel\Instances;

use Phpurr\Cats\Kernel\Eq;

/**
 * @implements Eq<string>
 */
final class StringEq implements Eq
{
    public function eqv(mixed $x, mixed $y): bool
    {
        return $x === $y;
    }

    public function neqv(mixed $x, mixed $y): bool
    {
        return $x !== $y;
    }
}
```

`FloatEq.php`:
```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel\Instances;

use Phpurr\Cats\Kernel\Eq;

/**
 * @implements Eq<float>
 */
final class FloatEq implements Eq
{
    public function eqv(mixed $x, mixed $y): bool
    {
        return $x === $y;
    }

    public function neqv(mixed $x, mixed $y): bool
    {
        return $x !== $y;
    }
}
```

`BoolEq.php`:
```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel\Instances;

use Phpurr\Cats\Kernel\Eq;

/**
 * @implements Eq<bool>
 */
final class BoolEq implements Eq
{
    public function eqv(mixed $x, mixed $y): bool
    {
        return $x === $y;
    }

    public function neqv(mixed $x, mixed $y): bool
    {
        return $x !== $y;
    }
}
```

**Step 5: Run tests**

Run: `vendor/bin/phpunit tests/Unit/Kernel/EqTest.php`
Expected: PASS

**Step 6: Commit**

```bash
git add src/Phpurr/Cats/Kernel/Eq.php src/Phpurr/Cats/Kernel/Instances/ tests/Unit/Kernel/EqTest.php
git commit -m "feat: add Eq typeclass with primitive instances"
```

---

### Task 4: Show Typeclass

**Files:**
- Create: `src/Phpurr/Cats/Kernel/Show.php`
- Create: `src/Phpurr/Cats/Kernel/Instances/IntShow.php`
- Create: `src/Phpurr/Cats/Kernel/Instances/StringShow.php`
- Create: `src/Phpurr/Cats/Kernel/Instances/FloatShow.php`
- Create: `src/Phpurr/Cats/Kernel/Instances/BoolShow.php`
- Test: `tests/Unit/Kernel/ShowTest.php`

**Step 1: Write tests**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Kernel;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Kernel\Instances\IntShow;
use Phpurr\Cats\Kernel\Instances\StringShow;
use Phpurr\Cats\Kernel\Instances\BoolShow;

final class ShowTest extends TestCase
{
    public function testIntShow(): void
    {
        $show = new IntShow();
        $this->assertSame('42', $show->show(42));
    }

    public function testStringShow(): void
    {
        $show = new StringShow();
        $this->assertSame('"hello"', $show->show('hello'));
    }

    public function testBoolShow(): void
    {
        $show = new BoolShow();
        $this->assertSame('true', $show->show(true));
        $this->assertSame('false', $show->show(false));
    }
}
```

**Step 2: Run test to verify it fails**

**Step 3: Implement Show interface**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel;

/**
 * A type class providing a human-readable string representation.
 *
 * Unlike PHP's __toString(), Show is type-safe and explicit.
 *
 * @template A
 */
interface Show
{
    /**
     * @param A $a
     */
    public function show(mixed $a): string;
}
```

**Step 4: Implement primitive Show instances**

Pattern: `IntShow` returns `(string) $a`, `StringShow` returns `'"' . $a . '"'`, `BoolShow` returns `$a ? 'true' : 'false'`, `FloatShow` returns `(string) $a`.

**Step 5: Run tests, commit**

```bash
git commit -m "feat: add Show typeclass with primitive instances"
```

---

### Task 5: Order Typeclass

**Files:**
- Create: `src/Phpurr/Cats/Kernel/Order.php`
- Create: `src/Phpurr/Cats/Kernel/Instances/IntOrder.php`
- Create: `src/Phpurr/Cats/Kernel/Instances/StringOrder.php`
- Test: `tests/Unit/Kernel/OrderTest.php`

**Step 1: Write tests**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Kernel;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Kernel\Instances\IntOrder;

final class OrderTest extends TestCase
{
    public function testCompare(): void
    {
        $ord = new IntOrder();
        $this->assertSame(-1, $ord->compare(1, 2));
        $this->assertSame(0, $ord->compare(2, 2));
        $this->assertSame(1, $ord->compare(3, 2));
    }

    public function testOrderDerivedEqv(): void
    {
        $ord = new IntOrder();
        $this->assertTrue($ord->eqv(1, 1));
        $this->assertFalse($ord->eqv(1, 2));
    }

    public function testMax(): void
    {
        $ord = new IntOrder();
        $this->assertSame(5, $ord->max(3, 5));
    }

    public function testMin(): void
    {
        $ord = new IntOrder();
        $this->assertSame(3, $ord->min(3, 5));
    }
}
```

**Step 2: Implement Order interface**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel;

/**
 * A type class for types that have a total ordering.
 *
 * Laws:
 * - Totality: compare(x, y) returns -1, 0, or 1
 * - Transitivity: if compare(x, y) <= 0 && compare(y, z) <= 0 then compare(x, z) <= 0
 * - Antisymmetry: if compare(x, y) <= 0 && compare(y, x) <= 0 then eqv(x, y)
 *
 * @template A
 * @extends Eq<A>
 */
interface Order extends Eq
{
    /**
     * @param A $x
     * @param A $y
     * @return int -1, 0, or 1
     */
    public function compare(mixed $x, mixed $y): int;

    /**
     * @param A $x
     * @param A $y
     * @return A
     */
    public function max(mixed $x, mixed $y): mixed;

    /**
     * @param A $x
     * @param A $y
     * @return A
     */
    public function min(mixed $x, mixed $y): mixed;
}
```

**Step 3: Implement IntOrder**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel\Instances;

use Phpurr\Cats\Kernel\Order;

/**
 * @implements Order<int>
 */
final class IntOrder implements Order
{
    public function compare(mixed $x, mixed $y): int
    {
        return $x <=> $y;
    }

    public function eqv(mixed $x, mixed $y): bool
    {
        return $x === $y;
    }

    public function neqv(mixed $x, mixed $y): bool
    {
        return $x !== $y;
    }

    public function max(mixed $x, mixed $y): mixed
    {
        return $this->compare($x, $y) >= 0 ? $x : $y;
    }

    public function min(mixed $x, mixed $y): mixed
    {
        return $this->compare($x, $y) <= 0 ? $x : $y;
    }
}
```

**Step 4: Run tests, commit**

```bash
git commit -m "feat: add Order typeclass with primitive instances"
```

---

### Task 6: Semigroup and Monoid Typeclasses

**Files:**
- Create: `src/Phpurr/Cats/Kernel/Semigroup.php`
- Create: `src/Phpurr/Cats/Kernel/Monoid.php`
- Create: `src/Phpurr/Cats/Kernel/Instances/IntSumSemigroup.php`
- Create: `src/Phpurr/Cats/Kernel/Instances/IntSumMonoid.php`
- Create: `src/Phpurr/Cats/Kernel/Instances/IntProductMonoid.php`
- Create: `src/Phpurr/Cats/Kernel/Instances/StringMonoid.php`
- Create: `src/Phpurr/Cats/Kernel/Instances/ArrayMonoid.php`
- Test: `tests/Unit/Kernel/SemigroupMonoidTest.php`

**Step 1: Write tests**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Kernel;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Kernel\Instances\IntSumMonoid;
use Phpurr\Cats\Kernel\Instances\IntProductMonoid;
use Phpurr\Cats\Kernel\Instances\StringMonoid;
use Phpurr\Cats\Kernel\Instances\ArrayMonoid;

final class SemigroupMonoidTest extends TestCase
{
    public function testIntSumCombine(): void
    {
        $m = new IntSumMonoid();
        $this->assertSame(5, $m->combine(2, 3));
    }

    public function testIntSumEmpty(): void
    {
        $m = new IntSumMonoid();
        $this->assertSame(0, $m->empty());
    }

    public function testIntSumAssociativity(): void
    {
        $m = new IntSumMonoid();
        $this->assertSame(
            $m->combine($m->combine(1, 2), 3),
            $m->combine(1, $m->combine(2, 3)),
        );
    }

    public function testIntSumIdentity(): void
    {
        $m = new IntSumMonoid();
        $this->assertSame(5, $m->combine(5, $m->empty()));
        $this->assertSame(5, $m->combine($m->empty(), 5));
    }

    public function testIntProductCombine(): void
    {
        $m = new IntProductMonoid();
        $this->assertSame(6, $m->combine(2, 3));
        $this->assertSame(1, $m->empty());
    }

    public function testStringMonoid(): void
    {
        $m = new StringMonoid();
        $this->assertSame('helloworld', $m->combine('hello', 'world'));
        $this->assertSame('', $m->empty());
    }

    public function testArrayMonoid(): void
    {
        $m = new ArrayMonoid();
        $this->assertSame([1, 2, 3, 4], $m->combine([1, 2], [3, 4]));
        $this->assertSame([], $m->empty());
    }

    public function testCombineAll(): void
    {
        $m = new IntSumMonoid();
        $this->assertSame(10, $m->combineAll([1, 2, 3, 4]));
        $this->assertSame(0, $m->combineAll([]));
    }
}
```

**Step 2: Implement Semigroup**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel;

/**
 * A type class for types that have an associative binary operation.
 *
 * Laws:
 * - Associativity: combine(combine(x, y), z) === combine(x, combine(y, z))
 *
 * @template A
 */
interface Semigroup
{
    /**
     * @param A $x
     * @param A $y
     * @return A
     */
    public function combine(mixed $x, mixed $y): mixed;
}
```

**Step 3: Implement Monoid**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel;

/**
 * A Semigroup with an identity element.
 *
 * Laws:
 * - Left identity: combine(empty(), x) === x
 * - Right identity: combine(x, empty()) === x
 * - Associativity (inherited from Semigroup)
 *
 * @template A
 * @extends Semigroup<A>
 */
interface Monoid extends Semigroup
{
    /**
     * @return A
     */
    public function empty(): mixed;

    /**
     * Combine all values, using empty() as the starting value.
     *
     * @param iterable<A> $values
     * @return A
     */
    public function combineAll(iterable $values): mixed;
}
```

**Step 4: Implement instances (IntSumMonoid, IntProductMonoid, StringMonoid, ArrayMonoid)**

Each follows the same pattern. `combineAll` uses `array_reduce` starting from `empty()`.

**Step 5: Run tests, commit**

```bash
git commit -m "feat: add Semigroup and Monoid typeclasses with instances"
```

---

## Phase 3: TypeclassRegistry

### Task 7: TypeclassRegistry + Exception

**Files:**
- Create: `src/Phpurr/Cats/Registry/TypeclassRegistry.php`
- Create: `src/Phpurr/Cats/Registry/TypeclassNotFound.php`
- Test: `tests/Unit/Registry/TypeclassRegistryTest.php`

**Step 1: Write tests**

```php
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
}
```

**Step 2: Implement TypeclassNotFound**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Registry;

final class TypeclassNotFound extends \RuntimeException
{
    public function __construct(string $brand, string $typeclass)
    {
        parent::__construct(
            sprintf('No instance of %s found for brand %s', $typeclass, $brand),
        );
    }
}
```

**Step 3: Implement TypeclassRegistry**

```php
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
```

**Step 4: Run tests, commit**

```bash
git commit -m "feat: add TypeclassRegistry with caching and global singleton"
```

---

## Phase 4: Core Typeclass Interfaces

### Task 8: Functor Hierarchy Interfaces

**Files:**
- Create: `src/Phpurr/Cats/Core/Invariant.php`
- Create: `src/Phpurr/Cats/Core/Functor.php`
- Create: `src/Phpurr/Cats/Core/Contravariant.php`
- Create: `src/Phpurr/Cats/Core/Apply.php`
- Create: `src/Phpurr/Cats/Core/Applicative.php`
- Create: `src/Phpurr/Cats/Core/FlatMap.php`
- Create: `src/Phpurr/Cats/Core/Monad.php`
- Create: `src/Phpurr/Cats/Core/ApplicativeError.php`
- Create: `src/Phpurr/Cats/Core/MonadError.php`
- Test: `tests/Unit/Core/TypeclassInterfacesTest.php`

**Step 1: Write tests** — verify all interfaces exist with correct inheritance

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Core;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Invariant;
use Phpurr\Cats\Core\Functor;
use Phpurr\Cats\Core\Contravariant;
use Phpurr\Cats\Core\Apply;
use Phpurr\Cats\Core\Applicative;
use Phpurr\Cats\Core\FlatMap;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Core\ApplicativeError;
use Phpurr\Cats\Core\MonadError;

final class TypeclassInterfacesTest extends TestCase
{
    public function testFunctorExtendsInvariant(): void
    {
        $ref = new \ReflectionClass(Functor::class);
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

    public function testContravariantExtendsInvariant(): void
    {
        $ref = new \ReflectionClass(Contravariant::class);
        $this->assertTrue($ref->implementsInterface(Invariant::class));
    }
}
```

**Step 2: Implement all interfaces** — each as per the design doc (Section 2). These are pure interfaces with PHPDoc generics. Monad is a marker interface extending FlatMap + Applicative with no additional methods.

**Step 3: Run tests, commit**

```bash
git commit -m "feat: add Functor hierarchy typeclass interfaces"
```

---

### Task 9: SemigroupK, MonoidK, Alternative, Foldable, Traverse Interfaces

**Files:**
- Create: `src/Phpurr/Cats/Core/SemigroupK.php`
- Create: `src/Phpurr/Cats/Core/MonoidK.php`
- Create: `src/Phpurr/Cats/Core/Alternative.php`
- Create: `src/Phpurr/Cats/Core/Foldable.php`
- Create: `src/Phpurr/Cats/Core/Reducible.php`
- Create: `src/Phpurr/Cats/Core/Traverse.php`
- Create: `src/Phpurr/Cats/Core/NonEmptyTraverse.php`
- Create: `src/Phpurr/Cats/Core/Bifunctor.php`
- Create: `src/Phpurr/Cats/Core/Bifoldable.php`
- Create: `src/Phpurr/Cats/Core/CoflatMap.php`
- Create: `src/Phpurr/Cats/Core/Comonad.php`
- Create: `src/Phpurr/Cats/Core/Bimonad.php`
- Create: `src/Phpurr/Cats/Core/NonEmptyParallel.php`
- Create: `src/Phpurr/Cats/Core/Parallel.php`
- Create: `src/Phpurr/Cats/Core/Arrow/Category.php`
- Create: `src/Phpurr/Cats/Core/Arrow/Arrow.php`
- Create: `src/Phpurr/Cats/Core/Arrow/ArrowChoice.php`
- Test: `tests/Unit/Core/RemainingInterfacesTest.php`

**Step 1: Write tests** — same pattern as Task 8, verify interface existence and inheritance

**Step 2: Implement all interfaces** — per design doc, pure interfaces with PHPDoc

**Step 3: Run tests, commit**

```bash
git commit -m "feat: add remaining core typeclass interfaces (fold, traverse, comonad, arrow, parallel)"
```

---

## Phase 5: First Data Types

### Task 10: Eval Data Type

Eval is needed by Foldable (foldRight returns Eval), so it must come first.

**Files:**
- Create: `src/Phpurr/Cats/Data/EvalKind.php`
- Create: `src/Phpurr/Cats/Data/Eval_.php` (Eval is not reserved but _ avoids confusion)
- Create: `src/Phpurr/Cats/Data/EvalNow.php`
- Create: `src/Phpurr/Cats/Data/EvalLater.php`
- Create: `src/Phpurr/Cats/Data/EvalAlways.php`
- Create: `src/Phpurr/Cats/Data/EvalDefer.php`
- Test: `tests/Unit/Data/EvalTest.php`

**Step 1: Write tests**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Data\Eval_;

final class EvalTest extends TestCase
{
    public function testNowReturnsValueImmediately(): void
    {
        $eval = Eval_::now(42);
        $this->assertSame(42, $eval->value());
    }

    public function testLaterIsLazyAndMemoized(): void
    {
        $count = 0;
        $eval = Eval_::later(function () use (&$count) {
            $count++;
            return 42;
        });

        $this->assertSame(0, $count);
        $this->assertSame(42, $eval->value());
        $this->assertSame(1, $count);
        $this->assertSame(42, $eval->value());
        $this->assertSame(1, $count); // memoized
    }

    public function testAlwaysIsLazyNotMemoized(): void
    {
        $count = 0;
        $eval = Eval_::always(function () use (&$count) {
            $count++;
            return 42;
        });

        $this->assertSame(42, $eval->value());
        $this->assertSame(42, $eval->value());
        $this->assertSame(2, $count); // not memoized
    }

    public function testDeferIsStackSafe(): void
    {
        // Build a deep chain of Defer -> Defer -> ... -> Now
        $eval = Eval_::now(0);
        for ($i = 0; $i < 10000; $i++) {
            $captured = $eval;
            $eval = Eval_::defer(fn() => $captured->map(fn(int $x) => $x + 1));
        }

        $this->assertSame(10000, $eval->value());
    }

    public function testMap(): void
    {
        $eval = Eval_::now(21)->map(fn(int $x) => $x * 2);
        $this->assertSame(42, $eval->value());
    }

    public function testFlatMap(): void
    {
        $eval = Eval_::now(21)->flatMap(fn(int $x) => Eval_::now($x * 2));
        $this->assertSame(42, $eval->value());
    }
}
```

**Step 2: Implement Eval_**

Abstract base class with static constructors `now()`, `later()`, `always()`, `defer()`. The `value()` method uses a trampoline loop to evaluate chains of Defer/FlatMap without growing the stack.

Key implementation detail for stack safety:
```php
public function value(): mixed
{
    $current = $this;
    $stack = [];

    while (true) {
        if ($current instanceof EvalNow) {
            $result = $current->rawValue;
            while ($stack !== []) {
                $fn = array_pop($stack);
                $current = $fn($result);
                if ($current instanceof EvalNow) {
                    $result = $current->rawValue;
                } else {
                    continue 2;
                }
            }
            return $result;
        } elseif ($current instanceof EvalLater) {
            $current = Eval_::now($current->memoizedValue());
        } elseif ($current instanceof EvalAlways) {
            $current = Eval_::now(($current->thunk)());
        } elseif ($current instanceof EvalDefer) {
            $current = ($current->thunk)();
        } elseif ($current instanceof EvalFlatMap) {
            $stack[] = $current->fn;
            $current = $current->source;
        }
    }
}
```

**Step 3: Run tests, commit**

```bash
git commit -m "feat: add Eval data type with stack-safe trampolining"
```

---

### Task 11: Option Data Type

**Files:**
- Create: `src/Phpurr/Cats/Data/OptionKind.php`
- Create: `src/Phpurr/Cats/Data/Option.php`
- Create: `src/Phpurr/Cats/Data/Some.php`
- Create: `src/Phpurr/Cats/Data/None.php`
- Test: `tests/Unit/Data/OptionTest.php`

**Step 1: Write tests**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Some;
use Phpurr\Cats\Data\None;
use Phpurr\Cats\Data\OptionKind;

final class OptionTest extends TestCase
{
    public function testSomeCreation(): void
    {
        $opt = Option::some(42);
        $this->assertInstanceOf(Some::class, $opt);
    }

    public function testNoneCreation(): void
    {
        $opt = Option::none();
        $this->assertInstanceOf(None::class, $opt);
    }

    public function testNoneIsSingleton(): void
    {
        $this->assertSame(Option::none(), Option::none());
    }

    public function testImplementsKind(): void
    {
        $opt = Option::some(42);
        $this->assertInstanceOf(Kind::class, $opt);
    }

    public function testMatchSome(): void
    {
        $result = Option::some(42)->match(
            some: fn(int $x) => "Got: $x",
            none: fn() => 'Nothing',
        );
        $this->assertSame('Got: 42', $result);
    }

    public function testMatchNone(): void
    {
        $result = Option::none()->match(
            some: fn(int $x) => "Got: $x",
            none: fn() => 'Nothing',
        );
        $this->assertSame('Nothing', $result);
    }

    public function testFixDowncasts(): void
    {
        /** @var Kind<OptionKind, int> $kind */
        $kind = Option::some(42);
        $option = Option::fix($kind);
        $this->assertInstanceOf(Option::class, $option);
    }

    public function testGetOrElse(): void
    {
        $this->assertSame(42, Option::some(42)->getOrElse(0));
        $this->assertSame(0, Option::none()->getOrElse(0));
    }

    public function testIsDefined(): void
    {
        $this->assertTrue(Option::some(42)->isDefined());
        $this->assertFalse(Option::none()->isDefined());
    }

    public function testIsEmpty(): void
    {
        $this->assertFalse(Option::some(42)->isEmpty());
        $this->assertTrue(Option::none()->isEmpty());
    }

    public function testFromNullable(): void
    {
        $this->assertInstanceOf(Some::class, Option::fromNullable(42));
        $this->assertInstanceOf(None::class, Option::fromNullable(null));
    }
}
```

**Step 2: Implement Option, Some, None**

```php
// Option.php — abstract base
abstract class Option implements Kind
{
    public static function some(mixed $value): self;
    public static function none(): self;
    public static function fromNullable(mixed $value): self;
    public static function fix(Kind $kind): self;
    abstract public function match(callable $some, callable $none): mixed;
    abstract public function isDefined(): bool;
    abstract public function isEmpty(): bool;
    abstract public function getOrElse(mixed $default): mixed;
}

// Some.php — final class with readonly $value
// None.php — final class, singleton pattern
```

**Step 3: Run tests, commit**

```bash
git commit -m "feat: add Option data type (Some/None) with match and fix"
```

---

### Task 12: Option Typeclass Instances

**Files:**
- Create: `src/Phpurr/Cats/Data/Instances/OptionInstances.php` (Monad, Traverse, etc.)
- Create: `src/Phpurr/Cats/Data/Instances/OptionEq.php`
- Create: `src/Phpurr/Cats/Data/Instances/OptionShow.php`
- Test: `tests/Unit/Data/Instances/OptionInstancesTest.php`

**Step 1: Write tests**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data\Instances;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Instances\OptionInstances;
use Phpurr\Cats\Data\Instances\OptionEq;
use Phpurr\Cats\Data\Instances\OptionShow;
use Phpurr\Cats\Kernel\Instances\IntEq;
use Phpurr\Cats\Kernel\Instances\IntShow;

final class OptionInstancesTest extends TestCase
{
    private OptionInstances $instances;

    protected function setUp(): void
    {
        $this->instances = new OptionInstances();
    }

    public function testMap(): void
    {
        $result = $this->instances->map(Option::some(21), fn(int $x) => $x * 2);
        $this->assertSame(42, Option::fix($result)->getOrElse(0));
    }

    public function testMapNone(): void
    {
        $result = $this->instances->map(Option::none(), fn(int $x) => $x * 2);
        $this->assertTrue(Option::fix($result)->isEmpty());
    }

    public function testPure(): void
    {
        $result = $this->instances->pure(42);
        $this->assertSame(42, Option::fix($result)->getOrElse(0));
    }

    public function testFlatMap(): void
    {
        $result = $this->instances->flatMap(
            Option::some(21),
            fn(int $x) => Option::some($x * 2),
        );
        $this->assertSame(42, Option::fix($result)->getOrElse(0));
    }

    public function testFlatMapNoneShortCircuits(): void
    {
        $called = false;
        $result = $this->instances->flatMap(
            Option::none(),
            function (int $x) use (&$called) {
                $called = true;
                return Option::some($x * 2);
            },
        );
        $this->assertTrue(Option::fix($result)->isEmpty());
        $this->assertFalse($called);
    }

    public function testAp(): void
    {
        $ff = Option::some(fn(int $x) => $x * 2);
        $fa = Option::some(21);
        $result = $this->instances->ap($ff, $fa);
        $this->assertSame(42, Option::fix($result)->getOrElse(0));
    }

    public function testEq(): void
    {
        $eq = new OptionEq(new IntEq());
        $this->assertTrue($eq->eqv(Option::some(1), Option::some(1)));
        $this->assertFalse($eq->eqv(Option::some(1), Option::some(2)));
        $this->assertTrue($eq->eqv(Option::none(), Option::none()));
        $this->assertFalse($eq->eqv(Option::some(1), Option::none()));
    }

    public function testShow(): void
    {
        $show = new OptionShow(new IntShow());
        $this->assertSame('Some(42)', $show->show(Option::some(42)));
        $this->assertSame('None', $show->show(Option::none()));
    }
}
```

**Step 2: Implement OptionInstances**

`OptionInstances` implements `Monad<OptionKind>`, `MonadError<OptionKind>`, `Traverse<OptionKind>`, `Alternative<OptionKind>`.

Key: `OptionInstances::map()` calls `Option::fix()` then `->match(some: ..., none: ...)`.

**Step 3: Implement OptionEq, OptionShow**

`OptionEq<A>` takes `Eq<A>` in constructor, compares `Some` values using inner Eq, `None === None`.

**Step 4: Run tests, commit**

```bash
git commit -m "feat: add Option typeclass instances (Monad, Eq, Show, Traverse)"
```

---

### Task 13: Either Data Type + Instances

**Files:**
- Create: `src/Phpurr/Cats/Data/EitherKind.php`
- Create: `src/Phpurr/Cats/Data/Either.php`
- Create: `src/Phpurr/Cats/Data/Left.php`
- Create: `src/Phpurr/Cats/Data/Right.php`
- Create: `src/Phpurr/Cats/Data/Instances/EitherInstances.php`
- Create: `src/Phpurr/Cats/Data/Instances/EitherEq.php`
- Create: `src/Phpurr/Cats/Data/Instances/EitherShow.php`
- Test: `tests/Unit/Data/EitherTest.php`
- Test: `tests/Unit/Data/Instances/EitherInstancesTest.php`

Same pattern as Option. `Either<E, A>` implements `Kind2<EitherKind, E, A>`. `match(left: ..., right: ...)`. EitherInstances implements Monad (right-biased), MonadError, Traverse, Bifunctor.

**Commit:** `git commit -m "feat: add Either data type with instances"`

---

### Task 14: Id Data Type + Instances

**Files:**
- Create: `src/Phpurr/Cats/Data/IdKind.php`
- Create: `src/Phpurr/Cats/Data/Id.php`
- Create: `src/Phpurr/Cats/Data/Instances/IdInstances.php`
- Test: `tests/Unit/Data/IdTest.php`

Simple wrapper. Implements Monad, Comonad (Bimonad), Traverse. `extract()` returns the value.

**Commit:** `git commit -m "feat: add Id data type with Bimonad instance"`

---

### Task 15: Validated Data Type + Instances

**Files:**
- Create: `src/Phpurr/Cats/Data/ValidatedKind.php`
- Create: `src/Phpurr/Cats/Data/Validated.php`
- Create: `src/Phpurr/Cats/Data/Valid.php`
- Create: `src/Phpurr/Cats/Data/Invalid.php`
- Create: `src/Phpurr/Cats/Data/Instances/ValidatedInstances.php`
- Test: `tests/Unit/Data/ValidatedTest.php`

Key: Validated is Applicative but NOT Monad. The `ap()` implementation accumulates errors using a `Semigroup<E>`. This is the main difference from Either.

**Commit:** `git commit -m "feat: add Validated data type (Applicative, NOT Monad)"`

---

### Task 16: Ior Data Type + Instances

**Files:**
- Create: `src/Phpurr/Cats/Data/{IorKind, Ior, IorLeft, IorRight, IorBoth}.php`
- Create: `src/Phpurr/Cats/Data/Instances/IorInstances.php`
- Test: `tests/Unit/Data/IorTest.php`

Three-way sum type: Left, Right, Both. Monad (right-biased, accumulates Left via Semigroup when Both). `match(left:, right:, both:)`.

**Commit:** `git commit -m "feat: add Ior data type (inclusive-or) with instances"`

---

### Task 17: NonEmptyList Data Type + Instances

**Files:**
- Create: `src/Phpurr/Cats/Data/{NonEmptyListKind, NonEmptyList}.php`
- Create: `src/Phpurr/Cats/Data/Instances/NonEmptyListInstances.php`
- Test: `tests/Unit/Data/NonEmptyListTest.php`

Head `A` + tail `list<A>`. Implements Monad, Comonad, NonEmptyTraverse, Reducible, SemigroupK.

Constructor: `NonEmptyList::of(1, 2, 3)` or `NonEmptyList::fromList($head, $tail)`.

Key methods: `head()`, `tail()`, `toList()`, `prepend()`, `append()`, `concat()`.

**Commit:** `git commit -m "feat: add NonEmptyList data type with instances"`

---

### Task 18: Chain and NonEmptyChain Data Types

**Files:**
- Create: `src/Phpurr/Cats/Data/{ChainKind, Chain}.php` (internal tree structure for O(1) append/prepend)
- Create: `src/Phpurr/Cats/Data/{NonEmptyChainKind, NonEmptyChain}.php`
- Create: `src/Phpurr/Cats/Data/Instances/{ChainInstances, NonEmptyChainInstances}.php`
- Test: `tests/Unit/Data/ChainTest.php`

Chain uses an internal tree representation: `Empty | Singleton(A) | Append(Chain, Chain)`. `toList()` flattens to array. O(1) prepend/append.

**Commit:** `git commit -m "feat: add Chain and NonEmptyChain data types"`

---

### Task 19: Utility Types (Tuple2, Const_, Nested, FunctionK)

**Files:**
- Create: `src/Phpurr/Cats/Data/{Tuple2, Const_, Nested, FunctionK}.php` + brands
- Test: `tests/Unit/Data/{Tuple2Test, ConstTest, NestedTest, FunctionKTest}.php`

`Tuple2<A, B>` — product type with `first()`, `second()`, `bimap()`.
`Const_<C, A>` — holds `C`, phantom `A`. Applicative when `C` is Monoid.
`Nested<F, G, A>` — wraps `Kind<F, Kind<G, A>>`, composed Functor/Applicative.
`FunctionK<F, G>` — natural transformation, callable wrapper.

**Commit:** `git commit -m "feat: add Tuple2, Const, Nested, FunctionK utility types"`

---

## Phase 6: Syntax & DSL

### Task 20: Free Functions (Functor/Monad Syntax)

**Files:**
- Create: `src/Phpurr/Cats/Syntax/FunctorSyntax.php`
- Create: `src/Phpurr/Cats/Syntax/ApplicativeSyntax.php`
- Create: `src/Phpurr/Cats/Syntax/MonadSyntax.php`
- Create: `src/Phpurr/Cats/Syntax/FoldableSyntax.php`
- Create: `src/Phpurr/Cats/Syntax/EqSyntax.php`
- Create: `src/Phpurr/Cats/Syntax/ShowSyntax.php`
- Create: `src/Phpurr/Cats/Syntax/ComposeSyntax.php`
- Test: `tests/Unit/Syntax/SyntaxTest.php`
- Modify: `composer.json` — add syntax files to `autoload.files`

**Step 1: Write tests**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Syntax;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\OptionKind;
use Phpurr\Cats\Data\Instances\OptionInstances;
use Phpurr\Cats\Registry\TypeclassRegistry;
use Phpurr\Cats\Core\Monad;

use function Phpurr\Cats\Syntax\map;
use function Phpurr\Cats\Syntax\flatMap;
use function Phpurr\Cats\Syntax\pure;
use function Phpurr\Cats\Syntax\compose;

final class SyntaxTest extends TestCase
{
    protected function setUp(): void
    {
        TypeclassRegistry::resetGlobal();
        TypeclassRegistry::global()->register(
            OptionKind::class,
            Monad::class,
            fn() => new OptionInstances(),
        );
    }

    public function testMapFreeFunction(): void
    {
        $result = map(fn(int $x) => $x * 2)(Option::some(21));
        $this->assertSame(42, Option::fix($result)->getOrElse(0));
    }

    public function testFlatMapFreeFunction(): void
    {
        $result = flatMap(fn(int $x) => Option::some($x * 2))(Option::some(21));
        $this->assertSame(42, Option::fix($result)->getOrElse(0));
    }

    public function testCompose(): void
    {
        $f = compose(fn(int $x) => $x + 1, fn(int $x) => $x * 2);
        $this->assertSame(6, $f(2)); // (2+1) * 2 = 6
    }
}
```

**Step 2: Implement free functions**

Each free function resolves the typeclass from the registry using `brandOf()` — a helper that extracts the brand from a Kind instance.

```php
// FunctorSyntax.php
namespace Phpurr\Cats\Syntax;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Functor;
use Phpurr\Cats\Registry\TypeclassRegistry;

/**
 * @template A
 * @template B
 * @param callable(A): B $f
 * @return callable(Kind): Kind
 */
function map(callable $f): callable
{
    return function (Kind $fa) use ($f): Kind {
        $brand = brandOf($fa);
        /** @var Functor $functor */
        $functor = TypeclassRegistry::global()->resolve($brand, Functor::class);
        return $functor->map($fa, $f);
    };
}
```

**Step 3: Implement `brandOf()` helper** — extracts brand class from Kind implementation. Uses reflection or a `BrandAware` interface that data types implement.

**Step 4: Update composer.json autoload.files**

**Step 5: Run tests, commit**

```bash
git commit -m "feat: add free function syntax for pipe operator composition"
```

---

### Task 21: Do-Notation (Generator-Based Monadic Comprehension)

**Files:**
- Create: `src/Phpurr/Cats/Syntax/DoNotation.php`
- Test: `tests/Unit/Syntax/DoNotationTest.php`

**Step 1: Write tests**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Syntax;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Data\Option;

use function Phpurr\Cats\Syntax\monadDo;

final class DoNotationTest extends TestCase
{
    public function testDoNotationHappyPath(): void
    {
        $result = monadDo(function () {
            $a = yield Option::some(1);
            $b = yield Option::some(2);
            return $a + $b;
        });

        $this->assertSame(3, Option::fix($result)->getOrElse(0));
    }

    public function testDoNotationShortCircuitsOnNone(): void
    {
        $result = monadDo(function () {
            $a = yield Option::some(1);
            $b = yield Option::none();
            return $a + $b; // never reached
        });

        $this->assertTrue(Option::fix($result)->isEmpty());
    }

    public function testDoNotationMultipleYields(): void
    {
        $result = monadDo(function () {
            $x = yield Option::some(10);
            $y = yield Option::some(20);
            $z = yield Option::some(30);
            return $x + $y + $z;
        });

        $this->assertSame(60, Option::fix($result)->getOrElse(0));
    }
}
```

**Step 2: Implement monadDo**

```php
function monadDo(callable $body): Kind
{
    $generator = $body();
    $monad = null;

    // Get first yielded value to determine the monad type
    if (!$generator->valid()) {
        throw new \LogicException('monadDo body must yield at least one monadic value');
    }

    $current = $generator->current();
    $brand = brandOf($current);
    /** @var Monad $monad */
    $monad = TypeclassRegistry::global()->resolve($brand, Monad::class);

    return step($generator, $current, $monad);
}

function step(\Generator $gen, Kind $current, Monad $monad): Kind
{
    return $monad->flatMap($current, function (mixed $value) use ($gen, $monad): Kind {
        $gen->send($value);

        if (!$gen->valid()) {
            return $monad->pure($gen->getReturn());
        }

        return step($gen, $gen->current(), $monad);
    });
}
```

**Step 3: Run tests, commit**

```bash
git commit -m "feat: add generator-based do-notation for monadic comprehension"
```

---

## Phase 7: Function Types

### Task 22: Kleisli + Reader

**Files:**
- Create: `src/Phpurr/Cats/Data/{KleisliKind, Kleisli}.php`
- Create: `src/Phpurr/Cats/Data/Instances/KleisliInstances.php`
- Create: `src/Phpurr/Cats/Data/Reader.php` (type alias for Kleisli<Id, R, A>)
- Test: `tests/Unit/Data/KleisliTest.php`

Kleisli<F, A, B> wraps `callable(A): Kind<F, B>`. Implements Monad when F is Monad. Supports `andThen()` (Kleisli composition), `local()`, `map()`, `flatMap()`.

**Commit:** `git commit -m "feat: add Kleisli and Reader types"`

---

### Task 23: State + Writer (aliases over transformers)

Depends on StateT and WriterT from Task 25. Create these as thin aliases.

**Commit:** `git commit -m "feat: add State and Writer type aliases"`

---

## Phase 8: Monad Transformers

### Task 24: EitherT

**Files:**
- Create: `src/Phpurr/Cats/Transformers/{EitherTKind, EitherT}.php`
- Create: `src/Phpurr/Cats/Transformers/Instances/EitherTInstances.php`
- Test: `tests/Unit/Transformers/EitherTTest.php`

`EitherT<F, E, A>` wraps `Kind<F, Either<E, A>>`. Implements Monad when F is Monad. Key methods: `map()`, `flatMap()`, `fold()`, `value()` (unwrap), `mapK()` (natural transformation on F).

**Commit:** `git commit -m "feat: add EitherT monad transformer"`

---

### Task 25: OptionT, StateT, WriterT, IorT, ContT

Same pattern as EitherT for each transformer. Each wraps a different inner structure.

- `OptionT<F, A>` wraps `Kind<F, Option<A>>`
- `StateT<F, S, A>` wraps `callable(S): Kind<F, Tuple2<S, A>>`
- `WriterT<F, W, A>` wraps `Kind<F, Tuple2<W, A>>`
- `IorT<F, A, B>` wraps `Kind<F, Ior<A, B>>`
- `ContT<F, R, A>` wraps `callable(callable(A): Kind<F, R>): Kind<F, R>`

**Commit for each transformer separately.**

---

## Phase 9: Free Structures

### Task 26: Free Monad

**Files:**
- Create: `src/Phpurr/Cats/Data/{FreeKind, Free}.php`
- Test: `tests/Unit/Data/FreeTest.php`

`Free<S, A>` = `Pure(A) | Suspend(Kind<S, A>) | FlatMapped(Free<S, B>, callable(B): Free<S, A>)`.
Stack-safe via trampolining. `foldMap()` interprets using a `FunctionK<S, M>` and `Monad<M>`.

**Commit:** `git commit -m "feat: add Free monad"`

---

### Task 27: FreeApplicative

**Files:**
- Create: `src/Phpurr/Cats/Data/{FreeApplicativeKind, FreeApplicative}.php`
- Test: `tests/Unit/Data/FreeApplicativeTest.php`

Similar to Free but only Applicative, not Monad. Supports `foldMap()` for interpretation.

**Commit:** `git commit -m "feat: add FreeApplicative"`

---

## Phase 10: Derivation Engine

### Task 28: #[Derives] Attribute + DerivationEngine

**Files:**
- Create: `src/Phpurr/Cats/Derive/Derives.php`
- Create: `src/Phpurr/Cats/Derive/DerivationEngine.php`
- Create: `src/Phpurr/Cats/Derive/Derivers/EqDeriver.php`
- Create: `src/Phpurr/Cats/Derive/Derivers/ShowDeriver.php`
- Create: `src/Phpurr/Cats/Derive/Derivers/SemigroupDeriver.php`
- Test: `tests/Unit/Derive/DerivationTest.php`

**Step 1: Write tests**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Derive;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Derive\Derives;
use Phpurr\Cats\Derive\DerivationEngine;
use Phpurr\Cats\Kernel\Eq;
use Phpurr\Cats\Kernel\Show;

#[Derives(Eq::class, Show::class)]
final class Point
{
    public function __construct(
        public readonly int $x,
        public readonly int $y,
    ) {}
}

final class DerivationTest extends TestCase
{
    private DerivationEngine $engine;

    protected function setUp(): void
    {
        $this->engine = new DerivationEngine();
    }

    public function testDeriveEq(): void
    {
        /** @var Eq<Point> $eq */
        $eq = $this->engine->derive(Point::class, Eq::class);

        $this->assertTrue($eq->eqv(new Point(1, 2), new Point(1, 2)));
        $this->assertFalse($eq->eqv(new Point(1, 2), new Point(1, 3)));
    }

    public function testDeriveShow(): void
    {
        /** @var Show<Point> $show */
        $show = $this->engine->derive(Point::class, Show::class);

        $this->assertSame('Point(x=1, y=2)', $show->show(new Point(1, 2)));
    }
}
```

**Step 2: Implement Derives attribute**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Derive;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final class Derives
{
    /** @var list<class-string> */
    public readonly array $typeclasses;

    /** @param class-string ...$typeclasses */
    public function __construct(string ...$typeclasses)
    {
        $this->typeclasses = $typeclasses;
    }
}
```

**Step 3: Implement DerivationEngine** — uses reflection to read `#[Derives]`, dispatches to deriver classes based on the typeclass. Each deriver inspects properties and builds an anonymous class implementing the typeclass.

**Step 4: Run tests, commit**

```bash
git commit -m "feat: add attribute-based structural derivation engine"
```

---

## Phase 11: Laws Testing Framework

### Task 29: Typeclass Laws + Law Tests

**Files:**
- Create: `src/Phpurr/Cats/Laws/EqLaws.php`
- Create: `src/Phpurr/Cats/Laws/SemigroupLaws.php`
- Create: `src/Phpurr/Cats/Laws/MonoidLaws.php`
- Create: `src/Phpurr/Cats/Laws/FunctorLaws.php`
- Create: `src/Phpurr/Cats/Laws/ApplicativeLaws.php`
- Create: `src/Phpurr/Cats/Laws/MonadLaws.php`
- Test: `tests/Laws/OptionLawsTest.php`
- Test: `tests/Laws/EitherLawsTest.php`

**Step 1: Implement FunctorLaws**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Laws;

use Phpurr\Cats\Core\Functor;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Kernel\Eq;

final class FunctorLaws
{
    /**
     * map(fa, identity) === fa
     */
    public static function identity(Functor $F, Kind $fa, Eq $eq): bool
    {
        $result = $F->map($fa, fn(mixed $a) => $a);
        return $eq->eqv($result, $fa);
    }

    /**
     * map(map(fa, f), g) === map(fa, g ∘ f)
     */
    public static function composition(
        Functor $F,
        Kind $fa,
        callable $f,
        callable $g,
        Eq $eq,
    ): bool {
        $left = $F->map($F->map($fa, $f), $g);
        $right = $F->map($fa, fn(mixed $a) => $g($f($a)));
        return $eq->eqv($left, $right);
    }
}
```

**Step 2: Write OptionLawsTest**

```php
<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Laws;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Instances\OptionInstances;
use Phpurr\Cats\Data\Instances\OptionEq;
use Phpurr\Cats\Kernel\Instances\IntEq;
use Phpurr\Cats\Laws\FunctorLaws;
use Phpurr\Cats\Laws\MonadLaws;

final class OptionLawsTest extends TestCase
{
    private OptionInstances $monad;
    private OptionEq $eq;

    protected function setUp(): void
    {
        $this->monad = new OptionInstances();
        $this->eq = new OptionEq(new IntEq());
    }

    public function testFunctorIdentitySome(): void
    {
        $this->assertTrue(FunctorLaws::identity($this->monad, Option::some(42), $this->eq));
    }

    public function testFunctorIdentityNone(): void
    {
        $this->assertTrue(FunctorLaws::identity($this->monad, Option::none(), $this->eq));
    }

    public function testFunctorComposition(): void
    {
        $this->assertTrue(FunctorLaws::composition(
            $this->monad,
            Option::some(5),
            fn(int $x) => $x + 1,
            fn(int $x) => $x * 2,
            new OptionEq(new IntEq()),
        ));
    }

    public function testMonadLeftIdentity(): void
    {
        $f = fn(int $x) => Option::some($x * 2);
        $this->assertTrue(MonadLaws::leftIdentity($this->monad, 21, $f, $this->eq));
    }

    public function testMonadRightIdentity(): void
    {
        $this->assertTrue(MonadLaws::rightIdentity($this->monad, Option::some(42), $this->eq));
    }

    public function testMonadAssociativity(): void
    {
        $f = fn(int $x) => Option::some($x + 1);
        $g = fn(int $x) => Option::some($x * 2);
        $this->assertTrue(MonadLaws::associativity($this->monad, Option::some(5), $f, $g, $this->eq));
    }
}
```

**Step 3: Implement remaining law classes (MonadLaws, ApplicativeLaws, EqLaws, etc.)**

**Step 4: Run all law tests, commit**

```bash
git commit -m "feat: add typeclass laws framework with Option and Either law tests"
```

---

## Phase 12: Behat BDD Features

### Task 30: Behat Setup + Core Features

**Files:**
- Create: `tests/Behat/bootstrap/bootstrap.php`
- Create: `tests/Behat/contexts/FeatureContext.php`
- Create: `tests/Behat/features/option.feature`
- Create: `tests/Behat/features/either.feature`
- Create: `tests/Behat/features/monad_composition.feature`

**Step 1: Write option.feature**

```gherkin
Feature: Option monad
  As a developer using PHPurr
  I want to work with optional values safely
  So that I avoid null pointer errors

  Scenario: Wrapping a value in Some
    Given I have the value 42
    When I wrap it in Option::some
    Then the result should be Some(42)
    And isDefined should return true

  Scenario: None represents absence
    Given I have Option::none
    Then the result should be None
    And isEmpty should return true

  Scenario: Mapping over Some
    Given I have Some(21)
    When I map with a doubling function
    Then the result should be Some(42)

  Scenario: Mapping over None
    Given I have Option::none
    When I map with a doubling function
    Then the result should be None

  Scenario: FlatMap chaining
    Given I have Some(10)
    When I flatMap with a function that returns Some if positive
    Then the result should be Some(10)

  Scenario: FlatMap short-circuits on None
    Given I have Option::none
    When I flatMap with a function that returns Some if positive
    Then the result should be None

  Scenario: Do-notation for Option
    Given I have a monadic computation using do-notation
    When all yielded values are Some
    Then the final result should be the combined value

  Scenario: Do-notation short-circuits
    Given I have a monadic computation using do-notation
    When one yielded value is None
    Then the final result should be None
```

**Step 2: Write either.feature and monad_composition.feature** — similar BDD scenarios

**Step 3: Implement FeatureContext** with step definitions

**Step 4: Run behat, commit**

```bash
vendor/bin/behat
git commit -m "feat: add Behat BDD features for Option and Either"
```

---

## Phase 13: Integration + Registration

### Task 31: Auto-Registration of Built-in Instances

**Files:**
- Create: `src/Phpurr/Cats/Bootstrap.php`
- Modify: `composer.json` — add bootstrap to autoload.files
- Test: `tests/Unit/BootstrapTest.php`

`Bootstrap::register()` registers all built-in typeclass instances (OptionInstances, EitherInstances, etc.) with the global TypeclassRegistry. Called automatically via composer autoload.

**Commit:** `git commit -m "feat: add Bootstrap auto-registration of built-in instances"`

---

### Task 32: Memoization Utilities

**Files:**
- Create: `src/Phpurr/Cats/Syntax/Memoize.php`
- Test: `tests/Unit/Syntax/MemoizeTest.php`

```php
function memoize(callable $f): callable
{
    $cache = new \WeakMap();
    $scalarCache = [];

    return function (mixed $arg) use ($f, $cache, &$scalarCache): mixed {
        if (is_object($arg)) {
            return $cache[$arg] ??= $f($arg);
        }
        $key = serialize($arg);
        return $scalarCache[$key] ??= $f($arg);
    };
}
```

**Commit:** `git commit -m "feat: add memoize utility with WeakMap for objects"`

---

### Task 33: mapN Applicative Builder

**Files:**
- Create: `src/Phpurr/Cats/Syntax/MapN.php`
- Test: `tests/Unit/Syntax/MapNTest.php`

Variadic `mapN()` that works with any Applicative. Supports 2-22 arguments (like Cats).

```php
function map2(Kind $fa, Kind $fb, callable $f): Kind { ... }
function map3(Kind $fa, Kind $fb, Kind $fc, callable $f): Kind { ... }
// etc.
```

**Commit:** `git commit -m "feat: add mapN applicative builder functions"`

---

### Task 34: Final PHPStan Pass + CI Readiness

**Files:**
- Modify: `phpstan.neon` — add any needed ignoreErrors for known limitations
- Run: `vendor/bin/phpstan analyse`
- Run: `vendor/bin/phpcs`
- Run: `vendor/bin/phpunit`
- Run: `vendor/bin/behat`

Fix any issues found. Ensure all tools pass clean.

**Commit:** `git commit -m "chore: ensure all static analysis and tests pass"`

---

## Execution Order Summary

| Phase | Tasks | Dependencies |
|-------|-------|-------------|
| 1. Foundation | 1-2 | None |
| 2. Kernel | 3-6 | Phase 1 |
| 3. Registry | 7 | Phase 1 |
| 4. Core Interfaces | 8-9 | Phase 1 |
| 5. Data Types | 10-19 | Phases 2-4 |
| 6. Syntax/DSL | 20-21 | Phases 3, 5 |
| 7. Function Types | 22-23 | Phases 5, 8 |
| 8. Transformers | 24-25 | Phases 5, 7 |
| 9. Free Structures | 26-27 | Phases 4, 5 |
| 10. Derivation | 28 | Phases 2, 3 |
| 11. Laws | 29 | Phases 4, 5 |
| 12. Behat | 30 | Phases 5, 6 |
| 13. Integration | 31-34 | All above |
