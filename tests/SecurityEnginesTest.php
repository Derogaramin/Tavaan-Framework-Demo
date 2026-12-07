<?php

declare(strict_types=1);

use Tavaan\Coordination\RoleLevelCoordinator;
use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Auth\AuthEngine;
use Tavaan\Engines\Captcha\CaptchaEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Csrf\CsrfEngine;
use Tavaan\Engines\Encryption\EncryptionEngine;
use Tavaan\Engines\FileSessionDriver\FileSessionDriverEngine;
use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Engines\Honeypot\HoneypotEngine;
use Tavaan\Engines\Password\PasswordEngine;
use Tavaan\Engines\RateLimit\RateLimitEngine;
use Tavaan\Engines\Rbac\RbacEngine;
use Tavaan\Engines\Secret\SecretEngine;
use Tavaan\Engines\SecurityMonitor\SecurityMonitorEngine;
use Tavaan\Engines\Session\SessionEngine;
use Tavaan\Exception\Access\AccountLocked;
use Tavaan\Exception\Access\Csrf as CsrfException;
use Tavaan\Exception\Access\InvalidCredentials;
use Tavaan\Exception\Access\PermissionDenied;
use Tavaan\Exception\Access\RateLimit as RateLimitException;
use Tavaan\Exception\Security\Captcha as CaptchaException;
use Tavaan\Kernel\Boot;
use Tavaan\Manifest\Check;
use Tavaan\Tests\TestRunner;

/**
 * تست موتورهای امنیتی — گام ۵.
 */

