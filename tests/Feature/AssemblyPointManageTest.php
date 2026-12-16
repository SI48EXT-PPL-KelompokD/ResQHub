<?php

namespace Tests\Feature;

use App\Livewire\Admin\AssemblyPointManagement;
use App\Livewire\Public\ShelterSearch;
use App\Models\AssemblyPoint;
use App\Models\DisasterEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AssemblyPointManageTest extends TestCase
{
    use RefreshDatabase;

    private function ownedPoint(array $attributes = []): AssemblyPoint
    {
        $user = User::factory()->create(['role' => 'koordinator']);
        $this->actingAs($user);

        return AssemblyPoint::factory()->create($attributes + [
            'coordinator_id' => $user->id,
            'disaster_event_id' => DisasterEvent::factory()->create(['status' => 'aktif'])->id,
            'shelter_id' => null,
        ]);
    }

    public function test_owner_can_update_data_and_status(): void
    {
        $point = $this->ownedPoint();

        Livewire::test(AssemblyPointManagement::class)
            ->call('openEditModal', $point->id)
            ->assertSet('name', $point->name)
            ->set('name', 'Nama Baru')
            ->set('status', 'tidak_aman')
            ->call('update')
            ->assertHasNoErrors();

        $this->assertSame('Nama Baru', $point->refresh()->name);
        $this->assertSame('tidak_aman', $point->status);
        $this->assertDatabaseHas('activity_logs', ['subject_id' => $point->id, 'action' => 'titik_kumpul_diubah']);
    }

    public function test_update_rejects_invalid_status_and_capacity(): void
    {
        $point = $this->ownedPoint();

        Livewire::test(AssemblyPointManagement::class)
            ->call('openEditModal', $point->id)
            ->set('status', 'rusak')
            ->set('capacity', 0)
            ->call('update')
            ->assertHasErrors(['status', 'capacity']);
    }

    public function test_owner_can_delete_after_confirmation(): void
    {
        $point = $this->ownedPoint();

        Livewire::test(AssemblyPointManagement::class)
            ->call('confirmDelete', $point->id)
            ->assertSee('Hapus Titik Kumpul?')
            ->call('delete');

        $this->assertModelMissing($point);
        $this->assertDatabaseHas('activity_logs', ['subject_id' => $point->id, 'action' => 'titik_kumpul_dihapus']);
    }

    public function test_other_koordinator_cannot_edit_or_delete(): void
    {
        $point = $this->ownedPoint();
        $this->actingAs(User::factory()->create(['role' => 'koordinator']));

        Livewire::test(AssemblyPointManagement::class)->call('openEditModal', $point->id)->assertForbidden();
        Livewire::test(AssemblyPointManagement::class)->call('confirmDelete', $point->id)->assertForbidden();
        Livewire::test(AssemblyPointManagement::class)->set('deletingId', $point->id)->call('delete')->assertForbidden();
        Livewire::test(AssemblyPointManagement::class)->set('editingId', $point->id)->call('update')->assertForbidden();

        $this->assertModelExists($point);
    }

    public function test_public_map_hides_finished_events_and_suggests_safe_alternative(): void
    {
        $event = DisasterEvent::factory()->create(['status' => 'aktif']);
        $finished = DisasterEvent::factory()->create(['status' => 'selesai']);
        AssemblyPoint::factory()->create(['disaster_event_id' => $event->id, 'name' => 'Titik Bahaya', 'status' => 'tidak_aman', 'lat' => -6.90, 'lng' => 107.60]);
        AssemblyPoint::factory()->create(['disaster_event_id' => $event->id, 'name' => 'Titik Aman', 'status' => 'aktif', 'lat' => -6.91, 'lng' => 107.61]);
        AssemblyPoint::factory()->create(['disaster_event_id' => $finished->id, 'name' => 'Titik Lama']);

        Livewire::test(ShelterSearch::class)
            ->assertSee('Titik Kumpul Terdekat')
            ->assertSee('Gunakan titik aman terdekat: Titik Aman.')
            ->assertDontSee('Titik Lama');
    }

    public function test_public_points_are_sorted_by_distance(): void
    {
        $event = DisasterEvent::factory()->create(['status' => 'aktif']);
        AssemblyPoint::factory()->create(['disaster_event_id' => $event->id, 'name' => 'Titik Jauh', 'lat' => -7.50, 'lng' => 108.20]);
        AssemblyPoint::factory()->create(['disaster_event_id' => $event->id, 'name' => 'Titik Dekat', 'lat' => -6.92, 'lng' => 107.62]);

        Livewire::test(ShelterSearch::class)
            ->call('setUserLocation', -6.92, 107.62)
            ->assertSeeInOrder(['Titik Dekat', 'Titik Jauh'])
            ->set('radiusFilter', '5')
            ->assertSee('Titik Dekat')
            ->assertDontSee('Titik Jauh');
    }
}
