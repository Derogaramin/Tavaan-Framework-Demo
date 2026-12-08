<?php

declare(strict_types=1);

namespace Tavaan\Engines\Deployment;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Config;
use Tavaan\Engines\Deployment\Exceptions\DeploymentEngineException;
use Tavaan\Engines\Process\ProcessEngine;
use Tavaan\Engines\Rbac\RbacEngine;
use Tavaan\Engines\Secret\SecretEngine;

/**
 * موتور ۱۲۴ — Deployment & CI/CD: استقرار واقعی Path B (phase 1160، devops).
 *
 * گروه ۹ Path B: استقرار واقعی از طریق ProcessEngine (آرایه-command، بدون shell →
 * مهار تزریق شل). فهرست مجاز فرمان‌ها (CommandAllowlist) — هر فرمان خارج فهرست =
 * DeploymentEngineException. کلید استقرار از SecretEngine (هرگز hardcode/لاگ/
 * استثنا). Rbac برای مجوز. جابجایی سیم‌لینک اتمیک (`ln -sfn releases/<v>
 * current`). rollback به نسخهٔ قبلی بدون حذف نسخهٔ شکست‌خورده (forensics).
 *
 * دروازهٔ CI (gate-runner) حفظ شده: step()/runGate() برای قدم‌های پیش/پس‌استقرار.
 *
 * وابستگی: engine.process، engine.secret، engine.config.
 */
final class DeploymentEngine extends AbstractEngine
{
    private const CURRENT_LINK = 'current';

    /** @var array<string, callable(): void> */
    private array $steps = [];

    private readonly CommandAllowlist $allowlist;

    public function __construct(
        private readonly ?ProcessEngine $process = null,
        private readonly ?SecretEngine $secret = null,
        private readonly ?Config $config = null,
        private readonly ?RbacEngine $rbac = null,
    ) {
        $this->allowlist = $this->buildAllowlist();
    }

    // ==== دروازهٔ CI (gate-runner، backward-compat) ====

    public function step(string $name, callable $check): void
    {
        $this->steps[$name] = $check;
    }

    /** @return list<string> قدم‌های شکست‌خورده (خالی = دروازه سبز) */
    public function runGate(): array
    {
        $failed = [];
        foreach ($this->steps as $name => $check) {
            try {
                $check();
            } catch (\Throwable $e) {
                $failed[] = $name . ': ' . $e->getMessage();
            }
        }

        return $failed;
    }

    public function stepCount(): int
    {
        return count($this->steps);
    }

    // ==== استقرار Path B ====

    public function deploy(Release $release, Deployer $deployer): ReleaseResult
    {
        $this->assertEnabled();
        $this->assertAuthorized($deployer, $release->environment);
        $this->assertPromotion($release->environment);
        $steps = [];
        try {
            $steps[] = 'pre-deploy-gate';
            $this->runGateOrThrow($steps);
            $this->secret?->get('deployment.ssh_key'); // واکشی کلید (هرگز لاگ/استثنا نمی‌شود)
            $this->runPlan($release, $steps);
            $target = $this->swapSymlink($release);
            $steps[] = 'symlink-swap';
            $steps[] = 'post-deploy-gate';
            $this->runGateOrThrow($steps);

            return new ReleaseResult(true, $release, $steps, null, null, date('c'), $target);
        } catch (\Throwable $e) {
            return new ReleaseResult(false, $release, $steps, $e::class, $e->getCode(), date('c'));
        }
    }

    public function rollback(Release $toRelease, Deployer $deployer): ReleaseResult
    {
        $this->assertEnabled();
        $this->assertAuthorized($deployer, $toRelease->environment);
        $steps = ['rollback-start'];
        try {
            $target = $this->swapSymlink($toRelease);
            $steps[] = 'rollback-symlink';

            return new ReleaseResult(true, $toRelease, $steps, null, null, date('c'), $target);
        } catch (\Throwable $e) {
            return new ReleaseResult(false, $toRelease, $steps, $e::class, $e->getCode(), date('c'));
        }
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.deployment',
            version: '0.1.0',
            name: 'Deployment & CI/CD',
            persianName: 'استقرار و CI/CD',
            contract: 'EngineContract',
            layer: 2,
            phase: 1160,
            group: 'devops',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: ['engine.process', 'engine.secret', 'engine.config'],
            swappable: false,
            minImplementations: 1,
        );
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    // ==== کمکی‌های داخلی ====

