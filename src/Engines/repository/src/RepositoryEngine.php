<?php

declare(strict_types=1);

namespace Tavaan\Engines\Repository;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\OrmCore\OrmCoreEngine;

/**
 * موتور ۱۸ — Repository: مخزن عمومی CRUD (phase 240، persistence).
 *
 * factory برای (جدول، کلاس موجودیت) → RepositoryContract.
 * وابستگی: فقط engine.orm-core (engine.query-builder حذف شد — استفاده‌نشده).
 *
 * نکته: OrmCore (گروه ۵) الگوی تزریق شناسهٔ خام (concat) دارد که هنگام بازنویسی
 * کامل آن گروه رفع می‌شود — DOC-FOLLOWUP-011.
 */
final class RepositoryEngine extends AbstractEngine
{
    public function __construct(private readonly OrmCoreEngine $orm)
    {
    }

    /** @param class-string $entityClass */
    public function for(string $table, string $entityClass): RepositoryContract
    {
        return $this->orm->repository($table, $entityClass);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.repository',
            version: '0.1.0',
            name: 'Repository',
            persianName: 'مخزن',
            layer: 2,
            phase: 240,
            group: 'persistence',
            dependsOn: ['engine.orm-core'],
        );
    }
}
