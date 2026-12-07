<?php

declare(strict_types=1);

use Tavaan\Engines\Rbac\RbacEngine;
use Tavaan\Engines\Rbac\RbacEngineFactory;
use Tavaan\Engines\Rbac\RbacRole;
use Tavaan\Exception\Access\PermissionDenied;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور RBAC (موتور ۲۵، گروه ۶b).
 *
 * پوشش HIGH (cross-group D): ارث‌بری بازگشتی چندسطحی (۳ سطح A→B→C)؛ تشخیص چرخه
 * (A→B→A بدون هنگ terminates و false برمی‌گرداند)؛ deny-precedence (مجوز با `!`
 * برتر از allow والد). وابستگی معکوس auth حذف شد (dependsOn: []).
 */

return static function (TestRunner $t): void {
    // متادیفکت: کارخانه بدون TypeError سازنده می‌سازد (Rbac بی‌وابستگی است).
    $t->run('Rbac factory بدون TypeError سازنده می‌سازد (standalone)', function () use ($t): void {
        $e = RbacEngineFactory::create();
        $t->assertInstanceOf(RbacEngine::class, $e);
        $t->assertTrue($e->manifest()->id !== '');
    });

    // HIGH: ارث‌بری بازگشتی ۳ سطحی A→B→C.
    $t->run('Rbac ارث‌بری بازگشتی ۳ سطحی: A→B→C، C دارای read → roleCan(A, read) true', function () use ($t): void {
        $rbac = new RbacEngine();
        $rbac->defineRole('C', ['read'], []);
        $rbac->defineRole('B', [], ['C']);
        $rbac->defineRole('A', [], ['B']);
        $t->assertTrue($rbac->roleCan('C', 'read'));
        $t->assertTrue($rbac->roleCan('B', 'read'), 'B ارث از C');
        $t->assertTrue($rbac->roleCan('A', 'read'), 'A ارث بازگشتی از B←C');
        $t->assertFalse($rbac->roleCan('A', 'write'), 'write در هیچ سطحی نیست → false');
    });

    // HIGH: تشخیص چرخه A→B→A بدون هنگ → false.
    $t->run('Rbac تشخیص چرخه A→B→A terminates و false برمی‌گرداند (بدون هنگ)', function () use ($t): void {
        $rbac = new RbacEngine();
        $rbac->defineRole('A', [], ['B']);
        $rbac->defineRole('B', [], ['A']); // چرخه
        $start = microtime(true);
        $result = $rbac->roleCan('A', 'read');
        $elapsed = microtime(true) - $start;
        $t->assertFalse($result, 'چرخه باید false برگرداند');
        $t->assertTrue($elapsed < 1.0, 'باید سریع terminate شود (بدون بازگشت بی‌نهایت)');
    });

    // HIGH: deny-precedence — ['read','!write'] + parent ['write'] → write false.
    $t->run('Rbac deny-precedence: !write برتر از allow والد', function () use ($t): void {
        $rbac = new RbacEngine();
        $rbac->defineRole('child', ['read', '!write'], ['parent']);
        $rbac->defineRole('parent', ['write'], []);
        $t->assertTrue($rbac->roleCan('child', 'read'), 'read مجاز است');
        $t->assertFalse($rbac->roleCan('child', 'write'), 'write باید رد شود (!write deny-precedence بر parent برتر است)');
    });

    // can/authorize با کاربر.
    $t->run('Rbac can/authorize: کاربر با نقش ارث‌بری → مجاز؛ بدون نقش → PermissionDenied', function () use ($t): void {
        $rbac = new RbacEngine();
        $rbac->defineRole('admin', ['users.manage'], []);
        $rbac->defineRole('editor', ['posts.edit'], ['admin']);
        $rbac->assign('علی', 'editor');
        $t->assertTrue($rbac->can('علی', 'posts.edit'));
        $t->assertTrue($rbac->can('علی', 'users.manage'), 'ارث از admin');
        $rbac->authorize('علی', 'posts.edit'); // نباید استثنا
        $t->expectException(PermissionDenied::class, static function () use ($rbac): void {
            $rbac->authorize('مریم', 'users.manage');
        }, 'عدم مجوز باید PermissionDenied بدهد');
    });

    // RbacRole VO فرم.
    $t->run('Rbac defineRole با RbacRole VO (allows/denies/inherits جدا)', function () use ($t): void {
        $rbac = new RbacEngine();
        $role = new RbacRole('viewer', allows: ['posts.view'], denies: ['posts.delete'], inherits: []);
        $rbac->defineRole($role);
        $t->assertTrue($rbac->roleCan('viewer', 'posts.view'));
        $t->assertFalse($rbac->roleCan('viewer', 'posts.delete'), 'deny از VO');
        $t->assertFalse($rbac->roleCan('viewer', 'posts.edit'));
    });

    // مانیفست + dependsOn (dep معکوس auth حذف شد).
    $t->run('Rbac مانیفست + dependsOn: [] (dep معکوس auth حذف شد)', function () use ($t): void {
        $e = RbacEngineFactory::create();
        $m = $e->manifest();
        $t->assertSame('engine.rbac', $m->id);
        $t->assertSame('security', $m->group);
        $t->assertSame(340, $m->phase);
        $t->assertSame([], $m->dependsOn, 'Rbac standalone — dep معکوس auth حذف شد');
    });
};
