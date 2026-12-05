<?php

declare(strict_types=1);

/**
 * پیکربندی پیش‌فرض ماژول blog — وضعیت نوشته‌ها، صفحه‌بندی و نظرات.
 *
 * این ماژول موجودیت BlogEntity و مورداستفادهٔ BlogUseCase را برای ایجاد
 * نوشته ارائه می‌دهد و در نسخهٔ کامل به مخزن محتوای کیت CMS متصل می‌شود.
 */
return [
    'post' => [
        'statuses' => ['draft', 'published', 'archived'],
        'default_status' => 'draft',
        'excerpt_length' => 200,
        'auto_slug' => true,
    ],
    'pagination' => [
        'per_page' => 10,
        'max_pages' => 100,
    ],
    'comments' => [
        'enabled' => true,
        'moderation' => true,
        'honeypot_field' => 'website_url',
    ],
    'taxonomy' => [
        'category' => true,
        'tag' => true,
    ],
];
