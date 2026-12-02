<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function verify(Request $request, $id, $hash)
    {
        if (! $request->hasValidSignature()) {
            return $this->redirectToResult('invalid');
        }

        $user = User::where('id', $id)->first();

        if (! $user) {
            return $this->redirectToResult('invalid');
        }

        if (! hash_equals((string) $hash, sha1($user->email))) {
            return $this->redirectToResult('invalid', $user->email);
        }

        if ($user->hasVerifiedEmail()) {
            return $this->redirectToResult('already', $user->email);
        }

        $user->markEmailAsVerified();
        event(new Verified($user));

        $user->is_active = true;
        $user->save();

        return $this->redirectToResult('success', $user->email);
    }

    private function redirectToResult(string $status, ?string $email = null)
    {
        $query = http_build_query(array_filter([
            'status' => $status,
            'email' => $email,
        ], fn ($value) => $value !== null));

        return redirect()->away(
            rtrim(config('app.frontend_url'), '/').'/email-verified?'.$query
        );
    }
}
