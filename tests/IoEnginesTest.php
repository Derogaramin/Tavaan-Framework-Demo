<?php

declare(strict_types=1);

use Tavaan\Engines\Archive\ArchiveEngine;
use Tavaan\Engines\Cookie\CookieEngine;
use Tavaan\Engines\Cookie\CookieProfile;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\HttpClient\HttpClientEngine;
use Tavaan\Engines\Image\ImageEngine;
use Tavaan\Engines\Process\ProcessEngine;
use Tavaan\Engines\Slug\SlugEngine;
use Tavaan\Engines\Stream\StreamEngine;
use Tavaan\Engines\Upload\Exceptions\UploadEngineException;
use Tavaan\Engines\Upload\UploadEngine;
use Tavaan\Engines\Upload\UploadProfile;
use Tavaan\Engines\Url\UrlEngine;
use Tavaan\Engines\Ulid\UlidEngine;
use Tavaan\Engines\Uuid\UuidEngine;
use Tavaan\Engines\Request\RequestEngine;
use Tavaan\Engines\Response\ResponseEngine;
use Tavaan\Exception\Infrastructure\Network;
use Tavaan\Exception\Infrastructure\PathTraversal;
use Tavaan\Kernel\Boot;
use Tavaan\Manifest\Check;
use Tavaan\Tests\TestRunner;

/**
 * تست موتورهای IO — گام ۳.
 */

