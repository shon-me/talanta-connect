<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransactionLedger
{
    public function transition(Transaction $transaction, string $status): Transaction
    {
        return DB::transaction(function () use ($transaction, $status): Transaction {
            $lockedTransaction = Transaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTransaction->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Only pending transactions can be finalized.',
                ]);
            }

            $wallet = Wallet::query()->whereKey($lockedTransaction->wallet_id)->lockForUpdate()->firstOrFail();

            if ($status === 'completed') {
                if ($lockedTransaction->type === 'withdraw' && $lockedTransaction->amount > $wallet->balance) {
                    throw ValidationException::withMessages([
                        'status' => 'The wallet balance is no longer sufficient for this withdrawal.',
                    ]);
                }

                $wallet->balance += $lockedTransaction->type === 'payment'
                    ? $lockedTransaction->amount
                    : -$lockedTransaction->amount;
                $wallet->save();
            }

            $lockedTransaction->status = $status;
            $lockedTransaction->save();

            return $lockedTransaction;
        });
    }
}
