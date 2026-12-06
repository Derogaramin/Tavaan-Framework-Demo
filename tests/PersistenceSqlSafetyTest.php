<?php

declare(strict_types=1);

/**
 * تست‌های امنیت SQL گروه ۴ ماندگاری — مرکزی‌ترین افزونه (P11).
 *
 * پوشش: SQLi شناسه/اپراتور (QueryBuilder/SchemaBuilder/Seeder/Database)،
 * تراکنش تودرتو واقعی + commit-failure + retry deadlock، ConnectionPool
 * (withConnection/state-reset/ping/cap)، Seeder (prod-guard/idempotency/truncate)，
 * Migration (تراکنش اتمیک/rollback/destructive/name)، Database quoteIdentifier/isHealthy.
 */

use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Database\DatabaseConnection;
use Tavaan\Engines\Database\Exceptions\DatabaseEngineException;
use Tavaan\Engines\QueryBuilder\QueryBuilderEngine;
use Tavaan\Engines\QueryBuilder\Exceptions\QueryBuilderEngineException;
use Tavaan\Engines\SchemaBuilder\SchemaBuilderEngine;
use Tavaan\Engines\SchemaBuilder\ColumnSpec;
use Tavaan\Engines\SchemaBuilder\ColumnType;
use Tavaan\Engines\SchemaBuilder\AlterAction;
use Tavaan\Engines\SchemaBuilder\Exceptions\SchemaBuilderEngineException;
use Tavaan\Engines\Seeder\SeederEngine;
use Tavaan\Engines\Seeder\Exceptions\SeederEngineException;
use Tavaan\Engines\Transaction\TransactionEngine;
use Tavaan\Engines\ConnectionPool\ConnectionPoolEngine;
use Tavaan\Engines\Migration\MigrationEngine;
use Tavaan\Engines\Migration\Migration;
use Tavaan\Engines\Migration\Exceptions\MigrationEngineException;
use Tavaan\Engines\OrmCore\OrmCoreEngine;
use Tavaan\Exception\Infrastructure\Connection as ConnectionException;
use Tavaan\Tests\TestRunner;

/** PDO جعلی برای تست commit-failure و ping-on-acquire. */
class SqlSafetyFakePdo extends \PDO
{
    public bool $dead = false;
    public bool $commitThrows = false;
    public bool $rolledBack = false;
    public bool $inTxn = false;

    public function __construct()
    {
        parent::__construct('sqlite::memory:');
        $this->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $this->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);
    }

    public function query(string $sql, ?int $fetchMode = null, mixed ...$args): \PDOStatement|false
    {
        if ($this->dead) {
            throw new \PDOException('connection lost');
        }
        return parent::query($sql);
    }

    public function beginTransaction(): bool
    {
        $this->inTxn = true;
        return true;
    }

    public function commit(): bool
    {
        if ($this->commitThrows) {
            throw new \PDOException('commit failed');
        }
        $this->inTxn = false;
        return true;
    }

    public function rollBack(): bool
    {
        $this->rolledBack = true;
        $this->inTxn = false;
        return true;
    }

    public function inTransaction(): bool
    {
        return $this->inTxn;
    }

    public function exec(string $statement): int|false
    {
        return 0;
    }
}

/** کارخانهٔ اتصال جعلی — pdo() پایدار (برای Transaction)، createPdo() تازه (برای Pool). */
class SqlSafetyFakeConnectionFactory implements DatabaseConnection
{
    public array $created = [];
    public ?SqlSafetyFakePdo $shared = null;

    public function pdo(): \PDO
    {
        if ($this->shared === null) {
            $this->shared = new SqlSafetyFakePdo();
            $this->created[] = $this->shared;
        }
        return $this->shared;
    }

    public function createPdo(): \PDO
    {
        $p = new SqlSafetyFakePdo();
        $this->created[] = $p;
        return $p;
    }
}

