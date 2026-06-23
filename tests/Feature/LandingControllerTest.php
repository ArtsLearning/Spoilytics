<?php

use App\Models\User;

it('shows the landing page for guests', function () {
    $this->get('/')
        ->assertStatus(200)
        ->assertViewIs('landing');
});

it('redirects authenticated users to dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/')
        ->assertRedirect(route('dashboard'));
});
