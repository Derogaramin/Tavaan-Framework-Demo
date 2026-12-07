<?php

declare(strict_types=1);

namespace Tavaan\Engines\OrmCore;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Database\Quoter;
use Tavaan\Engines\Hydrator\HydratorEngine;
use Tavaan\Engines\IdentityMap\IdentityMapEngine;
use Tavaan\Engines\RelationshipManager\RelationshipManagerEngine;
use Tavaan\Exception\Infrastructure\Hydration;
use Tavaan\Orm\EntityMetadata;
use Tavaan\Orm\ScopeInterface;

/**
 * موتور ۱۰۵ — ORM Core: هاب ماندگاری موجودیت‌ها (phase 270، orm).
 *
 * بازنویسی کامل (DOC-FOLLOWUP-012 resolved): متادیتای موجودیت (EntityMetadata) مالک
 * سیاست fillable و اعتبارسنجی شناسه‌هاست. persist() ردیف را از guardFillable عبور می‌دهد
 * (رد mass-assignment با Hydration) و سپس SQL را با Quoter::quote روی table/pk/ستون‌ها
 * و ? روی مقادیر می‌سازد. کارخانهٔ repository(EntityMetadata) یک GenericRepository واقعی
 * (IdentityMap + fillable + eager-load + limit clamp) برمی‌گرداند.
 *
 * امنیت شناسه: هر table/pk/column پیش از درج در SQL از Quoter عبور می‌کند (الگوی
 * ^[a-zA-Z_][a-zA-Z0-9_]*$؛ انحراف → DatabaseEngineException با nameHash). مقادیر همواره bound با ?.
 * dependsOn: [engine.database] — query-builder حذف شد (OrmCore از Quoter استفاده می‌کند، نه QueryBuilderEngine).
 * Hydrator/IdentityMap به‌صورت lazy در repository() تزریق می‌شوند (boot-dependency نیستند).
 */
final class OrmCoreEngine extends AbstractEngine
{
    /** @var array<string, EntityMetadata> کلاس موجودیت → متادیتا */
    private array $metadataMap = [];

    /** @var array<string, string> نگاشت legacy (منسوخ) */
    private array $tableMap = [];

    private ?RelationshipManagerEngine $relationshipManager = null;

    private ?HydratorEngine $lazyHydrator = null;

    private ?IdentityMapEngine $lazyMap = null;

    /**
     * قلاب Scope افزوده (گروه ۵b، DOC-FOLLOWUP-013): table → ScopeInterface.
     *
     * در صورت ثبت، هر پرس‌وجوی خواندن (find/findFirst/findBy/findManyWhereIn)
     * قطعهٔ scope را به WHERE می‌AND کند تا ردیف‌های ناخواسته (مانند حذف‌شدهٔ نرم)
     * هرگز نشت نکنند. table بدون scope رفتار کاملاً دست‌نخورده می‌ماند (۵۷۶ تست سبز).
     *
     * @var array<string, ScopeInterface>
     */
    private array $scopes = [];

    public function __construct(
        private readonly DatabaseEngine $database,
        private readonly ?HydratorEngine $hydrator = null,
        private readonly ?IdentityMapEngine $identityMap = null,
    ) {}

    public function registerMetadata(string $entityClass, EntityMetadata $meta): void
    {
        $this->metadataMap[$entityClass] = $meta;
    }

    /**
     * ثبت یک Scope افزوده برای یک table (گروه ۵b — DOC-FOLLOWUP-013).
     *
     * پس از ثبت، find/findFirst/findBy/findManyWhereIn روی این table قطعهٔ
     * scope را به WHERE می‌AND کنند. table بدون scope دست‌نخورده می‌ماند.
     */
    public function registerScope(string $table, ScopeInterface $scope): void
    {
        $this->scopes[$table] = $scope;
    }

    public function metadataOf(string $entityClass): EntityMetadata
    {
        if (!isset($this->metadataMap[$entityClass])) {
            Hydration::raise(
                'متادیتای موجودیت ثبت نشده — no metadata registered',
                ['classHash' => hash('sha256', $entityClass)],
            );
        }

        return $this->metadataMap[$entityClass];
    }

