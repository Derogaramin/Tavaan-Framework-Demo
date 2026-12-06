<?php

declare(strict_types=1);

namespace Tavaan\Orm;

use Tavaan\Engines\Database\Exceptions\DatabaseEngineException;
use Tavaan\Engines\Database\Quoter;
use Tavaan\Exception\Infrastructure\Hydration;

/**
 * متادیتای موجودیت — شیء مقدار تغییرناپذیر (VO) برای راهنمای ORM.
 *
 * مالک متمرکز سیاست mass-assignment در کل گروه ۵: هر شناسهٔ جدول/ستون
 * در زمان ساخت از Quoter::isValid عبور می‌کند (انحراف → DatabaseEngineException
 * با nameHash) تا SQLi شناسه‌ای از طریق متادیتا ممکن نباشد.
 *
 * دو مسیر فیلتر متمایز:
 *  - guardFillable(): مسیر نوشتن (persist/UoW/EntityFactory) — کلید خارج از fillable
 *    → Hydration (حافظ امنیتی mass-assignment، شکست صریح).
 *  - projectFillable(): مسیر خواندن (hydrate) — کلید خارج از fillable بی‌صدا رها
 *    می‌شود (ستون‌های ممیزی DB نباید هیدراتاسیون را بشکنند).
 *
 * fillable خالی = پیکربندی ناقص → guardFillable/projectFillable رد می‌کنند
 * (هیچ کلیدی بدون opt-in صریح نوشته نمی‌شود). guarded اکنون صرفاً مستندسازی است
 * (whitelist برنده است)؛ برای هم‌راستایی با سند نگه داشته شده.
 */
final readonly class EntityMetadata
{
    /**
     * @param class-string $class
     * @param list<string> $fillable
     * @param list<string> $guarded
     * @param array<string, RelationshipSpec> $relationships
     */
    public function __construct(
        public string $table,
        public string $class,
        public array $fillable,
        public array $guarded = [],
        public string $primaryKey = 'id',
        public array $relationships = [],
    ) {
        if (!class_exists($class) && !interface_exists($class)) {
            Hydration::raise('کلاس موجودیت نیست — entity class missing', ['classHash' => hash('sha256', $class)]);
        }
        $this->assertIdentifier($this->table, 'table');
        $this->assertIdentifier($this->primaryKey, 'primaryKey');
        foreach ($this->fillable as $column) {
            $this->assertIdentifier($column, 'fillable');
        }
        foreach ($this->guarded as $column) {
            $this->assertIdentifier($column, 'guarded');
        }
    }

    private function assertIdentifier(string $name, string $field): void
    {
        if (!Quoter::isValid($name)) {
            DatabaseEngineException::raise(
                'شناسهٔ متادیتای موجودیت نامعتبر — invalid entity identifier',
                ['field' => $field, 'nameHash' => hash('sha256', $name)],
            );
        }
    }

    /**
     * مسیر نوشتن: فقط کلیدهای fillable برمی‌گردد؛ هر کلید خارج از fillable
     * → Hydration (رد mass-assignment). fillable خالی نیز رد می‌شود.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public function guardFillable(array $row): array
    {
        if ($this->fillable === []) {
            Hydration::raise(
                'fillable تعریف‌نشده — mass-assignment رد شد (opt-in صریح لازم)',
                ['table' => $this->table],
            );
        }
        $allowed = array_flip($this->fillable);
        $out = [];
        foreach ($row as $key => $value) {
            if (!array_key_exists((string) $key, $allowed)) {
                Hydration::raise(
                    'کلید خارج از fillable — mass-assignment rejected',
                    ['column' => (string) $key, 'fillable' => $this->fillable, 'table' => $this->table],
                );
            }
            $out[$key] = $value;
        }

        return $out;
    }

    /**
     * مسیر خواندن: فقط کلیدهای fillableِ حاضر در row برمی‌گردد؛ بقیه بی‌صدا رها.
     * fillable خالی → آرایهٔ خالی (هیدراتاسیون بدون فیلد).
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public function projectFillable(array $row): array
    {
        if ($this->fillable === []) {
            return [];
        }
        $allowed = array_flip($this->fillable);

        return array_intersect_key($row, $allowed);
    }
}
