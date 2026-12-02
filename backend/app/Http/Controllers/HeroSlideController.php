<?php

namespace App\Http\Controllers;

use App\Models\HeroSlide;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class HeroSlideController extends Controller
{
    public function index()
    {
        return HeroSlide::all();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Gate::authorize('create', HeroSlide::class);

        $data = $request->validate([
            'video_path' => [
                'required',
                'file',
                'mimetypes:video/mp4,video/webm,video/quicktime',
                'max:51200',
            ],
            'poster_path' => ['required', 'image', 'mimes:jpg,png,jpeg', 'max:2048'],
            'title' => ['required', 'string', 'max:150'],
            'subtitle' => ['required', 'string', 'max:255'],
            'sort_order' => ['required', 'integer'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($request->hasFile('video_path')) {
            $data['video_path'] = $request->file('video_path')->store('carousel-videos', 'public');
        }

        if ($request->hasFile('poster_path')) {
            $data['poster_path'] = $request->file('poster_path')->store('carousel-posters', 'public');
        }

        $heroSlide = HeroSlide::create($data);

        return response()->json($heroSlide, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(HeroSlide $heroSlide)
    {
        return $heroSlide;
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, HeroSlide $heroSlide)
    {
        Gate::authorize('update', $heroSlide);

        $data = $request->validate([
            'video_path' => [
                'nullable',
                'file',
                'mimetypes:video/mp4,video/webm,video/quicktime',
                'max:51200',
            ],
            'poster_path' => ['nullable', 'image', 'mimes:jpg,png,jpeg', 'max:2048'],
            'title' => ['sometimes', 'string', 'max:150'],
            'subtitle' => ['sometimes', 'required', 'string', 'max:255'],
            'sort_order' => ['required', 'integer'],
            'is_active' => ['required', 'boolean'],
        ]);

        $oldVideoPath = $heroSlide->video_path;
        $oldPosterPath = $heroSlide->poster_path;

        if ($request->hasFile('video_path')) {
            $data['video_path'] = $request->file('video_path')->store('carousel-videos', 'public');
        }

        if ($request->hasFile('poster_path')) {
            $data['poster_path'] = $request->file('poster_path')->store('carousel-posters', 'public');
        }

        $heroSlide->update($data);

        if (isset($data['video_path']) && $oldVideoPath !== $data['video_path']) {
            Storage::disk('public')->delete($oldVideoPath);
        }

        if (isset($data['poster_path']) && $oldPosterPath !== $data['poster_path']) {
            Storage::disk('public')->delete($oldPosterPath);
        }

        return response()->json($heroSlide->refresh(), 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, HeroSlide $heroSlide)
    {
        Gate::authorize('delete', $heroSlide);

        try {
            if ($heroSlide->video_path && Storage::disk('public')->exists($heroSlide->video_path)) {
                Storage::disk('public')->delete($heroSlide->video_path);
            }

            if ($heroSlide->poster_path && Storage::disk('public')->exists($heroSlide->poster_path)) {
                Storage::disk('public')->delete($heroSlide->poster_path);
            }

            $heroSlide->delete();
        } catch (\Exception $e) {
            return response()->json($e->getMessage(), 500);
        }

        return response()->noContent();
    }
}
