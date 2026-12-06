<?php

declare(strict_types=1);

namespace Tavaan\Engines\Hydrator;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\IdentityMap\IdentityMapEngine;
use Tavaan\Exception\Infrastructure\Hydration;
use Tavaan\Orm\EntityMetadata;

/**
 * موتور ۱۰۶ — Hydrator: آب‌رسانی موجودیت (phase 280، orm).
 *
 * بازنویسی: ردیف → شیء و شیء → ردیف از طریق ReflectionClass با اعتبارسنجی نوع،
 * فیلتر fillable، و عدم نشت پراپرتی‌های خصوصی.
 *  - hydrate() متد نمونه است؛ ردیف را بر fillable فیلتر می‌کند (کلید خارج از fillable
 *    بی‌صدا رها می‌شود — مسیر خواندن)، نوع را پیش از انتساب تأیید/اجبار می‌کند،
 *    پراپرتی readonly را با خطای صریح رد می‌کند، و هیدراتاسیون تو‌در‌تو را تا MAX_DEPTH
 *    محدود می‌کند (جلوگیری از چرخه).
 *  - extract() تنها کلیدهای fillable (یا بدون متادیتا، تنها پراپرتی‌های عمومی) را
 *    برمی‌گرداند — نشت خصوصی‌های مثل passwordHash از طریق (array)$entity بسته شد.
 *
 * dependsOn: [] (تبدیل خالص — هیچ موتوری برای کارکرد نیاز نیست بوت شده باشد).
 */
final class HydratorEngine extends AbstractEngine
{
    /** بیشینهٔ عمق هیدراتاسیون تو‌در‌تو (جلوگیری از چرخهٔ نامحدود). */
    public const MAX_DEPTH = 5;

    /** @param array<string, mixed> $row */
    public function hydrate(
        array $row,
        EntityMetadata $meta,
        ?IdentityMapEngine $map = null,
        ?\Closure $metadataResolver = null,
        int $depth = 0,
    ): object {
        if ($depth > self::MAX_DEPTH) {
            Hydration::raise(
                'حد عمق هیدراتاسیون — circular depth limit exceeded',
                ['depth' => $depth, 'classHash' => hash('sha256', $meta->class)],
            );
        }
        if ($meta->fillable === []) {
            Hydration::raise('fillable خالی — هیدراتاسیون ناممکن (opt-in لازم)', ['classHash' => hash('sha256', $meta->class)]);
        }
        if (!class_exists($meta->class)) {
            Hydration::raise('کلاس موجودیت نیست — entity class missing', ['classHash' => hash('sha256', $meta->class)]);
        }
        $reflection = new \ReflectionClass($meta->class);
        $object = $reflection->newInstanceWithoutConstructor();
        $allowed = array_flip($meta->fillable);
        foreach ($row as $key => $value) {
            if (!array_key_exists((string) $key, $allowed)) {
                continue; // ستون غیر-fillable → رها (مسیر خواندن)
            }
            $this->assignProperty($object, (string) $key, $value, $reflection, $meta, $map, $metadataResolver, $depth);
        }

        return $object;
    }

    /** @return array<string, mixed> */
    public function extract(object $entity, ?EntityMetadata $meta = null): array
    {
        $reflection = new \ReflectionClass($entity);
        if ($meta !== null && $meta->fillable !== []) {
            return $this->extractFillable($entity, $reflection, $meta);
        }
        $row = [];
        foreach ($reflection->getProperties(\ReflectionProperty::IS_PUBLIC) as $prop) {
            $row[$prop->getName()] = $prop->getValue($entity);
        }

        return $row;
    }

