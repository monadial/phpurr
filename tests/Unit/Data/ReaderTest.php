<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Data\Kleisli;
use Phpurr\Cats\Data\Reader;
use Phpurr\Cats\Data\Id;
use Phpurr\Cats\Data\Instances\IdInstances;
use Phpurr\Cats\Data\Instances\KleisliInstances;

final class ReaderTest extends TestCase
{
    private IdInstances $idM;

    protected function setUp(): void
    {
        $this->idM = new IdInstances();
    }

    // ===== Creation =====

    public function testOfCreatesKleisliWrappingInId(): void
    {
        $reader = Reader::of(fn(int $x) => $x * 2);
        $this->assertInstanceOf(Kleisli::class, $reader);

        $result = Id::fix($reader->run(21));
        $this->assertSame(42, $result->value);
    }

    public function testAskReturnsEnvironment(): void
    {
        $reader = Reader::ask();
        $result = Id::fix($reader->run(42));
        $this->assertSame(42, $result->value);
    }

    public function testPureReturnsConstantValue(): void
    {
        $reader = Reader::pure(42);
        $result = Id::fix($reader->run('ignored'));
        $this->assertSame(42, $result->value);

        $result2 = Id::fix($reader->run(999));
        $this->assertSame(42, $result2->value);
    }

    // ===== Map =====

    public function testMapTransformsResult(): void
    {
        $reader = Reader::of(fn(int $x) => $x * 2);
        $mapped = $reader->map($this->idM, fn(int $x) => $x + 1);

        $result = Id::fix($mapped->run(10));
        // 10 * 2 = 20, + 1 = 21
        $this->assertSame(21, $result->value);
    }

    // ===== FlatMap =====

    public function testFlatMapComposesReaders(): void
    {
        $getName = Reader::of(fn(array $env) => $env['name']);
        $greet = $getName->flatMap(
            $this->idM,
            fn(string $name) => Reader::of(fn(array $env) => "Hello, {$name} from {$env['place']}!"),
        );

        $result = Id::fix($greet->run(['name' => 'Alice', 'place' => 'Wonderland']));
        $this->assertSame('Hello, Alice from Wonderland!', $result->value);
    }

    // ===== Local =====

    public function testLocalModifiesEnvironment(): void
    {
        $reader = Reader::of(fn(int $x) => $x * 2);
        $localized = $reader->local(fn(string $s) => strlen($s));

        $result = Id::fix($localized->run('hello'));
        // strlen('hello') = 5, 5 * 2 = 10
        $this->assertSame(10, $result->value);
    }

    // ===== AndThen =====

    public function testAndThenComposesReaders(): void
    {
        $double = Reader::of(fn(int $x) => $x * 2);
        $addOne = Reader::of(fn(int $x) => $x + 1);

        $composed = $double->andThen($this->idM, $addOne);
        $result = Id::fix($composed->run(10));
        // double(10) = 20, addOne(20) = 21
        $this->assertSame(21, $result->value);
    }

    // ===== Dependency Injection Pattern =====

    public function testDependencyInjectionPattern(): void
    {
        // Config type
        $config = [
            'db_host' => 'localhost',
            'db_port' => 5432,
            'app_name' => 'TestApp',
        ];

        // Readers that extract config values
        $getHost = Reader::of(fn(array $c) => $c['db_host']);
        $getPort = Reader::of(fn(array $c) => $c['db_port']);
        $getAppName = Reader::of(fn(array $c) => $c['app_name']);

        // Compose them
        $getConnectionString = $getHost->flatMap(
            $this->idM,
            fn(string $host) => $getPort->flatMap(
                $this->idM,
                fn(int $port) => Reader::pure("{$host}:{$port}"),
            ),
        );

        $result = Id::fix($getConnectionString->run($config));
        $this->assertSame('localhost:5432', $result->value);

        // Build a greeting with app name
        $getGreeting = $getAppName->flatMap(
            $this->idM,
            fn(string $name) => $getConnectionString->flatMap(
                $this->idM,
                fn(string $conn) => Reader::pure("{$name} connected to {$conn}"),
            ),
        );

        $result2 = Id::fix($getGreeting->run($config));
        $this->assertSame('TestApp connected to localhost:5432', $result2->value);
    }

    // ===== KleisliInstances with Reader =====

    public function testReaderInstancesViaKleisliInstances(): void
    {
        $instances = new KleisliInstances($this->idM);

        $reader = $instances->pure(42);
        $result = Id::fix(Kleisli::fix($reader)->run('anything'));
        $this->assertSame(42, $result->value);
    }

    public function testReaderInstancesFlatMap(): void
    {
        $instances = new KleisliInstances($this->idM);

        $getName = Reader::of(fn(array $env) => $env['name']);
        $flatMapped = $instances->flatMap($getName, fn(string $name) =>
            Reader::of(fn(array $env) => "Hello, {$name}!"));

        $result = Id::fix(Kleisli::fix($flatMapped)->run(['name' => 'Bob']));
        $this->assertSame('Hello, Bob!', $result->value);
    }

    public function testReaderInstancesMap(): void
    {
        $instances = new KleisliInstances($this->idM);

        $reader = Reader::of(fn(int $x) => $x * 2);
        $mapped = $instances->map($reader, fn(int $x) => $x + 1);

        $result = Id::fix(Kleisli::fix($mapped)->run(10));
        $this->assertSame(21, $result->value);
    }

    // ===== Monad Laws for Reader =====

    public function testReaderLeftIdentity(): void
    {
        $instances = new KleisliInstances($this->idM);
        $f = fn(int $a) => Reader::of(fn(int $x) => $a * $x);

        $left = $instances->flatMap($instances->pure(5), $f);
        $right = $f(5);

        $this->assertSame(
            Id::fix(Kleisli::fix($left)->run(3))->value,
            Id::fix($right->run(3))->value,
        );
    }

    public function testReaderRightIdentity(): void
    {
        $instances = new KleisliInstances($this->idM);
        $reader = Reader::of(fn(int $x) => $x * 2);

        $left = $instances->flatMap($reader, fn(mixed $a) => $instances->pure($a));

        $this->assertSame(
            Id::fix(Kleisli::fix($left)->run(10))->value,
            Id::fix($reader->run(10))->value,
        );
    }

    public function testReaderAssociativity(): void
    {
        $instances = new KleisliInstances($this->idM);
        $reader = Reader::of(fn(int $x) => $x);
        $f = fn(int $a) => Reader::of(fn(int $x) => $a + $x);
        $g = fn(int $b) => Reader::of(fn(int $x) => $b * $x);

        $left = $instances->flatMap($instances->flatMap($reader, $f), $g);
        $right = $instances->flatMap($reader, fn(int $a) =>
            $instances->flatMap($f($a), $g));

        $this->assertSame(
            Id::fix(Kleisli::fix($left)->run(5))->value,
            Id::fix(Kleisli::fix($right)->run(5))->value,
        );
    }
}
