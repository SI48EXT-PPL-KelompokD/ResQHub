<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\DisasterEvent;
use App\Models\Shelter;
use App\Models\SosRequest;
use App\Models\User;
use App\Notifications\SosRequestCreatedNotification;
use App\Notifications\SosStatusUpdatedNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class SosRequestService
{
    /**
     * Kolom yang boleh diisi warga saat menambah SOS.
     */
    private const CREATE_FIELDS = [
        'help_type',
        'people_count',
        'has_vulnerable',
        'lat',
        'lng',
        'phone_number',
        'note',
    ];

    /**
     * AC 3: warga hanya dapat mengubah jumlah orang, keterangan, dan lokasi.
     */
    private const UPDATE_FIELDS = [
        'people_count',
        'note',
        'lat',
        'lng',
    ];

    /**
     * AC 1: Warga menambah SOS; tersimpan berstatus Baru, terkait otomatis ke kejadian aktif
     * terdekat, dan koordinator kejadian tersebut menerima notifikasi.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $requester, array $data): SosRequest
    {
        $this->authorize($requester, 'create', SosRequest::class, 'Hanya warga yang dapat mengirim permintaan bantuan darurat.');

        return DB::transaction(function () use ($requester, $data) {
            $fields = $this->only($data, self::CREATE_FIELDS);

            $sos = SosRequest::create([
                ...$fields,
                'requester_id' => $requester->id,
                'disaster_event_id' => $this->nearestActiveEventId($fields['lat'] ?? null, $fields['lng'] ?? null),
                'status' => SosRequest::STATUS_NEW,
            ]);

            ActivityLog::record($requester->id, $sos, 'sos_dibuat', [
                'status' => $sos->status,
                'help_type' => $sos->help_type,
                'disaster_event_id' => $sos->disaster_event_id,
            ]);

            $recipients = $this->coordinatorsFor($sos);
            if ($sos->disaster_event_id === null || $recipients->isEmpty()) {
                $recipients = $recipients->concat(User::query()->where('role', 'admin')->where('is_active', true)->get());
            }
            Notification::send($recipients, new SosRequestCreatedNotification($sos->load('disasterEvent')));

            return $sos;
        });
    }

    /**
     * AC 2: Daftar SOS milik warga (termasuk yang dibatalkan), terbaru di atas.
     *
     * @param  array{status?: string|null, help_type?: string|null}  $filters
     */
    public function listForRequester(User $requester, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return SosRequest::query()
            ->ownedBy($requester->id)
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['help_type'] ?? null, fn ($q, $type) => $q->where('help_type', $type))
            ->with('disasterEvent')
            ->latest()
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * AC 2: Detail SOS untuk pemohon, koordinator kejadiannya, atau admin.
     */
    public function show(User $user, SosRequest $sos): SosRequest
    {
        $this->authorize($user, 'view', $sos, 'Anda tidak memiliki akses ke permintaan bantuan ini.');

        return $sos->load(['requester', 'disasterEvent']);
    }

    /**
     * AC 3: Warga mengubah jumlah orang, keterangan, dan lokasi selama status Baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(User $requester, SosRequest $sos, array $data): SosRequest
    {
        return DB::transaction(function () use ($requester, $sos, $data) {
            $sos = SosRequest::query()->lockForUpdate()->findOrFail($sos->id);
            $this->authorize($requester, 'update', $sos, 'SOS hanya dapat diubah oleh pemohon selama berstatus Baru.');
            $sos->fill($this->only($data, self::UPDATE_FIELDS));
            $changes = array_keys($sos->getDirty());

            if ($changes === []) {
                return $sos;
            }

            // Lokasi berubah: kaitkan ulang ke kejadian aktif terdekat dari titik baru.
            if ($sos->isDirty(['lat', 'lng'])) {
                $sos->disaster_event_id = $this->nearestActiveEventId($sos->lat, $sos->lng);
            }

            $sos->save();

            ActivityLog::record($requester->id, $sos, 'sos_diubah', ['fields' => $changes]);

            return $sos;
        });
    }

    /**
     * AC 4: Warga membatalkan SOS berstatus Baru dengan alasan wajib.
     * Data tidak dihapus agar tetap tersimpan untuk audit.
     */
    public function cancel(User $requester, SosRequest $sos, string $reason): SosRequest
    {
        $reason = trim($reason);

        return DB::transaction(function () use ($requester, $sos, $reason) {
            $sos = SosRequest::query()->lockForUpdate()->findOrFail($sos->id);
            $this->authorize($requester, 'cancel', $sos, 'SOS hanya dapat dibatalkan oleh pemohon selama berstatus Baru.');
            if ($reason === '') {
                throw ValidationException::withMessages(['cancel_reason' => 'Alasan pembatalan wajib diisi.']);
            }
            $sos->update([
                'status' => SosRequest::STATUS_CANCELLED,
                'cancel_reason' => $reason,
            ]);

            ActivityLog::record($requester->id, $sos, 'sos_dibatalkan', ['cancel_reason' => $reason]);

            return $sos;
        });
    }

    /**
     * AC 2: Daftar SOS untuk koordinator pada kejadiannya, diurutkan berdasarkan urgensi dan waktu.
     * Admin melihat seluruh SOS. SOS yang dibatalkan tidak ditampilkan (AC 4).
     *
     * @param  array{status?: string|null, help_type?: string|null}  $filters
     */
    public function listForCoordinator(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        if (! $user->isKoordinator() && ! $user->isAdmin()) {
            abort(403, 'Hanya koordinator dan admin yang dapat melihat daftar SOS.');
        }

        return SosRequest::query()
            ->notCancelled()
            ->when($user->isKoordinator(), fn ($q) => $q->forCoordinator($user))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['help_type'] ?? null, fn ($q, $type) => $q->where('help_type', $type))
            ->with(['requester', 'disasterEvent'])
            ->orderByUrgency()
            ->paginate($perPage);
    }

    /**
     * AC 3: Koordinator mengubah status menjadi Ditangani atau Selesai.
     * Baru → Ditangani/Selesai, Ditangani → Selesai; pemohon menerima notifikasi.
     */
    public function updateStatus(User $coordinator, SosRequest $sos, string $status): SosRequest
    {
        return DB::transaction(function () use ($coordinator, $sos, $status) {
            $sos = SosRequest::query()->lockForUpdate()->findOrFail($sos->id);
            $this->authorize($coordinator, 'updateStatus', $sos, 'Anda tidak dapat mengubah status SOS ini.');
            if (! in_array($status, $sos->nextStatusesForCoordinator(), true)) {
                throw ValidationException::withMessages([
                    'status' => 'Status SOS '.$sos->status_label.' tidak dapat diubah menjadi '
                        .(SosRequest::statusLabels()[$status] ?? $status).'.',
                ]);
            }
            $from = $sos->status;

            $sos->update(['status' => $status]);

            ActivityLog::record($coordinator->id, $sos, 'sos_status_diubah', [
                'from' => $from,
                'to' => $status,
            ]);

            $sos->requester?->notify(new SosStatusUpdatedNotification($sos));

            return $sos;
        });
    }

    /**
     * Kejadian aktif terdekat dari titik SOS (tanpa batas radius, sesuai AC 1).
     * Jarak dihitung di PHP (Haversine) agar sama hasilnya di SQLite dan MySQL.
     */
    public function nearestActiveEventId(mixed $lat, mixed $lng): ?int
    {
        if (! is_numeric($lat) || ! is_numeric($lng)) {
            return null;
        }

        $nearest = DisasterEvent::query()
            ->active()
            ->get(['id', 'lat', 'lng'])
            ->sortBy(fn (DisasterEvent $event) => [$this->distanceKm((float) $lat, (float) $lng, $event->lat, $event->lng), $event->id])
            ->first();

        return $nearest?->id;
    }

    /**
     * Koordinator yang mengelola posko pada kejadian SOS. Bila SOS belum terkait kejadian
     * atau kejadiannya belum memiliki posko, semua koordinator diberi tahu agar tidak terlewat.
     *
     * @return Collection<int, User>
     */
    public function coordinatorsFor(SosRequest $sos): Collection
    {
        if ($sos->disaster_event_id !== null) {
            $coordinatorIds = Shelter::query()
                ->where('disaster_event_id', $sos->disaster_event_id)
                ->pluck('coordinator_id')
                ->unique();

            if ($coordinatorIds->isNotEmpty()) {
                return User::query()->whereKey($coordinatorIds)->where('role', 'koordinator')->where('is_active', true)->get()->toBase();
            }
        }

        return User::query()->where('role', 'koordinator')->where('is_active', true)->get()->toBase();
    }

    /**
     * Riwayat SOS dari activity_logs, terlama di atas.
     */
    public function history(SosRequest $sos): Collection
    {
        return ActivityLog::query()
            ->with('user')
            ->where('subject_type', $sos->getMorphClass())
            ->where('subject_id', $sos->id)
            ->orderBy('id')
            ->get();
    }

    private function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    private function authorize(User $user, string $ability, mixed $target, string $message): void
    {
        if ($user->cannot($ability, $target)) {
            abort(403, $message);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    private function only(array $data, array $fields): array
    {
        return array_intersect_key($data, array_flip($fields));
    }
}
