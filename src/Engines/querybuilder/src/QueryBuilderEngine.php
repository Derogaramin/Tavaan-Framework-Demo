<?php

declare(strict_types=1);

namespace Tavaan\Engines\QueryBuilder;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۵ — Query Builder: سازندهٔ SQL نوع‌دار (phase 210، persistence).
 *
 * SELECT/INSERT/UPDATE/DELETE با شرط‌های پارامتری؛ خروجی [sql, params].
 * وابستگی: engine.database.
 */
final class QueryBuilderEngine extends AbstractEngine
{
    /** @var array<string, mixed> */
    private array $builder = [];

    public function reset(): self
    {
        $this->builder = [];

        return $this;
    }

    public function select(array $columns = ['*']): self
    {
        $this->builder['columns'] = $columns;

        return $this;
    }

    public function from(string $table): self
    {
        $this->builder['table'] = $table;

        return $this;
    }

    /** شرط AND ساده؛ پارامتری. */
    public function where(string $column, string $operator, mixed $value): self
    {
        $this->builder['where'][] = [$column, $operator, $value];

        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $this->builder['order'][] = [$column, strtoupper($direction)];

        return $this;
    }

    public function limit(int $limit, int $offset = 0): self
    {
        $this->builder['limit'] = $limit;
        $this->builder['offset'] = $offset;

        return $this;
    }

    /** @return array{sql:string, params:list<mixed>} */
    public function toSelect(): array
    {
        $table = $this->builder['table'] ?? '';
        if ($table === '') {
            \Tavaan\Exception\Infrastructure\Query::raise('جدول تعیین نشده — table not set', []);
        }
        $columns = $this->builder['columns'] ?? ['*'];
        $sql = 'SELECT ' . implode(', ', $columns) . ' FROM "' . $table . '"';
        $params = [];
        foreach ($this->builder['where'] ?? [] as [$column, $operator, $value]) {
            $sql .= (isset($hasWhere) ? ' AND' : ' WHERE');
            $hasWhere = true;
            if ($value === null && strtoupper($operator) === '=') {
                $sql .= ' "' . $column . '" IS NULL';
                continue;
            }
            $sql .= ' "' . $column . '" ' . $operator . ' ?';
            $params[] = $value;
        }
        foreach ($this->builder['order'] ?? [] as [$column, $direction]) {
            $sql .= (isset($hasOrder) ? ', ' : ' ORDER BY') . ' "' . $column . '" ' . ($direction === 'DESC' ? 'DESC' : 'ASC');
            $hasOrder = true;
        }
        if (isset($this->builder['limit'])) {
            $sql .= ' LIMIT ' . (int) $this->builder['limit'] . ' OFFSET ' . (int) ($this->builder['offset'] ?? 0);
        }

        return ['sql' => $sql, 'params' => $params];
    }

    /** @return array{sql:string, params:list<mixed>} @param array<string, mixed> $row */
    public function toInsert(string $table, array $row): array
    {
        $columns = array_keys($row);
        $sql = 'INSERT INTO "' . $table . '" (' . implode(', ', $columns) . ') VALUES (' . rtrim(str_repeat('?, ', count($columns)), ', ') . ')';

        return ['sql' => $sql, 'params' => array_values($row)];
    }

    /** @return array{sql:string, params:list<mixed>} @param array<string, mixed> $row */
    public function toUpdate(string $table, array $row, array $where): array
    {
        $sets = [];
        $params = [];
        foreach ($row as $column => $value) {
            $sets[] = '"' . $column . '" = ?';
            $params[] = $value;
        }
        $sql = 'UPDATE "' . $table . '" SET ' . implode(', ', $sets);
        foreach ($where as $column => $value) {
            $sql .= (isset($hasWhere) ? ' AND' : ' WHERE') . ' "' . $column . '" = ?';
            $hasWhere = true;
            $params[] = $value;
        }

        return ['sql' => $sql, 'params' => $params];
    }

    /** @return array{sql:string, params:list<mixed>} */
    public function toDelete(string $table, array $where): array
    {
        $sql = 'DELETE FROM "' . $table . '"';
        $params = [];
        foreach ($where as $column => $value) {
            $sql .= (isset($hasWhere) ? ' AND' : ' WHERE') . ' "' . $column . '" = ?';
            $hasWhere = true;
            $params[] = $value;
        }

        return ['sql' => $sql, 'params' => $params];
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.query-builder', version: '0.1.0', name: 'Query Builder', persianName: 'سازندهٔ پرس‌وجو', layer: 2, phase: 210, group: 'persistence', dependsOn: ['engine.database']);
    }
}
