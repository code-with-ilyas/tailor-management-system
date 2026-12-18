<?php

use App\Providers\RouteServiceProvider;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    // Public registration creates a customer-role account, which lands on
    // the storefront home — never the staff dashboard.
    $response->assertRedirect(route('home'));
    $this->assertDatabaseHas('users', ['email' => 'test@example.com', 'role' => 'customer']);
});
