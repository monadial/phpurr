<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Applicative;
use Phpurr\Cats\Core\Apply;
use Phpurr\Cats\Core\FlatMap;
use Phpurr\Cats\Core\Functor;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Core\MonadError;
use Phpurr\Cats\Registry\TypeclassRegistry;
use Phpurr\CatsEffect\Bootstrap;
use Phpurr\CatsEffect\Instances\IOInstances;
use Phpurr\CatsEffect\Instances\ResourceInstances;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\IOKind;
use Phpurr\CatsEffect\Resource;
use Phpurr\CatsEffect\ResourceKind;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

use function Phpurr\Cats\Syntax\map;
use function Phpurr\Cats\Syntax\flatMap;
use function Phpurr\Cats\Syntax\monadDo;

final class BootstrapTest extends TestCase
{
    protected function setUp(): void
    {
        Bootstrap::reset();
        Bootstrap::register();
    }

    public function testIOResolvesFunctor(): void
    {
        $instance = TypeclassRegistry::global()->resolve(IOKind::class, Functor::class);
        $this->assertInstanceOf(IOInstances::class, $instance);
    }

    public function testIOResolvesApply(): void
    {
        $instance = TypeclassRegistry::global()->resolve(IOKind::class, Apply::class);
        $this->assertInstanceOf(IOInstances::class, $instance);
    }

    public function testIOResolvesApplicative(): void
    {
        $instance = TypeclassRegistry::global()->resolve(IOKind::class, Applicative::class);
        $this->assertInstanceOf(IOInstances::class, $instance);
    }

    public function testIOResolvesFlatMap(): void
    {
        $instance = TypeclassRegistry::global()->resolve(IOKind::class, FlatMap::class);
        $this->assertInstanceOf(IOInstances::class, $instance);
    }

    public function testIOResolvesMonad(): void
    {
        $instance = TypeclassRegistry::global()->resolve(IOKind::class, Monad::class);
        $this->assertInstanceOf(IOInstances::class, $instance);
    }

    public function testIOResolvesMonadError(): void
    {
        $instance = TypeclassRegistry::global()->resolve(IOKind::class, MonadError::class);
        $this->assertInstanceOf(IOInstances::class, $instance);
    }

    public function testResourceResolvesFunctor(): void
    {
        $instance = TypeclassRegistry::global()->resolve(ResourceKind::class, Functor::class);
        $this->assertInstanceOf(ResourceInstances::class, $instance);
    }

    public function testResourceResolvesMonad(): void
    {
        $instance = TypeclassRegistry::global()->resolve(ResourceKind::class, Monad::class);
        $this->assertInstanceOf(ResourceInstances::class, $instance);
    }

    public function testIdempotentRegistration(): void
    {
        Bootstrap::register();
        Bootstrap::register();
        $instance = TypeclassRegistry::global()->resolve(IOKind::class, Monad::class);
        $this->assertInstanceOf(IOInstances::class, $instance);
    }

    public function testGenericMapWorksWithIO(): void
    {
        $runtime = new FiberRuntime();
        $io = IO::pure(21) |> map(fn(int $x) => $x * 2);
        $this->assertSame(42, $runtime->unsafeRunSync(IO::fix($io)));
    }

    public function testGenericFlatMapWorksWithIO(): void
    {
        $runtime = new FiberRuntime();
        $io = IO::pure(21) |> flatMap(fn(int $x) => IO::pure($x * 2));
        $this->assertSame(42, $runtime->unsafeRunSync(IO::fix($io)));
    }

    public function testDoNotationWorksAfterBootstrap(): void
    {
        $runtime = new FiberRuntime();
        $io = IO::fix(monadDo(function () {
            $a = yield IO::pure(10);
            $b = yield IO::pure(32);
            return $a + $b;
        }));
        $this->assertSame(42, $runtime->unsafeRunSync($io));
    }
}
