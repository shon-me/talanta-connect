<?php

namespace App\Http\Controllers;

use App\Models\Creator;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CreatorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        Gate::authorize('viewAny', Creator::class);

        return Creator::all();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'bio' => ['nullable', 'string']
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

        return $creator;
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Creator $creator)
    {
        Gate::authorize('update', $creator);

        $data = $request->validate([
            'bio' => ['nullable', 'string']
        ]);

        $creator = Creator::create($data);

        return $creator;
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
