<?php

use App\Models\User;

test('authenticated users can visit the dashboard', function () {
    // 1. Creiamo un utente "finto" ma dicendogli esplicitamente di essere approvato!
    $user = User::factory()->create([
        'is_approved' => true,
    ]);

    $this->actingAs($user);

    $response = $this->get(route('dashboard'));

    $response->assertOk();
});
