<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index()
    {
        Gate::authorize('viewAny', Role::class);

        return Role::all();
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Role::class);

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100', 'unique:roles,name'],
            'description' => ['nullable', 'string', 'max:1000'],
            'permision'   => ['required', 'string', 'unique:roles,permision'],
        ]);

        $role = Role::create($data);

        return response()->json($role, 201);
    }

    public function show(Role $role)
    {
        Gate::authorize('view', $role);

        return $role;
    }

    public function update(Request $request, Role $role)
    {
        Gate::authorize('update', $role);

        $data = $request->validate([
            'name'        => ['sometimes', 'required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'permision'   => ['sometimes', 'required', 'string', Rule::unique('roles', 'permision')->ignore($role->id)],
        ]);

        $role->update($data);

        return $role;
    }

    public function destroy(Role $role)
    {
        Gate::authorize('delete', $role);

        try {
            $role->delete();
        } catch (QueryException $e) {
            return response()->json(['message' => 'This role is still assigned to users.'], 409);
        }

        return response()->noContent();
    }
}