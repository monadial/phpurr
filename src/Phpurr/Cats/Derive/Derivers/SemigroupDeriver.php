<?php

declare(strict_types=1);

namespace Phpurr\Cats\Derive\Derivers;

use Phpurr\Cats\Derive\DerivationEngine;
use Phpurr\Cats\Derive\Deriver;
use Phpurr\Cats\Kernel\Semigroup;
use ReflectionClass;
use ReflectionProperty;
use RuntimeException;

/**
 * Derives Semigroup instances by combining property-wise.
 *
 * Each property must have a Semigroup instance available (resolved from
 * the engine for object types, or using built-in rules for scalars).
 *
 * The result is a new instance of the same class with all properties
 * combined using their respective Semigroup instances.
 */
final class SemigroupDeriver implements Deriver
{
    public function typeclassInterface(): string
    {
        return Semigroup::class;
    }

    public function derive(ReflectionClass $class, DerivationEngine $engine): object
    {
        $properties = $this->getReadonlyProperties($class);
        $className = $class->getName();

        return new class ($properties, $className, $engine) implements Semigroup {
            /** @var list<ReflectionProperty> */
            private readonly array $properties;
            private readonly string $className;
            private readonly DerivationEngine $engine;

            /**
             * @param list<ReflectionProperty> $properties
             */
            public function __construct(array $properties, string $className, DerivationEngine $engine)
            {
                $this->properties = $properties;
                $this->className = $className;
                $this->engine = $engine;
            }

            public function combine(mixed $x, mixed $y): mixed
            {
                $values = [];

                foreach ($this->properties as $prop) {
                    $vx = $prop->getValue($x);
                    $vy = $prop->getValue($y);

                    $values[$prop->getName()] = $this->combineValues($vx, $vy, $prop->getName());
                }

                $ref = new ReflectionClass($this->className);
                $instance = $ref->newInstanceWithoutConstructor();

                foreach ($this->properties as $prop) {
                    $prop->setValue($instance, $values[$prop->getName()]);
                }

                return $instance;
            }

            private function combineValues(mixed $vx, mixed $vy, string $propName): mixed
            {
                if (is_object($vx) && is_object($vy)) {
                    $propClass = $vx::class;
                    if ($this->engine->canDerive($propClass, Semigroup::class)) {
                        /** @var Semigroup<mixed> $semigroup */
                        $semigroup = $this->engine->derive($propClass, Semigroup::class);
                        return $semigroup->combine($vx, $vy);
                    }
                }

                if (is_int($vx) && is_int($vy)) {
                    return $vx + $vy;
                }

                if (is_float($vx) && is_float($vy)) {
                    return $vx + $vy;
                }

                if (is_string($vx) && is_string($vy)) {
                    return $vx . $vy;
                }

                if (is_array($vx) && is_array($vy)) {
                    return array_merge($vx, $vy);
                }

                throw new RuntimeException(
                    sprintf(
                        'Cannot combine property "%s" of %s: no Semigroup instance available for type %s',
                        $propName,
                        $this->className,
                        get_debug_type($vx),
                    ),
                );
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
