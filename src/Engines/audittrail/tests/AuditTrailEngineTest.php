<?php

declare(strict_types=1);

use Tavaan\Engines\Audit\AuditEngine;
use Tavaan\Engines\AuditTrail\AuditRecord;
use Tavaan\Engines\AuditTrail\AuditTrailEngine;
use Tavaan\Engines\AuditTrail\AuditTrailEngineFactory;
use Tavaan\Engines\AuditTrail\Redactor;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Engines\Logger\LoggerEngine;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Audit Trail (موتور ۳۶، گروه ۶b).
 *
 * پوشش HIGH: زنجیرهٔ هش‌متصل (verifyChain)؛ هش از HashingEngine + مهر زمان از
 * ClockEngine (قطعی)؛ پنهان‌کردن بار با Redactor (password→[REDACTED])؛ پایدارسازی
 * append-only با FileEngine (بازخوانی زنجیره از فایل)؛ هدایت به Logger/Audit.
 */

return static function (TestRunner $t): void {
    $mk = function (): array {
        $hashing = new HashingEngine();
        $clock = new ClockEngine();

        return [$hashing, $clock];
    };

    // متادیفکت: کارخانه با Hashing + Clock بدون TypeError سازنده می‌سازد.
    $t->run('AuditTrail factory با Hashing + Clock بدون TypeError سازنده می‌سازد', function () use ($t, $mk): void {
        [$hashing, $clock] = $mk();
        $e = AuditTrailEngineFactory::create($hashing, $clock);
        $t->assertInstanceOf(AuditTrailEngine::class, $e);
        $t->assertTrue($e->manifest()->id !== '');
    });

    // HIGH: append → verifyChain true؛ mutate → false.
    $t->run('AuditTrail append → verifyChain true؛ دستکاری payload → false', function () use ($t, $mk): void {
        [$hashing, $clock] = $mk();
        $trail = new AuditTrailEngine($hashing, $clock);
        $trail->append('user.login', 'amir', ['ip' => '1.2.3.4']);
        $trail->append('role.changed', 'admin', ['role' => 'editor']);
        $t->assertSame(2, $trail->length());
        $t->assertTrue($trail->verifyChain(), 'زنجیرهٔ سالم باید معتبر باشد');

        $entries = $trail->entries();
        $t->assertSame('tavaan-genesis', $entries[0]['prev']);
        $t->assertSame($entries[0]['hash'], $entries[1]['prev']);

        // دستکاری payload رکورد میانی
        $forged = $entries;
        $forged[1]['payload']['role'] = 'superadmin';
        $ref = new ReflectionClass($trail);
        $prop = $ref->getProperty('chain');
        $prop->setValue($trail, $forged);
        $t->assertFalse($trail->verifyChain(), 'دستکاری باید زنجیره را نامعتبر کند');
    });

    // HIGH: پنهان‌کردن بار با Redactor.
    $t->run('AuditTrail Redactor: password/secret/token → [REDACTED]', function () use ($t, $mk): void {
        [$hashing, $clock] = $mk();
        $trail = new AuditTrailEngine($hashing, $clock, null, null, null, new Redactor());
        $trail->append('user.login', 'amir', [
            'username' => 'amir',
            'password' => 'plain-secret',
            'api_token' => 'abc123',
            'cookie' => 'sess=xyz',
            'authorization' => 'Bearer t',
        ]);
        $entries = $trail->entries();
        $payload = $entries[0]['payload'];
        $t->assertSame('[REDACTED]', $payload['password'], 'password باید پنهان شود');
        $t->assertSame('[REDACTED]', $payload['api_token'], 'token باید پنهان شود');
        $t->assertSame('[REDACTED]', $payload['cookie']);
        $t->assertSame('[REDACTED]', $payload['authorization']);
        $t->assertSame('amir', $payload['username'], 'username نباید پنهان شود');
    });

    // HIGH: Clock قفل‌شده → هش قطعی + استفاده از HashingEngine.
    $t->run('AuditTrail Clock قفل‌شده → هش قطعی و از HashingEngine', function () use ($t, $mk): void {
        [$hashing, $clock] = $mk();
        $now = new \DateTimeImmutable('2026-12-07T12:00:00+00:00');
        $clock->freezeAt($now);
        $trail = new AuditTrailEngine($hashing, $clock);
        $trail->append('evt', 'actor', ['k' => 'v']);
        $entries = $trail->entries();
        $e = $entries[0];
        $expectedBody = $e['seq'] . '|' . $e['prev'] . '|' . $e['event'] . '|' . $e['actor'] . '|' . $e['at'] . '|' . json_encode($e['payload'], JSON_UNESCAPED_UNICODE);
        $t->assertSame($hashing->sha256($expectedBody), $e['hash'], 'هش باید sha256 از HashingEngine باشد');
        $t->assertSame($now->format('c'), $e['at'], 'مهر زمان از ClockEngine::nowUtc');
        $clock->unfreeze();
    });

    // HIGH: هدایت به Logger + Audit.
    $t->run('AuditTrail هدایت به Logger و AuditEngine (mirror)', function () use ($t, $mk): void {
        [$hashing, $clock] = $mk();
        $logger = new LoggerEngine();
        $audit = new AuditEngine();
        $trail = new AuditTrailEngine($hashing, $clock, $logger, $audit);
        $trail->append('user.login', 'amir', ['ip' => '1.2.3.4']);
        $trail->append('user.logout', 'amir', []);
        $t->assertSame(2, $logger->count(), 'هر append باید یک رکورد logger هدایت کند');
        $t->assertSame(2, $audit->count(), 'هر append باید یک رخداد audit هدایت کند');
    });

    // HIGH: پایدارسازی append-only با FileEngine — بازخوانی زنجیره از فایل.
    $t->run('AuditTrail پایدارسازی: append ۳ → بازخوانی از فایل → verifyChain true', function () use ($t, $mk): void {
        [$hashing, $clock] = $mk();
        $file = new FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-audit-' . bin2hex(random_bytes(3)));
        $file->ensureDirectory('audit');
        $trail = new AuditTrailEngine($hashing, $clock, null, null, $file);
        $trail->append('a', 'x', ['n' => 1]);
        $trail->append('b', 'x', ['n' => 2]);
        $trail->append('c', 'x', ['n' => 3]);

        // موتور تازه با همان فایل: زنجیره درون‌حافظه‌ای خالی، verifyChain از فایل می‌خواند.
        $reloaded = new AuditTrailEngine($hashing, $clock, null, null, $file);
        $t->assertSame(0, $reloaded->length(), 'موتور تازه زنجیرهٔ درون‌حافظه‌ای خالی دارد');
        $t->assertTrue($reloaded->verifyChain(), 'verifyChain باید از فایل پایدار بخواند و معتبر باشد');

        // تشخیص شکاف seq: دستکاری فایل (حذف رکورد میانی) → نامعتبر.
        $content = $file->read('audit/chain.jsonl');
        $lines = array_values(array_filter(explode("\n", $content)));
        unset($lines[1]); // حذف رکورد میانی → شکاف seq
        $file->write('audit/chain.jsonl', implode("\n", $lines) . "\n");
        $t->assertFalse($reloaded->verifyChain(), 'شکاف seq باید زنجیره را نامعتبر کند');
    });

    // AuditRecord VO تغییرناپذیر.
    $t->run('AuditTrail records() → AuditRecord تغییرناپذیر', function () use ($t, $mk): void {
        [$hashing, $clock] = $mk();
        $trail = new AuditTrailEngine($hashing, $clock);
        $trail->append('evt', 'actor', ['k' => 'v']);
        $records = $trail->records();
        $t->assertSame(1, count($records));
        $t->assertInstanceOf(AuditRecord::class, $records[0]);
        $t->assertSame(1, $records[0]->seq);
        $t->assertSame('tavaan-genesis', $records[0]->prev);
        $t->assertSame('evt', $records[0]->event);
    });

    // مانیفست + dependsOn.
    $t->run('AuditTrail مانیفست + dependsOn (hashing+clock افزوده شد)', function () use ($t, $mk): void {
        [$hashing, $clock] = $mk();
        $e = AuditTrailEngineFactory::create($hashing, $clock);
        $m = $e->manifest();
        $t->assertSame('engine.audit-trail', $m->id);
        $t->assertSame('observability', $m->group);
        $t->assertSame(480, $m->phase);
        $t->assertSame(['engine.hashing', 'engine.clock', 'engine.logger', 'engine.audit'], $m->dependsOn);
    });

    // گروه ۹ M-1: cross-process append بعد از reload — بذر از فایل، seq/prev درست.
    $t->run('AuditTrail M-1: موتور تازه + فایل ۳ رکورد → append رکورد ۴ → verifyChain true + seq=4', function () use ($t, $mk): void {
        [$hashing, $clock] = $mk();
        $file = new FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-audit-m1-' . bin2hex(random_bytes(3)));
        $file->ensureDirectory('audit');

        // نخست: زنجیرهٔ ۳ رکوردی در فایل می‌نویسد.
        $seed = new AuditTrailEngine($hashing, $clock, null, null, $file);
        $seed->append('a', 'x', ['n' => 1]);
        $seed->append('b', 'x', ['n' => 2]);
        $hash3 = $seed->append('c', 'x', ['n' => 3]);

        // موتور تازه با همان فایل: زنجیرهٔ درون‌حافظه‌ای خالی، ولی فایل پر است.
        $reloaded = new AuditTrailEngine($hashing, $clock, null, null, $file);
        $t->assertSame(0, $reloaded->length(), 'موتور تازه زنجیرهٔ درون‌حافظه‌ای خالی دارد');
        // append رکورد چهارم: باید از فایل بذر شود، seq=4، prev=hash(r3).
        $hash4 = $reloaded->append('d', 'x', ['n' => 4]);
        $entries = $reloaded->entries();
        $t->assertSame(4, $entries[3]['seq'], 'seq رکورد چهارم باید ۴ باشد (نه ۱)');
        $t->assertSame($hash3, $entries[3]['prev'], 'prev رکورد چهارم باید هش رکورد سوم باشد');
        $t->assertTrue($reloaded->verifyChain(), 'زنجیرهٔ cross-process باید معتبر باشد');
    });

    // گروه ۹ L-3: پنهان‌کردن بار تودرتو (nested recursion).
    $t->run('AuditTrail L-3 Redactor: payload تودرتو → redaction عمیق', function () use ($t, $mk): void {
        [$hashing, $clock] = $mk();
        $trail = new AuditTrailEngine($hashing, $clock, null, null, null, new Redactor());
        $trail->append('user.login', 'amir', [
            'meta' => [
                'password' => 'plain-secret',
                'note' => 'keep',
            ],
            'nested' => [
                'deep' => ['api_key' => 'abc', 'ok' => 1],
            ],
        ]);
        $payload = $trail->entries()[0]['payload'];
        $t->assertSame('[REDACTED]', $payload['meta']['password'], 'password تودرتو باید پنهان شود');
        $t->assertSame('keep', $payload['meta']['note'], 'note غیرحساس نباید پنهان شود');
        $t->assertSame('[REDACTED]', $payload['nested']['deep']['api_key'], 'api_key عمیق باید پنهان شود');
        $t->assertSame(1, $payload['nested']['deep']['ok'], 'ok غیرحساس نباید پنهان شود');
    });

    // گروه ۹ L-3: بسط denylist + مرز-واژه‌ای.
    $t->run('AuditTrail L-3 Redactor: api_key/session/iban/card/cvv/pin/bearer → [REDACTED]؛ حساسِ نادرست نه', function () use ($t, $mk): void {
        [$hashing, $clock] = $mk();
        $trail = new AuditTrailEngine($hashing, $clock, null, null, null, new Redactor());
        $trail->append('evt', 'x', [
            'api_key' => 'k',
            'session' => 's',
            'iban' => 'IR',
            'card' => '4111',
            'cvv' => '123',
            'pin' => '456',
            'bearer' => 't',
            'refresh_token' => 'r',
            'private_key' => 'p',
            'user_session' => 'us', // مرز-واژه‌ای: قطعهٔ session → پنهان
            'username' => 'amir', // غیرحساس
            'spine' => 'no', // مرز-واژه‌ای: pin در spine نباید پرچم بخورد
        ]);
        $payload = $trail->entries()[0]['payload'];
        $t->assertSame('[REDACTED]', $payload['api_key']);
        $t->assertSame('[REDACTED]', $payload['session']);
        $t->assertSame('[REDACTED]', $payload['iban']);
        $t->assertSame('[REDACTED]', $payload['card']);
        $t->assertSame('[REDACTED]', $payload['cvv']);
        $t->assertSame('[REDACTED]', $payload['pin']);
        $t->assertSame('[REDACTED]', $payload['bearer']);
        $t->assertSame('[REDACTED]', $payload['refresh_token']);
        $t->assertSame('[REDACTED]', $payload['private_key']);
        $t->assertSame('[REDACTED]', $payload['user_session'], 'مرز-واژه‌ای: user_session باید پنهان شود');
        $t->assertSame('amir', $payload['username']);
        $t->assertSame('no', $payload['spine'], 'مرز-واژه‌ای: pin در spine نباید پرچم بخورد');
    });
};
