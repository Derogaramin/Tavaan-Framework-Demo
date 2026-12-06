<?php

declare(strict_types=1);

namespace Tavaan\Engines\OrmCore;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Transaction\TransactionEngine;

/**
 * موتور ۱۰۵ — ORM Core: نگاشت موجودیت/جدول (phase 270، orm).
 *
 * persist/find/delete عمومی + کارخانهٔ Repository با موجودیت نوع‌دار.
 * وابستگی: engine.database، engine.query-builder.
 */
final class OrmCoreEngine extends AbstractEngine
{
    /** @var array<string, string> کلاس موجودیت → جدول */
    private array $tableMap = [];

    public function __construct(private readonly DatabaseEngine $database)
    {
    }

    public function mapTable(string $entityClass, string $table): void
    {
        $this->tableMap[$entityClass] = $table;
    }

    public function tableOf(string $entityClass): string
    {
        if (!isset($this->tableMap[$entityClass])) {
            \Tavaan\Exception\Infrastructure\Hydration::raise('نگاشت جدول برای موجودیت نیست — no table mapping: ' . $entityClass, ['class' => $entityClass]);
        }

        return $this->tableMap[$entityClass];
    }

    /** درج/به‌روزرسانی یک ردیف؛ شناسه درج‌شده را برمی‌گرداند. @param array<string, mixed> $row */
    public function persist(string $table, array $row): int
    {
        if (isset($row['id']) && $row['id'] !== null) {
            $id = (int) $row['id'];
            $sets = $row;
            unset($sets['id']);
            $sql = 'UPDATE "' . $table . '" SET ' . implode(', ', array_map(static fn ($c): string => '"' . $c . '" = ?', array_keys($sets))) . ' WHERE "id" = ?';
            $this->database->execute($sql, [...array_values($sets), $id]);

            return $id;
        }
        $columns = array_keys($row);
        $sql = 'INSERT INTO "' . $table . '" (' . implode(', ', $columns) . ') VALUES (' . rtrim(str_repeat('?, ', count($columns)), ', ') . ')';
        $this->database->execute($sql, array_values($row));

        // شناسهٔ درج را به‌صورت خام می‌گیریم و به int cast می‌کنیم (compat با نوع بازگشتی int).
        // این یک اصلاح سازگاری است (NOT رفع SQLi شناسه — DOC-FOLLOWUP-011).
        return (int) $this->database->lastInsertId();
    }

    /** @return array<string, mixed>|null */
    public function find(string $table, int $id): ?array
    {
        $rows = $this->database->query('SELECT * FROM "' . $table . '" WHERE "id" = ? LIMIT 1', [$id]);

        return $rows[0] ?? null;
    }

    /** @return list<array<string, mixed>> @param array<string, mixed> $where */
    public function findBy(string $table, array $where = [], int $limit = 100): array
    {
        $sql = 'SELECT * FROM "' . $table . '"';
        $params = [];
        foreach ($where as $column => $value) {
            $sql .= (isset($hasWhere) ? ' AND' : ' WHERE') . ' "' . $column . '" = ?';
            $hasWhere = true;
            $params[] = $value;
        }
        $sql .= ' LIMIT ' . $limit;

        return $this->database->query($sql, $params);
    }

    public function delete(string $table, int $id): void
    {
        $this->database->execute('DELETE FROM "' . $table . '" WHERE "id" = ?', [$id]);
    }

    /**
     * کارخانهٔ مخزن نوع‌دار برای یک جدول.
     *
     * @param class-string $entityClass
     */
    public function repository(string $table, string $entityClass): object
    {
        return new class($this, $table, $entityClass) implements \Tavaan\Engines\Repository\RepositoryContract {
            public function __construct(
                private readonly OrmCoreEngine $orm,
                private readonly string $table,
                private readonly string $entityClass,
            ) {}

            public function find(int $id): ?object
            {
                $row = $this->orm->find($this->table, $id);

                return $row === null ? null : \Tavaan\Engines\Hydrator\HydratorEngine::hydrate($row, $this->entityClass);
            }

            /** @return list<object> @param array<string, mixed> $where */
            public function findBy(array $where = [], int $limit = 100): array
            {
                return array_map(
                    fn (array $row): object => \Tavaan\Engines\Hydrator\HydratorEngine::hydrate($row, $this->entityClass),
                    $this->orm->findBy($this->table, $where, $limit),
                );
            }

            /** @param object|array<string, mixed> $entity */
            public function save(object|array $entity): int
            {
                $row = is_array($entity) ? $entity : \Tavaan\Engines\Hydrator\HydratorEngine::extract($entity);

                return $this->orm->persist($this->table, $row);
            }

            public function delete(int $id): void
            {
                $this->orm->delete($this->table, $id);
            }
        };
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.orm-core', version: '0.1.0', name: 'ORM Core', persianName: 'هستهٔ ORM', layer: 2, phase: 270, group: 'orm', dependsOn: ['engine.database', 'engine.query-builder']);
    }
}
