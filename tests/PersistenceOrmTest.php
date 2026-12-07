<?php

declare(strict_types=1);

use Tavaan\Engines\Collection\CollectionEngine;
use Tavaan\Engines\Dto\DtoEngine;
use Tavaan\Domain\DtoSchema;
use Tavaan\Engines\EntityFactory\EntityFactoryEngine;
use Tavaan\Engines\Hydrator\HydratorEngine;
use Tavaan\Engines\IdentityMap\IdentityMapEngine;
use Tavaan\Engines\LazyProxy\LazyProxyEngine;
use Tavaan\Engines\OrmCore\OrmCoreEngine;
use Tavaan\Engines\Pagination\PaginationEngine;
use Tavaan\Engines\RelationshipManager\RelationshipManagerEngine;
use Tavaan\Engines\SoftDelete\SoftDeleteEngine;
use Tavaan\Engines\Timestampable\TimestampableEngine;
use Tavaan\Engines\UnitOfWork\UnitOfWorkEngine;
use Tavaan\Engines\ConnectionPool\ConnectionPoolEngine;
use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Migration\MigrationEngine;
use Tavaan\Engines\QueryBuilder\QueryBuilderEngine;
use Tavaan\Engines\SchemaBuilder\SchemaBuilderEngine;
use Tavaan\Engines\SchemaBuilder\ColumnSpec;
use Tavaan\Engines\SchemaBuilder\ColumnType;
use Tavaan\Engines\Seeder\SeederEngine;
use Tavaan\Engines\Migration\Migration;
use Tavaan\Exception\Infrastructure\IdentityMap as IdentityMapConflict;
use Tavaan\Engines\Transaction\TransactionEngine;
use Tavaan\Orm\EntityMetadata;
use Tavaan\Kernel\Boot;
use Tavaan\Tests\TestRunner;

/** موجودیت آزمونی با پراپرتی‌های عمومی. */
class TestUserEntity
{
    public ?int $id = null;
    public string $name = '';
    public string $email = '';
    public ?string $deleted_at = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;
}

