<?php

declare(strict_types=1);

use Tavaan\Domain\DtoSchema;
use Tavaan\Engines\Dto\DtoEngine;
use Tavaan\Engines\Dto\DtoEngineFactory;
use Tavaan\Exception\Infrastructure\Hydration;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('DtoEngine مانیفست + dependsOn []', function () use ($t): void {
        $e = DtoEngineFactory::create();
        $t->assertSame('engine.dto', $e->manifest()->id);
        $t->assertSame([], $e->manifest()->dependsOn);
    });

    $t->run('CRITICAL: hidden-field exclusion — toArray فیلد password را حذف می‌کند', function () use ($t): void {
        $engine = new DtoEngine();
        $schema = new DtoSchema(['name', 'password'], ['password']);
        $dto = $engine->make(['name' => 'x', 'password' => 'secret'], $schema);
        $t->assertSame(['name' => 'x'], $dto->toArray(), 'toArray نباید password را نشت دهد');
    });

    $t->run('jsonSerialize هم‌راستا با toArray (hidden حذف)', function () use ($t): void {
        $engine = new DtoEngine();
        $dto = $engine->make(['name' => 'x', 'password' => 'h'], new DtoSchema(['name', 'password'], ['password']));
        $t->assertSame('{"name":"x"}', json_encode($dto));
    });

    $t->run('mass-assignment: کلید خارج از fillable → Hydration', function () use ($t): void {
        $engine = new DtoEngine();
        $t->expectException(Hydration::class, static function () use ($engine): void {
            $engine->make(['name' => 'x', 'role' => 'admin'], new DtoSchema(['name']));
        }, 'role خارج از fillable باید رد شود');
    });

    $t->run('hidden ≠ حذف از __get: $dto->password همچنان قابل‌دسترسی (کد مورد اعتماد)', function () use ($t): void {
        $engine = new DtoEngine();
        $dto = $engine->make(['name' => 'x', 'password' => 'h'], new DtoSchema(['name', 'password'], ['password']));
        $t->assertSame('h', $dto->password, '__get باید به hidden دسترسی دهد');
    });

    $t->run('immutability: $dto->name = y → Hydration', function () use ($t): void {
        $engine = new DtoEngine();
        $dto = $engine->make(['name' => 'x'], new DtoSchema(['name']));
        $t->expectException(Hydration::class, static function () use ($dto): void {
            $dto->name = 'y';
        }, 'DTO باید تغییرناپذیر باشد');
    });

    $t->run('isset + __get غایب → Hydration', function () use ($t): void {
        $engine = new DtoEngine();
        $dto = $engine->make(['name' => 'x'], new DtoSchema(['name']));
        $t->assertTrue(isset($dto->name));
        $t->assertFalse(isset($dto->missing));
        $t->expectException(Hydration::class, static function () use ($dto): void {
            $dto->missing;
        }, 'فیلد غایب باید استثنا بدهد');
    });

    $t->run('withHidden escape hatch: دادهٔ کامل شامل hidden', function () use ($t): void {
        $engine = new DtoEngine();
        $dto = $engine->make(['name' => 'x', 'password' => 'h'], new DtoSchema(['name', 'password'], ['password']));
        $t->assertSame(['name' => 'x', 'password' => 'h'], $dto->withHidden());
    });

    $t->run('DtoSchema اعتبارسنجی شناسه — شناسه نامعتبر → DatabaseEngineException', function () use ($t): void {
        $t->expectException(\Tavaan\Engines\Database\Exceptions\DatabaseEngineException::class, static function (): void {
            new DtoSchema(['bad name!']);
        }, 'شناسه نامعتبر باید رد شود');
    });
};
