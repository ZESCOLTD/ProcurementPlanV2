<?php

namespace App\Providers;

use App\Support\Access;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;
use Throwable;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        // A configured Super Admin (config/access.php) gets the role in the database as soon as they sign in
        // (their user row is only created at first login), so they stay Super Admin whoever else is made one.
        Event::listen(Login::class, function (Login $event) {
            try {
                $user = $event->user;

                if (Access::ready() && Access::isBootstrapAdmin($user) && ! $user->hasRole(Access::superAdminRole())) {
                    Access::install();
                }
            } catch (Throwable) {
                // never block a sign-in over this
            }
        });
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
