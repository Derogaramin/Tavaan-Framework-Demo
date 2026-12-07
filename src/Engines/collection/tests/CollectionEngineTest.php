<?php

declare(strict_types=1);

use Tavaan\Engines\Collection\CollectionEngine;
use Tavaan\Engines\Collection\CollectionEngineFactory;
use Tavaan\Exception\Infrastructure\Hydration;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('CollectionEngine مانیفست + dependsOn []', function () use ($t): void {
        $e = CollectionEngineFactory::create();
        $t->assertSame('engine.collection', $e->manifest()->id);
        $t->assertSame([], $e->manifest()->dependsOn);
    });

    $t->run('ArrayAccess: $col[0] اولین عنصر را برمی‌گرداند (بدون استثنا)', function () use ($t): void {
        $col = (new CollectionEngine())->make(['a', 'b', 'c']);
        $t->assertSame('a', $col[0]);
        $t->assertSame('c', $col[2]);
        $t->assertNull($col[99], 'offset خارج محدوده null برمی‌گرداند');
        $t->assertTrue(isset($col[0]));
        $t->assertFalse(isset($col[99]));
    });

    $t->run('ArrayAccess immutable: $col[0]=x → Hydration', function () use ($t): void {
        $col = (new CollectionEngine())->make(['a', 'b']);
        $t->expectException(Hydration::class, static function () use ($col): void {
            $col[0] = 'x';
        }, 'مجموعه تغییرناپذیر است');
        $t->expectException(Hydration::class, static function () use ($col): void {
            unset($col[0]);
        }, 'unset باید استثنا بدهد');
    });

    $t->run('JsonSerializable: json_encode آرایهٔ معتبر JSON', function () use ($t): void {
        $col = (new CollectionEngine())->make(['a', 'b', 'c']);
        $t->assertSame('["a","b","c"]', json_encode($col));
    });

    $t->run('toArray copy: تغییر خروجی بر count/first بعدی اثر ندارد', function () use ($t): void {
        $col = (new CollectionEngine())->make(['a', 'b', 'c']);
        $arr = $col->toArray();
        $arr[] = 'LEAKED';
        $arr[0] = 'MUTATED';
        $t->assertSame(3, $col->count(), 'count نباید تغییر کند');
        $t->assertSame('a', $col->first(), 'first نباید تغییر کند');
    });

    $t->run('map reindex: اندیس‌های متوالی ۰،۱،۲', function () use ($t): void {
        $col = (new CollectionEngine())->make([10, 20, 30]);
        $doubled = $col->map(static fn (int $v): int => $v * 2);
        $arr = $doubled->toArray();
        $t->assertSame([0, 1, 2], array_keys($arr), 'map باید اندیس‌ها را بازنمونه کند');
        $t->assertSame([20, 40, 60], array_values($arr));
    });

    $t->run('filter reindex + IteratorAggregate/Countable', function () use ($t): void {
        $col = (new CollectionEngine())->make([1, 2, 3, 4]);
        $evens = $col->filter(static fn (int $v): bool => $v % 2 === 0);
        $t->assertSame([0, 1], array_keys($evens->toArray()));
        $t->assertSame(2, $evens->count());
        $items = [];
        foreach ($col as $v) {
            $items[] = $v;
        }
        $t->assertSame([1, 2, 3, 4], $items);
    });

    $t->run('empty edge cases: first/last null، count 0، toArray []', function () use ($t): void {
        $col = (new CollectionEngine())->make([]);
        $t->assertSame(0, $col->count());
        $t->assertNull($col->first());
        $t->assertNull($col->last());
        $t->assertSame([], $col->toArray());
        $t->assertSame('[]', json_encode($col));
    });

    $t->run('سازنده نرمال‌سازی: اندیس‌های غیرمتوالی → فهرست ۰،۱،۲', function () use ($t): void {
        $col = (new CollectionEngine())->make([5 => 'a', 10 => 'b']);
        $t->assertSame(['a', 'b'], $col->toArray());
        $t->assertSame(2, $col->count());
    });
};
