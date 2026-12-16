<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Masuk ke akun Anda');
    }

    public function test_staging_login_displays_a_working_demo_account_for_each_role(): void
    {
        $this->app->instance('env', 'staging');

        $response = $this->get('/login')->assertOk()->assertSeeText('Akun demo');
        $accounts = [
            'Admin' => 'admin@resqhub.id',
            'Koordinator' => 'koordinator.budi@resqhub.id',
            'Nakes' => 'nakes.hendra@resqhub.id',
            'Relawan' => 'relawan.rian@resqhub.id',
            'Donatur' => 'donatur.anisa@resqhub.id',
            'Warga' => 'warga.ahmad@resqhub.id',
        ];

        foreach ($accounts as $role => $email) {
            $response->assertSeeText($role)->assertSeeText($email);
            $user = User::where('email', $email)->firstOrFail();
            $this->assertSame(strtolower($role), $user->role);
            $this->post('/login', [
                '_token' => session()->token(),
                'login' => $email,
                'password' => 'password',
            ])->assertRedirect();
            $this->assertAuthenticatedAs($user);
            $this->post('/logout', ['_token' => session()->token()])->assertRedirect();
        }
    }

    public function test_production_login_hides_the_demo_account_selector(): void
    {
        $this->app->instance('env', 'production');

        $this->get('/login')->assertOk()->assertDontSeeText('Akun demo')->assertDontSee('@resqhub.id');
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(200);
        $response->assertSee('Daftar sebagai apa?');
        $response->assertDontSee('Admin Pusdalops</span>', false);
    }

    public function test_admin_can_access_dashboard_and_user_management(): void
    {
        $admin = User::where('role', 'admin')->first();

        $response = $this->actingAs($admin)->get('/admin/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Manajemen Pengguna');

        $usersResponse = $this->actingAs($admin)->get('/admin/users');
        $usersResponse->assertStatus(200);
    }

    public function test_relawan_can_access_dashboard_with_proper_sidebar(): void
    {
        $relawan = User::where('role', 'relawan')->first();

        $response = $this->actingAs($relawan)->get('/admin/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Tugas Saya');
        $response->assertDontSee('Modul G');
        $response->assertDontSee('Manajemen Pengguna');
    }

    public function test_warga_cannot_access_user_management(): void
    {
        $warga = User::where('role', 'warga')->first();

        $response = $this->actingAs($warga)->get('/admin/users');
        $response->assertStatus(403);
    }

    public function test_login_is_limited_after_repeated_failures(): void
    {
        $login = 'warga.ahmad@resqhub.id';

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['login' => $login, 'password' => 'salah']);
        }

        $this->post('/login', ['login' => $login, 'password' => 'password'])->assertSessionHasErrors('login');
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/login', ['login' => $login, 'password' => 'password']);
        $this->assertAuthenticated();
    }

    public function test_deactivated_account_is_logged_out_from_open_session(): void
    {
        $koordinator = User::where('role', 'koordinator')->first();
        $koordinator->update(['is_active' => false]);

        $this->actingAs($koordinator)->get('/admin/shelters')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_authenticated_user_accessing_login_redirects_to_dashboard(): void
    {
        $admin = User::where('role', 'admin')->first();
        $response = $this->actingAs($admin)->get('/login');
        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_authenticated_user_can_open_public_home_with_dashboard_link(): void
    {
        $admin = User::where('role', 'admin')->first();
        $response = $this->actingAs($admin)->get('/');
        $response->assertOk();
        $response->assertSee('Buka Dashboard');
    }
}
