<?php

declare(strict_types=1);

namespace Tavaan\Engines\UnitOfWork;
use Tavaan\Engines\IdentityMap\IdentityMapEngine;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Transaction\TransactionEngine;

/**
 * موتور ۱۰۸ — Unit of Work: واحد کار (phase 300، orm).
 *
 * ثبت New/Dirty/Removed و commit دسته‌ای در تراکنش؛ شکست = rollback و استثنا.
 * وابستگی: engine.transaction، engine.identity-map.
 */
final class UnitOfWorkEngine extends AbstractEngine
{
    /** @var list<array{table:string, row:array<string, mixed>}> */
    private array $new = [];

    /** @var list<array{table:string, id:int, row:array<string, mixed>}> */
    private array $dirty = [];

    /** @var list<array{table:string, id:int}> */
    private array $removed = [];

    public function __construct(
        private readonly TransactionEngine $transaction,
        private readonly IdentityMapEngine $identityMap,
    ) {}

    /** @param array<string, mixed> $row */
    public function registerNew(string $table, array $row): void
    {
        $this->new[] = ['table' => $table, 'row' => $row];
    }

    /** @param array<string, mixed> $row */
    public function registerDirty(string $table, int $id, array $row): void
    {
        $this->dirty[] = ['table' => $table, 'id' => $id, 'row' => $row];
    }

    public function registerRemoved(string $table, int $id): void
    {
        $this->removed[] = ['table' => $table, 'id' => $id];
    }

    public function isClean(): bool
    {
        return $this->new === [] && $this->dirty === [] && $this->removed === [];
    }

    /** @return array{inserted:int, updated:int, deleted:int} */
    public function commit(DatabaseEngine $database): array
    {
        return $this->transaction->run(function () use ($database): array {
            $inserted = 0;
            $updated = 0;
            $deleted = 0;
            foreach ($this->new as $item) {
                $columns = array_keys($item['row']);
                $sql = 'INSERT INTO "' . $item['table'] . '" (' . implode(', ', $columns) . ') VALUES (' . rtrim(str_repeat('?, ', count($columns)), ', ') . ')';
                $database->execute($sql, array_values($item['row']));
                $inserted++;
            }
            foreach ($this->dirty as $item) {
                $row = $item['row'];
                unset($row['id']);
                $sql = 'UPDATE "' . $item['table'] . '" SET ' . implode(', ', array_map(static fn ($c): string => '"' . $c . '" = ?', array_keys($row))) . ' WHERE "id" = ?';
                $database->execute($sql, [...array_values($row), $item['id']]);
                $updated++;
            }
            foreach ($this->removed as $item) {
                $database->execute('DELETE FROM "' . $item['table'] . '" WHERE "id" = ?', [$item['id']]);
                $this->identityMap->remove($item['table'], $item['id']);
                $deleted++;
            }
            $result = ['inserted' => $inserted, 'updated' => $updated, 'deleted' => $deleted];
            $this->new = [];
            $this->dirty = [];
            $this->removed = [];

            return $result;
        });
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.unit-of-work', version: '0.1.0', name: 'Unit of Work', persianName: 'واحد کار', layer: 2, phase: 300, group: 'orm', dependsOn: ['engine.transaction', 'engine.identity-map']);
    }
}
