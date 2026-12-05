<?php

/**
 * نقطهٔ ورود دمو (فاز ۵ نقشه‌راه) — بذر دادهٔ نمایشی و رندر خروجی HTML.
 *
 * مصرف: php bin/demo.php
 * خروجی: یک سند HTML با فهرست نوشته‌های منتشرشده و تم official رندرشده.
 */

declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';
require __DIR__ . '/../tests/DemoSeeder.php';

use Tavaan\Tests\DemoSeeder;

$data = DemoSeeder::seed();

$posts = $data['posts'];
$items = '';
foreach ($posts as $p) {
    $items .= '<li><strong>' . htmlspecialchars($p->title, ENT_QUOTES, 'UTF-8')
        . '</strong> <em>(' . $p->status->value . ', slug: ' . htmlspecialchars($p->slug, ENT_QUOTES, 'UTF-8') . ')</em></li>';
}

$html = '<!doctype html><html lang="fa" dir="rtl"><head>'
    . '<meta charset="utf-8">'
    . '<meta name="viewport" content="width=device-width, initial-scale=1">'
    . '<title>تاوان — نمایش دمو</title>'
    . '<style>body{font-family:sans-serif;max-width:42rem;margin:auto;padding:1.5rem;line-height:1.6}'
    . '.layout{border:1px solid #ddd;padding:1rem;border-radius:.5rem}'
    . '.region{padding:.5rem;border-bottom:1px dashed #eee}'
    . '.region.footer{border-bottom:0}</style>'
    . '</head><body>'
    . '<h1>تاوان — نمایش دمو (فاز ۵)</h1>'
    . '<p>۲ نوشتهٔ منتشرشده از ماژول وبلاگ، همگام‌شده با مخزن کیت CMS، رندرشده با تم official.</p>'
    . '<h2>نوشته‌های منتشرشده</h2>'
    . '<ul>' . $items . '</ul>'
    . '<h2>رندر تم official</h2>'
    . $data['html']
    . '</body></html>';

echo $html;
