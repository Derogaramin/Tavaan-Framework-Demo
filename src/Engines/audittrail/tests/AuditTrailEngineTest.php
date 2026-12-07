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
};
