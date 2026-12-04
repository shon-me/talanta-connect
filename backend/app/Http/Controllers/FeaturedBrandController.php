<?php

namespace App\Http\Controllers;

use App\Models\FeaturedBrand;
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
        return FeaturedBrand::with(['brand.user:id,name,user_image', 'brand.brandCategories:id,name'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Gate::Authorize('create', FeaturedBrand::class);
        $mediaDisk = config('filesystems.media_disk');

        $data = $request->validate([
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
            'image_path' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['required', 'integer'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($request->hasFile('image_path')) {
            $data['image_path'] = $request->file('image_path')->store('featured-brands-posters', $mediaDisk);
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
        Gate::Authorize('update', $featuredBrand);
        $mediaDisk = config('filesystems.media_disk');

        $data = $request->validate([
            'brand_id' => ['sometimes', 'integer', 'exists:brands,id'],
            'image_path' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['sometimes', 'integer'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $oldImagePath = $featuredBrand->image_path;

        if ($request->hasFile('image_path')) {
            $data['image_path'] = $request->file('image_path')->store('featured-brands-posters', $mediaDisk);
        }

        $featuredBrand->update($data);

        if (isset($data['image_path']) && $oldImagePath && $oldImagePath !== $data['image_path']) {
            Storage::disk($mediaDisk)->delete($oldImagePath);
        }

        return response()->json($featuredBrand->refresh(), 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, FeaturedBrand $featuredBrand)
    {
        Gate::Authorize('delete', $featuredBrand);
        $mediaDisk = config('filesystems.media_disk');

        if ($featuredBrand->image_path) {
            Storage::disk($mediaDisk)->delete($featuredBrand->image_path);
        }

        $featuredBrand->delete();

        return response()->noContent();
    }
}
