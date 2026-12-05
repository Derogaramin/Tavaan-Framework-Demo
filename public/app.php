<?php

/**
 * کنترلر فرانت دمو (فاز ۳ نقشه‌راه) — مسیریابی + رندر ویو.
 *
 * مصرف:
 *   وب:  GET /app.php/posts/hello-world  (یا بازنویسی مسیر)
 *   CLI: php public/app.php /posts       (برای demo و تست)
 *
 * مسیرها (از RouteRegistrar::registerDefaults):
 *   GET /             → home
 *   GET /posts        → posts.index
 *   GET /posts/{slug} → posts.show
 *   GET /about        → about
 *   GET /admin        → admin.dashboard (پنل اجزای ششگانه)
 *
 * نکته: public/index.php همچنان endpoint سلامت JSON دست‌نخورده باقی می‌ماند.
 */

declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';
require __DIR__ . '/../tests/DemoSeeder.php';

use Tavaan\Plugins\RouterAttributeScanner\RouterAttributeScannerFactory;
use Tavaan\Themes\Official\View\ViewRenderer;
use Tavaan\Tests\DemoSeeder;

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (PHP_SAPI === 'cli') {
    $method = 'GET';
    $path = $argv[1] ?? '/';
} else {
    // پشتیبانی از /app.php/<path> و بازنویتی مسیر
    $raw = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $marker = '/app.php';
    $pos = strpos($raw, $marker);
    $path = $pos !== false ? substr($raw, $pos + strlen($marker)) : $raw;
    if ($path === '' || $path === false) {
        $path = '/';
    }
}

// مسیریاب + مسیرهای اولیه
$plugin = RouterAttributeScannerFactory::create();
$reg = $plugin->registrar();
$reg->registerDefaults();

$match = $reg->router()->match($method, $path);
if ($match === null) {
    if (PHP_SAPI !== 'cli') {
        http_response_code(404);
    }
    echo "404 — مسیر یافت نشد: {$method} {$path}\n";
    exit(1);
}

// دادهٔ نمایشی (blog + cms همگام‌شده)
$data = DemoSeeder::seed();
$renderer = new ViewRenderer(__DIR__ . '/../app/Themes/official/views');

$view = 'home';
$viewData = [];
switch ($match['name']) {
    case 'posts.index':
        $view = 'posts';
        $viewData['posts'] = $data['posts'];
        break;
    case 'posts.show':
        $slug = $match['params']['slug'] ?? '';
        $found = null;
        foreach ($data['posts'] as $p) {
            if ($p->slug === $slug) {
                $found = $p;
                break;
            }
        }
        $view = 'post';
        $viewData['post'] = $found;
        break;
    case 'about':
        $view = 'about';
        break;
    case 'admin.dashboard':
        $view = 'admin';
        $viewData['units'] = [
            ['kind' => 'Module', 'name' => 'blog', 'info' => count($data['blog']->useCase()->listPublished()) . ' نوشتهٔ منتشرشده'],
            ['kind' => 'Plugin', 'name' => 'router-attribute-scanner', 'info' => $reg->routeCount() . ' مسیر ثبت‌شده'],
            ['kind' => 'Service', 'name' => 'payment-gateway', 'info' => 'درایورها: زرین‌پال، سامان'],
            ['kind' => 'Theme', 'name' => 'official', 'info' => 'چیدمان ۴ ناحیه: header/main/sidebar/footer'],
            ['kind' => 'Kit', 'name' => 'cms-kit', 'info' => $data['cms']->count() . ' ورودی محتوای همگام‌شده'],
            ['kind' => 'Engine', 'name' => 'core', 'info' => '۸ موتور مهاجرت‌شده'],
        ];
        $viewData['engines'] = ['errorhandler', 'uuid', 'clock', 'math', 'json', 'number', 'date', 'xml'];
        break;
}

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/html; charset=utf-8');
}
echo $renderer->renderPage($view, $viewData);
