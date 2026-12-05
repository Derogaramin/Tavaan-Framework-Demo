<?php

declare(strict_types=1);

/**
 * پیکربندی پیش‌فرض موتور uuid — نسخهٔ پیش‌فرض و تنظیمات اعتبارسنجی/قالب.
 *
 * نسخهٔ پیاده‌شده و آزمون‌شده: v4 (RFC 4122). سایر نسخه‌ها در نقشه‌راه اضافه می‌شوند.
 *
 * @return array<string, mixed>
 */
return [
    'default_version' => 'v4',
    'validation' => [
        'strict' => true,
        'allow_uppercase' => true,
        'allow_lowercase' => true,
    ],
    'format' => [
        'hyphenated' => true,
        'lowercase_output' => true,
    ],
];
