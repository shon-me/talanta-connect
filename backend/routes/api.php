<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BrandCategoryController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CallToActionController;
use App\Http\Controllers\CampaingController;
use App\Http\Controllers\CreatorCategoryController;
use App\Http\Controllers\CreatorController;
use App\Http\Controllers\FeaturedBrandController;
use App\Http\Controllers\FeaturedCreatorController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\HeroSlideController;
use App\Http\Controllers\LegalDocumentController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\ProposalController;
use App\Http\Controllers\ResendVerificationController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\WithdrawMethodController;
use Illuminate\Support\Facades\Route;

// Public routes(Can be accessed when logged out)
Route::get('/heroSlides', [HeroSlideController::class, 'index']);
Route::get('/featuredBrands', [FeaturedBrandController::class, 'index']);
Route::get('/featuredCreators', [FeaturedCreatorController::class, 'index']);
Route::get('/callToActions', [CallToActionController::class, 'index']);
Route::get('/feed', [FeedController::class, 'index']);
Route::get('/brands', [BrandController::class, 'index']);
Route::get('/creators', [CreatorController::class, 'index']);
Route::get('/brandCategories', [BrandCategoryController::class, 'index']);
Route::get('/creatorCategories', [CreatorCategoryController::class, 'index']);
Route::get('/legal-documents', [LegalDocumentController::class, 'index']);
Route::get('/legal-documents/{slug}', [LegalDocumentController::class, 'show']);

Route::post('/register-user', [AuthController::class, 'register']);
Route::post('/login-user', [AuthController::class, 'login']);

Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
    ->name('verification.verify')
    ->middleware('throttle:6,1');

Route::post('/email/resend', [ResendVerificationController::class, 'resend'])
    ->middleware('throttle:6,1');

Route::get('/health', fn () => response()->json(['status' => 'ok']));

// protected routes.(can be accessed only when logged in);
Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::get('/me', [AuthController::class, 'userInfo']);
    Route::post('/logout-user', [AuthController::class, 'logout']);
    Route::apiResource('users', UserController::class)->only(['show', 'update']);

    Route::apiResource('campaings', CampaingController::class);
    Route::apiResource('paymentMethods', PaymentMethodController::class);
    Route::apiResource('withdrawMethods', WithdrawMethodController::class);
    Route::apiResource('wallets', WalletController::class)->only(['index', 'show']);
    Route::apiResource('proposals', ProposalController::class)->except(['create', 'edit']);
    Route::post('proposals/{proposal}/responses', [ProposalController::class, 'respond']);
    Route::post('proposals/{proposal}/complete', [ProposalController::class, 'complete']);
    Route::post('proposals/{proposal}/approve-completion', [ProposalController::class, 'approveCompletion']);

    Route::apiResource('transactions', TransactionController::class)->only(['index', 'show', 'store']);
    Route::post('transactions/staged-withdrawals', [TransactionController::class, 'stageWithdrawal']);
    Route::post('transactions/{transaction}/withdraw-now', [TransactionController::class, 'withdrawNow']);
    Route::patch('transactions/{transaction}/status', [TransactionController::class, 'update'])
        ->middleware('role:STAFF,ADMINISTRATOR');

    // Added security for only admin to be able to perform these tasks.
    Route::middleware('role:ADMINISTRATOR')->group(function () {
        Route::put('/legal-documents/{slug}', [LegalDocumentController::class, 'update']);
        Route::apiResource('heroSlides', HeroSlideController::class)->except(['index', 'show']);
        Route::apiResource('featuredBrands', FeaturedBrandController::class)->except(['index', 'show']);
        Route::apiResource('featuredCreators', FeaturedCreatorController::class)->except(['index', 'show']);
        Route::apiResource('callToActions', CallToActionController::class)->except(['index', 'show']);
        Route::apiResource('creatorCategories', CreatorCategoryController::class)->except(['index', 'show']);
        Route::apiResource('brandCategories', BrandCategoryController::class)->except(['index', 'show']);
    });

    // Added security for only admin(Staff) to be able to perform these tasks.
    Route::middleware('role:STAFF,ADMINISTRATOR')->group(function () {
        Route::apiResource('roles', RoleController::class);
        Route::get('/legal-documents/{slug}/download', [LegalDocumentController::class, 'download']);

        Route::apiResource('users', UserController::class)->except(['show', 'update']);
        Route::patch('users/{user}/deactivate', [UserController::class, 'deactivate']);
    });

    // Added security for only brands to be able to perform these tasks.
    Route::middleware('role:BRAND')->group(function () {
        Route::apiResource('brands', BrandController::class)->except(['index', 'show']);
    });

    // Added security for only creators to be able to perform these tasks.
    Route::middleware('role:CREATOR')->group(function () {
        Route::apiResource('creators', CreatorController::class)->except(['index', 'show']);
    });

    Route::get('/creators/{creator}', [CreatorController::class, 'show']);
    Route::get('/brands/{brand}', [BrandController::class, 'show']);

});
