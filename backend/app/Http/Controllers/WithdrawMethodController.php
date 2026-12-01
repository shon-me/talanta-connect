<?php

namespace App\Http\Controllers;

use App\Models\Creator;
use App\Models\WithdrawMethod;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class WithdrawMethodController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): LengthAwarePaginator
    {
        Gate::authorize('viewAny', WithdrawMethod::class);

        $creator = Creator::query()->where('user_id', $request->user()->id)->firstOrFail();

        return $creator->withdrawMethods()->latest('id')->paginate(max(1, min($request->integer('per_page', 15), 100)));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', WithdrawMethod::class);

        $data = $request->validate([
            'type' => ['required', 'string', 'max:30'],
            'details' => ['required', 'array'],
            'is_default' => ['sometimes', 'boolean'],
        ]);
        $creator = Creator::query()->where('user_id', $request->user()->id)->firstOrFail();

        $withdrawMethod = DB::transaction(function () use ($creator, $data): WithdrawMethod {
            if ($data['is_default'] ?? false) {
                $creator->withdrawMethods()->update(['is_default' => false]);
            }

            return $creator->withdrawMethods()->create($data);
        });

        return response()->json($withdrawMethod, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(WithdrawMethod $withdrawMethod): WithdrawMethod
    {
        Gate::authorize('view', $withdrawMethod);

        return $withdrawMethod;
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, WithdrawMethod $withdrawMethod): WithdrawMethod
    {
        Gate::authorize('update', $withdrawMethod);

        $data = $request->validate([
            'type' => ['sometimes', 'required', 'string', 'max:30'],
            'details' => ['sometimes', 'required', 'array'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($withdrawMethod, $data): void {
            if ($data['is_default'] ?? false) {
                $withdrawMethod->creator->withdrawMethods()
                    ->where('id', '!=', $withdrawMethod->id)
                    ->update(['is_default' => false]);
            }

            $withdrawMethod->update($data);
        });

        return $withdrawMethod->refresh();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(WithdrawMethod $withdrawMethod): Response|JsonResponse
    {
        Gate::authorize('delete', $withdrawMethod);

        try {
            $withdrawMethod->delete();
        } catch (QueryException) {
            return response()->json(['message' => 'This withdrawal method is used by a transaction.'], 409);
        }

        return response()->noContent();
    }
}
