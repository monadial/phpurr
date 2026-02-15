<?php

declare(strict_types=1);

namespace Phpurr\Cats\Derive\Derivers;

use Phpurr\Cats\Derive\DerivationEngine;
use Phpurr\Cats\Derive\Deriver;
use Phpurr\Cats\Derive\OptionsAwareDeriver;
use Phpurr\Cats\Kernel\Order;
use ReflectionClass;
use ReflectionProperty;
use RuntimeException;

/**
 * Derives Order instances by comparing properties in declaration order.
 *
 * Uses lexicographic comparison: the first non-zero comparison wins.
 * For nested objects whose class has #[Derives(Order::class)], the engine
 * is used to recursively resolve an Order instance.
 *
 * Supports `by:` option for single-field derivation:
 *   #[Derive(Order::class, by: 'x')]
 */
final class OrderDeriver implements OptionsAwareDeriver
{
    use ReadsProperties;

    public function typeclassInterface(): string
    {
        return Order::class;
    }

    public function derive(ReflectionClass $class, DerivationEngine $engine): object
    {
        $properties = $this->getReadonlyProperties($class);

        return $this->buildOrderInstance($properties, $engine);
    }

    public function deriveWithOptions(
        ReflectionClass $class,
        DerivationEngine $engine,
        ?string $by = null,
        array $options = [],
    ): object {
        if ($by !== null) {
            $prop = $this->findProperty($class, $by);

            return $this->buildOrderInstance([$prop], $engine);
        }

        return $this->derive($class, $engine);
    }

    /**
     * @param ReflectionClass<object> $class
     */
    private function findProperty(ReflectionClass $class, string $name): ReflectionProperty
    {
        if (!$class->hasProperty($name)) {
            throw new RuntimeException(
                sprintf(
                    'Cannot derive Order by: \'%s\' for %s: property does not exist',
                    $name,
                    $class->getName(),
                ),
            );
        }

        $prop = $class->getProperty($name);
        if (!$prop->isReadOnly()) {
            throw new RuntimeException(
                sprintf(
                    'Cannot derive Order by: \'%s\' for %s: property is not readonly',
                    $name,
                    $class->getName(),
                ),
            );
        }

        return $prop;
    }

    /**
     * @param list<ReflectionProperty> $properties
     */
    private function buildOrderInstance(array $properties, DerivationEngine $engine): Order
    {
        return new class ($properties, $engine) implements Order {
            /** @var list<ReflectionProperty> */
            private readonly array $properties;
            private readonly DerivationEngine $engine;

            /**
             * @param list<ReflectionProperty> $properties
             */
            public function __construct(array $properties, DerivationEngine $engine)
            {
                $this->properties = $properties;
                $this->engine = $engine;
            }

            public function compare(mixed $x, mixed $y): int
            {
                foreach ($this->properties as $prop) {
                    $vx = $prop->getValue($x);
                    $vy = $prop->getValue($y);

                    if (is_object($vx) && is_object($vy) && $vx::class === $vy::class) {
                        $propClass = $vx::class;
                        if ($this->engine->canDerive($propClass, Order::class)) {
                            /** @var Order<mixed> $order */
                            $order = $this->engine->derive($propClass, Order::class);
                            $cmp = $order->compare($vx, $vy);
                            if ($cmp !== 0) {
                                return $cmp;
                            }
                            continue;
                        }
                    }

                    $cmp = $vx <=> $vy;
                    if ($cmp !== 0) {
                        return $cmp;
                    }
                }

                return 0;
            }

            public function eqv(mixed $x, mixed $y): bool
            {
                return $this->compare($x, $y) === 0;
            }

            public function neqv(mixed $x, mixed $y): bool
            {
                return $this->compare($x, $y) !== 0;
            }

            public function max(mixed $x, mixed $y): mixed
            {
                return $this->compare($x, $y) >= 0 ? $x : $y;
            }

            public function min(mixed $x, mixed $y): mixed
            {
                return $this->compare($x, $y) <= 0 ? $x : $y;
            }
        };
    }
}
