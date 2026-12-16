<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);
            $user->assignRole(\Spatie\Permission\Models\Role::findOrCreate('traveler', 'web'));

            return $user;
        });

        event(new Registered($user));

        $token = $user->createToken('spa')->plainTextToken;
        return response()->json(['user' => $user], 201)
            ->cookie(
                'eb360_token',
                $token,
                config('session.lifetime', 120),
                '/',
                config('session.domain'),
                config('session.secure_cookie', true),
                true,
                false,
                config('session.same_site', 'lax')
            );
    }

    public function verifyEmail(string $id, string $hash)
    {
        $user = User::findOrFail($id);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if (!$user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new \Illuminate\Auth\Events\Verified($user));
        }

        return response('Adresse e-mail vérifiée. Vous pouvez revenir sur ExploreBenin360.');
    }

    public function login(LoginRequest $request)
    {
        $data = $request->validated();

        $user = User::where('email', $data['email'])->first();
        if (!$user || !Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => ['The provided credentials are incorrect.']]);
        }

        abort_unless($user->isActive(), 403, 'Compte indisponible.');
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
            'login_count' => DB::raw('login_count + 1'),
        ]);

        $token = $user->createToken('spa')->plainTextToken;
        return response()->json(['user' => $user])
            ->cookie(
                'eb360_token',
                $token,
                config('session.lifetime', 120),
                '/',
                config('session.domain'),
                config('session.secure_cookie', true),
                true,
                false,
                config('session.same_site', 'lax')
            );
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['message' => 'Logged out'])
            ->cookie('eb360_token', '', -1, '/', config('session.domain'), config('session.secure_cookie', true), true, false, config('session.same_site', 'lax'));
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $request->user()->load('roles')]);
    }
}