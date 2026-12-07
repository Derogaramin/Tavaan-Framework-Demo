<?php

declare(strict_types=1);

namespace Tavaan\Engines\Dto;

use Tavaan\Contracts\Manifest;
use Tavaan\Domain\DtoSchema;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Exception\Infrastructure\Hydration;

/**
 * موتور ۱۱۵ — DTO: شیء انتقال دادهٔ تغییرناپذیر (phase 370، orm).
 *
 * بازنویسی کامل (DOC-FOLLOWUP-013، گروه ۵b):
 *  - **رفع نشت toArray (CRITICAL)**: DtoSchema VO (fillable + hidden) مالک سیاست
 *    است؛ toArray/jsonSerialize فیلدهای hidden را حذف می‌کنند (password/token نشت
 *    نمی‌کند). __get همچنان به فیلدهای hidden دسترسی می‌دهد (کد مورد اعتماد).
 *  - **رد mass-assignment**: کلید خارج از fillable → Hydration (mirrors guardFillable).
 *  - withHidden: escape hatch برای فراخوان‌های مورد اعتماد که دادهٔ کامل می‌خواهند.
 *
 * Semantics: hidden = excluded از toArray/jsonSerialize ONLY؛ __get برای hidden کار می‌کند.
 * dependsOn: [] (بدون تغییر).
 */
final class DtoEngine extends AbstractEngine
{
    /**
     * ساخت یک DTO تغییرناپذیر با شمای fillable + hidden.
     *
     * @param array<string, mixed> $data
     * @throws Hydration اگر کلیدی خارج از fillable باشد (mass-assignment guard).
     */
    public function make(array $data, DtoSchema $schema): object
    {
        $this->guardFillable($data, $schema);

        return new class($data, $schema->hidden) implements \JsonSerializable {
            /**
             * @param array<string, mixed> $data
             * @param list<string> $hidden
             */
            public function __construct(
                private readonly array $data,
                private readonly array $hidden,
            ) {
            }

            public function __get(string $name): mixed
            {
                if (!array_key_exists($name, $this->data)) {
                    Hydration::raise('فیلد DTO نیست — unknown DTO field: ' . $name, ['field' => $name]);
                }

                return $this->data[$name];
            }

            public function __set(string $name, mixed $value): never
            {
                Hydration::raise('DTO تغییرناپذیر است — DTO is immutable: ' . $name, ['field' => $name]);
            }

            public function __isset(string $name): bool
            {
                return array_key_exists($name, $this->data);
            }

            /** @return array<string, mixed> بدون فیلدهای hidden. */
            public function toArray(): array
            {
                return array_diff_key($this->data, array_flip($this->hidden));
            }

            /** escape hatch: دادهٔ کامل شامل hidden (فراخوان مورد اعتماد). */
            public function withHidden(): array
            {
                return [...$this->data];
            }

            /** @return array<string, mixed> هم‌راستا با toArray (hidden حذف). */
            public function jsonSerialize(): array
            {
                return $this->toArray();
            }
        };
    }

    /** @param array<string, mixed> $data */
    private function guardFillable(array $data, DtoSchema $schema): void
    {
        $allowed = array_flip($schema->fillable);
        foreach (array_keys($data) as $key) {
            if (!array_key_exists((string) $key, $allowed)) {
                Hydration::raise(
                    'کلید خارج از fillable — mass-assignment rejected',
                    ['column' => (string) $key, 'fillable' => $schema->fillable],
                );
            }
        }
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.dto',
            version: '0.1.0',
            name: 'DTO',
            persianName: 'شیء انتقال داده',
            layer: 0,
            phase: 370,
            group: 'orm',
            dependsOn: [],
        );
    }
}
