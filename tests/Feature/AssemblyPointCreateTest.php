<?php

namespace Tests\Feature;

use App\Livewire\Admin\AssemblyPointManagement;
use App\Models\AssemblyPoint;
use App\Models\DisasterEvent;
use App\Models\Shelter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AssemblyPointCreateTest extends TestCase
{
    use RefreshDatabase;

    private function koordinator(): User
    {
        return User::factory()->create(['role' => 'koordinator']);
    }

    private function validInput(DisasterEvent $event, array $override = []): array
    {
        return array_merge([
            'disaster_event_id' => $event->id,
            'name' => 'Lapangan Utama',
            'place_type' => 'lapangan',
            'lat' => -6.9,
            'lng' => 107.6,
            'capacity' => 200,
            'access_note' => 'Masuk lewat gerbang barat',
        ], $override);
    }

    private function fill($component, array $input)
    {
        foreach ($input as $key => $value) {
            $component->set($key, $value);
        }

        return $component;
    }

    public function test_koordinator_can_create_assembly_point_and_activity_is_logged(): void
    {
        $user = $this->koordinator();
        $event = DisasterEvent::factory()->create(['status' => 'aktif']);

        $this->actingAs($user);
        $component = Livewire::test(AssemblyPointManagement::class);
        $this->fill($component, $this->validInput($event))->call('store')->assertHasNoErrors();

        $point = AssemblyPoint::firstOrFail();
        $this->assertSame($user->id, $point->coordinator_id);
        $this->assertSame('aktif', $point->status);
        $this->assertSame(200, $point->capacity);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'subject_id' => $point->id,
            'action' => 'titik_kumpul_ditambahkan',
        ]);
    }

    public function test_validation_rejects_invalid_input(): void
    {
        $this->actingAs($this->koordinator());
        $event = DisasterEvent::factory()->create(['status' => 'aktif']);

        $component = Livewire::test(AssemblyPointManagement::class);
        $this->fill($component, $this->validInput($event, ['name' => '', 'capacity' => 0, 'place_type' => 'kolam', 'lat' => 120]))
            ->call('store')
            ->assertHasErrors(['name', 'capacity', 'place_type', 'lat']);

        $this->assertSame(0, AssemblyPoint::count());
    }

    public function test_event_must_be_active(): void
    {
        $this->actingAs($this->koordinator());
        $event = DisasterEvent::factory()->create(['status' => 'selesai']);

        $component = Livewire::test(AssemblyPointManagement::class);
        $this->fill($component, $this->validInput($event))->call('store')->assertHasErrors(['disaster_event_id']);
    }

    public function test_destination_shelter_must_be_in_same_event(): void
    {
        $this->actingAs($this->koordinator());
        $event = DisasterEvent::factory()->create(['status' => 'aktif']);
        $otherShelter = Shelter::factory()->create();

        $component = Livewire::test(AssemblyPointManagement::class);
        $this->fill($component, $this->validInput($event, ['shelter_id' => (string) $otherShelter->id]))
            ->call('store')
            ->assertHasErrors(['shelter_id']);
    }

    public function test_only_koordinator_can_open_page(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);

        $this->actingAs($warga)->get(route('admin.assembly-points'))->assertForbidden();
        $this->actingAs($this->koordinator())->get(route('admin.assembly-points'))->assertOk()->assertSee('Titik Kumpul Evakuasi');
    }

    public function test_list_only_shows_own_points_and_policy_blocks_other_koordinator(): void
    {
        $owner = $this->koordinator();
        $other = $this->koordinator();
        $mine = AssemblyPoint::factory()->create(['coordinator_id' => $owner->id, 'name' => 'Titik Milik Saya']);
        AssemblyPoint::factory()->create(['coordinator_id' => $other->id, 'name' => 'Titik Milik Orang Lain']);

        $this->actingAs($owner);
        Livewire::test(AssemblyPointManagement::class)
            ->assertSee('Titik Milik Saya')
            ->assertDontSee('Titik Milik Orang Lain');

        $this->assertTrue($owner->can('update', $mine));
        $this->assertFalse($other->can('update', $mine));
        $this->assertFalse($other->can('delete', $mine));
    }
}
