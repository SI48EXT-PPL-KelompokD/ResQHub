<?php

namespace Tests\Feature;

use App\Models\DisasterEvent;
use App\Models\SosRequest;
use App\Models\User;
use App\Models\VolunteerTask;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SosRequestModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_tabel_sos_requests_memiliki_kolom_yang_dibutuhkan(): void
    {
        $this->assertTrue(Schema::hasColumns('sos_requests', [
            'requester_id',
            'disaster_event_id',
            'help_type',
            'people_count',
            'has_vulnerable',
            'lat',
            'lng',
            'phone_number',
            'note',
            'status',
            'cancel_reason',
        ]));
    }

    public function test_factory_membuat_sos_berstatus_baru_milik_warga(): void
    {
        $sos = SosRequest::factory()->create()->refresh();

        $this->assertSame(SosRequest::STATUS_NEW, $sos->status);
        $this->assertTrue($sos->isNew());
        $this->assertTrue($sos->isOpen());
        $this->assertTrue($sos->requester->isWarga());
        $this->assertNull($sos->disaster_event_id);
        $this->assertNull($sos->cancel_reason);
    }

    public function test_cast_atribut(): void
    {
        $sos = SosRequest::factory()->vulnerable()->create(['people_count' => 4])->refresh();

        $this->assertIsFloat($sos->lat);
        $this->assertIsFloat($sos->lng);
        $this->assertSame(4, $sos->people_count);
        $this->assertTrue($sos->has_vulnerable);
    }

    public function test_status_bawaan_tabel_adalah_baru(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);

        $sos = SosRequest::create([
            'requester_id' => $warga->id,
            'help_type' => SosRequest::HELP_MEDICAL,
            'lat' => -6.99,
            'lng' => 107.62,
        ])->refresh();

        $this->assertSame(SosRequest::STATUS_NEW, $sos->status);
        $this->assertSame(1, $sos->people_count);
        $this->assertFalse($sos->has_vulnerable);
    }

    public function test_relasi_pemohon_dan_kejadian_bencana(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $event = DisasterEvent::factory()->create();

        $sos = SosRequest::factory()->create([
            'requester_id' => $warga->id,
            'disaster_event_id' => $event->id,
        ]);
        SosRequest::factory()->create(['disaster_event_id' => $event->id]);

        $this->assertTrue($sos->requester->is($warga));
        $this->assertTrue($sos->disasterEvent->is($event));
        $this->assertCount(2, $event->sosRequests);
    }

    public function test_kejadian_dihapus_tidak_menghapus_sos(): void
    {
        $event = DisasterEvent::factory()->create();
        $sos = SosRequest::factory()->create(['disaster_event_id' => $event->id]);

        $event->delete();

        $this->assertNull($sos->refresh()->disaster_event_id);
    }

    public function test_relasi_tugas_relawan_memakai_kunci_sos_request_id(): void
    {
        $relasi = (new SosRequest)->volunteerTasks();

        $this->assertInstanceOf(HasMany::class, $relasi);
        $this->assertInstanceOf(VolunteerTask::class, $relasi->getRelated());
        $this->assertSame('sos_request_id', $relasi->getForeignKeyName());
    }

    public function test_state_factory_untuk_tiap_status(): void
    {
        $ditangani = SosRequest::factory()->handled()->create();
        $selesai = SosRequest::factory()->completed()->create();
        $batal = SosRequest::factory()->cancelled()->create();

        $this->assertTrue($ditangani->isHandled());
        $this->assertTrue($ditangani->isOpen());
        $this->assertFalse($ditangani->isNew());

        $this->assertSame(SosRequest::STATUS_COMPLETED, $selesai->status);
        $this->assertFalse($selesai->isOpen());

        $this->assertTrue($batal->isCancelled());
        $this->assertFalse($batal->isOpen());
        $this->assertNotEmpty($batal->cancel_reason);
    }

    public function test_scope_milik_pemohon_terbuka_dan_tidak_dibatalkan(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);

        $baru = SosRequest::factory()->create(['requester_id' => $warga->id]);
        $ditangani = SosRequest::factory()->handled()->create();
        $selesai = SosRequest::factory()->completed()->create();
        $batal = SosRequest::factory()->cancelled()->create(['requester_id' => $warga->id]);

        $this->assertEqualsCanonicalizing(
            [$baru->id, $batal->id],
            SosRequest::ownedBy($warga->id)->pluck('id')->all(),
        );
        $this->assertEqualsCanonicalizing(
            [$baru->id, $ditangani->id],
            SosRequest::open()->pluck('id')->all(),
        );
        $this->assertEqualsCanonicalizing(
            [$baru->id, $ditangani->id, $selesai->id],
            SosRequest::notCancelled()->pluck('id')->all(),
        );
        $this->assertDatabaseHas('sos_requests', ['id' => $batal->id, 'status' => SosRequest::STATUS_CANCELLED]);
    }

    public function test_label_jenis_bantuan_dan_status(): void
    {
        $sos = SosRequest::factory()->make([
            'help_type' => SosRequest::HELP_FOOD,
            'status' => SosRequest::STATUS_HANDLED,
        ]);

        $this->assertSame('Pangan/Air', $sos->help_type_label);
        $this->assertSame('Ditangani', $sos->status_label);
        $this->assertSame(SosRequest::HELP_TYPES, array_keys(SosRequest::helpTypeLabels()));
        $this->assertCount(4, SosRequest::statusLabels());
    }
}
