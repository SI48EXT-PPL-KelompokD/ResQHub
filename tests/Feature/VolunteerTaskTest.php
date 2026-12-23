<?php

namespace Tests\Feature;

use App\Livewire\Volunteer\TaskManager;
use App\Models\DisasterEvent;
use App\Models\Shelter;
use App\Models\SosRequest;
use App\Models\TaskAssignment;
use App\Models\TaskReport;
use App\Models\User;
use App\Models\VolunteerProfile;
use App\Models\VolunteerTask;
use App\Notifications\SosStatusUpdatedNotification;
use App\Services\TaskCancellationService;
use App\Services\TaskOfferService;
use App\Services\TaskReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class VolunteerTaskTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function koordinator(): User
    {
        return User::where('email', 'koordinator.budi@resqhub.id')->firstOrFail();
    }

    private function relawan(string $email = 'relawan.rian@resqhub.id'): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function relawanBaru(string $name, float $lat, float $lng, int $skillId, string $availability = 'siap'): VolunteerProfile
    {
        $user = User::factory()->create([
            'name' => $name,
            'role' => 'relawan',
            'regency' => 'Kabupaten Bandung',
        ]);

        $profile = $user->volunteerProfile()->create([
            'domicile_lat' => $lat,
            'domicile_lng' => $lng,
            'radius_km' => 20,
            'availability' => $availability,
        ]);

        $profile->skills()->attach($skillId);

        return $profile;
    }

    private function tugasBaru(array $attributes = []): VolunteerTask
    {
        return VolunteerTask::create(array_merge([
            'disaster_event_id' => 1,
            'skill_id' => 1,
            'title' => 'Tugas Uji Coba',
            'description' => 'Deskripsi tugas uji coba.',
            'lat' => -6.9961,
            'lng' => 107.6238,
            'quota' => 2,
            'start_at' => Carbon::now()->addDay(),
            'end_at' => Carbon::now()->addDay()->addHours(3),
            'status' => 'terbuka',
            'created_by' => $this->koordinator()->id,
        ], $attributes));
    }

    public function test_koordinator_dapat_membuka_halaman_tugas(): void
    {
        $this->actingAs($this->koordinator())
            ->get('/admin/tasks')
            ->assertStatus(200)
            ->assertSee('Tugas Relawan')
            ->assertSee('Buat Tugas')
            ->assertSee('Daftar tugas');
    }

    public function test_relawan_dapat_membuka_halaman_tugas_saya(): void
    {
        $this->actingAs($this->relawan())
            ->get('/admin/tasks')
            ->assertStatus(200)
            ->assertSee('Tugas saya')
            ->assertDontSee('Buat Tugas');
    }

    public function test_nakes_dapat_membuka_halaman_tugas_saya(): void
    {
        $nakes = User::where('email', 'nakes.hendra@resqhub.id')->firstOrFail();

        $this->actingAs($nakes)
            ->get('/admin/tasks')
            ->assertStatus(200)
            ->assertSee('Tugas Saya')
            ->assertDontSee('Buat Tugas');
    }

    public function test_warga_tidak_dapat_membuka_halaman_tugas(): void
    {
        $warga = User::where('role', 'warga')->firstOrFail();

        $this->actingAs($warga)
            ->get('/admin/tasks')
            ->assertStatus(403);
    }

    public function test_daftar_tugas_disaring_berdasarkan_status(): void
    {
        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->assertSee('Dapur Umum GOR Baleendah')
            ->call('setFilter', 'selesai')
            ->assertSet('statusFilter', 'selesai')
            ->assertSee('Distribusi Logistik Posko Al-Ikhlas')
            ->assertDontSee('Dapur Umum GOR Baleendah');
    }

    public function test_tugas_dapat_dibuat_dari_sos(): void
    {
        $this->actingAs($this->koordinator());

        $start = Carbon::now()->addDay()->format('Y-m-d\TH:i');
        $end = Carbon::now()->addDay()->addHours(3)->format('Y-m-d\TH:i');

        Livewire::test(TaskManager::class)
            ->call('openCreate')
            ->set('sosRequestId', 1)
            ->assertSet('title', fn ($title) => str_contains($title, 'Evakuasi'))
            ->set('skillId', 1)
            ->set('title', 'Evakuasi Warga RW 07')
            ->set('description', 'Evakuasi warga terdampak banjir.')
            ->set('quota', 2)
            ->set('startAt', $start)
            ->set('endAt', $end)
            ->set('lat', '-6.9961000')
            ->set('lng', '107.6238000')
            ->call('sendOffers')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('volunteer_tasks', [
            'title' => 'Evakuasi Warga RW 07',
            'sos_request_id' => 1,
            'quota' => 2,
            'status' => 'terbuka',
        ]);

        $this->assertDatabaseHas('sos_requests', ['id' => 1, 'status' => 'ditangani']);
    }

    public function test_sos_warga_sampai_tugas_selesai_pada_kejadian_yang_sama(): void
    {
        Notification::fake();
        $warga = User::factory()->create(['role' => 'warga']);
        $coordinator = $this->koordinator();
        $event = DisasterEvent::factory()->create(['lat' => -7.55, 'lng' => 107.21]);
        Shelter::factory()->create(['coordinator_id' => $coordinator->id, 'disaster_event_id' => $event->id]);
        $this->actingAs($warga)->post(route('admin.sos.store'), [
            'help_type' => 'evakuasi', 'people_count' => 2, 'has_vulnerable' => true,
            'lat' => -7.55, 'lng' => 107.21, 'phone_number' => '081234567890', 'note' => 'Titik kumpul di balai desa.',
        ])->assertSessionHasNoErrors();
        $sos = SosRequest::query()->ownedBy($warga->id)->sole();
        $this->actingAs($coordinator)->get(route('admin.dashboard'))->assertOk()->assertSee(route('admin.sos.show', $sos));
        $operator = Livewire::withQueryParams(['sos' => $sos->id])->test(TaskManager::class)
            ->assertSet('description', $sos->note)->call('sendOffers')->assertHasNoErrors();
        $task = $sos->volunteerTasks()->sole();
        $this->assertSame($event->id, $task->disaster_event_id);
        $this->assertSame(SosRequest::STATUS_HANDLED, $sos->fresh()->status);
        $task->assignments()->create(['volunteer_profile_id' => $this->relawan()->volunteerProfile->id, 'status' => 'diterima']);
        $operator->call('completeTask', $task->id)->assertHasNoErrors();

        $this->assertSame(SosRequest::STATUS_COMPLETED, $sos->fresh()->status);
        Notification::assertSentToTimes($warga, SosStatusUpdatedNotification::class, 2);
        $this->actingAs($warga)->get(route('admin.sos.show', $sos))->assertOk()
            ->assertSeeTextInOrder(['Status menjadi Ditangani', 'Status menjadi Selesai']);
    }

    public function test_antrean_dan_form_tugas_mengikuti_wilayah_dan_status_sos_terkini(): void
    {
        $coordinator = $this->koordinator();
        $otherCoordinator = User::factory()->create(['role' => 'koordinator']);
        $otherShelter = Shelter::factory()->create(['coordinator_id' => $otherCoordinator->id]);
        $other = SosRequest::factory()->create(['disaster_event_id' => $otherShelter->disaster_event_id]);
        $open = SosRequest::factory()->vulnerable()->create();
        $this->actingAs($coordinator)->get(route('admin.dashboard'))->assertOk()
            ->assertSee(route('admin.sos.show', $open))->assertDontSee(route('admin.sos.show', $other));
        $operator = Livewire::test(TaskManager::class)->assertDontSee($other->requester->name)
            ->set('sosRequestId', $open->id)->assertSet('description', $open->note);
        $this->actingAs($open->requester)->delete(route('admin.sos.destroy', $open), ['cancel_reason' => 'Sudah dijemput keluarga.'])
            ->assertSessionHasNoErrors();
        $this->actingAs($coordinator);
        $operator->call('sendOffers')->assertHasErrors('sosRequestId');

        $this->assertSame(SosRequest::STATUS_CANCELLED, $open->fresh()->status);
        $this->assertDatabaseMissing('volunteer_tasks', ['sos_request_id' => $open->id]);
    }

    public function test_rekomendasi_hanya_menampilkan_relawan_siap_dengan_keahlian_sesuai(): void
    {
        $dekat = $this->relawanBaru('Relawan Dekat', -6.9900, 107.6200, 1);
        $this->relawanBaru('Relawan Tidak Siap', -6.9901, 107.6201, 1, 'tidak_siap');
        $this->relawanBaru('Relawan Salah Keahlian', -6.9902, 107.6202, 3);

        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('openCreate')
            ->set('skillId', 1)
            ->set('startAt', Carbon::now()->addDay()->format('Y-m-d\TH:i'))
            ->set('endAt', Carbon::now()->addDay()->addHours(3)->format('Y-m-d\TH:i'))
            ->set('lat', '-6.9961000')
            ->set('lng', '107.6238000')
            ->assertSee('Rekomendasi relawan')
            ->assertSee($dekat->user->name)
            ->assertDontSee('Relawan Tidak Siap')
            ->assertDontSee('Relawan Salah Keahlian');
    }

    public function test_rekomendasi_diurutkan_berdasarkan_jarak(): void
    {
        $dekat = $this->relawanBaru('Relawan Radius Dekat', -6.9960, 107.6239, 1);
        $jauh = $this->relawanBaru('Relawan Radius Jauh', -6.8000, 107.9000, 1);

        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('openCreate')
            ->set('skillId', 1)
            ->set('startAt', Carbon::now()->addDay()->format('Y-m-d\TH:i'))
            ->set('endAt', Carbon::now()->addDay()->addHours(3)->format('Y-m-d\TH:i'))
            ->set('lat', '-6.9961000')
            ->set('lng', '107.6238000')
            ->assertSeeInOrder([$dekat->user->name, $jauh->user->name]);
    }

    public function test_rekomendasi_memakai_koordinat_wilayah_bila_profil_kosong(): void
    {
        $dekat = User::factory()->create([
            'name' => 'Relawan Pusat Kota',
            'role' => 'relawan',
            'regency' => 'Kota Bandung',
        ])->volunteerProfile()->create([
            'radius_km' => 20,
            'availability' => 'siap',
        ]);
        $dekat->skills()->attach(1);

        $jauh = User::factory()->create([
            'name' => 'Relawan Luar Kota',
            'role' => 'relawan',
            'regency' => 'Kabupaten Garut',
        ])->volunteerProfile()->create([
            'radius_km' => 20,
            'availability' => 'siap',
        ]);
        $jauh->skills()->attach(1);

        // Simulasikan profil lama yang dibuat sebelum koordinat wilayah disimpan.
        DB::table('volunteer_profiles')
            ->whereIn('id', [$dekat->id, $jauh->id])
            ->update(['domicile_lat' => null, 'domicile_lng' => null]);

        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('openCreate')
            ->set('skillId', 1)
            ->set('startAt', Carbon::now()->addDay()->format('Y-m-d\TH:i'))
            ->set('endAt', Carbon::now()->addDay()->addHours(3)->format('Y-m-d\TH:i'))
            ->set('lat', '-6.9175')
            ->set('lng', '107.6191')
            ->assertSeeInOrder(['Relawan Pusat Kota', 'Relawan Luar Kota']);
    }

    public function test_relawan_dengan_jadwal_bentrok_tidak_direkomendasikan(): void
    {
        $bentrok = $this->relawanBaru('Relawan Jadwal Bentrok', -6.9900, 107.6200, 1);

        $this->tugasBaru([
            'title' => 'Tugas Bentrok',
            'start_at' => Carbon::now()->addDay(),
            'end_at' => Carbon::now()->addDay()->addHours(2),
            'status' => 'berjalan',
        ])->assignments()->create([
            'volunteer_profile_id' => $bentrok->id,
            'status' => 'diterima',
        ]);

        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('openCreate')
            ->set('skillId', 1)
            ->set('startAt', Carbon::now()->addDay()->addHour()->format('Y-m-d\TH:i'))
            ->set('endAt', Carbon::now()->addDay()->addHours(3)->format('Y-m-d\TH:i'))
            ->set('lat', '-6.9961000')
            ->set('lng', '107.6238000')
            ->assertDontSee('Relawan Jadwal Bentrok');
    }

    public function test_penawaran_dikirim_maksimal_sesuai_kuota(): void
    {
        $satu = $this->relawanBaru('Relawan Kuota Satu', -6.9900, 107.6200, 1);
        $dua = $this->relawanBaru('Relawan Kuota Dua', -6.9910, 107.6210, 1);
        $tiga = $this->relawanBaru('Relawan Kuota Tiga', -6.9920, 107.6220, 1);

        $this->actingAs($this->koordinator());

        $component = Livewire::test(TaskManager::class)
            ->call('openCreate')
            ->set('skillId', 1)
            ->set('quota', 2)
            ->set('title', 'Tugas Kuota Terbatas')
            ->set('description', 'Kuota hanya dua relawan.')
            ->set('startAt', Carbon::now()->addDay()->format('Y-m-d\TH:i'))
            ->set('endAt', Carbon::now()->addDay()->addHours(3)->format('Y-m-d\TH:i'))
            ->set('lat', '-6.9961000')
            ->set('lng', '107.6238000')
            ->call('toggleProfile', $satu->id)
            ->call('toggleProfile', $dua->id)
            ->call('toggleProfile', $tiga->id)
            ->assertSet('notificationType', 'error')
            ->assertCount('selectedProfiles', 2)
            ->call('sendOffers')
            ->assertHasNoErrors();

        $task = VolunteerTask::where('title', 'Tugas Kuota Terbatas')->firstOrFail();

        $this->assertSame(2, $task->assignments()->count());
        $this->assertSame(2, $task->assignments()->where('status', 'ditawarkan')->count());
        $this->assertCount(1, $satu->user->notifications);
        $this->assertCount(0, $tiga->user->notifications);
    }

    public function test_tugas_selesai_tidak_dapat_diubah(): void
    {
        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('openEdit', 2)
            ->assertSet('notificationType', 'error')
            ->assertSet('notification', 'Tugas yang sudah dibatalkan atau selesai tidak dapat diubah.');
    }

    public function test_perubahan_tugas_mengirim_notifikasi_ke_relawan(): void
    {
        $relawan = $this->relawan();
        $task = $this->tugasBaru([
            'title' => 'Tugas Yang Diubah',
            'start_at' => Carbon::now()->addDays(2),
            'end_at' => Carbon::now()->addDays(2)->addHours(3),
        ]);

        $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'diterima',
        ]);

        $before = $relawan->notifications()->count();

        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('openEdit', $task->id)
            ->assertSet('showForm', true)
            ->set('description', 'Deskripsi terbaru setelah perubahan.')
            ->set('quota', 3)
            ->call('saveChanges')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('volunteer_tasks', [
            'id' => $task->id,
            'description' => 'Deskripsi terbaru setelah perubahan.',
            'quota' => 3,
        ]);

        $this->assertSame($before + 1, $relawan->notifications()->count());
    }

    public function test_ubah_tugas_dapat_sekaligus_mengirim_penawaran_baru(): void
    {
        $relawan = $this->relawanBaru('Relawan Tambahan', -6.9900, 107.6200, 1);
        $task = $this->tugasBaru(['quota' => 2, 'title' => 'Tugas Tambah Relawan']);

        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('openEdit', $task->id)
            ->assertSet('showForm', true)
            ->set('skillId', 1)
            ->call('toggleProfile', $relawan->id)
            ->call('saveChanges')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('task_assignments', [
            'volunteer_task_id' => $task->id,
            'volunteer_profile_id' => $relawan->id,
            'status' => 'ditawarkan',
        ]);
        $this->assertCount(1, $relawan->user->notifications);
    }

    public function test_menurunkan_kuota_membatalkan_penawaran_aktif_yang_melebihi_kuota(): void
    {
        $relawanPertama = $this->relawanBaru('Relawan Pertama', -6.99, 107.62, 1);
        $relawanKedua = $this->relawanBaru('Relawan Kedua', -6.98, 107.61, 1);
        $task = $this->tugasBaru(['quota' => 2]);
        $pertama = $task->assignments()->create([
            'volunteer_profile_id' => $relawanPertama->id,
            'status' => 'ditawarkan',
        ]);
        $kedua = $task->assignments()->create([
            'volunteer_profile_id' => $relawanKedua->id,
            'status' => 'ditawarkan',
        ]);

        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('openEdit', $task->id)
            ->set('quota', 1)
            ->call('saveChanges')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('task_assignments', ['id' => $pertama->id, 'status' => 'ditawarkan']);
        $this->assertDatabaseHas('task_assignments', [
            'id' => $kedua->id,
            'status' => 'ditolak',
            'reject_reason' => 'Kuota tugas dikurangi.',
        ]);
    }

    public function test_kuota_tidak_dapat_diturunkan_di_bawah_jumlah_relawan_yang_menerima(): void
    {
        $relawan = $this->relawan();
        $relawanKedua = $this->relawanBaru('Relawan Kedua', -6.98, 107.61, 1);
        $task = $this->tugasBaru(['quota' => 2]);
        $assignment = $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'diterima',
        ]);
        $assignmentKedua = $task->assignments()->create([
            'volunteer_profile_id' => $relawanKedua->id,
            'status' => 'diterima',
        ]);

        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('openEdit', $task->id)
            ->set('quota', 1)
            ->call('saveChanges')
            ->assertHasErrors(['quota']);

        $this->assertDatabaseHas('volunteer_tasks', ['id' => $task->id, 'quota' => 2]);
        $this->assertDatabaseHas('task_assignments', ['id' => $assignment->id, 'status' => 'diterima']);
        $this->assertDatabaseHas('task_assignments', ['id' => $assignmentKedua->id, 'status' => 'diterima']);
    }

    public function test_tugas_yang_dibatalkan_sejak_form_dibuka_tidak_dapat_diubah(): void
    {
        $task = $this->tugasBaru(['title' => 'Tugas sebelum batal']);
        $this->actingAs($this->koordinator());

        $component = Livewire::test(TaskManager::class)
            ->call('openEdit', $task->id)
            ->set('title', 'Judul yang tidak boleh tersimpan');

        DB::table('volunteer_tasks')->where('id', $task->id)->update([
            'status' => 'dibatalkan',
            'cancel_reason' => 'Kebutuhan sudah tertangani',
        ]);

        $component
            ->call('saveChanges')
            ->assertSet('notificationType', 'error')
            ->assertSet('notification', 'Tugas yang sudah dibatalkan atau selesai tidak dapat diubah.');

        $this->assertDatabaseHas('volunteer_tasks', [
            'id' => $task->id,
            'title' => 'Tugas sebelum batal',
            'status' => 'dibatalkan',
        ]);
    }

    public function test_service_menolak_perubahan_tugas_setelah_status_berubah(): void
    {
        $task = $this->tugasBaru();

        DB::table('volunteer_tasks')->where('id', $task->id)->update([
            'status' => 'dibatalkan',
            'cancel_reason' => 'Kebutuhan sudah tertangani',
        ]);

        try {
            app(TaskOfferService::class)->updateWithOffers($task, [
                'quota' => 2,
                'skill_id' => 1,
            ], [], 1);
            $this->fail('Service seharusnya menolak perubahan tugas yang sudah dibatalkan.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('task', $exception->errors());
        }

        $this->assertDatabaseHas('volunteer_tasks', ['id' => $task->id, 'status' => 'dibatalkan']);
    }

    public function test_ganti_keahlian_membatalkan_penawaran_relawan_yang_tidak_cocok(): void
    {
        $relawan = $this->relawanBaru('Relawan Keahlian Lama', -6.99, 107.62, 1);
        $task = $this->tugasBaru(['skill_id' => 1]);
        $assignment = $task->assignments()->create([
            'volunteer_profile_id' => $relawan->id,
            'status' => 'ditawarkan',
        ]);
        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('openEdit', $task->id)
            ->set('skillId', 3)
            ->call('saveChanges')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('volunteer_tasks', ['id' => $task->id, 'skill_id' => 3]);
        $this->assertDatabaseHas('task_assignments', [
            'id' => $assignment->id,
            'status' => 'ditolak',
            'reject_reason' => 'Keahlian tugas berubah.',
        ]);
    }

    public function test_keahlian_tugas_tidak_dapat_diubah_setelah_relawan_menerima(): void
    {
        $relawan = $this->relawan();
        $task = $this->tugasBaru(['skill_id' => 1]);
        $assignment = $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'diterima',
        ]);
        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('openEdit', $task->id)
            ->set('skillId', 3)
            ->call('saveChanges')
            ->assertHasErrors(['skillId']);

        $this->assertDatabaseHas('volunteer_tasks', ['id' => $task->id, 'skill_id' => 1]);
        $this->assertDatabaseHas('task_assignments', ['id' => $assignment->id, 'status' => 'diterima']);
    }

    public function test_ganti_keahlian_membatalkan_pilihan_relawan_lama(): void
    {
        $relawan = $this->relawan();
        $profileId = $relawan->volunteerProfile->id;

        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('openCreate')
            ->set('title', 'Tugas Logistik Baru')
            ->set('description', 'Deskripsi tugas logistik.')
            ->set('quota', 1)
            ->set('startAt', Carbon::now()->addDay()->format('Y-m-d\TH:i'))
            ->set('endAt', Carbon::now()->addDay()->addHours(3)->format('Y-m-d\TH:i'))
            ->set('lat', '-6.9961000')
            ->set('lng', '107.6238000')
            ->set('skillId', 1)
            ->call('toggleProfile', $profileId)
            ->assertSet('selectedProfiles', [$profileId])
            ->set('skillId', 3) // Logistik & Pergudangan
            ->assertSet('selectedProfiles', [])
            ->call('sendOffers')
            ->assertHasNoErrors();

        $task = VolunteerTask::where('title', 'Tugas Logistik Baru')->firstOrFail();

        $this->assertSame(0, $task->assignments()->count());
    }

    public function test_kolom_kuota_dikosongkan_tidak_menyebabkan_error_500(): void
    {
        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('openCreate')
            ->set('title', 'Tugas Kuota Kosong')
            ->set('description', 'Deskripsi tugas.')
            ->set('skillId', 1)
            ->set('startAt', Carbon::now()->addDay()->format('Y-m-d\TH:i'))
            ->set('endAt', Carbon::now()->addDay()->addHours(3)->format('Y-m-d\TH:i'))
            ->set('lat', '-6.9961000')
            ->set('lng', '107.6238000')
            ->set('quota', '')
            ->assertSet('quota', '')
            ->call('sendOffers')
            ->assertHasErrors(['quota']);

        $this->assertDatabaseMissing('volunteer_tasks', ['title' => 'Tugas Kuota Kosong']);

        $task = $this->tugasBaru(['title' => 'Tugas Ubah Kuota']);

        Livewire::test(TaskManager::class)
            ->call('openEdit', $task->id)
            ->set('quota', '')
            ->call('saveChanges')
            ->assertHasErrors(['quota']);

        $this->assertDatabaseHas('volunteer_tasks', ['id' => $task->id, 'quota' => 2]);
    }

    public function test_relawan_yang_sudah_menerima_tidak_dapat_dipilih_ulang_saat_ubah(): void
    {
        $relawan = $this->relawan();
        $task = $this->tugasBaru([
            'title' => 'Tugas Sudah Diterima',
            'quota' => 2,
        ]);

        $assignment = $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'diterima',
        ]);

        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('openEdit', $task->id)
            ->assertDontSee($relawan->name)
            ->call('toggleProfile', $relawan->volunteerProfile->id)
            ->call('saveChanges')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('task_assignments', [
            'id' => $assignment->id,
            'status' => 'diterima',
        ]);
        $this->assertSame(0, $task->assignments()->where('status', 'ditawarkan')->count());
    }

    public function test_tombol_buat_tugas_pada_sos_membuka_form_terisi(): void
    {
        $this->actingAs($this->koordinator())
            ->get('/admin/tasks?sos=1')
            ->assertStatus(200)
            ->assertSee('Buat tugas')
            ->assertSee('Evakuasi', false);
    }

    public function test_koordinator_dapat_menawar_ulang_relawan_yang_ditolak(): void
    {
        $relawan = $this->relawan();
        $task = $this->tugasBaru(['quota' => 2, 'title' => 'Tugas Tawar Ulang']);
        $assignment = $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'ditolak',
            'reject_reason' => 'Ditolak oleh relawan.',
        ]);

        $before = $relawan->notifications()->count();

        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('reoffer', $assignment->id)
            ->assertSet('notificationType', 'success');

        $this->assertDatabaseHas('task_assignments', [
            'id' => $assignment->id,
            'status' => 'ditawarkan',
            'reject_reason' => null,
        ]);
        $this->assertSame($before + 1, $relawan->notifications()->count());
    }

    public function test_relawan_tidak_dapat_menawar_ulang_penugasan(): void
    {
        $relawan = $this->relawan();
        $assignment = TaskAssignment::where('volunteer_profile_id', $relawan->volunteerProfile->id)->firstOrFail();
        $assignment->update(['status' => 'ditolak']);

        $this->actingAs($relawan);

        Livewire::test(TaskManager::class)->call('reoffer', $assignment->id);

        $this->assertDatabaseHas('task_assignments', ['id' => $assignment->id, 'status' => 'ditolak']);
    }

    public function test_koordinator_dapat_menyelesaikan_tugas_berjalan(): void
    {
        $relawan = $this->relawan();
        $task = $this->tugasBaru(['quota' => 1, 'status' => 'berjalan', 'title' => 'Tugas Berjalan']);
        $assignment = $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'diterima',
        ]);

        $before = $relawan->notifications()->count();

        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('completeTask', $task->id)
            ->assertSet('notificationType', 'success');

        $this->assertDatabaseHas('volunteer_tasks', ['id' => $task->id, 'status' => 'selesai']);
        $this->assertDatabaseHas('task_assignments', ['id' => $assignment->id, 'status' => 'selesai']);
        $this->assertSame($before + 1, $relawan->notifications()->count());
    }

    public function test_menyelesaikan_tugas_menutup_sos_terkait(): void
    {
        $relawan = $this->relawan();
        $task = $this->tugasBaru([
            'quota' => 1,
            'status' => 'berjalan',
            'sos_request_id' => 2,
            'title' => 'Tugas Dari SOS',
        ]);
        $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'diterima',
        ]);

        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('completeTask', $task->id)
            ->assertSet('notificationType', 'success');

        $this->assertDatabaseHas('sos_requests', ['id' => 2, 'status' => 'selesai']);

        Livewire::test(TaskManager::class)
            ->call('openCreate')
            ->assertDontSee('Nurul Aini')
            ->set('sosRequestId', 2)
            ->assertSet('sosRequestId', null)
            ->assertSet('notificationType', 'error');
    }

    public function test_tugas_tanpa_relawan_diterima_tidak_dapat_diselesaikan(): void
    {
        $task = $this->tugasBaru(['status' => 'berjalan', 'title' => 'Tugas Tanpa Relawan']);

        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('completeTask', $task->id)
            ->assertSet('notificationType', 'error');

        $this->assertDatabaseHas('volunteer_tasks', ['id' => $task->id, 'status' => 'berjalan']);
    }

    public function test_relawan_tidak_dapat_menyelesaikan_tugas(): void
    {
        $relawan = $this->relawan();
        $task = $this->tugasBaru(['quota' => 1, 'status' => 'berjalan']);
        $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'diterima',
        ]);

        $this->actingAs($relawan);

        Livewire::test(TaskManager::class)->call('completeTask', $task->id);

        $this->assertDatabaseHas('volunteer_tasks', ['id' => $task->id, 'status' => 'berjalan']);
    }

    public function test_koordinator_membatalkan_tugas_dengan_alasan(): void
    {
        $relawan = $this->relawan();
        $task = $this->tugasBaru(['title' => 'Evakuasi Lansia RW 07']);

        $ditawarkan = $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'ditawarkan',
        ]);
        $diterima = $task->assignments()->create([
            'volunteer_profile_id' => $this->relawan('relawan.agus@resqhub.id')->volunteerProfile->id,
            'status' => 'diterima',
        ]);

        $before = $relawan->notifications()->count();

        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('requestCancel', $task->id)
            ->assertSet('showCancelModal', true)
            ->assertSee('Evakuasi Lansia RW 07')
            ->set('cancelReason', 'Warga sudah dievakuasi tim SAR')
            ->call('cancelTask', $task->id)
            ->assertHasNoErrors()
            ->assertSet('showCancelModal', false);

        $this->assertDatabaseHas('volunteer_tasks', [
            'id' => $task->id,
            'status' => 'dibatalkan',
            'cancel_reason' => 'Warga sudah dievakuasi tim SAR',
        ]);
        $this->assertDatabaseHas('task_assignments', ['id' => $ditawarkan->id, 'status' => 'ditolak']);
        $this->assertDatabaseHas('task_assignments', ['id' => $diterima->id, 'status' => 'ditolak']);
        $this->assertSame($before + 1, $relawan->notifications()->count());

        $notification = $relawan->notifications()->latest('id')->first();
        $this->assertSame('task_cancelled', $notification->data['type']);
        $this->assertSame('Warga sudah dievakuasi tim SAR', $notification->data['reason']);
        $this->assertStringContainsString('Warga sudah dievakuasi tim SAR', $notification->data['message']);
    }

    public function test_alasan_pembatalan_wajib_dipilih(): void
    {
        $task = $this->tugasBaru(['title' => 'Tugas Tanpa Alasan']);

        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('requestCancel', $task->id)
            ->set('cancelReason', '')
            ->call('cancelTask', $task->id)
            ->assertHasErrors(['cancelReason' => 'required']);

        $this->assertDatabaseHas('volunteer_tasks', ['id' => $task->id, 'status' => 'terbuka']);
    }

    public function test_alasan_lainnya_mewajibkan_teks_tambahan(): void
    {
        $task = $this->tugasBaru(['title' => 'Tugas Alasan Lainnya']);

        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('requestCancel', $task->id)
            ->set('cancelReason', 'lainnya')
            ->set('cancelReasonOther', '')
            ->call('cancelTask', $task->id)
            ->assertHasErrors(['cancelReasonOther']);

        Livewire::test(TaskManager::class)
            ->call('requestCancel', $task->id)
            ->set('cancelReason', 'lainnya')
            ->set('cancelReasonOther', 'Posko dialihkan ke lokasi lain')
            ->call('cancelTask', $task->id)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('volunteer_tasks', [
            'id' => $task->id,
            'status' => 'dibatalkan',
            'cancel_reason' => 'Posko dialihkan ke lokasi lain',
        ]);
    }

    public function test_tugas_berjalan_tidak_dapat_dibatalkan(): void
    {
        $task = $this->tugasBaru(['status' => 'berjalan', 'title' => 'Tugas Berjalan']);

        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('requestCancel', $task->id)
            ->assertSet('showCancelModal', false)
            ->assertSet('notificationType', 'error');

        $this->assertDatabaseHas('volunteer_tasks', ['id' => $task->id, 'status' => 'berjalan']);
    }

    public function test_relawan_tidak_dapat_membatalkan_tugas(): void
    {
        $task = $this->tugasBaru(['title' => 'Tugas Relawan Batal']);

        $this->actingAs($this->relawan());

        Livewire::test(TaskManager::class)
            ->call('requestCancel', $task->id)
            ->assertSet('showCancelModal', false);

        $this->assertDatabaseHas('volunteer_tasks', ['id' => $task->id, 'status' => 'terbuka']);
    }

    public function test_relawan_menerima_penawaran_dan_tugas_menjadi_berjalan(): void
    {
        $relawan = $this->relawan();
        $task = $this->tugasBaru(['quota' => 1, 'title' => 'Tugas Kuota Satu']);
        $assignment = $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'ditawarkan',
        ]);

        $this->actingAs($relawan);

        Livewire::test(TaskManager::class)
            ->call('acceptOffer', $assignment->id)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('task_assignments', ['id' => $assignment->id, 'status' => 'diterima']);
        $this->assertDatabaseHas('volunteer_tasks', ['id' => $task->id, 'status' => 'berjalan']);
    }

    public function test_penawaran_tambahan_ditolak_jika_kuota_sudah_terpenuhi(): void
    {
        $relawanPertama = $this->relawanBaru('Relawan Pertama', -6.99, 107.62, 1);
        $relawanKedua = $this->relawanBaru('Relawan Kedua', -6.98, 107.61, 1);
        $task = $this->tugasBaru(['quota' => 1, 'status' => 'berjalan']);
        $accepted = $task->assignments()->create([
            'volunteer_profile_id' => $relawanPertama->id,
            'status' => 'diterima',
        ]);
        $offered = $task->assignments()->create([
            'volunteer_profile_id' => $relawanKedua->id,
            'status' => 'ditawarkan',
        ]);

        $this->actingAs($relawanKedua->user);

        Livewire::test(TaskManager::class)
            ->call('acceptOffer', $offered->id)
            ->assertSet('notificationType', 'error');

        $this->assertDatabaseHas('task_assignments', ['id' => $accepted->id, 'status' => 'diterima']);
        $this->assertDatabaseHas('task_assignments', ['id' => $offered->id, 'status' => 'ditolak']);
    }

    public function test_detail_tugas_menampilkan_status_penawaran_setiap_relawan(): void
    {
        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('openDetail', 1)
            ->assertSet('detailId', 1)
            ->assertSee('Status penawaran relawan')
            ->assertSee($this->relawan()->name)
            ->assertSee('Diterima');
    }

    public function test_tugas_dibatalkan_tidak_dapat_diterima_walau_penawaran_masih_aktif(): void
    {
        $relawan = $this->relawan();
        $task = $this->tugasBaru(['quota' => 1, 'title' => 'Tugas Batal Uji']);

        $assignment = $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'ditawarkan',
        ]);

        DB::table('volunteer_tasks')->where('id', $task->id)->update([
            'status' => 'dibatalkan',
            'cancel_reason' => 'Kebutuhan sudah tertangani',
        ]);

        $this->actingAs($relawan);

        Livewire::test(TaskManager::class)
            ->call('acceptOffer', $assignment->id);

        $this->assertDatabaseHas('task_assignments', [
            'id' => $assignment->id,
            'status' => 'ditolak',
        ]);
        $this->assertDatabaseHas('volunteer_tasks', [
            'id' => $task->id,
            'status' => 'dibatalkan',
        ]);
        $this->assertDatabaseMissing('task_assignments', [
            'id' => $assignment->id,
            'status' => 'diterima',
        ]);
    }

    public function test_pembatalan_tugas_tanpa_alasan_ditolak_di_level_model(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->tugasBaru(['status' => 'dibatalkan', 'cancel_reason' => null]);
    }

    public function test_tugas_yang_sudah_dibatalkan_tidak_dapat_diaktifkan_kembali(): void
    {
        $task = $this->tugasBaru();

        DB::table('volunteer_tasks')->where('id', $task->id)->update([
            'status' => 'dibatalkan',
            'cancel_reason' => 'Posko sudah ditutup',
        ]);

        $this->expectException(\InvalidArgumentException::class);

        $task->fresh()->update(['status' => 'berjalan']);
    }

    public function test_tugas_berjalan_tidak_dapat_dibatalkan_di_level_model(): void
    {
        $task = $this->tugasBaru(['status' => 'berjalan']);

        $this->expectException(\InvalidArgumentException::class);

        $task->update(['status' => 'dibatalkan', 'cancel_reason' => 'Posko sudah ditutup']);
    }

    public function test_relawan_mengirim_laporan_progres_dan_koordinator_menerima_notifikasi(): void
    {
        Storage::fake('public');

        $relawan = $this->relawan();
        $task = $this->tugasBaru(['status' => 'berjalan', 'quota' => 1, 'title' => 'Tugas Laporan Progres']);
        $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'diterima',
        ]);

        $koordinator = $this->koordinator();
        $before = $koordinator->notifications()->count();

        $this->actingAs($relawan);

        Livewire::test(TaskManager::class)
            ->call('openReportModal', $task->id, 'progres')
            ->assertSet('showReportModal', true)
            ->set('reportNote', 'Delapan lansia sudah dievakuasi ke GOR Baleendah.')
            ->set('reportPhotos', [
                UploadedFile::fake()->image('progres-1.jpg'),
                UploadedFile::fake()->image('progres-2.jpg'),
                UploadedFile::fake()->image('progres-3.jpg'),
            ])
            ->call('saveReport')
            ->assertHasNoErrors()
            ->assertSet('showReportModal', false);

        $report = TaskReport::where('task_assignment_id', $task->assignments()->value('id'))->firstOrFail();

        $this->assertSame('progres', $report->type);
        $this->assertSame('Delapan lansia sudah dievakuasi ke GOR Baleendah.', $report->note);
        $this->assertCount(3, $report->photoPaths());
        $this->assertSame($report->photoPaths()[0], $report->photo_path);

        foreach ($report->photoPaths() as $photoPath) {
            $this->assertTrue(Storage::disk('public')->exists($photoPath));
        }

        $this->assertSame($before + 1, $koordinator->notifications()->count());
        $this->assertStringContainsString('Progres', $koordinator->notifications()->first()->data['message']);
    }

    public function test_laporan_menolak_lebih_dari_tiga_foto(): void
    {
        Storage::fake('public');

        $relawan = $this->relawan();
        $task = $this->tugasBaru(['status' => 'berjalan', 'quota' => 1, 'title' => 'Tugas Batas Foto']);
        $assignment = $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'diterima',
        ]);

        $this->actingAs($relawan);

        Livewire::test(TaskManager::class)
            ->call('openReportModal', $task->id, 'progres')
            ->set('reportNote', 'Empat foto harus ditolak.')
            ->set('reportPhotos', [
                UploadedFile::fake()->image('foto-1.jpg'),
                UploadedFile::fake()->image('foto-2.jpg'),
                UploadedFile::fake()->image('foto-3.jpg'),
                UploadedFile::fake()->image('foto-4.jpg'),
            ])
            ->call('saveReport')
            ->assertHasErrors(['reportPhotos']);

        $this->assertSame(0, TaskReport::where('task_assignment_id', $assignment->id)->count());
    }

    public function test_service_menolak_laporan_baru_setelah_tugas_dibatalkan(): void
    {
        $relawan = $this->relawan();
        $task = $this->tugasBaru(['title' => 'Tugas Batal Saat Laporan']);
        $assignment = $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'diterima',
        ]);

        app(TaskCancellationService::class)->cancel($task, 'Kebutuhan sudah tertangani');

        try {
            app(TaskReportService::class)->create($assignment, [
                'type' => 'progres',
                'note' => 'Laporan terlambat',
                'lat' => $task->lat,
                'lng' => $task->lng,
            ]);
            $this->fail('Service seharusnya menolak laporan pada tugas yang dibatalkan.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('report', $exception->errors());
        }

        $this->assertDatabaseHas('task_assignments', ['id' => $assignment->id, 'status' => 'ditolak']);
        $this->assertDatabaseMissing('task_reports', ['task_assignment_id' => $assignment->id]);
    }

    public function test_laporan_belum_dikonfirmasi_tetap_dapat_diubah_dan_dihapus_setelah_tugas_dibatalkan(): void
    {
        $relawan = $this->relawan();
        $task = $this->tugasBaru(['title' => 'Tugas Batal Saat Ubah Laporan']);
        $assignment = $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'diterima',
        ]);
        $report = TaskReport::create([
            'task_assignment_id' => $assignment->id,
            'type' => 'progres',
            'lat' => $task->lat,
            'lng' => $task->lng,
            'note' => 'Catatan sebelum batal',
        ]);

        app(TaskCancellationService::class)->cancel($task, 'Kebutuhan sudah tertangani');

        app(TaskReportService::class)->update($report, [
            'type' => 'selesai',
            'note' => 'Laporan diperbarui setelah pembatalan.',
            'lat' => $task->lat,
            'lng' => $task->lng,
        ]);

        $this->assertDatabaseHas('task_assignments', ['id' => $assignment->id, 'status' => 'ditolak']);
        $this->assertDatabaseHas('task_reports', [
            'id' => $report->id,
            'type' => 'selesai',
            'note' => 'Laporan diperbarui setelah pembatalan.',
        ]);

        app(TaskReportService::class)->delete($report->refresh());

        $this->assertDatabaseHas('task_assignments', ['id' => $assignment->id, 'status' => 'ditolak']);
        $this->assertDatabaseMissing('task_reports', ['id' => $report->id]);
    }

    public function test_relawan_dapat_mengubah_dan_menghapus_laporan_belum_dikonfirmasi(): void
    {
        Storage::fake('public');

        $relawan = $this->relawan();
        $task = $this->tugasBaru(['status' => 'berjalan', 'quota' => 1, 'title' => 'Tugas Ubah Hapus Laporan']);
        $assignment = $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'diterima',
        ]);

        Storage::disk('public')->put('tasks/foto-lama-1.jpg', 'x');
        Storage::disk('public')->put('tasks/foto-lama-2.jpg', 'x');

        $report = TaskReport::create([
            'task_assignment_id' => $assignment->id,
            'type' => 'progres',
            'lat' => $task->lat,
            'lng' => $task->lng,
            'note' => 'Catatan lama',
            'photo_path' => 'tasks/foto-lama-1.jpg',
            'photo_paths' => ['tasks/foto-lama-1.jpg', 'tasks/foto-lama-2.jpg'],
        ]);

        $this->actingAs($relawan);

        Livewire::test(TaskManager::class)
            ->call('editReport', $report->id)
            ->assertSet('reportExistingPhotos', ['tasks/foto-lama-1.jpg', 'tasks/foto-lama-2.jpg'])
            ->set('reportNote', 'Catatan sudah diperbarui')
            ->call('removeExistingReportPhoto', 'tasks/foto-lama-1.jpg')
            ->set('reportPhotos', [UploadedFile::fake()->image('foto-baru.jpg')])
            ->call('updateReport')
            ->assertHasNoErrors()
            ->assertSet('showReportModal', false);

        $report->refresh();

        $this->assertSame('Catatan sudah diperbarui', $report->note);
        $this->assertCount(2, $report->photoPaths());
        $this->assertNotContains('tasks/foto-lama-1.jpg', $report->photoPaths());
        $this->assertFalse(Storage::disk('public')->exists('tasks/foto-lama-1.jpg'));
        $this->assertTrue(Storage::disk('public')->exists('tasks/foto-lama-2.jpg'));

        foreach ($report->photoPaths() as $photoPath) {
            $this->assertTrue(Storage::disk('public')->exists($photoPath));
        }

        Livewire::test(TaskManager::class)
            ->call('requestDeleteReport', $report->id)
            ->assertSet('showDeleteReportModal', true)
            ->assertSee('Hapus laporan')
            ->call('confirmDeleteReport')
            ->assertSet('showDeleteReportModal', false);

        $this->assertDatabaseMissing('task_reports', ['id' => $report->id]);

        foreach ($report->photoPaths() as $photoPath) {
            $this->assertFalse(Storage::disk('public')->exists($photoPath));
        }
    }

    public function test_laporan_terkonfirmasi_tidak_dapat_diubah_atau_dihapus(): void
    {
        $relawan = $this->relawan();
        $task = $this->tugasBaru(['status' => 'berjalan', 'quota' => 1, 'title' => 'Tugas Laporan Terkunci']);
        $assignment = $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'selesai',
        ]);

        $report = TaskReport::create([
            'task_assignment_id' => $assignment->id,
            'type' => 'selesai',
            'lat' => $task->lat,
            'lng' => $task->lng,
            'note' => 'Sudah dikonfirmasi.',
            'confirmed_at' => now(),
        ]);

        $this->actingAs($relawan);

        Livewire::test(TaskManager::class)
            ->call('editReport', $report->id)
            ->assertSet('showReportModal', false)
            ->assertSet('notificationType', 'error');

        Livewire::test(TaskManager::class)
            ->call('requestDeleteReport', $report->id)
            ->assertSet('showDeleteReportModal', false)
            ->assertSet('notificationType', 'error');

        $this->assertDatabaseHas('task_reports', ['id' => $report->id]);
    }

    public function test_tugas_dan_sos_selesai_otomatis_setelah_semua_laporan_selesai_dikonfirmasi(): void
    {
        $relawan = $this->relawan();
        $otherProfile = VolunteerProfile::where('id', '!=', $relawan->volunteerProfile->id)
            ->whereHas('user', fn ($query) => $query->where('role', 'relawan'))
            ->firstOrFail();

        $task = $this->tugasBaru([
            'status' => 'berjalan',
            'quota' => 2,
            'sos_request_id' => 2,
            'title' => 'Tugas Auto Selesai',
        ]);

        $firstAssignment = $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'selesai',
        ]);
        $secondAssignment = $task->assignments()->create([
            'volunteer_profile_id' => $otherProfile->id,
            'status' => 'selesai',
        ]);

        $firstReport = TaskReport::create([
            'task_assignment_id' => $firstAssignment->id,
            'type' => 'selesai',
            'lat' => $task->lat,
            'lng' => $task->lng,
            'note' => 'Relawan pertama selesai.',
        ]);
        $secondReport = TaskReport::create([
            'task_assignment_id' => $secondAssignment->id,
            'type' => 'selesai',
            'lat' => $task->lat,
            'lng' => $task->lng,
            'note' => 'Relawan kedua selesai.',
        ]);

        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('confirmReport', $firstReport->id);

        $this->assertDatabaseHas('volunteer_tasks', ['id' => $task->id, 'status' => 'berjalan']);
        $this->assertDatabaseHas('sos_requests', ['id' => 2, 'status' => 'baru']);

        Livewire::test(TaskManager::class)
            ->call('confirmReport', $secondReport->id);

        $this->assertDatabaseHas('volunteer_tasks', ['id' => $task->id, 'status' => 'selesai']);
        $this->assertDatabaseHas('sos_requests', ['id' => 2, 'status' => 'selesai']);
        $this->assertDatabaseHas('task_assignments', ['id' => $firstAssignment->id, 'status' => 'selesai']);
        $this->assertDatabaseHas('task_assignments', ['id' => $secondAssignment->id, 'status' => 'selesai']);
    }

    public function test_checkin_lebih_dari_satu_kilometer_menampilkan_peringatan(): void
    {
        $relawan = $this->relawan();
        $task = $this->tugasBaru(['status' => 'berjalan', 'quota' => 1, 'title' => 'Tugas Check-in Jauh']);
        $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'diterima',
        ]);

        $this->actingAs($relawan);

        Livewire::test(TaskManager::class)
            ->call('openReportModal', $task->id, 'checkin')
            ->set('reportLat', '-6.9000000')
            ->set('reportLng', '107.6000000')
            ->call('saveReport')
            ->assertHasNoErrors()
            ->assertSet('notificationType', 'warning');

        $this->assertDatabaseHas('task_reports', [
            'type' => 'checkin',
            'lat' => -6.9,
        ]);

        Livewire::test(TaskManager::class)
            ->call('openDetail', $task->id)
            ->assertSee('>1 km');
    }

    public function test_modal_tambah_laporan_tampil_seperti_desain_peta_dan_kirim(): void
    {
        $relawan = $this->relawan();
        $task = $this->tugasBaru(['status' => 'berjalan', 'quota' => 1, 'title' => 'Tugas Modal Laporan']);
        $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'diterima',
        ]);

        $this->actingAs($relawan);

        Livewire::test(TaskManager::class)
            ->call('openReportModal', $task->id)
            ->assertSet('showReportModal', true)
            ->assertSet('reportType', 'checkin')
            ->assertSee('Tambah Laporan')
            ->assertSee('Jenis laporan')
            ->assertSee('Foto')
            ->assertSee('Kirim Laporan')
            ->assertSee('Laporan dapat diubah atau dihapus selama belum dikonfirmasi koordinator.')
            ->assertDontSee('Latitude')
            ->assertDontSee('Gunakan lokasi GPS saat ini');
    }

    public function test_penolakan_penawaran_wajib_disertai_alasan(): void
    {
        $relawan = $this->relawan();
        $task = $this->tugasBaru(['title' => 'Tugas Tolak Beralasan']);
        $assignment = $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'ditawarkan',
        ]);

        $this->actingAs($relawan);

        Livewire::test(TaskManager::class)
            ->call('declineOffer', $assignment->id)
            ->assertSet('showDeclineModal', true)
            ->call('submitDecline')
            ->assertHasErrors(['declineReasonOption']);

        $this->assertDatabaseHas('task_assignments', ['id' => $assignment->id, 'status' => 'ditawarkan']);

        Livewire::test(TaskManager::class)
            ->call('declineOffer', $assignment->id)
            ->set('declineReasonOption', 'lainnya')
            ->set('declineReasonOther', 'Sedang mengurus keluarga')
            ->call('submitDecline')
            ->assertHasNoErrors()
            ->assertSet('showDeclineModal', false);

        $this->assertDatabaseHas('task_assignments', [
            'id' => $assignment->id,
            'status' => 'ditolak',
            'reject_reason' => 'Sedang mengurus keluarga',
        ]);
    }

    public function test_laporan_selesai_menandai_penugasan_selesai(): void
    {
        $relawan = $this->relawan();
        $task = $this->tugasBaru(['status' => 'berjalan', 'quota' => 1, 'title' => 'Tugas Selesai Relawan']);
        $assignment = $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'diterima',
        ]);

        $this->actingAs($relawan);

        Livewire::test(TaskManager::class)
            ->call('openReportModal', $task->id, 'selesai')
            ->set('reportNote', 'Seluruh warga sudah terekam dan kebutuhan tercatat.')
            ->call('saveReport')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('task_reports', [
            'task_assignment_id' => $assignment->id,
            'type' => 'selesai',
        ]);
        $this->assertDatabaseHas('task_assignments', ['id' => $assignment->id, 'status' => 'selesai']);
    }

    public function test_relawan_hanya_melihat_laporannya_sendiri_sedangkan_koordinator_melihat_linimasa(): void
    {
        $relawan = $this->relawan();
        $task = $this->tugasBaru(['status' => 'berjalan', 'quota' => 2, 'title' => 'Tugas Linimasa Laporan']);
        $ownAssignment = $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'diterima',
        ]);

        $otherProfile = VolunteerProfile::where('id', '!=', $relawan->volunteerProfile->id)
            ->whereHas('user', fn ($query) => $query->where('role', 'relawan'))
            ->firstOrFail();

        $otherAssignment = $task->assignments()->create([
            'volunteer_profile_id' => $otherProfile->id,
            'status' => 'diterima',
        ]);

        TaskReport::create([
            'task_assignment_id' => $ownAssignment->id,
            'type' => 'progres',
            'lat' => $task->lat,
            'lng' => $task->lng,
            'note' => 'Catatan laporan milik Rian sendiri',
        ]);

        TaskReport::create([
            'task_assignment_id' => $otherAssignment->id,
            'type' => 'progres',
            'lat' => $task->lat,
            'lng' => $task->lng,
            'note' => 'Catatan laporan relawan lain',
        ]);

        $this->actingAs($relawan);

        Livewire::test(TaskManager::class)
            ->call('openDetail', $task->id)
            ->assertSee('Catatan laporan milik Rian sendiri')
            ->assertDontSee('Catatan laporan relawan lain');

        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('openDetail', $task->id)
            ->assertSee('Catatan laporan milik Rian sendiri')
            ->assertSee('Catatan laporan relawan lain');
    }

    public function test_koordinator_dapat_mengonfirmasi_laporan_relawan(): void
    {
        $relawan = $this->relawan();
        $task = $this->tugasBaru(['status' => 'berjalan', 'quota' => 1, 'title' => 'Tugas Konfirmasi Laporan']);
        $assignment = $task->assignments()->create([
            'volunteer_profile_id' => $relawan->volunteerProfile->id,
            'status' => 'diterima',
        ]);

        $report = TaskReport::create([
            'task_assignment_id' => $assignment->id,
            'type' => 'progres',
            'lat' => $task->lat,
            'lng' => $task->lng,
            'note' => 'Menunggu konfirmasi koordinator.',
        ]);

        $this->actingAs($this->koordinator());

        Livewire::test(TaskManager::class)
            ->call('openDetail', $task->id)
            ->assertSee('Belum dikonfirmasi')
            ->call('confirmReport', $report->id)
            ->assertSee('Dikonfirmasi');

        $this->assertNotNull($report->fresh()->confirmed_at);
    }
}