return static function (TestRunner $t): void {
    $root = sys_get_temp_dir() . '/tavaan-io-test-' . bin2hex(random_bytes(3));

    // ۱) موتور File: نوشتن/خواندن/افزودن/فهرست/حذف + حفاظت PathTraversal
    $t->run('موتور File امن است: خواندن/نوشتن اتمیک و مسیر تراوری مسدود', function () use ($t, $root): void {
        $f = new FileEngine();
        $f->useRoot($root);
        $f->register();
        $f->boot();
        $f->write('data/test.txt', 'سلام');
        $f->append('data/test.txt', ' دنیا');
        $t->assertSame('سلام دنیا', $f->read('data/test.txt'));
        $t->assertTrue($f->exists('data/test.txt'));
        $t->assertSame(['test.txt'], $f->listFiles('data'));

        $t->expectException(PathTraversal::class, static function () use ($f): void {
            $f->read('../outside.txt');
        }, 'خروج از ریشه باید مسدود شود');
        $t->expectException(PathTraversal::class, static function () use ($f): void {
            $f->read('a/../../b.txt');
        });

        $f->delete('data/test.txt');
        $t->assertFalse($f->exists('data/test.txt'));
        $f->shutdown();
    });

    // ۲) موتور Stream
    $t->run('موتور Stream خواندن سطری و نوشتن جریانی دارد', function () use ($t, $root): void {
        $file = new FileEngine();
        $file->useRoot($root);
        $file->register();
        $file->boot();
        $s = new StreamEngine($file);
        $s->register();
        $s->boot();
        $s->open('log', 'logs/app.log', 'w');
        $s->write('log', "سطر یک\nسطر دو\n");
        $s->close('log');
        $s->open('log', 'logs/app.log', 'r');
        $t->assertSame("سطر یک\n", $s->readLine('log'));
        $t->assertSame("سطر دو\n", $s->readAll('log'));
        $s->close('log');
        $t->assertFalse($s->isOpen('log'));
        $s->shutdown();
        $file->shutdown();
    });

    // ۳) موتور Http Client: مهار SSRF + مسیر خوش‌آینگ با سرور محلی و allowLoopback
    $t->run('موتور Http Client طرح‌ها/میزبان‌های ناامن (file/gopher/loopback/metadata/private) را رد می‌کند', function () use ($t): void {
        $client = new HttpClientEngine(); // allowLoopback=false (امن برای تولید)
        $client->register();
        $client->boot();
        $bad = [
            'file:///etc/passwd',
            'gopher://127.0.0.1/x',
            'http://127.0.0.1/',
            'http://169.254.169.254/latest/meta-data/',
            'http://10.0.0.1/',
            'http://0.0.0.0/',
        ];
        foreach ($bad as $url) {
            $t->expectException(Network::class, static function () use ($client, $url): void {
                $client->get($url);
            }, 'SSRF باید مسدود شود: ' . $url);
        }
        $client->shutdown();
    });

    $t->run('موتور Http Client با allowLoopback و سرور محلی مسیر خوش‌آینگ سبز است', function () use ($t): void {
        $docRoot = sys_get_temp_dir() . '/tavaan-http-doc-' . bin2hex(random_bytes(3));
        @mkdir($docRoot, 0755, true);
        file_put_contents($docRoot . '/hello.txt', 'پاسخ آزمون');
        $port = 18000 + random_int(0, 999);
        $server = @proc_open(
            [\PHP_BINARY, '-S', "127.0.0.1:$port", '-t', $docRoot],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        try {
            usleep(300000); // منتظر بایند شدن سرور
            $client = new HttpClientEngine(allowLoopback: true);
            $client->register();
            $client->boot();
            $response = $client->get("http://127.0.0.1:$port/hello.txt");
            $t->assertSame(200, $response['status']);
            $t->assertSame('پاسخ آزمون', $response['body']);
            $client->shutdown();
        } finally {
            if (is_resource($server)) {
                proc_terminate($server);
                proc_close($server);
            }
            foreach ($pipes as $p) {
                if (is_resource($p)) {
                    fclose($p);
                }
            }
            array_map('unlink', glob($docRoot . '/*'));
            @rmdir($docRoot);
        }
    });

    // ۴) موتور Process
    $t->run('موتور Process فرایند واقعی را با خروجی مهارشده اجرا می‌کند', function () use ($t): void {
        $php = \PHP_BINARY;
        $p = new ProcessEngine();
        $p->register();
        $p->boot();
        $result = $p->run([$php, '-r', 'echo "خروجی ", 6*7;']);
        $t->assertSame(0, $result['exit']);
        $t->assertSame('خروجی 42', $result['stdout']);
        $p->shutdown();
    });

    // ۵) موتور Archive: رفت‌وبرگشت ZIP
    $t->run('موتور Archive رفت‌وبرگشت ZIP سبز است', function () use ($t, $root): void {
        $file = new FileEngine();
        $file->useRoot($root);
        $file->register();
        $file->boot();
        $a = new ArchiveEngine($file);
        $a->register();
        $a->boot();
        $a->zipCreate('bundles/demo.zip', ['a.txt' => 'محتوای الف', 'dir/b.txt' => 'محتوای ب']);
        $a->zipExtract('bundles/demo.zip', 'extracted');
        $t->assertSame('محتوای الف', $file->read('extracted/a.txt'));
        $t->assertSame('محتوای ب', $file->read('extracted/dir/b.txt'));
        $a->shutdown();
        $file->shutdown();
    });

    // ۶) موتور Image: ساخت PNG آزمونی و تغییر اندازه
    $t->run('موتور Image اطلاعات و بندانگشتی PNG می‌سازد', function () use ($t): void {
        $img = imagecreatetruecolor(100, 60);
        ob_start();
        imagepng($img, null, 6);
        $binary = (string) ob_get_clean();
        imagedestroy($img);

        $e = new ImageEngine();
        $e->register();
        $e->boot();
        $info = $e->info($binary);
        $t->assertSame(100, $info['width']);
        $t->assertSame(60, $info['height']);
        $t->assertSame('png', $info['type']);

        $thumb = $e->thumbnailPng($binary, 50);
        ['width' => $tw, 'height' => $th] = $e->info($thumb);
        $t->assertSame(50, $tw);
        $t->assertSame(30, $th);
        $e->shutdown();
    });

    // ۷) موتور Upload: مهار امنیتی (پسوند سیاه، عدم تطابق MIME، tmp_name جعلی)
    $t->run('موتور Upload پسوندهای خطرناک/MIME نامتطبق/tmp_name جعلی را رد می‌کند', function () use ($t, $root): void {
        $file = new FileEngine();
        $file->useRoot($root);
        $file->register();
        $file->boot();
        $u = new UploadEngine($file);
        $u->register();
        $u->boot();

        // فایل موقت واقعی با محتوای متنی — برای آزمون‌های رد
        $txt = tempnam(sys_get_temp_dir(), 'tavaan-up');
        file_put_contents((string) $txt, 'PDF آزمون');

        // پسوند اجرایی (.php) رد می‌شود (پیش از گارد is_uploaded_file)
        $t->expectException(UploadEngineException::class, static function () use ($u, $txt): void {
            $u->handle(['name' => 'script.php', 'tmp_name' => (string) $txt, 'error' => \UPLOAD_ERR_OK], 'uploads');
        }, 'پسوند سیاه باید رد شود');

        // عدم تطابق MIME: پسوند pdf با محتوای text/plain
        $t->expectException(UploadEngineException::class, static function () use ($u, $txt): void {
            $u->handle(['name' => 'report.pdf', 'tmp_name' => (string) $txt, 'error' => \UPLOAD_ERR_OK], 'uploads');
        }, 'MIME نامتطبق باید رد شود');

        // tmp_name جعلی: PNG معتبر با پسوند png از اعتبارسنجی می‌گذرد ولی
        // is_uploaded_file نادرست → رد (جلوگیری از خواندن /etc/passwd با tmp_name جعلی)
        $img = imagecreatetruecolor(8, 8);
        ob_start();
        imagepng($img, null, 6);
        $png = (string) ob_get_clean();
        imagedestroy($img);
        $pngTmp = tempnam(sys_get_temp_dir(), 'tavaan-up');
        file_put_contents((string) $pngTmp, $png);
        $t->expectException(UploadEngineException::class, static function () use ($u, $pngTmp): void {
            $u->handle(['name' => 'pic.png', 'tmp_name' => (string) $pngTmp, 'error' => \UPLOAD_ERR_OK], 'uploads');
        }, 'tmp_name جعلی باید رد شود');

        // خطای PHP نیز رد می‌شود
        $t->expectException(UploadEngineException::class, static function () use ($u, $txt): void {
            $u->handle(['name' => 'x.pdf', 'tmp_name' => (string) $txt, 'error' => \UPLOAD_ERR_INI_SIZE], 'uploads');
        }, 'خطای PHP باید رد شود');

        $u->shutdown();
        $file->shutdown();
        @unlink((string) $txt);
        @unlink((string) $pngTmp);
    });

    // ۸) کوکی + درخواست/پاسخ
    $t->run('موتور Cookie رفت‌وبرگشت Set-Cookie و تجزیه سبز است', function () use ($t): void {
        $c = new CookieEngine();
        $c->register();
        $c->boot();
        $header = $c->build('session', 'شناسه/۱۲۳', new CookieProfile(maxAge: 120));
        $t->assertTrue(str_contains($header, 'session=%D8%B4'));
        $t->assertTrue(str_contains($header, 'Secure'));
        $t->assertTrue(str_contains($header, 'HttpOnly'));
        $t->assertTrue(str_contains($header, 'SameSite=Strict'));

        $parsed = $c->parse('session=' . rawurlencode('شناسه/۱۲۳') . '; other=x');
        $t->assertSame('شناسه/۱۲۳', $parsed['session']);
        $t->assertSame('x', $parsed['other']);
        $c->shutdown();

        $request = RequestEngine::create('POST', '/users', ['page' => '2'], ['name' => 'امیر'], ['X-Test' => '1']);
        $t->assertSame('POST', $request->method());
        $t->assertSame('/users', $request->path());
        $t->assertSame('2', $request->query('page'));
        $t->assertSame('امیر', $request->input('name'));
        $t->assertSame('1', $request->header('x-test'));

        $response = ResponseEngine::make(201, 'ساخته شد')->withHeader('X-Build', 'tavaan');
        $t->assertSame(201, $response->status());
        $t->assertSame('tavaan', $response->header('x-build'));
        $t->assertTrue(str_contains($response->render(), 'HTTP/1.1 201'));
    });

    // ۹) موتورهای utility IO: Slug/URL/UUID/ULID
    $t->run('موتورهای Slug/URL/UUID/ULID سبز هستند', function () use ($t): void {
        $slug = new SlugEngine();
        $slug->register();
        $slug->boot();
        $t->assertSame('tavaan-framework', $slug->make('Tavaan Framework'));
        $t->assertSame('slam-dnya', $slug->make('سلام دنیا!'), 'آوانگاری حرف‌به‌حرف');
        $slug->shutdown();

        $url = new UrlEngine();
        $url->register();
        $url->boot();
        $t->assertSame('/search?q=' . urlencode('توان') . '&page=2', $url->build('/search', ['q' => 'توان', 'page' => 2]));
        $parsed = $url->parse('https://tavaan.local/path?a=1&b=۲');
        $t->assertSame('tavaan.local', $parsed['host']);
        $t->assertSame('1', $parsed['query']['a']);
        $url->shutdown();

        $uuid = new UuidEngine();
        $uuid->register();
        $uuid->boot();
        $u1 = $uuid->v4();
        $u2 = $uuid->v4();
        $t->assertTrue($uuid->isValid($u1), 'UUID چهار باید معتبر باشد');
        $t->assertTrue($u1 !== $u2, 'دو UUID باید متفاوت باشند');
        $t->assertFalse($uuid->isValid('not-a-uuid'));
        $uuid->shutdown();

        $ulid = new UlidEngine();
        $ulid->register();
        $ulid->boot();
        $a = $ulid->generate();
        usleep(2000); // دو میلی‌ثانیه برای تفاوت زمانی
        $b = $ulid->generate();
        $t->assertTrue($ulid->isValid($a) && $ulid->isValid($b));
        $t->assertTrue($a < $b, 'ULID باید مرتب زمانی باشد');
        $t->assertTrue($ulid->timestampMs($b) >= $ulid->timestampMs($a));
        $ulid->shutdown();
    });

    // ۱۰) تست یکپارچه: مانیفست‌های رسمی گام ۳ معتبر + هم‌خوان با کد
    $t->run('مانیفست رسمی هر موتور گام ۳ معتبر و هم‌خوان با کد است', function () use ($t): void {
        $stack = tavaanTestStack();
        $ioIds = ['engine.file', 'engine.stream', 'engine.http-client', 'engine.process', 'engine.archive', 'engine.image', 'engine.upload', 'engine.cookie', 'engine.slug', 'engine.url', 'engine.uuid', 'engine.ulid', 'engine.request', 'engine.response'];
        foreach ($ioIds as $id) {
            $t->assertTrue(isset($stack[$id]), "موتور {$id} در پشته نیست");
            $t->assertSame([], Check::validate($stack[$id]->manifest()->toArray()), "مانیفست کد {$id} نامعتبر است");
        }
        $onDisk = 0;
        foreach (glob(__DIR__ . '/../manifests/engine-*.json') as $candidate) {
            $m = json_decode((string) file_get_contents($candidate), true, 512, JSON_THROW_ON_ERROR);
            if (in_array($m['id'], $ioIds, true)) {
                $onDisk++;
                $t->assertSame([], Check::validate($m), 'مانیفست دیسک نامعتبر: ' . basename($candidate));
            }
        }
        $t->assertSame(count($ioIds), $onDisk, 'تعداد مانیفست رسمی گام ۳ باید کامل باشد');
    });

    // ۱۱) بوت یکپارچه پشتهٔ گام ۳
    $t->run('بوت یکپارچهٔ پشتهٔ گام ۳ سبز است', function () use ($t): void {
        $stack = tavaanTestStack();
        $boot = new Boot($stack);
        $order = $boot->resolveOrder();
        $pos = array_flip($order);
        $t->assertTrue($pos['engine.file'] < $pos['engine.stream']);
        $t->assertTrue($pos['engine.request'] < $pos['engine.cookie'], 'درخواست باید پیش از کوکی فعال شود');
        $boot->boot();
        $t->assertTrue($boot->isHealthy(), 'کل پشته باید سالم باشد');
        $boot->shutdown();
    });
};
