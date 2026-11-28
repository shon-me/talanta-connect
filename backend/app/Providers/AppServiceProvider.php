<?php

namespace App\Providers;

use App\Models\BrandCategory;
use App\Models\CreatorCategory;
use App\Policies\AdminStaffPolicy;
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
        Gate::policy(CreatorCategory::class, AdminStaffPolicy::class);
        Gate::policy(BrandCategory::class, AdminStaffPolicy::class);
    }
}
