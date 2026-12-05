<?php

declare(strict_types=1);

namespace Tavaan\Core\Contracts;

/**
 * قرارداد چرخهٔ عمر قالب نوع Type0104 (سرویس / Service).
 *
 * ترتیب قطعی register → boot → عملیات → shutdown طبق سند رسمی:
 * tavaan/01-اجزای-ششگانه (۰۱-موتور تا ۰۶-کیت) / 07-contracts.md
 */
interface Type0104LifecycleContract extends LifecycleContract
{
}
