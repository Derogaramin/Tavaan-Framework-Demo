<?php

declare(strict_types=1);

namespace Tavaan\Engines\Migration;
use Tavaan\Engines\Database\DatabaseEngine;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۶ — Migration: مهاجرت‌های ردیابی‌شده (phase 220، persistence).
 *
 * جدول ردیابی _migrations؛ اجرای یک‌بار هر مهاجرت؛ شکست = Migration exception.
 * وابستگی: engine.database، engine.query-builder.
 */
final class MigrationEngine extends AbstractEngine
{
    public function __construct(private readonly DatabaseEngine $database)
    {
    }

    private function ensureTracking(): void
    {
        $this->database->execute('CREATE TABLE IF NOT EXISTS "_migrations" ("name" TEXT PRIMARY KEY, "run_at" TEXT NOT NULL)');
    }

    /** @param array<string, callable(DatabaseEngine):void> $migrations نام → کار مهاجرت */
    public function run(array $migrations): array
    {
        $this->ensureTracking();
        $executed = [];
        $done = array_column($this->database->query('SELECT name FROM "_migrations"'), 'name');
        foreach ($migrations as $name => $work) {
            if (in_array($name, $done, true)) {
                continue;
            }
            try {
                $work($this->database);
                $this->database->execute('INSERT INTO "_migrations" ("name", "run_at") VALUES (?, ?)', [$name, date('c')]);
                $executed[] = $name;
            } catch (\Throwable $e) {
                throw \Tavaan\Exception\Infrastructure\Migration::raise(
                    'مهاجرت شکست خورد — migration failure: ' . $name . ' (' . $e->getMessage() . ')',
                    ['migration' => $name],
                    $e,
                );
            }
        }

        return $executed;
    }

    /** @return list<string> */
    public function applied(): array
    {
        $this->ensureTracking();

        return array_map('strval', array_column($this->database->query('SELECT name FROM "_migrations" ORDER BY rowid'), 'name'));
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.migration', version: '0.1.0', name: 'Migration', persianName: 'مهاجرت', layer: 2, phase: 220, group: 'persistence', dependsOn: ['engine.database', 'engine.query-builder']);
    }
}
