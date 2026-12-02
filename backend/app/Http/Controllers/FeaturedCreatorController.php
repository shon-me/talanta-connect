<?php

namespace App\Http\Controllers;

use App\Models\FeaturedCreator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class FeaturedCreatorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return FeaturedCreator::with(['creator.user:id,name,user_image', 'creator.creatorCategories:id,name'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Gate::Authorize('create', FeaturedCreator::class);

        $data = $request->validate([
            'creator_id' => ['required', 'integer', 'exists:creators,id'],
            'image_path' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['required', 'integer'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($request->hasFile('image_path')) {
            $data['image_path'] = $request->file('image_path')->store('featured-creators-posters', 'public');
        }

        $featuredCreator = FeaturedCreator::create($data);

        return response()->json($featuredCreator, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(FeaturedCreator $featuredCreator)
    {
        return $featuredCreator;
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, FeaturedCreator $featuredCreator)
    {
        Gate::Authorize('update', $featuredCreator);

        $data = $request->validate([
            'creator_id' => ['sometimes', 'integer', 'exists:creators,id'],
            'image_path' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['sometimes', 'integer'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($request->hasFile('image_path')) {
            $data['image_path'] = $request->file('image_path')->store('featured-creators-posters', 'public');
        }

        $featuredCreator->update($data);

        return response()->json($featuredCreator->refresh(), 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, FeaturedCreator $featuredCreator)
    {
        Gate::Authorize('delete', $featuredCreator);

        try {
            if ($featuredCreator->poster_path && Storage::disk('public')->exists($featuredCreator->image_path)) {
                Storage::disk('public')->delete($featuredCreator->image_path);
            }

            $featuredCreator->delete();
        } catch (\Exception $e) {
            return response()->json($e->getMessage(), 500);
        }

        return response()->noContent();
    }
}