    /** @deprecated از registerMetadata() استفاده کنید. */
    public function mapTable(string $entityClass, string $table): void
    {
        $this->tableMap[$entityClass] = $table;
    }

    /** @deprecated از metadataOf()->table استفاده کنید. */
    public function tableOf(string $entityClass): string
    {
        return $this->tableMap[$entityClass] ?? '';
    }

    /** درج/به‌روزرسانی یک ردیف با فیلتر fillable؛ شناسهٔ درج‌شده را برمی‌گرداند. @param array<string, mixed> $row */
    public function persist(EntityMetadata $meta, array $row): int|string
    {
        $row = $meta->guardFillable($row);
        $pk = $meta->primaryKey;
        if (array_key_exists($pk, $row) && $row[$pk] !== null) {
            $id = $row[$pk];
            unset($row[$pk]);

            return $this->executeUpdate($meta->table, $row, [$pk => $id], $id);
        }

        return $this->executeInsert($meta->table, $row);
    }

    /** @return array<string, mixed>|null */
    public function find(string $table, int $id): ?array
    {
        $sql = 'SELECT * FROM ' . Quoter::quote($table) . ' WHERE ' . Quoter::quote('id') . ' = ?';
        $params = [$id];
        $scope = $this->scopeClause($table);
        $sql .= $scope['clause'] . ' LIMIT 1';
        array_push($params, ...$scope['params']);

        $rows = $this->database->query($sql, $params);

        return $rows[0] ?? null;
    }

    /**
     * خواندن یک ردیف با PK بدون اعمال scope‌ها (بypass) — گروه ۵b (DOC-FOLLOWUP-013).
     *
     * متقارنِ find() با scope: برای مسیرهای مدیریتی که باید ردیف حذف‌شدهٔ نرم را
     * ببینند (مانند SoftDelete::restore برای چک تعارض). بدون تغییر امضای/رفتار
     * find() برای فراخوان‌های موجود. شناسه‌ها همچنان از Quoter::quote.
     *
     * @internal BYPASSES soft-delete scope — use ONLY for restore/admin; deleted rows WILL be returned.
     *             فراخوان‌های بیرون از OrmCore نباید این متد را فرابخوانند؛ تحلیل‌گر ایستا
     *             فراخوان‌های خارج از namespace را علامت‌گذاری می‌کند.
     * @return array<string, mixed>|null
     */
    public function findIgnoringScopes(string $table, int $id): ?array
    {
        $rows = $this->database->query(
            'SELECT * FROM ' . Quoter::quote($table)
                . ' WHERE ' . Quoter::quote('id') . ' = ? LIMIT 1',
            [$id],
        );

        return $rows[0] ?? null;
    }

    /** @return list<array<string, mixed>> @param array<string, mixed> $where */
    public function findBy(string $table, array $where = [], int $limit = 100): array
    {
        [$sql, $params] = $this->buildSelect($table, $where, $limit);

        return $this->database->query($sql, $params);
    }

    /** @return array<string, mixed>|null @param array<string, mixed> $where */
    public function findFirst(string $table, array $where): ?array
    {
        [$sql, $params] = $this->buildSelect($table, $where, 1);

        return $this->database->query($sql, $params)[0] ?? null;
    }

    /** @return list<array<string, mixed>> @param list<mixed> $values */
    public function findManyWhereIn(string $table, string $column, array $values, int $limit = 1000): array
    {
        if ($values === []) {
            return [];
        }
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $sql = 'SELECT * FROM ' . Quoter::quote($table)
            . ' WHERE ' . Quoter::quote($column) . ' IN (' . $placeholders . ')';
        $params = array_values($values);
        $scope = $this->scopeClause($table);
        $sql .= $scope['clause'] . ' LIMIT ' . max(1, $limit);
        array_push($params, ...$scope['params']);

        return $this->database->query($sql, $params);
    }

