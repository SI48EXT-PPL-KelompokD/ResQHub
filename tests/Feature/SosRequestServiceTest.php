<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\SosRequest;
use App\Models\User;
use App\Services\SosRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SosRequestServiceTest extends TestCase
{
    use RefreshDatabase;

    private SosRequestService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(SosRequestService::class);
    }

    private function warga(): User
    {
        return User::factory()->create(['role' => 'warga']);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'help_type' => SosRequest::HELP_MEDICAL,
            'people_count' => 4,
            'has_vulnerable' => true,
            'lat' => -6.98,
            'lng' => 107.61,
            'phone_number' => '081234567890',
            'note' => 'Lansia sesak napas.',
            ...$overrides,
        ];
    }

    public function test_warga_menambah_sos_berstatus_baru_dan_tercatat(): void
    {
        $warga = $this->warga();

        $sos = $this->service->create($warga, $this->payload(['status' => 'selesai', 'requester_id' => 999]));

        $this->assertSame(SosRequest::STATUS_NEW, $sos->status);
        $this->assertSame($warga->id, $sos->requester_id);
        $this->assertTrue($sos->has_vulnerable);
        $this->assertDatabaseHas('activity_logs', [
            'subject_id' => $sos->id,
            'action' => 'sos_dibuat',
            'user_id' => $warga->id,
        ]);
    }

    public function test_hanya_warga_yang_dapat_menambah_sos(): void
    {
        $koordinator = User::factory()->create(['role' => 'koordinator']);

        $this->expectException(HttpException::class);

        $this->service->create($koordinator, $this->payload());
    }

    public function test_daftar_hanya_memuat_sos_milik_warga_dan_terbaru_di_atas(): void
    {
        $warga = $this->warga();
        $lama = SosRequest::factory()->for($warga, 'requester')->create(['created_at' => now()->subHour()]);
        $baru = SosRequest::factory()->for($warga, 'requester')->cancelled()->create();
        SosRequest::factory()->create();

        $list = $this->service->listForRequester($warga);

        $this->assertSame([$baru->id, $lama->id], $list->pluck('id')->all());

        $filtered = $this->service->listForRequester($warga, ['status' => SosRequest::STATUS_NEW]);
        $this->assertSame([$lama->id], $filtered->pluck('id')->all());
    }

    public function test_warga_lain_tidak_dapat_melihat_detail_sos(): void
    {
        $sos = SosRequest::factory()->create();

        $this->assertSame($sos->id, $this->service->show($sos->requester, $sos)->id);

        $this->expectException(HttpException::class);
        $this->service->show($this->warga(), $sos);
    }

    public function test_ubah_hanya_jumlah_orang_keterangan_dan_lokasi(): void
    {
        $sos = SosRequest::factory()->create(['help_type' => SosRequest::HELP_FOOD, 'people_count' => 2]);

        $this->service->update($sos->requester, $sos, [
            'people_count' => 7,
            'note' => 'Air makin tinggi.',
            'lat' => -6.95,
            'lng' => 107.65,
            'help_type' => SosRequest::HELP_MEDICAL,
            'status' => SosRequest::STATUS_COMPLETED,
        ]);

        $sos->refresh();
        $this->assertSame(7, $sos->people_count);
        $this->assertSame(-6.95, $sos->lat);
        $this->assertSame(SosRequest::HELP_FOOD, $sos->help_type);
        $this->assertSame(SosRequest::STATUS_NEW, $sos->status);

        $log = ActivityLog::where('subject_id', $sos->id)->where('action', 'sos_diubah')->sole();
        $this->assertEqualsCanonicalizing(['people_count', 'note', 'lat', 'lng'], $log->changes['fields']);
    }

    public function test_sos_yang_sudah_ditangani_tidak_dapat_diubah_atau_dibatalkan(): void
    {
        $sos = SosRequest::factory()->handled()->create();

        try {
            $this->service->update($sos->requester, $sos, ['people_count' => 2]);
            $this->fail('SOS Ditangani seharusnya tidak dapat diubah.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $this->expectException(HttpException::class);
        $this->service->cancel($sos->requester, $sos, 'Tidak jadi.');
    }

    public function test_batal_wajib_alasan_dan_data_tetap_tersimpan(): void
    {
        $sos = SosRequest::factory()->create();

        try {
            $this->service->cancel($sos->requester, $sos, '   ');
            $this->fail('Alasan kosong seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cancel_reason', $e->errors());
        }

        $this->service->cancel($sos->requester, $sos, ' Sudah dievakuasi tetangga. ');

        $this->assertDatabaseHas('sos_requests', [
            'id' => $sos->id,
            'status' => SosRequest::STATUS_CANCELLED,
            'cancel_reason' => 'Sudah dievakuasi tetangga.',
        ]);
        $this->assertSame(
            ['sos_dibatalkan'],
            $this->service->history($sos)->pluck('action')->all(),
        );
    }

    public function test_warga_lain_tidak_dapat_membatalkan_sos(): void
    {
        $sos = SosRequest::factory()->create();

        $this->expectException(HttpException::class);

        $this->service->cancel($this->warga(), $sos, 'Iseng.');
    }
}
