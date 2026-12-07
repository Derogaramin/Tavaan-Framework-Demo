<?php

declare(strict_types=1);

use Tavaan\Contracts\SessionDriverContract;
use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Encryption\EncryptionEngine;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\FileSessionDriver\FileSessionDriverEngine;
use Tavaan\Engines\FileSessionDriver\FileSessionDriverEngineFactory;
use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Engines\Session\SessionConfig;
use Tavaan\Engines\Session\SessionEngine;
use Tavaan\Exception\Security\Encryption as EncryptionException;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور File Session Driver (موتور ۳۲، گروه ۶b).
 *
 * پوشش MEDIUM: رمزنگاری درجا با AAD=sessionId (فایل رمزنگاری‌شده، نه JSON خوانا)؛
 * بار دستکاری‌شده → Security\Encryption؛ قفل flock هر نشست (بدون فساد در ذخیرهٔ متوالی)؛
 * gc هرس فایل‌های منقضی؛ پیاده‌ساز SessionDriverContract.
 */

return static function (TestRunner $t): void {
    $mkRoot = function (): FileEngine {
        $file = new FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-fsd-' . bin2hex(random_bytes(3)));

        return $file;
    };

    $mkSession = function (): SessionEngine {
        $cache = new CacheEngine();
        $session = new SessionEngine($cache, new SessionConfig());
        $session->start();

        return $session;
    };

    $mkEncryption = function (): EncryptionEngine {
        $h = new HashingEngine();
        $e = new EncryptionEngine($h);
        $e->useKeyHex(str_repeat('ab', 32));

        return $e;
    };

    // متادیفکت: کارخانه با Session + File (و Encryption اختیاری) بدون TypeError.
    $t->run('FileSessionDriver factory با Session + File بدون TypeError سازنده می‌سازد', function () use ($t, $mkSession, $mkRoot): void {
        $e = FileSessionDriverEngineFactory::create($mkSession(), $mkRoot());
        $t->assertInstanceOf(FileSessionDriverEngine::class, $e);
        $t->assertTrue($e->manifest()->id !== '');
    });

    // پیاده‌ساز SessionDriverContract.
    $t->run('FileSessionDriver پیاده‌ساز SessionDriverContract است', function () use ($t, $mkSession, $mkRoot): void {
        $driver = new FileSessionDriverEngine($mkSession(), $mkRoot());
        $t->assertTrue($driver instanceof SessionDriverContract, 'باید SessionDriverContract را پیاده کند');
    });

    // MEDIUM: save با Encryption → فایل رمزنگاری‌شده (نه JSON خوانا)؛ load رفت‌وبرگشت.
    $t->run('FileSessionDriver save با Encryption → فایل رمزنگاری‌شده + load رفت‌وبرگشت', function () use ($t, $mkSession, $mkRoot, $mkEncryption): void {
        $session = $mkSession();
        $file = $mkRoot();
        $enc = $mkEncryption();
        $driver = new FileSessionDriverEngine($session, $file, $enc);
        $driver->save(['user' => 'امیر', 'level' => 3]);
        $id = $session->id();

        $t->assertTrue($driver->exists($id));
        // محتوای خام فایل نباید JSON خوانا باشد (متن‌رمز base64).
        $raw = $file->read('sessions/' . $id . '.json');
        $t->assertFalse(str_contains($raw, 'امیر'), 'متن‌رمز نباید شامل دادهٔ قابل‌خواندن باشد');
        $t->assertNull(json_decode($raw, true), 'فایل نباید JSON معتبر باشد (رمزنگاری‌شده)');

        $loaded = $driver->load($id);
        $t->assertSame('امیر', $loaded['user']);
        $t->assertSame(3, $loaded['level']);
    });

    // MEDIUM: بار دستکاری‌شده → Security\Encryption.
    $t->run('FileSessionDriver load فایل دستکاری‌شده → Security\Encryption', function () use ($t, $mkSession, $mkRoot, $mkEncryption): void {
        $session = $mkSession();
        $file = $mkRoot();
        $enc = $mkEncryption();
        $driver = new FileSessionDriverEngine($session, $file, $enc);
        $driver->save(['user' => 'امیر']);
        $id = $session->id();

        // دستکاری بایت آخر فایل (تغییر tag → شکست رمزگشایی).
        $rel = 'sessions/' . $id . '.json';
        $raw = $file->read($rel);
        $file->write($rel, substr($raw, 0, -1) . chr((ord(substr($raw, -1)) ^ 0xff)));

        $t->expectException(EncryptionException::class, static function () use ($driver, $id): void {
            $driver->load($id);
        }, 'فایل دستکاری‌شده باید Security\Encryption بدهد');
    });

    // MEDIUM: قفل flock — ذخیرهٔ متوالی بدون فساد.
    $t->run('FileSessionDriver قفل: ذخیرهٔ متوالی بدون فساد', function () use ($t, $mkRoot, $mkEncryption): void {
        $cache = new CacheEngine();
        $s1 = new SessionEngine($cache, new SessionConfig());
        $s1->start();
        $file = $mkRoot();
        $enc = $mkEncryption();
        $d1 = new FileSessionDriverEngine($s1, $file, $enc);

        // ذخیرهٔ متوالی روی یک نشست — قفل flock نباید بن‌بست یا فساد بسازد.
        $d1->save(['step' => 1]);
        $d1->save(['step' => 2]);
        $d1->save(['step' => 3]);
        $t->assertSame(3, $d1->load($s1->id())['step'], 'آخرین ذخیره باید پیروز شود (بدون فساد)');
    });

    // MEDIUM: AAD=sessionId — بازپخش متقاطع نشست بسته (متن‌رمز نشست ۱ در مسیر نشست ۲ → شکست).
    $t->run('FileSessionDriver AAD=sessionId: بازپخش متقاطع نشست بسته', function () use ($t, $mkRoot, $mkEncryption): void {
        $cache = new CacheEngine();
        $s1 = new SessionEngine($cache, new SessionConfig());
        $s1->start();
        $s2 = new SessionEngine($cache, new SessionConfig());
        $s2->start();
        $file = $mkRoot();
        $enc = $mkEncryption();
        $d1 = new FileSessionDriverEngine($s1, $file, $enc);
        $d2 = new FileSessionDriverEngine($s2, $file, $enc);

        $d1->save(['secret' => 'A']);
        $id1 = $s1->id();
        $id2 = $s2->id();
        // شبیه‌سازی سرقت: کپی متن‌رمز نشست ۱ به مسیر فایل نشست ۲.
        $cipher = $file->read('sessions/' . $id1 . '.json');
        $file->write('sessions/' . $id2 . '.json', $cipher);

        $t->expectException(EncryptionException::class, static function () use ($d2, $id2): void {
            $d2->load($id2); // AAD=id2 ≠ id1 (متن‌رمز برای id1 بود) → شکست
        }, 'متن‌رمز نشست ۱ نباید با AAD=نشست ۲ رمزگشایی شود (cross-session replay بسته)');
    });

    // MEDIUM: gc فایل‌های منقضی را هرس می‌کند.
    $t->run('FileSessionDriver gc فایل‌های منقضی را حذف می‌کند', function () use ($t, $mkSession, $mkRoot): void {
        $session = $mkSession();
        $file = $mkRoot();
        $driver = new FileSessionDriverEngine($session, $file);
        $driver->save(['user' => 'امیر']);
        $id = $session->id();
        $rel = 'sessions/' . $id . '.json';
        $t->assertTrue($driver->exists($id));

        // مهر زمان فایل را به ۱۰۰ ثانیه پیش می‌بریم (منقضی نسبت به gc(60)).
        $path = $file->safePath($rel);
        touch($path, time() - 100);

        $removed = $driver->gc(60);
        $t->assertSame(1, $removed, 'یک فایل منقضی باید حذف شود');
        $t->assertFalse($driver->exists($id), 'فایل منقضی باید حذف شده باشد');
        // فایل تازه (غیرمنقضی) نباید حذف شود.
        $session2 = $mkSession();
        $driver2 = new FileSessionDriverEngine($session2, $file);
        $driver2->save(['k' => 'v']);
        $t->assertSame(0, $driver2->gc(60), 'فایل تازه نباید حذف شود');
    });

    // بدون Encryption: رفت‌وبرگشت JSON (پشتیبانی حالت رمز‌نگاری‌نشده).
    $t->run('FileSessionDriver بدون Encryption: JSON رفت‌وبرگشت + forget', function () use ($t, $mkSession, $mkRoot): void {
        $session = $mkSession();
        $file = $mkRoot();
        $driver = new FileSessionDriverEngine($session, $file);
        $driver->save(['user' => 'امیر']);
        $id = $session->id();
        $t->assertTrue($driver->exists($id));
        $t->assertSame('امیر', $driver->load($id)['user']);
        $driver->forget($id);
        $t->assertFalse($driver->exists($id));
    });

    // مانیفست + dependsOn.
    $t->run('FileSessionDriver مانیفست + dependsOn (file+encryption افزوده شد)', function () use ($t, $mkSession, $mkRoot): void {
        $e = FileSessionDriverEngineFactory::create($mkSession(), $mkRoot());
        $m = $e->manifest();
        $t->assertSame('engine.session.file-driver', $m->id);
        $t->assertSame('security', $m->group);
        $t->assertSame(410, $m->phase);
        $t->assertSame(['engine.session', 'engine.file', 'engine.encryption'], $m->dependsOn);
        $t->assertTrue($m->swappable, 'باید swappable باشد');
    });
};
