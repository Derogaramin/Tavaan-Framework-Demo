<?php

declare(strict_types=1);

namespace Tavaan\Engines\Fixture;

/**
 * شیء مقدار یک مجموعهٔ فیچر — تغییرناپذیر.
 *
 * نام، جدول مقصد، ردیف‌ها، فایل منبع (نسبی، اعتبارسنجی‌شده با PathGuard)، و
 * مهر زمان بارگذاری را نگه می‌دارد. ردیف‌ها همواره list<FixtureRow> هستند.
 *
 * @param list<FixtureRow> $rows
 */
final readonly class FixtureSet
{
    public function __construct(
        public string $name,
        public string $table,
        public array $rows,
        public ?string $sourceFile = null,
        public ?int $loadedAt = null,
    ) {
    }

    public function rowCount(): int
    {
        return count($this->rows);
    }
}