    private function assignProperty(
        object $object,
        string $key,
        mixed $value,
        \ReflectionClass $reflection,
        EntityMetadata $meta,
        ?IdentityMapEngine $map,
        ?\Closure $resolver,
        int $depth,
    ): void {
        $prop = $this->findProperty($reflection, $key);
        if ($prop === null) {
            Hydration::raise(
                'ستون fillable بدون پراپرتی — unmapped fillable column',
                ['column' => $key, 'classHash' => hash('sha256', $meta->class)],
            );
        }
        if ($prop->isReadOnly()) {
            Hydration::raise(
                'پراپرتی readonly — cannot hydrate via reflection',
                ['property' => $prop->getName(), 'classHash' => hash('sha256', $meta->class)],
            );
        }
        $value = $this->coerceValue($prop, $key, $value, $meta->class);
        if ($resolver !== null) {
            $value = $this->maybeNest($prop, $value, $resolver, $map, $depth);
        }
        $prop->setValue($object, $value);
    }

    private function findProperty(\ReflectionClass $reflection, string $key): ?\ReflectionProperty
    {
        if ($reflection->hasProperty($key)) {
            return $reflection->getProperty($key);
        }
        $camel = lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $key))));
        if ($reflection->hasProperty($camel)) {
            return $reflection->getProperty($camel);
        }

        return null;
    }

    private function coerceValue(\ReflectionProperty $prop, string $key, mixed $value, string $class): mixed
    {
        $type = $prop->getType();
        if (!$type instanceof \ReflectionNamedType || $type->getName() === 'mixed') {
            return $value;
        }
        $name = $type->getName();
        if ($value === null) {
            return $type->allowsNull() ? null : $this->typeError($key, $name, 'null', $class);
        }

        return match ($name) {
            'int' => $this->coerceScalar($value, 'int', $key, $class),
            'float' => $this->coerceScalar($value, 'float', $key, $class),
            'string' => $this->coerceScalar($value, 'string', $key, $class),
            'bool' => $this->coerceScalar($value, 'bool', $key, $class),
            'array' => is_array($value) ? $value : $this->typeError($key, $name, get_debug_type($value), $class),
            default => is_array($value) ? $value : ($value instanceof $name ? $value : $this->typeError($key, $name, get_debug_type($value), $class)),
        };
    }

    private function coerceScalar(mixed $value, string $to, string $key, string $class): mixed
    {
        if (get_debug_type($value) === $to) {
            return $value;
        }
        if ($to === 'int' && (is_string($value) || is_float($value)) && is_numeric($value)) {
            return (int) $value;
        }
        if ($to === 'float' && (is_string($value) || is_int($value)) && is_numeric($value)) {
            return (float) $value;
        }
        if ($to === 'string' && is_scalar($value)) {
            return (string) $value;
        }
        if ($to === 'bool' && is_scalar($value)) {
            return $this->coerceBool($value);
        }

        return $this->typeError($key, $to, get_debug_type($value), $class);
    }

    private function coerceBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value)) {
            return $value !== 0;
        }
        $s = strtolower((string) $value);

        return in_array($s, ['1', 'true', 'yes', 'on'], true);
    }

    /** @return never */
    private function typeError(string $key, string $expected, string $got, string $class): mixed
    {
        Hydration::raise(
            'ناهمخوانی نوع — type mismatch',
            ['column' => $key, 'expected' => $expected, 'got' => $got, 'classHash' => hash('sha256', $class)],
        );
    }

    private function maybeNest(\ReflectionProperty $prop, mixed $value, \Closure $resolver, ?IdentityMapEngine $map, int $depth): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        $type = $prop->getType();
        if (!$type instanceof \ReflectionNamedType || $type->isBuiltin()) {
            return $value;
        }
        $nested = $resolver($type->getName());
        if (!$nested instanceof EntityMetadata) {
            return $value;
        }

        return $this->hydrate($value, $nested, $map, $resolver, $depth + 1);
    }

    /** @return array<string, mixed> */
    private function extractFillable(object $entity, \ReflectionClass $reflection, EntityMetadata $meta): array
    {
        $row = [];
        foreach ($meta->fillable as $column) {
            if (!$reflection->hasProperty($column)) {
                continue;
            }
            $row[$column] = $reflection->getProperty($column)->getValue($entity);
        }

        return $row;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.hydrator', version: '0.1.0', name: 'Hydrator', persianName: 'آب‌رسان', layer: 2, phase: 280, group: 'orm', dependsOn: []);
    }
}
