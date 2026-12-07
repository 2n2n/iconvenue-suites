<?php

declare(strict_types=1);

namespace App\Listeners\ActivityLog;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes staff and admin sign-ins, sign-outs and failed sign-ins to the Activity Log (log name `auth`).
 * Laravel discovers each `handle*` method from its event type.
 *
 * @see docs/decisions/2026-12-07-activity-log.md
 */
final class LogAuthenticationActivity
{
    /**
     * Records a successful sign-in, caused by the user who signed in.
     *
     * @see docs/decisions/2026-12-07-activity-log.md
     */
    public function handleLogin(Login $event): void
    {
        $this->log($event->user, 'login', 'signed in');
    }

    /**
     * Records a sign-out. A logout without a user (expired session) is skipped.
     *
     * @see docs/decisions/2026-12-07-activity-log.md
     */
    public function handleLogout(Logout $event): void
    {
        if ($event->user !== null) {
            $this->log($event->user, 'logout', 'signed out');
        }
    }

    /**
     * Records a failed sign-in with the email that was tried.
     *
     * - No causer: nobody is signed in.
     * - The password is never stored.
     *
     * @see docs/decisions/2026-12-07-activity-log.md
     */
    public function handleFailed(Failed $event): void
    {
        activity('auth')
            ->event('login_failed')
            ->withProperties(['email' => (string) ($event->credentials['email'] ?? '')])
            ->log('failed to sign in');
    }

    private function log(mixed $user, string $event, string $description): void
    {
        $logger = activity('auth')->event($event);

        if ($user instanceof Model) {
            $logger->causedBy($user)->performedOn($user);
        }

        $logger->log($description);
    }
}
