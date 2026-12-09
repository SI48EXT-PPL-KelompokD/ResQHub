<?php

namespace Tests\Feature;

use App\Models\DisasterEvent;
use App\Models\Shelter;
use App\Models\SosRequest;
use App\Models\User;
use App\Notifications\SosRequestCreatedNotification;
use App\Notifications\SosStatusUpdatedNotification;
use App\Services\SosRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SosCoordinatorFollowUpTest extends TestCase
{
    use RefreshDatabase;

    private SosRequestService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(SosRequestService::class);
    }

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function shelter(DisasterEvent $event, User $coordinator): Shelter
    {
        return Shelter::create([
            'disaster_event_id' => $event->id,
            'coordinator_id' => $coordinator->id,
            'name' => 'Posko '.$event->id.'-'.$coordinator->id,
            'address' => 'Alamat posko',
            'lat' => $event->lat,
            'lng' => $event->lng,
            'capacity' => 100,
            'occupancy' => 0,
            'contact' => '08123',
            'status' => 'aktif',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(float $lat, float $lng): array
    {
        return [
            'help_type' => SosRequest::HELP_EVACUATION,
            'people_count' => 3,
            'has_vulnerable' => false,
            'lat' => $lat,
            'lng' => $lng,
            'phone_number' => '081234567890',
            'note' => 'Air setinggi pinggang.',
        ];
    }

    public function test_sos_terkait_otomatis_ke_kejadian_aktif_terdekat(): void
    {
        $near = DisasterEvent::factory()->create(['lat' => -6.99, 'lng' => 107.62]);
        DisasterEvent::factory()->create(['lat' => -6.20, 'lng' => 106.82]);
        DisasterEvent::factory()->create(['lat' => -6.98, 'lng' => 107.61, 'status' => 'selesai']);

        $sos = $this->service->create($this->user('warga'), $this->payload(-6.97, 107.60));

        $this->assertSame($near->id, $sos->disaster_event_id);
    }

    public function test_jarak_di_bawah_satu_meter_dan_kejadian_di_titik_yang_sama(): void
    {
        DisasterEvent::factory()->create(['lat' => 0, 'lng' => 0.0000003]);
        $nearest = DisasterEvent::factory()->create(['lat' => 0, 'lng' => 0.0000001]);
        DisasterEvent::factory()->create(['lat' => 0, 'lng' => 0.0000001]);
        DisasterEvent::factory()->create(['lat' => 0, 'lng' => 0, 'status' => 'selesai']);

        $this->assertSame($nearest->id, $this->service->nearestActiveEventId(0, 0));
    }

    public function test_sos_tanpa_kejadian_aktif_tidak_terkait(): void
    {
        DisasterEvent::factory()->create(['status' => 'pemulihan']);

        $sos = $this->service->create($this->user('warga'), $this->payload(-6.97, 107.60));

        $this->assertNull($sos->disaster_event_id);
    }

    public function test_ubah_lokasi_mengaitkan_ulang_ke_kejadian_terdekat(): void
    {
        $bandung = DisasterEvent::factory()->create(['lat' => -6.99, 'lng' => 107.62]);
        $jakarta = DisasterEvent::factory()->create(['lat' => -6.20, 'lng' => 106.82]);
        $warga = $this->user('warga');

        $sos = $this->service->create($warga, $this->payload(-6.97, 107.60));
        $this->assertSame($bandung->id, $sos->disaster_event_id);

        $this->service->update($warga, $sos, ['lat' => -6.21, 'lng' => 106.83]);
        $this->assertSame($jakarta->id, $sos->fresh()->disaster_event_id);

        $this->service->update($warga, $sos->fresh(), ['note' => 'Sudah di lantai dua.']);
        $this->assertSame($jakarta->id, $sos->fresh()->disaster_event_id);
    }

    public function test_koordinator_kejadian_menerima_notifikasi_sos_baru(): void
    {
        Notification::fake();
        $event = DisasterEvent::factory()->create();
        $coordinator = $this->user('koordinator');
        $other = $this->user('koordinator');
        $this->shelter($event, $coordinator);
        $this->shelter($event, $coordinator);

        $sos = $this->service->create($this->user('warga'), $this->payload($event->lat, $event->lng));

        Notification::assertSentTo($coordinator, SosRequestCreatedNotification::class, function ($notification, $channels) use ($sos, $coordinator) {
            $data = $notification->toArray($coordinator);

            return $channels === ['database']
                && $data['sos_request_id'] === $sos->id
                && $data['type'] === 'sos_request_created';
        });
        Notification::assertSentToTimes($coordinator, SosRequestCreatedNotification::class, 1);
        Notification::assertNotSentTo($other, SosRequestCreatedNotification::class);
    }

    public function test_sos_tanpa_koordinator_kejadian_dikirim_ke_semua_koordinator(): void
    {
        Notification::fake();
        $event = DisasterEvent::factory()->create();
        $first = $this->user('koordinator');
        $second = $this->user('koordinator');
        $warga = $this->user('warga');

        $sos = $this->service->create($warga, $this->payload($event->lat, $event->lng));

        $this->assertSame($event->id, $sos->disaster_event_id);
        Notification::assertSentTo([$first, $second], SosRequestCreatedNotification::class);
        Notification::assertNotSentTo($warga, SosRequestCreatedNotification::class);
        $this->assertTrue($first->can('view', $sos));
        $this->assertTrue($second->can('updateStatus', $sos));
    }

    public function test_daftar_koordinator_hanya_kejadiannya_dan_urut_urgensi(): void
    {
        $event = DisasterEvent::factory()->create();
        $otherEvent = DisasterEvent::factory()->create(['lat' => -6.20, 'lng' => 106.82]);
        $coordinator = $this->user('koordinator');
        $this->shelter($event, $coordinator);
        $this->shelter($otherEvent, $this->user('koordinator'));

        $food = SosRequest::factory()->create(['disaster_event_id' => $event->id, 'help_type' => 'pangan', 'people_count' => 3, 'created_at' => now()->subHours(3)]);
        $medicalOld = SosRequest::factory()->create(['disaster_event_id' => $event->id, 'help_type' => 'medis', 'people_count' => 2, 'created_at' => now()->subHours(2)]);
        $medicalNew = SosRequest::factory()->create(['disaster_event_id' => $event->id, 'help_type' => 'medis', 'people_count' => 2, 'created_at' => now()->subHour()]);
        $vulnerable = SosRequest::factory()->vulnerable()->create(['disaster_event_id' => $event->id, 'help_type' => 'pangan', 'created_at' => now()]);
        $handled = SosRequest::factory()->handled()->vulnerable()->create(['disaster_event_id' => $event->id, 'help_type' => 'medis']);
        $unlinked = SosRequest::factory()->create(['disaster_event_id' => null, 'help_type' => 'pangan', 'people_count' => 3, 'created_at' => now()->subHours(4)]);
        SosRequest::factory()->cancelled()->create(['disaster_event_id' => $event->id]);
        SosRequest::factory()->create(['disaster_event_id' => $otherEvent->id]);

        $list = $this->service->listForCoordinator($coordinator)->getCollection();

        $this->assertSame(
            [$vulnerable->id, $medicalOld->id, $medicalNew->id, $unlinked->id, $food->id, $handled->id],
            $list->pluck('id')->all(),
        );

        foreach ($list as $sos) {
            $this->assertTrue($coordinator->can('view', $sos), 'SOS '.$sos->id.' tidak boleh tampil');
        }

        $admin = $this->service->listForCoordinator($this->user('admin'));
        $this->assertSame(7, $admin->total());

        $this->expectException(HttpException::class);
        $this->service->listForCoordinator($this->user('warga'));
    }

    public function test_koordinator_mengubah_status_dan_pemohon_diberi_tahu(): void
    {
        Notification::fake();
        $event = DisasterEvent::factory()->create();
        $coordinator = $this->user('koordinator');
        $this->shelter($event, $coordinator);
        $sos = SosRequest::factory()->create(['disaster_event_id' => $event->id]);

        $this->service->updateStatus($coordinator, $sos, SosRequest::STATUS_HANDLED);
        $this->assertSame(SosRequest::STATUS_HANDLED, $sos->fresh()->status);

        $this->service->updateStatus($coordinator, $sos->fresh(), SosRequest::STATUS_COMPLETED);
        $this->assertSame(SosRequest::STATUS_COMPLETED, $sos->fresh()->status);

        $this->assertDatabaseHas('activity_logs', [
            'subject_id' => $sos->id,
            'action' => 'sos_status_diubah',
            'user_id' => $coordinator->id,
        ]);
        $this->assertSame(2, $this->service->history($sos)->where('action', 'sos_status_diubah')->count());
        Notification::assertSentToTimes($sos->requester, SosStatusUpdatedNotification::class, 2);
    }

    public function test_status_tidak_boleh_mundur_atau_diubah_pihak_lain(): void
    {
        $event = DisasterEvent::factory()->create();
        $coordinator = $this->user('koordinator');
        $this->shelter($event, $coordinator);
        $handled = SosRequest::factory()->handled()->create(['disaster_event_id' => $event->id]);

        try {
            $this->service->updateStatus($coordinator, $handled, SosRequest::STATUS_HANDLED);
            $this->fail('Ditangani tidak boleh diubah menjadi Ditangani lagi.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        foreach (['koordinator', 'admin', 'warga'] as $role) {
            try {
                $this->service->updateStatus($this->user($role), $handled, SosRequest::STATUS_COMPLETED);
                $this->fail($role.' tidak boleh mengubah status.');
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        }

        $this->assertSame(SosRequest::STATUS_HANDLED, $handled->fresh()->status);
    }
}