return static function (TestRunner $t): void {
    $dbPath = sys_get_temp_dir() . '/tavaan-orm-' . bin2hex(random_bytes(3)) . '.sqlite';

    // ۱) Database: اتصال واقعی + پرس‌وجوی پارامتری
    $t->run('موتور Database اتصال SQLite واقعی و پرس‌وجوی پارامتری دارد', function () use ($t, $dbPath): void {
        $db = new DatabaseEngine();
        $db->register();
        $db->boot();
        $t->assertFalse($db->isConnected());
        $db->connect($dbPath);
        $t->assertTrue($db->isConnected());
        $db->execute('CREATE TABLE "t" ("id" INTEGER PRIMARY KEY AUTOINCREMENT, "v" TEXT)');
        $db->execute('INSERT INTO "t" ("v") VALUES (?)', ['اول']);
        $db->execute('INSERT INTO "t" ("v") VALUES (?)', ['دوم']);
        $rows = $db->query('SELECT * FROM "t" WHERE "v" = ?', ['دوم']);
        $t->assertSame('دوم', $rows[0]['v']);
        $t->assertTrue($db->lastInsertId() >= 1);
        $db->shutdown();
    });

    // ۲) Query Builder: SQL تولیدی صحیح و رفت‌وبرگشت واقعی
    $t->run('موتور Query Builder SQL پارامتری درست می‌سازد', function () use ($t): void {
        $qb = new QueryBuilderEngine();
        $qb->register();
        $qb->boot();
        $select = $qb->reset()->select(['id', 'name'])->from('users')->where('active', '=', 1)->orderBy('name', 'DESC')->limit(10, 20)->toSelect();
        $t->assertSame('SELECT "id", "name" FROM "users" WHERE "active" = ? ORDER BY "name" DESC LIMIT 10 OFFSET 20', $select['sql']);
        $t->assertSame([1], $select['params']);
        $insert = $qb->toInsert('users', ['name' => 'علی', 'email' => 'a@b.c']);
        $t->assertSame('INSERT INTO "users" ("name", "email") VALUES (?, ?)', $insert['sql']);
        $t->assertSame(['علی', 'a@b.c'], $insert['params']);
        $update = $qb->toUpdate('users', ['email' => 'new@x.y'], ['id' => 3]);
        $t->assertSame('UPDATE "users" SET "email" = ? WHERE "id" = ?', $update['sql']);
        $delete = $qb->toDelete('users', ['id' => 3]);
        $t->assertSame('DELETE FROM "users" WHERE "id" = ?', $delete['sql']);
        $qb->shutdown();
    });

    // ۳) Schema + Migration: اجرای یک‌بار مهاجرت + ستون‌ها
    $t->run('Schema Builder و Migration مهاجرت را فقط یک‌بار اجرا می‌کنند', function () use ($t, $dbPath): void {
        $db = new DatabaseEngine();
        $db->register();
        $db->boot();
        $db->connect($dbPath);
        $schema = new SchemaBuilderEngine($db);
        $schema->register();
        $schema->boot();
        $schema->createTable('users', [
            new ColumnSpec('id', ColumnType::INTEGER, nullable: false, primary: true),
            new ColumnSpec('name', ColumnType::TEXT, nullable: false),
            new ColumnSpec('email', ColumnType::TEXT),
            new ColumnSpec('deleted_at', ColumnType::TEXT),
            new ColumnSpec('created_at', ColumnType::TEXT),
            new ColumnSpec('updated_at', ColumnType::TEXT),
        ]);
        $t->assertTrue($schema->hasTable('users'));
        $t->assertFalse($schema->hasTable('ghost'));
        $t->assertTrue(in_array('name', $schema->columns('users'), true));

        $tx = new Tavaan\Engines\Transaction\TransactionEngine($db);
        $tx->register();
        $tx->boot();
        $migration = new MigrationEngine($db, $tx);
        $migration->register();
        $migration->boot();
        $calls = 0;
        $first = $migration->run([new Migration(
            'create-posts',
            up: static function (DatabaseEngine $d) use (&$calls): void {
                $calls++;
                $d->execute('CREATE TABLE "posts" ("id" INTEGER PRIMARY KEY, "user_id" INTEGER, "title" TEXT)');
            },
            down: static function (DatabaseEngine $d): void {
                $d->execute('DROP TABLE IF EXISTS "posts"');
            },
        )]);
        $second = $migration->run([new Migration(
            'create-posts',
            up: static function (DatabaseEngine $d) use (&$calls): void {
                $calls++;
            },
            down: static function (DatabaseEngine $d): void {},
        )]);
        $t->assertSame(['create-posts'], $first);
        $t->assertSame([], $second, 'اجرای دوم باید رد شود');
        $t->assertSame(1, $calls);
        $t->assertSame(['create-posts'], $migration->applied());
        $tx->shutdown();
        $db->shutdown();
    });

    // ۴) Transaction: commit و rollback واقعی
    $t->run('موتور Transaction بازگردانی واقعی دارد', function () use ($t, $dbPath): void {
        $db = new DatabaseEngine();
        $db->register();
        $db->boot();
        $db->connect($dbPath);
        $db->execute('CREATE TABLE IF NOT EXISTS "tx" ("v" TEXT)');
        $tx = new Tavaan\Engines\Transaction\TransactionEngine($db);
        $tx->register();
        $tx->boot();

        $tx->run(static function () use ($db): void {
            $db->execute('INSERT INTO "tx" ("v") VALUES (?)', ['ماندگار']);
        });
        $t->assertSame(1, count($db->query('SELECT * FROM "tx"')));

        try {
            $tx->run(static function () use ($db): void {
                $db->execute('INSERT INTO "tx" ("v") VALUES (?)', ['ناپایدار']);
                throw new \RuntimeException('شبیه‌سازی شکست');
            });
            $t->assertTrue(false, 'باید استثنا منتشر می‌شد');
        } catch (\RuntimeException) {
            // انتظار می‌رود
        }
        $t->assertSame(1, count($db->query('SELECT * FROM "tx"')), 'ردیف تراکنش شکسته باید بازگردانی شده باشد');
        $tx->shutdown();
        $db->shutdown();
    });

    // ۵) Pool + Seeder
    $t->run('استخر اتصال و بذرکار سبز هستند', function () use ($t, $dbPath): void {
        $db = new DatabaseEngine();
        $db->register();
        $db->boot();
        $db->connect($dbPath);
        $pool = new ConnectionPoolEngine($db, 2);
        $pool->register();
        $pool->boot();
        $a = $pool->acquire();
        $b = $pool->acquire();
        $t->assertSame(2, $pool->borrowedCount());
        $pool->release($a);
        $t->assertSame(1, $pool->idleCount());
        $c = $pool->acquire(); // از حالت بیکار استفاده می‌کند
        $t->assertSame(0, $pool->idleCount());
        $t->expectException(\Tavaan\Exception\Infrastructure\Connection::class, static function () use ($pool): void {
            $pool->acquire();
        }, 'سقف استخر باید رعایت شود');
        $pool->release($b);
        $pool->release($c);
        $pool->shutdown();

        $seeder = new SeederEngine($db);
        $seeder->register();
        $seeder->boot();
        $result = $seeder->seed('users', [
            ['name' => 'کاربر یک', 'email' => 'u1@tavaan.local'],
            ['name' => 'کاربر دو', 'email' => 'u2@tavaan.local'],
        ]);
        $t->assertSame(2, $result['inserted']);
        $t->assertSame(2, count($db->query('SELECT * FROM "users"')));
        $seeder->shutdown();
        $db->shutdown();
    });

    // ۶) ORM: Hydrator + OrmCore + IdentityMap + Repository
    $t->run('ORM Core، Hydrator و Repository رفت‌وبرگشت کامل دارند', function () use ($t, $dbPath): void {
        $db = new DatabaseEngine();
        $db->register();
        $db->boot();
        $db->connect($dbPath);
        $orm = new OrmCoreEngine($db);
        $orm->register();
        $orm->boot();
        $hydrator = new HydratorEngine();
        $hydrator->register();
        $hydrator->boot();
        $meta = new EntityMetadata(
            table: 'users',
            class: TestUserEntity::class,
            fillable: ['id', 'name', 'email', 'deleted_at', 'created_at', 'updated_at'],
        );
        $orm->registerMetadata(TestUserEntity::class, $meta);

        $id = (int) $orm->persist($meta, ['name' => 'مریم', 'email' => 'm@tavaan.local']);
        $row = $orm->find('users', $id);
        $t->assertSame('مریم', $row['name'] ?? null);

        $user = $hydrator->hydrate($row, $meta);
        $t->assertTrue($user instanceof TestUserEntity);
        $t->assertSame($id, $user->id);
        $t->assertSame('مریم', $user->name);
        $extracted = $hydrator->extract($user, $meta);
        $t->assertSame($row['email'], $extracted['email']);
        $t->assertFalse(array_key_exists('passwordHash', $extracted), 'extract نباید خصوصی‌ها را نشت دهد');

        $map = new IdentityMapEngine();
        $map->register();
        $map->boot();
        $repoOrm = new OrmCoreEngine($db, $hydrator, $map);
        $repoOrm->register();
        $repoOrm->boot();
        $repoOrm->registerMetadata(TestUserEntity::class, $meta);
        $repo = $repoOrm->repository($meta);
        $found = $repo->find($id);
        $t->assertTrue($found instanceof TestUserEntity && $found->email === 'm@tavaan.local');
        $t->assertTrue($repo->find($id) === $found, 'IdentityMap باید همان نمونه را برگرداند');
        $newId = $repo->save(['name' => 'سارا', 'email' => 's@tavaan.local']);
        $t->assertTrue((int) $newId > 0);
        $all = $repo->findBy([]);
        $t->assertTrue(count($all) >= 2);
        $orm->shutdown();
        $repoOrm->shutdown();
        $db->shutdown();
    });

    // ۷) IdentityMap: یکتایی نمونه و تشخیص تضاد
    $t->run('نقشهٔ هویت یکتایی نمونه را تضمین و تضاد را رد می‌کند', function () use ($t): void {
        $map = new IdentityMapEngine();
        $map->register();
        $map->boot();
        $u1 = new TestUserEntity();
        $u1->id = 1;
        $u1->name = 'یک';
        $map->set('users', 1, $u1);
        $t->assertTrue($map->get('users', 1) === $u1);
        $t->assertSame(1, $map->count());
        $t->assertNull($map->get('users', 2));
        $t->expectException(IdentityMapConflict::class, static function () use ($map, $u1): void {
            $map->set('users', 1, new TestUserEntity());
        }, 'نمونهٔ متفاوت با کلید یکسان باید رد شود');
        $map->remove('users', 1);
        $t->assertSame(0, $map->count());
        $map->shutdown();
    });

    // ۸) Unit of Work: commit دسته‌ای در تراکنش
    $t->run('واحد کار درج/ویرایش/حذف را دسته‌ای اعمال می‌کند', function () use ($t, $dbPath): void {
        $db = new DatabaseEngine();
        $db->register();
        $db->boot();
        $db->connect($dbPath);
        $tx = new Tavaan\Engines\Transaction\TransactionEngine($db);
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

        $meta = new EntityMetadata('users', TestUserEntity::class, ['id', 'name', 'email']);
        $t->assertTrue($uow->isClean());
        $db->execute('INSERT INTO "users" ("name", "email") VALUES (?, ?)', ['اولیه', 'o@tavaan.local']);
        $firstId = (int) $db->lastInsertId();

        $uow->registerNew($meta, ['name' => 'تازه', 'email' => 'n@tavaan.local']);
        $uow->registerDirty($meta, $firstId, ['name' => 'ویراسته', 'email' => 'e@tavaan.local']);
        $t->assertFalse($uow->isClean());

        $result = $uow->commit();
        $t->assertSame(['inserted' => 1, 'updated' => 1, 'deleted' => 0], $result);
        $t->assertTrue($uow->isClean());

        $uow->registerRemoved('users', $firstId);
        $uow->commit();
        $t->assertNull($db->query('SELECT * FROM "users" WHERE "id" = ?', [$firstId])[0] ?? null);
        $tx->shutdown();
        $map->shutdown();
        $uow->shutdown();
        $db->shutdown();
    });

    // ۹) روابط + پروکسی تنبل + حذف نرم + مهر زمانی
    $t->run('روابط، پروکسی تنبل، حذف نرم و مهر زمانی سبز هستند', function () use ($t, $dbPath): void {
        $db = new DatabaseEngine();
        $db->register();
        $db->boot();
        $db->connect($dbPath);
        $db->execute('INSERT INTO "users" ("name", "email") VALUES (?, ?)', ['والد', 'p@tavaan.local']);
        $parentId = (int) $db->lastInsertId();
        $db->execute('INSERT INTO "posts" ("user_id", "title") VALUES (?, ?)', [$parentId, 'نوشتهٔ یک']);
        $db->execute('INSERT INTO "posts" ("user_id", "title") VALUES (?, ?)', [$parentId, 'نوشتهٔ دو']);

        $rel = new RelationshipManagerEngine(new OrmCoreEngine($db));
        $rel->register();
        $rel->boot();
        $children = $rel->hasMany('posts', 'user_id', $parentId);
        $t->assertSame(2, count($children));
        $t->assertSame('نوشتهٔ یک', $rel->hasOne('posts', 'user_id', $parentId)['title']);
        $t->assertSame(2, $rel->countChildren('posts', 'user_id', $parentId));

        $lazy = new LazyProxyEngine();
        $lazy->register();
        $lazy->boot();
        $proxy = $lazy->proxy(static fn (): object => (object) ['heavy' => 'محاسبهٔ سنگین']);
        $t->assertFalse($proxy->isLoaded(), 'پیش از دسترسی نباید بارگذاری شود');
        $t->assertSame('محاسبهٔ سنگین', $proxy->heavy);
        $t->assertTrue($proxy->isLoaded());

        $soft = new SoftDeleteEngine();
        $soft->register();
        $soft->boot();
        $rows = [['id' => 1, 'name' => 'زنده'], ['id' => 2, 'name' => 'حذف‌شده', 'deleted_at' => date('c')]];
        $t->assertSame(1, count($soft->activeOnly($rows)));
        $marked = $soft->markDeleted(['id' => 1]);
        $t->assertTrue($soft->isDeleted($marked));
        $restored = $soft->restore($marked);
        $t->assertFalse($soft->isDeleted($restored));

        $ts = new TimestampableEngine();
        $ts->register();
        $ts->boot();
        $stamped = $ts->stampCreating(['name' => 'تازه']);
        $t->assertTrue(isset($stamped['created_at'], $stamped['updated_at']));
        $stamped2 = $ts->stampUpdating($stamped);
        $t->assertTrue($stamped2['updated_at'] >= $stamped['updated_at']);

        $db->shutdown();
    });

    // ۱۰) Collection + Pagination + DTO + EntityFactory
    $t->run('مجموعه، صفحه‌بندی، DTO تغییرناپذیر و کارخانهٔ موجودیت سبز هستند', function () use ($t): void {
        $col = (new CollectionEngine())->make([1, 2, 3, 4, 5]);
        $even = $col->filter(static fn ($v): bool => $v % 2 === 0);
        $t->assertSame([2, 4], $even->toArray());
        $doubled = $col->map(static fn ($v): int => $v * 2);
        $t->assertSame(10, $doubled->last());
        $t->assertSame(1, $col->first());
        $t->assertSame(5, $col->count());

        $pager = new PaginationEngine();
        $items = range(1, 25);
        $page = $pager->paginate($items, 2, 10);
        $t->assertSame([11, 12, 13, 14, 15, 16, 17, 18, 19, 20], $page['items']);
        $t->assertSame(3, $page['pages']);
        $t->assertSame(11, $page['from']);
        $t->assertSame(20, $page['to']);
        $over = $pager->paginate($items, 99, 10);
        $t->assertSame(3, $over['page'], 'صفحهٔ بیش از حد باید به آخرین صفحه برود');

        $dto = (new DtoEngine())->make(['name' => 'توان', 'version' => 1], new DtoSchema(['name', 'version']));
        $t->assertSame('توان', $dto->name);
        $t->expectException(\Tavaan\Exception\Infrastructure\Hydration::class, static function () use ($dto): void {
            $dto->missing;
        }, 'فیلد غایب باید استثنا بدهد');
        $t->expectException(\Tavaan\Exception\Infrastructure\Hydration::class, static function () use ($dto): void {
            $dto->name = 'دگرگون';
        }, 'DTO باید تغییرناپذیر باشد');

        $efHydrator = new HydratorEngine();
        $efHydrator->register();
        $efHydrator->boot();
        $factory = new EntityFactoryEngine($efHydrator);
        $efMeta = new EntityMetadata('users', TestUserEntity::class, ['name', 'email']);
        $entity = $factory->create($efMeta, ['name' => 'کاربر'], ['email' => 'default@tavaan.local']);
        $t->assertSame('کاربر', $entity->name);
        $t->assertSame('default@tavaan.local', $entity->email);
    });

    // ۱۱) تست یکپارچه: بوت کامل پشته با موتورهای گام ۴
    $t->run('بوت یکپارچهٔ پشته با موتورهای ماندگاری و ORM سبز است', function () use ($t): void {
        $stack = tavaanTestStack();
        $count = count($stack);
        $boot = new Boot($stack);
        $order = $boot->resolveOrder();
        $pos = array_flip($order);
        $t->assertTrue($pos['engine.database'] < $pos['engine.orm-core']);
        $t->assertTrue($pos['engine.orm-core'] < $pos['engine.repository']);
        $t->assertTrue($pos['engine.transaction'] < $pos['engine.unit-of-work']);
        $boot->boot();
        $t->assertTrue($boot->isHealthy(), 'پشتهٔ ' . $count . ' موتوری باید سالم باشد');
        $boot->shutdown();
    });

    // ۱۲) S-1 regression: هم‌نمونه‌سازی نقشهٔ هویت بین OrmCore و UnitOfWork
    $t->run('S-1: OrmCore و UnitOfWork نقشهٔ هویت اشتراکی دارند (cross-eviction)', function () use ($t): void {
        $stack = tavaanTestStack();
        $boot = new Boot($stack);
        $boot->boot();
        $t->assertTrue($boot->isHealthy(), 'پشته باید سالم باشد');

        /** @var DatabaseEngine $db */
        $db = $stack['engine.database'];
        $path = sys_get_temp_dir() . '/tavaan-s1-' . bin2hex(random_bytes(3)) . '.sqlite';
        $db->connect($path);
        $db->execute('CREATE TABLE "users" ("id" INTEGER PRIMARY KEY AUTOINCREMENT, "name" TEXT, "email" TEXT)');

        /** @var OrmCoreEngine $orm */
        $orm = $stack['engine.orm-core'];
        /** @var UnitOfWorkEngine $uow */
        $uow = $stack['engine.unit-of-work'];
        /** @var IdentityMapEngine $map */
        $map = $stack['engine.identity-map'];

        $meta = new EntityMetadata('users', TestUserEntity::class, ['id', 'name', 'email']);
        $orm->registerMetadata(TestUserEntity::class, $meta);

        // درج یک ردیف
        $id = (int) $orm->persist($meta, ['name' => 'نگار', 'email' => 'n@x.local']);
        $t->assertTrue($id > 0, 'درج اولیه باید شناسه برگرداند');

        // find از طریق GenericRepositoryِ OrmCore → نقشهٔ هویت اشتراکی را پر می‌کند.
        // با رفع S-1، OrmCore نمونهٔ اشتراکی engine.identity-map را می‌بیند (نه lazy fallback).
        $repo = $orm->repository($meta);
        $cached = $repo->find($id);
        $t->assertTrue($cached instanceof TestUserEntity, 'find باید موجودیت برگرداند');
        $t->assertSame($id, $cached->id);
        $t->assertTrue(
            $map->has('users', $id),
            'نقشهٔ هویت اشتراکی باید پس از findِ OrmCore پر شده باشد (اگر نه → OrmCore از fallback تنبل استفاده می‌کند = باگ S-1)',
        );

        // UnitOfWork ردیف را حذف و commit می‌کند → eviction روی همان نقشهٔ اشتراکی اعمال می‌شود.
        $uow->registerRemoved('users', $id);
        $result = $uow->commit();
        $t->assertSame(['inserted' => 0, 'updated' => 0, 'deleted' => 1], $result);
        $t->assertFalse($map->has('users', $id), 'نقشهٔ هویت باید پس از eviction خالی باشد');

        // find دوباره: نباید نمونهٔ stale برگرداند — ردیف حذف شده و کش تخلیه شده → null.
        $after = $repo->find($id);
        $t->assertNull($after, 'find پس از eviction/حذف نباید نمونهٔ stale از کش برگرداند');

        // boot->shutdown تمام موتورها (از جمله database) را خاموش می‌کند؛
        // shutdown صریحِ db مجدداً خطای «shutdown only from booted» می‌دهد.
        $boot->shutdown();
    });
};
