<?php

declare(strict_types=1);

namespace Tavaan\Engines\UnitOfWork;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Database\Quoter;
use Tavaan\Engines\IdentityMap\IdentityMapEngine;
use Tavaan\Engines\Querybuilder\QueryBuilderEngine;
use Tavaan\Engines\Transaction\TransactionEngine;
use Tavaan\Engines\UnitOfWork\Exceptions\UnitOfWorkEngineException;
use Tavaan\Orm\EntityMetadata;

/**
 * موتور ۱۰۸ — Unit of Work: واحد کار (phase 300، orm).
 *
 * بازنویسی کامل (رفع ۲ CRITICAL):
 *  - SQLi regression: ساخت SQLِ درج/به‌روزرسانی/حذف به‌طور کامل به QueryBuilderEngine
 *    (toInsert/toUpdate/toDelete) واگذار شد — هر شناسه از Quoter عبور می‌کند و reintroduce
 *    ساختاری ممکن نیست. تنها استثنا به‌روزرسانیِ optimistic-lock است که عبارت
 *    version = version + 1 را با Quoter::quote روی هر دو طرف می‌سازد (اپراتور + literal).
 *  - Mass-assignment: registerNew/registerDirty متادیتا می‌پذیرند و ردیف را از
 *    EntityMetadata::guardFillable عبور می‌دهند (رد با Hydration).
 *  - Rollback consistency: eviction های نقشهٔ هویت در آرایهٔ محلی جمع‌آوری می‌شوند و
 *    تنها پس از commit موفق اعمال می‌شوند؛ هنگام شکست، بافرها و نقشه دست‌نخورده می‌مانند
 *    (try/finally) تا فراخوان بتواند retry کند.
 *  - Optimistic locking: registerDirty با ?int $expectedVersion؛ اگر set شد، UPDATE
 *    شامل version = version + 1 و WHERE ... AND version = ? است؛ rowCount=0 → UoW exception.
 *
 * ترتیب commit: inserts → updates → deletes (هشدار FK: فرزند را پیش از والد ثبتِ حذف کنید).
 * dependsOn: [engine.transaction, engine.identity-map, engine.query-builder].
 */
final class UnitOfWorkEngine extends AbstractEngine
{
    /** @var list<array{table:string, row:array<string, mixed>}> */
    private array $new = [];

    /** @var list<array{table:string, id:int, pk:string, row:array<string, mixed>, expected:?int}> */
    private array $dirty = [];

    /** @var list<array{table:string, id:int, pk:string}> */
    private array $removed = [];

    public function __construct(
        private readonly TransactionEngine $transaction,
        private readonly IdentityMapEngine $identityMap,
        private readonly DatabaseEngine $database,
        private readonly QueryBuilderEngine $queryBuilder,
    ) {}

    /** @param array<string, mixed> $row */
    public function registerNew(EntityMetadata $meta, array $row): void
    {
        $this->new[] = ['table' => $meta->table, 'row' => $meta->guardFillable($row)];
    }

    /** @param array<string, mixed> $row */
    public function registerDirty(EntityMetadata $meta, int $id, array $row, ?int $expectedVersion = null): void
    {
        $this->dirty[] = [
            'table' => $meta->table,
            'id' => $id,
            'pk' => $meta->primaryKey,
            'row' => $meta->guardFillable($row),
            'expected' => $expectedVersion,
        ];
    }

    public function registerRemoved(string $table, int $id, string $pk = 'id'): void
    {
        $this->removed[] = ['table' => $table, 'id' => $id, 'pk' => $pk];
    }

    public function isClean(): bool
    {
        return $this->new === [] && $this->dirty === [] && $this->removed === [];
    }

    public function clear(): void
    {
        $this->new = [];
        $this->dirty = [];
        $this->removed = [];
    }

    /** @return array{inserted:int, updated:int, deleted:int} */
    public function commit(): array
    {
        $evict = [];
        $ok = false;
        try {
            $result = $this->transaction->run(
                function () use (&$evict): array {
                    $inserted = $this->commitInserts();
                    $updated = $this->commitUpdates();
                    $deleted = $this->commitDeletes($evict);

                    return ['inserted' => $inserted, 'updated' => $updated, 'deleted' => $deleted];
                },
            );
            $ok = true;

            return $result;
        } finally {
            if ($ok) {
                $this->applyEvictions($evict);
                $this->clear();
            }
            // هنگام شکست: بافرها و نقشهٔ هویت دست‌نخورده می‌مانند (retry ممکن است).
        }
    }

    private function commitInserts(): int
    {
        $inserted = 0;
        foreach ($this->new as $item) {
            ['sql' => $sql, 'params' => $params] = $this->queryBuilder->toInsert($item['table'], $item['row']);
            $this->database->execute($sql, $params);
            $inserted++;
        }

        return $inserted;
    }

    private function commitUpdates(): int
    {
        $updated = 0;
        foreach ($this->dirty as $item) {
            $this->executeUpdate($item);
            $updated++;
        }

        return $updated;
    }

    /** @param list<array{table:string, id:int}> $evict */
    private function commitDeletes(array &$evict): int
    {
        $deleted = 0;
        foreach ($this->removed as $item) {
            ['sql' => $sql, 'params' => $params] = $this->queryBuilder->toDelete(
                $item['table'],
                [$item['pk'] => $item['id']],
            );
            $this->database->execute($sql, $params);
            $evict[] = ['table' => $item['table'], 'id' => $item['id']];
            $deleted++;
        }

        return $deleted;
    }

    /** @param array{table:string, id:int, pk:string, row:array<string, mixed>, expected:?int} $item */
    private function executeUpdate(array $item): void
    {
        if ($item['expected'] === null) {
            ['sql' => $sql, 'params' => $params] = $this->queryBuilder->toUpdate(
                $item['table'],
                $item['row'],
                [$item['pk'] => $item['id']],
            );
            $this->database->execute($sql, $params);

            return;
        }
        $this->executeVersionedUpdate($item);
    }

    /** @param array{table:string, id:int, pk:string, row:array<string, mixed>, expected:?int} $item */
    private function executeVersionedUpdate(array $item): void
    {
        $row = $item['row'];
        unset($row['version']);
        $sets = [];
        $params = [];
        foreach ($row as $column => $value) {
            $sets[] = Quoter::quote($column) . ' = ?';
            $params[] = $value;
        }
        $sets[] = Quoter::quote('version') . ' = ' . Quoter::quote('version') . ' + 1';
        $sql = 'UPDATE ' . Quoter::quote($item['table']) . ' SET ' . implode(', ', $sets)
            . ' WHERE ' . Quoter::quote($item['pk']) . ' = ? AND ' . Quoter::quote('version') . ' = ?';
        $params[] = $item['id'];
        $params[] = $item['expected'];
        $affected = $this->database->execute($sql, $params);
        if ($affected === 0) {
            UnitOfWorkEngineException::raise(
                'تضاد قفل خوش‌بینانه — optimistic lock conflict (version mismatch)',
                ['table' => $item['table'], 'id' => $item['id']],
            );
        }
    }

    /** @param list<array{table:string, id:int}> $evict */
    private function applyEvictions(array $evict): void
    {
        foreach ($evict as ['table' => $table, 'id' => $id]) {
            $this->identityMap->evict($table, $id);
        }
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.unit-of-work', version: '0.1.0', name: 'Unit of Work', persianName: 'واحد کار', layer: 2, phase: 300, group: 'orm', dependsOn: ['engine.transaction', 'engine.identity-map', 'engine.query-builder']);
    }
}
