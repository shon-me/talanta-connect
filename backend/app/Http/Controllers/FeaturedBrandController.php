<?php

namespace App\Http\Controllers;

use App\Models\FeaturedBrand;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class FeaturedBrandController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return FeaturedBrand::all();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Gate::Authorize('create', User::class);

        $data = $request->validate([
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
            'image_path' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['required', 'integer'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($request->hasFile('image_path')) {
            $data['image_path'] = $request->file('image_path')->store('featured-brands-posters', 'public');
        }

        $featuredBrand = FeaturedBrand::create($data);

        return response()->json($featuredBrand, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(FeaturedBrand $featuredBrand)
    {
        return $featuredBrand;
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, FeaturedBrand $featuredBrand)
    {
        Gate::Authorize('update', User::class);

        $data = $request->validate([
            'brand_id' => ['somtimes', 'integer', 'exists:brands,id'],
            'image_path' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['sometimes', 'integer'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($request->hasFile('image_path')) {
            $data['image_path'] = $request->file('image_path')->store('featured-brands-posters', 'public');
        }

        $featuredBrand = FeaturedBrand::update($data);

        return response()->json($featuredBrand, 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(FeaturedBrand $featuredBrand)
    {
        Gate::Authorize('delete', User::class);

        try {
            if ($featuredBrand->poster_path && Storage::disk('public')->exists($featuredBrand->image_path)) {
                Storage::disk('public')->delete($featuredBrand->image_path);
            }

            $featuredBrand->delete();
        } catch (\Exception $e) {
            return response()->json($e->getMessage(), 500);
        }

        return response()->noContent();
    }
}
