<?php

declare(strict_types=1);

use Tavaan\Engines\Config;
use Tavaan\Engines\Deployment\CommandAllowlist;
use Tavaan\Engines\Deployment\Deployer;
use Tavaan\Engines\Deployment\DeploymentEngine;
use Tavaan\Engines\Deployment\DeploymentEngineFactory;
use Tavaan\Engines\Deployment\Environment;
use Tavaan\Engines\Deployment\Exceptions\DeploymentEngineException;
use Tavaan\Engines\Deployment\Release;
use Tavaan\Engines\Deployment\ReleaseResult;
use Tavaan\Engines\Process\ProcessEngine;
use Tavaan\Engines\Rbac\RbacEngine;
use Tavaan\Engines\Secret\SecretEngine;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های امنیتی موتور Deployment Path B (موتور ۱۲۴، گروه ۹).
 *
 * پوشش: تزریق شل (version با متاکاراکترها → آرایه-arg، بدون گسترش، verbatim در
 * هدف سیم‌لینک)؛ فهرست مجاز (rm → رد)؛ جابجایی اتمیک (deploy→v2، rollback→v1)؛
 * کلید استقرار از SecretEngine (هرگز در ReleaseResult/استثنا)؛ ترقی محیط
 * (dev→staging OK، prod→dev رد)؛ auth (بدون مجوز → استثنا)؛ enabled (غیرفعال →
 * استثنا)؛ رداکت پیام استثنا؛ کارخانه.
 */

