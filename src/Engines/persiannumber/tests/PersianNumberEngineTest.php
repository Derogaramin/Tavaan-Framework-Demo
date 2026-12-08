<?php

declare(strict_types=1);

use Tavaan\Engines\PersianNumber\PersianNumberEngine;
use Tavaan\Engines\PersianNumber\PersianNumberEngineFactory;
use Tavaan\Engines\Str\StringEngine;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $mk = static fn () => new PersianNumberEngine(new StringEngine());

    $t->run('PersianNumber مانیفست + dependsOn (engine.string)', function () use ($t, $mk): void {
        $e = $mk();
        $m = $e->manifest();
        $t->assertSame('engine.persian-number', $m->id);
        $t->assertSame(['engine.string'], $m->dependsOn);
    });

    $t->run('PersianNumber toPersian/toEnglish + Arabic-Indic ٠-٩ (delegation به StringEngine)', function () use ($t, $mk): void {
        $n = $mk();
        $t->assertSame('۱۲۳', $n->toPersian('123'));
        $t->assertSame('123', $n->toEnglish('۱۲۳'));
        $t->assertSame('123', $n->toEnglish('١٢٣'), 'Arabic-Indic ٠-٩ باید نرمال شود');
    });

    $t->run('PersianNumber spell() املای فارسی عدد', function () use ($t, $mk): void {
        $n = $mk();
        $t->assertSame('صفر', $n->spell(0));
        $t->assertSame('یکصد و بیست و سه', $n->spell(123));
        $t->assertSame('یک میلیون', $n->spell(1000000));
        $t->assertSame('منفی پنج', $n->spell(-5));
    });

    $t->run('PersianNumber currency/format با ارقام فارسی + یکا', function () use ($t, $mk): void {
        $n = $mk();
        $cur = $n->currency(1234567);
        $t->assertTrue(str_contains($cur, 'تومان'));
        $t->assertTrue(str_contains($cur, '۱٬۲۳۴٬۵۶۷'));
        $rial = $n->currency(1000, '', true);
        $t->assertTrue(str_contains($rial, 'ریال'));
        $t->assertSame('۱٬۰۰۰', $n->format(1000));
    });

    $t->run('PersianNumber factory create(StringEngine) نمونهٔ کارا', function () use ($t): void {
        $e = PersianNumberEngineFactory::create(new StringEngine());
        $t->assertTrue($e instanceof PersianNumberEngine);
    });
};
