<?php

declare(strict_types=1);

use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Pagination\PaginationEngine;
use Tavaan\Engines\Pagination\PaginationEngineFactory;
use Tavaan\Engines\QueryBuilder\QueryBuilderEngine;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('PaginationEngine مانیفست + dependsOn اصلاح‌شده', function () use ($t): void {
        $e = PaginationEngineFactory::create();
        $t->assertSame('engine.pagination', $e->manifest()->id);
        $t->assertSame(['engine.query-builder', 'engine.database'], $e->manifest()->dependsOn);
    });

    $t->run('perPage cap (DoS): paginate با perPage=1_000_000 → 100', function () use ($t): void {
        $pager = new PaginationEngine();
        $page = $pager->paginate(range(1, 200), 1, 1_000_000);
        $t->assertSame(100, $page['perPage'], 'perPage باید به MAX_PER_PAGE=100 چسبیده شود');
        $t->assertSame(100, count($page['items']));
        $t->assertSame(200, $page['total']);
    });

    $t->run('limitOffset هم clamp می‌شود', function () use ($t): void {
        $pager = new PaginationEngine();
        $lo = $pager->limitOffset(2, 1_000_000);
        $t->assertSame(100, $lo['limit']);
        $t->assertSame(100, $lo['offset']);
    });

    $t->run('page=0/-1 → page 1؛ over-page → آخرین صفحه', function () use ($t): void {
        $pager = new PaginationEngine();
        $zero = $pager->paginate(range(1, 25), 0, 10);
        $t->assertSame(1, $zero['page']);
        $neg = $pager->paginate(range(1, 25), -1, 10);
        $t->assertSame(1, $neg['page']);
        $over = $pager->paginate(range(1, 25), 99, 10);
        $t->assertSame(3, $over['page'], 'صفحهٔ بیش از حد باید به آخرین صفحه برود');
    });

    $fresh = static function (): array {
        $path = sys_get_temp_dir() . '/tavaan-page-' . bin2hex(random_bytes(3)) . '.sqlite';
        $db = new DatabaseEngine();
        $db->register();
        $db->boot();
        $db->connect($path);
        $db->execute('CREATE TABLE "posts" ("id" INTEGER PRIMARY KEY AUTOINCREMENT, "title" TEXT, "status" TEXT)');
        for ($i = 1; $i <= 25; $i++) {
            $db->execute('INSERT INTO "posts" ("title", "status") VALUES (?, ?)', ['t' . $i, $i % 2 === 0 ? 'draft' : 'published']);
        }

        return [$db, $path];
    };

    $t->run('paginateQuery DB path: SELECT + COUNT، شمای ۷-کلیدی، perPage clamp', function () use ($t, $fresh): void {
        [$db] = $fresh();
        $qb = new QueryBuilderEngine();
        $pager = new PaginationEngine();
        $page = $pager->paginateQuery($qb, $db, 'posts', 1, 10);
        $t->assertSame(['items', 'page', 'perPage', 'total', 'pages', 'from', 'to'], array_keys($page), 'شمای ۷-کلیدی');
        $t->assertSame(10, count($page['items']));
        $t->assertSame(25, $page['total']);
        $t->assertSame(3, $page['pages']);
        $t->assertSame(1, $page['page']);
        $t->assertSame(10, $page['perPage']);
        $t->assertSame(1, $page['from']);
        $t->assertSame(10, $page['to']);
    });

    $t->run('paginateQuery با where + perPage clamp + page 2', function () use ($t, $fresh): void {
        [$db] = $fresh();
        $qb = new QueryBuilderEngine();
        $pager = new PaginationEngine();
        $page = $pager->paginateQuery($qb, $db, 'posts', 2, 1_000_000, ['status' => 'draft']);
        $t->assertSame(100, $page['perPage'], 'perPage باید clamp شود');
        $t->assertSame(12, $page['total'], 'تعداد draft ها = ۱۲');
        $t->assertSame(1, $page['pages'], '۱۲ در perPage=100 → ۱ صفحه');
        $t->assertSame(1, $page['page'], 'صفحهٔ ۲ بیش از حد → صفحهٔ ۱');
    });

    $t->run('paginateQuery جدول خالی: total=0، items=[]، pages=1، from=0', function () use ($t, $fresh): void {
        [, $path] = $fresh();
        $db = new DatabaseEngine();
        $db->register();
        $db->boot();
        $db->connect($path);
        $db->execute('CREATE TABLE "empty" ("id" INTEGER PRIMARY KEY AUTOINCREMENT, "v" TEXT)');
        $qb = new QueryBuilderEngine();
        $pager = new PaginationEngine();
        $page = $pager->paginateQuery($qb, $db, 'empty', 1, 15);
        $t->assertSame(0, $page['total']);
        $t->assertSame([], $page['items']);
        $t->assertSame(1, $page['pages']);
        $t->assertSame(0, $page['from']);
    });
};
