<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Creator;
use App\Models\PaymentMethod;
use App\Models\Proposal;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\TransactionLedger;
use App\Services\WalletBalanceQuery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): LengthAwarePaginator
    {
        Gate::authorize('viewAny', Transaction::class);

        $query = Transaction::query();
        $user = $request->user();

        if (in_array($user->role->name, ['ADMINISTRATOR', 'STAFF'], true)) {
            return $query->latest('id')->paginate(max(1, min($request->integer('per_page', 15), 100)));
        }

        if ($user->role->name === 'CREATOR') {
            $creator = Creator::query()->where('user_id', $user->id)->firstOrFail();
            $query->whereHas('wallet', fn (Builder $walletQuery) => $walletQuery->where('creator_id', $creator->id));
        } else {
            $brand = Brand::query()->where('user_id', $user->id)->firstOrFail();
            $query->whereHas('proposal', fn (Builder $proposalQuery) => $proposalQuery->where('brand_id', $brand->id));
        }

        return $query->latest('id')->paginate(max(1, min($request->integer('per_page', 15), 100)));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, WalletBalanceQuery $walletBalanceQuery): JsonResponse
    {
        Gate::authorize('create', Transaction::class);

        $data = $request->validate([
            'type' => ['required', Rule::in(Transaction::METHODS)],
            'proposal_id' => ['required_if:type,payment', 'prohibited_unless:type,payment', 'string', 'exists:proposals,public_id'],
            'payment_method_id' => ['required_if:type,payment', 'prohibited_unless:type,payment', 'integer', 'exists:payment_methods,id'],
            'wallet_id' => ['required_if:type,withdraw', 'prohibited_unless:type,withdraw', 'integer', 'exists:wallets,id'],
            'withdraw_method_id' => ['required_if:type,withdraw', 'prohibited_unless:type,withdraw', 'integer', 'exists:withdraw_methods,id'],
            'amount' => ['required_if:type,withdraw', 'prohibited_unless:type,withdraw', 'integer', 'min:1'],
        ]);

        $user = $request->user();

        if ($data['type'] === 'payment') {
            abort_unless($user->role->name === 'BRAND', 403);

            $brand = Brand::query()->where('user_id', $user->id)->firstOrFail();
            $transaction = DB::transaction(function () use ($brand, $data): Transaction {
                $proposal = Proposal::query()
                    ->where('public_id', $data['proposal_id'])
                    ->where('brand_id', $brand->id)
                    ->where('status', 'accepted')
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($proposal->work_status !== 'approved') {
                    throw ValidationException::withMessages([
                        'proposal_id' => 'Creator work must be approved before payment.',
                    ]);
                }

                if ($proposal->transactions()->whereIn('status', ['pending', 'completed'])->exists()) {
                    throw ValidationException::withMessages([
                        'proposal_id' => 'A payment is already pending or completed for this proposal.',
                    ]);
                }

                $paymentMethod = PaymentMethod::query()
                    ->whereKey($data['payment_method_id'])
                    ->where('brand_id', $brand->id)
                    ->firstOrFail();
                $wallet = Wallet::query()
                    ->where('creator_id', $proposal->creator_id)
                    ->where('currency', $proposal->currency)
                    ->first();

                if (! $wallet) {
                    throw ValidationException::withMessages([
                        'proposal_id' => 'The creator does not have a wallet in the proposal currency.',
                    ]);
                }

                return Transaction::create([
                    'type' => 'payment',
                    'wallet_id' => $wallet->id,
                    'proposal_id' => $proposal->id,
                    'payment_method_id' => $paymentMethod->id,
                    'amount' => $proposal->amount,
                    'currency' => $proposal->currency,
                    'status' => 'pending',
                ]);
            });
        } else {
            $transaction = $this->createWithdrawal($user, $data, $walletBalanceQuery, 'pending');
        }

        return response()->json($transaction, 201);
    }

    public function stageWithdrawal(Request $request, WalletBalanceQuery $walletBalanceQuery): JsonResponse
    {
        Gate::authorize('create', Transaction::class);

        $data = $request->validate([
            'wallet_id' => ['required', 'integer', 'exists:wallets,id'],
            'withdraw_method_id' => ['required', 'integer', 'exists:withdraw_methods,id'],
            'amount' => ['required', 'integer', 'min:1'],
        ]);

        $transaction = $this->createWithdrawal(
            $request->user(),
            $data,
            $walletBalanceQuery,
            'staged',
        );

        return response()->json($transaction, 201);
    }

    public function withdrawNow(Transaction $transaction): Transaction
    {
        return DB::transaction(function () use ($transaction): Transaction {
            $lockedTransaction = Transaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();
            Gate::authorize('submitWithdrawal', $lockedTransaction);

            $lockedTransaction->status = 'pending';
            $lockedTransaction->save();

            return $lockedTransaction;
        });
    }

    /**
     * Display the specified resource.
     */
    public function show(Transaction $transaction): Transaction
    {
        Gate::authorize('view', $transaction);

        return $transaction;
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Transaction $transaction, TransactionLedger $ledger): Transaction
    {
        Gate::authorize('update', $transaction);

        $data = $request->validate([
            'status' => ['required', Rule::in(['completed', 'failed'])],
        ]);

        return $ledger->transition($transaction, $data['status']);
    }

    private function createWithdrawal(
        User $user,
        array $data,
        WalletBalanceQuery $walletBalanceQuery,
        string $status,
    ): Transaction {
        abort_unless($user->role->name === 'CREATOR', 403);

        $creator = Creator::query()->where('user_id', $user->id)->firstOrFail();

        return DB::transaction(function () use ($creator, $data, $walletBalanceQuery, $status): Transaction {
            $wallet = Wallet::query()
                ->whereKey($data['wallet_id'])
                ->where('creator_id', $creator->id)
                ->lockForUpdate()
                ->firstOrFail();
            $withdrawMethod = $creator->withdrawMethods()
                ->whereKey($data['withdraw_method_id'])
                ->firstOrFail();

            if ($data['amount'] > $walletBalanceQuery->available($wallet)) {
                throw ValidationException::withMessages([
                    'amount' => 'The withdrawal amount exceeds the available wallet balance.',
                ]);
            }

            return Transaction::create([
                'type' => 'withdraw',
                'wallet_id' => $wallet->id,
                'withdraw_method_id' => $withdrawMethod->id,
                'amount' => $data['amount'],
                'currency' => $wallet->currency,
                'status' => $status,
            ]);
        });
    }

    /**
     * Remove the specified resource from storage.
     */
}
