<?php

namespace Tests\Feature;

use Database\Seeders\WhCartSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OwnerAccessTest extends TestCase
{
    public function test_owner_can_login_and_open_dashboard(): void
    {
        $owner = $this->makeUser(['email' => 'owner@demo.test']);

        $this->post('/login', ['email' => 'owner@demo.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($owner);
        $this->get('/dashboard')->assertOk();
    }

    public function test_branch_cashier_cannot_login(): void
    {
        $this->makeUser(['email' => 'kasir@demo.test', 'branch_name' => 'Cabang Utama']);

        $this->post('/login', ['email' => 'kasir@demo.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_owner_cannot_login(): void
    {
        $this->makeUser(['email' => 'off@demo.test', 'is_active' => false]);

        $this->post('/login', ['email' => 'off@demo.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_cashier_with_existing_session_is_blocked_by_middleware(): void
    {
        $cashier = $this->makeUser(['branch_name' => 'Cabang 2']);

        $this->actingAs($cashier)->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_dangerous_breeze_routes_are_gone(): void
    {
        foreach (['register', 'forgot-password', 'profile'] as $uri) {
            $this->get("/$uri")->assertNotFound();
        }
        $this->post('/register')->assertNotFound();
    }

    public function test_login_never_writes_to_users_table(): void
    {
        $this->makeUser(['email' => 'owner@demo.test']);
        $before = DB::table('users')->first();

        $this->post('/login', ['email' => 'owner@demo.test', 'password' => 'password', 'remember' => 'on']);
        $this->post('/logout');

        $this->assertEquals($before, DB::table('users')->first());
    }

    public function test_cart_seeder_maps_g1_to_g4_and_is_idempotent(): void
    {
        foreach ([1 => null, 2 => 'Cabang Utama', 3 => 'Cabang 2', 4 => 'Cabang 3', 5 => 'Cabang 4'] as $id => $branch) {
            $this->makeUser(['id' => $id, 'email' => "e$id@demo.test", 'branch_name' => $branch]);
        }
        $this->artisan('migrate');

        $this->seed(WhCartSeeder::class);
        $this->seed(WhCartSeeder::class);

        $this->assertSame(
            ['G1:2:30.00', 'G2:3:25.00', 'G3:4:25.00', 'G4:5:20.00'],
            DB::table('wh_carts')->orderBy('code')->get()
                ->map(fn ($c) => "$c->code:$c->user_id:".number_format($c->daily_quota_kg, 2, '.', ''))->all()
        );
        $this->assertSame(5, DB::table('users')->count());
    }

    public function test_cart_seeder_fails_clearly_when_pos_users_missing(): void
    {
        $this->artisan('migrate');
        $this->expectExceptionMessage('User cabang POS tidak ditemukan');
        $this->seed(WhCartSeeder::class);
    }
}
