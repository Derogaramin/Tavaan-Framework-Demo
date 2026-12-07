<?php

declare(strict_types=1);

namespace Tavaan\Orm;

/**
 * قلاب Scope افزوده (additive) روی OrmCore — گروه ۵b (DOC-FOLLOWUP-013).
 *
 * یک Scope یک قطعهٔ SQL نوع‌دار است که OrmCore به‌صورت خودکار در WHERE پرس‌وجوهای
 * خواندن (find/findFirst/findBy/findManyWhereIn) آن را AND می‌کند تا ردیف‌های
 * ناخواسته (مانند حذف‌شدهٔ نرم) هرگز نشت نکنند.
 *
 * قرارداد:
 *  - apply(): قطعهٔ SQL (بدون WHERE) + پارامترهای bound را برمی‌گرداند؛
 *    شناسه‌ها باید پیشاپیش از Quoter::quote عبور کرده باشند (تزریق SQL شناسه صفر).
 *  - table-keyed است: OrmCore هر table را حداکثر یک scope ثبت‌شده می‌بیند.
 *  - OPT-OUT در سطح table: اگر tableی scope ثبت‌نشده داشته باشد، رفتار OrmCore
 *    کاملاً دست‌نخورده می‌ماند (۵۷۶ تست موجود سبز می‌مانند).
 *
 * پیاده‌سازی مرجع: Tavaan\Engines\SoftDelete\SoftDeleteScope.
 *
 * @return array{sql: string, params: list<mixed>}
 */
interface ScopeInterface
{
    /**
     * قطعهٔ WHERE نوع‌دار برای AND شدن به پرس‌وجوی پایه.
     *
     * @return array{sql: string, params: list<mixed>}
     */
    public function apply(): array;
}
