<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('updates the username successfully', function () {
    $user = User::factory()->create(['name' => 'old_name']);

    $response = $this->actingAs($user)
        ->postJson(route('profile.username'), [
            'name' => 'new_name_123',
        ]);

    $response->assertStatus(200)
        ->assertJson(['success' => true, 'message' => 'Username berhasil diubah.']);

    expect($user->refresh()->name)->toBe('new_name_123');
});

it('fails to update username with invalid data', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->postJson(route('profile.username'), [
            'name' => 'ab', // min:3
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['name']);
});

it('updates the password successfully', function () {
    $user = User::factory()->create([
        'password' => Hash::make('old_password'),
    ]);

    $response = $this->actingAs($user)
        ->postJson(route('profile.password'), [
            'old_password' => 'old_password',
            'new_password' => 'new_password123',
            'new_password_confirmation' => 'new_password123',
        ]);

    $response->assertStatus(200)
        ->assertJson(['success' => true, 'message' => 'Password berhasil diubah.']);

    expect(Hash::check('new_password123', $user->refresh()->password))->toBeTrue();
});

it('fails to update password with wrong old password', function () {
    $user = User::factory()->create([
        'password' => Hash::make('old_password'),
    ]);

    $response = $this->actingAs($user)
        ->postJson(route('profile.password'), [
            'old_password' => 'wrong_password',
            'new_password' => 'new_password123',
            'new_password_confirmation' => 'new_password123',
        ]);

    $response->assertStatus(422)
        ->assertJson(['success' => false, 'message' => 'Password lama tidak sesuai.']);
});
