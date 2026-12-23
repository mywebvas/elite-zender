<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->user = actingAsTenantUser();
});

it('requires authentication to view the profile screen', function (): void {
    auth()->logout();

    $this->get(route('profile.edit'))
        ->assertRedirect(route('login'));
});

it('renders the profile screen for authenticated user', function (): void {
    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Profile & Security', escape: false)
        ->assertSee($this->user->name)
        ->assertSee($this->user->email)
        ->assertSee('Profile Information')
        ->assertSee('Update Password');
});

it('surfaces the profile link in the top-right user menu', function (): void {
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('profile.edit'))
        ->assertSee('Your Profile');
});

it('updates profile information successfully', function (): void {
    $this->put(route('user-profile-information.update'), [
        'name' => 'Jane Sender',
        'email' => $this->user->email,
    ])->assertSessionHasNoErrors();

    $this->user->refresh();
    expect($this->user->name)->toBe('Jane Sender');
});

it('updates password successfully with current password verification', function (): void {
    $user = User::factory()->create([
        'tenant_id' => $this->user->tenant_id,
        'password' => Hash::make('old-password-12345'),
    ]);

    $this->actingAs($user)
        ->put(route('user-password.update'), [
            'current_password' => 'old-password-12345',
            'password' => 'new-secure-password-67890',
            'password_confirmation' => 'new-secure-password-67890',
        ])
        ->assertSessionHasNoErrors();

    $user->refresh();
    expect(Hash::check('new-secure-password-67890', $user->password))->toBeTrue();
});
