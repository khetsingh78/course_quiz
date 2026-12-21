<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('returns users in server-side DataTables pages', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    User::factory()->count(25)->create();

    $response = $this->actingAs($admin)->getJson(route('admin.users.data', [
        'draw' => 1,
        'start' => 0,
        'length' => 10,
    ]));

    $response
        ->assertOk()
        ->assertJsonPath('recordsTotal', 26)
        ->assertJsonPath('recordsFiltered', 26)
        ->assertJsonCount(10, 'data');
});
