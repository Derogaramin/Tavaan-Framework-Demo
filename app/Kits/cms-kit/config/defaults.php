<?php

declare(strict_types=1);

/**
 * پیکربندی پیش‌فرض کیت CMS — انواع محتوا، وضعیت‌ها و تنظیمات انتشار.
 *
 * این مقادیر در boot() کیت به رجیستر نوع‌محتوا اعمال می‌شوند و در زمان اجرا
 * قابل‌بازنویسی‌اند (ثبت نوع دلخواه، غیرفعال‌کردن نوع پیش‌فرض و ...).
 */
return [
    'variant' => 'standard',
    'content_types' => ['post', 'page', 'media', 'block', 'menu-item'],
    'statuses' => ['draft', 'pending', 'published', 'archived'],
    'publishing' => [
        'auto_excerpt_length' => 160,
        'require_review_for' => ['post'],
        'default_author' => 'system',
    ],
    'taxonomy' => [
        'vocabularies' => ['category', 'tag'],
        'category_is_tree' => true,
    ],
    'menus' => [
        'default_regions' => ['main', 'footer'],
    ],
];
