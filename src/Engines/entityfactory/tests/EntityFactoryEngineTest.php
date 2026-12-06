<?php

declare(strict_types=1);

use Tavaan\Engines\EntityFactory\EntityFactoryEngine;
use Tavaan\Engines\EntityFactory\EntityFactoryEngineFactory;
use Tavaan\Engines\Hydrator\HydratorEngine;
use Tavaan\Exception\Infrastructure\Hydration;
use Tavaan\Orm\EntityMetadata;
use Tavaan\Tests\TestRunner;

class EfUser
{
    public ?int $id = null;
    public string $name = '';
    public string $email = '';
    public string $role = 'guest';
}

class EfWithCtor
{
    public string $name = '';

    public function __construct(int $mandatory)
    {
    }
}

return static function (TestRunner $t): void {
    $t->run('EntityFactoryEngine مانیفست + کارخانه واقعی', function () use ($t): void {
        $e = EntityFactoryEngineFactory::create();
        $t->assertInstanceOf(EntityFactoryEngine::class, $e);
        $t->assertSame('engine.entity-factory', $e->manifest()->id);
        $t->assertSame(['engine.hydrator'], $e->manifest()->dependsOn);
    });

    $t->run('EntityFactory mass-assignment: کلید خارج از fillable رد می‌شود', function () use ($t): void {
        $h = new HydratorEngine();
        $h->register();
        $h->boot();
        $factory = new EntityFactoryEngine($h);
        $meta = new EntityMetadata('users', EfUser::class, ['name', 'email']);
        $t->expectException(Hydration::class, static fn (): mixed => $factory->create($meta, ['name' => 'x', 'role' => 'admin']), 'role خارج از fillable باید رد شود');
        // happy path: فقط fillable
        $entity = $factory->create($meta, ['name' => 'نگار'], ['email' => 'd@x.local']);
        $t->assertSame('نگار', $entity->name);
        $t->assertSame('d@x.local', $entity->email);
        $t->assertSame('guest', $entity->role, 'role نباید تنظیم شود (پیش‌فرض باقی بماند)');
    });

    $t->run('EntityFactory موجودیت با سازندهٔ اجباری را بدون Error خام می‌سازد', function () use ($t): void {
        $h = new HydratorEngine();
        $h->register();
        $h->boot();
        $factory = new EntityFactoryEngine($h);
        $meta = new EntityMetadata('t', EfWithCtor::class, ['name']);
        $entity = $factory->create($meta, ['name' => 'ساخته‌شده']);
        $t->assertInstanceOf(EfWithCtor::class, $entity);
        $t->assertSame('ساخته‌شده', $entity->name);
    });
};
