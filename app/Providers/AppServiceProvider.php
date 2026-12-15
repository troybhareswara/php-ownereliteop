<?php

namespace App\Providers;

use App\Models\Booking;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.tailwind');

        View::composer('components.sidebar', function ($view): void {
            $pendingCount = 0;
            $user = auth()->user();

            if ($user && $user->isAdmin()) {
                $pendingCount = Booking::query()
                    ->where('status', Booking::STATUS_PENDING)
                    ->count();
            }

            $view->with('sidebarPendingCount', $pendingCount);
        });
    }
}
