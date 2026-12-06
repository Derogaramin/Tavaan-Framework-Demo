<?php

declare(strict_types=1);

namespace Tavaan\Engines\SchemaBuilder;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Database\Quoter;

/**
 * موتور ۱۲۲ — Schema Builder: ساخت شمای جدول (phase 205، persistence).
 *
 * createTable با ColumnSpec[] (نه رشتهٔ خام DDL)؛ renderColumn فقط نشانه‌های
 * allowlist emiti می‌کند؛ همهٔ شناسه‌ها از Quoter::quote عبور می‌کنند.
 * hasTable با placeholder امن است. وابستگی: engine.database.
 */
final class SchemaBuilderEngine extends AbstractEngine
{
    public function __construct(private readonly DatabaseEngine $database)
    {
    }

    /** @param list<ColumnSpec> $columns */
    public function createTable(string $table, array $columns): void
    {
        if ($columns === []) {
            $this->schemaError('ستونی تعریف نشده — no columns', $table);
        }
        $quotedTable = Quoter::quote($table);
        $definitions = [];
        foreach ($columns as $spec) {
            $definitions[] = $this->renderColumn($spec);
        }
        $this->database->execute(
            'CREATE TABLE IF NOT EXISTS ' . $quotedTable . ' (' . implode(', ', $definitions) . ')',
        );
    }

    public function hasTable(string $table): bool
    {
        // جدول با placeholder — امن؛ نیازی به quoteIdentifier نیست.
        $rows = $this->database->query(
            "SELECT name FROM sqlite_master WHERE type = 'table' AND name = ?",
            [$table],
        );

        return $rows !== [];
    }

    public function dropTable(string $table): void
    {
        $this->database->execute('DROP TABLE IF EXISTS ' . Quoter::quote($table));
    }

    /** @return list<string> ستون‌های جدول */
    public function columns(string $table): array
    {
        $rows = $this->database->query('PRAGMA table_info(' . Quoter::quote($table) . ')');

        return array_map(static fn (array $r): string => (string) $r['name'], $rows);
    }

    public function alterTable(string $table, AlterAction $action): void
    {
        $quotedTable = Quoter::quote($table);
        $sql = match ($action->kind) {
            AlterKind::ADD => $this->renderAddColumn($quotedTable, $action),
            AlterKind::DROP => 'ALTER TABLE ' . $quotedTable . ' DROP COLUMN ' . Quoter::quote((string) $action->name),
            AlterKind::RENAME => 'ALTER TABLE ' . $quotedTable
                . ' RENAME COLUMN ' . Quoter::quote((string) $action->name)
                . ' TO ' . Quoter::quote((string) $action->newName),
        };
        $this->database->execute($sql);
    }

    private function renderColumn(ColumnSpec $spec): string
    {
        $name = Quoter::quote($spec->name);
        $type = $this->renderType($spec);
        $parts = [$name, $type];
        if (!$spec->nullable) {
            $parts[] = 'NOT NULL';
        }
        if ($spec->primary) {
            $parts[] = 'PRIMARY KEY';
        }
        if ($spec->unique) {
            $parts[] = 'UNIQUE';
        }
        if ($spec->hasDefault) {
            $parts[] = 'DEFAULT ' . $this->renderDefault($spec->default);
        }
        if ($spec->foreignKey !== null) {
            $parts[] = $this->renderForeignKey($spec->foreignKey);
        }
        return implode(' ', $parts);
    }

    private function renderType(ColumnSpec $spec): string
    {
        if ($spec->type === ColumnType::VARCHAR && $spec->length !== null && $spec->length > 0) {
            return 'VARCHAR(' . (int) $spec->length . ')';
        }
        return $spec->type->value;
    }

    /** پیش‌فرض فقط مقدار توسعه‌دهنده (نه ورودی کاربر)؛ با escape نوع‌محور. */
    private function renderDefault(mixed $default): string
    {
        if ($default === null) {
            return 'NULL';
        }
        if (is_bool($default)) {
            return $default ? '1' : '0';
        }
        if (is_int($default) || is_float($default)) {
            return (string) $default;
        }
        if (is_string($default)) {
            return "'" . str_replace("'", "''", $default) . "'";
        }
        $this->schemaError('پیش‌فرض نامعتبر — invalid default', '');
    }

    /** @param array{string,string} $fk */
    private function renderForeignKey(array $fk): string
    {
        [$table, $col] = $fk;
        return 'REFERENCES ' . Quoter::quote($table) . '(' . Quoter::quote($col) . ')';
    }

    private function renderAddColumn(string $quotedTable, AlterAction $action): string
    {
        if ($action->column === null) {
            $this->schemaError('ADD نیازمند ColumnSpec است — ADD requires ColumnSpec', '');
        }
        return 'ALTER TABLE ' . $quotedTable . ' ADD COLUMN ' . $this->renderColumn($action->column);
    }

    /** @return never */
    private function schemaError(string $message, string $table): void
    {
        \Tavaan\Engines\SchemaBuilder\Exceptions\SchemaBuilderEngineException::raise(
            $message,
            ['tableHash' => hash('sha256', $table)],
        );
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.schema-builder',
            version: '0.1.0',
            name: 'Schema Builder',
            persianName: 'سازندهٔ شما',
            layer: 2,
            phase: 205,
            group: 'persistence',
            dependsOn: ['engine.database'],
        );
    }
}
