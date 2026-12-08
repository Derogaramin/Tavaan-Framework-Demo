<?php

declare(strict_types=1);

use Tavaan\Engines\AuditTrail\Redactor;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\Logger\LogEntry;
use Tavaan\Engines\Logger\LoggerEngine;
use Tavaan\Engines\Logger\LoggerEngineFactory;
use Tavaan\Engines\Logger\LogLevel;
use Tavaan\Engines\Logger\MemoryHandler;
use Tavaan\Engines\Logger\RotatingFileHandler;
use Tavaan\Engines\Logger\Exceptions\LoggerEngineException;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Logger (موتور ۳۳، گروه ۹).
 *
 * پوشش CRITICAL: رداکت context با Redactor پیش از persist (password/api_token →
 * [REDACTED] در فایل/حافظه)؛ تزریق لاگ (کنترل‌چارها پاک می‌شوند، خط جعل
 * نمی‌شود). پوشش HIGH: ۸ سطح PSR-3 + فیلتر آستانه؛ هندلرها (Memory + فایل
 * چرخشی)؛ چرخش (>maxBytes → rotate، keep N)؛ Clock قطعی؛ کارخانه.
 */

return static function (TestRunner $t): void {
    $mk = function (): array {
        $clock = new ClockEngine();
        $file = new FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-log-' . bin2hex(random_bytes(3)));

        return [$clock, $file];
    };

    // کارخانه با Clock الزامی.
    $t->run('Logger factory با Clock بدون TypeError سازنده می‌سازد', function () use ($t): void {
        $e = LoggerEngineFactory::create(new ClockEngine());
        $t->assertInstanceOf(LoggerEngine::class, $e);
        $t->assertSame('engine.logger', $e->manifest()->id);
        $t->assertSame(['engine.file', 'engine.clock'], $e->manifest()->dependsOn);
    });

    // CRITICAL: رداکت — password/api_token هرگز به‌صورت متن‌باز در فایل/حافظه نمی‌نشینند.
    $t->run('Logger CRITICAL redaction: password/api_token → [REDACTED] در فایل و حافظه', function () use ($t, $mk): void {
        [$clock, $file] = $mk();
        $logger = new LoggerEngine($clock, $file, new Redactor());
        $logger->error('login failed', ['username' => 'amir', 'password' => 'plain-secret', 'api_token' => 'xyz']);

        // حافظه: context رداکت‌شده.
        $entries = $logger->entries();
        $ctx = $entries[0]->context;
        $t->assertSame('[REDACTED]', $ctx['password']);
        $t->assertSame('[REDACTED]', $ctx['api_token']);
        $t->assertSame('amir', $ctx['username']);

        // فایل: هیچ متنِ بازِ secret نباید باشد.
        $content = $file->read('logs/tavaan.log');
        $t->assertFalse(str_contains($content, 'plain-secret'), 'password نباید در فایل نشت کند');
        $t->assertFalse(str_contains($content, 'xyz'), 'api_token نباید در فایل نشت کند');
        $t->assertTrue(str_contains($content, '[REDACTED]'), '[REDACTED] باید در فایل باشد');
    });

    // CRITICAL: تزریق لاگ — کنترل‌چارها پاک می‌شوند، خط جعل نمی‌شود.
    $t->run('Logger CRITICAL log injection: \\n/\\r/\\t/\\0 پاک، خط جعل نمی‌شود', function () use ($t, $mk): void {
        [$clock, $file] = $mk();
        $logger = new LoggerEngine($clock, $file);
        // پیام با newline → بدون پاکسازی یک خط جعل‌شدهٔ دوم می‌ساخت.
        $logger->info("first\nFAKE-LEVEL: forged", ['k' => 'v']);

        $content = $file->read('logs/tavaan.log');
        $lines = array_values(array_filter(explode("\n", $content), static fn (string $l): bool => $l !== ''));
        $t->assertSame(1, count($lines), 'باید دقیقاً یک خط باشد (خط جعل‌نشده)');
        $t->assertFalse(str_contains($content, "FAKE-LEVEL: forged\n"), 'newline خام نباید در فایل باشد');
        $t->assertTrue(str_contains($content, 'first'), 'بخشfirst پیام باید حفظ شود');
        // sanitizedMessage در رکورد نیز پاک است.
        $t->assertFalse(str_contains($logger->entries()[0]->sanitizedMessage, "\n"));
    });

    // ۸ سطح PSR-3 + فیلتر آستانه.
    $t->run('Logger ۸ سطح PSR-3 + فیلتر آستانه (warning → info رد، error ثبت)', function () use ($t): void {
        $logger = new LoggerEngine();
        $logger->debug('d');
        $logger->info('i');
        $logger->notice('n');
        $logger->warning('w');
        $logger->error('e');
        $logger->critical('c');
        $logger->alert('a');
        $logger->emergency('em');
        $t->assertSame(8, $logger->count());
        $t->assertSame(1, $logger->countByLevel('error'));
        $t->assertSame(1, $logger->countByLevel('emergency'));

        $logger->useMinLevel('warning');
        $logger->info('dropped');
        $logger->error('kept');
        $t->assertSame(9, $logger->count(), 'info زیر آستانه باید رد شود');
        $t->assertSame(2, $logger->countByLevel('error'));
    });

    // سطح نامعتبر → LoggerEngineException.
    $t->run('Logger سطح نامعتبر → LoggerEngineException', function () use ($t): void {
        $logger = new LoggerEngine();
        $t->expectException(LoggerEngineException::class, static function () use ($logger): void {
            $logger->log('panic', 'x');
        });
    });

    // هندلرها: Memory + فایل.
    $t->run('Logger handlers: Memory + فایل هم‌زمان دریافت می‌کنند', function () use ($t, $mk): void {
        [$clock, $file] = $mk();
        $mem = new MemoryHandler();
        $logger = new LoggerEngine($clock, $file, null, [$mem]);
        $logger->info('one');
        $logger->error('two');
        $t->assertSame(2, $mem->count(), 'MemoryHandler باید هر دو رکورد دریافت کند');
        $t->assertSame(1, $mem->countByLevel('error'));
        $t->assertInstanceOf(LogEntry::class, $mem->entries()[0]);
        $t->assertTrue($file->exists('logs/tavaan.log'), 'فایل نیز باید نوشته شود');
    });

    // چرخش: >maxBytes → rotate، keep N (قدیمی‌ترین حذف).
    $t->run('Logger rotation: >maxBytes → rotate، keep N (قدیمی‌ترین حذف)', function () use ($t, $mk): void {
        [, $file] = $mk();
        // هندلر با maxBytes کوچک (۵۰) + keep ۳ برای چرخش سریع.
        $handler = new RotatingFileHandler($file, 'logs/rot.log', 50, 3);
        // هر رکورد ~۶۰+ بایت (JSON) → هر append تقریباً یک چرخش.
        for ($i = 0; $i < 8; $i++) {
            $handler->handle(new LogEntry('info', str_repeat('x', 40), str_repeat('x', 40), [], '2026-12-08T00:00:00+00:00'));
        }
        $t->assertTrue($file->exists('logs/rot.log'), 'فایل جاری باید موجود باشد');
        $t->assertTrue($file->exists('logs/rot.log.1'), '.1 باید پس از چرخش موجود باشد');
        $t->assertTrue($file->exists('logs/rot.log.2'), '.2 باید موجود باشد');
        $t->assertTrue($file->exists('logs/rot.log.3'), '.3 باید موجود باشد');
        $t->assertFalse($file->exists('logs/rot.log.4'), '.4 نباید موجود باشد (keep=3)');
    });

    // Clock قطعی: مهر زمان از ClockEngine.nowUtc.
    $t->run('Logger Clock قطعی: مهر زمان از ClockEngine.nowUtc', function () use ($t): void {
        $clock = new ClockEngine();
        $now = new \DateTimeImmutable('2026-12-08T10:00:00+00:00');
        $clock->freezeAt($now);
        $logger = new LoggerEngine($clock);
        $logger->info('evt');
        $t->assertSame($now->format('c'), $logger->entries()[0]->at);
        $clock->unfreeze();
    });

    // LogLevel: اعتبارسنجی + وزن PSR-3.
    $t->run('Logger LogLevel: ۸ سطح معتبر، وزن emergency < debug', function () use ($t): void {
        $t->assertTrue(LogLevel::isValid('emergency'));
        $t->assertTrue(LogLevel::isValid('debug'));
        $t->assertFalse(LogLevel::isValid('panic'));
        $t->assertSame(0, LogLevel::weight('emergency'));
        $t->assertSame(7, LogLevel::weight('debug'));
    });
};
