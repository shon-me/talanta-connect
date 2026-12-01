<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use App\Services\WalletBalanceQuery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class WalletController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, WalletBalanceQuery $walletBalanceQuery): LengthAwarePaginator
    {
        Gate::authorize('viewAny', Wallet::class);

        $wallets = $request->user()->creator->wallets()
            ->latest('id')
            ->paginate(max(1, min($request->integer('per_page', 15), 100)));

        foreach ($wallets as $wallet) {
            $wallet->setAttribute('available_balance', $walletBalanceQuery->available($wallet));
        }

        return $wallets;
    }

    /**
     * Store a newly created resource in storage.
     */
    public function show(Wallet $wallet, WalletBalanceQuery $walletBalanceQuery): Wallet
    {
        Gate::authorize('view', $wallet);

        $wallet->setAttribute('available_balance', $walletBalanceQuery->available($wallet));

        return $wallet;
    }
}
