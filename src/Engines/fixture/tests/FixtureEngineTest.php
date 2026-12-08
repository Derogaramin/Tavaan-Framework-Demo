<?php

declare(strict_types=1);

use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Fixture\FixtureEngine;
use Tavaan\Engines\Fixture\FixtureEngineFactory;
use Tavaan\Engines\Fixture\FixtureRow;
use Tavaan\Engines\Fixture\FixtureSet;
use Tavaan\Engines\Fixture\Exceptions\FixtureEngineException;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\Transaction\TransactionEngine;
use Tavaan\Exception\Infrastructure\PathTraversal;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Fixture (موتور ۸۸، گروه ۱۰).
 *
 * پوشش HIGH: بارگذاری فایل با PathGuard (load('../../etc/passwd') → PathTraversal)؛
 * seeding پایگاه‌داده با prepared statements (مقدار `'; DROP TABLE users; --` به‌صورت
 * literal، بدون تزریق)؛ teardown با rollback تراکنشی (ایزوله‌سازی). پیام استثنای
 * get از \r\n\t پاک می‌شود (رفع تزریق لاگ). graceful degradation وقتی FileEngine/DB
 * غایب‌اند.
 */

return static function (TestRunner $t): void {
    // راه‌اندازی DB موقت.
    $mkDb = static function (): array {
        $path = sys_get_temp_dir() . '/tavaan-fixture-' . bin2hex(random_bytes(3)) . '.sqlite';
        $db = new DatabaseEngine();
        $db->connect($path);
        $db->execute('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, role TEXT)');

        return [$db, $path, new TransactionEngine($db)];
    };

    // کارخانه + BC (no-arg).
    $t->run('Fixture factory بدون وابستگی سازنده می‌سازد (BC) و dependsOn درست', function () use ($t): void {
        $e = FixtureEngineFactory::create();
        $t->assertInstanceOf(FixtureEngine::class, $e);
        $t->assertSame('engine.fixture', $e->manifest()->id);
        $t->assertSame(['engine.file'], $e->manifest()->dependsOn);
    });

    // in-memory KV + sanitize message.
    $t->run('Fixture set/get/has/clear + sanitize پیام استثنا', function () use ($t): void {
        $e = FixtureEngineFactory::create();
        $e->set('user', ['name' => 'امیر']);
        $t->assertTrue($e->has('user'));
        $t->assertSame(['name' => 'امیر'], $e->get('user'));
        $t->assertFalse($e->has('missing'));
        $bad = "a\nb\tc\rd";
        $caught = $t->expectException(FixtureEngineException::class, static function () use ($e, $bad): void {
            $e->get($bad);
        });
        $msg = $caught->getMessage();
        $t->assertFalse(str_contains($msg, "\n"), 'پیام بدون newline');
        $t->assertFalse(str_contains($msg, "\t"), 'پیام بدون tab');
        $e->clear();
        $t->assertFalse($e->has('user'));
    });

    // load PathGuard: traversal رد.
    $t->run('Fixture HIGH load: ../../etc/passwd → PathTraversal', function () use ($t): void {
        $file = new FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-fixture-load-' . bin2hex(random_bytes(3)));
        $file->register();
        $file->boot();
        $e = FixtureEngineFactory::create($file);
        $t->expectException(PathTraversal::class, static function () use ($e): void {
            $e->load('../../etc/passwd');
        });
        $file->shutdown();
    });

    // load: JSON معتبر → FixtureSet با ردیف‌ها.
    $t->run('Fixture load: users.json → FixtureSet با ردیف‌ها', function () use ($t): void {
        $file = new FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-fixture-json-' . bin2hex(random_bytes(3)));
        $file->register();
        $file->boot();
        $file->write('users.json', json_encode([['id' => 1, 'name' => 'ali'], ['id' => 2, 'name' => 'sara']], JSON_UNESCAPED_UNICODE) ?: '[]');
        $e = FixtureEngineFactory::create($file);
        $set = $e->load('users.json');
        $t->assertInstanceOf(FixtureSet::class, $set);
        $t->assertSame('users', $set->name);
        $t->assertSame(2, $set->rowCount());
        $t->assertInstanceOf(FixtureRow::class, $set->rows[0]);
        $t->assertSame(['id' => 1, 'name' => 'ali'], $set->rows[0]->data);
        $file->shutdown();
    });

    // load بدون FileEngine → استثنا (graceful degradation).
    $t->run('Fixture load: بدون FileEngine → FixtureEngineException', function () use ($t): void {
        $e = FixtureEngineFactory::create();
        $t->expectException(FixtureEngineException::class, static function () use ($e): void {
            $e->load('users.json');
        });
    });

    // seed: prepared statements، شمارش درست، تراکنش باز.
    $t->run('Fixture HIGH seed: prepared statements، ردیف‌ها درج می‌شوند', function () use ($t, $mkDb): void {
        [$db, $path, $txn] = $mkDb();
        $e = FixtureEngineFactory::create(null, $db, $txn);
        $set = $e->fromRows('users', 'users', [['id' => 1, 'name' => 'ali', 'role' => 'admin'], ['id' => 2, 'name' => 'sara', 'role' => 'user']]);
        $count = $e->seed('users', $set);
        $t->assertSame(2, $count);
        $rows = $db->query('SELECT * FROM users ORDER BY id');
        $t->assertSame(2, count($rows));
        $e->teardown(); // rollback → rows gone
        $t->assertSame(0, count($db->query('SELECT * FROM users')), 'rollback ردیف‌ها را حذف کرد');
        @unlink($path);
    });

    // seed: مقدار SQL-metachar به‌صورت literal (بدون تزریق).
    $t->run('Fixture HIGH seed: مقدار SQL-metachar literal درج می‌شود (no injection)', function () use ($t, $mkDb): void {
        [$db, $path, $txn] = $mkDb();
        $e = FixtureEngineFactory::create(null, $db, $txn);
        $evil = "'; DROP TABLE users; --";
        $set = $e->fromRows('users', 'users', [['id' => 1, 'name' => $evil, 'role' => 'x']]);
        $e->seed('users', $set);
        $rows = $db->query('SELECT name FROM users WHERE id = 1');
        $t->assertSame($evil, $rows[0]['name'], 'مقدار خطرناک verbatim');
        // جدول هنوز وجود دارد (DROP اجرا نشده).
        $tables = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'");
        $t->assertSame(1, count($tables), 'جدول users حذف نشده (no SQLi)');
        $e->teardown();
        @unlink($path);
    });

    // teardown بدون تراکنش → clear (no error).
    $t->run('Fixture teardown: بدون تراکنش → clear و بدون خطا', function () use ($t): void {
        $e = FixtureEngineFactory::create();
        $e->set('x', 1);
        $e->teardown();
        $t->assertFalse($e->has('x'));
        // idempotent
        $e->teardown();
    });

    // VOs.
    $t->run('Fixture VOs: FixtureSet/FixtureRow ساختار درست', function () use ($t): void {
        $row = new FixtureRow(['id' => 1, 'name' => 'ali'], ['source' => 'test']);
        $t->assertSame(['id' => 1, 'name' => 'ali'], $row->data);
        $t->assertSame(['source' => 'test'], $row->metadata);
        $set = new FixtureSet('users', 'users', [$row, $row], 'users.json', 123);
        $t->assertSame(2, $set->rowCount());
        $t->assertSame('users.json', $set->sourceFile);
    });
};
