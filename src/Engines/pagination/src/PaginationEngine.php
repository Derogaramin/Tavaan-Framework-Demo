<?php

declare(strict_types=1);

namespace Tavaan\Engines\Pagination;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Database\Quoter;
use Tavaan\Engines\QueryBuilder\QueryBuilderEngine;

/**
 * موتور ۱۱۴ — Pagination: صفحه‌بندی (phase 360، orm).
 *
 * بازنویسی کامل (DOC-FOLLOWUP-013، گروه ۵b):
 *  - **رفع DoS (HIGH)**: MAX_PER_PAGE=100 سقف در paginate/limitOffset/paginateQuery
 *    (page=1, perPage=1_000_000 → perPage===100) — نمی‌تواند کل جدول را بازگرداند.
 *  - paginateQuery(QueryBuilder, Database): مسیر DB واقعی — SELECT با LIMIT/OFFSET
 *    نوع‌دار از QueryBuilder + COUNT(*) با Quoter (mirrors OrmCore::buildSelect).
 *  - همان شمای ۷-کلیدی paginate(): {items, page, perPage, total, pages, from, to}.
 *
 * dependsOn: [engine.query-builder, engine.database] (هر دو توسط paginateQuery استفاده می‌شوند).
 *
 * @return array{items:list<mixed>, page:int, perPage:int, total:int, pages:int, from:int, to:int}
 */
final class PaginationEngine extends AbstractEngine
{
    private const MAX_PER_PAGE = 100;

    /**
     * صفحه‌بندی درون‌حافظه‌ای یک آرایه.
     *
     * @param list<mixed> $items
     * @return array{items:list<mixed>, page:int, perPage:int, total:int, pages:int, from:int, to:int}
     */
    public function paginate(array $items, int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = $this->clampPerPage($perPage);
        $total = count($items);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        $offset = ($page - 1) * $perPage;
        $slice = array_slice($items, $offset, $perPage);

        return [
            'items' => array_values($slice),
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'pages' => $pages,
            'from' => $total === 0 ? 0 : $offset + 1,
            'to' => $offset + count($slice),
        ];
    }

    /** LIMIT/OFFSET برای SQL (با clamp). @return array{limit:int, offset:int} */
    public function limitOffset(int $page, int $perPage): array
    {
        $page = max(1, $page);
        $perPage = $this->clampPerPage($perPage);

        return ['limit' => $perPage, 'offset' => ($page - 1) * $perPage];
    }

    /**
     * صفحه‌بندی DB واقعی: SELECT با LIMIT/OFFSET + COUNT(*) با Quoter.
     *
     * @param array<string, mixed> $where
     * @return array{items:list<mixed>, page:int, perPage:int, total:int, pages:int, from:int, to:int}
     */
    public function paginateQuery(QueryBuilderEngine $qb, DatabaseEngine $db, string $table, int $page = 1, int $perPage = 15, array $where = []): array
    {
        $page = max(1, $page);
        $perPage = $this->clampPerPage($perPage);
        [$total, $offset] = $this->countAndOffset($qb, $db, $table, $where, $page, $perPage);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        $offset = ($page - 1) * $perPage;
        $items = $this->selectPage($qb, $db, $table, $where, $perPage, $offset);

        return [
            'items' => array_values($items),
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'pages' => $pages,
            'from' => $total === 0 ? 0 : $offset + 1,
            'to' => $offset + count($items),
        ];
    }

    private function clampPerPage(int $perPage): int
    {
        return max(1, min($perPage, self::MAX_PER_PAGE));
    }

    /** @param array<string, mixed> $where @return array{int, int} [total, offset] */
    private function countAndOffset(QueryBuilderEngine $qb, DatabaseEngine $db, string $table, array $where, int $page, int $perPage): array
    {
        unset($qb);
        $sql = 'SELECT COUNT(*) AS cnt FROM ' . Quoter::quote($table);
        $params = [];
        $hasWhere = false;
        foreach ($where as $column => $value) {
            $sql .= ($hasWhere ? ' AND' : ' WHERE') . ' ' . Quoter::quote($column) . ' = ?';
            $params[] = $value;
            $hasWhere = true;
        }
        $rows = $db->query($sql, $params);
        $total = (int) ($rows[0]['cnt'] ?? 0);

        return [$total, ($page - 1) * $perPage];
    }

    /** @param array<string, mixed> $where @return list<array<string, mixed>> */
    private function selectPage(QueryBuilderEngine $qb, DatabaseEngine $db, string $table, array $where, int $perPage, int $offset): array
    {
        $qb->reset()->select(['*'])->from($table);
        foreach ($where as $column => $value) {
            $qb->where($column, '=', $value);
        }
        $qb->limit($perPage, $offset);
        $built = $qb->toSelect();

        return $db->query($built['sql'], $built['params']);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.pagination',
            version: '0.1.0',
            name: 'Pagination',
            persianName: 'صفحه‌بندی',
            layer: 2,
            phase: 360,
            group: 'orm',
            dependsOn: ['engine.query-builder', 'engine.database'],
        );
    }
}
