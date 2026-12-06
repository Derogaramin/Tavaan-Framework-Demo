<?php

declare(strict_types=1);

namespace Tavaan\Engines\Repository;

/**
 * قرارداد مخزن نوع‌دار — قرارداد کمینه برای find/findBy/save/delete/with.
 *
 * پیاده‌سازی مرجع: Tavaan\Engines\OrmCore\GenericRepository (گروه ۵ — بازنویسی کامل
 * OrmCore، DOC-FOLLOWUP-012 resolved) که IdentityMap + fillable + eager-load را روی
 * OrmCoreEngine اعمال می‌کند. RepositoryEngine::for یک پاس‌دهندهٔ خالص به این قرارداد است.
 * @template T
 */
interface RepositoryContract
{
    /** @return ?object */
    public function find(int $id): ?object;

    /** @return list<object> @param array<string, mixed> $where */
    public function findBy(array $where = [], int $limit = 100): array;

    /** @param object|array<string, mixed> $entity */
    public function save(object|array $entity): int|string;

    public function delete(int $id): void;

    /** مخزن جدید با eager-load رابطهٔ نام‌برده (چندباره). */
    public function with(string $relation): RepositoryContract;
}
