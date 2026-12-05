<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('super_admin', 'web');
});

test('super admin can paginate users using ordinary links and keep filters', function () {
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    User::factory()->count(12)->create(['name' => 'Pagination Fixture']);
    $this->actingAs($admin)->get('/users?search=Pagination%20Fixture&page=2')
        ->assertOk()->assertViewHas('users', fn ($users) => $users->currentPage() === 2 && $users->count() === 2)
        ->assertSee('search=Pagination%20Fixture&amp;page=1', false)
        ->assertDontSee('wire:click="viewAccess', false);
});

test('user view and edit are normal GET pages and update preserves an omitted password', function () {
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    $customer = User::factory()->create();
    $hash = $customer->password;
    $this->actingAs($admin)->get('/users/'.$customer->id)->assertOk()->assertSee('User Access Details');
    $this->get('/users/'.$customer->id.'/edit')->assertOk()->assertSee('Edit User');
    $this->patch('/users/'.$customer->id, ['name' => 'Updated Customer', 'email' => $customer->email])
        ->assertRedirect(route('users.show', $customer));
    expect($customer->fresh()->name)->toBe('Updated Customer');
    expect($customer->fresh()->password)->toBe($hash);
});

test('non admins cannot access any of the server rendered user actions', function () {
    $customer = User::factory()->create();
    $target = User::factory()->create();
    $this->actingAs($customer);
    foreach (['/users', '/users/create', '/users/'.$target->id, '/users/'.$target->id.'/edit'] as $url) {
        $this->get($url)->assertForbidden();
    }
    $this->patch('/users/'.$target->id, ['name' => 'Unauthorized'])->assertForbidden();
    $this->post('/users', [])->assertForbidden();
    $this->delete('/users/'.$target->id)->assertForbidden();
    expect($target->fresh()->name)->toBe($target->name);
});
