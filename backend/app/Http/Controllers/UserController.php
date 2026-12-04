<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        Gate::authorize('viewAny', User::class);

        return User::with('role')->paginate(20);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', User::class);
        $mediaDisk = config('filesystems.media_disk');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'min:8', 'confirmed'],
            'user_image' => ['nullable', 'image', 'mimes:jpg,png,jpeg', 'max:2048'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'phone_number' => ['nullable', 'string', 'max:10'],
            'address' => ['nullable', 'string'],
        ]);

        if ($request->hasFile('user_image')) {
            $data['user_image'] = $request->file('user_image')->store('user-images', $mediaDisk);
        }

        $user = User::create($data);

        return response()->json($user->load('role'), 201);
    }

    public function show(User $user)
    {
        Gate::authorize('view', $user);

        return $user->load('role');
    }

    public function update(Request $request, User $user)
    {
        Gate::authorize('update', $user);
        $mediaDisk = config('filesystems.media_disk');

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'email' => ['sometimes', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'min:8', 'confirmed'],
            'user_image' => ['nullable', 'image', 'mimes:jpg,png,jpeg', 'max:2048'],
            'role_id' => ['sometimes', 'integer', 'exists:roles,id'],
            'phone_number' => ['nullable', 'string', 'max:10'],
            'address' => ['nullable', 'string'],
        ]);

        // Admins can change the roles.
        if (! $request->user()->permissions()['admin']) {
            unset($data['role_id']);
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $oldImagePath = $user->user_image;

        if ($request->hasFile('user_image')) {
            $data['user_image'] = $request->file('user_image')->store('user-images', $mediaDisk);
        }

        $user->update($data);

        if (isset($data['user_image']) && $oldImagePath && $oldImagePath !== $data['user_image']) {
            Storage::disk($mediaDisk)->delete($oldImagePath);
        }

        return $user->load('role');
    }

    public function destroy(User $user)
    {
        Gate::authorize('delete', $user);
        $imagePath = $user->user_image;

        try {
            $user->delete();
        } catch (QueryException $e) {
            return response()->json(['message' => 'User has linked records. Deactivate instead.'], 409);
        }

        if ($imagePath) {
            Storage::disk(config('filesystems.media_disk'))->delete($imagePath);
        }

        return response()->noContent();
    }

    // method to use on this: patch
    public function deactivate(User $user)
    {
        Gate::authorize('deactivate', $user);

        $user->update(['is_active' => false]);

        return $user;
    }
}
