<?php

namespace Tests\Feature;

use App\Http\Requests\SosRequest\CancelSosRequestRequest;
use App\Http\Requests\SosRequest\StoreSosRequestRequest;
use App\Http\Requests\SosRequest\UpdateSosRequestRequest;
use App\Http\Requests\SosRequest\UpdateSosStatusRequest;
use App\Models\DisasterEvent;
use App\Models\Shelter;
use App\Models\SosRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class SosRequestAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_validasi_tambah_sos(): void
    {
        $rules = (new StoreSosRequestRequest)->rules();
        $valid = [
            'help_type' => 'medis',
            'people_count' => 3,
            'has_vulnerable' => false,
            'lat' => -6.99,
            'lng' => 107.62,
            'phone_number' => '081234567890',
            'note' => null,
        ];

        $this->assertTrue(Validator::make($valid, $rules)->passes());

        $invalid = [
            'help_type' => 'uang',
            'people_count' => 0,
            'has_vulnerable' => null,
            'lat' => 91,
            'lng' => null,
            'phone_number' => '12345',
            'note' => str_repeat('a', 1001),
        ];

        $this->assertEqualsCanonicalizing(
            array_keys($invalid),
            Validator::make($invalid, $rules)->errors()->keys(),
        );
    }

    public function test_ubah_sos_hanya_menerima_jumlah_orang_keterangan_dan_lokasi(): void
    {
        $validated = Validator::make([
            'people_count' => 5,
            'note' => 'Air naik',
            'lat' => -6.9,
            'lng' => 107.6,
            'help_type' => 'medis',
            'status' => 'selesai',
        ], (new UpdateSosRequestRequest)->rules())->validate();

        $this->assertEqualsCanonicalizing(['people_count', 'note', 'lat', 'lng'], array_keys($validated));
    }

    public function test_validasi_alasan_batal_dan_status_tindak_lanjut(): void
    {
        $cancel = (new CancelSosRequestRequest)->rules();
        $status = (new UpdateSosStatusRequest)->rules();

        $this->assertTrue(Validator::make(['cancel_reason' => ''], $cancel)->fails());
        $this->assertTrue(Validator::make(['cancel_reason' => str_repeat('a', 256)], $cancel)->fails());
        $this->assertTrue(Validator::make(['cancel_reason' => 'Sudah aman'], $cancel)->passes());

        foreach (['baru' => false, 'ditangani' => true, 'selesai' => true, 'dibatalkan' => false] as $value => $passes) {
            $this->assertSame($passes, Validator::make(['status' => $value], $status)->passes(), $value);
        }
    }

    public function test_hanya_warga_yang_dapat_membuat_sos(): void
    {
        foreach (['warga' => true, 'koordinator' => false, 'admin' => false, 'relawan' => false] as $role => $allowed) {
            $this->assertSame($allowed, $this->user($role)->can('create', SosRequest::class), $role);
        }

        $this->assertTrue($this->user('koordinator')->can('viewAny', SosRequest::class));
        $this->assertFalse($this->user('relawan')->can('viewAny', SosRequest::class));
    }

    public function test_pemohon_hanya_dapat_mengubah_dan_membatalkan_sos_berstatus_baru(): void
    {
        $owner = $this->user('warga');
        $other = $this->user('warga');

        foreach (['baru' => true, 'ditangani' => false, 'selesai' => false, 'dibatalkan' => false] as $status => $allowed) {
            $sos = SosRequest::factory()->create(['requester_id' => $owner->id, 'status' => $status]);

            $this->assertTrue($owner->can('view', $sos));
            $this->assertSame($allowed, $owner->can('update', $sos), $status);
            $this->assertSame($allowed, $owner->can('cancel', $sos), $status);
            $this->assertFalse($owner->can('delete', $sos));
            $this->assertFalse($owner->can('updateStatus', $sos));

            foreach (['view', 'update', 'cancel'] as $ability) {
                $this->assertFalse($other->can($ability, $sos), $ability);
            }
        }
    }

    public function test_koordinator_hanya_menindaklanjuti_sos_pada_kejadiannya(): void
    {
        $event = DisasterEvent::factory()->create();
        $coordinator = $this->user('koordinator');
        $outsider = $this->user('koordinator');
        Shelter::create([
            'disaster_event_id' => $event->id,
            'coordinator_id' => $coordinator->id,
            'name' => 'Posko A',
            'address' => 'Alamat A',
            'lat' => -6.9,
            'lng' => 107.6,
            'capacity' => 100,
            'occupancy' => 0,
            'contact' => '08123',
            'status' => 'aktif',
        ]);

        $sos = SosRequest::factory()->create(['disaster_event_id' => $event->id]);
        $this->assertTrue($coordinator->can('view', $sos));
        $this->assertTrue($coordinator->can('updateStatus', $sos));
        $this->assertFalse($coordinator->can('update', $sos));
        $this->assertFalse($outsider->can('view', $sos));
        $this->assertFalse($outsider->can('updateStatus', $sos));

        $unlinked = SosRequest::factory()->create(['disaster_event_id' => null]);
        $this->assertTrue($outsider->can('view', $unlinked));
        $this->assertTrue($outsider->can('updateStatus', $unlinked));

        $completed = SosRequest::factory()->completed()->create(['disaster_event_id' => $event->id]);
        $this->assertTrue($coordinator->can('view', $completed));
        $this->assertFalse($coordinator->can('updateStatus', $completed));
    }

    public function test_sos_dibatalkan_tersembunyi_dari_koordinator_tetapi_terlihat_admin(): void
    {
        $sos = SosRequest::factory()->cancelled()->create();

        $this->assertFalse($this->user('koordinator')->can('view', $sos));
        $this->assertFalse($this->user('koordinator')->can('updateStatus', $sos));
        $this->assertTrue($this->user('admin')->can('view', $sos));
        $this->assertFalse($this->user('admin')->can('updateStatus', $sos));
    }

    public function test_urutan_status_tindak_lanjut_koordinator(): void
    {
        $this->assertSame(['ditangani', 'selesai'], SosRequest::factory()->make()->nextStatusesForCoordinator());
        $this->assertSame(['selesai'], SosRequest::factory()->handled()->make()->nextStatusesForCoordinator());
        $this->assertSame([], SosRequest::factory()->completed()->make()->nextStatusesForCoordinator());
        $this->assertSame([], SosRequest::factory()->cancelled()->make()->nextStatusesForCoordinator());
    }

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }
}
