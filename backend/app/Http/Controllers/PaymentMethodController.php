<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\PaymentMethod;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PaymentMethodController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): LengthAwarePaginator
    {
        Gate::authorize('viewAny', PaymentMethod::class);

        $brand = Brand::query()->where('user_id', $request->user()->id)->firstOrFail();

        return $brand->paymentMethods()->latest('id')->paginate(max(1, min($request->integer('per_page', 15), 100)));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', PaymentMethod::class);

        $data = $request->validate([
            'type' => ['required', 'string', 'max:30'],
            'details' => ['required', 'array'],
            'is_default' => ['sometimes', 'boolean'],
        ]);
        $brand = Brand::query()->where('user_id', $request->user()->id)->firstOrFail();

        $paymentMethod = DB::transaction(function () use ($brand, $data): PaymentMethod {
            if ($data['is_default'] ?? false) {
                $brand->paymentMethods()->update(['is_default' => false]);
            }

            return $brand->paymentMethods()->create($data);
        });

        return response()->json($paymentMethod, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(PaymentMethod $paymentMethod): PaymentMethod
    {
        Gate::authorize('view', $paymentMethod);

        return $paymentMethod;
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, PaymentMethod $paymentMethod): PaymentMethod
    {
        Gate::authorize('update', $paymentMethod);

        $data = $request->validate([
            'type' => ['sometimes', 'required', 'string', 'max:30'],
            'details' => ['sometimes', 'required', 'array'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($paymentMethod, $data): void {
            if ($data['is_default'] ?? false) {
                $paymentMethod->brand->paymentMethods()
                    ->where('id', '!=', $paymentMethod->id)
                    ->update(['is_default' => false]);
            }

            $paymentMethod->update($data);
        });

        return $paymentMethod->refresh();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PaymentMethod $paymentMethod): Response|JsonResponse
    {
        Gate::authorize('delete', $paymentMethod);

        try {
            $paymentMethod->delete();
        } catch (QueryException) {
            return response()->json(['message' => 'This payment method is used by a transaction.'], 409);
        }

        return response()->noContent();
    }
}
