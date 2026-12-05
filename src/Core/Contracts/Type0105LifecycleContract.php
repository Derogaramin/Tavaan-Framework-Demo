<?php

declare(strict_types=1);

namespace Tavaan\Core\Contracts;

/**
 * قرارداد چرخهٔ عمر قالب نوع Type0105 (تم / Theme).
 *
 * ترتیب قطعی register → boot → عملیات → shutdown طبق سند رسمی:
 * tavaan/01-اجزای-ششگانه (۰۱-موتور تا ۰۶-کیت) / 07-contracts.md
 */
interface Type0105LifecycleContract extends LifecycleContract
{
}
