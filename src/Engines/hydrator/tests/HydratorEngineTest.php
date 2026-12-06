<?php

declare(strict_types=1);

use Tavaan\Engines\Hydrator\HydratorEngine;
use Tavaan\Engines\Hydrator\HydratorEngineFactory;
use Tavaan\Exception\Infrastructure\Hydration;
use Tavaan\Orm\EntityMetadata;
use Tavaan\Tests\TestRunner;

class HydratorTypedEntity
{
    public int $count = 0;
    public string $name = '';
}

class HydratorReadonlyEntity
{
    public readonly int $id;
    public string $name = '';
}

class HydratorPrivateEntity
{
    private string $passwordHash = 'SECRET';
    public string $name = '';
}

class HydratorSelfEntity
{
    public int $id = 0;
    public ?HydratorSelfEntity $child = null;
}

return static function (TestRunner $t): void {
    $t->run('HydratorEngine مانیفست + کارخانه واقعی', function () use ($t): void {
        $e = HydratorEngineFactory::create();
        $t->assertInstanceOf(HydratorEngine::class, $e);
        $t->assertSame('engine.hydrator', $e->manifest()->id);
        $t->assertSame([], $e->manifest()->dependsOn);
    });

    $t->run('Hydrator اجبار نوع: "42" → int 42', function () use ($t): void {
        $h = new HydratorEngine();
        $meta = new EntityMetadata('t', HydratorTypedEntity::class, ['count', 'name']);
        $obj = $h->hydrate(['count' => '42', 'name' => 123], $meta);
        $t->assertSame(42, $obj->count);
        $t->assertSame('123', $obj->name);
    });

    $t->run('Hydrator پراپرتی readonly را با خطای صریح رد می‌کند', function () use ($t): void {
        $h = new HydratorEngine();
        $meta = new EntityMetadata('t', HydratorReadonlyEntity::class, ['id', 'name']);
        $t->expectException(Hydration::class, static fn (): mixed => $h->hydrate(['id' => 1, 'name' => 'x'], $meta), 'readonly نباید هیدراته شود');
    });

    $t->run('Hydrator extract خصوصی‌ها را نشت نمی‌دهد (بدون و با متادیتا)', function () use ($t): void {
        $h = new HydratorEngine();
        $entity = new HydratorPrivateEntity();
        $entity->name = 'نگار';
        $withoutMeta = $h->extract($entity);
        $t->assertFalse(array_key_exists('passwordHash', $withoutMeta), 'extract بدون متادیتا نباید خصوصی را نشت دهد');
        $withMeta = $h->extract($entity, new EntityMetadata('t', HydratorPrivateEntity::class, ['name']));
        $t->assertSame(['name' => 'نگار'], $withMeta);
    });

    $t->run('Hydrator ستون fillable بدون پراپرتی را رد می‌کند', function () use ($t): void {
        $h = new HydratorEngine();
        $meta = new EntityMetadata('t', HydratorTypedEntity::class, ['ghost']);
        $t->expectException(Hydration::class, static fn (): mixed => $h->hydrate(['ghost' => 'x'], $meta), 'ستون fillable بدون پراپرتی باید رد شود');
    });

    $t->run('Hydrator حد عمق تو‌در‌تو ( circular depth limit )', function () use ($t): void {
        $h = new HydratorEngine();
        $meta = new EntityMetadata('t', HydratorSelfEntity::class, ['id', 'child']);
        $row = ['id' => 1, 'child' => null];
        $cursor = &$row;
        for ($i = 2; $i <= 8; $i++) {
            $cursor['child'] = ['id' => $i, 'child' => null];
            $cursor = &$cursor['child'];
        }
        $resolver = static fn (string $class): ?EntityMetadata => $class === HydratorSelfEntity::class ? $meta : null;
        $t->expectException(Hydration::class, static fn (): mixed => $h->hydrate($row, $meta, null, $resolver), 'هیدراتاسیون بازگشتی باید پس از حد عمق رد شود');
    });
};
