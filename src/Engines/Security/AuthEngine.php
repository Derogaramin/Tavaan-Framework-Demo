<?php

declare(strict_types=1);

namespace Tavaan\Engines\Security;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۲۴ — Auth: احراز هویت (phase 330، security).
 *
 * attempt با رمز عبور درهم‌شده و قفل حساب؛ login/logout/check روی جلسه.
 * وابستگی: engine.password، engine.session.
 */
final class AuthEngine extends AbstractEngine
{
    /** @var array<string, array{hash:string, locked:bool}> */
    private array $credentials = [];

    public const SESSION_KEY = '_auth_user';

    public function __construct(
        private readonly \Tavaan\Engines\Security\PasswordEngine $password,
        private readonly \Tavaan\Engines\Security\SessionEngine $session,
    ) {}

    /** ثبت اعتبارنامه (رمز درهم‌شده می‌شود). */
    public function addCredential(string $username, string $plain): void
    {
        $this->credentials[$username] = ['hash' => $this->password->hash($plain), 'locked' => false];
    }

    public function lock(string $username): void
    {
        if (isset($this->credentials[$username])) {
            $this->credentials[$username]['locked'] = true;
        }
    }

    public function unlock(string $username): void
    {
        if (isset($this->credentials[$username])) {
            $this->credentials[$username]['locked'] = false;
        }
    }

    /** تلاش ورود؛ موفق = ورود به جلسه، ناموفق = استثنای نوع‌دار. */
    public function attempt(string $username, string $plain): void
    {
        $record = $this->credentials[$username] ?? null;
        if ($record === null || !$this->password->verify($plain, $record['hash'])) {
            \Tavaan\Exception\Access\InvalidCredentials::raise('اعتبارنامه نامعتبر — invalid credentials', ['username' => $username]);
        }
        if ($record['locked']) {
            \Tavaan\Exception\Access\AccountLocked::raise('حساب قفل است — account locked: ' . $username, ['username' => $username]);
        }
        $this->session->set(self::SESSION_KEY, $username);
    }

    public function logout(): void
    {
        $this->session->remove(self::SESSION_KEY);
    }

    public function user(): ?string
    {
        $user = $this->session->get(self::SESSION_KEY);

        return is_string($user) ? $user : null;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.auth', version: '0.1.0', name: 'Auth', persianName: 'احراز هویت', layer: 2, phase: 330, group: 'security', dependsOn: ['engine.password', 'engine.session']);
    }
}
