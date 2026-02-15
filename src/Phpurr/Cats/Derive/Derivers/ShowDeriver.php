<?php

declare(strict_types=1);

namespace Phpurr\Cats\Derive\Derivers;

use Phpurr\Cats\Derive\DerivationEngine;
use Phpurr\Cats\Derive\Deriver;
use Phpurr\Cats\Kernel\Show;
use ReflectionClass;
use ReflectionProperty;

/**
 * Derives Show instances from class name + properties.
 *
 * Output format: ClassName(prop1=value1, prop2=value2)
 *
 * For nested objects that have Show instances, their show() is used.
 * For scalars, var_export style formatting is used.
 */
final class ShowDeriver implements Deriver
{
    public function typeclassInterface(): string
    {
        return Show::class;
    }

    public function derive(ReflectionClass $class, DerivationEngine $engine): object
    {
        $properties = $this->getReadonlyProperties($class);
        $shortName = $class->getShortName();

        return new class ($properties, $shortName, $engine) implements Show {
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

            public function show(mixed $a): string
            {
                $parts = [];

                foreach ($this->properties as $prop) {
                    $value = $prop->getValue($a);
                    $parts[] = $prop->getName() . '=' . $this->formatValue($value);
                }

                return $this->className . '(' . implode(', ', $parts) . ')';
            }

            private function formatValue(mixed $value): string
            {
                if (is_object($value)) {
                    $valueClass = $value::class;
                    if ($this->engine->canDerive($valueClass, Show::class)) {
                        /** @var Show<mixed> $show */
                        $show = $this->engine->derive($valueClass, Show::class);
                        return $show->show($value);
                    }
                }

                if (is_string($value)) {
                    return "'" . $value . "'";
                }

                if (is_bool($value)) {
                    return $value ? 'true' : 'false';
                }

                if ($value === null) {
                    return 'NULL';
                }

                if (is_array($value)) {
                    return var_export($value, true);
                }

                return (string) $value;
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
