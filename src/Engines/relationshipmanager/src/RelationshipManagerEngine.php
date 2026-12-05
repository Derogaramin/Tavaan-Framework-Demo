<?php

declare(strict_types=1);

namespace Tavaan\Engines\RelationshipManager;
use Tavaan\Engines\OrmCore\OrmCoreEngine;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Transaction\TransactionEngine;

/**
 * موتور ۱۰۹ — Relationship Manager: روابط (phase 310، orm).
 *
 * hasMany (ردیف‌های فرزند با fk) و hasOne (اولین فرزند) روی ORM Core.
 */
final class RelationshipManagerEngine extends AbstractEngine
{
    public function __construct(private readonly OrmCoreEngine $orm)
    {
    }

    /** @return list<array<string, mixed>> */
    public function hasMany(string $childTable, string $foreignKey, int $parentId): array
    {
        return $this->orm->findBy($childTable, [$foreignKey => $parentId], 1000);
    }

    /** @return array<string, mixed>|null */
    public function hasOne(string $childTable, string $foreignKey, int $parentId): ?array
    {
        $rows = $this->hasMany($childTable, $foreignKey, $parentId);

        return $rows[0] ?? null;
    }

    public function countChildren(string $childTable, string $foreignKey, int $parentId): int
    {
        return count($this->hasMany($childTable, $foreignKey, $parentId));
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.relationship-manager', version: '0.1.0', name: 'Relationship Manager', persianName: 'مدیر روابط', layer: 2, phase: 310, group: 'orm', dependsOn: ['engine.orm-core']);
    }
}
