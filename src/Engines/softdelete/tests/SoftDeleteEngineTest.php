<?php

declare(strict_types=1);

use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\OrmCore\OrmCoreEngine;
use Tavaan\Engines\SoftDelete\Exceptions\SoftDeleteEngineException;
use Tavaan\Engines\SoftDelete\SoftDeleteEngine;
use Tavaan\Engines\SoftDelete\SoftDeleteEngineFactory;
use Tavaan\Engines\SoftDelete\SoftDeleteScope;
use Tavaan\Engines\SchemaBuilder\ColumnSpec;
use Tavaan\Engines\SchemaBuilder\ColumnType;
use Tavaan\Orm\EntityMetadata;
use Tavaan\Orm\ScopeInterface;
use Tavaan\Tests\TestRunner;

/** موجودیت آزمونی با deleted_at نرم. */
class SoftDeleteTestUser
{
    public ?int $id = null;
    public string $name = '';
    public ?string $deleted_at = null;
}

return static function (TestRunner $t): void {
    $t->run('SoftDeleteEngine مانیفست + dependsOn اصلاح‌شده', function () use ($t): void {
        $e = SoftDeleteEngineFactory::create();
        $t->assertSame('engine.soft-delete', $e->manifest()->id);
        $t->assertSame(['engine.clock', 'engine.orm-core'], $e->manifest()->dependsOn);
    });

    $fresh = static function (): array {
        $path = sys_get_temp_dir() . '/tavaan-softdel-' . bin2hex(random_bytes(3)) . '.sqlite';
        $db = new DatabaseEngine();
        $db->register();
        $db->boot();
        $db->connect($path);
        $db->execute('CREATE TABLE "users" ("id" INTEGER PRIMARY KEY AUTOINCREMENT, "name" TEXT, "deleted_at" TEXT)');

        $clock = new ClockEngine();
        $clock->register();
        $clock->boot();
        $orm = new OrmCoreEngine($db);
        $orm->register();
        $orm->boot();
        $sd = new SoftDeleteEngine($clock);
        $sd->register();
        $sd->boot();

        return [$db, $path, $clock, $orm, $sd];
    };

    $t->run('SoftDeleteScope VO: پیاده‌سازی ScopeInterface + شناسه quote‌شده', function () use ($t): void {
        $scope = new SoftDeleteScope();
        $t->assertInstanceOf(ScopeInterface::class, $scope);
        $t->assertSame('"deleted_at" IS NULL', $scope->apply()['sql']);
        $t->assertSame([], $scope->apply()['params']);
        $t->assertSame('deleted_at', $scope->column());
        $custom = new SoftDeleteScope('archived_at');
        $t->assertSame('"archived_at" IS NULL', $custom->apply()['sql']);
    });

    $t->run('CRITICAL: auto-scope leak prevention — findBy/find/findManyWhereIn ردیف حذف‌شده را مستثنی می‌کنند', function () use ($t, $fresh): void {
        [$db, , , $orm, $sd] = $fresh();
        $meta = new EntityMetadata('users', SoftDeleteTestUser::class, ['id', 'name', 'deleted_at']);
        $sd->registerScope($orm, 'users');
        $db->execute('INSERT INTO "users" ("name") VALUES (?)', ['active']);
        $activeId = (int) $db->lastInsertId();
        $db->execute('INSERT INTO "users" ("name", "deleted_at") VALUES (?, ?)', ['trashed', '2026-01-01T00:00:00+00:00']);
        $deletedId = (int) $db->lastInsertId();

        // findBy باید فقط ردیف فعال را برگرداند
        $byFind = $orm->findBy('users', []);
        $t->assertSame(1, count($byFind));
        $t->assertSame($activeId, (int) $byFind[0]['id']);

        // find روی ردیف حذف‌شده null برمی‌گرداند
        $t->assertNull($orm->find('users', $deletedId), 'find روی ردیف حذف‌شده باید null باشد (scope auto-exclude)');
        $t->assertSame($activeId, (int) $orm->find('users', $activeId)['id']);

        // findManyWhereIn فقط فعال را برمی‌گرداند
        $many = $orm->findManyWhereIn('users', 'id', [$activeId, $deletedId]);
        $t->assertSame(1, count($many));
        $t->assertSame($activeId, (int) $many[0]['id']);

        $db->shutdown();
        $orm->shutdown();
        $sd->shutdown();
    });

    $t->run('markDeleted purity + Clock UTC: ورودی دست‌نخورده، deleted_at با +00:00', function () use ($t, $fresh): void {
        [, , $clock, , $sd] = $fresh();
        $clock->freezeAt(new \DateTimeImmutable('2026-06-15T10:30:00', new \DateTimeZone('Asia/Tehran')));
        $input = ['id' => 7, 'name' => 'x'];
        $out = $sd->markDeleted($input);
        $t->assertNull($input['deleted_at'] ?? null, 'ورودی نباید دست‌خورده باشد (pure)');
        $t->assertSame('x', $input['name']);
        $t->assertSame(7, $out['id']);
        $t->assertTrue(str_ends_with((string) $out['deleted_at'], '+00:00'), 'deleted_at باید UTC باشد (+00:00)');
    });

    $t->run('forceDelete: ردیف واقعاً حذف می‌شود (scope-bypass DELETE)', function () use ($t, $fresh): void {
        [$db, , , $orm, $sd] = $fresh();
        $sd->registerScope($orm, 'users');
        $db->execute('INSERT INTO "users" ("name") VALUES (?)', ['doomed']);
        $id = (int) $db->lastInsertId();
        $sd->forceDelete($orm, 'users', $id);
        $t->assertNull($orm->find('users', $id), 'forceDelete باید ردیف را واقعاً حذف کند');
    });

    $t->run('restore conflict: بازگردانی ردیف فعال → SoftDeleteEngineException', function () use ($t, $fresh): void {
        [$db, , , $orm, $sd] = $fresh();
        $sd->registerScope($orm, 'users');
        $meta = new EntityMetadata('users', SoftDeleteTestUser::class, ['id', 'name', 'deleted_at']);
        $db->execute('INSERT INTO "users" ("name") VALUES (?)', ['still-active']);
        $id = (int) $db->lastInsertId();
        $t->expectException(SoftDeleteEngineException::class, static function () use ($sd, $orm, $meta, $id): void {
            $sd->restorePersisted($orm, $meta, $id);
        }, 'restore روی ردیف فعال باید استثنا بدهد');

        // restore واقعی روی ردیف حذف‌شده باید موفق باشد
        $db->execute('INSERT INTO "users" ("name", "deleted_at") VALUES (?, ?)', ['trashed', '2026-01-01T00:00:00+00:00']);
        $deletedId = (int) $db->lastInsertId();
        $sd->restorePersisted($orm, $meta, $deletedId);
        $row = $orm->findIgnoringScopes('users', $deletedId);
        $t->assertNull($row['deleted_at'], 'restore باید deleted_at را null کند');
    });

    $t->run('activeOnly defense-in-depth + isDeleted + schemaHint', function () use ($t, $fresh): void {
        [, , , , $sd] = $fresh();
        $rows = [
            ['id' => 1, 'deleted_at' => null],
            ['id' => 2, 'deleted_at' => '2026-01-01T00:00:00+00:00'],
        ];
        $active = $sd->activeOnly($rows);
        $t->assertSame(1, count($active));
        $t->assertSame(1, (int) $active[0]['id']);
        $t->assertTrue($sd->isDeleted($rows[1]));
        $t->assertFalse($sd->isDeleted($rows[0]));
        $hint = $sd->schemaHint();
        $t->assertInstanceOf(ColumnSpec::class, $hint);
        $t->assertSame(ColumnType::DATETIME, $hint->type);
        $t->assertTrue($hint->nullable);
    });

    $t->run('M-1: manyToMany scope consult — ردیف حذف‌شده از طریق JOIN نشت نمی‌کند (۵/۵ read paths)', function () use ($t, $fresh): void {
        [$db, , , $orm, $sd] = $fresh();
        // جدول junction: user_roles(user_id, role_id) → users
        $db->execute('CREATE TABLE "user_roles" ("id" INTEGER PRIMARY KEY AUTOINCREMENT, "user_id" INTEGER, "role_id" INTEGER)');
        // ثبت scope روی users (foreignTable) تا manyToMany آن را مشورت کند
        $sd->registerScope($orm, 'users');

        // کاربر فعال + کاربر حذف‌شدهٔ نرم
        $db->execute('INSERT INTO "users" ("name") VALUES (?)', ['active-user']);
        $activeUserId = (int) $db->lastInsertId();
        $db->execute('INSERT INTO "users" ("name", "deleted_at") VALUES (?, ?)', ['trashed-user', '2026-01-01T00:00:00+00:00']);
        $trashedUserId = (int) $db->lastInsertId();

        // نقش ۱ به هر دو کاربر متصل است (junction)
        $db->execute('INSERT INTO "user_roles" ("user_id", "role_id") VALUES (?, ?)', [$activeUserId, 1]);
        $db->execute('INSERT INTO "user_roles" ("user_id", "role_id") VALUES (?, ?)', [$trashedUserId, 1]);

        // manyToMany باید با مستعار f. قطعهٔ scope را AND کند:
        // SELECT f.* FROM "user_roles" j INNER JOIN "users" f ON f."id" = j."user_id"
        //   WHERE j."role_id" = ? AND (f."deleted_at" IS NULL)
        $rows = $orm->manyToMany('user_roles', 'role_id', 'user_id', 1, 'users');

        // فقط کاربر فعال برگردانده می‌شود؛ کاربر حذف‌شده از طریق JOIN مستثنی است.
        $t->assertSame(1, count($rows), 'manyToMany باید ردیف حذف‌شده را از JOIN مستثنی کند');
        $t->assertSame($activeUserId, (int) $rows[0]['id'], 'تنها کاربر فعال باید برگردد');
        foreach ($rows as $row) {
            $t->assertFalse((int) $row['id'] === $trashedUserId, 'کاربر حذف‌شده نباید در نتیجهٔ manyToMany باشد');
        }

        $db->shutdown();
        $orm->shutdown();
        $sd->shutdown();
    });
};