    public function delete(string $table, int $id): void
    {
        $this->database->execute(
            'DELETE FROM ' . Quoter::quote($table) . ' WHERE ' . Quoter::quote('id') . ' = ?',
            [$id],
        );
    }

    /**
     * خواندن ردیف‌های foreignTable از طریق junction (مسیر JOIN).
     *
     * M-1 (گروه ۵b دور ۲، رفع نشت scope-leak via JOIN): این مسیرِ خواندنِ پنجم
     * اکنون مانند find()/findManyWhereIn()/buildSelect() از $this->scopes[$foreignTable]
     * مشورت می‌کند. اگر یک Scope (مانند SoftDeleteScope) روی foreignTable ثبت
     * شده باشد، قطعهٔ scope با پیشوند مستعار `f.` به WHERE می‌AND می‌شود تا
     * ردیف‌های ناخواسته (مانند حذف‌شدهٔ نرم) از طریق JOIN نشت نکنند.
     *
     * امنیت SQLi: قطعهٔ scope از SoftDeleteScope::apply() با Quoter::quote ساخته
     * می‌شود (مانند `"deleted_at" IS NULL`)؛ پیشوند `f.` یک مستعار لفظی است و
     * ستون Quoter-quoted می‌ماند → `f."deleted_at" IS NULL` (بدون رشتهٔ خام).
     * پارامترهای scope با array_push به params متصل می‌شوند (? bound).
     *
     * @return list<array<string, mixed>>
     */
    public function manyToMany(string $junctionTable, string $localFk, string $foreignFk, int $localId, string $foreignTable): array
    {
        $sql = 'SELECT f.* FROM ' . Quoter::quote($junctionTable) . ' j'
            . ' INNER JOIN ' . Quoter::quote($foreignTable) . ' f'
            . ' ON f.' . Quoter::quote('id') . ' = j.' . Quoter::quote($foreignFk)
            . ' WHERE j.' . Quoter::quote($localFk) . ' = ?';
        $params = [$localId];
        $scope = $this->scopeClause($foreignTable, ' AND', 'f.');
        $sql .= $scope['clause'];
        array_push($params, ...$scope['params']);

        return $this->database->query($sql, $params);
    }

    /** شناسهٔ آخرین درج (رشتهٔ خام؛ فراخوان برای int-PK cast کند). */
    public function lastInsertId(): string
    {
        return $this->database->lastInsertId();
    }

    public function repository(EntityMetadata $meta): GenericRepository
    {
        return new GenericRepository($this, $this->map(), $this->hydrator(), $meta);
    }

    public function relationships(): RelationshipManagerEngine
    {
        return $this->relationshipManager ??= new RelationshipManagerEngine($this);
    }

    /**
     * ساخت و اجرای UPDATE با SET پرشده از ستون‌های غیر-PK.
     *
     * U-1 (رفع خطای نحوی empty-set): اگر پس از حذف PK هیچ ستون fillable دیگری
     * باقی نماند (persist با ردیفی فقط شامل PK)، $sets خالی می‌شود و SQLِ
     * «UPDATE "t" SET WHERE "id" = ?» نادرست است. انتخاب دوستانه (no-op):
     * چون هیچ چیزی برای نوشتن نیست، پرس‌وجو زده نمی‌شود، ردیف دست‌نخورده می‌ماند
     * و شناسهٔ درخواست‌شده برگردانده می‌شود (بدون استثنا) — شبیه UPDATE که
     * صفر ردیف را لمس کرد. استثنا گزینه‌ای سخت‌گیرانه‌تر بود، اما no-op با
     * قرارداد idempotentِ persist سازگارتر است و فراخوان را مجبور به try/catch
     * برای ردیف‌های فقط-PK نمی‌کند.
     *
     * @param array<string, mixed> $row @param array<string, mixed> $where
     */
    private function executeUpdate(string $table, array $row, array $where, int|string $id): int|string
    {
        $sets = [];
        $params = [];
        foreach ($row as $column => $value) {
            $sets[] = Quoter::quote($column) . ' = ?';
            $params[] = $value;
        }
        if ($sets === []) {
            // ردیف فقط PK داشت — هیچ ستونی برای SET نیست؛ no-op (۰ ردیف لمس).
            return $id;
        }
        $sql = 'UPDATE ' . Quoter::quote($table) . ' SET ' . implode(', ', $sets)
            . ' WHERE ' . Quoter::quote((string) array_key_first($where)) . ' = ?';
        $params[] = $id;
        $this->database->execute($sql, $params);

        return $id;
    }

