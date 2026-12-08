<?php

declare(strict_types=1);

namespace Tavaan\Engines\Deployment;

/**
 * فهرست مجاز فرمان‌ها — شیء مقدار تغییرناپذیر (موتور ۱۲۴).
 *
 * هر فرمان آرایه‌ای است: bin (command[0]) باید در فهرست مجاز باشد؛ برای binهای
 * حساس (ln/php/systemctl/composer) اولین آرگومان نیز محدود است. هر فرمان خارج
 * فهرست → DeploymentEngineException (شل‌تزریق بسته).
 *
 * @param array<string, list<string>> $allowed bin => آرگومان‌های مجاز نخستین (خالی = هر آرگومانی)
 */
final readonly class CommandAllowlist
{
    public static function defaults(): self
    {
        return new self([
            'git' => [], // هر آرگومان (git checkout/pull/fetch)
            'rsync' => [], // هر آرگومان
            'ln' => ['-sfn'], // تنها -sfn (جابجایی سیم‌لینک اتمیک)
            'php' => ['artisan'], // تنها artisan (migrate/cache:clear)
            'systemctl' => ['reload'], // تنها reload (php-fpm/nginx)
            'composer' => ['install'], // تنها install --no-dev
        ]);
    }

    /** @param array<string, list<string>> $allowed */
    public function __construct(
        public array $allowed,
    ) {}

    /** @param list<string> $command آیا فرمان مجاز است؟ */
    public function isAllowed(array $command): bool
    {
        if (!isset($command[0]) || !is_string($command[0]) || $command[0] === '') {
            return false;
        }
        $bin = basename($command[0]);
        if (!isset($this->allowed[$bin])) {
            return false;
        }
        $constraints = $this->allowed[$bin];
        if ($constraints === []) {
            return true; // هر آرگومانی مجاز
        }
        $firstArg = $command[1] ?? null;

        return is_string($firstArg) && in_array($firstArg, $constraints, true);
    }
}
