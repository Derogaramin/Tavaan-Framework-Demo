<?php

declare(strict_types=1);

use Tavaan\Domain\DomainEventSinkInterface;
use Tavaan\Domain\EventStoreSink;
use Tavaan\Domain\PayloadRedactorInterface;
use Tavaan\Domain\SensitiveFieldRedactor;
use Tavaan\Engines\DomainEvent\DomainEventEngine;
use Tavaan\Engines\DomainEvent\DomainEventEngineFactory;
use Tavaan\Engines\EventStore\EventStoreEngine;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('DomainEventEngine مانیفست + dependsOn []', function () use ($t): void {
        $e = DomainEventEngineFactory::create();
        $t->assertSame('engine.domain-event', $e->manifest()->id);
        $t->assertSame([], $e->manifest()->dependsOn);
    });

    $t->run('CRITICAL: payload redaction + sink forwarding — hash → [redacted]، در EventStore ذخیره می‌شود', function () use ($t): void {
        $eventStore = new EventStoreEngine();
        $eventStore->register();
        $eventStore->boot();
        $sink = new EventStoreSink($eventStore);
        $engine = new DomainEventEngine($sink, new SensitiveFieldRedactor());

        $event = $engine->record('UserPasswordChanged', ['userId' => 1, 'hash' => '$2y$secretHash'], 'user-1', 1);

        // payload رداکت‌شده در رخداد محلی
        $t->assertSame('[redacted]', $event['payload']['hash'], 'hash باید رداکت شده باشد');
        $t->assertSame(1, $event['payload']['userId'], 'userId نباید رداکت شود');

        // همان رخداد رداکت‌شده در EventStore ذخیره شده
        $stored = $eventStore->all();
        $t->assertSame(1, count($stored));
        $t->assertSame('[redacted]', $stored[0]['payload']['hash'], 'hash در EventStore باید رداکت باشد');
        $t->assertSame('UserPasswordChanged', $stored[0]['type']);
    });

    $t->run('SensitiveFieldRedactor: password/token/secret/api_key/pin/hash → [redacted]، بقیه دست‌نخورده', function () use ($t): void {
        $r = new SensitiveFieldRedactor();
        $out = $r->redact('X', [
            'password' => 'p', 'token' => 't', 'secret' => 's', 'api_key' => 'k', 'pin' => '1234', 'hash' => 'h',
            'name' => 'n', 'email' => 'e', 'userId' => 7,
        ]);
        $t->assertSame('[redacted]', $out['password']);
        $t->assertSame('[redacted]', $out['token']);
        $t->assertSame('[redacted]', $out['secret']);
        $t->assertSame('[redacted]', $out['api_key']);
        $t->assertSame('[redacted]', $out['pin']);
        $t->assertSame('[redacted]', $out['hash']);
        $t->assertSame('n', $out['name']);
        $t->assertSame('e', $out['email']);
        $t->assertSame(7, $out['userId']);
    });

    $t->run('schema هم‌راستا با EventStore: کلیدهای id/seq/type/payload/aggregateId/version/schemaVersion/recordedAt (نه at)', function () use ($t): void {
        $eventStore = new EventStoreEngine();
        $eventStore->register();
        $eventStore->boot();
        $sink = new EventStoreSink($eventStore);
        $engine = new DomainEventEngine($sink, new SensitiveFieldRedactor());

        $event = $engine->record('UserCreated', ['name' => 'x']);
        $expected = ['id', 'seq', 'type', 'payload', 'aggregateId', 'version', 'schemaVersion', 'recordedAt'];
        sort($expected);
        $actual = array_keys($event);
        sort($actual);
        $t->assertSame($expected, $actual, 'کلیدهای رخداد باید با شمای EventStore هم‌راستا باشند');
        $t->assertFalse(array_key_exists('at', $event), 'کلید legacy at نباید وجود داشته باشد');
        $storeKeys = array_keys($eventStore->all()[0]);
        sort($storeKeys);
        $t->assertSame($expected, $storeKeys, 'کلیدهای EventStore باید همان باشد');
    });

    $t->run('schemaVersion + aggregateId + version', function () use ($t): void {
        $eventStore = new EventStoreEngine();
        $eventStore->register();
        $eventStore->boot();
        $sink = new EventStoreSink($eventStore);
        $engine = new DomainEventEngine($sink, new SensitiveFieldRedactor());

        $e2 = $engine->record('OrderShipped', ['orderId' => 9], 'user-42', 2);
        $t->assertSame(2, $e2['schemaVersion'], 'schemaVersion باید ۲ باشد');
        $t->assertSame('user-42', $e2['aggregateId']);
        $stream = $eventStore->stream('user-42');
        $t->assertSame(1, count($stream), 'EventStore->stream باید رخداد را برگرداند');
        $t->assertSame('OrderShipped', $stream[0]['type']);
    });

    $t->run('standalone (null sink + null redactor): record کار می‌کند، seq افزایشی', function () use ($t): void {
        $engine = new DomainEventEngine();
        $a = $engine->record('X', ['n' => 1]);
        $b = $engine->record('Y', ['n' => 2]);
        $t->assertSame(1, $a['seq']);
        $t->assertSame(2, $b['seq']);
        $t->assertSame(['n' => 1], $a['payload'], 'بدون redactor، payload دست‌نخورده');
        $t->assertSame(2, $engine->count());
        $t->assertSame(2, count($engine->all()));
    });

    $t->run('immutability: all() کپی برمی‌گرداند — تغییر خروجی بر داخلی اثر ندارد', function () use ($t): void {
        $engine = new DomainEventEngine(null, new SensitiveFieldRedactor());
        $engine->record('X', ['password' => 'p']);
        $copy = $engine->all();
        $copy[0]['payload']['password'] = 'LEAKED';
        $again = $engine->all();
        $t->assertSame('[redacted]', $again[0]['payload']['password'], 'all() باید کپی برگرداند (تغییرناپذیر)');
    });

    $t->run('since + redactor applied در standalone', function () use ($t): void {
        $engine = new DomainEventEngine(null, new SensitiveFieldRedactor());
        $engine->record('A', ['token' => 't1']);
        $second = $engine->record('B', ['token' => 't2']);
        $since = $engine->since($second['seq'] - 1);
        $t->assertSame(1, count($since));
        $t->assertSame('[redacted]', $since[0]['payload']['token']);
    });

    $t->run('قراردادها: EventStoreSink implements DomainEventSinkInterface، SensitiveFieldRedactor implements PayloadRedactorInterface', function () use ($t): void {
        $eventStore = new EventStoreEngine();
        $sink = new EventStoreSink($eventStore);
        $t->assertInstanceOf(DomainEventSinkInterface::class, $sink);
        $t->assertInstanceOf(PayloadRedactorInterface::class, new SensitiveFieldRedactor());
    });

    $t->run('M-2: SensitiveFieldRedactor nested recursion — password تودرتو رداکت می‌شود، non-sensitive نگه‌داری می‌شود', function () use ($t): void {
        $r = new SensitiveFieldRedactor();
        $out = $r->redact('UserCreated', [
            'profile' => ['password' => 'p', 'name' => 'x'],
            'token' => 't',
        ]);
        // کلید حساس تودرتو رداکت شده
        $t->assertSame('[redacted]', $out['profile']['password'], 'password تودرتو باید رداکت شود (nested leak بسته)');
        // کلید غیرحساس تودرتو دست‌نخورده
        $t->assertSame('x', $out['profile']['name'], 'name تودرتو نباید رداکت شود');
        // کلید حساس سطح بالا رداکت شده
        $t->assertSame('[redacted]', $out['token'], 'token سطح بالا باید رداکت شود');
    });

    $t->run('M-2 sink forwarding: redaction nested در EventStore ذخیره می‌شود (نشست payload تودرتو بسته)', function () use ($t): void {
        $eventStore = new EventStoreEngine();
        $eventStore->register();
        $eventStore->boot();
        $sink = new EventStoreSink($eventStore);
        $engine = new DomainEventEngine($sink, new SensitiveFieldRedactor());

        $event = $engine->record('UserCreated', ['profile' => ['password' => 'p', 'name' => 'x'], 'token' => 't']);

        // رخداد محلی: nested redaction حفظ شده
        $t->assertSame('[redacted]', $event['payload']['profile']['password'], 'hash تودرتو در رخداد محلی رداکت باشد');
        $t->assertSame('x', $event['payload']['profile']['name'], 'name تودرتو در رخداد محلی نگه‌داری شود');
        $t->assertSame('[redacted]', $event['payload']['token'], 'token سطح بالا در رخداد محلی رداکت باشد');

        // سینک forwarding: همان رداکت تودرتو در EventStore ذخیره شده
        $stored = $eventStore->all();
        $t->assertSame(1, count($stored));
        $t->assertSame('[redacted]', $stored[0]['payload']['profile']['password'], 'password تودرتو در EventStore باید رداکت باشد');
        $t->assertSame('x', $stored[0]['payload']['profile']['name'], 'name تودرتو در EventStore باید نگه‌داری شود');
        $t->assertSame('[redacted]', $stored[0]['payload']['token'], 'token سطح بالا در EventStore باید رداکت باشد');
    });
};
