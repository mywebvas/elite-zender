<?php

namespace App\Http\Controllers;

use App\Billing\PlanGate;
use App\Jobs\ImportContactsJob;
use App\Models\Contact;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CsvImportController extends Controller
{
    /**
     * Accept the upload, hand it to a queue worker and return immediately.
     *
     * Parsing used to happen inline inside one giant transaction, which meant a
     * large file could hold an HTTP worker (and a DB write lock) hostage for
     * minutes and eventually time out with a half-applied import.
     */
    public function store(Request $request, PlanGate $planGate): RedirectResponse
    {
        $this->authorize('create', Contact::class);

        // Checked before the file is even stored: discovering the limit after
        // importing 400k rows helps nobody.
        $tenant = TenantContext::tenant();

        if ($tenant !== null && ($reason = $planGate->denialReason($tenant, 'contacts')) !== null) {
            return back()->withErrors($reason);
        }

        $validated = $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:20480'], // 20 MB
            'list_id' => [
                'nullable',
                'string',
                Rule::exists('contact_lists', 'id')
                    ->where('tenant_id', TenantContext::id())
                    ->whereNull('deleted_at'),
            ],
        ]);

        $importId = (string) Str::uuid7();

        $storedPath = $request->file('csv_file')->storeAs(
            'imports/'.TenantContext::id(),
            $importId.'.csv',
            'local',
        );

        if ($storedPath === false) {
            return redirect()->back()->with('error', 'Could not store the uploaded file. Please try again.');
        }

        $maxRows = $tenant !== null ? $planGate->maxCsvImportRows($tenant) : null;

        ImportContactsJob::dispatch(
            importId: $importId,
            tenantId: (string) TenantContext::id(),
            storedPath: $storedPath,
            listId: $validated['list_id'] ?? null,
            userId: (string) $request->user()?->getKey(),
            maxRows: $maxRows,
        );

        return redirect()->back()
            ->with('success', 'Import started — your contacts will appear here within a few moments.')
            ->with('import_id', $importId);
    }

    /**
     * Poll endpoint for the in-progress import banner.
     *
     * The status key is namespaced by tenant, so an id belonging to another
     * workspace resolves to "pending" and never to their row counts.
     */
    public function show(string $importId): \Illuminate\Http\JsonResponse
    {
        $this->authorize('viewAny', Contact::class);

        return response()->json([
            'data' => \Illuminate\Support\Facades\Cache::get(
                ImportContactsJob::cacheKey($importId, (string) TenantContext::id()),
                ['state' => 'pending'],
            ),
        ]);
    }
}
