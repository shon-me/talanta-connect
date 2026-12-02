<?php

namespace App\Http\Controllers;

use App\Models\Creator;
use App\Services\CreatorSearchQuery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CreatorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, CreatorSearchQuery $creatorSearchQuery): LengthAwarePaginator
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:200'],
            'category_id' => ['sometimes', 'integer', Rule::exists('creator_categories', 'id')],
            'category_ids' => ['sometimes', 'array', 'min:1'],
            'category_ids.*' => ['integer', 'distinct', Rule::exists('creator_categories', 'id')],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $perPage = $filters['per_page'] ?? 15;
        unset($filters['per_page']);

        return $creatorSearchQuery->query($filters)->paginate($perPage);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'bio' => ['nullable', 'string'],
        ]);

        $creator = Creator::create($data);

        return response()->json($creator, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Creator $creator)
    {
        Gate::authorize('view', $creator);

        return $creator->load(['user:id,name,user_image', 'creatorCategories:id,name']);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Creator $creator)
    {
        Gate::authorize('update', $creator);

        $data = $request->validate([
            'bio' => ['nullable', 'string'],
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => ['integer', 'distinct', Rule::exists('creator_categories', 'id')],
        ]);

        $categoryIds = $data['category_ids'];
        unset($data['category_ids']);
        $creator->update($data);
        $creator->creatorCategories()->sync($categoryIds);

        return $creator->refresh()->load('creatorCategories:id,name');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Creator $creator)
    {
        try {
            $creator->delete();
        } catch (QueryException $e) {
            return response()->json(['message' => 'This role is still assigned to users.'], 409);
        }

        return response()->noContent();
    }
}
