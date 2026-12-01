<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\NewDeviceLoginNotification;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        RateLimiter::for('login', function ($request) {
            return Limit::perMinute(5)->by(
                strtolower($request->input('email')).'|'.$request->ip()
            );
        });

        Event::listen(function (Login $event) {
            if ($event->user instanceof User) {
                $session = request()->session();
                $user = $event->user;

                if ($user->hasPermission('user.manage')) {
                    DB::transaction(function () use ($user, $session): void {
                        $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
                        $lockedUser->increment('session_version');
                        $lockedUser->refresh();
                        $session->put('auth_session_version', (int) $lockedUser->session_version);
                    });
                    DB::table('sessions')
                        ->where('user_id', $user->id)
                        ->where('id', '!=', $session->getId())
                        ->delete();
                } else {
                    $session->put('auth_session_version', (int) $user->session_version);
                }

                $session->put('auth_session_started_at', now()->timestamp);
                $session->put('auth_session_last_activity_at', now()->timestamp);

                $userAgent = request()->userAgent() ?? '';
                $knownDevice = $userAgent !== '' && AuditLog::query()
                    ->where('user_id', $user->id)
                    ->where('action', 'NEW_DEVICE_LOGIN')
                    ->where('user_agent', $userAgent)
                    ->exists();

                if (! $knownDevice) {
                    app(AuditLogger::class)->record('NEW_DEVICE_LOGIN', $user, $user, null, [
                        'ip_address' => request()->ip(),
                        'user_agent' => $userAgent,
                    ]);
                    $user->notify(new NewDeviceLoginNotification(
                        request()->ip() ?? 'Unknown IP',
                        $userAgent ?: 'Unknown browser or device'
                    ));
                }
            }
        });
    }
}
