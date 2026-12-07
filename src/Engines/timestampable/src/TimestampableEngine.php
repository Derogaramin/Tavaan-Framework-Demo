<?php

declare(strict_types=1);

namespace Tavaan\Engines\Timestampable;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Clock\ClockEngine;

/**
 * موتور ۱۱۲ — Timestampable: مهر زمانی خودکار (phase 340، orm).
 *
 * بازنویسی کامل (DOC-FOLLOWUP-013، گروه ۵b):
 *  - تزریق ClockEngine؛ هر دو متد از `nowUtc()->format('c')` (ISO-8601 + UTC،
 *    منبع یکتای UTC از ClockEngine — cross-group touch ②). ساعت قفل‌شده (frozen)
 *    برای تست قطعی کار می‌کند.
 *  - stampUpdating **pure** (spread): ردیف جدید برمی‌گردد (ورودی دست‌نخورده) —
 *    هم‌قرارداد با stampCreating.
 *  - stampCreating created_at موجود را حفظ می‌کند (`?? $now`) + updated_at = now.
 *
 * dependsOn: [engine.clock] (was [engine.orm-core] — orm-core استفاده نمی‌شد).
 */
final class TimestampableEngine extends AbstractEngine
{
    private ?ClockEngine $clock;

    public function __construct(?ClockEngine $clock = null)
    {
        $this->clock = $clock;
    }

    private function clock(): ClockEngine
    {
        return $this->clock ??= new ClockEngine();
    }

    /** مهر زمانی هنگام ساخت — pure (spread). @param array<string, mixed> $row */
    public function stampCreating(array $row): array
    {
        $now = $this->clock()->nowUtc()->format('c');

        return [...$row, 'created_at' => $row['created_at'] ?? $now, 'updated_at' => $now];
    }

    /** مهر زمانی هنگام به‌روزرسانی — pure (spread). @param array<string, mixed> $row */
    public function stampUpdating(array $row): array
    {
        $now = $this->clock()->nowUtc()->format('c');

        return [...$row, 'updated_at' => $now];
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.timestampable',
            version: '0.1.0',
            name: 'Timestampable',
            persianName: 'مهر زمانی',
            layer: 2,
            phase: 340,
            group: 'orm',
            dependsOn: ['engine.clock'],
        );
    }
}
