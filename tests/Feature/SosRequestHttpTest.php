<?php

namespace Tests\Feature;

use App\Models\SosRequest;
use App\Models\User;
use App\Notifications\SosRequestCreatedNotification;
use App\Notifications\SosStatusUpdatedNotification;
use App\Services\SosRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SosRequestHttpTest extends TestCase
{
    use RefreshDatabase;

    public function test_sos_tanpa_kejadian_aktif_diteruskan_ke_admin_dan_koordinator_aktif(): void
    {
        Notification::fake();
        $warga = User::factory()->create(['role' => 'warga']);
        $admin = User::factory()->create(['role' => 'admin']);
        $koordinator = User::factory()->create(['role' => 'koordinator']);
        $nonaktif = User::factory()->create(['role' => 'admin', 'is_active' => false]);
        $input = [
            'help_type' => 'evakuasi', 'people_count' => 2, 'has_vulnerable' => true,
            'lat' => -6.97, 'lng' => 107.60, 'phone_number' => '081234567890',
        ];

        $response = $this->actingAs($warga)->post(route('admin.sos.store'), $input);

        $sos = SosRequest::query()->sole();
        $response->assertRedirect(route('admin.sos.show', $sos));
        $this->assertSame($warga->id, $sos->requester_id);
        $this->assertSame('baru', $sos->status);
        $this->assertNull($sos->disaster_event_id);
        Notification::assertSentTo([$admin, $koordinator], SosRequestCreatedNotification::class);
        Notification::assertNotSentTo($nonaktif, SosRequestCreatedNotification::class);
    }

    public function test_pembatalan_memerlukan_alasan_dan_menyimpan_riwayat(): void
    {
        $sos = SosRequest::factory()->create();
        $url = route('admin.sos.destroy', $sos);
        $this->actingAs($sos->requester)->delete($url, ['cancel_reason' => ' '])
            ->assertSessionHasErrors('cancel_reason');
        $this->assertSame('baru', $sos->fresh()->status);

        $this->delete($url, ['cancel_reason' => 'Bantuan sudah tiba.'])->assertRedirect(route('admin.sos.show', $sos));
        $this->assertDatabaseHas('sos_requests', ['id' => $sos->id, 'status' => 'dibatalkan', 'cancel_reason' => 'Bantuan sudah tiba.']);
        $this->assertDatabaseHas('activity_logs', ['subject_id' => $sos->id, 'action' => 'sos_dibatalkan']);
    }

    public function test_perubahan_status_koordinator_mengunci_perubahan_warga_yang_sudah_terbuka(): void
    {
        Notification::fake();
        $sos = SosRequest::factory()->create(['disaster_event_id' => null]);
        $warga = $sos->requester;
        $koordinator = User::factory()->create(['role' => 'koordinator']);
        $this->actingAs($koordinator)->patch(route('admin.sos.status', $sos), ['status' => 'ditangani'])
            ->assertRedirect(route('admin.sos.show', $sos));
        Notification::assertSentTo($warga, SosStatusUpdatedNotification::class);
        $this->actingAs($warga)->get(route('admin.sos.edit', $sos))->assertForbidden();

        try {
            app(SosRequestService::class)->cancel($warga, $sos, 'Formulir lama');
            $this->fail('Pembatalan dari formulir lama harus ditolak.');
        } catch (HttpException $error) {
            $this->assertSame(403, $error->getStatusCode());
        }
        $this->assertSame('ditangani', $sos->fresh()->status);
        $this->assertDatabaseMissing('activity_logs', ['subject_id' => $sos->id, 'action' => 'sos_dibatalkan']);
    }
}
