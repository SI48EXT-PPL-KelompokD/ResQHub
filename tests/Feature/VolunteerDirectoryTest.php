<?php

namespace Tests\Feature;

use App\Livewire\Volunteer\VolunteerDirectory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VolunteerDirectoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function koordinator(): User
    {
        return User::where('email', 'koordinator.budi@resqhub.id')->firstOrFail();
    }

    public function test_koordinator_dapat_membuka_daftar_relawan(): void
    {
        $this->actingAs($this->koordinator())
            ->get('/admin/volunteers')
            ->assertStatus(200)
            ->assertSee('Daftar Relawan')
            ->assertSee('Rian Hidayat')
            ->assertSee('Agus Kurniawan')
            ->assertSee('dr. Hendra Pratama');
    }

    public function test_admin_dapat_membuka_daftar_relawan(): void
    {
        $admin = User::where('email', 'admin@resqhub.id')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/volunteers')
            ->assertStatus(200)
            ->assertSee('Daftar Relawan');
    }

    public function test_daftar_relawan_disaring_berdasarkan_keahlian(): void
    {
        $this->actingAs($this->koordinator());

        Livewire::test(VolunteerDirectory::class)
            ->assertSee('Rian Hidayat')
            ->assertSee('Agus Kurniawan')
            ->set('skillFilter', 1) // Evakuasi & SAR
            ->assertSee('Rian Hidayat')
            ->assertDontSee('Agus Kurniawan');
    }

    public function test_daftar_relawan_disaring_berdasarkan_wilayah(): void
    {
        $this->actingAs($this->koordinator());

        Livewire::test(VolunteerDirectory::class)
            ->set('regencyFilter', 'Kota Bandung')
            ->assertSee('Agus Kurniawan')
            ->assertDontSee('Rian Hidayat');
    }

    public function test_filter_daftar_relawan_dapat_direset(): void
    {
        $this->actingAs($this->koordinator());

        Livewire::test(VolunteerDirectory::class)
            ->set('skillFilter', 1)
            ->assertDontSee('Agus Kurniawan')
            ->call('resetFilters')
            ->assertSet('skillFilter', null)
            ->assertSet('regencyFilter', '')
            ->assertSee('Agus Kurniawan')
            ->assertSee('Rian Hidayat');
    }

    public function test_relawan_tidak_dapat_membuka_daftar_relawan(): void
    {
        $relawan = User::where('email', 'relawan.rian@resqhub.id')->firstOrFail();

        $this->actingAs($relawan)
            ->get('/admin/volunteers')
            ->assertStatus(403);
    }
}
