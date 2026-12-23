<?php

namespace App\Http\Controllers;

use App\Billing\PlanGate;
use App\Http\Requests\StoreAutomationRequest;
use App\Models\Automation;
use App\Models\AutomationStep;
use App\Models\Campaign;
use App\Models\ContactList;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class AutomationController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Automation::class);

        return view('automations.index', [
            'automations' => Automation::withCount('steps')->latest()->paginate(20),
            'templates' => \App\Support\AutomationTemplates::all(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Automation::class);

        return view('automations.builder', [
            'automation' => new Automation,
            'campaigns' => $this->campaigns(),
            'lists' => $this->lists(),
            'stepTypes' => AutomationStep::typeLabels(),
            'triggerTypes' => Automation::triggerLabels(),
            'templates' => \App\Support\AutomationTemplates::all(),
        ]);
    }

    public function store(StoreAutomationRequest $request, PlanGate $planGate): RedirectResponse
    {
        $this->authorize('create', Automation::class);

        $tenant = TenantContext::tenant();
        $validated = $request->validated();
        $isActive = (bool) ($validated['is_active'] ?? false);

        if ($tenant !== null && $isActive && ($reason = $planGate->denialReason($tenant, 'automations_max')) !== null) {
            return back()->withInput()->withErrors(['is_active' => $reason]);
        }

        $automation = DB::transaction(function () use ($validated, $isActive): Automation {
            $automation = Automation::create([
                'name' => $validated['name'],
                'trigger_type' => $validated['trigger_type'],
                'trigger_config' => $validated['trigger_config'] ?? null,
                'is_active' => $isActive,
            ]);

            $this->syncSteps($automation, $validated['steps'] ?? []);

            return $automation;
        });

        return redirect()->route('automations.index')
            ->with('success', "Automation \"{$automation->name}\" created successfully.");
    }

    public function edit(Automation $automation): View
    {
        $this->authorize('view', $automation);

        $automation->load('steps');

        return view('automations.builder', [
            'automation' => $automation,
            'campaigns' => $this->campaigns(),
            'lists' => $this->lists(),
            'stepTypes' => AutomationStep::typeLabels(),
            'triggerTypes' => Automation::triggerLabels(),
            'templates' => \App\Support\AutomationTemplates::all(),
        ]);
    }

    public function update(StoreAutomationRequest $request, Automation $automation, PlanGate $planGate): RedirectResponse
    {
        $this->authorize('update', $automation);

        $tenant = TenantContext::tenant();
        $validated = $request->validated();
        $isActive = (bool) ($validated['is_active'] ?? false);

        // Check plan limits only when transitioning from inactive to active
        if ($tenant !== null && ! $automation->is_active && $isActive && ($reason = $planGate->denialReason($tenant, 'automations_max')) !== null) {
            return back()->withInput()->withErrors(['is_active' => $reason]);
        }

        DB::transaction(function () use ($automation, $validated, $isActive): void {
            $automation->update([
                'name' => $validated['name'],
                'trigger_type' => $validated['trigger_type'],
                'trigger_config' => $validated['trigger_config'] ?? null,
                'is_active' => $isActive,
            ]);

            $this->syncSteps($automation, $validated['steps'] ?? []);
        });

        return redirect()->route('automations.index')->with('success', 'Automation updated successfully.');
    }

    public function destroy(Automation $automation): RedirectResponse
    {
        $this->authorize('delete', $automation);

        $automation->delete();

        return redirect()->route('automations.index')->with('success', 'Automation deleted.');
    }

    /**
     * Reconcile the step graph in place.
     *
     * The old implementation deleted every step and recreated it from scratch
     * on each save. Any contact mid-flight had `contact_automations.current_step_id`
     * pointing at a row that no longer existed, which silently stranded the
     * enrolment. Matching on the submitted step id keeps identities stable.
     *
     * @param  array<int, array{id?: string|null, type: string, config?: array<string, mixed>|null}>  $steps
     */
    private function syncSteps(Automation $automation, array $steps): void
    {
        $keptIds = [];

        foreach (array_values($steps) as $index => $step) {
            $attributes = [
                'type' => $step['type'],
                'config' => $step['config'] ?? [],
                'order_index' => $index,
            ];

            $existing = isset($step['id'])
                ? $automation->steps()->whereKey($step['id'])->first()
                : null;

            if ($existing !== null) {
                $existing->update($attributes);
                $keptIds[] = $existing->getKey();

                continue;
            }

            $keptIds[] = $automation->steps()->create($attributes)->getKey();
        }

        // Only steps the operator actually removed are deleted. An empty keep-list
        // means every step went — expressed as a separate query rather than as a
        // `whereNotIn('id', ['-'])` sentinel, because `steps.id` is a uuid column
        // and PostgreSQL rejects a non-uuid parameter outright.
        $stale = $automation->steps();

        if ($keptIds !== []) {
            $stale->whereNotIn('id', $keptIds);
        }

        $stale->delete();
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, Campaign> */
    private function campaigns(): \Illuminate\Database\Eloquent\Collection
    {
        return Campaign::orderBy('name')->get(['id', 'name']);
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, ContactList> */
    private function lists(): \Illuminate\Database\Eloquent\Collection
    {
        return ContactList::orderBy('name')->get(['id', 'name']);
    }
}
