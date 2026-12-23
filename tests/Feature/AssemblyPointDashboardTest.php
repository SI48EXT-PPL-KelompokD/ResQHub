<?php

namespace Tests\Feature;

use App\Livewire\Admin\Dashboard;
use App\Models\AssemblyPoint;
use App\Models\DisasterEvent;
use App\Models\Shelter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AssemblyPointDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_coordinator_sees_only_own_points_of_active_events(): void
    {
        $coordinator = User::factory()->create(['role' => 'koordinator']);
        $active = DisasterEvent::factory()->create(['status' => 'aktif']);
        $finished = DisasterEvent::factory()->create(['status' => 'selesai']);
        $shelter = Shelter::factory()->create([
            'coordinator_id' => $coordinator->id,
            'disaster_event_id' => $active->id,
            'name' => 'Posko Tujuan Uji',
        ]);

        AssemblyPoint::factory()->create([
            'coordinator_id' => $coordinator->id,
            'disaster_event_id' => $active->id,
            'shelter_id' => $shelter->id,
            'name' => 'Lapangan Milik Saya',
            'capacity' => 1500,
        ]);
        AssemblyPoint::factory()->create([
            'coordinator_id' => $coordinator->id,
            'disaster_event_id' => $finished->id,
            'name' => 'Lapangan Kejadian Selesai',
        ]);
        AssemblyPoint::factory()->create([
            'coordinator_id' => User::factory()->create(['role' => 'koordinator'])->id,
            'disaster_event_id' => $active->id,
            'name' => 'Lapangan Koordinator Lain',
        ]);

        Livewire::actingAs($coordinator)
            ->test(Dashboard::class)
            ->assertSee('Titik kumpul evakuasi')
            ->assertSee('Lapangan Milik Saya')
            ->assertSee('Kapasitas 1.500 jiwa · menuju Posko Tujuan Uji')
            ->assertDontSee('Lapangan Kejadian Selesai')
            ->assertDontSee('Lapangan Koordinator Lain');
    }

    public function test_unsafe_points_are_listed_first(): void
    {
        $coordinator = User::factory()->create(['role' => 'koordinator']);
        $attributes = [
            'coordinator_id' => $coordinator->id,
            'disaster_event_id' => DisasterEvent::factory()->create(['status' => 'aktif'])->id,
        ];

        AssemblyPoint::factory()->unsafe()->create($attributes + ['name' => 'Titik Terendam']);
        AssemblyPoint::factory()->create($attributes + ['name' => 'Titik Aman']);

        Livewire::actingAs($coordinator)
            ->test(Dashboard::class)
            ->assertSeeInOrder(['Titik Terendam', 'Tidak Aman', 'Titik Aman']);
    }

    public function test_coordinator_without_points_sees_empty_message(): void
    {
        Livewire::actingAs(User::factory()->create(['role' => 'koordinator']))
            ->test(Dashboard::class)
            ->assertSee('Belum ada titik kumpul pada kejadian aktif.');
    }

    public function test_widget_is_not_shown_to_other_roles(): void
    {
        Livewire::actingAs(User::factory()->create(['role' => 'admin']))
            ->test(Dashboard::class)
            ->assertDontSee('Kelola titik kumpul');
    }
}
