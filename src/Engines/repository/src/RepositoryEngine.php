<?php

declare(strict_types=1);

namespace Tavaan\Engines\Repository;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۸ — Repository: مخزن عمومی CRUD (phase 240، persistence).
 *
 * factory برای (جدول، کلاس موجودیت) → find/findBy/findAll/save/delete.
 * وابستگی: engine.query-builder، engine.orm-core.
 */
final class RepositoryEngine extends AbstractEngine
{
    public function __construct(private readonly \Tavaan\Engines\OrmCore\OrmCoreEngine $orm)
    {
    }

    /** @param class-string $entityClass */
    public function for(string $table, string $entityClass): object
    {
        return $this->orm->repository($table, $entityClass);
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.repository', version: '0.1.0', name: 'Repository', persianName: 'مخزن', layer: 2, phase: 240, group: 'persistence', dependsOn: ['engine.query-builder', 'engine.orm-core']);
    }
}
