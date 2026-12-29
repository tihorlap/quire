<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }

        $request->session()->regenerate();

        return response()->json(['user' => $this->present($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $request->user() ? $this->present($request->user()) : null]);
    }

    /** People a document can be shared with. Everyone is in one team in this version. */
    public function people(Request $request): JsonResponse
    {
        $people = User::whereKeyNot($request->user()->id)->orderBy('name')->get();

        return response()->json(['data' => $people->map($this->present(...))]);
    }

    /** @return array<string, mixed> */
    private function present(User $user): array
    {
        return $user->only(['id', 'name', 'email']);
    }
}
