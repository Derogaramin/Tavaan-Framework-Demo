<?php

declare(strict_types=1);

use Tavaan\Engines\Captcha\CaptchaChallenge;
use Tavaan\Engines\Captcha\CaptchaEngine;
use Tavaan\Engines\Captcha\CaptchaEngineFactory;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Exception\Security\Captcha as CaptchaException;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Captcha (موتور ۲۸).
 *
 * پوشش CRITICAL: سازندهٔ کارخانه بدون TypeError کار می‌کند (CRITICAL #1 رفع)؛
 * کلید HMAC هاردکد نیست و از $serverSecret تزریق‌شده می‌آید (CRITICAL #2 رفع).
 * پوشش HIGH: nonce یکتایی، انقضا، رد پاسخ غلط، رد توکن دستکاری‌شده (ثابت‌زمانی)،
 * VO CaptchaChallenge، consume() no-op hook.
 */

return static function (TestRunner $t): void {
    $mkDeps = function (): array {
        $h = new HashingEngine();
        $clock = new ClockEngine();

        return [$h, $clock, 'tavaan-test-captcha-server-secret-' . bin2hex(random_bytes(4))];
    };

    // CRITICAL #1: factory constructible بدون ArgumentCountError/TypeError
    $t->run('Captcha factory بدون TypeError سازنده می‌سازد (CRITICAL #1)', function () use ($t, $mkDeps): void {
        [$h, $clock, $secret] = $mkDeps();
        // این فراخوانی قبلاً ArgumentCountError می‌داد (new CaptchaEngine() با ctor که HashingEngine می‌خواست).
        $e = CaptchaEngineFactory::create($h, $clock, $secret);
        $t->assertInstanceOf(CaptchaEngine::class, $e);
        $t->assertTrue($e->manifest()->id !== '', 'مانیفست باید قابل خواندن باشد');
    });

    // CRITICAL #2: کلید سرور خالی → استثنا (نه fallback به literal هاردکد)
    $t->run('Captcha کلید سرور خالی → Security\Captcha (CRITICAL #2، بدون fallback)', function () use ($t): void {
        $h = new HashingEngine();
        $clock = new ClockEngine();
        $t->expectException(CaptchaException::class, static function () use ($h, $clock): void {
            new CaptchaEngine($h, $clock, '');
        }, 'کلید سرور خالی باید استثنا بدهد، نه fallback به literal');
    });

    // CRITICAL #2: کلید از secret تزریق‌شده می‌آید — captcha با secret-A برای توکن secret-B رد می‌شود
    $t->run('Captcha کلید HMAC از $serverSecret می‌آید نه literal (CRITICAL #2)', function () use ($t): void {
        $h = new HashingEngine();
        $clock = new ClockEngine();
        $a = new CaptchaEngine($h, $clock, 'secret-A');
        $b = new CaptchaEngine($h, $clock, 'secret-B');
        $challenge = $a->generate();
        preg_match('/(\d+) \+ (\d+)/', $challenge->question, $m);
        $answer = (string) ((int) $m[1] + (int) $m[2]);
        // با کلید A تأیید می‌شود
        $a->verify($challenge->token, $answer);
        // با کلید B رد می‌شود — یعنی HMAC به secret بسته است، نه literal ثابت
        $t->expectException(CaptchaException::class, static function () use ($b, $challenge, $answer): void {
            $b->verify($challenge->token, $answer);
        }, 'توکن تولیدشده با secret-A نباید با secret-B تأیید شود (کلید از تزریق می‌آید)');
    });

    $t->run('Captcha verify پاسخ درست می‌پذیرد، غلط رد می‌کند', function () use ($t, $mkDeps): void {
        [$h, $clock, $secret] = $mkDeps();
        $c = new CaptchaEngine($h, $clock, $secret);
        $challenge = $c->generate();
        preg_match('/(\d+) \+ (\d+)/', $challenge->question, $m);
        $answer = (string) ((int) $m[1] + (int) $m[2]);
        $c->verify($challenge->token, $answer); // نباید استثنا
        $t->expectException(CaptchaException::class, static function () use ($c, $challenge): void {
            $c->verify($challenge->token, '999');
        }, 'پاسخ غلط باید رد شود');
    });

    $t->run('Captcha توکن منقضی‌شده رد می‌شود (Clock پیش از انقضا)', function () use ($t): void {
        $h = new HashingEngine();
        $clock = new ClockEngine();
        // قفل زمان در حالا، چالش با انقضای ۵ دقیقه آینده
        $now = new \DateTimeImmutable('2026-12-07T12:00:00+00:00');
        $clock->freezeAt($now);
        $c = new CaptchaEngine($h, $clock, 'expiry-test-secret');
        $challenge = $c->generate();
        preg_match('/(\d+) \+ (\d+)/', $challenge->question, $m);
        $answer = (string) ((int) $m[1] + (int) $m[2]);
        // پیش از انقضا: تأیید می‌شود
        $c->verify($challenge->token, $answer);
        // ۱۰ دقیقه بعد: منقضی
        $clock->freezeAt($now->modify('+10 minutes'));
        $t->expectException(CaptchaException::class, static function () use ($c, $challenge, $answer): void {
            $c->verify($challenge->token, $answer);
        }, 'توکن منقضی باید رد شود');
        $clock->unfreeze();
    });

    $t->run('Captcha دو generate() → توکن/nonce متفاوت (nonce یکتایی)', function () use ($t, $mkDeps): void {
        [$h, $clock, $secret] = $mkDeps();
        $c = new CaptchaEngine($h, $clock, $secret);
        $c1 = $c->generate();
        $c2 = $c->generate();
        $t->assertFalse($c1->token === $c2->token, 'دو چالش باید توکن متفاوت داشته باشند');
        $t->assertFalse($c1->nonce === $c2->nonce, 'دو چالش باید nonce متفاوت داشته باشند');
        $t->assertSame(32, strlen($c1->nonce), 'nonce باید ۳۲ هگز نویسه (۱۶ بایت) باشد');
        $t->assertSame(32, strlen($c2->nonce));
    });

    $t->run('Captcha توکن دستکاری‌شده رد می‌شود (HMAC mismatch، ثابت‌زمانی)', function () use ($t, $mkDeps): void {
        [$h, $clock, $secret] = $mkDeps();
        $c = new CaptchaEngine($h, $clock, $secret);
        $challenge = $c->generate();
        // دستکاری بایت آخر mac
        $raw = base64_decode($challenge->token, true);
        $tampered = base64_encode(substr($raw, 0, -1) . chr((ord(substr($raw, -1)) ^ 0xff)));
        preg_match('/(\d+) \+ (\d+)/', $challenge->question, $m);
        $answer = (string) ((int) $m[1] + (int) $m[2]);
        $t->expectException(CaptchaException::class, static function () use ($c, $tampered, $answer): void {
            $c->verify($tampered, $answer);
        }, 'توکن دستکاری‌شده باید رد شود');
    });

    $t->run('Captcha CaptchaChallenge VO فیلدها', function () use ($t, $mkDeps): void {
        [$h, $clock, $secret] = $mkDeps();
        $clock->freezeAt(new \DateTimeImmutable('2026-12-07T12:00:00+00:00'));
        $c = new CaptchaEngine($h, $clock, $secret);
        $challenge = $c->generate();
        $t->assertInstanceOf(CaptchaChallenge::class, $challenge);
        $t->assertTrue(str_contains($challenge->question, '+'), 'question باید شامل + باشد');
        $t->assertTrue(str_contains($challenge->question, '?'), 'question باید شامل ? باشد');
        $t->assertTrue($challenge->token !== '', 'token نباید خالی');
        $t->assertSame(32, strlen($challenge->nonce), 'nonce هگز ۳۲ نویسه');
        $t->assertTrue($challenge->expiresAt > $clock->nowUtc()->getTimestamp(), 'expiresAt باید در آینده باشد');
        $clock->unfreeze();
    });

    $t->run('Captcha consume() no-op hook برای 6b Session', function () use ($t, $mkDeps): void {
        [$h, $clock, $secret] = $mkDeps();
        $c = new CaptchaEngine($h, $clock, $secret);
        // باید بدون استثنا no-op باشد
        $c->consume('any-nonce-hex');
        $t->assertTrue(true, 'consume() باید no-op باشد (6b Session hook)');
    });

    $t->run('CaptchaEngine مانیفست + وابستگی‌های اصلاح‌شده', function () use ($t, $mkDeps): void {
        [$h, $clock, $secret] = $mkDeps();
        $c = CaptchaEngineFactory::create($h, $clock, $secret);
        $m = $c->manifest();
        $t->assertSame('engine.captcha', $m->id);
        $t->assertSame('0.1.0', $m->version);
        $t->assertSame('security', $m->group);
        $t->assertSame(370, $m->phase);
        $t->assertSame(['engine.hashing', 'engine.clock'], $m->dependsOn, 'وابستگی‌ها hashing+clock (request اشتباه حذف شد)');
    });
};
