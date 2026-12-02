<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Creator;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed',
            'role_id' => 'required|integer|exists:roles,id',
        ]);

        try {
            $user = DB::transaction(function () use ($request) {
                $user = new User;
                $user->name = $request->name;
                $user->email = $request->email;
                $user->password = Hash::make($request->password);
                $user->role_id = $request->role_id;
                $user->save();

                match ($user->role->name) {
                    'BRAND' => Brand::create(['user_id' => $user->id]),

                    'CREATOR' => tap(Creator::create(['user_id' => $user->id]), function (Creator $creator) {
                        $creator->wallets()->create([
                            'currency' => 'KSH',
                            'balance' => 0,
                        ]);
                    }),

                    default => null,
                };

                return $user;
            });

            $signedUrl = URL::temporarySignedRoute(
                'verification.verify',
                now()->addMinutes(60),
                [
                    'id' => $user->id,
                    'hash' => sha1($user->email),
                ]
            );

            $user->notify(new VerifyEmailNotification($signedUrl));

            return response()->json([
                'message' => 'A verification link has been sent to your email.',
                'user' => $user,
                'statusCode' => 201,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to register.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:8',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials.',
            ], 400);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Your account is not activated, please verify your email.',
            ], 401);
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'user_image' => $user->user_image,
                'phone_number' => $user->phone_number,
                'address' => $user->address,
                'role' => $user->role->name,
            ],
            'active' => $user->is_active,
            'permission' => $user->role->permision,
            'statusCode' => 200,
            'token' => $token,
        ], 200);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout successful.',
        ], 205);
    }

    public function userInfo(Request $request)
    {
        try {
            $user = Auth::user()->load(['brand.brandCategories', 'creator.creatorCategories']);

            return response()->json([
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'user_image' => $user->user_image,
                    'phone_number' => $user->phone_number,
                    'address' => $user->address,
                    'role' => $user->role->name,
                ],
                'profile' => $user->brand ?? $user->creator,
                'permission' => $user->role->permision,
                'active' => $user->is_active,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error fetching record.',
                'error' => $e->getMessage(),
            ], 404);
        }
    }
}
