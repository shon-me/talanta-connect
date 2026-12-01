<?php

namespace App\Providers;

use App\Models\BrandCategory;
use App\Models\CallToAction;
use App\Models\Campaing;
use App\Models\CreatorCategory;
use App\Models\FeaturedBrand;
use App\Models\FeaturedCreator;
use App\Models\HeroSlide;
use App\Models\PaymentMethod;
use App\Models\Proposal;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Models\WithdrawMethod;
use App\Policies\AdminStaffPolicy;
use App\Policies\CallToActionPolicy;
use App\Policies\CampaingPolicy;
use App\Policies\FeaturedBrandPolicy;
use App\Policies\FeaturedCreatorPolicy;
use App\Policies\HeroSlidePolicy;
use App\Policies\PaymentMethodPolicy;
use App\Policies\ProposalPolicy;
use App\Policies\TransactionPolicy;
use App\Policies\WalletPolicy;
use App\Policies\WithdrawMethodPolicy;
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
        Gate::policy(Campaing::class, CampaingPolicy::class);
        Gate::policy(Proposal::class, ProposalPolicy::class);
        Gate::policy(Wallet::class, WalletPolicy::class);
        Gate::policy(Transaction::class, TransactionPolicy::class);
        Gate::policy(PaymentMethod::class, PaymentMethodPolicy::class);
        Gate::policy(WithdrawMethod::class, WithdrawMethodPolicy::class);
        Gate::policy(HeroSlide::class, HeroSlidePolicy::class);
        Gate::policy(FeaturedBrand::class, FeaturedBrandPolicy::class);
        Gate::policy(FeaturedCreator::class, FeaturedCreatorPolicy::class);
        Gate::policy(CallToAction::class, CallToActionPolicy::class);
    }
}
