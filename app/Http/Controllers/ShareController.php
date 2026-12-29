<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentShare;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ShareController extends Controller
{
    /** Gives access, or changes the role of someone who already has it. */
    public function store(Request $request, Document $document): JsonResponse
    {
        Gate::authorize('manage', $document);
        $data = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'role' => ['required', Rule::in(DocumentShare::ROLES)],
        ], ['email.exists' => 'No account uses this email.']);
        $user = User::where('email', $data['email'])->firstOrFail();

        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['email' => 'You already own this document.']);
        }

        $share = $document->shares()->updateOrCreate(['user_id' => $user->id], ['role' => $data['role']]);

        return response()->json(['data' => self::present($share->load('user'))], $share->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(Document $document, User $user): JsonResponse
    {
        Gate::authorize('manage', $document);
        $document->shares()->where('user_id', $user->id)->delete();

        return response()->json(['message' => 'Access removed.']);
    }

    /** @return array<string, mixed> */
    public static function present(DocumentShare $share): array
    {
        return [...$share->user->only(['id', 'name', 'email']), 'role' => $share->role];
    }
}
