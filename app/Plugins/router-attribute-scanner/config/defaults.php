<?php

declare(strict_types=1);

/**
 * پیکربندی پیش‌فرض افزونهٔ router-attribute-scanner — کشف مسیرهای مبتنی بر attribute.
 *
 * این افزونه کلاس‌های PHP را برای ویژگی `#[Route]` (و متدهای HTTP) پویش می‌کند
 * و جدول مسیریابی را برای موتور RouterEngine می‌سازد.
 */
return [
    'scan_dirs' => ['app/Modules', 'app/Plugins', 'app/Controllers'],
    'attribute_class' => 'Tavaan\\Presentation\\Route',
    'methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'],
    'cache' => [
        'enabled' => true,
        'key' => 'router.attributes',
    ],
    'exclude' => ['vendor/', 'tests/', 'storage/'],
];
