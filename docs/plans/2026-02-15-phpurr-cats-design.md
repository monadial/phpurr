# PHPurr Cats Design Document

**Date:** 2026-02-15
**Status:** Approved

## Overview

PHPurr is a typesafe functional programming library for PHP 8.5, porting [Typelevel Cats](https://typelevel.org/cats/) to PHP. It provides monads, functors, applicatives, higher-kinded types, typeclasses, monad transformers, and a rich DSL — all backed by PHPStan type validation at maximum strictness.

This document covers **cats-core** only. Cats-effect (IO monad backed by Fibers/Swoole) will be designed separately.

## Key Design Decisions

| Decision | Choice | Rationale |
|----------|--------|-----------|
| PHP version | 8.5+ | Pipe operator (`\|>`), latest type system features |
| HKT encoding | Lightweight brands (Kind<F, A>) | Proven pattern (lamphpda, arrow-kt). PHPStan enforces safety. |
| Typeclass resolution | Implicit registry (WeakMap) | Closest to Scala implicits. Auto-resolution via `#[Derives]` attributes. |
| Extension methods | Pipe operator + free functions | PHPStan-friendly. No magic. `$x \|> map(fn($a) => $a + 1)` |
| Namespace structure | `Phpurr\Cats\*` | Mirrors Cats: Kernel, Core, Data, Syntax |
| Sum types | Sealed class hierarchies | Abstract base + final subclasses. Exhaustive `match()`. |
| Derivation | Structural via reflection + attributes | `#[Derives(Eq, Show)]` auto-generates instances from class properties. |
| Caching | WeakMap for TC instances + memoization | O(1) after first resolution. GC-friendly. |
| Testing | PHPUnit + Behat + PHPStan max + Slevomat CS | Comprehensive: unit, law, BDD, static analysis, code style. |
| Architecture | Cats-Faithful (Approach A) | True Cats port. Standalone typeclass instances. Global registry. Free functions. |

## 1. HKT Encoding & Kind System

### Kind Interfaces

```php
/**
 * Marker interface for higher-kinded types.
 * Kind<F, A> represents the application of type constructor F to type A.
 * In Haskell: F A. In Scala: F[A].
 *
 * @template F   The brand (type constructor marker)
 * @template A   The type parameter
 */
interface Kind {}

/**
 * For type constructors with two parameters (Either, Tuple2, Ior).
 * Kind2<F, A, B> ~ F[A, B]
 *
 * @template F
 * @template A
 * @template B
 * @extends Kind<Kind<F, A>, B>
 */
interface Kind2 extends Kind {}
```

### Brand Classes

Empty marker classes representing type constructors at the type level:

```php
final class OptionKind {}     // Brand for Option<_>
final class EitherKind {}     // Brand for Either<_, _>
final class ListKind {}       // Brand for LinkedList<_>
```

### Safe Downcasting via fix()

Each data type provides a static `fix()` method for safe downcasting from `Kind<F, A>`:

```php
/**
 * @template A
 * @implements Kind<OptionKind, A>
 */
abstract class Option implements Kind
{
    /**
     * @template B
     * @param Kind<OptionKind, B> $kind
     * @return Option<B>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }
}
```

## 2. Typeclass Hierarchy

### Kernel Typeclasses (value-level, kind `*`)

```php
/** @template A */
interface Eq {
    /** @param A $x  @param A $y */
    public function eqv(mixed $x, mixed $y): bool;
    /** @param A $x  @param A $y */
    public function neqv(mixed $x, mixed $y): bool;
}

/** @template A */
interface Show {
    /** @param A $a  @return string */
    public function show(mixed $a): string;
}

/** @template A  @extends Eq<A> */
interface Order extends Eq {
    /** @param A $x  @param A $y  @return int */
    public function compare(mixed $x, mixed $y): int;
}

/** @template A */
interface Semigroup {
    /** @param A $x  @param A $y  @return A */
    public function combine(mixed $x, mixed $y): mixed;
}

/** @template A  @extends Semigroup<A> */
interface Monoid extends Semigroup {
    /** @return A */
    public function empty(): mixed;
}
```

### Functor Hierarchy (kind `* -> *`)

```
Invariant
├── Functor (covariant)
│   ├── Apply
│   │   ├── FlatMap
│   │   │   └── Monad (+ Applicative)
│   │   └── Applicative (+ Apply)
│   │       ├── Alternative (+ MonoidK)
│   │       └── ApplicativeError
│   │             └── MonadError (+ Monad)
│   ├── Traverse (+ Foldable)
│   └── CoflatMap
│       ├── Comonad
│       └── Bimonad (+ Monad)
└── Contravariant
```

```php
/** @template F */
interface Invariant {
    /** @template A  @template B */
    public function imap(Kind $fa, callable $f, callable $g): Kind;
}

/** @template F  @extends Invariant<F> */
interface Functor extends Invariant {
    /** @template A  @template B */
    public function map(Kind $fa, callable $f): Kind;
}

/** @template F  @extends Functor<F> */
interface Apply extends Functor {
    /** @template A  @template B */
    public function ap(Kind $ff, Kind $fa): Kind;
    /** @template A  @template B  @template C */
    public function map2(Kind $fa, Kind $fb, callable $f): Kind;
}

/** @template F  @extends Apply<F> */
interface Applicative extends Apply {
    /** @template A */
    public function pure(mixed $a): Kind;
}

/** @template F  @extends Apply<F> */
interface FlatMap extends Apply {
    /** @template A  @template B */
    public function flatMap(Kind $fa, callable $f): Kind;
    /** @template A */
    public function flatten(Kind $ffa): Kind;
    /** @template A  @template B */
    public function tailRecM(mixed $init, callable $f): Kind;
}

/** @template F  @extends FlatMap<F>  @extends Applicative<F> */
interface Monad extends FlatMap, Applicative {}

/** @template F  @extends Applicative<F> */
interface ApplicativeError extends Applicative {
    /** @template A */
    public function raiseError(mixed $e): Kind;
    /** @template A */
    public function handleErrorWith(Kind $fa, callable $f): Kind;
}

/** @template F  @extends Monad<F>  @extends ApplicativeError<F> */
interface MonadError extends Monad, ApplicativeError {}
```

### Kind-Level Algebras

```php
/** @template F */
interface SemigroupK {
    /** @template A */
    public function combineK(Kind $x, Kind $y): Kind;
}

/** @template F  @extends SemigroupK<F> */
interface MonoidK extends SemigroupK {
    /** @template A */
    public function emptyK(): Kind;
}

/** @template F  @extends Applicative<F>  @extends MonoidK<F> */
interface Alternative extends Applicative, MonoidK {}
```

### Folding & Traversal

```php
/** @template F */
interface Foldable {
    /** @template A  @template B */
    public function foldLeft(Kind $fa, mixed $b, callable $f): mixed;
    /** @template A  @template B */
    public function foldRight(Kind $fa, Eval $lb, callable $f): Eval;
}

/** @template F */
interface Reducible extends Foldable {
    /** @template A  @template B */
    public function reduceLeftTo(Kind $fa, callable $f, callable $g): mixed;
}

/** @template F  @extends Functor<F>  @extends Foldable<F> */
interface Traverse extends Functor, Foldable {
    /** @template G  @template A  @template B */
    public function traverse(Applicative $applicative, Kind $fa, callable $f): Kind;
}

/** @template F  @extends Traverse<F>  @extends Reducible<F> */
interface NonEmptyTraverse extends Traverse, Reducible {
    /** @template G  @template A  @template B */
    public function nonEmptyTraverse(Apply $apply, Kind $fa, callable $f): Kind;
}
```

### Bifunctor & Variance

```php
/** @template F */
interface Bifunctor {
    /** @template A  @template B  @template C  @template D */
    public function bimap(Kind $fab, callable $f, callable $g): Kind;
}

/** @template F  @extends Invariant<F> */
interface Contravariant extends Invariant {
    /** @template A  @template B */
    public function contramap(Kind $fa, callable $f): Kind;
}

/** @template F */
interface Bifoldable {
    public function bifoldLeft(Kind $fab, mixed $c, callable $f, callable $g): mixed;
}
```

### Comonads

```php
/** @template F  @extends Functor<F> */
interface CoflatMap extends Functor {
    /** @template A  @template B */
    public function coflatMap(Kind $fa, callable $f): Kind;
}

/** @template F  @extends CoflatMap<F> */
interface Comonad extends CoflatMap {
    /** @template A */
    public function extract(Kind $fa): mixed;
}

/** @template F  @extends Monad<F>  @extends Comonad<F> */
interface Bimonad extends Monad, Comonad {}
```

### Parallel

```php
/** @template M  @template F */
interface NonEmptyParallel {
    /** @template A  @param Kind<M, A> $ma  @return Kind<F, A> */
    public function parallel(Kind $ma): Kind;
    /** @template A  @param Kind<F, A> $fa  @return Kind<M, A> */
    public function sequential(Kind $fa): Kind;
}

/** @template M  @template F  @extends NonEmptyParallel<M, F> */
interface Parallel extends NonEmptyParallel {}
```

### Arrow Hierarchy

```php
/** @template F */
interface Category {
    /** @template A */
    public function id(): Kind;
    /** @template A  @template B  @template C */
    public function compose(Kind $f, Kind $g): Kind;
}

/** @template F  @extends Category<F> */
interface Arrow extends Category {
    /** @template A  @template B */
    public function lift(callable $f): Kind;
    /** @template A  @template B  @template C */
    public function first(Kind $fa): Kind;
}

/** @template F  @extends Arrow<F> */
interface ArrowChoice extends Arrow {
    public function choose(Kind $f, Kind $g): Kind;
}
```

## 3. Data Types

### Core Data Types

| Type | Structure | Key Typeclasses |
|------|-----------|-----------------|
| `Option<A>` | `Some<A> \| None` | Monad, Alternative, Traverse, Eq, Show, MonadError |
| `Either<E, A>` | `Left<E> \| Right<A>` | Monad, Traverse, Bifunctor, Eq, Show, MonadError |
| `Validated<E, A>` | `Valid<A> \| Invalid<E>` | Applicative (NOT Monad), Traverse, Bifunctor, Eq, Show |
| `Ior<A, B>` | `IorLeft<A> \| IorRight<B> \| IorBoth<A, B>` | Monad, Traverse, Bifunctor, Eq, Show |
| `Id<A>` | Wrapper over `A` | Monad, Comonad, Traverse, Eq, Show |
| `Eval<A>` | `Now<A> \| Later<A> \| Always<A> \| Defer<A>` | Monad (stack-safe via trampolining) |
| `NonEmptyList<A>` | Head `A` + tail `list<A>` | Monad, Comonad, NonEmptyTraverse, Reducible, SemigroupK |
| `Chain<A>` | O(1) append/prepend sequence | Monad, Alternative, Traverse, Eq, Show |
| `NonEmptyChain<A>` | Non-empty Chain | Monad, Comonad, NonEmptyTraverse, Reducible, SemigroupK |

### Function Types

| Type | Structure | Key Typeclasses |
|------|-----------|-----------------|
| `Kleisli<F, A, B>` | `A => Kind<F, B>` | Monad, Arrow |
| `Reader<R, A>` | Alias for `Kleisli<Id, R, A>` | Monad |
| `Writer<W, A>` | Alias for `WriterT<Id, W, A>` | Monad |
| `State<S, A>` | Alias for `StateT<Id, S, A>` | Monad |

### Monad Transformers

| Type | Wraps | Purpose |
|------|-------|---------|
| `EitherT<F, E, A>` | `Kind<F, Either<E, A>>` | Error handling in any monad |
| `OptionT<F, A>` | `Kind<F, Option<A>>` | Optionality in any monad |
| `StateT<F, S, A>` | `S => Kind<F, (S, A)>` | State threading in any monad |
| `WriterT<F, W, A>` | `Kind<F, (W, A)>` | Logging/accumulation in any monad |
| `IorT<F, A, B>` | `Kind<F, Ior<A, B>>` | Inclusive-or in any monad |
| `ContT<F, R, A>` | `(A => Kind<F, R>) => Kind<F, R>` | Continuations in any monad |

### Utility Types

| Type | Purpose |
|------|---------|
| `Const_<C, A>` | Phantom `A`, holds only `C`. For Traverse/Foldable derivation. |
| `Nested<F, G, A>` | `Kind<F, Kind<G, A>>`. Composed typeclass instances. |
| `FunctionK<F, G>` | Natural transformation `F ~> G` |
| `Free<S, A>` | Free monad over functor `S` |
| `FreeApplicative<F, A>` | Free applicative over `F` |
| `Tuple2<A, B>` | Product type |

### Sum Type Encoding

All sum types use sealed class hierarchies:

```php
/**
 * @template A
 * @implements Kind<OptionKind, A>
 */
abstract class Option implements Kind
{
    /** @param A $value  @return Option<A> */
    public static function some(mixed $value): self { return new Some($value); }

    /** @return Option<never> */
    public static function none(): self { return None::instance(); }

    /**
     * Exhaustive pattern match.
     * @template B
     * @param callable(A): B $some
     * @param callable(): B $none
     * @return B
     */
    abstract public function match(callable $some, callable $none): mixed;

    /** @param Kind<OptionKind, B> $kind  @return Option<B> */
    public static function fix(Kind $kind): self { ... }
}

/** @template A  @extends Option<A> */
final class Some extends Option { ... }

/** @extends Option<never> */
final class None extends Option { ... }
```

## 4. Implicit Registry, Derivation & Caching

### TypeclassRegistry

Singleton backed by `WeakMap` for typeclass instance resolution:

```php
final class TypeclassRegistry
{
    /** @var WeakMap<object, array<string, object>> */
    private WeakMap $instanceCache;

    /** @var array<string, array<string, callable>> brand => [typeclass => factory] */
    private array $registrations = [];

    /**
     * Register a typeclass instance for a brand.
     */
    public function register(string $brand, string $typeclass, callable $factory): void;

    /**
     * Resolve a typeclass instance. O(1) after first resolution.
     *
     * @template TC
     * @param class-string<TC> $typeclass
     * @return TC
     * @throws TypeclassNotFound
     */
    public function resolve(string $brand, string $typeclass): object;

    /** Get the global singleton. */
    public static function global(): self;
}
```

### Attribute-Based Derivation

```php
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final class Derives
{
    /** @param class-string ...$typeclasses */
    public function __construct(public string ...$typeclasses) {}
}

// Usage:
#[Derives(Eq::class, Show::class, Semigroup::class)]
final class Money
{
    public function __construct(
        public readonly int $amount,
        public readonly string $currency,
    ) {}
}
```

**Structural derivation process:**

1. `TypeclassRegistry::resolve()` called for class with `#[Derives]`
2. Reflection inspects the attribute and class properties
3. For `Eq`: generates equality by comparing all properties using their own `Eq` instances (recursive)
4. For `Show`: generates `Money(amount=100, currency="USD")`
5. For `Semigroup`: combines property-wise using each property's `Semigroup` instance
6. Result cached in WeakMap — derivation happens only once

### Memoization

```php
/**
 * Memoize a pure function using WeakMap for object keys.
 *
 * @template A  @template B
 * @param callable(A): B $f
 * @return callable(A): B
 */
function memoize(callable $f): callable;
```

## 5. DSL, Syntax & Composition

### Free Functions + Pipe Operator

Every typeclass operation has a curried free function:

```php
/**
 * @template F  @template A  @template B
 * @param callable(A): B $f
 * @return callable(Kind<F, A>): Kind<F, B>
 */
function map(callable $f): callable;

/**
 * @template F  @template A  @template B
 * @param callable(A): Kind<F, B> $f
 * @return callable(Kind<F, A>): Kind<F, B>
 */
function flatMap(callable $f): callable;

// Usage with PHP 8.5 pipe operator:
$result = Option::some(5)
    |> map(fn(int $x) => $x * 2)
    |> flatMap(fn(int $x) => $x > 5 ? Option::some($x) : Option::none())
    |> getOrElse(0);
```

### Generator-Based Do-Notation

```php
/**
 * @template F  @template A
 * @param callable(): Generator<int, Kind<F, mixed>, mixed, A> $body
 * @return Kind<F, A>
 */
function monadDo(callable $body): Kind;

// Usage:
$result = monadDo(function () {
    $user  = yield findUser(42);           // Option<User>
    $email = yield getEmail($user);        // Option<Email>
    $valid = yield validateEmail($email);  // Option<ValidEmail>
    return new UserWithEmail($user, $valid);
});
// $result is Option<UserWithEmail>
```

### Applicative Builder (mapN)

```php
// Validates independently, accumulates ALL errors:
$user = mapN(
    validateName($input['name']),     // Validated<Errors, Name>
    validateAge($input['age']),       // Validated<Errors, Age>
    fn(Name $n, Age $a) => new User($n, $a)
);
// Validated<Errors, User>
```

### Pattern Matching

```php
$result = $option->match(
    some: fn(int $x) => "Got: $x",
    none: fn() => "Nothing",
);

$value = $either->match(
    left:  fn(Error $e) => "Error: {$e->getMessage()}",
    right: fn(User $u) => "User: {$u->name}",
);
```

### Composition Helpers

```php
// Function composition
$f = compose(fn($x) => $x + 1, fn($x) => $x * 2);

// Kleisli composition
$findAndValidate = composeK(
    fn(int $id) => findUser($id),
    fn(User $u) => validateUser($u),
);

// Natural transformation
$optionToEither = FunctionK::of(fn(Option $opt) => $opt->match(
    some: fn($a) => Either::right($a),
    none: fn()   => Either::left(new NoValueError()),
));
```

## 6. Project Structure

```
phpurr/
├── composer.json
├── phpstan.neon
├── phpcs.xml
├── behat.yml
├── src/
│   └── Phpurr/
│       └── Cats/
│           ├── Kernel/              # Eq, Show, Order, Semigroup, Monoid + instances
│           ├── Core/                # Kind, Functor, Monad, etc. + Arrow/
│           ├── Data/                # Option, Either, etc. + instances/
│           ├── Transformers/        # EitherT, OptionT, StateT, etc. + instances/
│           ├── Syntax/              # Free functions for pipe operator + DoNotation
│           ├── Derive/              # #[Derives] attribute + derivation engine
│           ├── Registry/            # TypeclassRegistry + exceptions
│           └── Laws/                # Typeclass law definitions for testing
├── tests/
│   ├── Unit/                        # PHPUnit
│   ├── Laws/                        # Law verification
│   └── Behat/                       # BDD features
└── phpstan/                         # PHPStan extensions
```

## 7. Tooling

- **PHPStan**: Level max (9+) with strict rules. Custom extensions for HKT inference.
- **Slevomat Coding Standard**: Via PHP_CodeSniffer
- **PHPUnit 11+**: Unit and law tests
- **Behat 3+**: BDD acceptance tests
- **PHP 8.5**: Minimum version. Pipe operator, property hooks, all modern features.

## 8. Laws Testing Framework

Each typeclass has a corresponding Laws class with property-based tests:

```php
final class FunctorLaws
{
    /** Identity: map(fa, identity) === fa */
    public static function identity(Functor $F, Kind $fa, Eq $eq): bool;

    /** Composition: map(map(fa, f), g) === map(fa, compose(g, f)) */
    public static function composition(Functor $F, Kind $fa, callable $f, callable $g, Eq $eq): bool;
}

final class MonadLaws
{
    /** Left identity: flatMap(pure(a), f) === f(a) */
    public static function leftIdentity(Monad $M, mixed $a, callable $f, Eq $eq): bool;

    /** Right identity: flatMap(fa, pure) === fa */
    public static function rightIdentity(Monad $M, Kind $fa, Eq $eq): bool;

    /** Associativity: flatMap(flatMap(fa, f), g) === flatMap(fa, a => flatMap(f(a), g)) */
    public static function associativity(Monad $M, Kind $fa, callable $f, callable $g, Eq $eq): bool;
}
```

## References

- [Typelevel Cats](https://typelevel.org/cats/)
- [Marcosh: Higher-Kinded Types in PHP](https://marcosh.github.io/post/2020/04/15/higher-kinded-types-php-solution.html)
- [lamphpda](https://github.com/marcosh/lamphpda)
- [Lightweight Higher-Kinded Polymorphism (Yallop & White)](https://www.cl.cam.ac.uk/~jdy22/papers/lightweight-higher-kinded-polymorphism.pdf)
