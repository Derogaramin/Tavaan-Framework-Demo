<?php

declare(strict_types=1);

namespace Tavaan\Engines\QueryBuilder;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Database\Quoter;
use Tavaan\Engines\QueryBuilder\Exceptions\QueryBuilderEngineException;

/**
 * موتور ۱۵ — Query Builder: سازندهٔ SQL نوع‌دار (phase 210، persistence).
 *
 * SELECT/INSERT/UPDATE/DELETE با شرط‌های پارامتری؛ خروجی [sql, params].
 * ریشهٔ رفع SQLi شناسه/اپراتور: هر شناسه از Quoter::quote عبور می‌کند (از طریق
 * QueryRenderer)؛ اپراتورها فقط از allowlist؛ IN/NOT IN با آرایه بسط می‌یابد.
 * سازندهٔ خالص (Quoter استاتیک، بدون نمونهٔ DatabaseEngine)؛ dependsOn: [].
 */
final class QueryBuilderEngine extends AbstractEngine
{
    /** @var list<string> اپراتورهای مجاز */
    private const OPERATORS = [
        '=', '!=', '<>', '<', '<=', '>', '>=',
        'LIKE', 'NOT LIKE', 'IN', 'NOT IN', 'IS', 'IS NOT',
    ];

    private const DIRECTIONS = ['ASC', 'DESC'];

    /** @var array<string, mixed> */
    private array $builder = [];

    public function reset(): self
    {
        $this->builder = [];
        return $this;
    }

    /** @param list<string> $columns — `*` فقط به‌عنوان لفظ خاص در select مجاز است. */
    public function select(array $columns = ['*']): self
    {
        foreach ($columns as $column) {
            if ($column !== '*') {
                Quoter::quote($column); // اعتبارسنجی (در صورت نامعتبر پرتاب می‌کند)
            }
        }
        $this->builder['columns'] = $columns;
        return $this;
    }

    public function from(string $table): self
    {
        $this->builder['table'] = Quoter::quote($table);
        return $this;
    }

    /** شرط AND؛ پارامتری. اپراتور از allowlist؛ IN/NOT IN آرایه می‌پذیرد. */
    public function where(string $column, string $operator, mixed $value): self
    {
        $op = strtoupper(trim($operator));
        if (!in_array($op, self::OPERATORS, true)) {
            QueryBuilderEngineException::raise(
                'اپراتور غیرمجاز — operator not allowed',
                ['opHash' => hash('sha256', $operator)],
            );
        }
        $this->builder['where'][] = [Quoter::quote($column), $op, $value];
        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $dir = strtoupper($direction);
        if (!in_array($dir, self::DIRECTIONS, true)) {
            QueryBuilderEngineException::raise(
                'جهت مرتب‌سازی غیرمجاز — direction not allowed',
                ['dirHash' => hash('sha256', $direction)],
            );
        }
        $this->builder['order'][] = [Quoter::quote($column), $dir];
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
            QueryBuilderEngineException::raise('جدول تعیین نشده — table not set', []);
        }
        $columns = $this->builder['columns'] ?? ['*'];
        $params = [];
        $sql = 'SELECT ' . QueryRenderer::columns($columns) . ' FROM ' . $table;
        $sql .= QueryRenderer::where($this->builder['where'] ?? [], $params);
        $sql .= QueryRenderer::order($this->builder['order'] ?? []);
        if (isset($this->builder['limit'])) {
            $sql .= ' LIMIT ' . (int) $this->builder['limit']
                . ' OFFSET ' . (int) ($this->builder['offset'] ?? 0);
        }
        return $this->finish($sql, $params);
    }

    /** @return array{sql:string, params:list<mixed>} @param array<string, mixed> $row */
    public function toInsert(string $table, array $row): array
    {
        $columns = [];
        foreach (array_keys($row) as $column) {
            $columns[] = Quoter::quote($column);
        }
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $sql = 'INSERT INTO ' . Quoter::quote($table)
            . ' (' . implode(', ', $columns) . ') VALUES (' . $placeholders . ')';
        return $this->finish($sql, array_values($row));
    }

    /** @return array{sql:string, params:list<mixed>} @param array<string, mixed> $row @param array<string, mixed> $where */
    public function toUpdate(string $table, array $row, array $where): array
    {
        $sets = [];
        $params = [];
        foreach ($row as $column => $value) {
            $sets[] = Quoter::quote($column) . ' = ?';
            $params[] = $value;
        }
        $sql = 'UPDATE ' . Quoter::quote($table) . ' SET ' . implode(', ', $sets);
        $sql .= QueryRenderer::whereMap($where, $params);
        return $this->finish($sql, $params);
    }

    /** @return array{sql:string, params:list<mixed>} @param array<string, mixed> $where */
    public function toDelete(string $table, array $where): array
    {
        $params = [];
        $sql = 'DELETE FROM ' . Quoter::quote($table);
        $sql .= QueryRenderer::whereMap($where, $params);
        return $this->finish($sql, $params);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.query-builder',
            version: '0.1.0',
            name: 'Query Builder',
            persianName: 'سازندهٔ پرس‌وجو',
            layer: 2,
            phase: 210,
            group: 'persistence',
            dependsOn: [],
        );
    }

    /** @param list<mixed> $params */
    private function finish(string $sql, array $params): array
    {
        $this->builder = []; // نشت حالت بین ساخت‌ها نباشد
        return ['sql' => $sql, 'params' => $params];
    }
}
