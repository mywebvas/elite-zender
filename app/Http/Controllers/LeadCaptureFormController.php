<?php

namespace App\Http\Controllers;

use App\Billing\PlanGate;
use App\Models\ContactList;
use App\Models\LeadCaptureForm;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeadCaptureFormController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', LeadCaptureForm::class);

        $forms = LeadCaptureForm::query()
            ->with('list:id,name')
            ->latest()
            ->paginate(15);

        return view('lead-forms.index', compact('forms'));
    }

    public function create(): View
    {
        $this->authorize('create', LeadCaptureForm::class);

        $lists = ContactList::query()->orderBy('name')->get(['id', 'name']);

        return view('lead-forms.builder', [
            'form' => new LeadCaptureForm(['is_active' => true]),
            'lists' => $lists,
        ]);
    }

    public function store(Request $request, PlanGate $planGate): RedirectResponse
    {
        $this->authorize('create', LeadCaptureForm::class);

        $tenant = TenantContext::tenant();
        if ($tenant !== null && ($reason = $planGate->denialReason($tenant, 'lead_forms_max')) !== null) {
            return back()->withInput()->withErrors(['name' => $reason]);
        }

        $tenantId = (string) $request->user()?->tenant_id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'list_id' => [
                'required',
                'uuid',
                Rule::exists('contact_lists', 'id')->where('tenant_id', $tenantId),
            ],
            'allowed_origins' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $origins = null;
        if (filled($validated['allowed_origins'] ?? null)) {
            $origins = array_values(array_filter(array_map('trim', explode("\n", (string) $validated['allowed_origins']))));
        }

        LeadCaptureForm::create([
            'name' => $validated['name'],
            'list_id' => $validated['list_id'],
            'allowed_origins' => $origins,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('lead-forms.index')
            ->with('success', 'Lead capture form created successfully.');
    }

    public function edit(LeadCaptureForm $lead_form): View
    {
        $this->authorize('update', $lead_form);

        $lists = ContactList::query()->orderBy('name')->get(['id', 'name']);

        return view('lead-forms.builder', [
            'form' => $lead_form,
            'lists' => $lists,
        ]);
    }

    public function update(Request $request, LeadCaptureForm $lead_form): RedirectResponse
    {
        $this->authorize('update', $lead_form);

        $tenantId = (string) $request->user()?->tenant_id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'list_id' => [
                'required',
                'uuid',
                Rule::exists('contact_lists', 'id')->where('tenant_id', $tenantId),
            ],
            'allowed_origins' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $origins = null;
        if (filled($validated['allowed_origins'] ?? null)) {
            $origins = array_values(array_filter(array_map('trim', explode("\n", (string) $validated['allowed_origins']))));
        }

        $lead_form->update([
            'name' => $validated['name'],
            'list_id' => $validated['list_id'],
            'allowed_origins' => $origins,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('lead-forms.index')
            ->with('success', 'Lead capture form updated successfully.');
    }

    public function destroy(LeadCaptureForm $lead_form): RedirectResponse
    {
        $this->authorize('delete', $lead_form);

        $lead_form->delete();

        return redirect()->route('lead-forms.index')
            ->with('success', 'Lead capture form deleted.');
    }
}
