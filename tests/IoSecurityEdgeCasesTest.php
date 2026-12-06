<?php

declare(strict_types=1);

use Tavaan\Engines\Archive\ArchiveEngine;
use Tavaan\Engines\Archive\Exceptions\ArchiveEngineException;
use Tavaan\Engines\Cookie\CookieEngine;
use Tavaan\Engines\Cookie\CookieProfile;
use Tavaan\Engines\Cookie\Exceptions\CookieEngineException;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\HttpClient\HttpClientEngine;
use Tavaan\Engines\HttpClient\NetworkGuard;
use Tavaan\Engines\HttpClient\Exceptions\HttpClientEngineException;
use Tavaan\Engines\Image\ImageEngine;
use Tavaan\Engines\Image\Exceptions\ImageEngineException;
use Tavaan\Engines\Process\ProcessEngine;
use Tavaan\Engines\Stream\StreamEngine;
use Tavaan\Engines\Stream\Exceptions\StreamEngineException;
use Tavaan\Engines\Upload\UploadEngine;
use Tavaan\Engines\Upload\UploadProfile;
use Tavaan\Engines\Upload\Exceptions\UploadEngineException;
use Tavaan\Engines\Url\UrlEngine;
use Tavaan\Engines\Url\Exceptions\UrlEngineException;
use Tavaan\Engines\Ulid\UlidEngine;
use Tavaan\Engines\Ulid\Exceptions\UlidEngineException;
use Tavaan\Exception\Engine\Boot as EngineBoot;
use Tavaan\Exception\Infrastructure\Network;
use Tavaan\Exception\Infrastructure\PathTraversal;
use Tavaan\Exception\Infrastructure\Process as ProcessException;
use Tavaan\Tests\TestRunner;

/**
 * آزمون‌های لبهٔ امنیتی موتورهای IO — پوشش کامل DoD گروه ۲.
 */

