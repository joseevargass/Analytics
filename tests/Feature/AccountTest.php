<?php

namespace Tests\Feature;

use App\Enums\AnalyticKey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_login_and_logout(): void
    {
        $this->get('/registro')->assertOk();

        $this->post('/registro', [
            'name' => 'Ana', 'email' => 'ana@example.com',
            'password' => 'secreto-123', 'password_confirmation' => 'secreto-123',
            'is_admin' => 1,
        ])->assertRedirect('/');

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->is_admin);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'mala'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'secreto-123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        foreach ([AnalyticKey::UserRegistered, AnalyticKey::UserLogout, AnalyticKey::UserLogin] as $key) {
            $this->assertDatabaseHas('analytics', ['key' => $key->value, 'user_id' => $user->id]);
        }
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $i) {
            $this->post('/login', ['email' => $user->email, 'password' => 'mala']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_updates_data_and_needs_password_to_change_email(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->get('/cuenta')->assertOk();

        $this->put('/cuenta', ['name' => 'Nuevo', 'email' => $user->email, 'city' => 'Madrid'])->assertSessionHasNoErrors();
        $this->assertSame('Madrid', $user->refresh()->city);

        $this->put('/cuenta', ['name' => 'Nuevo', 'email' => 'otro@example.com'])->assertSessionHasErrors('current_password');
        $this->put('/cuenta', ['name' => 'Nuevo', 'email' => 'otro@example.com', 'current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertSame('otro@example.com', $user->refresh()->email);
    }

    public function test_user_changes_password_and_stays_logged_in(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->put('/cuenta/password', [
            'current_password' => 'password', 'password' => 'nueva-clave-1', 'password_confirmation' => 'nueva-clave-1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('nueva-clave-1', $user->refresh()->password));
        $this->get('/cuenta')->assertOk();
    }

    public function test_account_deletion_requires_password(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->delete('/cuenta', ['password' => 'mala'])->assertSessionHasErrorsIn('deletion', 'password');
        $this->assertModelExists($user);

        $this->delete('/cuenta', ['password' => 'password'])->assertRedirect('/');
        $this->assertGuest();
        $this->assertModelMissing($user);
        $this->assertDatabaseHas('analytics', ['key' => AnalyticKey::UserDeleted->value, 'user_id' => null]);
    }
}
