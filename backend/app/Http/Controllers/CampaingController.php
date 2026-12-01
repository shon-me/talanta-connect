<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Campaing;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CampaingController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): LengthAwarePaginator
    {
        Gate::authorize('viewAny', Campaing::class);

        $query = Campaing::query()->with(['brand.user', 'brand.brandCategories']);

        if (! in_array($request->user()->role->name, ['ADMINISTRATOR', 'STAFF'], true)) {
            $brand = Brand::query()->where('user_id', $request->user()->id)->firstOrFail();
            $query->where('brand_id', $brand->id);
        }

        return $query->latest('id')->paginate(max(1, min($request->integer('per_page', 15), 100)));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Campaing::class);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'budget' => ['nullable', 'integer', 'min:0'],
            'status' => ['sometimes', Rule::in(Campaing::STATS)],
        ]);

        $brand = Brand::query()->where('user_id', $request->user()->id)->firstOrFail();
        $campaign = $brand->campaings()->create($data);

        return response()->json($campaign, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Campaing $campaing): Campaing
    {
        Gate::authorize('view', $campaing);

        return $campaing->load(['brand.user', 'brand.brandCategories']);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Campaing $campaing): Campaing
    {
        Gate::authorize('update', $campaing);

        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string'],
            'budget' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'status' => ['sometimes', Rule::in(Campaing::STATS)],
        ]);

        $campaing->update($data);

        return $campaing->refresh();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Campaing $campaing): Response|JsonResponse
    {
        Gate::authorize('delete', $campaing);

        try {
            $campaing->delete();
        } catch (QueryException) {
            return response()->json(['message' => 'This campaign has related financial records and cannot be deleted.'], 409);
        }

        return response()->noContent();
    }
}
