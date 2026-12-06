<?php

declare(strict_types=1);

use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Database\Exceptions\DatabaseEngineException;
use Tavaan\Engines\OrmCore\OrmCoreEngine;
use Tavaan\Engines\RelationshipManager\RelationshipManagerEngine;
use Tavaan\Engines\RelationshipManager\RelationshipManagerEngineFactory;
use Tavaan\Tests\TestRunner;

/** PDO شمارنده برای آزمون N+1: prepareها را می‌شمرd و آخرین SQL را نگه می‌دارد. */
class RmCountingPdo extends \PDO
{
    public int $queryCount = 0;
    public string $lastSql = '';

    /** @param array<int, mixed> $options */
    public function prepare(string $query, ?array $options = null): \PDOStatement|false
    {
        $this->queryCount++;
        $this->lastSql = $query;

        return parent::prepare($query, $options ?? []);
    }
}

return static function (TestRunner $t): void {
    $t->run('RelationshipManagerEngine مانیفست + کارخانه واقعی', function () use ($t): void {
        $e = RelationshipManagerEngineFactory::create();
        $t->assertInstanceOf(RelationshipManagerEngine::class, $e);
        $t->assertSame('engine.relationship-manager', $e->manifest()->id);
        $t->assertSame(['engine.orm-core'], $e->manifest()->dependsOn);
    });

    $setup = static function (): array {
        $path = sys_get_temp_dir() . '/tavaan-rm-' . bin2hex(random_bytes(3)) . '.sqlite';
        $db = new DatabaseEngine();
        $db->register();
        $db->boot();
        $db->connect($path);
        $pdo = new RmCountingPdo('sqlite:' . $path);
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $r = new \ReflectionProperty(DatabaseEngine::class, 'pdo');
        $r->setAccessible(true);
        $r->setValue($db, $pdo);
        $db->execute('CREATE TABLE "parents" ("id" INTEGER PRIMARY KEY, "name" TEXT)');
        $db->execute('CREATE TABLE "children" ("id" INTEGER PRIMARY KEY, "parent_id" INTEGER, "title" TEXT)');
        for ($p = 1; $p <= 5; $p++) {
            $db->execute('INSERT INTO "parents" ("name") VALUES (?)', ['p' . $p]);
            for ($c = 0; $c < 3; $c++) {
                $db->execute('INSERT INTO "children" ("parent_id", "title") VALUES (?, ?)', [$p, 'c' . $p . '-' . $c]);
            }
        }
        $orm = new OrmCoreEngine($db);
        $orm->register();
        $orm->boot();
        $rm = new RelationshipManagerEngine($orm);

        return [$db, $orm, $rm, $pdo];
    };

    $t->run('RelationshipManager loadForMany با یک پرس‌وجو برای N والد (رفع N+1)', function () use ($t, $setup): void {
        [$db, $orm, $rm, $pdo] = $setup();
        $parents = $orm->findBy('parents', [], 100);
        $pdo->queryCount = 0;
        $bucket = $rm->loadForMany($parents, 'children', 'parent_id');
        $t->assertSame(1, $pdo->queryCount, 'loadForMany باید دقیقاً یک پرس‌وجو بزند');
        $t->assertSame(3, count($bucket[1] ?? []), 'والد ۱ باید ۳ فرزند داشته باشد');
        $t->assertSame(3, count($bucket[5] ?? []), 'والد ۵ باید ۳ فرزند داشته باشد');
        $db->shutdown();
    });

    $t->run('RelationshipManager hasOne از LIMIT 1 استفاده می‌کند', function () use ($t, $setup): void {
        [$db, $orm, $rm, $pdo] = $setup();
        $pdo->queryCount = 0;
        $one = $rm->hasOne('children', 'parent_id', 1);
        $t->assertSame(1, $pdo->queryCount, 'hasOne باید یک پرس‌وجو بزند');
        $t->assertTrue(str_contains($pdo->lastSql, 'LIMIT 1'), 'hasOne باید LIMIT 1 داشته باشد');
        $t->assertTrue($one !== null);
        $db->shutdown();
    });

    $t->run('RelationshipManager transitive SQLi: شناسهٔ مخرب رد می‌شود', function () use ($t, $setup): void {
        [$db, $orm, $rm] = $setup();
        $evil = 'children"; DROP TABLE children; --';
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => $rm->hasMany($evil, 'parent_id', 1), 'evil childTable باید رد شود');
        $db->shutdown();
    });
};