return static function (TestRunner $t): void {
    // ۱) رمزنگاری: رفت‌وبرگشت با کلید درست؛ کلید غلط = استثنا
    $t->run('موتور Encryption رفت‌وبرگشت AES-GCM و رد کلید غلط دارد', function () use ($t): void {
        $h = new HashingEngine();
        $h->register();
        $h->boot();
        $e = new EncryptionEngine($h);
        $e->register();
        $e->boot();
        $e->useKeyHex(str_repeat('ab', 32));
        $secret = 'پیام محرمانه ۱۲۳';
        $cipher = $e->encrypt($secret);
        $t->assertTrue($cipher !== $secret && strlen($cipher) > 20);
        $t->assertSame($secret, $e->decrypt($cipher));

        $wrong = new EncryptionEngine($h);
        $wrong->useKeyHex(str_repeat('cd', 32));
        $t->expectException(\Tavaan\Exception\Security\Encryption::class, static function () use ($wrong, $cipher): void {
            $wrong->decrypt($cipher);
        }, 'رمزگشایی با کلید غلط باید شکست بخورد');

        $tampered = base64_encode(substr(base64_decode($cipher, true) ?? '', 0, -1));
        $t->expectException(\Tavaan\Exception\Security\Encryption::class, static function () use ($e, $tampered): void {
            $e->decrypt($tampered);
        }, 'دستکاری بار رمز باید رد شود');
        $t->expectException(\Tavaan\Exception\Security\Encryption::class, static function () use ($h): void {
            (new EncryptionEngine($h))->encrypt('بدون کلید');
        });
        $e->shutdown();
        $h->shutdown();
    });

    // ۲) هش + رمز عبور
    $t->run('موتورهای Hashing و Password سبز هستند', function () use ($t): void {
        $h = new HashingEngine();
        $h->register();
        $h->boot();
        $digest = $h->sha256('توان');
        $t->assertSame(64, strlen($digest));
        $mac = $h->hmac('پیام', 'کلید');
        $t->assertTrue($h->safeCompare($mac, $h->hmac('پیام', 'کلید')));
        $t->assertFalse($h->safeCompare($mac, $h->hmac('پیام', 'کلید غلط')));
        $h->shutdown();

        $p = new PasswordEngine();
        $p->register();
        $p->boot();
        $hash = $p->hash('Tavaan2026');
        $t->assertTrue($p->verify('Tavaan2026', $hash));
        $t->assertFalse($p->verify('tavaan2026', $hash));
        $t->assertTrue($p->isStrong('Strong1234'));
        $t->assertFalse($p->isStrong('weak'));
        $p->shutdown();
    });

    // ۳) راز
    $t->run('موتور Secret راز الزامی را از محیط می‌گیرد و غیبت را رد می‌کند', function () use ($t): void {
        $s = new SecretEngine();
        $s->register();
        $s->boot();
        $s->set('APP_KEY', 'tavaan-secret-1');
        $t->assertSame('tavaan-secret-1', $s->required('APP_KEY'));
        $t->assertTrue($s->has('APP_KEY'));
        $t->assertFalse($s->has('MISSING_SECRET'));
        $t->expectException(\Tavaan\Exception\Configuration\ConfigNotFound::class, static function () use ($s): void {
            $s->required('MISSING_SECRET');
        });
        $s->shutdown();
    });

    // ۴) جلسه + راه‌انداز فایلی
    $t->run('موتور Session و راه‌انداز فایلی رفت‌وبرگشت کامل دارند', function () use ($t): void {
        $file = new Tavaan\Engines\File\FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-session-' . bin2hex(random_bytes(3)));
        $file->register();
        $file->boot();
        $session = new SessionEngine(new CacheEngine(), new \Tavaan\Engines\Session\SessionConfig());
        $session->register();
        $session->boot();
        $id1 = $session->start();
        $session->set('user', 'امیر');
        $t->assertSame('امیر', $session->get('user'));
        $t->assertTrue($session->has('user'));

        $id2 = $session->regenerate();
        $t->assertTrue($id1 !== $id2, 'شناسه باید عوض شود');
        $t->assertSame('امیر', $session->get('user'), 'داده باید حفظ شود');

        $driver = new FileSessionDriverEngine($session, $file);
        $driver->register();
        $driver->boot();
        $driver->save(['user' => 'امیر', 'level' => 3]);
        $t->assertTrue($driver->exists($id2));
        $t->assertSame('امیر', $driver->load($id2)['user']);
        $t->expectException(\Tavaan\Exception\Infrastructure\FileNotFound::class, static function () use ($driver): void {
            $driver->load('ffffffffffffffffffffffffffffffff');
        }, 'جلسهٔ غایب باید استثنا بدهد');
        $driver->forget($id2);
        $t->assertFalse($driver->exists($id2));
        $driver->shutdown();
        $session->destroy();
        $session->shutdown();
        $file->shutdown();
    });

    // ۵) CSRF
    $t->run('موتور CSRF توکن پایدار دارد و توکن غلط را رد می‌کند', function () use ($t): void {
        $session = new SessionEngine(new CacheEngine(), new \Tavaan\Engines\Session\SessionConfig());
        $session->register();
        $session->start();
        $session->boot();
        $csrf = new CsrfEngine($session, new ClockEngine());
        $csrf->register();
        $csrf->boot();
        $token = $csrf->token();
        $t->assertSame(64, strlen($token));
        $csrf->validate($token); // نباید استثنا بدهد
        $t->assertTrue(true);
        $t->expectException(CsrfException::class, static function () use ($csrf): void {
            $csrf->validate('توکن قلابی');
        });
        $newToken = $csrf->rotate();
        $t->assertTrue($newToken !== $token);
        $csrf->shutdown();
        $session->shutdown();
    });

    // ۶) احراز هویت + RBAC
    $t->run('موتورهای Auth و RBAC ورود، قفل و مجوز را کنترل می‌کنند', function () use ($t): void {
        $password = new PasswordEngine();
        $password->register();
        $password->boot();
        $session = new SessionEngine(new CacheEngine(), new \Tavaan\Engines\Session\SessionConfig());
        $session->register();
        $session->start();
        $session->boot();
        $auth = new AuthEngine($password, $session, new RateLimitEngine(new CacheEngine()), new \Tavaan\Engines\Auth\LockoutPolicy());
        $auth->register();
        $auth->boot();
        $auth->addCredential('amir', 'Secret1234');
        $auth->attempt('amir', 'Secret1234');
        $t->assertTrue($auth->check());
        $t->assertSame('amir', $auth->user());

        $t->expectException(InvalidCredentials::class, static function () use ($auth): void {
            $auth->attempt('amir', 'wrong-pass');
        });
        $auth->logout();
        $t->assertFalse($auth->check());
        $auth->lock('amir');
        $t->expectException(AccountLocked::class, static function () use ($auth): void {
            $auth->attempt('amir', 'Secret1234');
        }, 'حساب قفل باید رد شود');
        $auth->shutdown();
        $session->shutdown();
        $password->shutdown();

        // RBAC
        $session2 = new SessionEngine(new CacheEngine(), new \Tavaan\Engines\Session\SessionConfig());
        $session2->register();
        $session2->start();
        $session2->boot();
        $auth2 = new AuthEngine(new PasswordEngine(), $session2, new RateLimitEngine(new CacheEngine()), new \Tavaan\Engines\Auth\LockoutPolicy());
        $auth2->register();
        $auth2->boot();
        $rbac = new RbacEngine();
        $rbac->register();
        $rbac->boot();
        $rbac->defineRole('admin', ['users.manage', 'posts.publish'], []);
        $rbac->defineRole('editor', ['posts.edit'], ['admin']); // ارث از admin
        $rbac->defineRole('viewer', ['posts.view'], []);
        $rbac->assign('علی', 'editor');
        $rbac->assign('مریم', 'viewer');
        $t->assertTrue($rbac->can('علی', 'posts.edit'));
        $t->assertTrue($rbac->can('علی', 'posts.publish'), 'ارث‌بری از admin');
        $t->assertFalse($rbac->can('مریم', 'posts.edit'));
        $rbac->authorize('علی', 'posts.edit'); // نباید استثنا بدهد
        $t->expectException(PermissionDenied::class, static function () use ($rbac): void {
            $rbac->authorize('مریم', 'users.manage');
        }, 'عدم مجوز باید PermissionDenied بدهد');
        $rbac->shutdown();
        $auth2->shutdown();
        $session2->shutdown();
    });

    // ۷) محدودیت نرخ + Cache
    $t->run('موتور Rate Limit پس از سقف، درخواست را رد می‌کند', function () use ($t): void {
        $cache = new CacheEngine();
        $cache->register();
        $cache->boot();
        $rl = new RateLimitEngine($cache);
        $rl->register();
        $rl->boot();

        $r1 = $rl->attempt('login:amir', 3, 60);
        $r2 = $rl->attempt('login:amir', 3, 60);
        $r3 = $rl->attempt('login:amir', 3, 60);
        $t->assertTrue($r1['allowed'] && $r2['allowed'] && $r3['allowed']);
        $r4 = $rl->attempt('login:amir', 3, 60);
        $t->assertFalse($r4['allowed']);
        $t->assertTrue($r4['retryAfter'] > 0);
        $t->expectException(RateLimitException::class, static function () use ($rl): void {
            $rl->enforce('login:amir', 3, 60);
        }, 'اجبار باید پس از سقف استثنا بدهد');

        $other = $rl->attempt('login:other-user', 3, 60);
        $t->assertTrue($other['allowed'], 'کلید دیگر نباید متأثر شود');
        $rl->shutdown();
        $cache->shutdown();
    });

    // ۸) کپچا + تلهٔ بات
    $t->run('موتورهای Captcha و Honeypot سبز هستند', function () use ($t): void {
        $hash = new HashingEngine();
        $hash->register();
        $hash->boot();
        $clock = new ClockEngine();
        $clock->register();
        $clock->boot();
        $captcha = new CaptchaEngine($hash, $clock, 'tavaan-security-test-captcha-secret');
        $captcha->register();
        $captcha->boot();
        $challenge = $captcha->generate();
        // حل پرسش از روی متن پرسش
        preg_match('/(\d+) \+ (\d+)/', $challenge->question, $m);
        $answer = (string) ((int) $m[1] + (int) $m[2]);
        $captcha->verify($challenge->token, $answer);
        $t->expectException(CaptchaException::class, static function () use ($captcha, $challenge): void {
            $captcha->verify($challenge->token, '999');
        }, 'پاسخ غلط باید رد شود');

        $hp = new HoneypotEngine();
        $hp->register();
        $hp->boot();
        $t->assertFalse($hp->isBot(['name' => 'امیر']));
        $t->assertTrue($hp->isBot(['name' => 'بات', HoneypotEngine::FIELD => 'http://spam.example']));
        $t->expectException(PermissionDenied::class, static function () use ($hp): void {
            $hp->guard([HoneypotEngine::FIELD => 'x']);
        });
        $captcha->shutdown();
        $clock->shutdown();
        $hash->shutdown();
    });

    // ۹) ممیزی + پایش امنیتی + هماهنگ‌کنندهٔ نقش و سطح
    $t->run('Audit، Security Monitor و هماهنگ‌کنندهٔ نقش و سطح سبز هستند', function () use ($t): void {
        $audit = new Tavaan\Engines\Audit\AuditEngine(null);
        $audit->register();
        $audit->boot();
        $id1 = $audit->record('login.failed', 'warning', ['user' => 'x']);
        $audit->record('login.success', 'info', ['user' => 'amir']);
        $audit->record('login.failed', 'warning', ['user' => 'y']);
        $t->assertSame(3, $audit->count());
        $t->assertSame(2, count($audit->byEvent('login.failed')));
        $t->assertSame(3, $audit->recent(1)[0]['id'] ?? 0, 'جدیدترین رخداد باید آخرین شناسه باشد');
        $audit->shutdown();

        $monitor = new SecurityMonitorEngine(new \Tavaan\Engines\Config());
        $monitor->register();
        $monitor->boot();
        $monitor->increment('failed_login');
        $monitor->increment('failed_login');
        $monitor->increment('csrf_fail');
        $t->assertSame(2, $monitor->counter('failed_login'));
        $status = $monitor->status();
        $t->assertSame('yellow', $status['threat_level']);
        $t->assertSame(3, $status['total']);
        $monitor->useThreshold(1);
        $t->assertSame('red', $monitor->status()['threat_level']);
        $monitor->shutdown();

        $session = new SessionEngine(new CacheEngine(), new \Tavaan\Engines\Session\SessionConfig());
        $session->register();
        $session->start();
        $session->boot();
        $rbac = new RbacEngine();
        $rbac->register();
        $rbac->boot();
        $rbac->defineRole('admin', ['all'], []);
        $rbac->defineRole('user', ['basic'], []);
        $coordinator = new RoleLevelCoordinator($rbac);
        $coordinator->setLevel('admin', 100);
        $coordinator->setLevel('user', 10);
        $t->assertSame(100, $coordinator->levelOf('admin'));
        $t->assertTrue($coordinator->outranks('admin', 'user'));
        $coordinator->coordinate(); // نباید استثنا بدهد
        $t->expectException(\Tavaan\Exception\CoordinatorException::class, static function () use ($coordinator): void {
            $coordinator->levelOf('ghost-role');
        }, 'نقش بدون سطح باید استثنا بدهد');
        $rbac->shutdown();
        $session->shutdown();
    });

    // ۱۰) تست یکپارچهٔ امنیتی: بوت کامل پشتهٔ امن + دروازهٔ CI امنیتی
    $t->run('دروازهٔ CI امنیتی: بوت کامل پشتهٔ ۶۲ موتوری سبز و مانیفست‌های امنیت معتبر', function () use ($t): void {
        $stack = tavaanTestStack();
        $boot = new Boot($stack);
        $order = $boot->resolveOrder();
        $pos = array_flip($order);
        $t->assertTrue($pos['engine.hashing'] < $pos['engine.password']);
        $t->assertTrue($pos['engine.session'] < $pos['engine.csrf']);
        // گروه ۶b: RBAC اکنون standalone است (dependsOn: [] — dep معکوس auth حذف شد)؛
        // ترتیب توپولوژیک RBAC را زودتر از Auth حل می‌کند (بدون وابستگی)، پس فقط
        // حضور هر دو + ترتیب هماهنگ‌کننده پس از RBAC را بررسی می‌کنیم.
        $t->assertTrue(isset($pos['engine.auth'], $pos['engine.rbac']), 'Auth و RBAC هر دو در ترتیب بوت هستند');
        $t->assertTrue($pos['engine.rbac'] < $pos['coordinator.role-level'], 'هماهنگ‌کننده باید پس از RBAC باشد');
        $boot->boot();
        $t->assertTrue($boot->isHealthy(), 'پشتهٔ ' . count($stack) . ' موتوری باید سالم باشد');
        $boot->shutdown();

        $securityIds = ['engine.encryption', 'engine.hashing', 'engine.password', 'engine.secret', 'engine.session', 'engine.session.file-driver', 'engine.csrf', 'engine.auth', 'engine.rbac', 'engine.rate-limit', 'engine.captcha', 'engine.honeypot', 'engine.audit', 'engine.security-monitor', 'coordinator.role-level', 'engine.cache'];
        $found = 0;
        foreach (glob(__DIR__ . '/../manifests/*.json') as $candidate) {
            $m = json_decode((string) file_get_contents($candidate), true, 512, JSON_THROW_ON_ERROR);
            if (in_array($m['id'], $securityIds, true)) {
                $found++;
                $t->assertSame([], Check::validate($m), 'مانیفست امنیتی نامعتبر: ' . basename($candidate));
            }
        }
        $t->assertSame(count($securityIds), $found, 'مانیفست رسمی همهٔ اجزای امنیت باید موجود باشد');
    });

    // ۱۱) cross-group C: Captcha consume() hook via Session — single-use واقعی (بستن محدودیت ۶a).
    $t->run('Captcha single-use واقعی: verify موفق → session::consumeNonce → بازپخش رد', function () use ($t): void {
        $hash = new HashingEngine();
        $clock = new ClockEngine();
        $clock->freezeAt(new \DateTimeImmutable('2026-12-07T12:00:00+00:00'));
        $captcha = new CaptchaEngine($hash, $clock, 'integration-captcha-secret');
        $cache = new CacheEngine();
        $session = new SessionEngine($cache, new \Tavaan\Engines\Session\SessionConfig());
        $session->start();

        $challenge = $captcha->generate();
        preg_match('/(\d+) \+ (\d+)/', $challenge->question, $m);
        $answer = (string) ((int) $m[1] + (int) $m[2]);

        // ۱) verify موفق (Captcha خود single-use نیست — ۶a محدودیت).
        $captcha->verify($challenge->token, $answer);

        // ۲) caller nonce را به‌عنوان مصرف‌شده علامت‌گذاری می‌کند → true.
        $t->assertTrue($session->consumeNonce($challenge->nonce), 'اولین consumeNonce باید true باشد');

        // ۳) بازپخش: verify دوباره با همان توکن هنوز موفق است (Captcha stateless)،
        //    اما caller consumeNonce را دوباره می‌پرسد → false → caller در تولید باید
        //    Security\Captcha بدهد. اینجا فقط پایهٔ بازپخش (consumeNonce=false) را بررسی می‌کنیم.
        $captcha->verify($challenge->token, $answer); // Captcha باز هم می‌پذیرد (stateless)
        $replay = $session->consumeNonce($challenge->nonce);
        $t->assertFalse($replay, 'دومین consumeNonce باید false باشد (بازپخش رد شد — single-use واقعی)');
        $clock->unfreeze();
    });
};
