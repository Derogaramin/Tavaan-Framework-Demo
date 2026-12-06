<?php

declare(strict_types=1);

namespace Tavaan\Engines\RelationshipManager;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\OrmCore\OrmCoreEngine;

/**
 * موتور ۱۰۹ — Relationship Manager: روابط (phase 310، orm).
 *
 * بازنویسی:
 *  - hasOne از OrmCore::findFirst (LIMIT 1) استفاده می‌کند (نه ۱۰۰۰ ردیف).
 *  - loadForMany یک پرس‌وجوی IN (?) برای N والد می‌زند (رفع N+1) و خروجی را بر
 *    شناسهٔ والد سطل‌بندی می‌کند: array<parentId, list<childRow>>.
 *  - belongsTo معکوس hasOne/hasMany است: فرزند یک ستون FK دارد که به PK والد
 *    اشاره می‌کند. فراخوان *مقدارِ FKِ ذخیره‌شده در فرزند* را می‌گذارد و متد
 *    والد را با تطبیق PK والد بر آن مقدار می‌یابد (findFirst(parentTable, [parentPk => fkValue])).
 *    نکتهٔ امنیتی: parentPk پیش از درج در SQL از Quoter عبور می‌کند (مسیر findFirst).
 *  - manyToMany JOIN با مسیریابی Quoter (delegates to OrmCore::manyToMany).
 *  - limit قابل‌پیکربندی (پیش‌فرض ۱۰۰۰).
 *
 * یکتایی نمونه (IdentityMap) در GenericRepository::applyEagar از طریق HydratorEngine
 * اعمال می‌شود؛ RelationshipManager لودر ردیف خام می‌ماند (متادیتای فرزند در اختیار ندارد).
 *
 * dependsOn: [engine.orm-core] (صحیح — نگه داشته شد).
 */
final class RelationshipManagerEngine extends AbstractEngine
{
    public function __construct(
        private readonly OrmCoreEngine $orm,
        private readonly int $defaultLimit = 1000,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function hasMany(string $childTable, string $foreignKey, int $parentId): array
    {
        return $this->orm->findBy($childTable, [$foreignKey => $parentId], $this->defaultLimit);
    }

    /** @return array<string, mixed>|null */
    public function hasOne(string $childTable, string $foreignKey, int $parentId): ?array
    {
        return $this->orm->findFirst($childTable, [$foreignKey => $parentId]);
    }

    /**
     * یافتن والدِ یک فرزند (belongsTo معکوس).
     *
     * قرارداد DDD: فرزند ستون FK دارد که به PK والد اشاره می‌کند. فراخوان
     * *مقدارِ FKِ ذخیره‌شده در فرزند* را می‌گذارد (نه نام ستون FK) و این متد
     * والد را با تطبیق PK والد بر آن مقدار می‌یابد.
     *
     * R-1 (رفع معکوس‌سازی): پیش‌تر findFirst(parentTable, [foreignKey => childId])
     * می‌زد → پرس‌وجوی hasMany-گونه روی ستون foreignKeyِ خودِ والد. اکنون
     * findFirst(parentTable, [parentPk => foreignKeyValue]) → SELECT * FROM parentTable
     * WHERE parentTable."parentPk" = ? LIMIT 1.
     *
     * @param int|string $foreignKeyValue مقدار FK ذخیره‌شده در فرزند (به PK والد اشاره می‌کند)
     * @return array<string, mixed>|null
     */
    public function belongsTo(string $parentTable, int|string $foreignKeyValue, string $parentPk = 'id'): ?array
    {
        return $this->orm->findFirst($parentTable, [$parentPk => $foreignKeyValue]);
    }

    /**
     * بارگذاری فرزندهای چند والد در یک پرس‌وجو (رفع N+1).
     *
     * @param list<object|array<string, mixed>> $parents
     * @return array<int, list<array<string, mixed>>>
     */
    public function loadForMany(array $parents, string $childTable, string $foreignKey): array
    {
        $ids = $this->collectParentIds($parents);
        if ($ids === []) {
            return [];
        }
        $rows = $this->orm->findManyWhereIn($childTable, $foreignKey, $ids, $this->defaultLimit);

        return $this->bucketByParent($rows, $foreignKey);
    }

    /** @return list<array<string, mixed>> */
    public function manyToMany(string $junctionTable, string $localFk, string $foreignFk, int $localId, string $foreignTable): array
    {
        return $this->orm->manyToMany($junctionTable, $localFk, $foreignFk, $localId, $foreignTable);
    }

    public function countChildren(string $childTable, string $foreignKey, int $parentId): int
    {
        return count($this->hasMany($childTable, $foreignKey, $parentId));
    }

    /** @param list<object|array<string, mixed>> $parents @return list<int> */
    private function collectParentIds(array $parents): array
    {
        $ids = [];
        foreach ($parents as $parent) {
            $pid = is_array($parent) ? (int) ($parent['id'] ?? 0) : (int) ($parent->id ?? 0);
            if ($pid > 0) {
                $ids[$pid] = $pid;
            }
        }

        return array_values($ids);
    }

    /** @param list<array<string, mixed>> $rows @return array<int, list<array<string, mixed>>> */
    private function bucketByParent(array $rows, string $foreignKey): array
    {
        $bucket = [];
        foreach ($rows as $row) {
            $pid = (int) ($row[$foreignKey] ?? 0);
            $bucket[$pid][] = $row;
        }

        return $bucket;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.relationship-manager', version: '0.1.0', name: 'Relationship Manager', persianName: 'مدیر روابط', layer: 2, phase: 310, group: 'orm', dependsOn: ['engine.orm-core']);
    }
}
