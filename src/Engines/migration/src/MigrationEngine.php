<?php

declare(strict_types=1);

namespace Tavaan\Engines\Migration;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Database\Quoter;
use Tavaan\Engines\Migration\Exceptions\MigrationEngineException;
use Tavaan\Engines\Transaction\TransactionEngine;

/**
 * موتور ۱۶ — Migration: مهاجرت‌های ردیابی‌شده و قابل بازگردانی (phase 220، persistence).
 *
 * جدول ردیابی _migrations با batch برای بازگردانی مرتب.
 * هر مهاجرت در TransactionEngine->run() پیچیده می‌شود (DDL در SQLite تراکنشی است).
 * rollback(targetVersion) مهاجرت‌های اعمال‌شده را LIFO بازگردانی می‌کند.
 * اعتبارسنجی نام: ^[a-zA-Z0-9_-]+$؛ مهاجرت تخریبی نیازمند force است.
 * وابستگی: engine.database، engine.transaction.
 */
final class MigrationEngine extends AbstractEngine
{
    private const NAME_PATTERN = '/^[a-zA-Z0-9_-]+$/';

    /** @var array<string, callable(DatabaseEngine):void> رجیستر down برای rollback */
    private array $downs = [];

    /** @var array<string, bool> پرچم تخریب هر مهاجرت ثبت‌شده */
    private array $destructive = [];

    public function __construct(
        private readonly DatabaseEngine $database,
        private readonly TransactionEngine $transaction,
    ) {
    }

    private function ensureTracking(): void
    {
        $this->database->execute(
            'CREATE TABLE IF NOT EXISTS "_migrations" '
            . '("name" TEXT PRIMARY KEY, "run_at" TEXT NOT NULL, "batch" INTEGER NOT NULL)',
        );
    }

    /** @param list<Migration> $migrations @return list<string> نام مهاجرت‌های اجرا‌شده */
    public function run(array $migrations, bool $force = false): array
    {
        $this->ensureTracking();
        $this->guardDestructive($migrations, $force);
        $executed = [];
        $done = array_column($this->database->query('SELECT name FROM "_migrations"'), 'name');
        $batch = $this->nextBatch();
        // بستهٔ اتمیک: هر مهاجرت در تراکنش خودش (P8) ولی همه در یک تراکنش بیرونی
        // پیچیده‌اند تا شکستِ یکی، کل بسته را بازگرداند (P11: اولی rollback، not recorded).
        $this->transaction->begin();
        try {
            foreach ($migrations as $migration) {
                $this->assertName($migration->name);
                $this->downs[$migration->name] = $migration->down;
                $this->destructive[$migration->name] = $migration->destructive;
                if (in_array($migration->name, $done, true)) {
                    continue;
                }
                $this->runOne($migration, $batch);
                $executed[] = $migration->name;
                $batch++;
            }
            $this->transaction->commit();
        } catch (\Throwable $e) {
            if ($this->transaction->level() > 0) {
                $this->transaction->rollback();
            }
            throw $e;
        }

        return $executed;
    }

    /**
     * بازگردانی مهاجرت‌های اعمال‌شده تا رسیدن به targetVersion (تعداد باقی‌مانده).
     * down از رجیسترِ پر شده در run() تأمین می‌شود؛ مهاجرت تخریبی نیازمند force است.
     * @return list<string> نام مهاجرت‌های بازگردانی‌شده
     */
    public function rollback(int $targetVersion = 0, bool $force = false): array
    {
        if ($targetVersion < 0) {
            MigrationEngineException::raise('هدف منفی نامعتبر است — invalid target', ['target' => $targetVersion]);
        }
        $this->ensureTracking();
        $applied = $this->appliedWithBatch();
        $rolledBack = [];
        while (count($applied) > $targetVersion) {
            $entry = array_pop($applied);
            $this->assertName($entry['name']);
            $this->guardDestructiveName($entry['name'], $force);
            $down = $this->resolveDown($entry['name']);
            $this->downOne($down, $entry['name']);
            $rolledBack[] = $entry['name'];
        }

        return $rolledBack;
    }

