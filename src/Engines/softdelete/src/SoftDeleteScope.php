<?php

declare(strict_types=1);

namespace Tavaan\Engines\SoftDelete;

use Tavaan\Engines\Database\Quoter;
use Tavaan\Orm\ScopeInterface;

/**
 * مقدار-شیء Scope حذف نرم — پیاده‌سازی مرجع ScopeInterface (گروه ۵b).
 *
 * قطعهٔ WHERE نوع‌دار `"<column>" IS NULL` را با شناسهٔ quote‌شده برمی‌گرداند
 * (نه رشتهٔ خام `"deleted_at"`). OrmCore این قطعه را به‌صورت خودکار به پرس‌وجوهای
 * خواندن هر tableی که این scope روی آن ثبت شده باشد می‌AND کند، تا ردیف‌های
 * حذف‌شده هرگز نشت نکنند (رفع نشت opt-in).
 *
 * @see \Tavaan\Orm\ScopeInterface
 */
final readonly class SoftDeleteScope implements ScopeInterface
{
    public function __construct(
        private string $column = 'deleted_at',
    ) {
        Quoter::quote($column); // اعتبارسنجی شناسه در زمان ساخت (انحراف → DatabaseEngineException با nameHash)
    }

    public function apply(): array
    {
        return ['sql' => Quoter::quote($this->column) . ' IS NULL', 'params' => []];
    }

    public function column(): string
    {
        return $this->column;
    }
}
