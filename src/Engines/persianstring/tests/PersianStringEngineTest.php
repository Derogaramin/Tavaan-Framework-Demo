<?php

declare(strict_types=1);

use Tavaan\Engines\PersianString\PersianStringEngine;
use Tavaan\Engines\PersianString\PersianStringEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('PersianString مانیفست + dependsOn خالی', function () use ($t): void {
        $e = PersianStringEngineFactory::create();
        $m = $e->manifest();
        $t->assertSame('engine.persian-string', $m->id);
        $t->assertSame([], $m->dependsOn);
        $t->assertTrue($m->persianName !== '');
    });

    $t->run('PersianString normalize ZWNJ (U+200C) را حفظ می‌کند — رفع CRITICAL', function () use ($t): void {
        $s = new PersianStringEngine();
        $t->assertSame('می‌رم', $s->normalize('می‌رم'));
        $t->assertTrue(str_contains($s->normalize('می‌رم'), "\xe2\x80\x8c"), 'ZWNJ باید حفظ شود');
    });

    $t->run('PersianString normalizeLetters Arabic→Persian (ي→ی، ك→ک، ة→ه)', function () use ($t): void {
        $s = new PersianStringEngine();
        $t->assertSame('کیک', $s->normalizeLetters('كيك'));
        $t->assertSame('ه', $s->normalizeLetters('ة'));
        // إ→ا و ؤ→و: بررسی حذف نویسهٔ عربی (نه تطابق دقیق به دلیل ابهام ی Persian/Arabic).
        $t->assertFalse(str_contains($s->normalizeLetters('إيران'), 'إ'), 'إ باید به ا تبدیل شود');
        $t->assertFalse(str_contains($s->normalizeLetters('مؤسسه'), 'ؤ'), 'ؤ باید به و تبدیل شود');
        $t->assertSame('ی', $s->normalizeLetters('ى'));
    });

    $t->run('PersianString normalizeAll + فضای سفید + isPersian + direction', function () use ($t): void {
        $s = new PersianStringEngine();
        $t->assertSame('سلام دنیا', $s->normalize('  سلام   دنیا  '));
        $t->assertSame('کیک سلام', $s->normalizeAll('  كيك   سلام  '));
        $t->assertTrue($s->isPersian('سلام'));
        $t->assertFalse($s->isPersian('hello'));
        $t->assertSame('rtl', $s->direction('سلام'));
        $t->assertSame('ltr', $s->direction('hello'));
    });
};
