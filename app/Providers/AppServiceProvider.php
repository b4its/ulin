<?php

namespace App\Providers;

use App\Models\Incident;
use App\Models\IncidentReport;
use App\Models\Ticket;
use App\Policies\IncidentPolicy;
use App\Policies\IncidentReportPolicy;
use App\Policies\TicketPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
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

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Ticket::class, TicketPolicy::class);
        Gate::policy(Incident::class, IncidentPolicy::class);
        Gate::policy(IncidentReport::class, IncidentReportPolicy::class);

        Paginator::defaultView('vendor.pagination.ulin');
        Paginator::defaultSimpleView('vendor.pagination.ulin');

        ResetPassword::createUrlUsing(function (object $user, string $token): string {
            return url(route('panel.password.reset', [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ], false));
        });
    }
}
