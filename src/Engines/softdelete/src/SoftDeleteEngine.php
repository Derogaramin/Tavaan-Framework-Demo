<?php

declare(strict_types=1);

namespace Tavaan\Engines\SoftDelete;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Transaction\TransactionEngine;

/**
 * موتور ۱۱۱ — Soft Delete: حذف نرم (phase 330، orm).
 *
 * علامت‌گذاری deleted_at؛ scope فعال؛ بازگردانی.
 */
final class SoftDeleteEngine extends AbstractEngine
{
    /** @param array<string, mixed> $row */
    public function markDeleted(array $row): array
    {
        $row['deleted_at'] = date('c');

        return $row;
    }

    /** @param array<string, mixed> $row */
    public function restore(array $row): array
    {
        $row['deleted_at'] = null;

        return $row;
    }

    /** شرط scope فعال برای SQL. */
    public function activeScope(): string
    {
        return '"deleted_at" IS NULL';
    }

    /** @param list<array<string, mixed>> $rows */
    public function activeOnly(array $rows): array
    {
        return array_values(array_filter($rows, static fn (array $r): bool => ($r['deleted_at'] ?? null) === null));
    }

    public function isDeleted(array $row): bool
    {
        return ($row['deleted_at'] ?? null) !== null;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.soft-delete', version: '0.1.0', name: 'Soft Delete', persianName: 'حذف نرم', layer: 2, phase: 330, group: 'orm', dependsOn: ['engine.orm-core']);
    }
}
