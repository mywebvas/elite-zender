<?php

namespace App\Http\Controllers;

use App\Billing\PlanGate;
use App\Models\Role;
use App\Models\User;
use App\Notifications\Security\SecurityAlert;
use App\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ApiTokenController extends Controller
{
    public function store(Request $request, PlanGate $planGate): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->hasRoleAtLeast(Role::MEMBER)) {
            abort(403, 'You do not have permission to generate API tokens.');
        }

        $tenant = TenantContext::tenant();
        if ($tenant !== null && ($reason = $planGate->denialReason($tenant, 'api_tokens_max')) !== null) {
            return response()->json(['message' => $reason], 422);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        $abilities = match ($user->role) {
            Role::OWNER, Role::ADMIN => ['*'],
            Role::MEMBER => [
                'campaigns:read', 'campaigns:write',
                'contacts:read', 'contacts:write',
                'lists:read', 'lists:write',
                'smtp:read',
            ],
            default => [
                'campaigns:read',
                'contacts:read',
                'lists:read',
                'smtp:read',
            ],
        };

        $token = $user->createToken($validated['name'], $abilities);

        $user->notify(new SecurityAlert(
            event: 'api_token_created',
            headline: 'A new API token was created for your account',
            detail: [
                "Token name: {$validated['name']}",
                'Abilities: '.implode(', ', $abilities),
            ],
            whenWrong: 'If you did not generate this API token, sign in and revoke it immediately in your Workspace Settings.',
        ));

        return response()->json([
            'message' => 'API token created successfully.',
            'token' => $token->plainTextToken,
            'data' => [
                'id' => $token->accessToken->getKey(),
                'name' => $validated['name'],
                'abilities' => $abilities,
                'created_at' => 'Just now',
            ],
        ], 201);
    }

    public function destroy(Request $request, string $id): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $token = $user->tokens()->where('id', $id)->first();

        if ($token === null) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Token not found.'], 404);
            }

            return back()->withErrors('Token not found.');
        }

        $tokenName = (string) $token->getAttribute('name');
        $token->delete();

        $user->notify(new SecurityAlert(
            event: 'api_token_revoked',
            headline: 'An API token was revoked',
            detail: ["Revoked token: {$tokenName}"],
            whenWrong: 'If you did not revoke this token, check your workspace activity logs.',
        ));

        if ($request->wantsJson()) {
            return response()->json(['message' => 'API token revoked successfully.']);
        }

        return back()->with('success', 'API token revoked.');
    }
}
