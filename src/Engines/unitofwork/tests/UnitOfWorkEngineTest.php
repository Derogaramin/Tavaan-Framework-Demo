<?php

declare(strict_types=1);

use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Database\Exceptions\DatabaseEngineException;
use Tavaan\Engines\IdentityMap\IdentityMapEngine;
use Tavaan\Engines\OrmCore\OrmCoreEngine;
use Tavaan\Engines\QueryBuilder\QueryBuilderEngine;
use Tavaan\Engines\Transaction\TransactionEngine;
use Tavaan\Engines\UnitOfWork\UnitOfWorkEngine;
use Tavaan\Engines\UnitOfWork\UnitOfWorkEngineFactory;
use Tavaan\Engines\UnitOfWork\Exceptions\UnitOfWorkEngineException;
use Tavaan\Exception\Infrastructure\Hydration;
use Tavaan\Orm\EntityMetadata;
use Tavaan\Tests\TestRunner;

class UowUser
{
    public ?int $id = null;
    public string $name = '';
    public string $role = 'guest';
}

return static function (TestRunner $t): void {
    $t->run('UnitOfWorkEngine مانیفست + کارخانه واقعی', function () use ($t): void {
        $e = UnitOfWorkEngineFactory::create();
        $t->assertInstanceOf(UnitOfWorkEngine::class, $e);
        $m = $e->manifest();
        $t->assertSame('engine.unit-of-work', $m->id);
        $t->assertSame(['engine.transaction', 'engine.identity-map', 'engine.query-builder'], $m->dependsOn);
    });

    $mk = static function (): array {
        $path = sys_get_temp_dir() . '/tavaan-uow-' . bin2hex(random_bytes(3)) . '.sqlite';
        $db = new DatabaseEngine();
        $db->register();
        $db->boot();
        $db->connect($path);
        $db->execute('CREATE TABLE "users" ("id" INTEGER PRIMARY KEY AUTOINCREMENT, "name" TEXT, "role" TEXT, "version" INTEGER DEFAULT 1)');

        return [$db, $path];
    };

    $t->run('UnitOfWork SQLi جدول رد می‌شود و جدول واقعی باقی می‌ماند (sqlite_master)', function () use ($t, $mk): void {
        [$db] = $mk();
        $evil = 'users"; DROP TABLE users; --';
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => new EntityMetadata($evil, UowUser::class, ['name']), 'evil table در متادیتا باید رد شود');
        $tables = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'");
        $t->assertSame(1, count($tables), 'جدول users نباید DROP شده باشد');
        $db->shutdown();
    });

    $t->run('UnitOfWork SQLi ستون رد می‌شود', function () use ($t, $mk): void {
        [$db] = $mk();
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => new EntityMetadata('users', UowUser::class, ['name"; DROP--']), 'evil column در fillable باید رد شود');
        $db->shutdown();
    });

    $t->run('UnitOfWork mass-assignment: کلید خارج از fillable در registerNew رد می‌شود', function () use ($t, $mk): void {
        [$db] = $mk();
        $tx = new TransactionEngine($db);
        $tx->register();
        $tx->boot();
        $map = new IdentityMapEngine();
        $map->register();
        $map->boot();
        $qb = new QueryBuilderEngine();
        $qb->register();
        $qb->boot();
        $uow = new UnitOfWorkEngine($tx, $map, $db, $qb);
        $uow->register();
        $uow->boot();
        $meta = new EntityMetadata('users', UowUser::class, ['name']);
        $t->expectException(Hydration::class, static fn (): mixed => $uow->registerNew($meta, ['name' => 'x', 'role' => 'admin']), 'role خارج از fillable باید رد شود');
        $db->shutdown();
    });

    $t->run('UnitOfWork rollback بافرها را حفظ و نقشهٔ هویت را دست‌نخورده می‌گذارد', function () use ($t, $mk): void {
        [$db] = $mk();
        $tx = new TransactionEngine($db);
        $tx->register();
        $tx->boot();
        $map = new IdentityMapEngine();
        $map->register();
        $map->boot();
        $map->set('users', 99, new \stdClass());
        $mapCountBefore = $map->count();
        $qb = new QueryBuilderEngine();
        $qb->register();
        $qb->boot();
        $uow = new UnitOfWorkEngine($tx, $map, $db, $qb);
        $uow->register();
        $uow->boot();
        $meta = new EntityMetadata('users', UowUser::class, ['name']);
        $ghost = new EntityMetadata('ghosts', UowUser::class, ['name']);
        $uow->registerNew($meta, ['name' => 'تازه']);
        $uow->registerNew($ghost, ['name' => 'ناپایدار']); // جدول ghosts وجود ندارد → شکست
        try {
            $uow->commit();
            $t->assertTrue(false, 'commit باید شکست بخورد');
        } catch (\Throwable) {
            // انتظار می‌رود
        }
        $t->assertFalse($uow->isClean(), 'بفرها باید پس از شکست حفظ شوند (retry ممکن)');
        $t->assertSame($mapCountBefore, $map->count(), 'نقشهٔ هویت نباید دست بخورد');
        $db->shutdown();
    });

    $t->run('UnitOfWork ترتیب commit: والد پیش از فرزند (FK)', function () use ($t): void {
        $path = sys_get_temp_dir() . '/tavaan-uowfk-' . bin2hex(random_bytes(3)) . '.sqlite';
        $db = new DatabaseEngine();
        $db->register();
        $db->boot();
        $db->connect($path);
        $db->execute('CREATE TABLE "parents" ("id" INTEGER PRIMARY KEY, "name" TEXT)');
        $db->execute('CREATE TABLE "children" ("id" INTEGER PRIMARY KEY, "parent_id" INTEGER REFERENCES "parents"("id"), "name" TEXT)');
        $tx = new TransactionEngine($db);
        $tx->register();
        $tx->boot();
        $map = new IdentityMapEngine();
        $map->register();
        $map->boot();
        $qb = new QueryBuilderEngine();
        $qb->register();
        $qb->boot();
        $uow = new UnitOfWorkEngine($tx, $map, $db, $qb);
        $uow->register();
        $uow->boot();
        $parentMeta = new EntityMetadata('parents', UowUser::class, ['id', 'name']);
        $childMeta = new EntityMetadata('children', UowUser::class, ['id', 'parent_id', 'name']);
        $uow->registerNew($parentMeta, ['id' => 1, 'name' => 'والد']);
        $uow->registerNew($childMeta, ['parent_id' => 1, 'name' => 'فرزند']);
        $result = $uow->commit();
        $t->assertSame(['inserted' => 2, 'updated' => 0, 'deleted' => 0], $result);
        $t->assertSame(1, count($db->query('SELECT * FROM "children"')));
        $db->shutdown();
    });

    $t->run('UnitOfWork optimistic lock: تضاد نسخه → استثنا', function () use ($t, $mk): void {
        [$db] = $mk();
        $tx = new TransactionEngine($db);
        $tx->register();
        $tx->boot();
        $map = new IdentityMapEngine();
        $map->register();
        $map->boot();
        $qb = new QueryBuilderEngine();
        $qb->register();
        $qb->boot();
        $uow = new UnitOfWorkEngine($tx, $map, $db, $qb);
        $uow->register();
        $uow->boot();
        $db->execute('INSERT INTO "users" ("name", "version") VALUES (?, ?)', ['x', 5]);
        $id = (int) $db->lastInsertId();
        $meta = new EntityMetadata('users', UowUser::class, ['name']);
        $uow->registerDirty($meta, $id, ['name' => 'y'], 99); // نسخهٔ اشتباه → 0 affected
        $t->expectException(UnitOfWorkEngineException::class, static fn (): mixed => $uow->commit(), 'تضاد قفل خوش‌بینانه باید استثنا دهد');
        $db->shutdown();
    });
};
