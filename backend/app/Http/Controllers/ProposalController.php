<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Campaing;
use App\Models\Creator;
use App\Models\PaymentMethod;
use App\Models\Proposal;
use App\Models\ProposalResponse;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ProposalController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): LengthAwarePaginator
    {
        Gate::authorize('viewAny', Proposal::class);

        $query = Proposal::query()->with([
            'creator:id,public_id,user_id,bio',
            'creator.user:id,name,user_image',
            'brand:id,public_id,user_id,bio',
            'brand.user:id,name,user_image',
            'campaign:id,public_id,brand_id,title',
            'responses',
            'transactions:id,proposal_id,type,status',
        ]);
        $user = $request->user();

        if ($user->role->name === 'CREATOR') {
            $creator = Creator::query()->where('user_id', $user->id)->firstOrFail();
            $query->where('creator_id', $creator->id);
        } else {
            $brand = Brand::query()->where('user_id', $user->id)->firstOrFail();
            $query->where('brand_id', $brand->id);
        }

        return $query->latest('id')->paginate(max(1, min($request->integer('per_page', 15), 100)));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Proposal::class);

        $user = $request->user();
        $rules = [
            'description' => ['required', 'string'],
            'amount' => ['required', 'integer', 'min:1'],
            'currency' => ['required', 'string', 'size:3', 'alpha:ascii'],
            'due_date' => ['required', 'date', 'after_or_equal:today'],
            'campaing_id' => ['sometimes', 'nullable', 'string', 'exists:campaings,public_id'],
        ];

        if ($user->role->name === 'BRAND') {
            $rules['creator_id'] = ['required', 'string', 'exists:creators,public_id'];
            $rules['brand_id'] = ['prohibited'];
        } else {
            $rules['brand_id'] = ['required', 'string', 'exists:brands,public_id'];
            $rules['creator_id'] = ['prohibited'];
        }

        $data = $request->validate($rules);
        $initiatedBy = $user->role->name === 'BRAND' ? 'brand' : 'creator';
        $brand = $initiatedBy === 'brand'
            ? Brand::query()->where('user_id', $user->id)->firstOrFail()
            : Brand::query()->where('public_id', $data['brand_id'])->firstOrFail();
        $creator = $initiatedBy === 'creator'
            ? Creator::query()->where('user_id', $user->id)->firstOrFail()
            : Creator::query()->where('public_id', $data['creator_id'])->firstOrFail();
        $campaign = null;

        if (isset($data['campaing_id'])) {
            $campaign = Campaing::query()
                ->where('public_id', $data['campaing_id'])
                ->where('brand_id', $brand->id)
                ->firstOrFail();

            if ($campaign->status !== 'active') {
                return response()->json(['message' => 'The campaign is not accepting proposals.'], 422);
            }
        }

        $proposal = Proposal::create([
            'brand_id' => $brand->id,
            'creator_id' => $creator->id,
            'campaing_id' => $campaign->id ?? null,
            'initiated_by' => $initiatedBy,
            'description' => $data['description'],
            'amount' => $data['amount'],
            'currency' => strtoupper($data['currency']),
            'due_date' => $data['due_date'],
        ]);

        return response()->json($proposal, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Proposal $proposal): Proposal
    {
        Gate::authorize('view', $proposal);

        return $proposal->load([
            'creator:id,public_id,user_id,bio',
            'creator.user:id,name,user_image',
            'brand:id,public_id,user_id,bio',
            'brand.user:id,name,user_image',
            'campaign:id,public_id,brand_id,title',
            'responses',
            'transactions:id,proposal_id,type,status',
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Proposal $proposal): Proposal
    {
        Gate::authorize('update', $proposal);

        $data = $request->validate([
            'description' => ['sometimes', 'required', 'string'],
            'amount' => ['sometimes', 'required', 'integer', 'min:1'],
            'currency' => ['sometimes', 'required', 'string', 'size:3', 'alpha:ascii'],
            'due_date' => ['sometimes', 'required', 'date', 'after_or_equal:today'],
        ]);
        if (isset($data['currency'])) {
            $data['currency'] = strtoupper($data['currency']);
        }

        $proposal->update($data);

        return $proposal->refresh();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Proposal $proposal): Response|JsonResponse
    {
        Gate::authorize('delete', $proposal);

        try {
            $proposal->delete();
        } catch (QueryException) {
            return response()->json(['message' => 'This proposal has financial records and cannot be deleted.'], 409);
        }

        return response()->noContent();
    }

    public function respond(Request $request, Proposal $proposal): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(ProposalResponse::ACTIONS)],
            'message' => ['required', 'string', 'max:5000'],
            'amount' => ['required_if:action,counter', 'prohibited_unless:action,counter', 'integer', 'min:1'],
            'due_date' => ['required_if:action,counter', 'prohibited_unless:action,counter', 'date', 'after_or_equal:today'],
        ]);

        return DB::transaction(function () use ($request, $proposal, $data): JsonResponse {
            $lockedProposal = Proposal::query()->whereKey($proposal->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('respond', $lockedProposal);

            $amount = $data['amount'] ?? $lockedProposal->amount;
            $dueDate = $data['due_date'] ?? $lockedProposal->due_date->toDateString();
            $response = $lockedProposal->responses()->create([
                'responded_by' => $request->user()->role->name === 'BRAND' ? 'brand' : 'creator',
                'action' => $data['action'],
                'message' => $data['message'],
                'amount' => $amount,
                'due_date' => $dueDate,
            ]);

            $lockedProposal->update([
                'status' => match ($data['action']) {
                    'accept' => 'accepted',
                    'reject' => 'rejected',
                    'counter' => 'countered',
                },
                'amount' => $amount,
                'due_date' => $dueDate,
            ]);

            return response()->json([
                'proposal' => $lockedProposal->refresh(),
                'response' => $response,
            ], 201);
        });
    }

    public function complete(Proposal $proposal): JsonResponse
    {
        return DB::transaction(function () use ($proposal): JsonResponse {
            $lockedProposal = Proposal::query()->whereKey($proposal->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('complete', $lockedProposal);

            $lockedProposal->update([
                'work_status' => 'submitted',
                'submitted_at' => now(),
            ]);

            return response()->json($lockedProposal->refresh());
        });
    }

    public function approveCompletion(Proposal $proposal): JsonResponse
    {
        return DB::transaction(function () use ($proposal): JsonResponse {
            $lockedProposal = Proposal::query()->whereKey($proposal->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('approveCompletion', $lockedProposal);

            if ($lockedProposal->transactions()->whereIn('status', ['pending', 'completed'])->exists()) {
                return response()->json([
                    'message' => 'A payment is already pending or completed for this proposal.',
                ], 409);
            }

            $paymentMethod = PaymentMethod::query()
                ->where('brand_id', $lockedProposal->brand_id)
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->first();

            if (! $paymentMethod) {
                return response()->json([
                    'message' => 'Add a payment method before approving completed work.',
                ], 422);
            }

            $creator = Creator::query()->whereKey($lockedProposal->creator_id)->lockForUpdate()->firstOrFail();
            $wallet = Wallet::query()->firstOrCreate(
                [
                    'creator_id' => $creator->id,
                    'currency' => $lockedProposal->currency,
                ],
                ['balance' => 0],
            );

            $transaction = Transaction::create([
                'type' => 'payment',
                'wallet_id' => $wallet->id,
                'proposal_id' => $lockedProposal->id,
                'payment_method_id' => $paymentMethod->id,
                'amount' => $lockedProposal->amount,
                'currency' => $lockedProposal->currency,
                'status' => 'pending',
            ]);

            $lockedProposal->update([
                'work_status' => 'approved',
                'approved_at' => now(),
            ]);

            return response()->json([
                'proposal' => $lockedProposal->refresh(),
                'transaction' => $transaction,
            ]);
        });
    }
}
