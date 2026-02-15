<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data\Instances;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Data\Validated;
use Phpurr\Cats\Data\Instances\ValidatedInstances;
use Phpurr\Cats\Data\Instances\ValidatedEq;
use Phpurr\Cats\Data\Instances\ValidatedShow;
use Phpurr\Cats\Kernel\Instances\IntEq;
use Phpurr\Cats\Kernel\Instances\IntShow;
use Phpurr\Cats\Kernel\Instances\StringMonoid;

final class ValidatedInstancesTest extends TestCase
{
    private ValidatedInstances $inst;

    protected function setUp(): void
    {
        // Use StringMonoid to concatenate error messages
        $this->inst = new ValidatedInstances(new StringMonoid());
    }

    public function testMapValid(): void
    {
        $result = $this->inst->map(Validated::valid(21), fn(int $x) => $x * 2);
        $this->assertSame(42, Validated::fix($result)->getOrElse(0));
    }

    public function testMapInvalid(): void
    {
        $result = $this->inst->map(Validated::invalid('error'), fn(int $x) => $x * 2);
        $this->assertTrue(Validated::fix($result)->isInvalid());
    }

    public function testPure(): void
    {
        $result = $this->inst->pure(42);
        $this->assertSame(42, Validated::fix($result)->getOrElse(0));
    }

    // THE CRITICAL TEST: error accumulation in ap()
    public function testApAccumulatesErrors(): void
    {
        $vf = Validated::invalid('error1');
        $va = Validated::invalid('error2');
        $result = $this->inst->ap($vf, $va);
        $v = Validated::fix($result);
        $this->assertTrue($v->isInvalid());
        // Errors should be combined via StringMonoid (concatenation)
        $error = $v->match(
            invalid: fn(string $e) => $e,
            valid: fn(mixed $_) => '',
        );
        $this->assertSame('error1error2', $error);
    }

    public function testApValidValid(): void
    {
        $vf = Validated::valid(fn(int $x) => $x * 2);
        $va = Validated::valid(21);
        $result = $this->inst->ap($vf, $va);
        $this->assertSame(42, Validated::fix($result)->getOrElse(0));
    }

    public function testApInvalidValid(): void
    {
        $vf = Validated::invalid('error');
        $va = Validated::valid(21);
        $result = $this->inst->ap($vf, $va);
        $this->assertTrue(Validated::fix($result)->isInvalid());
    }

    public function testApValidInvalid(): void
    {
        $vf = Validated::valid(fn(int $x) => $x * 2);
        $va = Validated::invalid('error');
        $result = $this->inst->ap($vf, $va);
        $this->assertTrue(Validated::fix($result)->isInvalid());
    }

    public function testMap2AccumulatesErrors(): void
    {
        $result = $this->inst->map2(
            Validated::invalid('name_error'),
            Validated::invalid('age_error'),
            fn(mixed $a, mixed $b) => [$a, $b],
        );
        $v = Validated::fix($result);
        $this->assertTrue($v->isInvalid());
        $error = $v->match(invalid: fn(string $e) => $e, valid: fn(mixed $_) => '');
        $this->assertSame('name_errorage_error', $error);
    }

    public function testMap2ValidValid(): void
    {
        $result = $this->inst->map2(
            Validated::valid('John'),
            Validated::valid(25),
            fn(string $name, int $age) => "$name:$age",
        );
        $this->assertSame('John:25', Validated::fix($result)->getOrElse(''));
    }

    public function testImapValid(): void
    {
        $result = $this->inst->imap(
            Validated::valid(21),
            fn(int $x) => $x * 2,
            fn(int $x) => intdiv($x, 2),
        );
        $this->assertSame(42, Validated::fix($result)->getOrElse(0));
    }

    public function testBimapInvalid(): void
    {
        $result = $this->inst->bimap(
            Validated::invalid('error'),
            fn(string $e) => strtoupper($e),
            fn(int $x) => $x * 2,
        );
        $error = Validated::fix($result)->match(invalid: fn($e) => $e, valid: fn($_) => '');
        $this->assertSame('ERROR', $error);
    }

    public function testBimapValid(): void
    {
        $result = $this->inst->bimap(
            Validated::valid(21),
            fn(string $e) => strtoupper($e),
            fn(int $x) => $x * 2,
        );
        $this->assertSame(42, Validated::fix($result)->getOrElse(0));
    }

    public function testLeftMapInvalid(): void
    {
        $result = $this->inst->leftMap(
            Validated::invalid('error'),
            fn(string $e) => strtoupper($e),
        );
        $error = Validated::fix($result)->match(invalid: fn($e) => $e, valid: fn($_) => '');
        $this->assertSame('ERROR', $error);
    }

    public function testLeftMapValid(): void
    {
        $result = $this->inst->leftMap(
            Validated::valid(42),
            fn(string $e) => strtoupper($e),
        );
        $this->assertSame(42, Validated::fix($result)->getOrElse(0));
    }

    public function testFoldLeftValid(): void
    {
        $result = $this->inst->foldLeft(Validated::valid(10), 0, fn(int $b, int $a) => $b + $a);
        $this->assertSame(10, $result);
    }

    public function testFoldLeftInvalid(): void
    {
        $result = $this->inst->foldLeft(Validated::invalid('error'), 0, fn(int $b, int $a) => $b + $a);
        $this->assertSame(0, $result);
    }

    public function testFoldRightValid(): void
    {
        $result = $this->inst->foldRight(Validated::valid(10), 0, fn(int $a, int $lb) => $a + $lb);
        $this->assertSame(10, $result);
    }

    public function testFoldRightInvalid(): void
    {
        $result = $this->inst->foldRight(Validated::invalid('error'), 0, fn(int $a, int $lb) => $a + $lb);
        $this->assertSame(0, $result);
    }

    public function testEq(): void
    {
        $eq = new ValidatedEq(new IntEq(), new IntEq());
        $this->assertTrue($eq->eqv(Validated::valid(1), Validated::valid(1)));
        $this->assertFalse($eq->eqv(Validated::valid(1), Validated::valid(2)));
        $this->assertTrue($eq->eqv(Validated::invalid(1), Validated::invalid(1)));
        $this->assertFalse($eq->eqv(Validated::invalid(1), Validated::invalid(2)));
        $this->assertFalse($eq->eqv(Validated::valid(1), Validated::invalid(1)));
        $this->assertFalse($eq->eqv(Validated::invalid(1), Validated::valid(1)));
    }

    public function testEqNeqv(): void
    {
        $eq = new ValidatedEq(new IntEq(), new IntEq());
        $this->assertFalse($eq->neqv(Validated::valid(1), Validated::valid(1)));
        $this->assertTrue($eq->neqv(Validated::valid(1), Validated::valid(2)));
    }

    public function testShow(): void
    {
        $show = new ValidatedShow(new IntShow(), new IntShow());
        $this->assertSame('Valid(42)', $show->show(Validated::valid(42)));
        $this->assertSame('Invalid(1)', $show->show(Validated::invalid(1)));
    }
}
