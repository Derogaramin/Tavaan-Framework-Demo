<?php

declare(strict_types=1);

namespace Tavaan\Engines\QueryBuilder;

use Tavaan\Engines\Database\Quoter;
use Tavaan\Engines\QueryBuilder\Exceptions\QueryBuilderEngineException;

/**
 * رندرکنندهٔ قطعات SQL برای QueryBuilder — جداسازی منطق رندر از جمع‌آوری حالت.
 *
 * همهٔ شناسه‌ها از Quoter::quote عبور می‌کنند؛ اپراتورها از allowlict QueryBuilder
 * پیش‌تر تأیید شده‌اند. این کلاس فقط قطعات ایمن می‌سازد.
 */
final class QueryRenderer
{
    /** @param list<string> $columns — `*` به‌عنوان لفظ خاص مجاز است. */
    public static function columns(array $columns): string
    {
        $out = [];
        foreach ($columns as $column) {
            $out[] = $column === '*' ? '*' : Quoter::quote($column);
        }
        return implode(', ', $out);
    }

    /** @param list<array{string,string,mixed}> $clauses @param list<mixed> $params */
    public static function where(array $clauses, array &$params): string
    {
        $sql = '';
        $hasWhere = false;
        foreach ($clauses as [$column, $operator, $value]) {
            $sql .= $hasWhere ? ' AND' : ' WHERE';
            $hasWhere = true;
            $sql .= self::clause($column, $operator, $value, $params);
        }
        return $sql;
    }

    /** @param array<string, mixed> $where @param list<mixed> $params */
    public static function whereMap(array $where, array &$params): string
    {
        $sql = '';
        $hasWhere = false;
        foreach ($where as $column => $value) {
            $sql .= $hasWhere ? ' AND' : ' WHERE';
            $hasWhere = true;
            $sql .= ' ' . Quoter::quote($column) . ' = ?';
            $params[] = $value;
        }
        return $sql;
    }

    /** @param list<array{string,string}> $order */
    public static function order(array $order): string
    {
        $sql = '';
        $hasOrder = false;
        foreach ($order as [$column, $direction]) {
            $sql .= ($hasOrder ? ', ' : ' ORDER BY') . ' ' . $column . ' ' . $direction;
            $hasOrder = true;
        }
        return $sql;
    }

    /** @param list<mixed> $params */
    private static function clause(string $quotedColumn, string $operator, mixed $value, array &$params): string
    {
        if ($value === null && in_array($operator, ['=', 'IS'], true)) {
            return ' ' . $quotedColumn . ' IS NULL';
        }
        if ($operator === 'IS NOT' && $value === null) {
            return ' ' . $quotedColumn . ' IS NOT NULL';
        }
        if (in_array($operator, ['IN', 'NOT IN'], true)) {
            return self::in($quotedColumn, $operator, $value, $params);
        }
        $params[] = $value;
        return ' ' . $quotedColumn . ' ' . $operator . ' ?';
    }

    /** @param list<mixed> $params */
    private static function in(string $quotedColumn, string $operator, mixed $value, array &$params): string
    {
        if (!is_array($value) || $value === []) {
            QueryBuilderEngineException::raise(
                'IN نیازمند آرایهٔ غیرخالی — IN requires non-empty array',
                ['operator' => $operator],
            );
        }
        $placeholders = implode(', ', array_fill(0, count($value), '?'));
        foreach ($value as $v) {
            $params[] = $v;
        }
        return ' ' . $quotedColumn . ' ' . $operator . ' (' . $placeholders . ')';
    }
}
