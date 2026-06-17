<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\LoginRequest;

/**
 * @group Authentication
 *
 * Endpoints for user authentication (register, login, logout, me).
 */
class AuthController extends Controller
{
    /**
     * Register User
     *
     * Register a new user and issue a Sanctum token.
     * 
     * @response scenario=success {
     *   "message": "Register berhasil",
     *   "user": {
     *     "id": 1,
     *     "name": "John Doe",
     *     "email": "john@example.com"
     *   },
     *   "token": "1|abcdefg..."
     * }
     */
    public function register(RegisterRequest $request)
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Register berhasil.',
            'user' => $user,
            'token' => $token,
        ], 201);
    }

    /**
     * Login User
     *
     * Authenticate user credentials and return a token.
     * 
     * @response scenario=success {
     *   "message": "Login berhasil",
     *   "user": {
     *     "id": 1,
     *     "name": "John Doe",
     *     "email": "john@example.com"
     *   },
     *   "token": "1|abcdefg..."
     * }
     */
    public function login(LoginRequest $request)
    {
        $validated = $request->validated();

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Email atau password salah',
            ], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil',
            'user' => $user,
            'token' => $token,
        ]);
    }

    /**
     * Get Current Profile
     *
     * Returns the authenticated user's profile details.
     * 
     * @authenticated
     */
    public function me(Request $request)
    {
        return response()->json([
            'user' => $request->user(),
        ]);
    }

    /**
     * Logout User
     *
     * Revoke the user's current token.
     * 
     * @authenticated
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout berhasil',
        ]);
    }

    /**
     * Authenticate via Firebase Google Sign-In
     */
    public function firebaseGoogle(Request $request)
    {
        $request->validate([
            'id_token' => 'required|string',
        ]);

        $token = $request->input('id_token');
        $projectId = env('FIREBASE_PROJECT_ID');

        if (!$projectId) {
            return response()->json([
                'message' => 'Firebase Project ID belum dikonfigurasi di server (.env).'
            ], 500);
        }

        try {
            $payload = \App\Services\FirebaseTokenVerifier::verify($token, $projectId);

            $email = $payload['email'] ?? null;

            if (!$email) {
                return response()->json(['message' => 'Email tidak ditemukan dalam token Google.'], 400);
            }

            // Find or create user
            $user = User::where('email', $email)->first();
            $isNewUser = false;

            if (!$user) {
                $isNewUser = true;

                // Generate username dari prefix email
                $username = explode('@', $email)[0];
                
                // Pastikan unik
                $baseUsername = $username;
                $counter = 1;
                while (User::where('name', $username)->exists()) {
                    $username = $baseUsername . $counter;
                    $counter++;
                }

                // Generate random password acak 10 karakter
                $rawPassword = \Illuminate\Support\Str::random(10);

                $user = User::create([
                    'name' => $username,
                    'email' => $email,
                    'password' => Hash::make($rawPassword),
                    'email_verified_at' => now(),
                ]);
            }

            if (!$user->email_verified_at) {
                $user->email_verified_at = now();
                $user->save();
            }

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'message' => 'Login via Google berhasil',
                'user' => $user,
                'token' => $token,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Verifikasi token Google gagal: ' . $e->getMessage()
            ], 401);
        }
    }

    /**
     * Update user profile name.
     */
    public function updateProfile(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $user = $request->user();
        $user->name = $request->input('name');
        $user->save();

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'user' => $user,
        ]);
    }

    /**
     * Update user password.
     */
    public function updatePassword(Request $request)
    {
        $user = $request->user();

        $rules = [
            'password' => 'required|string|min:8|confirmed',
        ];

        if ($request->has('current_password')) {
            $rules['current_password'] = 'required|string';
        }

        $request->validate($rules);

        if ($request->has('current_password')) {
            if (!Hash::check($request->input('current_password'), $user->password)) {
                return response()->json([
                    'message' => 'Kata sandi saat ini salah.'
                ], 422);
            }
        }

        $user->password = Hash::make($request->input('password'));
        $user->save();

        return response()->json([
            'message' => 'Kata sandi berhasil diperbarui.'
        ]);
    }
}
