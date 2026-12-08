<?php

declare(strict_types=1);

namespace Tavaan\Engines\Deployment;

/**
 * استقراردهنده — شیء مقدار تغییرناپذیر (موتور ۱۲۴).
 *
 * هویت استقراردهنده (رشته‌ای، decoupled از Auth) + نقش‌ها برای بررسی RBAC.
 * کلید استقرار هرگز در این VO ذخیره نمی‌شود (از SecretEngine خوانده می‌شود).
 *
 * @param list<string> $roles
 */
final readonly class Deployer
{
    public function __construct(
        public string $identity,
        public array $roles = [],
    ) {}
}
