<?php

declare(strict_types=1);

namespace Tavaan\Engines\SoftDelete;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Database\Quoter;
use Tavaan\Engines\OrmCore\OrmCoreEngine;
use Tavaan\Engines\SchemaBuilder\ColumnSpec;
use Tavaan\Engines\SchemaBuilder\ColumnType;
use Tavaan\Engines\SoftDelete\Exceptions\SoftDeleteEngineException;
use Tavaan\Orm\EntityMetadata;

/**
 * موتور ۱۱۱ — Soft Delete: حذف نرم (phase 330، orm).
 *
 * بازنویسی کامل (DOC-FOLLOWUP-013، گروه ۵b):
 *  - **رفع نشت opt-in scope (CRITICAL)**: SoftDeleteScope VO (پیاده‌سازی ScopeInterface)
 *    در boot با `OrmCore::registerScope()` روی هر table نرم‌حذف‌پذیر ثبت می‌شود؛
 *    OrmCore آن را به‌صورت خودکار به WHERE پرس‌وجوهای خواندن (find/findFirst/
 *    findBy/findManyWhereIn) می‌AND کند تا ردیف‌های حذف‌شده هرگز نشت نکنند — نه
 *    فراخوان opt-in. شناسه از Quoter::quote می‌آید (نه رشتهٔ خام `"deleted_at"`).
 *  - تزریق ClockEngine؛ markDeleted/restore از `nowUtc()->format('c')` (ISO-8601 + UTC).
 *  - هر دو **pure** (spread، بدون تغییر درجایي ورودی): ردیف جدید برمی‌گردد.
 *  - forceDelete (DELETE سخت، دور زدن scope) + restore با چک تعارض (ردیف حذف‌شده
 *    نباشد یا فعال باشد → SoftDeleteEngineException).
 *  - activeScope()/activeOnly به‌عنوان helper دفاع در عمق نگه داشته شد.
 *
 * dependsOn: [engine.clock, engine.orm-core] (هر دو استفاده می‌شوند).
 */
final class SoftDeleteEngine extends AbstractEngine
{
    private const DEFAULT_COLUMN = 'deleted_at';

    private ?ClockEngine $clock;

    public function __construct(?ClockEngine $clock = null)
    {
        $this->clock = $clock;
    }

    private function clock(): ClockEngine
    {
        return $this->clock ??= new ClockEngine();
    }

    /**
     * ثبت SoftDeleteScope روی یک table از OrmCore — نقطهٔ رفع نشت opt-in.
     *
     * پس از ثبت، find/findFirst/findBy/findManyWhereIn روی این table ردیف‌های
     * حذف‌شده را به‌صورت خودکار مستثنی می‌کنند.
     */
    public function registerScope(OrmCoreEngine $orm, string $table, string $column = self::DEFAULT_COLUMN): void
    {
        $orm->registerScope($table, new SoftDeleteScope($column));
    }

    /**
     * مهر حذف نرم روی یک ردیف — **pure** (spread، ورودی دست‌نخورده).
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed> ردیف جدید با deleted_at = now UTC ISO-8601
     */
    public function markDeleted(array $row, string $column = self::DEFAULT_COLUMN): array
    {
        return [...$row, $column => $this->clock()->nowUtc()->format('c')];
    }

    /**
     * بازگردانی حذف نرم روی یک ردیف — **pure** (spread، ورودی دست‌نخورده).
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed> ردیف جدید با deleted_at = null
     */
    public function restore(array $row, string $column = self::DEFAULT_COLUMN): array
    {
        return [...$row, $column => null];
    }

    /**
     * حذف سخت (DELETE واقعی) — دور زدن scope (force).
     * واگذار به OrmCore::delete().
     */
    public function forceDelete(OrmCoreEngine $orm, string $table, int $id): void
    {
        $orm->delete($table, $id);
    }

    /**
     * بازگردانی یک ردیف حذف‌شده از طریق OrmCore با چک تعارض — persist path.
     *
     * ردیف خام را با bypass scope (OrmCore::findIgnoringScopes) می‌خواند؛ اگر
     * مفقود باشد یا از قبل فعال (deleted_at null) باشد → SoftDeleteEngineException.
     * در غیر این صورت، ردیف بازگردانی‌شده (deleted_at = null) را persist می‌کند.
     *
     * @param array<string, mixed>|null $row ردیف خام (شامل deleted_at) — معمولاً از SELECT bypass scope
     */
    public function restorePersisted(OrmCoreEngine $orm, EntityMetadata $meta, int $id): void
    {
        $row = $orm->findIgnoringScopes($meta->table, $id);
        if ($row === null) {
            SoftDeleteEngineException::raise(
                'ردیف برای بازگردانی نیست — restore target not found',
                ['table' => $meta->table, 'id' => $id],
            );
        }
        if (!$this->isDeleted($row)) {
            SoftDeleteEngineException::raise(
                'ردیف از قبل فعال است — restore conflict (row not soft-deleted)',
                ['table' => $meta->table, 'id' => $id],
            );
        }
        $orm->persist($meta, $this->restore($row));
    }

    /** شرط scope فعال برای SQL (helper raw — شناسه از Quoter::quote). */
    public function activeScope(string $column = self::DEFAULT_COLUMN): string
    {
        return Quoter::quote($column) . ' IS NULL';
    }

    /** @param list<array<string, mixed>> $rows دفاع در عمق درون‌حافظه‌ای. */
    public function activeOnly(array $rows, string $column = self::DEFAULT_COLUMN): array
    {
        return array_values(array_filter(
            $rows,
            static function (array $r) use ($column): bool {
                return ($r[$column] ?? null) === null;
            },
        ));
    }

    public function isDeleted(array $row, string $column = self::DEFAULT_COLUMN): bool
    {
        return ($row[$column] ?? null) !== null;
    }

    /** راهنمای شمای ستون حذف نرم (nullable DATETIME، بدون ایندکس — LOW group 4). */
    public function schemaHint(string $column = self::DEFAULT_COLUMN): ColumnSpec
    {
        return new ColumnSpec($column, ColumnType::DATETIME, nullable: true);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.soft-delete',
            version: '0.1.0',
            name: 'Soft Delete',
            persianName: 'حذف نرم',
            layer: 2,
            phase: 330,
            group: 'orm',
            dependsOn: ['engine.clock', 'engine.orm-core'],
        );
    }
}
