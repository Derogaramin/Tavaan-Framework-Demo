<?php

declare(strict_types=1);

namespace Tavaan\Engines\ValueObject;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\ValueObject\Exceptions\ValueObjectEngineException;

/**
 * موتور ۹۸ — Value Object: پایهٔ اشیای مقدار تغییرناپذیر با برابری و هش.
 * phase 1130، layer 1، group domain، profile shared+full، survival vital.
 *
 * بازنویسی:
 *  - hash(): ksort بازگشتی پیش از json_encode (رفع وابستگی به ترتیب کلیدها)؛
 *    json_encode در try/catch → ValueObjectEngineException هنگام شکست (نه هش خالی).
 *  - freezeClass(string $voClass, array $args): new $voClass(...$args) — اعتبارسنجی
 *    در سازندهٔ VO انجام می‌شود.
 *  - equalsFrozen(object, object): برابری هش استخراج‌شده (valueOf() یا پراپرتی‌های عمومی).
 *  - isHealthyCheck(): هش یک نمونهٔ پایه را به‌عنوان رشتهٔ ۶۴ کاراکتری hex تأیید می‌کند.
 *
 * dependsOn: [] (صحیح — نگه داشته شد).
 */
final class ValueObjectEngine extends AbstractEngine
{
    /** @param array<string, mixed> $a @param array<string, mixed> $b */
    public function equals(array $a, array $b): bool
    {
        return $a === $b;
    }

    /** @param array<string, mixed> $value */
    public function hash(array $value): string
    {
        $sorted = $this->deepKsort($value);
        try {
            $json = json_encode($sorted, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            ValueObjectEngineException::raise(
                'هش مقدار شیء شکست خورد — hash encode failure',
                ['error' => $e->getMessage()],
                $e,
            );
        }

        return hash('sha256', (string) $json);
    }

    /** @param array<string, mixed> $value */
    public function freeze(array $value): object
    {
        return new readonly class($value) {
            public function __construct(public readonly array $value)
            {
            }
        };
    }

    /** @param list<mixed> $args */
    public function freezeClass(string $voClass, array $args): object
    {
        if (!class_exists($voClass)) {
            ValueObjectEngineException::raise(
                'کلاس شیء مقدار نیست — value object class missing',
                ['classHash' => hash('sha256', $voClass)],
            );
        }

        return new $voClass(...$args);
    }

    public function equalsFrozen(object $a, object $b): bool
    {
        return $this->hash($this->extractVo($a)) === $this->hash($this->extractVo($b));
    }

    protected function isHealthyCheck(): bool
    {
        $hash = $this->hash(['x' => 1]);

        return preg_match('/^[0-9a-f]{64}$/', $hash) === 1;
    }

    /** @param array<string, mixed> $value @return array<string, mixed> */
    private function deepKsort(array $value): array
    {
        ksort($value);
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = $this->deepKsort($item);
            }
        }

        return $value;
    }

    /** @return array<string, mixed> */
    private function extractVo(object $vo): array
    {
        if (method_exists($vo, 'valueOf')) {
            return (array) $vo->valueOf();
        }
        $reflection = new \ReflectionClass($vo);
        $out = [];
        foreach ($reflection->getProperties(\ReflectionProperty::IS_PUBLIC) as $prop) {
            $out[$prop->getName()] = $prop->getValue($vo);
        }

        return $out;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.value-object',
            version: '0.1.0',
            name: 'Value Object',
            persianName: 'شیء مقدار',
            contract: 'EngineContract',
            layer: 1,
            phase: 1130,
            group: 'domain',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
