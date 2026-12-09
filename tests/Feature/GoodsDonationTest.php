<?php

namespace Tests\Feature;

use App\Enums\DeliveryMethod;
use App\Enums\GoodsDonationStatus;
use App\Models\AidNeed;
use App\Models\DisasterEvent;
use App\Models\GoodsDonation;
use App\Models\Item;
use App\Models\User;
use App\Notifications\GoodsDonationCancelled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class GoodsDonationTest extends TestCase
{
    use RefreshDatabase;

    private User $donor;

    private User $otherDonor;

    private User $coordinator;

    private User $warga;

    private AidNeed $need;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->donor = User::factory()->create(['role' => 'donatur']);
        $this->otherDonor = User::factory()->create(['role' => 'donatur']);
        $this->coordinator = User::factory()->create(['role' => 'koordinator', 'is_active' => true]);
        $this->warga = User::factory()->create(['role' => 'warga']);

        $event = DisasterEvent::factory()->create(['status' => 'aktif']);

        $shelterId = DB::table('shelters')->insertGetId([
            'disaster_event_id' => $event->id,
            'coordinator_id' => $this->coordinator->id,
            'name' => 'Posko GOR Baleendah',
            'address' => 'Jl. Raya Baleendah',
            'lat' => -7.0,
            'lng' => 107.6,
            'capacity' => 200,
            'occupancy' => 50,
            'contact' => '08123456789',
            'status' => 'aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $item = Item::factory()->create(['name' => 'Air Mineral 600ml', 'unit' => 'dus']);

        $this->need = AidNeed::factory()->create([
            'shelter_id' => $shelterId,
            'item_id' => $item->id,
            'qty_needed' => 40,
            'qty_fulfilled' => 8,
            'qty_pledged' => 10, // sisa = 40 - 8 - 10 = 22
            'status' => 'terbuka',
        ]);
    }

    public function test_donor_can_create_view_and_update_goods_donation_and_sync_qty_pledged(): void
    {
        $this->actingAs($this->donor)
            ->get(route('donor.goods-donations.create', ['aid_need' => $this->need->id]))
            ->assertOk()
            ->assertSee('Maksimal 22 dus');

        $response = $this->actingAs($this->donor)->post(route('donor.goods-donations.store'), [
            'aid_need_id' => $this->need->id,
            'quantity' => 10,
            'delivery_method' => DeliveryMethod::Antar->value,
            'est_arrival' => now()->addDays(2)->toDateString(),
        ]);

        $donation = GoodsDonation::query()->first();

        $this->assertNotNull($donation);
        $response->assertRedirect(route('donor.goods-donations.show', $donation));
        $this->assertStringStartsWith('DN-', $donation->code);
        $this->assertSame(GoodsDonationStatus::Dijanjikan, $donation->status);
        $this->assertSame(20, $this->need->fresh()->qty_pledged);

        // Lihat riwayat & detail
        $this->actingAs($this->donor)
            ->get(route('donor.goods-donations.index'))
            ->assertOk()
            ->assertSee($donation->code);

        $this->actingAs($this->donor)
            ->get(route('donor.goods-donations.show', $donation))
            ->assertOk()
            ->assertSee($donation->code);

        // Ubah jumlah (10 -> 15, selisih +5 -> qty_pledged 20 -> 25)
        $this->actingAs($this->donor)
            ->put(route('donor.goods-donations.update', $donation), [
                'quantity' => 15,
                'delivery_method' => DeliveryMethod::Jemput->value,
                'est_arrival' => now()->addDays(3)->toDateString(),
            ])
            ->assertRedirect(route('donor.goods-donations.show', $donation));

        $donation->refresh();
        $this->assertSame(15, $donation->quantity);
        $this->assertSame(DeliveryMethod::Jemput, $donation->delivery_method);
        $this->assertSame(25, $this->need->fresh()->qty_pledged);
    }

    public function test_store_rejects_quantity_exceeding_remaining_and_past_arrival_date(): void
    {
        // Sisa = 40 - 8 - 10 = 22; isi 25 harus ditolak
        $this->actingAs($this->donor)
            ->post(route('donor.goods-donations.store'), [
                'aid_need_id' => $this->need->id,
                'quantity' => 25,
                'delivery_method' => DeliveryMethod::Antar->value,
                'est_arrival' => now()->addDay()->toDateString(),
            ])
            ->assertSessionHasErrors('quantity');

        // Tanggal tiba kemarin harus ditolak
        $this->actingAs($this->donor)
            ->post(route('donor.goods-donations.store'), [
                'aid_need_id' => $this->need->id,
                'quantity' => 5,
                'delivery_method' => DeliveryMethod::Antar->value,
                'est_arrival' => now()->subDay()->toDateString(),
            ])
            ->assertSessionHasErrors('est_arrival');

        $this->assertDatabaseCount('goods_donations', 0);
    }

    public function test_donor_can_cancel_pledged_donation_with_reason_and_notify_coordinator(): void
    {
        $donation = GoodsDonation::factory()->create([
            'donor_id' => $this->donor->id,
            'aid_need_id' => $this->need->id,
            'quantity' => 6,
            'status' => GoodsDonationStatus::Dijanjikan,
        ]);

        // Tanpa alasan harus ditolak
        $this->actingAs($this->donor)
            ->delete(route('donor.goods-donations.destroy', $donation), ['cancel_reason' => ''])
            ->assertSessionHasErrors('cancel_reason');

        // Dengan alasan berhasil, qty_pledged berkurang (10 -> 4), koordinator dapat notifikasi
        $this->actingAs($this->donor)
            ->delete(route('donor.goods-donations.destroy', $donation), [
                'cancel_reason' => 'Barang tidak jadi tersedia',
            ])
            ->assertRedirect(route('donor.goods-donations.index'));

        $donation->refresh();
        $this->assertSame(GoodsDonationStatus::Dibatalkan, $donation->status);
        $this->assertSame('Barang tidak jadi tersedia', $donation->cancel_reason);
        $this->assertSame(4, $this->need->fresh()->qty_pledged);

        Notification::assertSentTo($this->coordinator, GoodsDonationCancelled::class);
    }

    public function test_received_donation_cannot_be_updated_or_cancelled(): void
    {
        $received = GoodsDonation::factory()->received()->create([
            'donor_id' => $this->donor->id,
            'aid_need_id' => $this->need->id,
            'quantity' => 5,
        ]);

        $this->actingAs($this->donor)
            ->put(route('donor.goods-donations.update', $received), [
                'quantity' => 3,
                'delivery_method' => DeliveryMethod::Antar->value,
                'est_arrival' => now()->addDay()->toDateString(),
            ])
            ->assertForbidden();

        $this->actingAs($this->donor)
            ->delete(route('donor.goods-donations.destroy', $received), [
                'cancel_reason' => 'Ingin membatalkan',
            ])
            ->assertForbidden();
    }

    public function test_other_donors_and_non_donor_roles_are_forbidden(): void
    {
        $donation = GoodsDonation::factory()->create([
            'donor_id' => $this->donor->id,
            'aid_need_id' => $this->need->id,
        ]);

        $this->actingAs($this->otherDonor)->get(route('donor.goods-donations.show', $donation))->assertForbidden();
        $this->actingAs($this->otherDonor)->get(route('donor.goods-donations.edit', $donation))->assertForbidden();
        $this->actingAs($this->otherDonor)->delete(route('donor.goods-donations.destroy', $donation), [
            'cancel_reason' => 'Bukan milik saya',
        ])->assertForbidden();

        $this->actingAs($this->warga)->get(route('donor.goods-donations.index'))->assertForbidden();
    }

    public function test_overdue_pledged_donations_are_auto_cancelled_by_command(): void
    {
        $overdue = GoodsDonation::factory()->overdue()->create([
            'donor_id' => $this->donor->id,
            'aid_need_id' => $this->need->id,
            'quantity' => 4,
            'status' => GoodsDonationStatus::Dijanjikan,
        ]);

        $this->artisan('goods-donations:cancel-overdue')->assertSuccessful();

        $overdue->refresh();
        $this->assertSame(GoodsDonationStatus::Dibatalkan, $overdue->status);
        $this->assertStringStartsWith('Dibatalkan otomatis', (string) $overdue->cancel_reason);
        $this->assertSame(6, $this->need->fresh()->qty_pledged);
    }
}
