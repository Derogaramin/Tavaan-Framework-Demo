<?php

declare(strict_types=1);

namespace Tavaan\Engines\Honeypot;

/**
 * کارخانهٔ موتور تلهٔ بات.
 *
 * Honeypot هیچ وابستگی موتوری ندارد (input-as-arg). HoneypotConfig اختیاری است
 * (پیش‌فرض: فیلد website_url_confirm، آستانهٔ ۲ ثانیه). کارخانهٔ صفرآرگومان
 * مجاز است چون موتور واقعاً بی‌وابستگی است (نه متادیفکت صفرآرگومان).
 */
final class HoneypotEngineFactory
{
    public static function create(HoneypotConfig $config = new HoneypotConfig()): HoneypotEngine
    {
        return new HoneypotEngine($config);
    }
}
