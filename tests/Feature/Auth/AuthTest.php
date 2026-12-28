<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
    }

    private function user(string $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->assignRole($role);

        return $user;
    }

    private function registration(array $override = []): array
    {
        return $override + [
            'name' => 'Rahim', 'email' => 'rahim@example.test', 'country_code' => 'BD', 'account_type' => 'worker',
            'password' => 'secret123', 'password_confirmation' => 'secret123', 'terms' => '1',
        ];
    }

    public function test_guest_pages_load(): void
    {
        foreach (['/login', '/register', '/forgot-password'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_registration_creates_a_worker_and_records_the_referrer(): void
    {
        $referrer = $this->user('worker');

        $this->post('/register', $this->registration(['ref' => $referrer->referral_code]))
            ->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'rahim@example.test')->firstOrFail();
        $this->assertTrue($user->hasRole('worker'));
        $this->assertSame($referrer->id, $user->referralReceived->referrer_id);
    }

    public function test_nobody_can_register_as_staff(): void
    {
        $this->post('/register', $this->registration(['account_type' => 'super-admin']))
            ->assertSessionHasErrors('account_type');
        $this->assertGuest();
    }

    public function test_banned_users_cannot_log_in(): void
    {
        $user = $this->user('worker');
        $user->forceFill(['status' => 'banned'])->save();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        foreach (range(1, 5) as $i) {
            $this->post('/login', ['email' => 'x@example.test', 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => 'x@example.test', 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_roles_are_kept_apart(): void
    {
        $this->actingAs($this->user('worker'))->get('/panel/jobs')->assertForbidden();
        $this->get('/panel/users')->assertForbidden();
        $this->actingAs($this->user('client'))->get('/panel/jobs')->assertOk();
        $this->actingAs($this->user('super-admin'))->get('/panel/users')->assertOk();
        $this->get('/panel/jobs')->assertForbidden();
    }
}
