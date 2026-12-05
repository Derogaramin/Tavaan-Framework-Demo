<?php

declare(strict_types=1);

namespace Tavaan\Engines\Hydrator;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Transaction\TransactionEngine;

/**
 * موتور ۱۰۶ — Hydrator: آب‌رسانی موجودیت (phase 280، orm).
 *
 * ردیف → شیء و شیء → ردیف از طریق پراپرتی‌های عمومی؛ شکست = Hydration exception.
 */
final class HydratorEngine extends AbstractEngine
{
    /** @param class-string $className */
    public static function hydrate(array $row, string $className): object
    {
        if (!class_exists($className)) {
            \Tavaan\Exception\Infrastructure\Hydration::raise('کلاس موجودیت نیست — entity class missing: ' . $className, ['class' => $className]);
        }
        $object = new $className();
        foreach ($row as $key => $value) {
            $property = lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $key))));
            if (property_exists($object, $key)) {
                $object->{$key} = $value;
            } elseif (property_exists($object, $property)) {
                $object->{$property} = $value;
            } else {
                \Tavaan\Exception\Infrastructure\Hydration::raise(
                    'ستون بدون پراپرتی متناظر — unmapped column: ' . $key . ' در ' . $className,
                    ['column' => $key, 'class' => $className],
                );
            }
        }

        return $object;
    }

    /** @return array<string, mixed> */
    public static function extract(object $entity): array
    {
        $row = [];
        foreach ((array) $entity as $key => $value) {
            $key = preg_replace('/^\x00.+\x00/', '', (string) $key) ?? $key;
            $row[$key] = $value;
        }

        return $row;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.hydrator', version: '0.1.0', name: 'Hydrator', persianName: 'آب‌رسان', layer: 2, phase: 280, group: 'orm', dependsOn: ['engine.orm-core']);
    }
}
