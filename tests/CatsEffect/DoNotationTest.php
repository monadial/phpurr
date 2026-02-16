<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Registry\TypeclassRegistry;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\IOKind;
use Phpurr\CatsEffect\Instances\IOInstances;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

use function Phpurr\Cats\Syntax\monadDo;

final class DoNotationTest extends TestCase
{
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->runtime = new FiberRuntime();

        // Register IO monad instance for do-notation resolution
        $registry = TypeclassRegistry::global();
        $ioFactory = fn() => new IOInstances();
        $registry->register(IOKind::class, Monad::class, $ioFactory);
    }

    public function testDoNotationBasic(): void
    {
        $io = IO::fix(monadDo(function () {
            $x = yield IO::pure(10);
            $y = yield IO::pure(20);
            return $x + $y;
        }));

        $this->assertSame(30, $this->runtime->unsafeRunSync($io));
    }

    public function testDoNotationWithDelay(): void
    {
        $io = IO::fix(monadDo(function () {
            $x = yield IO::delay(fn() => 5);
            $y = yield IO::delay(fn() => 7);
            return $x * $y;
        }));

        $this->assertSame(35, $this->runtime->unsafeRunSync($io));
    }

    public function testDoNotationWithErrorShortCircuits(): void
    {
        $called = false;
        $io = IO::fix(monadDo(function () use (&$called) {
            $x = yield IO::pure(10);
            yield IO::raiseError(new \RuntimeException('boom'));
            $called = true;
            return $x;
        }));

        $result = $this->runtime->unsafeRunSync($io->attempt());
        $this->assertTrue($result->isLeft());
        $this->assertFalse($called);
    }

    public function testDoNotationMultipleSteps(): void
    {
        $log = [];
        $io = IO::fix(monadDo(function () use (&$log) {
            $a = yield IO::delay(function () use (&$log) {
                $log[] = 'step1';
                return 1;
            });
            $b = yield IO::delay(function () use (&$log) {
                $log[] = 'step2';
                return 2;
            });
            $c = yield IO::delay(function () use (&$log) {
                $log[] = 'step3';
                return 3;
            });
            return $a + $b + $c;
        }));

        $this->assertSame(6, $this->runtime->unsafeRunSync($io));
        $this->assertSame(['step1', 'step2', 'step3'], $log);
    }

    public function testDoNotationWithConditional(): void
    {
        $io = IO::fix(monadDo(function () {
            $x = yield IO::pure(42);
            if ($x > 10) {
                $y = yield IO::pure('big');
            } else {
                $y = yield IO::pure('small');
            }
            return "$y: $x";
        }));

        $this->assertSame('big: 42', $this->runtime->unsafeRunSync($io));
    }
}
