<?php

namespace Tests\Feature;

use App\Enums\GoodsDonationStatus;
use App\Livewire\Admin\DistributionManagement;
use App\Models\AidNeed;
use App\Models\AidPackage;
use App\Models\AidPackageItem;
use App\Models\DisasterEvent;
use App\Models\Distribution;
use App\Models\DonationReceipt;
use App\Models\GoodsDonation;
use App\Models\Item;
use App\Models\Refugee;
use App\Models\Shelter;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\DistributionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class DistributionManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $coordinator;
    protected User $otherCoordinator;
    protected User $donor;
    protected User $warga;
    protected Shelter $shelter;
    protected Shelter $otherShelter;
    protected Item $riceItem;
    protected Item $waterItem;
    protected Refugee $refugeeA;
    protected Refugee $refugeeB;
    protected Refugee $otherRefugee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->admin = User::create([
            'name' => 'Admin BPBD',
            'email' => 'admin.dist@test.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->coordinator = User::create([
            'name' => 'Koordinator Budi',
            'email' => 'budi.dist@test.com',
            'password' => Hash::make('password'),
            'role' => 'koordinator',
            'is_active' => true,
        ]);

        $this->otherCoordinator = User::create([
            'name' => 'Koordinator Siti',
            'email' => 'siti.dist@test.com',
            'password' => Hash::make('password'),
            'role' => 'koordinator',
            'is_active' => true,
        ]);

        $this->donor = User::create([
            'name' => 'Donatur Anisa',
            'email' => 'anisa.dist@test.com',
            'password' => Hash::make('password'),
            'role' => 'donatur',
            'is_active' => true,
        ]);

        $this->warga = User::create([
            'name' => 'Warga Uji',
            'email' => 'warga.dist@test.com',
            'password' => Hash::make('password'),
            'role' => 'warga',
            'is_active' => true,
        ]);

        $disaster = DisasterEvent::create([
            'name' => 'Banjir Baleendah',
            'disaster_type' => 'banjir',
            'severity' => 'sedang',
            'status' => 'aktif',
            'regency' => 'Bandung',
            'lat' => -6.99,
            'lng' => 107.62,
            'started_at' => Carbon::now()->subDays(5),
        ]);

        $this->shelter = Shelter::create([
            'disaster_event_id' => $disaster->id,
            'coordinator_id' => $this->coordinator->id,
            'name' => 'Posko Utama GOR Baleendah',
            'address' => 'Jl. Adipati Agung No. 1',
            'lat' => -6.992,
            'lng' => 107.625,
            'capacity' => 500,
            'occupancy' => 200,
            'contact' => '081234567890',
            'status' => 'aktif',
        ]);

        $this->otherShelter = Shelter::create([
            'disaster_event_id' => $disaster->id,
            'coordinator_id' => $this->otherCoordinator->id,
            'name' => 'Posko Balai Desa Dayeuhkolot',
            'address' => 'Jl. Dayeuhkolot No. 2',
            'lat' => -6.985,
            'lng' => 107.620,
            'capacity' => 300,
            'occupancy' => 120,
            'contact' => '081234567891',
            'status' => 'aktif',
        ]);

        $this->riceItem = Item::create([
            'name' => 'Beras Medium',
            'category' => 'pangan',
            'unit' => 'kg',
            'is_active' => true,
        ]);

        $this->waterItem = Item::create([
            'name' => 'Air Mineral Botol 600ml',
            'category' => 'pangan',
            'unit' => 'dus',
            'is_active' => true,
        ]);

        $this->refugeeA = Refugee::create([
            'shelter_id' => $this->shelter->id,
            'head_name' => 'Ahmad Fauzi',
            'nik' => '3204111205800001',
            'members' => 4,
            'status' => 'di_posko',
            'checked_in_at' => now()->subDays(2),
        ]);

        $this->refugeeB = Refugee::create([
            'shelter_id' => $this->shelter->id,
            'head_name' => 'Sulaeman',
            'nik' => '3204111205800002',
            'members' => 3,
            'status' => 'di_posko',
            'checked_in_at' => now()->subDays(2),
        ]);

        $this->otherRefugee = Refugee::create([
            'shelter_id' => $this->otherShelter->id,
            'head_name' => 'Dedi Kurniawan',
            'nik' => '3204111205800003',
            'members' => 5,
            'status' => 'di_posko',
            'checked_in_at' => now()->subDays(2),
        ]);
    }

    private function seedReceivedDonation(Item $item, int $qtyGood, Carbon $receivedAt, string $code): GoodsDonation
    {
        $need = AidNeed::firstOrCreate(
            [
                'shelter_id' => $this->shelter->id,
                'item_id' => $item->id,
            ],
            [
                'qty_needed' => 200,
                'qty_pledged' => $qtyGood,
                'qty_fulfilled' => $qtyGood,
                'priority' => 'tinggi',
                'status' => 'terbuka',
            ]
        );

        $donation = GoodsDonation::create([
            'code' => $code,
            'donor_id' => $this->donor->id,
            'aid_need_id' => $need->id,
            'quantity' => $qtyGood,
            'delivery_method' => 'antar',
            'est_arrival' => $receivedAt->toDateString(),
            'status' => GoodsDonationStatus::Diterima,
        ]);

        DonationReceipt::create([
            'goods_donation_id' => $donation->id,
            'shelter_id' => $this->shelter->id,
            'qty_good' => $qtyGood,
            'qty_damaged' => 0,
            'received_by' => $this->coordinator->id,
            'received_at' => $receivedAt,
        ]);

        $stock = Stock::firstOrCreate(
            ['shelter_id' => $this->shelter->id, 'item_id' => $item->id],
            ['quantity' => 0, 'min_threshold' => 10]
        );
        $stock->increment('quantity', $qtyGood);

        return $donation;
    }

    public function test_guest_cannot_access_distributions(): void
    {
        $this->get('/admin/distributions')->assertRedirect('/login');
    }

    public function test_unauthorized_roles_get_forbidden(): void
    {
        $this->actingAs($this->warga)->get('/admin/distributions')->assertForbidden();
        $this->actingAs($this->donor)->get('/admin/distributions')->assertForbidden();
    }

    public function test_coordinator_and_admin_can_access_distributions_page(): void
    {
        $this->actingAs($this->coordinator)->get('/admin/distributions')->assertOk();
        $this->actingAs($this->admin)->get('/admin/distributions')->assertOk();
    }

    /**
     * AC 1: Tambah penyaluran satuan mengurangi stok sebagai mutasi keluar & ubah status donasi FIFO.
     */
    public function test_record_single_item_distribution_deducts_stock_and_updates_donation_status_fifo(): void
    {
        $donationOld = $this->seedReceivedDonation($this->waterItem, 10, now()->subDays(2), 'GDN-FIFO-0001');
        $donationNew = $this->seedReceivedDonation($this->waterItem, 10, now()->subDay(), 'GDN-FIFO-0002');

        $service = app(DistributionService::class);

        // Penyaluran pertama 5 dus: hanya donasi terlama (FIFO) menjadi Disalurkan
        $dist1 = $service->recordDistribution([
            'shelter_id' => $this->shelter->id,
            'item_id' => $this->waterItem->id,
            'quantity' => 5,
            'refugee_id' => $this->refugeeA->id,
            'recipient_note' => 'Tenda A1',
        ], $this->coordinator);

        $stock = Stock::where('shelter_id', $this->shelter->id)->where('item_id', $this->waterItem->id)->first();
        $this->assertEquals(15, $stock->quantity);
        $this->assertEquals(GoodsDonationStatus::Disalurkan, $donationOld->fresh()->status);
        $this->assertEquals(GoodsDonationStatus::Diterima, $donationNew->fresh()->status);

        $this->assertDatabaseHas('stock_movements', [
            'stock_id' => $stock->id,
            'distribution_id' => $dist1->id,
            'type' => 'keluar',
            'quantity' => 5,
        ]);

        // Penyaluran kedua 8 dus (total 13 > 10): donasi kedua juga mulai tersalurkan (FIFO)
        $service->recordDistribution([
            'shelter_id' => $this->shelter->id,
            'item_id' => $this->waterItem->id,
            'quantity' => 8,
            'refugee_id' => $this->refugeeB->id,
        ], $this->coordinator);

        $this->assertEquals(7, $stock->fresh()->quantity);
        $this->assertEquals(GoodsDonationStatus::Disalurkan, $donationOld->fresh()->status);
        $this->assertEquals(GoodsDonationStatus::Disalurkan, $donationNew->fresh()->status);
    }

    /**
     * AC 1: Penyaluran paket bantuan (PBI-12) mengurangi seluruh barang penyusun paket dan update FIFO.
     */
    public function test_record_package_distribution_deducts_all_package_items_atomically(): void
    {
        $riceDonation = $this->seedReceivedDonation($this->riceItem, 30, now()->subDay(), 'GDN-PKG-0001');
        $waterDonation = $this->seedReceivedDonation($this->waterItem, 15, now()->subDay(), 'GDN-PKG-0002');

        $package = AidPackage::create([
            'name' => 'Paket Sembako Keluarga',
            'target' => 'keluarga',
            'is_active' => true,
            'created_by' => $this->coordinator->id,
        ]);

        AidPackageItem::create(['aid_package_id' => $package->id, 'item_id' => $this->riceItem->id, 'quantity' => 5]);
        AidPackageItem::create(['aid_package_id' => $package->id, 'item_id' => $this->waterItem->id, 'quantity' => 2]);

        $service = app(DistributionService::class);
        $dist = $service->recordDistribution([
            'shelter_id' => $this->shelter->id,
            'aid_package_id' => $package->id,
            'quantity' => 2,
            'recipient_note' => 'Dapur Umum Posko Baleendah',
        ], $this->coordinator);

        // Beras berkurang 5*2 = 10 (30 -> 20), Air berkurang 2*2 = 4 (15 -> 11)
        $riceStock = Stock::where('shelter_id', $this->shelter->id)->where('item_id', $this->riceItem->id)->first();
        $waterStock = Stock::where('shelter_id', $this->shelter->id)->where('item_id', $this->waterItem->id)->first();

        $this->assertEquals(20, $riceStock->quantity);
        $this->assertEquals(11, $waterStock->quantity);
        $this->assertEquals(GoodsDonationStatus::Disalurkan, $riceDonation->fresh()->status);
        $this->assertEquals(GoodsDonationStatus::Disalurkan, $waterDonation->fresh()->status);

        $this->assertEquals(2, StockMovement::where('distribution_id', $dist->id)->where('type', 'keluar')->count());
    }

    /**
     * AC 1: Jumlah penyaluran tidak boleh melebihi stok tersedia (satuan maupun paket).
     */
    public function test_cannot_distribute_exceeding_available_stock(): void
    {
        Stock::create(['shelter_id' => $this->shelter->id, 'item_id' => $this->riceItem->id, 'quantity' => 10, 'min_threshold' => 5]);
        Stock::create(['shelter_id' => $this->shelter->id, 'item_id' => $this->waterItem->id, 'quantity' => 1, 'min_threshold' => 5]);

        $service = app(DistributionService::class);

        // Satuan melebihi stok
        try {
            $service->recordDistribution([
                'shelter_id' => $this->shelter->id,
                'item_id' => $this->riceItem->id,
                'quantity' => 15,
                'refugee_id' => $this->refugeeA->id,
            ], $this->coordinator);
            $this->fail('Seharusnya menolak penyaluran melebihi stok.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('tidak mencukupi', $e->getMessage());
        }

        // Paket di mana salah satu item kurang -> transaksi batal atomik (beras tidak ikut berkurang)
        $package = AidPackage::create([
            'name' => 'Paket Uji',
            'target' => 'keluarga',
            'is_active' => true,
            'created_by' => $this->coordinator->id,
        ]);
        AidPackageItem::create(['aid_package_id' => $package->id, 'item_id' => $this->riceItem->id, 'quantity' => 5]);
        AidPackageItem::create(['aid_package_id' => $package->id, 'item_id' => $this->waterItem->id, 'quantity' => 3]);

        try {
            $service->recordDistribution([
                'shelter_id' => $this->shelter->id,
                'aid_package_id' => $package->id,
                'quantity' => 1,
                'refugee_id' => $this->refugeeA->id,
            ], $this->coordinator);
            $this->fail('Seharusnya menolak paket karena air mineral kurang.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('tidak mencukupi', $e->getMessage());
        }

        $this->assertEquals(10, Stock::where('shelter_id', $this->shelter->id)->where('item_id', $this->riceItem->id)->value('quantity'));
        $this->assertDatabaseCount('distributions', 0);
    }

    /**
     * AC 1 & AC 2: Livewire submit & peringatan penerimaan ganda di hari yang sama untuk keluarga dan barang sama.
     */
    public function test_livewire_submit_and_same_day_duplicate_warning_for_same_family_and_item(): void
    {
        Stock::create(['shelter_id' => $this->shelter->id, 'item_id' => $this->riceItem->id, 'quantity' => 50, 'min_threshold' => 10]);

        // Penyaluran pertama ke keluarga Ahmad Fauzi
        Livewire::actingAs($this->coordinator)
            ->test(DistributionManagement::class)
            ->call('openCreateModal')
            ->set('createForm.shelter_id', $this->shelter->id)
            ->set('createForm.distribution_type', 'item')
            ->set('createForm.item_id', $this->riceItem->id)
            ->set('createForm.quantity', 5)
            ->set('createForm.recipient_type', 'refugee')
            ->set('createForm.refugee_id', $this->refugeeA->id)
            ->call('saveDistribution')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('distributions', 1);

        // Saat memilih keluarga & barang yang sama pada hari yang sama, peringatan langsung muncul di modal
        $component = Livewire::actingAs($this->coordinator)
            ->test(DistributionManagement::class)
            ->call('openCreateModal')
            ->set('createForm.shelter_id', $this->shelter->id)
            ->set('createForm.distribution_type', 'item')
            ->set('createForm.item_id', $this->riceItem->id)
            ->set('createForm.recipient_type', 'refugee')
            ->set('createForm.refugee_id', $this->refugeeA->id);

        $this->assertNotEmpty($component->get('duplicateWarnings'));
        $component->assertSee('Keluarga ini sudah menerima barang yang sama hari ini');

        // Jika tetap dilanjutkan, daftar riwayat menampilkan badge peringatan Ganda Hari Ini
        $component->set('createForm.quantity', 3)
            ->call('saveDistribution')
            ->assertHasNoErrors()
            ->assertSee('Ganda Hari Ini');
    }

    /**
     * AC 2: Filter tanggal, barang, dan penerima berfungsi.
     */
    public function test_filters_by_date_item_and_recipient(): void
    {
        Stock::create(['shelter_id' => $this->shelter->id, 'item_id' => $this->riceItem->id, 'quantity' => 50, 'min_threshold' => 10]);
        Stock::create(['shelter_id' => $this->shelter->id, 'item_id' => $this->waterItem->id, 'quantity' => 50, 'min_threshold' => 10]);

        $service = app(DistributionService::class);
        $service->recordDistribution([
            'shelter_id' => $this->shelter->id,
            'item_id' => $this->riceItem->id,
            'quantity' => 5,
            'refugee_id' => $this->refugeeA->id,
            'distributed_at' => now(),
        ], $this->coordinator);

        $service->recordDistribution([
            'shelter_id' => $this->shelter->id,
            'item_id' => $this->waterItem->id,
            'quantity' => 4,
            'recipient_note' => 'Dapur Umum Sektor 1',
            'distributed_at' => now()->subDays(2),
        ], $this->coordinator);

        // Filter barang = beras -> hanya Ahmad Fauzi
        Livewire::actingAs($this->coordinator)
            ->test(DistributionManagement::class)
            ->set('filters.item', (string) $this->riceItem->id)
            ->assertSee('Ahmad Fauzi')
            ->assertDontSee('Dapur Umum Sektor 1');

        // Filter tanggal hari ini -> hanya Ahmad Fauzi
        Livewire::actingAs($this->coordinator)
            ->test(DistributionManagement::class)
            ->set('filters.start_date', today()->toDateString())
            ->set('filters.end_date', today()->toDateString())
            ->assertSee('Ahmad Fauzi')
            ->assertDontSee('Dapur Umum Sektor 1');

        // Filter penerima kelompok -> hanya Dapur Umum Sektor 1
        Livewire::actingAs($this->coordinator)
            ->test(DistributionManagement::class)
            ->set('filters.recipient', 'group')
            ->assertSee('Dapur Umum Sektor 1')
            ->assertDontSee('Ahmad Fauzi');
    }

    /**
     * AC 3: Koordinator dapat mengoreksi jumlah dan penerima pada hari yang sama; stok & FIFO disesuaikan otomatis.
     */
    public function test_coordinator_can_update_distribution_on_same_day_adjusting_stock_and_fifo(): void
    {
        $d1 = $this->seedReceivedDonation($this->waterItem, 10, now()->subDays(2), 'GDN-UPD-0001');
        $d2 = $this->seedReceivedDonation($this->waterItem, 10, now()->subDay(), 'GDN-UPD-0002');

        $service = app(DistributionService::class);
        $dist = $service->recordDistribution([
            'shelter_id' => $this->shelter->id,
            'item_id' => $this->waterItem->id,
            'quantity' => 12, // menyentuh d1 (10) dan d2 (2) -> keduanya Disalurkan
            'refugee_id' => $this->refugeeA->id,
        ], $this->coordinator);

        $stock = Stock::where('shelter_id', $this->shelter->id)->where('item_id', $this->waterItem->id)->first();
        $this->assertEquals(8, $stock->quantity);
        $this->assertEquals(GoodsDonationStatus::Disalurkan, $d1->fresh()->status);
        $this->assertEquals(GoodsDonationStatus::Disalurkan, $d2->fresh()->status);

        // Koreksi jumlah turun dari 12 menjadi 6 dan ganti penerima ke keluarga Sulaeman
        Livewire::actingAs($this->coordinator)
            ->test(DistributionManagement::class)
            ->call('openEditModal', $dist->id)
            ->set('editForm.quantity', 6)
            ->set('editForm.refugee_id', $this->refugeeB->id)
            ->set('editForm.reason', 'Salah tulis jumlah dus')
            ->call('updateDistribution')
            ->assertHasNoErrors();

        // Stok bertambah kembali 6 (8 -> 14), penerima berubah, d2 kembali 'diterima' (FIFO)!
        $this->assertEquals(14, $stock->fresh()->quantity);
        $this->assertEquals($this->refugeeB->id, $dist->fresh()->refugee_id);
        $this->assertEquals(6, $dist->fresh()->quantity);
        $this->assertEquals(GoodsDonationStatus::Disalurkan, $d1->fresh()->status);
        $this->assertEquals(GoodsDonationStatus::Diterima, $d2->fresh()->status);
    }

    /**
     * AC 3: Penyaluran hari sebelumnya tidak dapat diubah.
     */
    public function test_cannot_update_distribution_from_previous_day(): void
    {
        Stock::create(['shelter_id' => $this->shelter->id, 'item_id' => $this->riceItem->id, 'quantity' => 30, 'min_threshold' => 10]);

        $service = app(DistributionService::class);
        $dist = $service->recordDistribution([
            'shelter_id' => $this->shelter->id,
            'item_id' => $this->riceItem->id,
            'quantity' => 5,
            'refugee_id' => $this->refugeeA->id,
            'distributed_at' => now()->subDay(),
        ], $this->coordinator);

        $this->expectException(\InvalidArgumentException::class);
        $service->updateDistribution($dist, ['quantity' => 8], $this->coordinator);
    }

    /**
     * AC 4: Pembatalan penyaluran pada hari yang sama mengembalikan stok & menyesuaikan status donasi FIFO.
     */
    public function test_coordinator_can_cancel_distribution_on_same_day_and_restores_stock_and_donation_status(): void
    {
        $donation = $this->seedReceivedDonation($this->waterItem, 10, now()->subDay(), 'GDN-CNL-0001');

        $service = app(DistributionService::class);
        $dist = $service->recordDistribution([
            'shelter_id' => $this->shelter->id,
            'item_id' => $this->waterItem->id,
            'quantity' => 6,
            'refugee_id' => $this->refugeeA->id,
        ], $this->coordinator);

        $stock = Stock::where('shelter_id', $this->shelter->id)->where('item_id', $this->waterItem->id)->first();
        $this->assertEquals(4, $stock->quantity);
        $this->assertEquals(GoodsDonationStatus::Disalurkan, $donation->fresh()->status);

        // Batalkan via Livewire dengan alasan wajib
        Livewire::actingAs($this->coordinator)
            ->test(DistributionManagement::class)
            ->call('openCancelModal', $dist->id)
            ->set('cancelReason', 'Salah pencatatan keluarga penerima di lapangan')
            ->call('confirmCancel')
            ->assertHasNoErrors();

        $this->assertSoftDeleted('distributions', ['id' => $dist->id]);
        $this->assertEquals(10, $stock->fresh()->quantity);
        $this->assertEquals(GoodsDonationStatus::Diterima, $donation->fresh()->status);
    }

    /**
     * AC 4 Edge Case: Pembatalan penyaluran saat baris stok sempat dihapus (soft-deleted) berhasil restore tanpa error.
     */
    public function test_cancelling_distribution_restores_soft_deleted_stock_without_error(): void
    {
        $stock = Stock::create([
            'shelter_id' => $this->shelter->id,
            'item_id' => $this->riceItem->id,
            'quantity' => 10,
            'min_threshold' => 5,
        ]);

        $service = app(DistributionService::class);
        $dist = $service->recordDistribution([
            'shelter_id' => $this->shelter->id,
            'item_id' => $this->riceItem->id,
            'quantity' => 10,
            'refugee_id' => $this->refugeeA->id,
        ], $this->coordinator);

        // Stok kini 0 lalu di-soft delete
        $this->assertEquals(0, $stock->fresh()->quantity);
        $stock->delete();
        $this->assertSoftDeleted('stocks', ['id' => $stock->id]);

        // Batalkan penyaluran pada hari yang sama -> baris stok otomatis direstore dan kembali 10
        $service->cancelDistribution($dist, 'Batal diserahkan karena barang tertukar', $this->coordinator);

        $restored = Stock::find($stock->id);
        $this->assertNotNull($restored);
        $this->assertNull($restored->deleted_at);
        $this->assertEquals(10, $restored->quantity);
    }

    /**
     * AC 4: Pembatalan ditolak bila lewat hari yang sama atau alasan kosong.
     */
    public function test_cannot_cancel_distribution_after_same_day_or_without_reason(): void
    {
        Stock::create(['shelter_id' => $this->shelter->id, 'item_id' => $this->riceItem->id, 'quantity' => 30, 'min_threshold' => 10]);

        $service = app(DistributionService::class);
        $todayDist = $service->recordDistribution([
            'shelter_id' => $this->shelter->id,
            'item_id' => $this->riceItem->id,
            'quantity' => 5,
            'refugee_id' => $this->refugeeA->id,
            'distributed_at' => now(),
        ], $this->coordinator);

        $yesterdayDist = $service->recordDistribution([
            'shelter_id' => $this->shelter->id,
            'item_id' => $this->riceItem->id,
            'quantity' => 5,
            'refugee_id' => $this->refugeeB->id,
            'distributed_at' => now()->subDay(),
        ], $this->coordinator);

        // Alasan kosong ditolak
        try {
            $service->cancelDistribution($todayDist, '   ', $this->coordinator);
            $this->fail('Seharusnya menolak pembatalan tanpa alasan.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('wajib diisi', $e->getMessage());
        }

        // Lewat hari yang sama ditolak
        try {
            $service->cancelDistribution($yesterdayDist, 'Alasan pembatalan valid', $this->coordinator);
            $this->fail('Seharusnya menolak pembatalan penyaluran kemarin.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('hari yang sama', $e->getMessage());
        }
    }

    /**
     * Otorisasi Posko: Koordinator lain tidak boleh mencatat, melihat, mengubah, atau membatalkan penyaluran posko bukan miliknya.
     */
    public function test_other_coordinator_cannot_record_view_update_or_cancel_unmanaged_shelter_distribution(): void
    {
        Stock::create(['shelter_id' => $this->shelter->id, 'item_id' => $this->riceItem->id, 'quantity' => 30, 'min_threshold' => 10]);

        // Koordinator lain mencoba mencatat penyaluran di posko Budi
        Livewire::actingAs($this->otherCoordinator)
            ->test(DistributionManagement::class)
            ->set('createForm.shelter_id', $this->shelter->id)
            ->set('createForm.distribution_type', 'item')
            ->set('createForm.item_id', $this->riceItem->id)
            ->set('createForm.quantity', 5)
            ->set('createForm.recipient_type', 'group')
            ->set('createForm.recipient_note', 'Kelompok Uji')
            ->set('createForm.distributed_at', now()->format('Y-m-d\TH:i'))
            ->call('saveDistribution')
            ->assertForbidden();

        // Buat penyaluran sah oleh Budi
        $dist = app(DistributionService::class)->recordDistribution([
            'shelter_id' => $this->shelter->id,
            'item_id' => $this->riceItem->id,
            'quantity' => 5,
            'refugee_id' => $this->refugeeA->id,
        ], $this->coordinator);

        // Koordinator lain mencoba melihat detail, mengubah, atau membatalkan
        Livewire::actingAs($this->otherCoordinator)
            ->test(DistributionManagement::class)
            ->call('openDetailModal', $dist->id)
            ->assertForbidden();

        Livewire::actingAs($this->otherCoordinator)
            ->test(DistributionManagement::class)
            ->call('openEditModal', $dist->id)
            ->assertForbidden();

        Livewire::actingAs($this->otherCoordinator)
            ->test(DistributionManagement::class)
            ->set('editForm.id', $dist->id)
            ->set('editForm.quantity', 2)
            ->set('editForm.recipient_type', 'group')
            ->set('editForm.recipient_note', 'Diubah paksa')
            ->call('updateDistribution')
            ->assertForbidden();

        Livewire::actingAs($this->otherCoordinator)
            ->test(DistributionManagement::class)
            ->call('openCancelModal', $dist->id)
            ->assertForbidden();

        Livewire::actingAs($this->otherCoordinator)
            ->test(DistributionManagement::class)
            ->set('activeDistribution', $dist)
            ->set('cancelReason', 'Mencoba membatalkan penyaluran posko lain')
            ->call('confirmCancel')
            ->assertForbidden();

        // Data tetap utuh
        $this->assertEquals(5, $dist->fresh()->quantity);
        $this->assertNull($dist->fresh()->deleted_at);
    }
}
