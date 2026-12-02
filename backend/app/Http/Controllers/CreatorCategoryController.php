<?php

namespace App\Http\Controllers;

use App\Models\CreatorCategory;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CreatorCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return CreatorCategory::all();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Gate::authorize('create', CreatorCategory::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:creator_categories,name'],
        ]);
  
        $creatorCategory = CreatorCategory::create($data);

        return response()->json($creatorCategory, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(CreatorCategory $creatorCategory)
    {
        return $creatorCategory;
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, CreatorCategory $creatorCategory)
    {
        Gate::authorize('update', $creatorCategory);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('creator_categories', 'name')->ignore($creatorCategory->id)],
        ]);

        $creatorCategory->update($data);

        return $creatorCategory;
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(CreatorCategory $creatorCategory)
    {
        Gate::authorize('delete', CreatorCategory::class);

        try {
            $creatorCategory->delete();
        } catch (QueryException $e) {
            return response()->json($e->getMessage(), 409);
        }

        return response()->noContent();
    }
}
