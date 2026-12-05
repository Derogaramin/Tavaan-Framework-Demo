<?php

declare(strict_types=1);

namespace Tavaan\Engines\Pagination;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Transaction\TransactionEngine;

/**
 * موتور ۱۱۴ — Pagination: صفحه‌بندی (phase 360، orm).
 *
 * @return array{items:list<mixed>, page:int, perPage:int, total:int, pages:int, from:int, to:int}
 */
final class PaginationEngine extends AbstractEngine
{
    public function paginate(array $items, int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, $perPage);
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

    /** LIMIT/OFFSET برای SQL. @return array{limit:int, offset:int} */
    public function limitOffset(int $page, int $perPage): array
    {
        $page = max(1, $page);

        return ['limit' => max(1, $perPage), 'offset' => ($page - 1) * max(1, $perPage)];
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.pagination', version: '0.1.0', name: 'Pagination', persianName: 'صفحه‌بندی', layer: 2, phase: 360, group: 'orm', dependsOn: ['engine.query-builder']);
    }
}
