<?php

namespace App\Http\Controllers;

use App\Models\BrandCategory;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BrandCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return BrandCategory::all();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Gate::authorize('create', BrandCategory::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100']
        ]);

        $brandCategory = BrandCategory::create($data);

        return response()->json($brandCategory, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(BrandCategory $brandCategory)
    {
        return $brandCategory;
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, BrandCategory $brandCategory)
    {
        Gate::authorize('update', BrandCategory::class);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100']
        ]);

        $brandCategory = BrandCategory::update($data);

        return $brandCategory;
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(BrandCategory $brandCategory)
    {
        Gate::authorize('delete', BrandCategory::class);

        try {
            $brandCategory->delete();
        } catch (QueryException $e) {
            return response()->json($e->getMessage(), 409);
        }

        return response()->noContent();
    }
}
