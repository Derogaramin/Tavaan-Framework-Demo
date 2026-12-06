<?php

declare(strict_types=1);

namespace Tavaan\Engines\Seeder;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Database\Quoter;
use Tavaan\Engines\Seeder\Exceptions\SeederEngineException;

/**
 * موتور ۲۰ — Seeder: بذرکاری داده (phase 260، persistence).
 *
 * محافظ تولید: APP_ENV=production بدون --force → استثنا. توجه: کارخانهٔ
 * SeederEngineFactory در صورت تنظیم‌نبودن APP_ENV (استقرار اشتباه، کلون تازه،
 * کانتینر بدون env) fail-closed عمل می‌کند و env را 'production' فرض می‌کند —
 * یعنی seed() بدون --force مسدود می‌ماند تا تنظیم صریح APP_ENV به development/
 * testing/staging. سازندهٔ مستقیم با env='' همچنان غیرتولید در نظر گرفته می‌شود
 * (تنها برای آزمون‌های صریح).
 * حالت‌های idempotency: insert (پیش‌فرض) | upsert (ON CONFLICT) | truncate (DELETE قبلی، نیازمند force).
 * همهٔ شناسه‌ها از Quoter::quote عبور می‌کنند؛ درج پارامتری؛ پوشش تراکنشی.
 * خروجی ساخت‌یافته: ['inserted'=>N, 'skipped'=>M, 'table'=>...].
 * وابستگی: engine.database.
 */
final class SeederEngine extends AbstractEngine
{
    public const MODE_INSERT = 'insert';
    public const MODE_UPSERT = 'upsert';
    public const MODE_TRUNCATE = 'truncate';
    private const MODES = [self::MODE_INSERT, self::MODE_UPSERT, self::MODE_TRUNCATE];
    private const PRODUCTION = 'production';

    public function __construct(
        private readonly DatabaseEngine $database,
        private readonly string $env = '',
    ) {
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array{inserted:int, skipped:int, table:string}
     */
    public function seed(string $table, array $rows, string $mode = self::MODE_INSERT, bool $force = false): array
    {
        $this->guardMode($mode);
        $this->guardProduction($force);
        if ($mode === self::MODE_TRUNCATE && !$force) {
            SeederEngineException::raise(
                'حالت truncate نیازمند --force است — truncate requires --force',
                ['mode' => $mode, 'env' => $this->env],
            );
        }
        $quotedTable = Quoter::quote($table);

        $inserted = 0;
        $skipped = 0;
        $pdo = $this->database->pdo();
        $pdo->beginTransaction();
        try {
            if ($mode === self::MODE_TRUNCATE) {
                $pdo->exec('DELETE FROM ' . $quotedTable);
            }
            foreach ($rows as $row) {
                $this->insertRow($quotedTable, $row, $mode);
                $inserted++;
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $this->safeRollback($pdo);
            SeederEngineException::raise(
                'بذرکاری شکست خورد — seeder failure',
                ['tableHash' => hash('sha256', $table), 'mode' => $mode, 'error' => $e->getMessage()],
                $e,
            );
        }

        return ['inserted' => $inserted, 'skipped' => $skipped, 'table' => $table];
    }

    /** @param array<string, mixed> $row */
    private function insertRow(string $quotedTable, array $row, string $mode): void
    {
        if ($row === []) {
            return;
        }
        $columns = [];
        $values = [];
        foreach ($row as $column => $value) {
            $columns[] = Quoter::quote($column);
            $values[] = $value;
        }
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $sql = 'INSERT INTO ' . $quotedTable . ' (' . implode(', ', $columns) . ') VALUES (' . $placeholders . ')';
        if ($mode === self::MODE_UPSERT) {
            $sql .= $this->renderUpsertClause($row);
        }
        $this->database->execute($sql, $values);
    }

    /** @param array<string, mixed> $row */
    private function renderUpsertClause(array $row): string
    {
        if (!array_key_exists('id', $row)) {
            SeederEngineException::raise(
                'upsert نیازمند ستون id است — upsert requires id column',
                [],
            );
        }
        $sets = [];
        foreach (array_keys($row) as $column) {
            if ($column === 'id') {
                continue;
            }
            $sets[] = Quoter::quote($column) . ' = excluded.' . Quoter::quote($column);
        }
        $setClause = $sets === [] ? '' : ' UPDATE SET ' . implode(', ', $sets);
        return ' ON CONFLICT(' . Quoter::quote('id') . ') DO' . ($setClause === '' ? ' NOTHING' : $setClause);
    }

    private function guardMode(string $mode): void
    {
        if (!in_array($mode, self::MODES, true)) {
            SeederEngineException::raise(
                'حالت نامعتبر — invalid mode',
                ['modeHash' => hash('sha256', $mode)],
            );
        }
    }

    private function guardProduction(bool $force): void
    {
        if ($this->env === self::PRODUCTION && !$force) {
            SeederEngineException::raise(
                'بذرکاری در تولید مسدود است — seeder blocked in production, use --force',
                ['env' => $this->env],
            );
        }
    }

    private function safeRollback(\PDO $pdo): void
    {
        if ($pdo->inTransaction()) {
            try {
                $pdo->rollBack();
            } catch (\Throwable) {
                // بهترین تلاش
            }
        }
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.seeder',
            version: '0.1.0',
            name: 'Seeder',
            persianName: 'بذرکار',
            layer: 2,
            phase: 260,
            group: 'persistence',
            dependsOn: ['engine.database'],
        );
    }
}
