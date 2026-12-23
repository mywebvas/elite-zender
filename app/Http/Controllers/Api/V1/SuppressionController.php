<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Role;
use App\Models\SuppressionEntry;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SuppressionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $tenantId = (string) $user->tenant_id;

        $perPage = min((int) $request->integer('per_page', 50), 200);

        $entries = SuppressionEntry::query()
            ->where('tenant_id', $tenantId)
            ->when($request->filled('reason'), fn ($q) => $q->where('reason', $request->string('reason')))
            ->latest('created_at')
            ->paginate($perPage);

        return response()->json($entries);
    }

    public function store(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->hasRoleAtLeast(Role::MEMBER)) {
            abort(403, 'You do not have permission to modify suppressions.');
        }

        $validated = $request->validate([
            'email' => ['required', 'email'],
            'reason' => ['sometimes', 'string', 'max:50'],
            'detail' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $tenantId = (string) $user->tenant_id;
        $reason = $validated['reason'] ?? SuppressionEntry::REASON_MANUAL;
        $detail = $validated['detail'] ?? null;

        $entry = SuppressionEntry::suppress($validated['email'], $reason, $tenantId, $detail);

        // Update existing contact status to bounced
        Contact::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('email', $validated['email'])
            ->update(['status' => Contact::STATUS_BOUNCED]);

        return response()->json([
            'message' => 'Subscriber has been suppressed.',
            'data' => [
                'id' => $entry->getKey(),
                'email_hash' => $entry->email_hash,
                'reason' => $entry->reason,
                'detail' => $entry->detail,
                'created_at' => $entry->created_at,
            ],
        ], 201);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->hasRoleAtLeast(Role::ADMIN)) {
            abort(403, 'Only admins and owners can remove suppression entries.');
        }

        $entry = SuppressionEntry::query()
            ->where('tenant_id', (string) $user->tenant_id)
            ->where('id', $id)
            ->firstOrFail();

        $entry->delete();

        return response()->json(['message' => 'Suppression entry removed.']);
    }
}
