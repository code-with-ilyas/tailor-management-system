<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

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
    // Tailwind pagination (the app loads Tailwind, not Bootstrap —
    // Bootstrap markup rendered as unstyled stacked links).
    Paginator::useTailwind();

    // Dashboard aggregates are cached 60s; bump the version on any
    // write that can change them so the next load is always fresh.
    foreach ([
        \App\Models\Order::class,
        \App\Models\Payment::class,
        \App\Models\Expense::class,
        \App\Models\Customer::class,
        \App\Models\Design::class,
        \App\Models\InventoryItem::class,
        \App\Models\User::class,
    ] as $modelClass) {
        $bump = function ($model) {
            \App\Services\DashboardCache::bump($model->tenant_id !== null ? (int) $model->tenant_id : null);
        };
        $modelClass::saved($bump);
        $modelClass::deleted($bump);
    }
    }
    
}
