<?php

declare(strict_types=1);

namespace Tavaan\Engines\Repository;

/**
 * قرارداد مخزن نوع‌دار — قرارداد کمینه برای find/findBy/save/delete.
 *
 * پیاده‌سازی فعلی: کلاس ناشناس در OrmCoreEngine::repository() (جراحی کمینه گروه ۵).
 * @template T
 */
interface RepositoryContract
{
    /** @return ?object */
    public function find(int $id): ?object;

    /** @return list<object> @param array<string, mixed> $where */
    public function findBy(array $where = [], int $limit = 100): array;

    /** @param object|array<string, mixed> $entity */
    public function save(object|array $entity): int;

    public function delete(int $id): void;
}
