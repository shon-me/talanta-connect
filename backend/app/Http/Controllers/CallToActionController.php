<?php

namespace App\Http\Controllers;

use App\Models\CallToAction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CallToActionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return CallToAction::all();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Gate::Authorize('create', User::class);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ]);

        $callToAction = CallToAction::create($data);

        return response()->json($callToAction, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(CallToAction $callToAction)
    {
        return $callToAction;
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, CallToAction $callToAction)
    {
        Gate::Authorize('update', User::class);

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $callToAction = CallToAction::update($data);

        return response()->json($callToAction, 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(CallToAction $callToAction)
    {
        Gate::Authorize('delete', User::class);

        try {
            $callToAction->delete();
        } catch (\Exception $e) {
            return response()->json($e->getMessage(), 500);
        }

        return response()->noContent();
    }
}
