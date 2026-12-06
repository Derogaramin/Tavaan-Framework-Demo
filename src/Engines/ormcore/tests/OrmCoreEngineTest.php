<?php

declare(strict_types=1);

use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Database\Exceptions\DatabaseEngineException;
use Tavaan\Engines\Hydrator\HydratorEngine;
use Tavaan\Engines\IdentityMap\IdentityMapEngine;
use Tavaan\Engines\OrmCore\OrmCoreEngine;
use Tavaan\Engines\OrmCore\OrmCoreEngineFactory;
use Tavaan\Engines\OrmCore\GenericRepository;
use Tavaan\Exception\Infrastructure\Hydration;
use Tavaan\Orm\EntityMetadata;
use Tavaan\Tests\TestRunner;

/** موجودیت آزمونی با پراپرتی role (خارج از fillable) برای آزمون mass-assignment. */
class OrmCoreTestUser
{
    public ?int $id = null;
    public string $name = '';
    public string $email = '';
    public string $role = 'guest';
}

return static function (TestRunner $t): void {
    $t->run('OrmCoreEngine مانیفست + کارخانه واقعی', function () use ($t): void {
        $e = OrmCoreEngineFactory::create();
        $t->assertInstanceOf(OrmCoreEngine::class, $e);
        $m = $e->manifest();
        $t->assertSame('engine.orm-core', $m->id);
        $t->assertSame(['engine.database'], $m->dependsOn);
    });

    $fresh = static function (): array {
        $path = sys_get_temp_dir() . '/tavaan-ormcore-' . bin2hex(random_bytes(3)) . '.sqlite';
        $db = new DatabaseEngine();
        $db->register();
        $db->boot();
        $db->connect($path);
        $db->execute('CREATE TABLE "users" ("id" INTEGER PRIMARY KEY AUTOINCREMENT, "name" TEXT, "email" TEXT, "role" TEXT)');

        return [$db, $path];
    };

    $t->run('OrmCore mass-assignment: کلید خارج از fillable رد می‌شود', function () use ($t, $fresh): void {
        [$db] = $fresh();
        $orm = new OrmCoreEngine($db);
        $orm->register();
        $orm->boot();
        $meta = new EntityMetadata('users', OrmCoreTestUser::class, ['name', 'email']);
        $t->expectException(Hydration::class, static fn (): mixed => $orm->persist($meta, ['name' => 'x', 'role' => 'admin']), 'role خارج از fillable باید رد شود');
        $orm->shutdown();
        $db->shutdown();
    });

    $t->run('OrmCore findBy limit را به MAX_LIMIT می‌چسباند', function () use ($t, $fresh): void {
        [$db] = $fresh();
        $hydrator = new HydratorEngine();
        $hydrator->register();
        $hydrator->boot();
        $map = new IdentityMapEngine();
        $map->register();
        $map->boot();
        $orm = new OrmCoreEngine($db, $hydrator, $map);
        $orm->register();
        $orm->boot();
        for ($i = 0; $i < 1001; $i++) {
            $db->execute('INSERT INTO "users" ("name", "email", "role") VALUES (?, ?, ?)', ['u' . $i, 'u' . $i . '@x.local', 'user']);
        }
        $meta = new EntityMetadata('users', OrmCoreTestUser::class, ['id', 'name', 'email', 'role']);
        $repo = $orm->repository($meta);
        $rows = $repo->findBy([], 10_000_000);
        $t->assertTrue(count($rows) === GenericRepository::MAX_LIMIT, 'findBy باید limit را به MAX_LIMIT بچسباند');
        $orm->shutdown();
        $db->shutdown();
    });

    $t->run('OrmCore GenericRepository IdentityMap: find همان نمونه را برمی‌گرداند', function () use ($t, $fresh): void {
        [$db] = $fresh();
        $hydrator = new HydratorEngine();
        $hydrator->register();
        $hydrator->boot();
        $map = new IdentityMapEngine();
        $map->register();
        $map->boot();
        $orm = new OrmCoreEngine($db, $hydrator, $map);
        $orm->register();
        $orm->boot();
        $meta = new EntityMetadata('users', OrmCoreTestUser::class, ['id', 'name', 'email', 'role']);
        $orm->registerMetadata(OrmCoreTestUser::class, $meta);
        $repo = $orm->repository($meta);
        $id = (int) $orm->persist($meta, ['name' => 'نگار', 'email' => 'n@x.local', 'role' => 'user']);
        $first = $repo->find($id);
        $second = $repo->find($id);
        $t->assertTrue($first === $second, 'IdentityMap باید همان نمونه را برگرداند');
        $orm->shutdown();
        $db->shutdown();
    });

    $t->run('OrmCore ردِ SQLi شناسه در متادیتا + مسیرهای سطح‌پایین', function () use ($t, $fresh): void {
        [$db] = $fresh();
        $orm = new OrmCoreEngine($db);
        $orm->register();
        $orm->boot();
        $evil = 'users"; DROP TABLE users; --';
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => new EntityMetadata($evil, OrmCoreTestUser::class, ['name']), 'evil table در متادیتا باید رد شود');
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => new EntityMetadata('users', OrmCoreTestUser::class, ['name"; DROP--']), 'evil column در fillable باید رد شود');
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => $orm->find($evil, 1), 'evil table در find باید رد شود');
        $orm->shutdown();
        $db->shutdown();
    });

    $t->run('OrmCore U-1: persist با ردیف فقط-PK → no-op بدون خطای نحوی SQL', function () use ($t, $fresh): void {
        [$db] = $fresh();
        $orm = new OrmCoreEngine($db);
        $orm->register();
        $orm->boot();
        $meta = new EntityMetadata('users', OrmCoreTestUser::class, ['id', 'name', 'email', 'role']);
        // یک ردیف اولیه می‌سازیم
        $id = (int) $orm->persist($meta, ['name' => 'نگار', 'email' => 'n@x.local', 'role' => 'user']);
        $t->assertTrue($id > 0, 'درج اولیه باید شناسه برگرداند');
        // persist با ردیف فقط شامل PK: پس از guardFillable و حذف PK، sets خالی است.
        // بدون U-1، SQL «UPDATE "users" SET WHERE "id" = ?» → خطای نحوی PDO.
        // با U-1: no-op، شناسه برگردانده می‌شود، ردیف دست‌نخورده.
        $returned = $orm->persist($meta, ['id' => $id]);
        $t->assertSame($id, $returned, 'persist فقط-PK باید شناسه را no-op برگرداند');
        // ردیف نباید تغییر کرده باشد
        $row = $orm->find('users', $id);
        $t->assertSame('نگار', $row['name'] ?? null, 'ردیف پس از persist فقط-PK باید دست‌نخورده باشد');
        $t->assertSame('n@x.local', $row['email'] ?? null);
        $orm->shutdown();
        $db->shutdown();
    });
};