    private function assertEnabled(): void
    {
        if ($this->process === null) {
            DeploymentEngineException::raise('ProcessEngine الزامی است — ProcessEngine required for deploy', []);
        }
        $enabled = $this->config?->get('deployment.enabled', false) ?? false;
        if (!$enabled) {
            DeploymentEngineException::raise('استقرار غیرفعال است — deployment disabled', []);
        }
    }

    private function assertAuthorized(Deployer $deployer, Environment $env): void
    {
        if ($this->rbac !== null) {
            if (!$this->rbac->can($deployer->identity, 'deploy')) {
                DeploymentEngineException::raise(
                    'مجوز استقرار ندارید — deploy permission denied',
                    ['deployer' => $deployer->identity],
                );
            }
            return;
        }
        // بدون Rbac: تنها در محیط dev مجاز (امنیت: non-dev نیازمند Rbac است).
        if ($env !== Environment::Dev) {
            DeploymentEngineException::raise(
                'استقرار در non-dev نیازمند Rbac است — Rbac required for non-dev deploy',
                ['environment' => $env->value],
            );
        }
    }

    private function assertPromotion(Environment $target): void
    {
        $current = $this->config?->get('deployment.env', 'dev') ?? 'dev';
        $from = Environment::fromString((string) $current);
        if (!$from->canPromoteTo($target)) {
            DeploymentEngineException::raise(
                'ترقی غیرمجاز — illegal promotion: ' . $from->value . ' → ' . $target->value,
                ['from' => $from->value, 'to' => $target->value],
            );
        }
    }

    /** @param list<string> $steps @param list<list<string>> $plan via Release */
    private function runPlan(Release $release, array &$steps): void
    {
        foreach ($release->plan as $i => $command) {
            $this->assertAllowed($command);
            $result = $this->process->run($command);
            $steps[] = 'plan-' . $i;
            if ($result['exit'] !== 0) {
                DeploymentEngineException::raise(
                    'گام استقرار شکست خورد — deploy plan step failed (exit ' . $result['exit'] . ')',
                    ['step' => $i, 'exit' => $result['exit']],
                );
            }
        }
    }

    /** @return string مسیر هدف سیم‌لینک (برای بازرسی) */
    private function swapSymlink(Release $release): string
    {
        $root = (string) ($this->config?->get('deployment.root', sys_get_temp_dir() . '/tavaan-deploy') ?? sys_get_temp_dir() . '/tavaan-deploy');
        $releaseDir = $root . '/' . $release->dirName();
        $this->ensureDir($root);
        $this->ensureDir($releaseDir);
        $currentPath = $root . '/' . self::CURRENT_LINK;
        // آرایه-command: `ln -sfn <releaseDir> <current>` — اتمیک، بدون shell.
        $command = ['ln', '-sfn', $releaseDir, $currentPath];
        $this->assertAllowed($command);
        $result = $this->process->run($command);
        if ($result['exit'] !== 0) {
            DeploymentEngineException::raise(
                'جابجایی سیم‌لینک شکست خورد — symlink swap failed (exit ' . $result['exit'] . ')',
                ['exit' => $result['exit']],
            );
        }

        return $releaseDir;
    }

    /** @param list<string> $command */
    private function assertAllowed(array $command): void
    {
        if (!$this->allowlist->isAllowed($command)) {
            DeploymentEngineException::raise(
                'فرمان خارج فهرست مجاز — command not in allowlist',
                ['bin' => isset($command[0]) ? basename((string) $command[0]) : ''],
            );
        }
    }

    /** @param list<string> $steps اجرای دروازه با پرتاب در صورت شکست. */
    private function runGateOrThrow(array &$steps): void
    {
        foreach ($this->steps as $name => $check) {
            $check();
            $steps[] = 'gate:' . $name;
        }
    }

    private function ensureDir(string $dir): void
    {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }

    private function buildAllowlist(): CommandAllowlist
    {
        $custom = $this->config?->get('deployment.allowed_commands');
        return is_array($custom) && $custom !== [] ? new CommandAllowlist($custom) : CommandAllowlist::defaults();
    }
}
