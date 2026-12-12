<?php

namespace App\Providers;

use App\Models\Discussion;
use App\Models\Report;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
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
        Paginator::defaultView('partials.pagination');

        View::composer(['layouts.app', 'partials.admin-tabs'], function ($view) {
            $user = Auth::user();
            $isAdmin = (bool) $user?->isAdmin();

            $view->with([
                'unreadCount' => $user ? $user->unreadNotifications()->count() : 0,
                'waitingCount' => $isAdmin ? Discussion::waiting()->count() : 0,
                'reportCount' => $isAdmin ? Report::open()->count() : 0,
            ]);
        });
    }
}
