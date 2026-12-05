<?php

declare(strict_types=1);

namespace Tavaan\Engines\SchemaBuilder;
use Tavaan\Engines\Database\DatabaseEngine;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۲۲ — Schema Builder: ساخت شمای جدول (phase 205، persistence).
 *
 * createTable با تعریف ستون‌ها؛ hasTable/dropTable از sqlite_master.
 * وابستگی: engine.database.
 */
final class SchemaBuilderEngine extends AbstractEngine
{
    public function __construct(private readonly DatabaseEngine $database)
    {
    }

    /** @param array<string, string> $columns نگاشت نام → تعریف (مثل 'INTEGER PRIMARY KEY AUTOINCREMENT') */
    public function createTable(string $table, array $columns): void
    {
        $definitions = [];
        foreach ($columns as $name => $definition) {
            $definitions[] = '"' . $name . '" ' . $definition;
        }
        $this->database->execute('CREATE TABLE IF NOT EXISTS "' . $table . '" (' . implode(', ', $definitions) . ')');
    }

    public function hasTable(string $table): bool
    {
        $rows = $this->database->query(
            "SELECT name FROM sqlite_master WHERE type = 'table' AND name = ?",
            [$table],
        );

        return $rows !== [];
    }

    public function dropTable(string $table): void
    {
        $this->database->execute('DROP TABLE IF EXISTS "' . $table . '"');
    }

    /** @return list<string> ستون‌های جدول */
    public function columns(string $table): array
    {
        $rows = $this->database->query('PRAGMA table_info("' . $table . '")');

        return array_map(static fn (array $r): string => (string) $r['name'], $rows);
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.schema-builder', version: '0.1.0', name: 'Schema Builder', persianName: 'سازندهٔ شما', layer: 2, phase: 205, group: 'persistence', dependsOn: ['engine.database']);
    }
}
