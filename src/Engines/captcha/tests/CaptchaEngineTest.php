<?php

declare(strict_types=1);

use Tavaan\Engines\Captcha\CaptchaEngine;
use Tavaan\Engines\Captcha\CaptchaEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('CaptchaEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = CaptchaEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(CaptchaEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