    /** @param array<string, mixed> $row */
    private function executeInsert(string $table, array $row): string
    {
        $quoted = array_map(static fn (string $c): string => Quoter::quote($c), array_keys($row));
        $placeholders = implode(', ', array_fill(0, count($quoted), '?'));
        $sql = 'INSERT INTO ' . Quoter::quote($table) . ' (' . implode(', ', $quoted) . ') VALUES (' . $placeholders . ')';
        $this->database->execute($sql, array_values($row));

        return $this->database->lastInsertId();
    }

    /** @return array{string, list<mixed>} @param array<string, mixed> $where */
    private function buildSelect(string $table, array $where, int $limit): array
    {
        $sql = 'SELECT * FROM ' . Quoter::quote($table);
        $params = [];
        $hasWhere = false;
        foreach ($where as $column => $value) {
            $sql .= ($hasWhere ? ' AND' : ' WHERE') . ' ' . Quoter::quote($column) . ' = ?';
            $hasWhere = true;
            $params[] = $value;
        }
        $scope = $this->scopeClause($table, $hasWhere ? ' AND' : ' WHERE');
        $sql .= $scope['clause'];
        array_push($params, ...$scope['params']);
        $sql .= ' LIMIT ' . max(1, $limit);

        return [$sql, $params];
    }

    /**
     * قطعهٔ WHERE متعلق به Scope ثبت‌شده روی $table (گروه ۵b — DOC-FOLLOWUP-013 + M-1).
     *
     * نقطهٔ متمرکز برای مشورتِ scope در همهٔ مسیرهای خواندن (find/findManyWhereIn/
     * buildSelect/manyToMany). اگر Scope‌ای روی $table ثبت شده باشد، قطعهٔ
     * `prefix (alias.sql)` با پارامترهای scope برمی‌گردد؛ وگرنه clause خالی.
     * manyToMany مستعار `f.` را برای foreignTable می‌گذارد تا ستونِ scope روی
     * طرفِ JOIN اعمال شود (رفع نشت scope-leak via JOIN — پوشش ۵/۵ read paths).
     *
     * امنیت SQLi: قطعهٔ scope از ScopeInterface::apply() با Quoter::quote ساخته
     * می‌شود (مانند `"deleted_at" IS NULL`)؛ prefix/alias رشته‌های لفظیِ کنترل‌شده‌اند
     * و ستون Quoter-quoted می‌ماند → `f."deleted_at" IS NULL` (بدون رشتهٔ خام).
     *
     * @return array{clause:string, params:list<mixed>}
     */
    private function scopeClause(string $table, string $prefix = ' AND', string $alias = ''): array
    {
        $scope = $this->scopes[$table] ?? null;
        if ($scope === null) {
            return ['clause' => '', 'params' => []];
        }
        $fragment = $scope->apply();

        return ['clause' => $prefix . ' (' . $alias . $fragment['sql'] . ')', 'params' => $fragment['params']];
    }

    private function hydrator(): HydratorEngine
    {
        return $this->hydrator ?? ($this->lazyHydrator ??= new HydratorEngine());
    }

    private function map(): IdentityMapEngine
    {
        return $this->identityMap ?? ($this->lazyMap ??= new IdentityMapEngine());
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.orm-core', version: '0.1.0', name: 'ORM Core', persianName: 'هستهٔ ORM', layer: 2, phase: 270, group: 'orm', dependsOn: ['engine.database']);
    }
}