/** پایگاه‌دادهٔ آزمونی تازه روی مسیر موقت. تابع سراسری (در کلوژرها بدون use در دسترس). */
function tavaan_sqlsafety_fresh_db(): DatabaseEngine
{
    $path = sys_get_temp_dir() . '/tavaan-sqlsafety-' . bin2hex(random_bytes(3)) . '.sqlite';
    $db = new DatabaseEngine();
    $db->register();
    $db->boot();
    $db->connect($path);
    return $db;
}

return static function (TestRunner $t): void {

    // ===================== Database =====================
    $t->run('Database quoteIdentifier شناسهٔ ایمن و ردِ نامعتبر', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $t->assertSame('"users"', $db->quoteIdentifier('users'));
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => $db->quoteIdentifier('u" --'), 'bad identifier must throw');
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => $db->quoteIdentifier('users; DROP'), 'semicolon identifier must throw');
        $db->shutdown();
    });

    $t->run('Database isHealthy و lastInsertId رشته‌ای', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $t->assertTrue($db->isHealthy(), 'connected must be healthy (ping SELECT 1)');
        $db->execute('CREATE TABLE "k" ("id" INTEGER PRIMARY KEY AUTOINCREMENT, "v" TEXT)');
        $db->execute('INSERT INTO "k" ("v") VALUES (?)', ['x']);
        $id = $db->lastInsertId();
        $t->assertTrue(is_string($id) && $id !== '', 'lastInsertId must be raw string (PG string-PK preserved)');
        $db->shutdown();
        // ping death-detection برای SELECT 1 در ConnectionPool با FakePdo بررسی می‌شود (همان الگو).
    });

    // ===================== QueryBuilder SQLi =====================
    $t->run('QueryBuilder ردِ SQLi اپراتور/شناسه/جدول/ستون', function () use ($t): void {
        $qb = new QueryBuilderEngine();
        $qb->register();
        $qb->boot();
        $t->expectException(QueryBuilderEngineException::class, static fn (): mixed => $qb->reset()->where('id', '= 1 OR 1=1 --', 0), 'operator not in allowlist');
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => $qb->reset()->where('col"; --', '=', 1), 'bad column');
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => $qb->reset()->from('users; DROP TABLE users--'), 'bad table');
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => $qb->reset()->select(['id; DROP']), 'bad select column');
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => $qb->reset()->orderBy('name" --', 'ASC'), 'bad orderBy column');
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => $qb->toInsert('users" --', ['a' => 'b']), 'bad insert table');
        $qb->shutdown();
    });

    $t->run('QueryBuilder مقدارِ پارامتری تزریق نمی‌شود (value-binding)', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $db->execute('CREATE TABLE "vb" ("id" INTEGER PRIMARY KEY, "name" TEXT)');
        $db->execute('INSERT INTO "vb" ("name") VALUES (?)', ['alice']);
        $qb = new QueryBuilderEngine();
        $qb->register();
        $qb->boot();
        $sel = $qb->reset()->select(['id'])->from('vb')->where('name', '=', "' OR 1=1--")->toSelect();
        $rows = $db->query($sel['sql'], $sel['params']);
        $t->assertSame(0, count($rows), 'malicious value must match nothing (bound, not interpolated)');
        $qb->shutdown();
        $db->shutdown();
    });

    $t->run('QueryBuilder مرتبهٔ دوم: نام مخرب bound ذخیره می‌شود نه اجرا', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $db->execute('CREATE TABLE "secondorder" ("id" INTEGER PRIMARY KEY, "name" TEXT)');
        $malicious = "'; DROP TABLE secondorder; --";
        $qb = new QueryBuilderEngine();
        $qb->register();
        $qb->boot();
        $ins = $qb->toInsert('secondorder', ['name' => $malicious]);
        $db->execute($ins['sql'], $ins['params']);
        // جدول همچنان وجود دارد (DROP اجرا نشد — نام bound بود)
        $rows = $db->query('SELECT name FROM "secondorder"');
        $t->assertSame(1, count($rows));
        $t->assertSame($malicious, $rows[0]['name'], 'malicious name stored verbatim');
        $qb->shutdown();
        $db->shutdown();
    });

    $t->run('QueryBuilder IN با آرایه بسط می‌یابد', function () use ($t): void {
        $qb = new QueryBuilderEngine();
        $qb->register();
        $qb->boot();
        $sel = $qb->reset()->select(['id'])->from('t')->where('id', 'IN', [1, 2, 3])->toSelect();
        $t->assertSame('SELECT "id" FROM "t" WHERE "id" IN (?, ?, ?)', $sel['sql']);
        $t->assertSame([1, 2, 3], $sel['params']);
        $qb->shutdown();
    });

    // ===================== Transaction =====================
    $t->run('Transaction تودرتو واقعی: بیرونی از شکست درونی جان سالم به در می‌برد', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $db->execute('CREATE TABLE "nest" ("v" TEXT)');
        $tx = new TransactionEngine($db);
        $tx->register();
        $tx->boot();
        $tx->begin();
        $db->execute('INSERT INTO "nest" ("v") VALUES (?)', ['outer']);
        $tx->begin();
        $db->execute('INSERT INTO "nest" ("v") VALUES (?)', ['inner']);
        try {
            throw new \RuntimeException('inner failure');
        } catch (\Throwable) {
            $tx->rollback();
        }
        $tx->commit();
        $rows = $db->query('SELECT v FROM "nest" ORDER BY v');
        $t->assertSame(['outer'], array_column($rows, 'v'), 'inner rolled back, outer survived');
        $t->assertFalse($db->pdo()->inTransaction(), 'no open transaction after commit');
        $tx->shutdown();
        $db->shutdown();
    });

    $t->run('Transaction run تراکنش باز نمی‌گذارد', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $db->execute('CREATE TABLE "rn" ("v" TEXT)');
        $tx = new TransactionEngine($db);
        $tx->register();
        $tx->boot();
        $tx->run(static fn () => $db->execute('INSERT INTO "rn" ("v") VALUES (?)', ['ok']));
        $t->assertFalse($db->pdo()->inTransaction(), 'inTransaction must be false after run');
        $tx->shutdown();
        $db->shutdown();
    });

    $t->run('Transaction commit-failure → rollBack اجباری', function () use ($t): void {
        $factory = new SqlSafetyFakeConnectionFactory();
        $pdo = $factory->pdo();
        $pdo->commitThrows = true;
        $tx = new TransactionEngine($factory);
        $tx->register();
        $tx->boot();
        $t->expectException(\PDOException::class, static fn (): mixed => $tx->run(static fn () => null), 'commit failure rethrows');
        $t->assertTrue($pdo->rolledBack, 'commit failure must trigger rollBack');
        $tx->shutdown();
    });

    $t->run('Transaction commit/rollback در سطح ۰ idempotent (بدون پرتاب)', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $tx = new TransactionEngine($db);
        $tx->register();
        $tx->boot();
        $tx->commit();
        $tx->rollback();
        $t->assertSame(0, $tx->level());
        $tx->shutdown();
        $db->shutdown();
    });

    $t->run('Transaction retry deadlock روی SQLSTATE 40001', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $db->execute('CREATE TABLE "dl" ("v" TEXT)');
        $tx = new TransactionEngine($db);
        $tx->register();
        $tx->boot();
        $attempts = 0;
        $tx->run(static function () use ($db, &$attempts): void {
            $attempts++;
            if ($attempts < 3) {
                $ex = new \PDOException('deadlock');
                $ex->errorInfo = ['40001'];
                throw $ex;
            }
            $db->execute('INSERT INTO "dl" ("v") VALUES (?)', ['ok']);
        });
        $t->assertSame(3, $attempts, 'deadlock must be retried up to 3');
        $t->assertSame(1, count($db->query('SELECT * FROM "dl"')), 'final attempt committed');
        $tx->shutdown();
        $db->shutdown();
    });

    // ===================== ConnectionPool =====================
    $t->run('ConnectionPool withConnection اتصال را حتی در شکست بازگردانی می‌کند', function () use ($t): void {
        $factory = new SqlSafetyFakeConnectionFactory();
        $pool = new ConnectionPoolEngine($factory, 2);
        $pool->register();
        $pool->boot();
        $t->expectException(\RuntimeException::class, static fn (): mixed => $pool->withConnection(static fn (\PDO $pdo) => throw new \RuntimeException('boom')), 'work throws');
        $t->assertSame(1, $pool->idleCount(), 'connection returned to idle in finally');
        $pool->shutdown();
    });

    $t->run('ConnectionPool state-reset: تراکنش بازمانده rollback می‌شود', function () use ($t): void {
        $factory = new SqlSafetyFakeConnectionFactory();
        $pool = new ConnectionPoolEngine($factory, 2);
        $pool->register();
        $pool->boot();
        $pdo = $pool->acquire();
        $pdo->beginTransaction();
        $t->assertTrue($pdo->inTransaction());
        $pool->release($pdo);
        $t->assertFalse($pdo->inTransaction(), 'release must rollBack leftover txn');
        $pool->shutdown();
    });

    $t->run('ConnectionPool ping-on-acquire: اتصال مرده دور ریخته و تازه ساخته می‌شود', function () use ($t): void {
        $factory = new SqlSafetyFakeConnectionFactory();
        $pool = new ConnectionPoolEngine($factory, 2);
        $pool->register();
        $pool->boot();
        $p1 = $pool->acquire();
        $pool->release($p1);
        $p1->dead = true;
        $p2 = $pool->acquire();
        $t->assertTrue($p2 !== $p1, 'dead connection must not be reused');
        $t->assertSame(0, $pool->idleCount(), 'dead connection discarded');
        $pool->shutdown();
    });

    $t->run('ConnectionPool سقف اتصال رعایت می‌شود', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $pool = new ConnectionPoolEngine($db, 2);
        $pool->register();
        $pool->boot();
        $a = $pool->acquire();
        $b = $pool->acquire();
        $t->expectException(ConnectionException::class, static fn (): mixed => $pool->acquire(), 'pool must be exhausted');
        $pool->release($a);
        $pool->release($b);
        $pool->shutdown();
        $db->shutdown();
    });

    // ===================== Seeder =====================
    $t->run('Seeder prod-guard: تولید بدون --force مسدود', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $db->execute('CREATE TABLE "sg" ("id" INTEGER PRIMARY KEY, "name" TEXT)');
        $seeder = new SeederEngine($db, 'production');
        $seeder->register();
        $seeder->boot();
        $t->expectException(SeederEngineException::class, static fn (): mixed => $seeder->seed('sg', [['name' => 'x']]), 'production without force must throw');
        $t->assertSame(0, count($db->query('SELECT * FROM "sg"')), 'no rows inserted');
        $seeder->shutdown();
        $db->shutdown();
    });

    $t->run('Seeder --force در تولید درج می‌کند', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $db->execute('CREATE TABLE "sgf" ("id" INTEGER PRIMARY KEY, "name" TEXT)');
        $seeder = new SeederEngine($db, 'production');
        $seeder->register();
        $seeder->boot();
        $r = $seeder->seed('sgf', [['name' => 'a'], ['name' => 'b']], 'insert', true);
        $t->assertSame(2, $r['inserted']);
        $t->assertSame(2, count($db->query('SELECT * FROM "sgf"')));
        $seeder->shutdown();
        $db->shutdown();
    });

    $t->run('Seeder ردِ شناسهٔ جدول مخرب', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $seeder = new SeederEngine($db, '');
        $seeder->register();
        $seeder->boot();
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => $seeder->seed('users"; --', [['a' => 'b']]), 'bad table identifier');
        $seeder->shutdown();
        $db->shutdown();
    });

    $t->run('Seeder upsert idempotent: اجرای مجدد تعداد ثابت نگه می‌دارد', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $db->execute('CREATE TABLE "up" ("id" INTEGER PRIMARY KEY, "name" TEXT)');
        $seeder = new SeederEngine($db, '');
        $seeder->register();
        $seeder->boot();
        $rows = [['id' => 1, 'name' => 'one'], ['id' => 2, 'name' => 'two']];
        $seeder->seed('up', $rows, 'upsert', true);
        $seeder->seed('up', $rows, 'upsert', true);
        $t->assertSame(2, count($db->query('SELECT * FROM "up"')), 're-run must not duplicate');
        $seeder->shutdown();
        $db->shutdown();
    });

    $t->run('Seeder truncate بدون force در غیرتولید مسدود', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $db->execute('CREATE TABLE "tr" ("id" INTEGER PRIMARY KEY)');
        $seeder = new SeederEngine($db, '');
        $seeder->register();
        $seeder->boot();
        $t->expectException(SeederEngineException::class, static fn (): mixed => $seeder->seed('tr', [['id' => 1]], 'truncate', false), 'truncate requires force');
        $seeder->shutdown();
        $db->shutdown();
    });

    $t->run('Seeder ردیف خطادار → rollback (هیچ ردیفی ماندگار نمی‌شود)', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $db->execute('CREATE TABLE "rb" ("id" INTEGER PRIMARY KEY, "v" TEXT NOT NULL)');
        $seeder = new SeederEngine($db, '');
        $seeder->register();
        $seeder->boot();
        $t->expectException(SeederEngineException::class, static fn (): mixed => $seeder->seed('rb', [
            ['id' => 1, 'v' => 'ok'],
            ['id' => 2, 'v' => null],
        ]), 'NOT NULL violation must throw');
        $t->assertSame(0, count($db->query('SELECT * FROM "rb"')), 'whole batch rolled back');
        $seeder->shutdown();
        $db->shutdown();
    });

    $t->run('Seeder fail-closed: APP_ENV تنظیم‌نشده → تولید (کارخانه بدون --force مسدود)', function () use ($t): void {
        // شبیه‌سازی استقرار اشظتباه / کلون تازه / کانتینر بدون env: APP_ENV حذف می‌شود.
        $prior = getenv('APP_ENV');
        try {
            putenv('APP_ENV');
            // getenv یا false (unset) یا '' برمی‌گرداند — هر دو توسط ?: به production تبدیل می‌شوند.
            $current = getenv('APP_ENV');
            $t->assertTrue($current === false || $current === '', 'APP_ENV must be unset/empty for this test');
            $seeder = \Tavaan\Engines\Seeder\SeederEngineFactory::create();
            $t->expectException(SeederEngineException::class, static fn (): mixed => $seeder->seed('any', [['a' => 'b']]), 'unset APP_ENV must be treated as production (fail-closed, no --force)');
        } finally {
            // بازگردانی env برای جلوگیری از نشت به سایر تست‌ها
            if ($prior === false) {
                putenv('APP_ENV');
            } else {
                putenv('APP_ENV=' . $prior);
            }
        }
    });

    // ===================== Migration =====================
    $t->run('Migration بستهٔ اتمیک: شکست دوم، اولی را rollback و ثبت نمی‌کند', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $tx = new TransactionEngine($db);
        $tx->register();
        $tx->boot();
        $mig = new MigrationEngine($db, $tx);
        $mig->register();
        $mig->boot();
        $t->expectException(MigrationEngineException::class, static fn (): mixed => $mig->run([
            new Migration('m-a', up: static fn (DatabaseEngine $d) => $d->execute('CREATE TABLE "ma" ("v" TEXT)'), down: static fn (DatabaseEngine $d) => $d->execute('DROP TABLE IF EXISTS "ma"')),
            new Migration('m-b', up: static fn (DatabaseEngine $d) => throw new \RuntimeException('b fails'), down: static fn (DatabaseEngine $d) => null),
        ]), 'second migration failure must abort batch');
        $t->assertFalse($db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='ma'") !== [], 'first DDL rolled back');
        $t->assertSame([], $mig->applied(), 'first migration not recorded');
        $tx->shutdown();
        $db->shutdown();
    });

    $t->run('Migration اجرای مجدد idempotent', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $tx = new TransactionEngine($db);
        $tx->register();
        $tx->boot();
        $mig = new MigrationEngine($db, $tx);
        $mig->register();
        $mig->boot();
        $first = $mig->run([
            new Migration('r-a', up: static fn (DatabaseEngine $d) => $d->execute('CREATE TABLE "ra" ("v" TEXT)'), down: static fn (DatabaseEngine $d) => null),
            new Migration('r-b', up: static fn (DatabaseEngine $d) => $d->execute('CREATE TABLE "rb2" ("v" TEXT)'), down: static fn (DatabaseEngine $d) => null),
        ]);
        $t->assertSame(['r-a', 'r-b'], $first);
        $second = $mig->run([
            new Migration('r-a', up: static fn (DatabaseEngine $d) => null, down: static fn (DatabaseEngine $d) => null),
            new Migration('r-b', up: static fn (DatabaseEngine $d) => null, down: static fn (DatabaseEngine $d) => null),
        ]);
        $t->assertSame([], $second, 're-run must skip applied');
        $tx->shutdown();
        $db->shutdown();
    });

    $t->run('Migration rollback(0) بازگردانی LIFO', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $tx = new TransactionEngine($db);
        $tx->register();
        $tx->boot();
        $mig = new MigrationEngine($db, $tx);
        $mig->register();
        $mig->boot();
        $mig->run([
            new Migration('d-a', up: static fn (DatabaseEngine $d) => $d->execute('CREATE TABLE "da" ("v" TEXT)'), down: static fn (DatabaseEngine $d) => $d->execute('DROP TABLE IF EXISTS "da"')),
            new Migration('d-b', up: static fn (DatabaseEngine $d) => $d->execute('CREATE TABLE "db" ("v" TEXT)'), down: static fn (DatabaseEngine $d) => $d->execute('DROP TABLE IF EXISTS "db"')),
            new Migration('d-c', up: static fn (DatabaseEngine $d) => $d->execute('CREATE TABLE "dc" ("v" TEXT)'), down: static fn (DatabaseEngine $d) => $d->execute('DROP TABLE IF EXISTS "dc"')),
        ]);
        $rolled = $mig->rollback(0);
        $t->assertSame(['d-c', 'd-b', 'd-a'], $rolled, 'LIFO order');
        $t->assertSame([], $mig->applied(), 'all reverted');
        $tx->shutdown();
        $db->shutdown();
    });

    $t->run('Migration تخریبی بدون force مسدود', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $tx = new TransactionEngine($db);
        $tx->register();
        $tx->boot();
        $mig = new MigrationEngine($db, $tx);
        $mig->register();
        $mig->boot();
        $t->expectException(MigrationEngineException::class, static fn (): mixed => $mig->run([
            new Migration('destruct', up: static fn (DatabaseEngine $d) => null, down: static fn (DatabaseEngine $d) => null, destructive: true),
        ]), 'destructive without force must throw');
        $tx->shutdown();
        $db->shutdown();
    });

    $t->run('Migration نام نامعتبر رد می‌شود', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $tx = new TransactionEngine($db);
        $tx->register();
        $tx->boot();
        $mig = new MigrationEngine($db, $tx);
        $mig->register();
        $mig->boot();
        $t->expectException(MigrationEngineException::class, static fn (): mixed => $mig->run([
            new Migration('bad name!', up: static fn (DatabaseEngine $d) => null, down: static fn (DatabaseEngine $d) => null),
        ]), 'invalid name must throw');
        $tx->shutdown();
        $db->shutdown();
    });

    // ===================== SchemaBuilder =====================
    $t->run('SchemaBuilder ردِ شناسهٔ مخرب در create/drop + allowlist نوع', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $schema = new SchemaBuilderEngine($db);
        $schema->register();
        $schema->boot();
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => $schema->createTable('users"; --', [new ColumnSpec('id', ColumnType::INTEGER, primary: true)]), 'bad table');
        $t->expectException(\ValueError::class, static fn (): mixed => ColumnType::from('INTEGER; DROP TABLE y'), 'type allowlist rejects injection');
        $schema->createTable('good', [new ColumnSpec('id', ColumnType::INTEGER, nullable: false, primary: true), new ColumnSpec('name', ColumnType::TEXT, nullable: false)]);
        $t->assertTrue(in_array('name', $schema->columns('good'), true));
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => $schema->dropTable('users"; --'), 'bad drop table');
        $schema->shutdown();
        $db->shutdown();
    });

    $t->run('SchemaBuilder alterTable add/drop/rename', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $schema = new SchemaBuilderEngine($db);
        $schema->register();
        $schema->boot();
        $schema->createTable('alt', [new ColumnSpec('id', ColumnType::INTEGER, primary: true)]);
        $schema->alterTable('alt', AlterAction::add(new ColumnSpec('name', ColumnType::TEXT)));
        $t->assertTrue(in_array('name', $schema->columns('alt'), true));
        $schema->alterTable('alt', AlterAction::rename('name', 'label'));
        $t->assertTrue(in_array('label', $schema->columns('alt'), true));
        $schema->alterTable('alt', AlterAction::drop('label'));
        $t->assertFalse(in_array('label', $schema->columns('alt'), true));
        $schema->shutdown();
        $db->shutdown();
    });

    // ===================== Factories =====================
    $t->run('کارخانه‌های اصلاح‌شده نمونهٔ واقعی برمی‌گردانند (بدون TypeError)', function () use ($t): void {
        $t->assertInstanceOf(TransactionEngine::class, \Tavaan\Engines\Transaction\TransactionEngineFactory::create());
        $t->assertInstanceOf(MigrationEngine::class, \Tavaan\Engines\Migration\MigrationEngineFactory::create());
        $t->assertInstanceOf(SeederEngine::class, \Tavaan\Engines\Seeder\SeederEngineFactory::create());
        $t->assertInstanceOf(SchemaBuilderEngine::class, \Tavaan\Engines\SchemaBuilder\SchemaBuilderEngineFactory::create());
        $t->assertInstanceOf(\Tavaan\Engines\Repository\RepositoryEngine::class, \Tavaan\Engines\Repository\RepositoryEngineFactory::create());
        $t->assertInstanceOf(\Tavaan\Engines\OrmCore\OrmCoreEngine::class, \Tavaan\Engines\OrmCore\OrmCoreEngineFactory::create());
        $t->assertInstanceOf(ConnectionPoolEngine::class, \Tavaan\Engines\ConnectionPool\ConnectionPoolEngineFactory::create());
    });

    // ===================== OrmCore SQLi (DOC-FOLLOWUP-011 resolved + DOC-FOLLOWUP-012 resolved) =====================
    $t->run('OrmCore ردِ SQLi شناسهٔ جدول در find/findBy/delete + متادیتا', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $db->execute('CREATE TABLE "users" ("id" INTEGER PRIMARY KEY AUTOINCREMENT, "name" TEXT)');
        $orm = new OrmCoreEngine($db);
        $orm->register();
        $orm->boot();
        $evilTable = 'users" WHERE 1=1 --';
        // find / findBy / delete — data-exfiltration vector باید رد شود (Quoter روی table)
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => $orm->find($evilTable, 1), 'bad table in find must throw (identifier rejected)');
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => $orm->findBy($evilTable, []), 'bad table in findBy must throw');
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => $orm->delete($evilTable, 1), 'bad table in delete must throw');
        // persist اکنون متادیتا می‌پذیرد؛ شناسهٔ جدول در زمان ساخت EntityMetadata از Quoter عبور می‌کند
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => new \Tavaan\Orm\EntityMetadata(table: $evilTable, class: \stdClass::class, fillable: ['name']), 'bad table in EntityMetadata must throw');
        $orm->shutdown();
        $db->shutdown();
    });

    $t->run('OrmCore ردِ تزریق ستون در متادیتا + mass-assignment', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $db->execute('CREATE TABLE "users" ("id" INTEGER PRIMARY KEY, "name" TEXT)');
        $orm = new OrmCoreEngine($db);
        $orm->register();
        $orm->boot();
        // کلید ستون مخرب در fillableِ متادیتا → Quoter در زمان ساخت رد می‌کند (DatabaseEngineException)
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => new \Tavaan\Orm\EntityMetadata(table: 'users', class: \stdClass::class, fillable: ['id, evil) VALUES (?, (SELECT 1)) --']), 'malicious column in fillable must throw at construction');
        // persist با کلید خارج از fillable → mass-assignment guard (Hydration)
        $meta = new \Tavaan\Orm\EntityMetadata(table: 'users', class: \stdClass::class, fillable: ['name']);
        $t->expectException(\Tavaan\Exception\Infrastructure\Hydration::class, static fn (): mixed => $orm->persist($meta, ['col" = 1 OR 1=1 --' => 'x']), 'non-fillable column in persist must be rejected by mass-assignment guard');
        $orm->shutdown();
        $db->shutdown();
    });

    $t->run('OrmCore ردِ تزریق ستون در findBy', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $db->execute('CREATE TABLE "users" ("id" INTEGER PRIMARY KEY, "name" TEXT)');
        $orm = new OrmCoreEngine($db);
        $orm->register();
        $orm->boot();
        $t->expectException(DatabaseEngineException::class, static fn (): mixed => $orm->findBy('users', ['col" = 1 OR 1=1 --' => 1]), 'malicious column key in findBy must throw');
        $orm->shutdown();
        $db->shutdown();
    });

    $t->run('OrmCore رفت‌وبرگشت مسیر خوش (رگرسیون: شناسه‌های معتبر هنوز کار می‌کنند)', function () use ($t): void {
        $db = tavaan_sqlsafety_fresh_db();
        $db->execute('CREATE TABLE "users" ("id" INTEGER PRIMARY KEY AUTOINCREMENT, "name" TEXT, "email" TEXT)');
        $orm = new OrmCoreEngine($db);
        $orm->register();
        $orm->boot();
        $meta = new \Tavaan\Orm\EntityMetadata(table: 'users', class: \stdClass::class, fillable: ['id', 'name', 'email']);
        $id = (int) $orm->persist($meta, ['name' => 'مریم', 'email' => 'm@tavaan.local']);
        $t->assertTrue($id > 0, 'insert must return a positive id');
        $row = $orm->find('users', $id);
        $t->assertSame('مریم', $row['name'] ?? null, 'find must return the inserted row');
        $found = $orm->findBy('users', ['name' => 'مریم']);
        $t->assertSame(1, count($found), 'findBy must match the inserted row');
        $t->assertSame('m@tavaan.local', $found[0]['email']);
        $orm->persist($meta, ['id' => $id, 'name' => 'سارا']); // UPDATE path
        $t->assertSame('سارا', $orm->find('users', $id)['name'], 'update must persist new name');
        $orm->delete('users', $id);
        $t->assertNull($orm->find('users', $id), 'delete must remove the row');
        $orm->shutdown();
        $db->shutdown();
    });
};
