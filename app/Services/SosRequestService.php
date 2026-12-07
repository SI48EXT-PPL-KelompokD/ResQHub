<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\SosRequest;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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
     * AC 1: Warga menambah SOS; tersimpan berstatus Baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $requester, array $data): SosRequest
    {
        $this->authorize($requester, 'create', SosRequest::class, 'Hanya warga yang dapat mengirim permintaan bantuan darurat.');

        return DB::transaction(function () use ($requester, $data) {
            $sos = SosRequest::create([
                ...$this->only($data, self::CREATE_FIELDS),
                'requester_id' => $requester->id,
                'status' => SosRequest::STATUS_NEW,
            ]);

            ActivityLog::record($requester->id, $sos, 'sos_dibuat', [
                'status' => $sos->status,
                'help_type' => $sos->help_type,
            ]);

            return $sos;
        });
    }

    /**
     * AC 2: Daftar SOS milik warga (termasuk yang dibatalkan), terbaru di atas.
     *
     * @param  array{status?: string|null}  $filters
     */
    public function listForRequester(User $requester, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return SosRequest::query()
            ->ownedBy($requester->id)
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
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
        $this->authorize($requester, 'update', $sos, 'SOS hanya dapat diubah oleh pemohon selama berstatus Baru.');

        return DB::transaction(function () use ($requester, $sos, $data) {
            $sos->fill($this->only($data, self::UPDATE_FIELDS));
            $changes = array_keys($sos->getDirty());

            if ($changes === []) {
                return $sos;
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
        $this->authorize($requester, 'cancel', $sos, 'SOS hanya dapat dibatalkan oleh pemohon selama berstatus Baru.');

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'cancel_reason' => 'Alasan pembatalan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($requester, $sos, $reason) {
            $sos->update([
                'status' => SosRequest::STATUS_CANCELLED,
                'cancel_reason' => $reason,
            ]);

            ActivityLog::record($requester->id, $sos, 'sos_dibatalkan', ['cancel_reason' => $reason]);

            return $sos;
        });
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
