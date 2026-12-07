<?php

declare(strict_types=1);

use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Timestampable\TimestampableEngine;
use Tavaan\Engines\Timestampable\TimestampableEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('TimestampableEngine مانیفست + dependsOn اصلاح‌شده', function () use ($t): void {
        $e = TimestampableEngineFactory::create();
        $t->assertSame('engine.timestampable', $e->manifest()->id);
        $t->assertSame(['engine.clock'], $e->manifest()->dependsOn);
    });

    $t->run('Clock freeze: stampCreating → created_at + updated_at = لحظهٔ قفل‌شده UTC', function () use ($t): void {
        $clock = new ClockEngine();
        $clock->register();
        $clock->boot();
        $clock->freezeAt(new \DateTimeImmutable('2026-07-04T12:00:00', new \DateTimeZone('Asia/Tehran')));
        $engine = new TimestampableEngine($clock);
        $row = $engine->stampCreating(['name' => 'x']);
        $t->assertSame('2026-07-04T08:30:00+00:00', $row['created_at'], 'UTC از Asia/Tehran (UTC+3:30) باید ۳:۳۰ عقب باشد');
        $t->assertSame($row['created_at'], $row['updated_at']);
        $clock->unfreeze();
    });

    $t->run('stampCreating created_at موجود را حفظ می‌کند', function () use ($t): void {
        $clock = new ClockEngine();
        $clock->register();
        $clock->boot();
        $clock->freezeAt(new \DateTimeImmutable('2026-07-04T12:00:00', new \DateTimeZone('UTC')));
        $engine = new TimestampableEngine($clock);
        $row = $engine->stampCreating(['name' => 'x', 'created_at' => '2020-01-01T00:00:00+00:00']);
        $t->assertSame('2020-01-01T00:00:00+00:00', $row['created_at'], 'created_at موجود نباید بازنویسی شود');
        $t->assertSame('2026-07-04T12:00:00+00:00', $row['updated_at']);
    });

    $t->run('stampUpdating purity: ورودی دست‌نخورده، ردیف جدید با updated_at', function () use ($t): void {
        $clock = new ClockEngine();
        $clock->register();
        $clock->boot();
        $clock->freezeAt(new \DateTimeImmutable('2026-07-04T12:00:00', new \DateTimeZone('UTC')));
        $engine = new TimestampableEngine($clock);
        $input = ['id' => 1, 'name' => 'old'];
        $out = $engine->stampUpdating($input);
        $t->assertFalse(array_key_exists('updated_at', $input), 'ورودی نباید دست‌خورده باشد (pure)');
        $t->assertSame('2026-07-04T12:00:00+00:00', $out['updated_at']);
        $t->assertSame(1, $out['id']);
        $t->assertSame('old', $out['name']);
    });

    $t->run('UTC enforcement: مهر زمانی همواره با +00:00 حتی با Asia/Tehran پیش‌فرض', function () use ($t): void {
        $clock = new ClockEngine(); // پیش‌فرض Asia/Tehran
        $clock->register();
        $clock->boot();
        $engine = new TimestampableEngine($clock);
        $row = $engine->stampCreating(['n' => 1]);
        $t->assertTrue(str_ends_with($row['updated_at'], '+00:00'), 'updated_at باید UTC باشد (+00:00)');
        $t->assertTrue(str_ends_with($row['created_at'], '+00:00'), 'created_at باید UTC باشد (+00:00)');
    });

    $t->run('unfreeze → live time: مهر زمانی متفاوت از لحظهٔ قفل‌شده', function () use ($t): void {
        $clock = new ClockEngine();
        $clock->register();
        $clock->boot();
        $clock->freezeAt(new \DateTimeImmutable('2020-01-01T00:00:00', new \DateTimeZone('UTC')));
        $engine = new TimestampableEngine($clock);
        $frozen = $engine->stampCreating(['n' => 1]);
        $clock->unfreeze();
        $live = $engine->stampCreating(['n' => 2]);
        $t->assertFalse($frozen['created_at'] === $live['created_at'], 'پس از unfreeze باید زمان زنده و متفاوت باشد');
    });
};
