# PHPurr CatsEffect Design Document

**Date:** 2026-02-16
**Status:** Approved

## Overview

PHPurr CatsEffect is a pure functional effect system for PHP 8.5, porting [Typelevel cats-effect 3](https://typelevel.org/cats-effect/) to PHP. It provides an `IO` monad for referentially transparent effect management, a Fiber-based cooperative scheduler for concurrency, concurrency primitives (Ref, Deferred, Semaphore, Queue), and safe resource management — all built on top of PHPurr Cats.

**Namespace:** `Phpurr\CatsEffect`

## Key Design Decisions

| Decision | Choice | Rationale |
|----------|--------|-----------|
| Runtime | PHP Fibers (cooperative) | Built-in since PHP 8.1, no external deps. Extensible for ReactPHP/Swoole later. |
| IO encoding | Tagged union (like Free monad) | Proven pattern in the codebase. Stack-safe via trampoline in interpreter. |
| Concurrency model | Cooperative multitasking | PHP Fibers are asymmetric coroutines. No true parallelism, but concurrent I/O. |
| Event loop | None initially | Fiber-only for v1. EventLoop interface for future ReactPHP/Swoole/Amp adapters. |
| Cancelation | Cooperative (check flag) | PHP has no preemptive fiber cancelation. IOFiber checks cancel flag at yield points. |
| Runtime extensibility | IORuntime interface | FiberRuntime is default. Adapters implement the same interface. |
| Typeclass hierarchy | cats-effect 3 faithful | MonadCancel → Sync/GenSpawn → GenConcurrent → GenTemporal → Async |

## 1. IO Type

IO is a lazy, referentially transparent description of a side-effectful computation. Like Free, it builds an AST that is interpreted by a runtime.

### Tagged Union Cases

```php
namespace Phpurr\CatsEffect;

final class IO implements Kind, BrandAware
{
    // --- Pure computations ---
    Pure(A)                          // Lift a value
    Error(Throwable)                 // Lift an error
    Delay(callable(): A)             // Lazy synchronous evaluation
    Blocking(callable(): A)          // Blocking operation (runtime may optimize)

    // --- Composition ---
    Map(IO<E>, callable(E): A)
    FlatMap(IO<E>, callable(E): IO<A>)

    // --- Error handling ---
    Attempt(IO<A>)                   // => IO<Either<Throwable, A>>
    HandleErrorWith(IO<A>, callable(Throwable): IO<A>)

    // --- Concurrency ---
    Cede()                           // Yield to scheduler (cooperative yield point)
    Start(IO<A>)                     // Spawn fiber => IO<IOFiber<A>>
    RacePair(IO<A>, IO<B>)           // Race two IOs, return winner + loser fiber
    Never()                          // Never completes (blocks forever)
    Sleep(float $seconds)            // Suspend for duration

    // --- Async ---
    Async(callable(callback): IO<Option<IO<void>>>)  // Callback-based async

    // --- Cancelation ---
    Canceled()                       // Self-cancel
    OnCancel(IO<A>, IO<void>)        // Register finalizer
    Uncancelable(callable(Poll): IO<A>)  // Mask cancelation
}
```

### Core API (static constructors + instance methods)

```php
// Constructors
IO::pure(42)
IO::delay(fn() => readFile('data.txt'))
IO::raiseError(new RuntimeException('boom'))
IO::async(fn($cb) => /* register callback, return optional finalizer */)
IO::sleep(1.5)
IO::cede()
IO::never()
IO::canceled()

// Instance methods
$io->map(fn($x) => $x * 2)
$io->flatMap(fn($x) => IO::pure($x + 1))
$io->attempt()                  // IO<Either<Throwable, A>>
$io->handleErrorWith(fn($e) => IO::pure(fallback))
$io->start()                   // IO<IOFiber<A>>
$io->onCancel(finalizer)
$io->uncancelable(fn($poll) => ...)
$io->guarantee(finalizer)
$io->bracket(use, release)
$io->timeout(2.0)
$io->race($other)
$io->both($other)              // Run concurrently, return both results
$io->background()              // Run as background fiber in Resource

// Execution (unsafe — breaks referential transparency)
$io->unsafeRunSync($runtime)   // Block until result
$io->unsafeRunAsync($runtime, $callback)
$io->unsafeRunFiber($runtime)  // Get IOFiber handle
```

## 2. Typeclass Hierarchy

Following cats-effect 3 exactly:

```
MonadCancel<F, E>   (extends MonadError<F, E> from cats-core)
├── Sync<F>         (delay, blocking — synchronous effects)
│
└── GenSpawn<F, E>  (start, racePair, cede, never — fiber spawning)
    └── GenConcurrent<F, E>  (ref, deferred — concurrent state)
        └── GenTemporal<F, E>  (sleep, timeouts — time-aware)
            └── Async<F>  (async callbacks + everything above)
```

### MonadCancel

Extends `MonadError` from cats-core. Adds cancelation awareness:

```php
interface MonadCancel extends MonadError
{
    public function canceled(): Kind;
    public function onCancel(Kind $fa, Kind $fin): Kind;
    public function uncancelable(callable $body): Kind;
    public function forceR(Kind $fa, Kind $fb): Kind;
    public function guaranteeCase(Kind $fa, callable $fin): Kind;
    public function bracket(Kind $acquire, callable $use, callable $release): Kind;
}
```

### Sync

Synchronous effect suspension:

```php
interface Sync extends MonadCancel
{
    public function delay(callable $thunk): Kind;
    public function blocking(callable $thunk): Kind;
}
```

### GenSpawn

Fiber spawning and racing:

```php
interface GenSpawn extends MonadCancel
{
    public function start(Kind $fa): Kind;
    public function racePair(Kind $fa, Kind $fb): Kind;
    public function never(): Kind;
    public function cede(): Kind;
    public function background(Kind $fa): Kind; // => Resource<F, F<Outcome>>
}
```

### GenConcurrent

Concurrent state primitives:

```php
interface GenConcurrent extends GenSpawn
{
    public function ref(mixed $a): Kind;
    public function deferred(): Kind;
}
```

### GenTemporal

Time-aware operations:

```php
interface GenTemporal extends GenConcurrent
{
    public function sleep(float $seconds): Kind;
    public function timeoutTo(Kind $fa, float $seconds, Kind $fallback): Kind;
}
```

### Async

Full async capability:

```php
interface Async extends Sync, GenTemporal
{
    public function async(callable $cb): Kind;
    public function evalOn(Kind $fa, mixed $executionContext): Kind;
}
```

## 3. Fiber Runtime

### IOFiber

Wraps a PHP Fiber executing an IO program. Supports cancelation and joining:

```php
final class IOFiber
{
    public function cancel(): IO;              // IO<void>
    public function join(): IO;                // IO<Outcome<IO, Throwable, A>>
    public function joinWithNever(): IO;       // Join, but if canceled => never
    public function joinAndEmbedNever(): IO;   // Join and unwrap
}
```

### Outcome

Three-way result of a fiber:

```php
abstract class Outcome { ... }
final class Succeeded extends Outcome { /* wraps IO<A> */ }
final class Errored extends Outcome { /* wraps Throwable */ }
final class Canceled extends Outcome { /* unit */ }
```

### IORuntime Interface

```php
interface IORuntime
{
    /**
     * Run IO synchronously, blocking until completion.
     * @template A
     * @param IO<A> $io
     * @return A
     * @throws Throwable
     */
    public function unsafeRunSync(IO $io): mixed;

    /**
     * Run IO asynchronously with a callback.
     * @template A
     * @param IO<A> $io
     * @param callable(Either<Throwable, A>): void $cb
     */
    public function unsafeRunAsync(IO $io, callable $cb): void;

    /**
     * Run IO and return the fiber handle.
     * @template A
     * @param IO<A> $io
     * @return IOFiber<A>
     */
    public function unsafeRunFiber(IO $io): IOFiber;

    /**
     * Gracefully shut down the runtime.
     */
    public function shutdown(): void;
}
```

### FiberRuntime (Default Implementation)

Uses PHP Fibers with a cooperative round-robin scheduler:

```php
final class FiberRuntime implements IORuntime
{
    private FiberScheduler $scheduler;

    public function __construct(?FiberScheduler $scheduler = null) { ... }
}
```

### FiberScheduler

Cooperative task scheduler managing PHP Fibers:

```php
final class FiberScheduler
{
    /** @var SplQueue<IOFiber> Ready queue */
    private SplQueue $ready;

    /** @var array<string, IOFiber> Sleeping fibers (keyed by wake time) */
    private array $sleeping;

    /** @var array<string, IOFiber> Fibers waiting on Deferred/Join */
    private array $waiting;

    public function enqueue(IOFiber $fiber): void;
    public function tick(): bool;          // Execute one fiber step
    public function run(): void;           // Run until all fibers complete
    public function sleepUntil(IOFiber $fiber, float $wakeTime): void;
    public function parkFiber(IOFiber $fiber, string $key): void;
    public function unparkFiber(string $key): void;
}
```

**Interpretation loop** (inside IOFiber, driven by the scheduler):

The IOFiber interprets the IO AST step-by-step, using a trampoline loop with continuation stack. At each step:
1. Evaluate the current IO node
2. For `Cede`: `Fiber::suspend()` to yield back to scheduler
3. For `Start`: create new IOFiber, enqueue it, return handle
4. For `Sleep`: park the fiber, register wake time
5. For `Async`: park the fiber, provide callback to user
6. For `FlatMap`: push continuation, recurse into source
7. Check cancelation flag between steps

## 4. Concurrency Primitives

### Ref (Atomic Mutable Reference)

Thread-safe in PHP's single-threaded model. Uses internal state:

```php
final class Ref
{
    public static function of(mixed $initial): IO;  // IO<Ref<A>>

    public function get(): IO;                       // IO<A>
    public function set(mixed $a): IO;               // IO<void>
    public function update(callable $f): IO;         // IO<void>
    public function modify(callable $f): IO;         // f: A => [A, B], IO<B>
    public function getAndSet(mixed $a): IO;         // IO<A> (old value)
    public function getAndUpdate(callable $f): IO;   // IO<A> (old value)
    public function updateAndGet(callable $f): IO;   // IO<A> (new value)
}
```

### Deferred (Single-Assignment Promise)

```php
final class Deferred
{
    public static function apply(): IO;              // IO<Deferred<A>>

    public function get(): IO;                       // IO<A> (blocks until completed)
    public function complete(mixed $a): IO;          // IO<bool>
    public function tryGet(): IO;                    // IO<Option<A>>
}
```

Implementation: When `get()` is called on an incomplete Deferred, the fiber is parked. When `complete()` is called, all waiting fibers are unparked.

### Semaphore

```php
final class Semaphore
{
    public static function apply(int $permits): IO;  // IO<Semaphore>

    public function acquire(): IO;                   // IO<void>
    public function release(): IO;                   // IO<void>
    public function withPermit(IO $io): IO;          // IO<A> (acquire, run, release)
    public function available(): IO;                 // IO<int>
    public function count(): IO;                     // IO<int> (can be negative = waiters)
}
```

### Queue (Bounded/Unbounded Concurrent Queue)

```php
final class Queue
{
    public static function unbounded(): IO;          // IO<Queue<A>>
    public static function bounded(int $capacity): IO;

    public function offer(mixed $a): IO;             // IO<void> (blocks if full)
    public function take(): IO;                      // IO<A> (blocks if empty)
    public function tryOffer(mixed $a): IO;          // IO<bool>
    public function tryTake(): IO;                   // IO<Option<A>>
    public function size(): IO;                      // IO<int>
}
```

### CountDownLatch

```php
final class CountDownLatch
{
    public static function apply(int $count): IO;    // IO<CountDownLatch>

    public function release(): IO;                   // IO<void> (decrement count)
    public function await(): IO;                     // IO<void> (block until count = 0)
}
```

### CyclicBarrier

```php
final class CyclicBarrier
{
    public static function apply(int $parties): IO;  // IO<CyclicBarrier>

    public function await(): IO;                     // IO<void> (block until N fibers arrive)
}
```

### Supervisor (Structured Concurrency)

```php
final class Supervisor
{
    /**
     * Create a supervisor scope. All fibers spawned within are canceled
     * when the scope exits.
     */
    public static function apply(callable $use): IO; // IO<A>

    public function supervise(IO $io): IO;           // IO<IOFiber<A>>
}
```

## 5. Resource

Safe resource management with guaranteed cleanup:

```php
final class Resource implements Kind, BrandAware
{
    /**
     * Create a resource from acquire/release.
     * Release is guaranteed to run even on error or cancelation.
     */
    public static function make(IO $acquire, callable $release): self;

    /**
     * Create from an IO (no release needed).
     */
    public static function eval(IO $io): self;

    /**
     * Create a pure resource.
     */
    public static function pure(mixed $a): self;

    // Composition
    public function map(callable $f): self;
    public function flatMap(callable $f): self;

    // Execution
    public function use(callable $f): IO;            // IO<B> (acquire, use, release)

    // Advanced
    public function onFinalize(IO $finalizer): self;
    public function allocated(): IO;                 // IO<[A, IO<void>]>
    public function surround(IO $io): IO;            // Acquire, run IO, release
}
```

## 6. Project Structure

```
src/Phpurr/CatsEffect/
├── IO.php                         # Core IO type (tagged union)
├── IOKind.php                     # Brand
├── IOFiber.php                    # Fiber handle (cancel, join)
├── IOFiberImpl.php                # Internal: IO interpreter on a Fiber
├── Outcome.php                    # Abstract: Succeeded | Errored | Canceled
├── Succeeded.php
├── Errored.php
├── Canceled.php
├── Poll.php                       # Unmask cancelation within uncancelable
├── Resource.php                   # Safe resource management
├── ResourceKind.php               # Brand
├── Core/                          # Typeclass interfaces
│   ├── MonadCancel.php
│   ├── Sync.php
│   ├── GenSpawn.php
│   ├── GenConcurrent.php
│   ├── GenTemporal.php
│   └── Async.php
├── Std/                           # Standard concurrency primitives
│   ├── Ref.php
│   ├── Deferred.php
│   ├── Semaphore.php
│   ├── Queue.php
│   ├── CountDownLatch.php
│   ├── CyclicBarrier.php
│   └── Supervisor.php
├── Runtime/
│   ├── IORuntime.php              # Interface
│   ├── FiberRuntime.php           # Default Fiber-based implementation
│   ├── FiberScheduler.php         # Cooperative round-robin scheduler
│   └── EventLoop.php              # Interface for future ReactPHP/Swoole adapters
├── Instances/
│   ├── IOInstances.php            # Monad, MonadError, Sync, Async, etc.
│   └── ResourceInstances.php      # Monad for Resource
└── Syntax/
    └── IOSyntax.php               # Pipe-operator free functions
```

## 7. Integration with PHPurr Cats

CatsEffect builds on existing cats-core infrastructure:

- **MonadError**: IO implements Monad and MonadError from `Phpurr\Cats\Core`
- **Either**: Used for `attempt()` results
- **Option**: Used for `tryGet()`, `tryTake()` results
- **FunctionK**: Used for natural transformations between effect types
- **Resource**: Implements Monad from cats-core
- **Pipe syntax**: All IO operations support `|>` via free functions
- **Do-notation**: Generator-based `monadDo` works with IO

## 8. Cancelation Model

PHP Fibers have no preemptive cancelation. CatsEffect uses cooperative cancelation:

1. Each `IOFiber` has a `canceled: bool` flag
2. The flag is checked at **yield points**: `flatMap` boundaries, `cede()`, `sleep()`, `start()`
3. `uncancelable` masks the flag (suppresses cancelation checking)
4. `Poll` re-enables cancelation checking within an uncancelable block
5. `onCancel` registers a finalizer that runs when cancelation is detected
6. Finalizers are themselves uncancelable (to ensure cleanup completes)

```php
// Example: safe resource acquisition
IO::uncancelable(fn(Poll $poll) =>
    $acquire->flatMap(fn($resource) =>
        $poll->apply($use($resource))    // Cancelable during use
            ->guarantee($release($resource))  // Release always runs
    )
);
```

## 9. Implementation Phases

### Phase 1: Core IO Type
- IO tagged union (Pure, Error, Delay, Map, FlatMap, Attempt, HandleErrorWith)
- Trampoline interpreter (no fibers yet, just stack-safe sync execution)
- IOKind, IOInstances (Monad, MonadError)
- Basic tests

### Phase 2: Fiber Runtime
- FiberScheduler (cooperative round-robin)
- FiberRuntime implementing IORuntime
- IOFiber (cancel, join)
- Start, Cede, Never IO cases
- Outcome (Succeeded, Errored, Canceled)

### Phase 3: Cancelation
- Canceled, OnCancel, Uncancelable IO cases
- Poll for unmasking
- MonadCancel typeclass + IOInstances
- Finalizer execution guarantees

### Phase 4: Sync & Temporal
- Blocking IO case
- Sleep IO case
- Sync typeclass
- GenTemporal typeclass

### Phase 5: Concurrency Primitives
- Ref (atomic reference)
- Deferred (single-assignment promise)
- GenConcurrent typeclass

### Phase 6: Resource
- Resource type with bracket semantics
- ResourceKind, ResourceInstances (Monad)
- onFinalize, allocated, surround

### Phase 7: Async
- Async IO case (callback registration)
- EventLoop interface (for future adapters)
- Async typeclass
- RacePair IO case

### Phase 8: Advanced Primitives
- Semaphore
- Queue (bounded + unbounded)
- CountDownLatch
- CyclicBarrier
- Supervisor (structured concurrency)

### Phase 9: Syntax & Integration
- IOSyntax (pipe operator free functions)
- Do-notation integration
- Bootstrap registration
- Comprehensive law tests

## References

- [Typelevel cats-effect 3](https://typelevel.org/cats-effect/)
- [cats-effect IO source](https://github.com/typelevel/cats-effect/blob/series/3.x/core/shared/src/main/scala/cats/effect/IO.scala)
- [PHP Fibers RFC](https://wiki.php.net/rfc/fibers)
- [PHP Fiber API](https://www.php.net/manual/en/language.fibers.php)
