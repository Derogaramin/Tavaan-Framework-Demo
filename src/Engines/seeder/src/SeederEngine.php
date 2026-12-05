<?php

declare(strict_types=1);

namespace Tavaan\Engines\Seeder;
use Tavaan\Engines\Database\DatabaseEngine;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۲۰ — Seeder: بذرکاری داده (phase 260، persistence).
 *
 * درج دسته‌ای ردیف‌ها با تراکنش؛ گزارش تعداد درج‌شده.
 * وابستگی: engine.database.
 */
final class SeederEngine extends AbstractEngine
{
    public function __construct(private readonly DatabaseEngine $database)
    {
    }

    /** @param list<array<string, mixed>> $rows */
    public function seed(string $table, array $rows): int
    {
        if ($rows === []) {
            return 0;
        }
        $inserted = 0;
        $this->database->pdo()->beginTransaction();
        try {
            foreach ($rows as $row) {
                $columns = array_keys($row);
                $sql = 'INSERT INTO "' . $table . '" (' . implode(', ', $columns) . ') VALUES (' . rtrim(str_repeat('?, ', count($columns)), ', ') . ')';
                $this->database->execute($sql, array_values($row));
                $inserted++;
            }
            $this->database->pdo()->commit();
        } catch (\Throwable $e) {
            if ($this->database->pdo()->inTransaction()) {
                $this->database->pdo()->rollBack();
            }
            throw \Tavaan\Exception\Infrastructure\Seeder::raise(
                'بذرکاری شکست خورد — seeder failure: ' . $e->getMessage(),
                ['table' => $table],
                $e,
            );
        }

        return $inserted;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.seeder', version: '0.1.0', name: 'Seeder', persianName: 'بذرکار', layer: 2, phase: 260, group: 'persistence', dependsOn: ['engine.database']);
    }
}
