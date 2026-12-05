<?php

declare(strict_types=1);

namespace Tavaan\Engines\Orm;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Persistence\DatabaseEngine;
use Tavaan\Engines\Persistence\TransactionEngine;

/**
 * موتور ۱۱۵ — DTO: شیء انتقال دادهٔ تغییرناپذیر (phase 370، orm).
 */
final class DtoEngine extends AbstractEngine
{
    /** DTO ناشناس readonly با دسترسی فقط‌خواندنی. @param array<string, mixed> $data */
    public function make(array $data): object
    {
        return new class($data) {
            /** @param array<string, mixed> $data */
            public function __construct(private readonly array $data)
            {
            }

            public function __get(string $name): mixed
            {
                if (!array_key_exists($name, $this->data)) {
                    \Tavaan\Exception\Infrastructure\Hydration::raise('فیلد DTO نیست — unknown DTO field: ' . $name, ['field' => $name]);
                }

                return $this->data[$name];
            }

            public function __set(string $name, mixed $value): never
            {
                \Tavaan\Exception\Infrastructure\Hydration::raise('DTO تغییرناپذیر است — DTO is immutable: ' . $name, ['field' => $name]);
            }

            public function __isset(string $name): bool
            {
                return array_key_exists($name, $this->data);
            }

            /** @return array<string, mixed> */
            public function toArray(): array
            {
                return $this->data;
            }
        };
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.dto', version: '0.1.0', name: 'DTO', persianName: 'شیء انتقال داده', layer: 0, phase: 370, group: 'orm', dependsOn: []);
    }
}
