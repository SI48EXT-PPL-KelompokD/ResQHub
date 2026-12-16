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

/**
 * Feature test backend PBI-03 SOS: alur lengkap dan kasus tepi yang belum
 * dicakup SosRequestServiceTest dan SosCoordinatorFollowUpTest.
 */
class SosBackendFlowTest extends TestCase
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

    private function shelter(DisasterEvent $event, User $coordinator, string $name = 'Posko'): Shelter
    {
        return Shelter::create([
            'disaster_event_id' => $event->id,
            'coordinator_id' => $coordinator->id,
            'name' => $name.' '.$event->id.'-'.$coordinator->id,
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
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'help_type' => SosRequest::HELP_MEDICAL,
            'people_count' => 4,
            'has_vulnerable' => true,
            'lat' => -6.99,
            'lng' => 107.62,
            'phone_number' => '081234567890',
            'note' => 'Lansia sesak napas.',
            ...$overrides,
        ];
    }

    private function assertForbidden(callable $action, string $message): void
    {
        try {
            $action();
            $this->fail($message);
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode(), $message);
        }
    }

    public function test_alur_lengkap_sos_dari_warga_sampai_selesai_dengan_notifikasi_database(): void
    {
        $event = DisasterEvent::factory()->create(['lat' => -6.99, 'lng' => 107.62]);
        $coordinator = $this->user('koordinator');
        $this->shelter($event, $coordinator);
        $warga = $this->user('warga');

        $sos = $this->service->create($warga, $this->payload());

        $this->assertSame($event->id, $sos->disaster_event_id);
        $this->assertSame(1, $coordinator->notifications()->count());
        $this->assertSame('sos_request_created', $coordinator->notifications()->first()->data['type']);
        $this->assertSame($sos->id, $coordinator->notifications()->first()->data['sos_request_id']);

        $this->assertSame([$sos->id], $this->service->listForCoordinator($coordinator)->getCollection()->pluck('id')->all());

        $this->service->updateStatus($coordinator, $sos, SosRequest::STATUS_HANDLED);
        $this->service->updateStatus($coordinator, $sos->fresh(), SosRequest::STATUS_COMPLETED);

        $this->assertSame(SosRequest::STATUS_COMPLETED, $sos->fresh()->status);
        $this->assertSame(2, $warga->notifications()->count());
        $this->assertEqualsCanonicalizing(
            [SosRequest::STATUS_HANDLED, SosRequest::STATUS_COMPLETED],
            $warga->notifications()->get()->pluck('data.status')->all(),
        );

        $history = $this->service->history($sos);
        $this->assertSame(['sos_dibuat', 'sos_status_diubah', 'sos_status_diubah'], $history->pluck('action')->all());
        $this->assertEquals(['from' => 'baru', 'to' => 'ditangani'], $history[1]->changes);
        $this->assertEquals(['from' => 'ditangani', 'to' => 'selesai'], $history[2]->changes);
        $this->assertTrue($history[0]->user->is($warga));
        $this->assertTrue($history[2]->user->is($coordinator));

        // Setelah ditangani, warga tidak dapat lagi mengubah atau membatalkan.
        $this->assertForbidden(fn () => $this->service->update($warga, $sos->fresh(), ['people_count' => 9]), 'SOS selesai tidak boleh diubah.');
        $this->assertForbidden(fn () => $this->service->cancel($warga, $sos->fresh(), 'Salah tekan'), 'SOS selesai tidak boleh dibatalkan.');
    }

    public function test_tambah_sos_mengabaikan_kolom_di_luar_form(): void
    {
        Notification::fake();
        $warga = $this->user('warga');
        $other = $this->user('warga');
        $event = DisasterEvent::factory()->create(['lat' => -6.20, 'lng' => 106.82]);

        $sos = $this->service->create($warga, $this->payload([
            'status' => SosRequest::STATUS_COMPLETED,
            'requester_id' => $other->id,
            'disaster_event_id' => 999,
            'cancel_reason' => 'Disisipkan',
        ]));

        $sos->refresh();
        $this->assertSame(SosRequest::STATUS_NEW, $sos->status);
        $this->assertSame($warga->id, $sos->requester_id);
        $this->assertSame($event->id, $sos->disaster_event_id);
        $this->assertNull($sos->cancel_reason);
    }

    public function test_kejadian_yang_tidak_aktif_tidak_dipakai_untuk_auto_link(): void
    {
        Notification::fake();
        DisasterEvent::factory()->create(['lat' => -6.99, 'lng' => 107.62, 'status' => 'pemulihan']);
        DisasterEvent::factory()->create(['lat' => -6.991, 'lng' => 107.621, 'status' => 'selesai']);
        $far = DisasterEvent::factory()->create(['lat' => -7.80, 'lng' => 110.36]);

        $sos = $this->service->create($this->user('warga'), $this->payload());

        $this->assertSame($far->id, $sos->disaster_event_id);
        $this->assertNull($this->service->nearestActiveEventId(null, 107.62));
        $this->assertNull($this->service->nearestActiveEventId('bukan-angka', 'x'));
    }

    public function test_koordinator_dengan_dua_posko_hanya_menerima_satu_notifikasi(): void
    {
        Notification::fake();
        $event = DisasterEvent::factory()->create(['lat' => -6.99, 'lng' => 107.62]);
        $coordinator = $this->user('koordinator');
        $otherCoordinator = $this->user('koordinator');
        $this->shelter($event, $coordinator, 'Posko A');
        $this->shelter($event, $coordinator, 'Posko B');
        $this->shelter($event, $otherCoordinator, 'Posko C');
        $outsider = $this->user('koordinator');
        $this->shelter(DisasterEvent::factory()->create(['lat' => -6.20, 'lng' => 106.82]), $outsider);

        $sos = $this->service->create($this->user('warga'), $this->payload());

        Notification::assertSentToTimes($coordinator, SosRequestCreatedNotification::class, 1);
        Notification::assertSentToTimes($otherCoordinator, SosRequestCreatedNotification::class, 1);
        Notification::assertNotSentTo($outsider, SosRequestCreatedNotification::class);
        $this->assertSame(2, $this->service->coordinatorsFor($sos)->count());
    }

    public function test_ubah_tanpa_perubahan_tidak_mencatat_riwayat_dan_kaitan_kejadian_tetap(): void
    {
        Notification::fake();
        $warga = $this->user('warga');
        $first = DisasterEvent::factory()->create(['lat' => -6.95, 'lng' => 107.60]);
        $sos = $this->service->create($warga, $this->payload());
        $this->assertSame($first->id, $sos->disaster_event_id);

        // Kejadian baru yang lebih dekat muncul, tetapi lokasi SOS tidak berubah.
        DisasterEvent::factory()->create(['lat' => -6.99, 'lng' => 107.62]);

        $this->service->update($warga, $sos, ['people_count' => 4, 'note' => 'Lansia sesak napas.']);
        $this->assertSame(0, $this->service->history($sos)->where('action', 'sos_diubah')->count());

        $this->service->update($warga, $sos->fresh(), ['people_count' => 6]);
        $sos->refresh();
        $this->assertSame(6, $sos->people_count);
        $this->assertSame($first->id, $sos->disaster_event_id);

        $log = $this->service->history($sos)->firstWhere('action', 'sos_diubah');
        $this->assertSame(['fields' => ['people_count']], $log->changes);
    }

    public function test_filter_status_dan_jenis_bantuan_pada_daftar(): void
    {
        $warga = $this->user('warga');
        $new = SosRequest::factory()->create(['requester_id' => $warga->id]);
        $cancelled = SosRequest::factory()->cancelled()->create(['requester_id' => $warga->id]);

        $this->assertSame([$cancelled->id], $this->service->listForRequester($warga, ['status' => 'dibatalkan'])->getCollection()->pluck('id')->all());
        $this->assertSame([$new->id], $this->service->listForRequester($warga, ['status' => 'baru'])->getCollection()->pluck('id')->all());
        $this->assertSame(2, $this->service->listForRequester($warga, ['status' => null])->total());

        $admin = $this->user('admin');
        $medical = SosRequest::factory()->handled()->create(['help_type' => SosRequest::HELP_MEDICAL]);
        SosRequest::factory()->create(['help_type' => SosRequest::HELP_FOOD]);

        $this->assertSame([$medical->id], $this->service->listForCoordinator($admin, ['help_type' => 'medis'])->getCollection()->pluck('id')->all());
        $this->assertSame([$medical->id], $this->service->listForCoordinator($admin, ['status' => 'ditangani'])->getCollection()->pluck('id')->all());
        $this->assertSame(0, $this->service->listForCoordinator($admin, ['status' => 'dibatalkan'])->total());
        $this->assertSame(1, $this->service->listForCoordinator($admin, [], 1)->perPage());
    }

    public function test_alasan_batal_berisi_spasi_ditolak_dan_alasan_dirapikan(): void
    {
        $warga = $this->user('warga');
        $sos = SosRequest::factory()->create(['requester_id' => $warga->id]);

        try {
            $this->service->cancel($warga, $sos, "   \n ");
            $this->fail('Alasan kosong harus ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cancel_reason', $e->errors());
        }
        $this->assertTrue($sos->fresh()->isNew());

        $this->service->cancel($warga, $sos, '  Sudah aman di rumah saudara.  ');

        $this->assertSame('Sudah aman di rumah saudara.', $sos->fresh()->cancel_reason);
        $this->assertSame(
            ['cancel_reason' => 'Sudah aman di rumah saudara.'],
            $this->service->history($sos)->firstWhere('action', 'sos_dibatalkan')->changes,
        );
    }

    public function test_sos_baru_dapat_langsung_selesai_dan_status_final_terkunci(): void
    {
        Notification::fake();
        $coordinator = $this->user('koordinator');
        $sos = SosRequest::factory()->create(['disaster_event_id' => null]);

        $this->service->updateStatus($coordinator, $sos, SosRequest::STATUS_COMPLETED);
        $this->assertSame(SosRequest::STATUS_COMPLETED, $sos->fresh()->status);

        $this->assertForbidden(
            fn () => $this->service->updateStatus($coordinator, $sos->fresh(), SosRequest::STATUS_HANDLED),
            'SOS selesai tidak boleh dibuka lagi.',
        );

        $cancelled = SosRequest::factory()->cancelled()->create(['disaster_event_id' => null]);
        $this->assertForbidden(
            fn () => $this->service->updateStatus($coordinator, $cancelled, SosRequest::STATUS_HANDLED),
            'SOS dibatalkan tidak boleh ditindaklanjuti.',
        );

        try {
            $this->service->updateStatus($coordinator, SosRequest::factory()->create(['disaster_event_id' => null]), SosRequest::STATUS_CANCELLED);
            $this->fail('Koordinator tidak boleh membatalkan SOS.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        Notification::assertSentToTimes($sos->requester, SosStatusUpdatedNotification::class, 1);
    }

    public function test_detail_sos_untuk_admin_dan_koordinator_tetapi_admin_tidak_dapat_mengubah(): void
    {
        $event = DisasterEvent::factory()->create();
        $coordinator = $this->user('koordinator');
        $this->shelter($event, $coordinator);
        $sos = SosRequest::factory()->create(['disaster_event_id' => $event->id]);
        $admin = $this->user('admin');

        $shown = $this->service->show($admin, $sos);
        $this->assertTrue($shown->relationLoaded('requester'));
        $this->assertTrue($shown->relationLoaded('disasterEvent'));
        $this->assertTrue($this->service->show($coordinator, $sos)->is($sos));

        $this->assertForbidden(fn () => $this->service->update($admin, $sos, ['people_count' => 2]), 'Admin tidak boleh mengubah SOS.');
        $this->assertForbidden(fn () => $this->service->cancel($admin, $sos, 'Admin'), 'Admin tidak boleh membatalkan SOS.');
        $this->assertForbidden(fn () => $this->service->update($coordinator, $sos, ['people_count' => 2]), 'Koordinator tidak boleh mengubah isi SOS.');
        $this->assertFalse($admin->can('delete', $sos));
        $this->assertFalse($sos->requester->can('delete', $sos));
    }

    public function test_isi_notifikasi_sos_baru_dan_perubahan_status(): void
    {
        $event = DisasterEvent::factory()->create(['name' => 'Banjir Dayeuhkolot']);
        $sos = SosRequest::factory()->vulnerable()->create([
            'disaster_event_id' => $event->id,
            'help_type' => SosRequest::HELP_MEDICAL,
            'people_count' => 5,
        ]);
        $coordinator = $this->user('koordinator');

        $created = (new SosRequestCreatedNotification($sos->load('disasterEvent')))->toArray($coordinator);
        $this->assertSame(['database'], (new SosRequestCreatedNotification($sos))->via($coordinator));
        $this->assertStringContainsString('5 orang, ada kelompok rentan', $created['message']);
        $this->assertStringContainsString('Banjir Dayeuhkolot', $created['message']);

        $unlinked = SosRequest::factory()->create(['disaster_event_id' => null]);
        $this->assertStringContainsString(
            'Belum terkait kejadian aktif',
            (new SosRequestCreatedNotification($unlinked))->toArray($coordinator)['message'],
        );

        $sos->status = SosRequest::STATUS_HANDLED;
        $this->assertSame('SOS Anda sedang ditangani', (new SosStatusUpdatedNotification($sos))->toArray($sos->requester)['title']);
        $sos->status = SosRequest::STATUS_COMPLETED;
        $this->assertSame('SOS Anda selesai ditangani', (new SosStatusUpdatedNotification($sos))->toArray($sos->requester)['title']);
    }
}