    /** @return list<string> */
    public function applied(): array
    {
        $this->ensureTracking();

        return array_map('strval', array_column(
            $this->database->query('SELECT name FROM "_migrations" ORDER BY batch, rowid'),
            'name',
        ));
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.migration',
            version: '0.1.0',
            name: 'Migration',
            persianName: 'مهاجرت',
            layer: 2,
            phase: 220,
            group: 'persistence',
            dependsOn: ['engine.database', 'engine.transaction'],
        );
    }

    /** @param list<Migration> $migrations */
    private function guardDestructive(array $migrations, bool $force): void
    {
        if ($force) {
            return;
        }
        foreach ($migrations as $migration) {
            if ($migration->destructive) {
                MigrationEngineException::raise(
                    'مهاجرت تخریبی نیازمند --force است — destructive requires --force',
                    ['migrationHash' => hash('sha256', $migration->name)],
                );
            }
        }
    }

    private function runOne(Migration $migration, int $batch): void
    {
        $name = $migration->name;
        $database = $this->database;
        $transaction = $this->transaction;
        try {
            $transaction->run(static function () use ($migration, $database): void {
                ($migration->up)($database);
            });
            $database->execute(
                'INSERT INTO "_migrations" ("name", "run_at", "batch") VALUES (?, ?, ?)',
                [$name, date('c'), $batch],
            );
        } catch (\Throwable $e) {
            MigrationEngineException::raise(
                'مهاجرت شکست خورد — migration failure',
                ['migrationHash' => hash('sha256', $name), 'error' => $e->getMessage()],
                $e,
            );
        }
    }

    private function downOne(callable $down, string $name): void
    {
        $database = $this->database;
        $transaction = $this->transaction;
        try {
            $transaction->run(static function () use ($down, $database): void {
                $down($database);
            });
            $database->execute('DELETE FROM "_migrations" WHERE "name" = ?', [$name]);
        } catch (\Throwable $e) {
            MigrationEngineException::raise(
                'بازگردانی شکست خورد — rollback failure',
                ['migrationHash' => hash('sha256', $name), 'error' => $e->getMessage()],
                $e,
            );
        }
    }

    private function nextBatch(): int
    {
        $rows = $this->database->query('SELECT COALESCE(MAX(batch), 0) + 1 AS b FROM "_migrations"');

        return (int) ($rows[0]['b'] ?? 1);
    }

    /** @return list<array{name:string, batch:int}> */
    private function appliedWithBatch(): array
    {
        $rows = $this->database->query('SELECT name, batch FROM "_migrations" ORDER BY batch, rowid');
        $out = [];
        foreach ($rows as $r) {
            $out[] = ['name' => (string) $r['name'], 'batch' => (int) $r['batch']];
        }
        return $out;
    }

    /**
     * down یک مهاجرت از رجیستر (پر شده در run()) تأمین می‌شود.
     * اگر در این نشست run نشده باشد، ثبت نمی‌شود (محدودیت مستند).
     * @return callable(DatabaseEngine):void
     */
    private function resolveDown(string $name): callable
    {
        if (!isset($this->downs[$name])) {
            MigrationEngineException::raise(
                'down برای مهاجرت ثبت نشده است — no down registered (run() باید در همین نشست فراخوانی شده باشد)',
                ['migrationHash' => hash('sha256', $name)],
            );
        }
        return $this->downs[$name];
    }

    private function guardDestructiveName(string $name, bool $force): void
    {
        if ($force) {
            return;
        }
        if ($this->destructive[$name] ?? false) {
            MigrationEngineException::raise(
                'مهاجرت تخریبی نیازمند --force است — destructive requires --force',
                ['migrationHash' => hash('sha256', $name)],
            );
        }
    }

    private function assertName(string $name): void
    {
        if (preg_match(self::NAME_PATTERN, $name) !== 1) {
            MigrationEngineException::raise(
                'نام مهاجرت نامعتبر — invalid migration name',
                ['nameHash' => hash('sha256', $name)],
            );
        }
    }
}