return static function (TestRunner $t): void {
    $mkRoot = static function (): string {
        return sys_get_temp_dir() . '/tavaan-deploy-' . bin2hex(random_bytes(3));
    };

    $mkConfig = static function (string $root, bool $enabled = true, string $env = 'dev') use ($mkRoot): Config {
        $c = new Config();
        $c->set('deployment.enabled', $enabled);
        $c->set('deployment.env', $env);
        $c->set('deployment.root', $root);

        return $c;
    };

    // کارخانه با Process+Secret+Config.
    $t->run('Deployment factory با Process+Secret+Config سازنده می‌سازد', function () use ($t, $mkRoot, $mkConfig): void {
        $root = $mkRoot();
        $e = DeploymentEngineFactory::create(new ProcessEngine(), new SecretEngine(), $mkConfig($root));
        $t->assertInstanceOf(DeploymentEngine::class, $e);
        $t->assertSame('engine.deployment', $e->manifest()->id);
        $t->assertSame(['engine.process', 'engine.secret', 'engine.config'], $e->manifest()->dependsOn);
    });

    // تزریق شل: version با متاکاراکترها → آرایه-arg، verbatim در هدف سیم‌لینک.
    $t->run('Deployment CRITICAL shell injection: version "; rm -rf / → آرایه-arg، verbatim، canary دست‌نخورده', function () use ($t, $mkRoot, $mkConfig): void {
        $root = $mkRoot();
        @mkdir($root, 0755, true);
        file_put_contents($root . '/canary', 'alive');
        $version = '"; rm -rf /';
        $spyPath = $root . '/spy';
        // plan: ln -sfn <version> <spy> — version به‌عنوان هدف سیم‌لینک (رشته، بدون مسیر).
        $release = new Release($version, Environment::Dev, 'sha', plan: [['ln', '-sfn', $version, $spyPath]]);
        $dep = new DeploymentEngine(new ProcessEngine(), new SecretEngine(), $mkConfig($root));
        $result = $dep->deploy($release, new Deployer('dev-user'));
        $t->assertTrue($result->success, 'deploy باید موفق شود (آرایه-command بدون shell)');
        // هدف سیم‌لینک verbatim version است (بدون گسترش شل).
        $t->assertSame($version, readlink($spyPath), 'version باید verbatim در هدف سیم‌لینک باشد');
        // canary دست‌نخورده — rm -rf / اجرا نشده.
        $t->assertTrue(file_exists($root . '/canary'), 'canary باید دست‌نخورده باشد (rm -rf / اجرا نشده)');
    });

    // فهرست مجاز: rm → رد.
    $t->run('Deployment allowlist: rm → رد (ReleaseResult.failed)', function () use ($t, $mkRoot, $mkConfig): void {
        $root = $mkRoot();
        $release = new Release('v1', Environment::Dev, 'sha', plan: [['rm', '-rf', 'x']]);
        $dep = new DeploymentEngine(new ProcessEngine(), new SecretEngine(), $mkConfig($root));
        $result = $dep->deploy($release, new Deployer('dev-user'));
        $t->assertTrue($result->failed());
        $t->assertSame(DeploymentEngineException::class, $result->exceptionClass);
    });

    // جابجایی اتمیک: deploy→v2، rollback→v1.
    $t->run('Deployment atomic swap: deploy v2 → current→v2، rollback v1 → current→v1', function () use ($t, $mkRoot, $mkConfig): void {
        $root = $mkRoot();
        $dep = new DeploymentEngine(new ProcessEngine(), new SecretEngine(), $mkConfig($root));
        $r2 = new Release('v2', Environment::Dev, 'sha2');
        $res2 = $dep->deploy($r2, new Deployer('dev-user'));
        $t->assertTrue($res2->success);
        $current = $root . '/current';
        $t->assertTrue(is_link($current), 'current باید سیم‌لینک باشد');
        $t->assertSame($root . '/releases/v2', readlink($current), 'current → releases/v2');
        // rollback به v1.
        $r1 = new Release('v1', Environment::Dev, 'sha1');
        $res1 = $dep->rollback($r1, new Deployer('dev-user'));
        $t->assertTrue($res1->success);
        $t->assertSame($root . '/releases/v1', readlink($current), 'current → releases/v1 پس از rollback');
    });

    // کلید استقرار از SecretEngine — هرگز در ReleaseResult/استثنا.
    $t->run('Deployment key handling: کلید از SecretEngine، هرگز در ReleaseResult', function () use ($t, $mkRoot, $mkConfig): void {
        $root = $mkRoot();
        $secret = new SecretEngine();
        $secret->set('deployment.ssh_key', 'SUPER-SECRET-KEY-123');
        $dep = new DeploymentEngine(new ProcessEngine(), $secret, $mkConfig($root));
        $result = $dep->deploy(new Release('v1', Environment::Dev, 'sha'), new Deployer('dev-user'));
        $serialized = serialize($result);
        $t->assertFalse(str_contains($serialized, 'SUPER-SECRET-KEY-123'), 'کلید استقرار نباید در ReleaseResult نشت کند');
    });

    // ترقی محیط: dev→staging OK، prod→dev رد.
    $t->run('Deployment env promotion: dev→staging OK، prod→dev رد', function () use ($t, $mkRoot, $mkConfig): void {
        $root = $mkRoot();
        $rbac = new RbacEngine();
        $rbac->defineRole('deployer', ['deploy']);
        $rbac->assign('ops', 'deployer');
        // dev → staging: مجاز.
        $depDev = new DeploymentEngine(new ProcessEngine(), new SecretEngine(), $mkConfig($root, true, 'dev'), $rbac);
        $res = $depDev->deploy(new Release('v1', Environment::Staging, 'sha'), new Deployer('ops'));
        $t->assertTrue($res->success, 'dev→staging باید مجاز باشد');
        // prod → dev: رد.
        $depProd = new DeploymentEngine(new ProcessEngine(), new SecretEngine(), $mkConfig($root, true, 'prod'), $rbac);
        $t->expectException(DeploymentEngineException::class, static function () use ($depProd): void {
            $depProd->deploy(new Release('v1', Environment::Dev, 'sha'), new Deployer('ops'));
        }, 'prod→dev باید رد شود');
    });

    // auth: deployer بدون مجوز → استثنا.
    $t->run('Deployment auth: deployer بدون مجوز → استثنا', function () use ($t, $mkRoot, $mkConfig): void {
        $root = $mkRoot();
        $rbac = new RbacEngine();
        $rbac->defineRole('deployer', ['deploy']);
        // 'guest' هیچ نقشی ندارد.
        $dep = new DeploymentEngine(new ProcessEngine(), new SecretEngine(), $mkConfig($root, true, 'dev'), $rbac);
        $t->expectException(DeploymentEngineException::class, static function () use ($dep): void {
            $dep->deploy(new Release('v1', Environment::Dev, 'sha'), new Deployer('guest'));
        });
    });

    // enabled flag: غیرفعال → استثنا.
    $t->run('Deployment enabled flag: غیرفعال → استثنا', function () use ($t, $mkRoot, $mkConfig): void {
        $root = $mkRoot();
        $dep = new DeploymentEngine(new ProcessEngine(), new SecretEngine(), $mkConfig($root, false));
        $t->expectException(DeploymentEngineException::class, static function () use ($dep): void {
            $dep->deploy(new Release('v1', Environment::Dev, 'sha'), new Deployer('dev-user'));
        });
    });

    // رداکت پیام استثنا: پیام «password=secret» در ReleaseResult نشت نمی‌کند.
    $t->run('Deployment redaction: پیام استثنا «password=secret» در ReleaseResult نیست', function () use ($t, $mkRoot, $mkConfig): void {
        $root = $mkRoot();
        $dep = new DeploymentEngine(new ProcessEngine(), new SecretEngine(), $mkConfig($root));
        $dep->step('pre', static function (): void {
            throw new \RuntimeException('password=secret', 42);
        });
        $result = $dep->deploy(new Release('v1', Environment::Dev, 'sha'), new Deployer('dev-user'));
        $t->assertTrue($result->failed());
        $t->assertSame(\RuntimeException::class, $result->exceptionClass);
        $t->assertSame(42, $result->exceptionCode);
        $serialized = serialize($result);
        $t->assertFalse(str_contains($serialized, 'password=secret'), 'پیام استثنا نباید در ReleaseResult نشت کند');
    });

    // rollback safety: deploy موفق → rollback → سالم.
    $t->run('Deployment rollback safety: deploy v2 موفق → rollback v1 → سالم', function () use ($t, $mkRoot, $mkConfig): void {
        $root = $mkRoot();
        $dep = new DeploymentEngine(new ProcessEngine(), new SecretEngine(), $mkConfig($root));
        $dep->deploy(new Release('v1', Environment::Dev, 'sha1'), new Deployer('dev-user'));
        $dep->deploy(new Release('v2', Environment::Dev, 'sha2'), new Deployer('dev-user'));
        $rollback = $dep->rollback(new Release('v1', Environment::Dev, 'sha1'), new Deployer('dev-user'));
        $t->assertTrue($rollback->success);
        $t->assertSame($root . '/releases/v1', readlink($root . '/current'));
    });

    // gate-runner backward-compat.
    $t->run('Deployment gate-runner backward-compat: step/runGate/stepCount', function () use ($t): void {
        $dep = new DeploymentEngine();
        $dep->step('tests', static function (): void {});
        $dep->step('broken', static function (): void { throw new \RuntimeException('fail'); });
        $t->assertSame(2, $dep->stepCount());
        $failed = $dep->runGate();
        $t->assertSame(1, count($failed));
    });

    // CommandAllowlist: rm رد، ln -sfn مجاز.
    $t->run('Deployment CommandAllowlist: rm رد، ln -sfn مجاز، ln -sf رد', function () use ($t): void {
        $al = CommandAllowlist::defaults();
        $t->assertFalse($al->isAllowed(['rm', '-rf', 'x']));
        $t->assertTrue($al->isAllowed(['ln', '-sfn', 'a', 'b']));
        $t->assertFalse($al->isAllowed(['ln', '-sf', 'a', 'b']), 'ln تنها با -sfn مجاز است');
        $t->assertTrue($al->isAllowed(['git', 'checkout', 'sha']));
    });
};
