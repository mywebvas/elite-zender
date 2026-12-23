<?php

use App\Models\ContactList;
use App\Models\LeadCaptureForm;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;

beforeEach(function (): void {
    $this->user = actingAsTenantUser(['role' => Role::ADMIN]);
    $this->tenant = Tenant::findOrFail($this->user->tenant_id);
    $this->list = ContactList::factory()->create(['tenant_id' => $this->tenant->id]);
});

it('lists forms for the workspace', function (): void {
    $form = LeadCaptureForm::create([
        'tenant_id' => $this->tenant->id,
        'list_id' => $this->list->id,
        'name' => 'Landing Page Form',
        'is_active' => true,
    ]);

    $response = $this->get(route('lead-forms.index'));

    $response->assertOk()
        ->assertSee('Landing Page Form')
        ->assertSee($this->list->name);
});

it('creates a new lead capture form scoped to the workspace', function (): void {
    $response = $this->post(route('lead-forms.store'), [
        'name' => 'Newsletter Signup',
        'list_id' => $this->list->id,
        'allowed_origins' => "https://example.com\nhttps://sub.example.com",
        'is_active' => '1',
    ]);

    $response->assertRedirect(route('lead-forms.index'));

    $form = LeadCaptureForm::where('name', 'Newsletter Signup')->first();
    expect($form)->not->toBeNull()
        ->and($form->tenant_id)->toBe($this->tenant->id)
        ->and($form->list_id)->toBe($this->list->id)
        ->and($form->public_key)->toStartWith('pk_')
        ->and($form->allowed_origins)->toBe(['https://example.com', 'https://sub.example.com'])
        ->and($form->is_active)->toBeTrue();
});

it('rejects pointing a form to another workspace contact list', function (): void {
    $otherTenant = Tenant::factory()->create();
    $otherList = TenantContext::run($otherTenant, fn () => ContactList::factory()->create([
        'tenant_id' => $otherTenant->id,
    ]));

    $response = $this->from(route('lead-forms.create'))
        ->post(route('lead-forms.store'), [
            'name' => 'Malicious Form',
            'list_id' => $otherList->id,
        ]);

    $response->assertSessionHasErrors(['list_id']);
    expect(LeadCaptureForm::where('name', 'Malicious Form')->count())->toBe(0);
});

it('updates an existing form', function (): void {
    $form = LeadCaptureForm::create([
        'tenant_id' => $this->tenant->id,
        'list_id' => $this->list->id,
        'name' => 'Original Name',
        'is_active' => true,
    ]);

    $newList = ContactList::factory()->create(['tenant_id' => $this->tenant->id]);

    $response = $this->put(route('lead-forms.update', $form->id), [
        'name' => 'Updated Name',
        'list_id' => $newList->id,
        'is_active' => '0',
    ]);

    $response->assertRedirect(route('lead-forms.index'));

    $form->refresh();
    expect($form->name)->toBe('Updated Name')
        ->and($form->list_id)->toBe($newList->id)
        ->and($form->is_active)->toBeFalse();
});

it('deletes a lead capture form', function (): void {
    $form = LeadCaptureForm::create([
        'tenant_id' => $this->tenant->id,
        'list_id' => $this->list->id,
        'name' => 'To Delete',
    ]);

    $response = $this->delete(route('lead-forms.destroy', $form->id));
    $response->assertRedirect(route('lead-forms.index'));

    expect(LeadCaptureForm::find($form->id))->toBeNull();
});

it('prevents viewers from creating or modifying forms', function (): void {
    $viewer = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'role' => Role::VIEWER,
    ]);

    $form = LeadCaptureForm::create([
        'tenant_id' => $this->tenant->id,
        'list_id' => $this->list->id,
        'name' => 'Protected Form',
    ]);

    $this->actingAs($viewer)
        ->post(route('lead-forms.store'), [
            'name' => 'Viewer Form',
            'list_id' => $this->list->id,
        ])
        ->assertForbidden();

    $this->actingAs($viewer)
        ->put(route('lead-forms.update', $form->id), [
            'name' => 'Hacked Name',
            'list_id' => $this->list->id,
        ])
        ->assertForbidden();

    $this->actingAs($viewer)
        ->delete(route('lead-forms.destroy', $form->id))
        ->assertForbidden();
});
