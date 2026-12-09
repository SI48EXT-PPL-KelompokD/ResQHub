<?php

namespace Tests\Feature;

use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\DonationAccountManagement;
use App\Livewire\Admin\HealthCheckManagement;
use App\Livewire\Admin\StockManagement;
use App\Models\AidNeed;
use App\Models\Refugee;
use App\Models\Shelter;
use App\Models\User;
use App\Services\RefugeeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Perbaikan kecil hasil pemeriksaan Sprint 1.
 */
class Sprint1FixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed();
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_needs_board_shows_pledged_and_puts_empty_deadline_last(): void
    {
        $need = AidNeed::where('status', 'terbuka')->firstOrFail();
        AidNeed::query()->update(['priority' => 'normal']);
        $need->update(['deadline' => null, 'qty_pledged' => 17]);

        $response = $this->get(route('needs.public'))->assertOk()->assertSee('Dijanjikan 17');

        $this->assertSame($need->id, $response->viewData('needs')->last()->id);
    }

    public function test_closed_need_cannot_be_updated(): void
    {
        $budi = $this->user('koordinator.budi@resqhub.id');
        $need = AidNeed::whereIn('shelter_id', $budi->managedShelters()->pluck('id'))->firstOrFail();
        $need->update(['status' => 'ditutup']);

        $this->actingAs($budi)->put(route('admin.needs.update', $need), [
            'qty_needed' => 5000, 'priority' => 'normal', 'deadline' => null,
        ])->assertForbidden();
    }

    public function test_donation_form_redirects_to_board_when_no_need_is_open(): void
    {
        AidNeed::query()->update(['status' => 'ditutup']);

        $this->actingAs($this->user('donatur.anisa@resqhub.id'))
            ->get(route('donor.goods-donations.create'))
            ->assertRedirect(route('needs.public'));
    }

    public function test_coordinator_cannot_open_stock_history_of_other_shelter(): void
    {
        $stockId = DB::table('stocks')->where('shelter_id', 2)->value('id');

        Livewire::actingAs($this->user('koordinator.budi@resqhub.id'))
            ->test(StockManagement::class)
            ->call('openHistoryModal', $stockId)
            ->assertForbidden();
    }

    public function test_only_nakes_can_select_refugee_for_examination(): void
    {
        Livewire::actingAs($this->user('koordinator.siti@resqhub.id'))
            ->test(HealthCheckManagement::class)
            ->call('selectRefugee', 1)
            ->assertForbidden();
    }

    public function test_double_checkout_reduces_occupancy_once(): void
    {
        $budi = $this->user('koordinator.budi@resqhub.id');
        $first = Refugee::where('status', 'di_posko')->where('shelter_id', 1)->firstOrFail();
        $second = Refugee::findOrFail($first->id);
        $before = Shelter::findOrFail(1)->occupancy;
        $service = app(RefugeeService::class);

        $service->checkOut($budi, $first);

        try {
            $service->checkOut($budi, $second);
            $this->fail('Kepulangan kedua seharusnya ditolak.');
        } catch (ValidationException) {
            $this->assertSame($before - $first->members, Shelter::findOrFail(1)->occupancy);
        }
    }

    public function test_invalid_checkout_date_is_rejected(): void
    {
        $refugee = Refugee::where('status', 'di_posko')->where('shelter_id', 1)->firstOrFail();

        $this->actingAs($this->user('koordinator.budi@resqhub.id'))
            ->postJson(route('admin.refugees.checkout', $refugee), ['checked_out_at' => 'abc'])
            ->assertUnprocessable();
    }

    public function test_double_transfer_moves_occupancy_once(): void
    {
        $budi = $this->user('koordinator.budi@resqhub.id');
        $targetId = Shelter::where('coordinator_id', $budi->id)->where('id', '!=', 1)->value('id');
        $service = app(RefugeeService::class);
        $first = $service->checkIn($budi, ['shelter_id' => 1, 'head_name' => 'Keluarga Uji', 'members' => 2])['refugee'];
        $second = Refugee::findOrFail($first->id);
        $before = Shelter::findOrFail($targetId)->occupancy;

        $service->transferShelter($budi, $first, $targetId);

        try {
            $service->transferShelter($budi, $second, $targetId);
            $this->fail('Perpindahan kedua seharusnya ditolak.');
        } catch (ValidationException) {
            $this->assertSame($before + 2, Shelter::findOrFail($targetId)->occupancy);
        }
    }

    public function test_coordinator_dashboard_counts_vulnerable_transferred_refugees(): void
    {
        $budi = $this->user('koordinator.budi@resqhub.id');
        $expected = (int) Refugee::whereIn('shelter_id', $budi->managedShelters()->pluck('id'))
            ->whereIn('status', ['di_posko', 'pindah'])
            ->sum(DB::raw('infants + elderly + pregnant + disabled'));

        $metrics = Livewire::actingAs($budi)->test(Dashboard::class)->viewData('metrics');

        $this->assertSame($expected, (int) collect($metrics)->firstWhere('label', 'Kelompok rentan')['value']);
    }

    public function test_official_account_accepts_bsi_and_bjb(): void
    {
        $this->assertContains('Bank Syariah Indonesia (BSI)', DonationAccountManagement::BANKS);
        $this->assertContains('Bank BJB', DonationAccountManagement::BANKS);
    }
}
