<?php

use App\Models\User;

test('guest can access dashboard', function () {
    $response = $this->get('/');
    $response->assertStatus(200);
});

test('guest is redirected to login when accessing import', function () {
    $response = $this->get('/import');
    $response->assertRedirect('/login');
});

test('viewer role gets 403 forbidden on import page', function () {
    $viewer = User::factory()->create(['role' => 'viewer']);
    
    $response = $this->actingAs($viewer)->get('/import');
    $response->assertStatus(403);
});

test('operator role can access import page', function () {
    $operator = User::factory()->create(['role' => 'operator']);
    
    $response = $this->actingAs($operator)->get('/import');
    $response->assertStatus(200);
});

test('admin role can access import page', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    
    $response = $this->actingAs($admin)->get('/import');
    $response->assertStatus(200);
});
