<?php

namespace Tests\Feature;

use App\Models\AssemblyPoint;
use App\Models\DisasterEvent;
use App\Models\Shelter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssemblyPointModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_factory_creates_assembly_point_with_relations(): void
    {
        $shelter = Shelter::factory()->create();
        $point = AssemblyPoint::factory()->create([
            'disaster_event_id' => $shelter->disaster_event_id,
            'shelter_id' => $shelter->id,
        ]);

        $this->assertSame('aktif', $point->status);
        $this->assertTrue($point->shelter->is($shelter));
        $this->assertTrue($shelter->assemblyPoints->first()->is($point));
        $this->assertTrue($point->disasterEvent->assemblyPoints->first()->is($point));
    }

    public function test_unsafe_state_and_labels(): void
    {
        $point = AssemblyPoint::factory()->unsafe()->create(['place_type' => 'dataran_tinggi']);

        $this->assertSame('Tidak Aman', $point->status_label);
        $this->assertSame('Dataran Tinggi', $point->place_type_label);
        $this->assertSame(0, AssemblyPoint::safe()->count());
    }

    public function test_visible_scope_hides_points_of_finished_events(): void
    {
        $aktif = DisasterEvent::factory()->create(['status' => 'aktif']);
        $selesai = DisasterEvent::factory()->create(['status' => 'selesai']);
        $tampil = AssemblyPoint::factory()->create(['disaster_event_id' => $aktif->id]);
        AssemblyPoint::factory()->create(['disaster_event_id' => $selesai->id]);

        $this->assertSame([$tampil->id], AssemblyPoint::visible()->pluck('id')->all());
    }
}
