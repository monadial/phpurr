<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Kernel;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Derive\DerivationEngine;
use Phpurr\Cats\Derive\Derivers\EqDeriver;
use Phpurr\Cats\Derive\Derivers\HashDeriver;
use Phpurr\Cats\Kernel\Hash;
use Phpurr\Cats\Kernel\Instances\BoolHash;
use Phpurr\Cats\Kernel\Instances\FloatHash;
use Phpurr\Cats\Kernel\Instances\IntHash;
use Phpurr\Cats\Kernel\Instances\StringHash;
use Phpurr\Cats\Tests\Unit\Derive\Fixtures\Point;
use Phpurr\Cats\Tests\Unit\Derive\Fixtures\Segment;
use Phpurr\Cats\Tests\Unit\Registry\Fixtures\Widget;

final class HashTest extends TestCase
{
    // =================================================================
    // Scalar Hash instances
    // =================================================================

    public function testIntHash(): void
    {
        $h = new IntHash();
        $this->assertSame(42, $h->hash(42));
        $this->assertSame(0, $h->hash(0));
        $this->assertSame(-1, $h->hash(-1));
    }

    public function testIntHashEq(): void
    {
        $h = new IntHash();
        $this->assertTrue($h->eqv(42, 42));
        $this->assertFalse($h->eqv(42, 43));
        $this->assertTrue($h->neqv(42, 43));
    }

    public function testStringHash(): void
    {
        $h = new StringHash();
        $hash1 = $h->hash('hello');
        $hash2 = $h->hash('hello');
        $hash3 = $h->hash('world');

        $this->assertIsInt($hash1);
        $this->assertSame($hash1, $hash2);
        $this->assertNotSame($hash1, $hash3);
    }

    public function testStringHashEq(): void
    {
        $h = new StringHash();
        $this->assertTrue($h->eqv('hello', 'hello'));
        $this->assertFalse($h->eqv('hello', 'world'));
    }

    public function testFloatHash(): void
    {
        $h = new FloatHash();
        $hash1 = $h->hash(3.14);
        $hash2 = $h->hash(3.14);
        $hash3 = $h->hash(2.71);

        $this->assertIsInt($hash1);
        $this->assertSame($hash1, $hash2);
        $this->assertNotSame($hash1, $hash3);
    }

    public function testBoolHash(): void
    {
        $h = new BoolHash();
        $this->assertSame(1, $h->hash(true));
        $this->assertSame(0, $h->hash(false));
        $this->assertTrue($h->eqv(true, true));
        $this->assertFalse($h->eqv(true, false));
    }

    // =================================================================
    // HashDeriver
    // =================================================================

    public function testHashDeriverConsistencyWithEq(): void
    {
        $engine = new DerivationEngine();
        $engine->registerDeriver(new EqDeriver());
        $engine->registerDeriver(new HashDeriver());

        /** @var Hash<Widget> $hash */
        $hash = $engine->derive(Widget::class, Hash::class);

        $w1 = new Widget('bolt', 10);
        $w2 = new Widget('bolt', 10);
        $w3 = new Widget('nut', 5);

        // Equal objects must have same hash
        $this->assertTrue($hash->eqv($w1, $w2));
        $this->assertSame($hash->hash($w1), $hash->hash($w2));

        // Unequal objects should (likely) have different hash
        $this->assertFalse($hash->eqv($w1, $w3));
        $this->assertNotSame($hash->hash($w1), $hash->hash($w3));
    }

    public function testHashDeriverDeterministic(): void
    {
        $engine = new DerivationEngine();
        $engine->registerDeriver(new HashDeriver());

        /** @var Hash<Widget> $hash */
        $hash = $engine->derive(Widget::class, Hash::class);

        $w = new Widget('bolt', 10);
        $first = $hash->hash($w);
        $second = $hash->hash($w);

        $this->assertSame($first, $second);
    }

    public function testHashDeriverNeqv(): void
    {
        $engine = new DerivationEngine();
        $engine->registerDeriver(new HashDeriver());

        /** @var Hash<Widget> $hash */
        $hash = $engine->derive(Widget::class, Hash::class);

        $w1 = new Widget('bolt', 10);
        $w2 = new Widget('nut', 5);

        $this->assertTrue($hash->neqv($w1, $w2));
        $this->assertFalse($hash->neqv($w1, new Widget('bolt', 10)));
    }

    public function testHashDeriverSameInstanceIsEqual(): void
    {
        $engine = new DerivationEngine();
        $engine->registerDeriver(new HashDeriver());

        /** @var Hash<Widget> $hash */
        $hash = $engine->derive(Widget::class, Hash::class);

        $w = new Widget('bolt', 10);
        $this->assertTrue($hash->eqv($w, $w));
    }

    public function testHashInterfaceExtendsEq(): void
    {
        // Hash extends Eq, so a Hash instance IS an Eq instance
        $h = new IntHash();
        $this->assertInstanceOf(Hash::class, $h);
        $this->assertInstanceOf(\Phpurr\Cats\Kernel\Eq::class, $h);
    }
}