return static function (TestRunner $t): void {
    $root = sys_get_temp_dir() . '/tavaan-io-sec-' . bin2hex(random_bytes(3));

    // ───────── FileEngine: سیم‌لینک فرار + گارد چرخهٔ عمر
    $t->run('FileEngine: سیم‌لینکِ فرار از ریشه مسدود و read/exists رد می‌شود', function () use ($t, $root): void {
        $f = new FileEngine();
        $f->useRoot($root);
        $f->register();
        $f->boot();
        $evil = $root . '/evil';
        @symlink('/etc', $evil);
        $t->expectException(PathTraversal::class, static function () use ($f): void {
            $f->read('evil/passwd');
        }, 'خواندن از طریق سیم‌لینکِ خارج‌ریزه باید PathTraversal بدهد');
        $t->expectException(PathTraversal::class, static function () use ($f): void {
            $f->exists('evil/passwd');
        }, 'exists نیز نباید از سیم‌لینک فرار عبور کند');
        @unlink($evil);
        $f->shutdown();
    });

    $t->run('FileEngine: بوت پس از خاموشی و رجیستر پس از بوت رد می‌شوند', function () use ($t, $root): void {
        $f = new FileEngine();
        $f->useRoot($root);
        $f->register();
        $f->boot();
        $f->shutdown();
        $t->expectException(EngineBoot::class, static function () use ($f): void {
            $f->boot();
        }, 'بوت پس از خاموشی باید مسدود شود');
        $g = new FileEngine();
        $g->useRoot($root);
        $g->register();
        $g->boot();
        $t->expectException(EngineBoot::class, static function () use ($g): void {
            $g->register();
        }, 'رجیستر پس از بوت باید مسدود شود');
        $g->shutdown();
    });

    // ───────── ArchiveEngine: zip-slip + zip-bomb + skip سیم‌لینک
    $t->run('ArchiveEngine: zip-slip مسدود و هیچ فایلی بیرون مقصد نوشته نمی‌شود', function () use ($t, $root): void {
        $file = new FileEngine();
        $file->useRoot($root);
        $file->register();
        $file->boot();
        $a = new ArchiveEngine($file);
        $a->register();
        $a->boot();
        $evilZip = $root . '/evil.zip';
        $z = new \ZipArchive();
        $z->open($evilZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $z->addFromString('../escape.txt', 'pwned');
        $z->close();
        $escapePath = $root . '/../escape.txt';
        @unlink($escapePath);
        $t->expectException(ArchiveEngineException::class, static function () use ($a): void {
            $a->zipExtract('evil.zip', 'evil-out');
        }, 'مدخل ../escape.txt باید رد شود');
        $t->assertFalse(is_file($escapePath), 'هیچ فایلی بیرون مقصد نباید نوشته شود');
        @unlink($evilZip);
        $a->shutdown();
        $file->shutdown();
    });

    $t->run('ArchiveEngine: بمب ZIP (نسبت فشرده‌سازی بالا) لغو می‌شود', function () use ($t, $root): void {
        $file = new FileEngine();
        $file->useRoot($root);
        $file->register();
        $file->boot();
        $a = new ArchiveEngine($file);
        $a->register();
        $a->boot();
        $a->zipCreate('bombs/bomb.zip', ['bomb.txt' => str_repeat('A', 2_000_000)]);
        $t->expectException(ArchiveEngineException::class, static function () use ($a): void {
            $a->zipExtract('bombs/bomb.zip', 'bomb-out');
        }, 'نسبت فشرده‌سازی بالا باید لغو شود');
        $a->shutdown();
        $file->shutdown();
    });

    $t->run('ArchiveEngine: مدخل سیم‌لینک نادیده گرفته می‌شود (استخراج نمی‌شود)', function () use ($t, $root): void {
        $file = new FileEngine();
        $file->useRoot($root);
        $file->register();
        $file->boot();
        $a = new ArchiveEngine($file);
        $a->register();
        $a->boot();
        $linkZip = $root . '/link.zip';
        $z = new \ZipArchive();
        $z->open($linkZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $z->addFromString('link.txt', '/etc/passwd');
        $z->setExternalAttributesName('link.txt', \ZipArchive::OPSYS_UNIX, (0120000 | 0777) << 16);
        $z->close();
        $a->zipExtract('link.zip', 'link-out');
        $t->assertFalse($file->exists('link-out/link.txt'), 'مدخل سیم‌لینک نباید استخراج شود');
        @unlink($linkZip);
        $a->shutdown();
        $file->shutdown();
    });

    // ───────── UploadEngine: forged tmp + MIME + double-ext + oversized
    $t->run('UploadEngine: tmp_name جعلی و نقض‌های اعتبارسنجی رد می‌شوند', function () use ($t, $root): void {
        $file = new FileEngine();
        $file->useRoot($root);
        $file->register();
        $file->boot();
        $profile = new UploadProfile(maxBytes: 5_000_000);
        $u = new UploadEngine($file, $profile);
        $u->register();
        $u->boot();

        $txt = tempnam(sys_get_temp_dir(), 'tavaan-up');
        file_put_contents((string) $txt, 'plain text content');

        // executable ext
        $t->expectException(UploadEngineException::class, static function () use ($u, $txt): void {
            $u->handle(['name' => 'shell.php', 'tmp_name' => (string) $txt, 'error' => \UPLOAD_ERR_OK], 'uploads', $profile);
        }, '.php باید رد شود');

        // double extension
        $t->expectException(UploadEngineException::class, static function () use ($u, $txt): void {
            $u->handle(['name' => 'shell.php.pdf', 'tmp_name' => (string) $txt, 'error' => \UPLOAD_ERR_OK], 'uploads', $profile);
        }, 'پسوند دوگانه باید رد شود');

        // MIME mismatch (pdf ext + text/plain bytes)
        $t->expectException(UploadEngineException::class, static function () use ($u, $txt): void {
            $u->handle(['name' => 'report.pdf', 'tmp_name' => (string) $txt, 'error' => \UPLOAD_ERR_OK], 'uploads', $profile);
        }, 'MIME نامتطبق باید رد شود');

        // oversized via real filesize
        $big = tempnam(sys_get_temp_dir(), 'tavaan-up');
        file_put_contents((string) $big, str_repeat('x', 100));
        $smallProfile = new UploadProfile(maxBytes: 10);
        $t->expectException(UploadEngineException::class, static function () use ($u, $big, $smallProfile): void {
            $u->handle(['name' => 'report.txt', 'tmp_name' => (string) $big, 'error' => \UPLOAD_ERR_OK], 'uploads', $smallProfile);
        }, 'حجم واقعیِ بیش از سقف باید رد شود');

        // forged tmp_name: valid PNG passes validation, is_uploaded_file=false → rejected
        $img = imagecreatetruecolor(8, 8);
        ob_start();
        imagepng($img, null, 6);
        $png = (string) ob_get_clean();
        imagedestroy($img);
        $pngTmp = tempnam(sys_get_temp_dir(), 'tavaan-up');
        file_put_contents((string) $pngTmp, $png);
        $t->expectException(UploadEngineException::class, static function () use ($u, $pngTmp): void {
            $u->handle(['name' => 'pic.png', 'tmp_name' => (string) $pngTmp, 'error' => \UPLOAD_ERR_OK], 'uploads', $profile);
        }, 'tmp_name جعلی باید رد شود');

        $u->shutdown();
        $file->shutdown();
        @unlink((string) $txt);
        @unlink((string) $big);
        @unlink((string) $pngTmp);
    });

    // ───────── HttpClientEngine: SSRF + header injection
    $t->run('HttpClientEngine: طرح‌ها/میزبان‌های ناامن رد و تزریق سرآیند مسدود می‌شود', function () use ($t): void {
        $client = new HttpClientEngine();
        $client->register();
        $client->boot();
        foreach (['file:///etc/passwd', 'gopher://x/', 'http://127.0.0.1/', 'http://169.254.169.254/', 'http://10.0.0.1/', 'http://0.0.0.0/'] as $url) {
            $t->expectException(Network::class, static function () use ($client, $url): void {
                $client->get($url);
            }, 'SSRF باید مسدود شود: ' . $url);
        }
        $t->expectException(HttpClientEngineException::class, static function () use ($client): void {
            $client->request('GET', 'http://example.com/', null, ['X-Test' => "y\r\nSet-Cookie: z"]);
        }, 'تزریق CRLF در سرآیند باید مسدود شود');
        $client->shutdown();
    });

    // ───────── ImageEngine: بمب گشودایش + دادهٔ غیرتصویری
    $t->run('ImageEngine: بمب گشودایش و دادهٔ غیرتصویری رد می‌شوند (بدون OOM)', function () use ($t): void {
        $e = new ImageEngine();
        $e->register();
        $e->boot();
        $bomb = "\x89PNG\r\n\x1a\n" . pack('N', 13) . 'IHDR' . pack('N', 50000) . pack('N', 50000) . "\x08\x00\x00\x00" . pack('N', 0);
        $t->expectException(ImageEngineException::class, static function () use ($e, $bomb): void {
            $e->info($bomb);
        }, 'ابعاد اعلامیِ بمب باید رد شود');
        $t->expectException(ImageEngineException::class, static function () use ($e): void {
            $e->info('not an image at all');
        }, 'دادهٔ غیرتصویری باید رد شود');

        $img = imagecreatetruecolor(40, 30);
        ob_start();
        imagepng($img, null, 6);
        $png = (string) ob_get_clean();
        imagedestroy($img);
        $thumb = $e->thumbnailPng($png, 20);
        ['width' => $tw, 'height' => $th] = $e->info($thumb);
        $t->assertSame(20, $tw);
        $t->assertSame(15, $th);
        $e->shutdown();
    });

    // ───────── ProcessEngine: ماتریing سِر + بدون نشت منبع
    $t->run('ProcessEngine: سِر در استثنای مهلت نشت نمی‌کند و منبع پاک می‌شود', function () use ($t): void {
        $p = new ProcessEngine();
        $p->register();
        $p->boot();
        $secret = 'SECRET=abc123xyz';
        $e = $t->expectException(ProcessException::class, static function () use ($p, $secret): void {
            $p->run([\PHP_BINARY, '-d', $secret, '-r', 'sleep(3);'], null, 1);
        }, 'مهلت باید استثنا بدهد');
        $all = $e->getMessage() . json_encode($e->context());
        $t->assertFalse(str_contains($all, 'abc123xyz'), 'سِر نباید در پیام/زمینهٔ استثنا نشت کند');

        // منبع پاک شده — یک فرایند عادی پس از مهلت هنوز سبز است
        $result = $p->run([\PHP_BINARY, '-r', 'echo "ok";']);
        $t->assertSame(0, $result['exit']);
        $t->assertSame('ok', $result['stdout']);
        $p->shutdown();
    });

    // ───────── CookieEngine: تزریق + SameSite + امضای HMAC
    $t->run('CookieEngine: تزریق مسیر/SameSite نامجاز رد و امضای کوکی رفت‌وبرگشت دارد', function () use ($t): void {
        $c = new CookieEngine();
        $c->register();
        $c->boot();
        $t->expectException(CookieEngineException::class, static function () use ($c): void {
            $c->build('s', 'v', new CookieProfile(path: "/\r\nSet-Cookie: evil=1"));
        }, 'تزریق CRLF در مسیر باید مسدود شود');
        $t->expectException(CookieEngineException::class, static function () use ($c): void {
            $c->build('s', 'v', new CookieProfile(sameSite: 'Bad'));
        }, 'SameSite نامجاز باید مسدود شود');

        $signed = $c->sign('payload-data', 'test-key');
        $t->assertSame('payload-data', $c->verify($signed, 'test-key'));
        $tampered = substr($signed, 0, -1) . ('0');
        $t->assertNull($c->verify($tampered, 'test-key'), 'کوکی دستکاری‌شده باید رد شود');
        $t->assertNull($c->verify($signed, 'wrong-key'), 'کلید نادرست باید رد شود');
        $c->shutdown();
    });

    // ───────── UrlEngine: parseStrict + isSafeRedirect
    $t->run('UrlEngine: parseStrict طرح‌های غیرمجاز را رد و isSafeRedirect بازگردانی ناامن را شناسایی می‌کند', function () use ($t): void {
        $url = new UrlEngine();
        $url->register();
        $url->boot();
        $t->expectException(UrlEngineException::class, static function () use ($url): void {
            $url->parseStrict('javascript:alert(1)');
        }, 'طرح javascript باید در حالت سخت رد شود');
        $parsed = $url->parseStrict('https://tavaan.local/path?a=1');
        $t->assertSame('tavaan.local', $parsed['host']);
        $t->assertSame('1', $parsed['query']['a']);
        $t->assertTrue($url->isSafeRedirect('https://trusted.com/x', ['trusted.com']));
        $t->assertFalse($url->isSafeRedirect('https://evil.com/x', ['trusted.com']));
        $t->assertFalse($url->isSafeRedirect('javascript:alert(1)', ['trusted.com']));
        $url->shutdown();
    });

    // ───────── StreamEngine: حالت نامجاز + بدون نشت
    $t->run('StreamEngine: حالت نامجاز رد و همهٔ جریان‌ها در خاموشی بسته می‌شوند', function () use ($t, $root): void {
        $file = new FileEngine();
        $file->useRoot($root);
        $file->register();
        $file->boot();
        $s = new StreamEngine($file);
        $s->register();
        $s->boot();
        $t->expectException(StreamEngineException::class, static function () use ($s): void {
            $s->open('k', 'logs/x.log', 'invalid');
        }, 'حالت نامجاز باید رد شود');
        for ($i = 0; $i < 5; $i++) {
            $s->open("k$i", "logs/f$i.log", 'w');
            $s->write("k$i", "data$i");
        }
        $s->shutdown();
        for ($i = 0; $i < 5; $i++) {
            $t->assertFalse($s->isOpen("k$i"), 'جریان باید در خاموشی بسته شده باشد');
        }
        $file->shutdown();
    });

    // ───────── UlidEngine: ULID نامعتبر
    $t->run('UlidEngine: ULID نامعتبر UlidEngineException می‌دهد', function () use ($t): void {
        $ulid = new UlidEngine();
        $ulid->register();
        $ulid->boot();
        $t->expectException(UlidEngineException::class, static function () use ($ulid): void {
            $ulid->timestampMs('not-a-valid-ulid!!');
        }, 'ULID نامعتبر باید استثنا بدهد');
        $valid = $ulid->generate();
        $t->assertTrue($ulid->isValid($valid));
        $t->assertTrue($ulid->timestampMs($valid) > 0, 'زمان ULID معتبر باید مثبت باشد');
        $ulid->shutdown();
    });

    // ───────── SlugEngine: تزریق StringEngine + رفت‌وبرگشت اسلاگ
    $t->run('SlugEngine: StringEngine تزریق‌شده و اسلاگ‌سازی فارسی سبز است', function () use ($t): void {
        $string = new \Tavaan\Engines\Str\StringEngine();
        $slug = new \Tavaan\Engines\Slug\SlugEngine($string);
        $slug->register();
        $slug->boot();
        $t->assertSame('tavaan-framework', $slug->make('Tavaan Framework'));
        $t->assertSame('slam-dnya', $slug->make('سلام دنیا!'));
        $slug->shutdown();
    });

    // ───────── دور ۲ — CRIT-1: NetworkGuard اعتبارسنجی A+AAAA + پین CURLOPT_RESOLVE
    $t->run('NetworkGuard: اعتبارسنجی نشانی — رد لوکال/خصوصی/لینک‌محلی IPv4 و IPv6 (شامل دورزدن AAAA)', function () use ($t): void {
        $g = new NetworkGuard(false);
        // هر نشانی ناامن (IPv4 + IPv6) باید fail-closed رد شود — این همان
        // اعتبارسنجی per-IP است که روی فهرست A+AAAA حل‌شده اجرا می‌شود، پس
        // یک AAAA خصوصی (مثلاً fc00::1) نیز رد می‌شود.
        $rejected = ['fc00::1', 'fe80::1', '::1', '::ffff:127.0.0.1', '0.0.0.0', '127.0.0.1', '10.0.0.1', '169.254.169.254', '172.16.0.1', '192.168.1.1'];
        foreach ($rejected as $ip) {
            $t->expectException(Network::class, static function () use ($g, $ip): void {
                $g->resolveAndValidateHost($ip, 'http://example.invalid/');
            }, 'نشانی ناامن باید رد شود: ' . $ip);
        }
        // نشانی عمومی مجاز است و در فهرست پین برمی‌گردد.
        $info = $g->validateUrl('http://8.8.8.8/path');
        $t->assertSame(['8.8.8.8'], $info['ips']);
        $t->assertSame('8.8.8.8', $info['host']);
        $t->assertNull($info['port']);
        // خطوط CURLOPT_RESOLVE برای پین کردن curl به نشانی‌های امن.
        $lines = $g->buildResolveLines('8.8.8.8', $info['ips'], null);
        $t->assertSame(['8.8.8.8:80:8.8.8.8', '8.8.8.8:443:8.8.8.8'], $lines);
        // با port صریح فقط همان port پین می‌شود.
        $infoPort = $g->validateUrl('http://8.8.8.8:8080/x');
        $t->assertSame(8080, $infoPort['port']);
        $t->assertSame(['8.8.8.8:8080:8.8.8.8'], $g->buildResolveLines('8.8.8.8', $infoPort['ips'], $infoPort['port']));
        // allowLoopback = حل/اعتبارسنجی را نادیده می‌گیرد و فهرست خالی برمی‌گردد.
        $loopG = new NetworkGuard(true);
        $loopInfo = $loopG->validateUrl('http://127.0.0.1/');
        $t->assertSame([], $loopInfo['ips']);
    });

    // ───────── دور ۲ — MED-1: redact URL در استثنا (نشتی اعتبار/توکن)
    $t->run('NetworkGuard: redactUrl/redactedContext نشت user:pass@ و query را می‌بندند', function () use ($t): void {
        $redacted = NetworkGuard::redactUrl('https://user:pass@host.example/path?token=secret#frag');
        $t->assertFalse(str_contains($redacted, 'pass'), 'رمز نباید نشت کند');
        $t->assertFalse(str_contains($redacted, 'token'), 'کلید پرسش نباید نشت کند');
        $t->assertFalse(str_contains($redacted, 'secret'), 'مقدار پرسش نباید نشت کند');
        $t->assertTrue(str_contains($redacted, 'host.example'), 'میزبان باید باقی بماند');
        $ctx = NetworkGuard::redactedContext('https://u:p@h.example/x?k=v', ['scheme' => 'https']);
        $blob = json_encode($ctx);
        $t->assertFalse(str_contains($blob, ':p@'), 'اعتبار نباید در زمینه باشد');
        $t->assertTrue(str_contains($blob, 'h.example'), 'میزبان باید در زمینه باشد');
        // URL بدون بخش حساس دست‌نخورده برمی‌گردد.
        $t->assertSame('http://example.com/x', NetworkGuard::redactUrl('http://example.com/x'));
    });

    // ───────── دور ۲ — HIGH-1: گارد is_uploaded_file پیش از خوانش tmp_name
    $t->run('UploadEngine: گارد is_uploaded_file پیش از assertSize/assertMime اجرا می‌شود (نشتی size/MIME نیست)', function () use ($t, $root): void {
        $file = new FileEngine();
        $file->useRoot($root);
        $file->register();
        $file->boot();
        $u = new UploadEngine($file);
        $u->register();
        $u->boot();
        // یک فایل موقتِ واقعی (غیر آپلودی) با محتوای PNG و حجم متمایز.
        $tmp = tempnam(sys_get_temp_dir(), 'tavaan-up');
        $content = str_repeat('Z', 4242);
        file_put_contents((string) $tmp, $content);
        $e = $t->expectException(UploadEngineException::class, static function () use ($u, $tmp): void {
            $u->handle(['name' => 'pic.png', 'tmp_name' => (string) $tmp, 'error' => \UPLOAD_ERR_OK], 'uploads');
        }, 'tmp_name جعلی باید رد شود');
        // چون گارد پیش از assertSize/assertMime اجرا می‌شود، زمینه نباید کلیدهای
        // size/detected/expected را داشته باشد — یعنی خوانش tmp_name انجام نشده.
        $ctx = $e->context();
        $t->assertFalse(array_key_exists('size', $ctx), 'زمینه نباید شامل size باشد');
        $t->assertFalse(array_key_exists('detected', $ctx), 'زمینه نباید شامل MIME شناسایی‌شده باشد');
        $t->assertFalse(array_key_exists('expected', $ctx), 'زمینه نباید شامل MIME مورد انتظار باشد');
        $blob = $e->getMessage() . json_encode($ctx);
        $t->assertFalse(str_contains($blob, '4242'), 'حجم نباید در استثنا نشت کند');
        $t->assertFalse(str_contains($blob, 'image/png'), 'MIME نباید در استثنا نشت کند');
        $u->shutdown();
        $file->shutdown();
        @unlink((string) $tmp);
    });

    // ───────── دور ۲ — HIGH-2: تزریق ویژگی Set-Cookie از طریق ;/,/whitespace و Domain
    $t->run('CookieEngine: تزریق ;/,/whitespace در path و Domain نامعتبر مسدود می‌شود', function () use ($t): void {
        $c = new CookieEngine();
        $c->register();
        $c->boot();
        $t->expectException(CookieEngineException::class, static function () use ($c): void {
            $c->build('s', 'v', new CookieProfile(path: '/; Domain=evil.com'));
        }, 'تزریق ; در path باید مسدود شود');
        $t->expectException(CookieEngineException::class, static function () use ($c): void {
            $c->build('s', 'v', new CookieProfile(path: '/, evil'));
        }, 'تزریق , در path باید مسدود شود');
        $t->expectException(CookieEngineException::class, static function () use ($c): void {
            $c->build('s', 'v', new CookieProfile(path: '/a b'));
        }, 'فضای سفید در path باید مسدود شود');
        $t->expectException(CookieEngineException::class, static function () use ($c): void {
            $c->build('s', 'v', new CookieProfile(domain: "evil.com\r\nX: y"));
        }, 'CRLF در Domain باید مسدود شود');
        $t->expectException(CookieEngineException::class, static function () use ($c): void {
            $c->build('s', 'v', new CookieProfile(domain: 'evil.com; Path=/'));
        }, 'تزریق ; در Domain باید مسدود شود');
        // Domain معتبر سبز است و در هدر می‌نشیند.
        $hdr = $c->build('s', 'v', new CookieProfile(domain: 'example.com'));
        $t->assertTrue(str_contains($hdr, 'Domain=example.com'));
        $c->shutdown();
    });

    // ───────── دور ۲ — Fix 5: سقف تغییرمسیر واقعاً استثنا می‌دهد (نه بازگرداندن ۳xx)
    $t->run('HttpClientEngine: زنجیرهٔ تغییرمسیر بیش از maxRedirects استثنا می‌دهد (نه ۳xx)', function () use ($t): void {
        // سرور توکار محلی که همیشه ۳۰۲ به خودش می‌دهد.
        $router = sys_get_temp_dir() . '/tavaan-redir-' . bin2hex(random_bytes(3)) . '.php';
        file_put_contents($router, '<?php http_response_code(302); header("Location: /loop"); echo "redirecting";');
        // یک port آزاد انتخاب کن (bind به 0، سپس ببند).
        $probe = @stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        $t->assertTrue($probe !== false, 'انتخاب port آزاد باید موفق باشد');
        $name = stream_socket_get_name($probe, false);
        fclose($probe);
        $port = (int) substr((string) $name, strrpos((string) $name, ':') + 1);
        $spec = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $proc = proc_open([\PHP_BINARY, '-S', '127.0.0.1:' . $port, $router], $spec, $pipes);
        try {
            // صبر کن تا سرور بالا بیاید.
            $up = false;
            for ($i = 0; $i < 50; $i++) {
                usleep(100000);
                $fp = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
                if ($fp) {
                    fclose($fp);
                    $up = true;
                    break;
                }
            }
            $t->assertTrue($up, 'سرور توکار باید بالا بیاید');
            $client = new HttpClientEngine(allowLoopback: true, maxRedirects: 3);
            $client->register();
            $client->boot();
            $t->expectException(Network::class, static function () use ($client, $port): void {
                $client->get('http://127.0.0.1:' . $port . '/start');
            }, 'زنجیرهٔ نامتناهی باید پس از maxRedirects استثنا بدهد');
            $client->shutdown();
        } finally {
            if (is_resource($proc)) {
                foreach ($pipes as $p) {
                    if (is_resource($p)) {
                        fclose($p);
                    }
                }
                proc_terminate($proc, 9);
                proc_close($proc);
            }
            @unlink($router);
        }
    });

    // ───────── دور ۲ — Fix 6: بسط فهرست سیاه پسوندهای اجرایی
    $t->run('UploadEngine: فهرست سیاه بسط‌یافته (php5/php7/php8/phtm/shtml/cgi/pl/py/asp/aspx/jsp/war/user.ini) رد می‌شود', function () use ($t, $root): void {
        $file = new FileEngine();
        $file->useRoot($root);
        $file->register();
        $file->boot();
        $profile = UploadProfile::default();
        $denyAdded = ['php5', 'php7', 'php8', 'phtm', 'shtml', 'cgi', 'pl', 'py', 'asp', 'aspx', 'jsp', 'war', 'user.ini'];
        foreach ($denyAdded as $ext) {
            $t->assertTrue(in_array($ext, $profile->denyList, true), 'پسوند باید در فهرست سیاه باشد: ' . $ext);
        }
        // هر پسوندِ افزوده‌شده به‌عنوان پسوند نهایی باید رد شود (با tmp آپلودی جعلی).
        $tmp = tempnam(sys_get_temp_dir(), 'tavaan-up');
        file_put_contents((string) $tmp, 'x');
        $u = new UploadEngine($file, $profile);
        $u->register();
        $u->boot();
        foreach ($denyAdded as $ext) {
            $t->expectException(UploadEngineException::class, static function () use ($u, $tmp, $ext, $profile): void {
                $u->handle(['name' => 'f.' . $ext, 'tmp_name' => (string) $tmp, 'error' => \UPLOAD_ERR_OK], 'uploads', $profile);
            }, 'پسوند سیاه باید رد شود: ' . $ext);
        }
        $u->shutdown();
        $file->shutdown();
        @unlink((string) $tmp);
    });
};
