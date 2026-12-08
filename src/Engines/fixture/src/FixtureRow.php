<?php

declare(strict_types=1);

namespace Tavaan\Engines\Fixture;

/**
 * شیء مقدار یک ردیف فیچر — تغییرناپذیر.
 *
 * دادهٔ ردیف (آرایهٔ ستون→مقدار) و فرادادهٔ اختیاری (منبع، مهر زمان) را نگه
 * می‌دارد. مقادیر همواره به‌صورت پارامتر prepared statement به پایگاه‌داده
 * می‌روند (هرگز الحاق رشته‌ای — SQL-safe).
 *
 * @param array<string, mixed> $data
 * @param array<string, mixed> $metadata
 */
final readonly class FixtureRow
{
    public function __construct(
        public array $data,
        public array $metadata = [],
    ) {
    }
}
