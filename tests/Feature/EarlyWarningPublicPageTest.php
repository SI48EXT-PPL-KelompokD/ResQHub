<?php

namespace Tests\Feature;

use App\Models\EarlyWarning;
use App\Models\User;
use App\Support\AppNavigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EarlyWarningPublicPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function activeWarning(array $overrides = []): EarlyWarning
    {
        return EarlyWarning::factory()->active()->create(array_merge([
            'title' => 'Potensi Banjir Citarum',
            'level' => 'siaga',
            'target_regencies' => ['Kabupaten Bandung'],
            'instruction' => 'Siapkan tas siaga dan menuju posko terdekat bila air naik.',
        ], $overrides));
    }

    private function warga(string $regency = 'Kabupaten Bandung'): User
    {
        return User::factory()->create(['role' => 'warga', 'regency' => $regency]);
    }

    public function test_guest_sees_active_warning_banner_on_home_page(): void
    {
        $warning = $this->activeWarning();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Potensi Banjir Citarum')
            ->assertSee('Siaga')
            ->assertSee('Siapkan tas siaga')
            ->assertSee('Cari Posko Terdekat')
            ->assertSee(route('warnings.public.show', $warning), false);
    }

    public function test_home_page_has_no_banner_without_active_warning(): void
    {
        EarlyWarning::factory()->create(['title' => 'Draf Belum Terbit']);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Draf Belum Terbit')
            ->assertDontSee('Peringatan dini aktif');
    }

    public function test_draft_revoked_expired_and_out_of_period_warnings_are_hidden_from_public(): void
    {
        EarlyWarning::factory()->create(['title' => 'Masih Draf']);
        EarlyWarning::factory()->create(['title' => 'Sudah Dicabut', 'status' => EarlyWarning::STATUS_REVOKED, 'revoke_reason' => 'Air surut']);
        EarlyWarning::factory()->create(['title' => 'Sudah Kedaluwarsa', 'status' => EarlyWarning::STATUS_EXPIRED]);
        EarlyWarning::factory()->active()->create(['title' => 'Belum Mulai', 'starts_at' => now()->addHour(), 'ends_at' => now()->addDay()]);
        EarlyWarning::factory()->active()->create(['title' => 'Lewat Masa Berlaku', 'starts_at' => now()->subDays(2), 'ends_at' => now()->subHour()]);

        foreach ([route('home'), route('warnings.public')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('Masih Draf')
                ->assertDontSee('Sudah Dicabut')
                ->assertDontSee('Sudah Kedaluwarsa')
                ->assertDontSee('Belum Mulai')
                ->assertDontSee('Lewat Masa Berlaku');
        }

        $this->get(route('warnings.public'))->assertSee('Tidak ada peringatan dini yang sedang berlaku.');
    }

    public function test_banner_shows_highest_level_first_and_links_to_other_warnings(): void
    {
        $this->activeWarning(['title' => 'Waspada Longsor Lembang', 'level' => 'waspada']);
        $this->activeWarning(['title' => 'Awas Banjir Bandang Baleendah', 'level' => 'awas']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Awas Banjir Bandang Baleendah')
            ->assertDontSee('Waspada Longsor Lembang')
            ->assertSee('Ada 1 peringatan aktif lainnya.')
            ->assertSee(route('warnings.public'), false);

        $this->get(route('warnings.public'))
            ->assertOk()
            ->assertSeeInOrder(['Awas Banjir Bandang Baleendah', 'Waspada Longsor Lembang']);
    }

    public function test_citizen_dashboard_shows_banner_only_for_own_regency(): void
    {
        $this->activeWarning(['title' => 'Banjir Kabupaten Bandung']);
        $this->activeWarning(['title' => 'Longsor Garut', 'target_regencies' => ['Kabupaten Garut']]);

        $this->actingAs($this->warga())->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Banjir Kabupaten Bandung')
            ->assertDontSee('Longsor Garut')
            ->assertSee('Cari Posko Terdekat');

        $this->actingAs($this->warga('Kota Cimahi'))->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Banjir Kabupaten Bandung')
            ->assertDontSee('Longsor Garut');
    }

    public function test_citizen_list_is_filtered_by_regency_but_guest_sees_all(): void
    {
        $this->activeWarning(['title' => 'Banjir Kabupaten Bandung']);
        $this->activeWarning(['title' => 'Longsor Garut', 'target_regencies' => ['Kabupaten Garut']]);

        $this->get(route('warnings.public'))
            ->assertOk()
            ->assertSee('Banjir Kabupaten Bandung')
            ->assertSee('Longsor Garut');

        $this->actingAs($this->warga())->get(route('warnings.public'))
            ->assertOk()
            ->assertSee('Peringatan yang sedang berlaku untuk Kabupaten Bandung')
            ->assertSee('Banjir Kabupaten Bandung')
            ->assertDontSee('Longsor Garut');
    }

    public function test_radius_only_warning_is_shown_to_every_citizen(): void
    {
        $this->activeWarning(['title' => 'Radius Gunung Api', 'target_regencies' => null]);

        $this->actingAs($this->warga('Kota Cimahi'))->get(route('warnings.public'))
            ->assertOk()
            ->assertSee('Radius Gunung Api');
    }

    public function test_detail_page_shows_instruction_target_area_map_and_shelter_button(): void
    {
        $warning = $this->activeWarning(['radius_km' => 7, 'center_lat' => -6.99, 'center_lng' => 107.62]);

        $this->get(route('warnings.public.show', $warning))
            ->assertOk()
            ->assertSee('Potensi Banjir Citarum')
            ->assertSee('Siapkan tas siaga dan menuju posko terdekat bila air naik.')
            ->assertSee('Kabupaten Bandung')
            ->assertSee('radius 7 km')
            ->assertSee('peta-area-sasaran', false)
            ->assertSee('Cari Posko Terdekat')
            ->assertSee(route('public.shelters'), false);
    }

    public function test_detail_page_without_radius_has_no_map(): void
    {
        $warning = $this->activeWarning(['radius_km' => null, 'center_lat' => null, 'center_lng' => null]);

        $this->get(route('warnings.public.show', $warning))
            ->assertOk()
            ->assertSee('Kabupaten Bandung')
            ->assertDontSee('peta-area-sasaran', false);
    }

    public function test_detail_page_returns_404_for_warning_that_is_not_active(): void
    {
        $draft = EarlyWarning::factory()->create();
        $revoked = EarlyWarning::factory()->create(['status' => EarlyWarning::STATUS_REVOKED, 'revoke_reason' => 'Air surut']);
        $overdue = EarlyWarning::factory()->active()->create(['starts_at' => now()->subDays(2), 'ends_at' => now()->subHour()]);

        foreach ([$draft, $revoked, $overdue] as $warning) {
            $this->get(route('warnings.public.show', $warning))->assertNotFound();
        }
    }

    public function test_citizen_sidebar_links_to_active_warnings_page(): void
    {
        $items = collect(AppNavigation::forUser($this->warga()))->pluck('items')->flatten(1);
        $item = $items->firstWhere('label', 'Peringatan Dini');

        $this->assertFalse($item['soon']);
        $this->assertSame('warnings.public', $item['route']);
    }
}
