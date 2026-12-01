<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\Wallet;

class WalletBalanceQuery
{
    public function available(Wallet $wallet): int
    {
        $pendingWithdrawals = Transaction::query()
            ->where('wallet_id', $wallet->id)
            ->where('type', 'withdraw')
            ->where('status', 'pending')
            ->sum('amount');

        return max(0, $wallet->balance - (int) $pendingWithdrawals);
    }
}
