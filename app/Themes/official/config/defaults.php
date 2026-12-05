<?php

declare(strict_types=1);

/**
 * پیکربندی پیش‌فرض تم official — نواحی، چیدمان و دارایی‌ها.
 *
 * تم رسمی Tavaan با چیدمان پیش‌فرض، پشتیبانی RTL و locale فارسی.
 */
return [
    'name' => 'official',
    'default_layout' => 'default',
    'regions' => ['header', 'main', 'sidebar', 'footer'],
    'assets' => [
        'css' => ['css/official.css'],
        'js' => ['js/official.js'],
    ],
    'rtl' => true,
    'locale' => 'fa',
];
