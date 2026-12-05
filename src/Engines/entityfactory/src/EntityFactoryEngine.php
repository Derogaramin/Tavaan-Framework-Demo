<?php

declare(strict_types=1);

namespace Tavaan\Engines\EntityFactory;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Transaction\TransactionEngine;

/**
 * موتور ۱۱۶ — Entity Factory: کارخانهٔ موجودیت (phase 380، orm).
 *
 * ساخت موجودیت با پیش‌فرض‌ها + بازنویسی؛ کلاس باید پراپرتی‌های عمومی داشته باشد.
 */
final class EntityFactoryEngine extends AbstractEngine
{
    /**
     * @param class-string $className
     * @param array<string, mixed> $overrides
     * @param array<string, mixed> $defaults
     */
    public function create(string $className, array $overrides = [], array $defaults = []): object
    {
        if (!class_exists($className)) {
            \Tavaan\Exception\Infrastructure\Hydration::raise('کلاس موجودیت نیست — entity class missing: ' . $className, ['class' => $className]);
        }
        $entity = new $className();
        $data = [...$defaults, ...$overrides];
        foreach ($data as $property => $value) {
            if (!property_exists($entity, $property)) {
                \Tavaan\Exception\Infrastructure\Hydration::raise('پراپرتی موجودیت نیست — unknown property: ' . $property, ['class' => $className]);
            }
            $entity->{$property} = $value;
        }

        return $entity;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.entity-factory', version: '0.1.0', name: 'Entity Factory', persianName: 'کارخانهٔ موجودیت', layer: 1, phase: 380, group: 'orm', dependsOn: ['engine.orm-core']);
    }
}
