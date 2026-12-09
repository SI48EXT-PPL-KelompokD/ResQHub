<?php

namespace Tests\Feature;

use App\Enums\FundDonationStatus;
use App\Models\DisasterEvent;
use App\Models\DonationAccount;
use App\Models\FundDonation;
use App\Models\User;
use App\Notifications\FundDonationReviewed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FundDonationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $donor;

    private User $otherDonor;

    private User $warga;

    private DisasterEvent $event;

    private DonationAccount $activeAccount;

    private DonationAccount $inactiveAccount;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Notification::fake();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->donor = User::factory()->create(['role' => 'donatur']);
        $this->otherDonor = User::factory()->create(['role' => 'donatur']);
        $this->warga = User::factory()->create(['role' => 'warga']);

        $this->event = DisasterEvent::factory()->create(['status' => 'aktif']);

        $this->activeAccount = DonationAccount::factory()->create([
            'disaster_event_id' => $this->event->id,
            'is_active' => true,
        ]);

        $this->inactiveAccount = DonationAccount::factory()->create([
            'disaster_event_id' => $this->event->id,
            'is_active' => false,
        ]);
    }

    public function test_donor_can_create_fund_donation_with_valid_proof(): void
    {
        $response = $this->actingAs($this->donor)->post(route('donor.fund-donations.store'), [
            'disaster_event_id' => $this->event->id,
            'donation_account_id' => $this->activeAccount->id,
            'amount' => 250000,
            'is_anonymous' => true,
            'proof' => UploadedFile::fake()->image('bukti-transfer.jpg'),
            'note' => 'Semoga bermanfaat',
        ]);

        $donation = FundDonation::query()->first();

        $this->assertNotNull($donation);
        $response->assertRedirect(route('donor.fund-donations.show', $donation));
        $this->assertStringStartsWith('DD-', $donation->code);
        $this->assertSame(FundDonationStatus::MenungguVerifikasi, $donation->status);
        $this->assertTrue($donation->is_anonymous);
        $this->assertSame('Anonim', $donation->displayDonorName());
        Storage::disk('local')->assertExists($donation->proof_path);
    }

    public function test_store_rejects_amount_below_minimum_invalid_file_and_inactive_account(): void
    {
        $response = $this->actingAs($this->donor)->post(route('donor.fund-donations.store'), [
            'disaster_event_id' => $this->event->id,
            'donation_account_id' => $this->inactiveAccount->id,
            'amount' => 5000,
            'proof' => UploadedFile::fake()->create('dokumen.exe', 3000),
        ]);

        $response->assertSessionHasErrors(['donation_account_id', 'amount', 'proof']);
        $this->assertDatabaseCount('fund_donations', 0);
    }

    public function test_donor_can_view_own_history_detail_and_private_proof(): void
    {
        $path = UploadedFile::fake()->image('bukti.png')->store('fund-proofs', 'local');
        $donation = FundDonation::factory()->create([
            'donor_id' => $this->donor->id,
            'disaster_event_id' => $this->event->id,
            'donation_account_id' => $this->activeAccount->id,
            'proof_path' => $path,
        ]);

        $this->actingAs($this->donor)
            ->get(route('donor.fund-donations.index'))
            ->assertOk()
            ->assertSee($donation->code);

        $this->actingAs($this->donor)
            ->get(route('donor.fund-donations.show', $donation))
            ->assertOk()
            ->assertSee($donation->code);

        $this->actingAs($this->donor)
            ->get(route('fund-donations.proof', $donation))
            ->assertOk();
    }

    public function test_donor_can_update_amount_and_replace_proof_while_pending(): void
    {
        $oldPath = UploadedFile::fake()->image('lama.jpg')->store('fund-proofs', 'local');
        $donation = FundDonation::factory()->create([
            'donor_id' => $this->donor->id,
            'disaster_event_id' => $this->event->id,
            'donation_account_id' => $this->activeAccount->id,
            'amount' => 100000,
            'proof_path' => $oldPath,
        ]);

        $response = $this->actingAs($this->donor)->put(route('donor.fund-donations.update', $donation), [
            'amount' => 350000,
            'is_anonymous' => false,
            'proof' => UploadedFile::fake()->create('baru.pdf', 500, 'application/pdf'),
        ]);

        $response->assertRedirect(route('donor.fund-donations.show', $donation));
        $donation->refresh();

        $this->assertEquals(350000.0, (float) $donation->amount);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($donation->proof_path);
    }

    public function test_donor_can_cancel_pending_donation_with_reason_but_not_verified(): void
    {
        $pending = FundDonation::factory()->create([
            'donor_id' => $this->donor->id,
            'disaster_event_id' => $this->event->id,
            'donation_account_id' => $this->activeAccount->id,
        ]);

        $this->actingAs($this->donor)
            ->delete(route('donor.fund-donations.destroy', $pending), ['cancel_reason' => ''])
            ->assertSessionHasErrors('cancel_reason');

        $this->actingAs($this->donor)
            ->delete(route('donor.fund-donations.destroy', $pending), ['cancel_reason' => 'Salah nominal transfer'])
            ->assertRedirect(route('donor.fund-donations.index'));

        $pending->refresh();
        $this->assertSame(FundDonationStatus::Dibatalkan, $pending->status);
        $this->assertSame('Salah nominal transfer', $pending->cancel_reason);

        $verified = FundDonation::factory()->verified($this->admin)->create([
            'donor_id' => $this->donor->id,
            'disaster_event_id' => $this->event->id,
            'donation_account_id' => $this->activeAccount->id,
        ]);

        $this->actingAs($this->donor)
            ->delete(route('donor.fund-donations.destroy', $verified), ['cancel_reason' => 'Ingin membatalkan'])
            ->assertForbidden();

        $this->actingAs($this->donor)
            ->put(route('donor.fund-donations.update', $verified), ['amount' => 500000])
            ->assertForbidden();
    }

    public function test_admin_can_verify_and_reject_fund_donations_and_notify_donor(): void
    {
        $d1 = FundDonation::factory()->create([
            'donor_id' => $this->donor->id,
            'disaster_event_id' => $this->event->id,
            'donation_account_id' => $this->activeAccount->id,
            'amount' => 500000,
        ]);

        $d2 = FundDonation::factory()->create([
            'donor_id' => $this->donor->id,
            'disaster_event_id' => $this->event->id,
            'donation_account_id' => $this->activeAccount->id,
            'amount' => 150000,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.fund-donations.index'))
            ->assertOk()
            ->assertSee($d1->code);

        // Verifikasi
        $this->actingAs($this->admin)
            ->patch(route('admin.fund-donations.verify', $d1), [
                'decision' => FundDonationStatus::Terverifikasi->value,
                'note' => 'Dana masuk rekening BRI',
            ])
            ->assertRedirect(route('admin.fund-donations.index'));

        $d1->refresh();
        $this->assertSame(FundDonationStatus::Terverifikasi, $d1->status);
        $this->assertSame($this->admin->id, $d1->verified_by);
        $this->assertNotNull($d1->verified_at);

        // Tolak tanpa alasan harus gagal validasi
        $this->actingAs($this->admin)
            ->patch(route('admin.fund-donations.verify', $d2), [
                'decision' => FundDonationStatus::Ditolak->value,
                'note' => '',
            ])
            ->assertSessionHasErrors('note');

        // Tolak dengan alasan berhasil
        $this->actingAs($this->admin)
            ->patch(route('admin.fund-donations.verify', $d2), [
                'decision' => FundDonationStatus::Ditolak->value,
                'note' => 'Bukti transfer buram',
            ])
            ->assertRedirect(route('admin.fund-donations.index'));

        $d2->refresh();
        $this->assertSame(FundDonationStatus::Ditolak, $d2->status);
        $this->assertSame('Bukti transfer buram', $d2->note);

        Notification::assertSentToTimes($this->donor, FundDonationReviewed::class, 2);

        // Total dana terverifikasi kejadian hanya menghitung yang terverifikasi (d1 = 500000)
        $this->get(route('events.fund-summary', $this->event))
            ->assertOk()
            ->assertJson([
                'disaster_event_id' => $this->event->id,
                'total_amount' => 500000,
                'donor_count' => 1,
            ]);
    }

    public function test_unauthorized_roles_and_other_donors_are_forbidden(): void
    {
        $path = UploadedFile::fake()->image('privat.jpg')->store('fund-proofs', 'local');
        $donation = FundDonation::factory()->create([
            'donor_id' => $this->donor->id,
            'disaster_event_id' => $this->event->id,
            'donation_account_id' => $this->activeAccount->id,
            'proof_path' => $path,
        ]);

        // Donatur lain tidak boleh lihat/ubah/batal/akses bukti
        $this->actingAs($this->otherDonor)->get(route('donor.fund-donations.show', $donation))->assertForbidden();
        $this->actingAs($this->otherDonor)->get(route('fund-donations.proof', $donation))->assertForbidden();
        $this->actingAs($this->otherDonor)->put(route('donor.fund-donations.update', $donation), ['amount' => 20000])->assertForbidden();
        $this->actingAs($this->otherDonor)->delete(route('donor.fund-donations.destroy', $donation), ['cancel_reason' => 'Coba batal'])->assertForbidden();

        // Warga ditolak mengakses donasi dana maupun verifikasi admin
        $this->actingAs($this->warga)->get(route('donor.fund-donations.index'))->assertForbidden();
        $this->actingAs($this->warga)->get(route('admin.fund-donations.index'))->assertForbidden();

        // Donatur ditolak mengakses verifikasi admin
        $this->actingAs($this->donor)->get(route('admin.fund-donations.index'))->assertForbidden();
        $this->actingAs($this->donor)->patch(route('admin.fund-donations.verify', $donation), [
            'decision' => FundDonationStatus::Terverifikasi->value,
        ])->assertForbidden();
    }
}
