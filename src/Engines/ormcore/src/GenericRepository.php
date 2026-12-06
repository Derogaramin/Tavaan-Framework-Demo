<?php

declare(strict_types=1);

namespace Tavaan\Engines\OrmCore;

use Tavaan\Engines\Hydrator\HydratorEngine;
use Tavaan\Engines\IdentityMap\IdentityMapEngine;
use Tavaan\Engines\Repository\RepositoryContract;
use Tavaan\Exception\Infrastructure\Hydration;
use Tavaan\Orm\EntityMetadata;

/**
 * مخزن عمومی نوع‌دار — پیاده‌سازی قرارداد RepositoryContract روی OrmCore.
 *
 * از کلاس ناشناسِ قدیمی OrmCoreEngine::repository() جایگزین می‌شود (DOC-FOLLOWUP-012):
 *  - find() نخست IdentityMap را می‌پرسد، سپس DB و نمونه را در نقشه ثبت می‌کند.
 *  - findBy() limit را به MAX_LIMIT می‌چسباند و نمونه‌های هیدراته‌شده را ثبت می‌کند.
 *  - save() از متادیتای fillable برای فیلتر mass-assignment استفاده می‌کند.
 *  - with($relation) مخزن جدید با eager-load می‌سازد (loadForMany در findBy).
 *
 * @template T
 */
final class GenericRepository implements RepositoryContract
{
    /** بیشینهٔ limit در findBy — محافظت در برابر اسکن کامل جدول. */
    public const MAX_LIMIT = 1000;

    /**
     * @param list<string> $eager
     */
    public function __construct(
        private readonly OrmCoreEngine $orm,
        private readonly IdentityMapEngine $map,
        private readonly HydratorEngine $hydrator,
        private readonly EntityMetadata $meta,
        private readonly array $eager = [],
    ) {}

    public function find(int $id): ?object
    {
        $cached = $this->map->get($this->meta->table, $id);
        if ($cached !== null) {
            return $cached;
        }
        $row = $this->orm->find($this->meta->table, $id);
        if ($row === null) {
            return null;
        }
        $entity = $this->hydrator->hydrate($row, $this->meta, $this->map);
        $this->map->set($this->meta->table, $id, $entity);

        return $entity;
    }

    /** @return list<object> @param array<string, mixed> $where */
    public function findBy(array $where = [], int $limit = 100): array
    {
        $clamped = $limit > self::MAX_LIMIT ? self::MAX_LIMIT : $limit;
        $rows = $this->orm->findBy($this->meta->table, $where, $clamped);
        $entities = [];
        foreach ($rows as $row) {
            $entities[] = $this->resolve($row);
        }
        $this->applyEager($entities);

        return $entities;
    }

    /** @param object|array<string, mixed> $entity */
    public function save(object|array $entity): int|string
    {
        $row = is_array($entity) ? $entity : $this->hydrator->extract($entity, $this->meta);

        return $this->orm->persist($this->meta, $row);
    }

    public function delete(int $id): void
    {
        $this->orm->delete($this->meta->table, $id);
        $this->map->evict($this->meta->table, $id);
    }

    public function with(string $relation): RepositoryContract
    {
        if (!array_key_exists($relation, $this->meta->relationships)) {
            Hydration::raise(
                'رابطهٔ تعریف‌نشده — unknown relationship',
                ['relation' => $relation, 'known' => array_keys($this->meta->relationships)],
            );
        }

        return new self($this->orm, $this->map, $this->hydrator, $this->meta, [...$this->eager, $relation]);
    }

    /** @param array<string, mixed> $row */
    private function resolve(array $row): object
    {
        $id = (int) ($row[$this->meta->primaryKey] ?? 0);
        if ($id > 0 && $this->map->has($this->meta->table, $id)) {
            return $this->map->get($this->meta->table, $id);
        }
        $entity = $this->hydrator->hydrate($row, $this->meta, $this->map);
        if ($id > 0) {
            $this->map->set($this->meta->table, $id, $entity);
        }

        return $entity;
    }

    /** @param list<object> $entities */
    private function applyEager(array $entities): void
    {
        if ($this->eager === [] || $entities === []) {
            return;
        }
        $rm = $this->orm->relationships();
        foreach ($this->eager as $relation) {
            $spec = $this->meta->relationships[$relation] ?? null;
            if ($spec === null || $spec->type !== 'hasMany') {
                continue;
            }
            $bucket = $rm->loadForMany($entities, $spec->childTable, $spec->foreignKey);
            $this->assignRelation($entities, $relation, $bucket);
        }
    }

    /** @param list<object> $entities @param array<int, list<array<string, mixed>>> $bucket */
    private function assignRelation(array $entities, string $relation, array $bucket): void
    {
        $pk = $this->meta->primaryKey;
        foreach ($entities as $entity) {
            $pid = (int) ($entity->{$pk} ?? 0);
            if (!property_exists($entity, $relation)) {
                continue;
            }
            $entity->{$relation} = $bucket[$pid] ?? [];
        }
    }
}
