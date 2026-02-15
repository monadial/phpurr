<?php

declare(strict_types=1);

namespace Phpurr\Cats\Derive\Derivers;

use Phpurr\Cats\Derive\DerivationEngine;
use Phpurr\Cats\Derive\Deriver;
use Phpurr\Cats\Kernel\Order;
use ReflectionClass;
use ReflectionProperty;

/**
 * Derives Order instances by comparing properties in declaration order.
 *
 * Uses lexicographic comparison: the first non-zero comparison wins.
 * For nested objects whose class has #[Derives(Order::class)], the engine
 * is used to recursively resolve an Order instance.
 */
final class OrderDeriver implements Deriver
{
    public function typeclassInterface(): string
    {
        return Order::class;
    }

    public function derive(ReflectionClass $class, DerivationEngine $engine): object
    {
        $properties = $this->getReadonlyProperties($class);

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

                    if (is_object($vx) && is_object($vy)) {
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

    /**
     * @param ReflectionClass<object> $class
     * @return list<ReflectionProperty>
     */
    private function getReadonlyProperties(ReflectionClass $class): array
    {
        $properties = [];
        foreach ($class->getProperties() as $prop) {
            if ($prop->isReadOnly()) {
                $properties[] = $prop;
            }
        }

        return $properties;
    }
}
