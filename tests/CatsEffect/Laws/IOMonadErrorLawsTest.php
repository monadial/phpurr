<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests\Laws;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Instances\IOInstances;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

/**
 * MonadError laws and cancelation safety laws for IO.
 */
final class IOMonadErrorLawsTest extends TestCase
{
    private IOInstances $inst;
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->inst = new IOInstances();
        $this->runtime = new FiberRuntime();
    }

    private function eval(IO $io): mixed
    {
        return $this->runtime->unsafeRunSync($io);
    }

    // --- MonadError laws ---

    public function testLeftZero(): void
    {
        // flatMap(raiseError(e), f) == raiseError(e)
        $e = new \RuntimeException('err');
        $f = fn($x) => IO::pure($x * 2);
        $io = IO::fix($this->inst->flatMap($this->inst->raiseError($e), $f));
        $result = $this->eval($io->attempt());
        $this->assertTrue($result->isLeft());
        $this->assertSame('err', $result->match(fn($ex) => $ex->getMessage(), fn($v) => null));
    }

    public function testHandleErrorWithRecovery(): void
    {
        // handleErrorWith(raiseError(e), f) == f(e)
        $e = new \RuntimeException('boom');
        $f = fn(\Throwable $ex) => IO::pure('recovered: ' . $ex->getMessage());
        $lhs = $this->eval(IO::fix($this->inst->handleErrorWith($this->inst->raiseError($e), $f)));
        $rhs = $this->eval(IO::fix($f($e)));
        $this->assertSame($lhs, $rhs);
    }

    public function testHandleErrorWithNoOpOnSuccess(): void
    {
        // handleErrorWith(pure(a), f) == pure(a)
        $fa = IO::pure(42);
        $f = fn(\Throwable $ex) => IO::pure(0);
        $result = $this->eval(IO::fix($this->inst->handleErrorWith($fa, $f)));
        $this->assertSame(42, $result);
    }

    public function testAttemptConsistency(): void
    {
        // attempt(pure(a)) == pure(Right(a))
        $fa = IO::pure(42);
        $result = $this->eval(IO::fix($this->inst->attempt($fa)));
        $this->assertTrue($result->isRight());
        $this->assertSame(42, $result->match(fn($e) => null, fn($v) => $v));
    }

    public function testAttemptErrorConsistency(): void
    {
        // attempt(raiseError(e)) == pure(Left(e))
        $e = new \RuntimeException('fail');
        $result = $this->eval(IO::fix($this->inst->attempt($this->inst->raiseError($e))));
        $this->assertTrue($result->isLeft());
        $this->assertSame('fail', $result->match(fn($ex) => $ex->getMessage(), fn($v) => null));
    }

    public function testRaiseErrorThenAttemptThenFlatMap(): void
    {
        // Can recover from error via attempt + flatMap
        $io = IO::raiseError(new \RuntimeException('x'))
            ->attempt()
            ->flatMap(fn($either) => IO::pure($either->match(
                fn($e) => 'err: ' . $e->getMessage(),
                fn($v) => 'ok: ' . $v,
            )));
        $this->assertSame('err: x', $this->eval($io));
    }

    public function testEnsurePassesPredicateIsIdentity(): void
    {
        // ensure(pure(a), e, p) where p(a) is true == pure(a)
        $fa = IO::pure(42);
        $result = $this->eval(IO::fix($this->inst->ensure($fa, new \RuntimeException('nope'), fn($x) => $x > 0)));
        $this->assertSame(42, $result);
    }

    public function testEnsureFailsPredicateRaisesError(): void
    {
        // ensure(pure(a), e, p) where p(a) is false == raiseError(e)
        $fa = IO::pure(-1);
        $io = IO::fix($this->inst->ensure($fa, new \RuntimeException('neg'), fn($x) => $x > 0));
        $result = $this->eval($io->attempt());
        $this->assertTrue($result->isLeft());
    }

    // --- Cancelation safety ---

    public function testGuaranteeRunsFinalizerOnSuccess(): void
    {
        $finalized = false;
        $io = IO::pure(42)->guarantee(IO::delay(function () use (&$finalized) {
            $finalized = true;
        }));
        $this->assertSame(42, $this->eval($io));
        $this->assertTrue($finalized);
    }

    public function testGuaranteeRunsFinalizerOnError(): void
    {
        $finalized = false;
        $io = IO::raiseError(new \RuntimeException('fail'))
            ->guarantee(IO::delay(function () use (&$finalized) {
                $finalized = true;
            }))
            ->attempt();
        $result = $this->eval($io);
        $this->assertTrue($result->isLeft());
        $this->assertTrue($finalized);
    }

    public function testGuaranteeRunsFinalizerOnCancel(): void
    {
        $finalized = false;
        $io = IO::canceled()
            ->guarantee(IO::delay(function () use (&$finalized) {
                $finalized = true;
            }));
        $fiber = $this->runtime->unsafeRunFiber($io);
        $this->runtime->getScheduler()->run();
        $this->assertTrue($finalized);
    }

    public function testBracketReleasesOnSuccess(): void
    {
        $log = [];
        $io = IO::uncancelable(function ($poll) use (&$log) {
            return IO::delay(function () use (&$log) {
                $log[] = 'acquire';
                return 'resource';
            })->flatMap(function ($res) use (&$log) {
                return IO::delay(function () use ($res, &$log) {
                    $log[] = "use:$res";
                    return 42;
                })->guarantee(IO::delay(function () use (&$log) {
                    $log[] = 'release';
                }));
            });
        });
        $this->assertSame(42, $this->eval($io));
        $this->assertSame(['acquire', 'use:resource', 'release'], $log);
    }

    public function testBracketReleasesOnError(): void
    {
        $log = [];
        $io = IO::uncancelable(function ($poll) use (&$log) {
            return IO::delay(function () use (&$log) {
                $log[] = 'acquire';
                return 'resource';
            })->flatMap(function ($res) use (&$log) {
                return IO::raiseError(new \RuntimeException('use-error'))
                    ->guarantee(IO::delay(function () use (&$log) {
                        $log[] = 'release';
                    }));
            });
        })->attempt();
        $result = $this->eval($io);
        $this->assertTrue($result->isLeft());
        $this->assertSame(['acquire', 'release'], $log);
    }

    public function testNestedGuaranteeRunsBothFinalizers(): void
    {
        $log = [];
        $io = IO::pure(42)
            ->guarantee(IO::delay(function () use (&$log) { $log[] = 'inner'; }))
            ->guarantee(IO::delay(function () use (&$log) { $log[] = 'outer'; }));
        $this->assertSame(42, $this->eval($io));
        $this->assertSame(['inner', 'outer'], $log);
    }
}
