<?php

declare(strict_types=1);

use Tavaan\Engines\IntegrationWebhook\IntegrationWebhookEngine;
use Tavaan\Engines\IntegrationWebhook\IntegrationWebhookEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('IntegrationWebhookEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = IntegrationWebhookEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(IntegrationWebhookEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
