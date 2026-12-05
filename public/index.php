<?php

/**
 * کنترلر فرانت + router سرور توکار PHP (گام ۲/۳ نقشه‌راه).
 *
 * مصرف:
 *   سرور توکار: php -S localhost:8000 -t public public/index.php
 *   (یا راحت‌تر: bash bin/serve.sh)
 *   CLI (دمو/تست): php public/index.php /posts
 *
 * مسیرها (RouteRegistrar::registerDefaults):
 *   GET /             → home
 *   GET /posts        → posts.index
 *   GET /posts/{slug} → posts.show
 *   GET /about        → about
 *   GET /admin        → admin.dashboard (پنل اجزای ششگانه)
 *   GET /routes       → routes.list (فهرست همهٔ مسیرها با پیوند زنده)
 *   GET /health       → JSON سلامت
 */

declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';
require __DIR__ . '/../tests/DemoSeeder.php';

use Tavaan\Plugins\RouterAttributeScanner\RouterAttributeScannerFactory;
use Tavaan\Themes\Official\View\ViewRenderer;
use Tavaan\Tests\DemoSeeder;

if (PHP_SAPI === 'cli') {
    $method = 'GET';
    $path = $argv[1] ?? '/';
} else {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    // سرور توکار: فایل ایستایی موجود را به سرور بسپار (return false)
    if ($path !== '/' && preg_match('#\.[a-zA-Z0-9]+$#', $path)) {
        $file = __DIR__ . $path;
        if (is_file($file)) {
            return false;
        }
    }
}

// مسیریاب + مسیرهای اولیه
$plugin = RouterAttributeScannerFactory::create();
$reg = $plugin->registrar();
$reg->registerDefaults();

// /health → JSON سلامت
if ($path === '/health') {
    if (PHP_SAPI !== 'cli') {
        header('Content-Type: application/json; charset=utf-8');
    }
    $v = json_decode((string) file_get_contents(__DIR__ . '/../version.json'), true);
    echo json_encode([
        'name' => 'Tavaan Framework',
        'version' => $v['version'] ?? '0.0.0',
        'kernel_active' => \TAVAAN_KERNEL_ACTIVE,
        'status' => 'ok',
        'routes' => $reg->routeCount(),
        'time' => date('c'),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return;
}

$renderer = new ViewRenderer(__DIR__ . '/../app/Themes/official/views');
$match = $reg->router()->match($method, $path);

if ($match === null) {
    if (PHP_SAPI !== 'cli') {
        http_response_code(404);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo $renderer->renderPage('404', ['path' => $path]);
    exit(1);
}

// دادهٔ نمایشی (blog + cms همگام‌شده)
$data = DemoSeeder::seed();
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
            ['kind' => 'Kit', 'name' => 'cms-kit', 'info' => $data['cms']->count() . ' ورودی محتوای همگان‌شده'],
            ['kind' => 'Engine', 'name' => 'core', 'info' => '۱۱۲ موتور مهاجرت‌شده (۱۲۴ فعال در پشته)'],
        ];
        $viewData['engines'] = ['errorhandler', 'uuid', 'clock', 'math', 'json', 'number', 'date', 'xml', 'str', 'arr', 'cli', 'router', 'asset', 'cache', 'queue', 'debug', 'orm', 'security', 'persian-payment', 'persian-sms'];
        break;
    case 'routes.list':
        $view = 'routes';
        $firstSlug = $data['posts'][0]->slug ?? 'sample';
        $routes = [];
        foreach ($reg->registeredRoutes() as $r) {
            $sample = str_replace('{slug}', $firstSlug, $r['path']);
            $routes[] = ['method' => $r['method'], 'path' => $r['path'], 'name' => $r['name'], 'sample' => $sample];
        }
        $viewData['routes'] = $routes;
        break;
}

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/html; charset=utf-8');
}
echo $renderer->renderPage($view, $viewData);
