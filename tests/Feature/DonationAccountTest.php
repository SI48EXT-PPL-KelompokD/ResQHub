<?php

namespace Tests\Feature;

use App\Livewire\Admin\DonationAccountManagement;
use App\Models\ActivityLog;
use App\Models\DisasterEvent;
use App\Models\DonationAccount;
use App\Models\FundDonation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DonationAccountTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $donor;

    private User $warga;

    private DisasterEvent $event;

    private DisasterEvent $otherEvent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->donor = User::factory()->create(['role' => 'donatur']);
        $this->warga = User::factory()->create(['role' => 'warga']);
        $this->event = DisasterEvent::factory()->create(['status' => 'aktif', 'name' => 'Banjir Bandung Selatan']);
        $this->otherEvent = DisasterEvent::factory()->create(['status' => 'aktif', 'name' => 'Longsor Cianjur']);
    }

    public function test_admin_can_create_update_toggle_and_delete_unused_donation_account(): void
    {
        Livewire::actingAs($this->admin)
            ->test(DonationAccountManagement::class)
            ->call('openCreateForm')
            ->set('disaster_event_id', $this->event->id)
            ->set('bank_name', 'Bank Rakyat Indonesia (BRI)')
            ->set('account_number', '0000-01-000000-30-0')
            ->set('account_holder', 'Pusdalops Kab. Bandung')
            ->set('notes', 'Rekening utama')
            ->set('is_active', '1')
            ->call('save')
            ->assertHasNoErrors();

        $account = DonationAccount::query()->first();
        $this->assertNotNull($account);
        $this->assertTrue($account->is_active);
        $this->assertDatabaseHas('activity_logs', [
            'subject_type' => DonationAccount::class,
            'subject_id' => $account->id,
            'action' => 'created_donation_account',
        ]);

        // Ubah data rekening
        Livewire::actingAs($this->admin)
            ->test(DonationAccountManagement::class)
            ->call('openEditForm', $account->id)
            ->set('account_holder', 'BPBD Kab. Bandung')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('BPBD Kab. Bandung', $account->fresh()->account_holder);
        $this->assertDatabaseHas('activity_logs', [
            'subject_type' => DonationAccount::class,
            'subject_id' => $account->id,
            'action' => 'updated_donation_account',
        ]);

        // Nonaktifkan lalu aktifkan kembali
        Livewire::actingAs($this->admin)
            ->test(DonationAccountManagement::class)
            ->call('requestToggle', $account->id)
            ->assertSet('showStatusModal', true)
            ->call('confirmDeactivate');

        $this->assertFalse($account->fresh()->is_active);

        Livewire::actingAs($this->admin)
            ->test(DonationAccountManagement::class)
            ->call('requestToggle', $account->id);

        $this->assertTrue($account->fresh()->is_active);
        $this->assertDatabaseHas('activity_logs', [
            'subject_type' => DonationAccount::class,
            'subject_id' => $account->id,
            'action' => 'changed_donation_account_status',
        ]);

        // Hapus rekening yang belum menerima donasi
        Livewire::actingAs($this->admin)
            ->test(DonationAccountManagement::class)
            ->call('confirmDelete', $account->id)
            ->call('deleteAccount');

        $this->assertDatabaseMissing('donation_accounts', ['id' => $account->id]);
        $this->assertSame(1, ActivityLog::where('action', 'deleted_donation_account')->count());
    }

    public function test_duplicate_account_number_in_same_event_is_rejected(): void
    {
        DonationAccount::factory()->create([
            'disaster_event_id' => $this->event->id,
            'account_number' => '1234-56-7890',
        ]);

        Livewire::actingAs($this->admin)
            ->test(DonationAccountManagement::class)
            ->call('openCreateForm')
            ->set('disaster_event_id', $this->event->id)
            ->set('bank_name', 'Bank Mandiri')
            ->set('account_number', '1234-56-7890')
            ->set('account_holder', 'BPBD Bandung')
            ->call('save')
            ->assertHasErrors(['account_number' => 'unique']);
    }

    public function test_account_with_donations_cannot_be_deleted_or_moved_to_another_event(): void
    {
        $account = DonationAccount::factory()->create([
            'disaster_event_id' => $this->event->id,
            'bank_name' => 'Bank Rakyat Indonesia (BRI)',
            'account_number' => '9999-01-000001',
            'account_holder' => 'Pusdalops',
            'is_active' => true,
        ]);

        FundDonation::factory()->create([
            'donor_id' => $this->donor->id,
            'disaster_event_id' => $this->event->id,
            'donation_account_id' => $account->id,
        ]);

        // Tidak bisa dipindahkan ke kejadian lain
        Livewire::actingAs($this->admin)
            ->test(DonationAccountManagement::class)
            ->call('openEditForm', $account->id)
            ->set('disaster_event_id', $this->otherEvent->id)
            ->call('save')
            ->assertHasErrors('disaster_event_id');

        // Tidak bisa dihapus
        Livewire::actingAs($this->admin)
            ->test(DonationAccountManagement::class)
            ->call('confirmDelete', $account->id)
            ->call('deleteAccount');

        $this->assertDatabaseHas('donation_accounts', ['id' => $account->id]);
    }

    public function test_non_admin_cannot_access_admin_donation_accounts_page(): void
    {
        $this->actingAs($this->donor)->get(route('admin.donation-accounts'))->assertForbidden();
        $this->actingAs($this->warga)->get(route('admin.donation-accounts'))->assertForbidden();
    }

    public function test_donor_can_view_only_active_donation_accounts_and_filter_by_event(): void
    {
        $activeAccount = DonationAccount::factory()->create([
            'disaster_event_id' => $this->event->id,
            'bank_name' => 'Bank Rakyat Indonesia (BRI)',
            'account_number' => '1111-22-3333',
            'is_active' => true,
        ]);

        $inactiveAccount = DonationAccount::factory()->inactive()->create([
            'disaster_event_id' => $this->event->id,
            'bank_name' => 'Bank Mandiri',
            'account_number' => '4444-55-6666',
        ]);

        $otherActiveAccount = DonationAccount::factory()->create([
            'disaster_event_id' => $this->otherEvent->id,
            'bank_name' => 'Bank Negara Indonesia (BNI)',
            'account_number' => '7777-88-9999',
            'is_active' => true,
        ]);

        // Tanpa filter: hanya rekening aktif yang tampil
        $this->actingAs($this->donor)
            ->get(route('donor.donation-accounts.index'))
            ->assertOk()
            ->assertSee($activeAccount->account_number)
            ->assertSee($otherActiveAccount->account_number)
            ->assertDontSee($inactiveAccount->account_number);

        // Filter kejadian 1: rekening kejadian lain tidak tampil
        $this->actingAs($this->donor)
            ->get(route('donor.donation-accounts.index', ['event' => $this->event->id]))
            ->assertOk()
            ->assertSee($activeAccount->account_number)
            ->assertDontSee($otherActiveAccount->account_number)
            ->assertDontSee($inactiveAccount->account_number);

        // Role selain donatur ditolak
        $this->actingAs($this->warga)->get(route('donor.donation-accounts.index'))->assertForbidden();
    }
}
