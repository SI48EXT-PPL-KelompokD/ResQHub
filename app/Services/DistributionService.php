<?php

namespace App\Services;

use App\Enums\GoodsDonationStatus;
use App\Models\AidPackage;
use App\Models\Distribution;
use App\Models\DonationReceipt;
use App\Models\Item;
use App\Models\Refugee;
use App\Models\Shelter;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class DistributionService
{
    /**
     * Dapatkan daftar posko yang dapat diakses oleh pengguna.
     */
    public function getSheltersForUser(User $user): Collection
    {
        if ($user->isAdmin()) {
            return Shelter::orderBy('name')->get();
        }

        return Shelter::where('coordinator_id', $user->id)->orderBy('name')->get();
    }

    /**
     * Ambil daftar riwayat penyaluran terfilter beserta paginasi untuk halaman indeks.
     */
    public function getFilteredDistributions(User $user, array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $query = $this->baseShelterScopedQuery($user, $filters['shelter'] ?? '', true)
            ->with(['shelter', 'item', 'aidPackage.packageItems.item', 'refugee', 'distributor']);

        $this->applyDistributionFilters($query, $filters);

        return $query->latest('distributed_at')->latest('id')->paginate($perPage);
    }

    /**
     * Hitung ringkasan KPI penyaluran bantuan per posko.
     *
     * @return array{total: int, today: int, families: int, cancelled: int}
     */
    public function getSummaryStats(User $user, string $shelterFilter = ''): array
    {
        $activeQuery = $this->baseShelterScopedQuery($user, $shelterFilter)->whereNull('cancel_reason');

        $cancelledCount = $this->baseShelterScopedQuery($user, $shelterFilter, true)
            ->where(fn (Builder $q) => $q->whereNotNull('deleted_at')->orWhereNotNull('cancel_reason'))
            ->count();

        return [
            'total' => (clone $activeQuery)->count(),
            'today' => (clone $activeQuery)->whereDate('distributed_at', today())->count(),
            'families' => (clone $activeQuery)->whereNotNull('refugee_id')->distinct('refugee_id')->count('refugee_id'),
            'cancelled' => $cancelledCount,
        ];
    }

    /**
     * Siapkan data opsi barang stok, pengungsi, dan paket bantuan untuk form modal.
     *
     * @return array<string, mixed>
     */
    public function getModalOptions(?int $shelterId, ?int $packageId, ?Distribution $editDistribution = null): array
    {
        $availableStocks = $shelterId
            ? Stock::with('item')->where('shelter_id', $shelterId)->where('quantity', '>', 0)->orderByDesc('quantity')->get()
            : collect();

        $availableRefugees = $shelterId
            ? Refugee::where('shelter_id', $shelterId)->whereIn('status', ['di_posko', 'pindah'])->orderBy('head_name')->get()
            : collect();

        $editRefugees = $editDistribution
            ? Refugee::where('shelter_id', (int) $editDistribution->shelter_id)->whereIn('status', ['di_posko', 'pindah'])->orderBy('head_name')->get()
            : collect();

        $availablePackages = AidPackage::with('packageItems.item')->where('is_active', true)->orderBy('name')->get();

        return [
            'availableStocks' => $availableStocks,
            'stockByItemId' => $availableStocks->pluck('quantity', 'item_id')->toArray(),
            'availableRefugees' => $availableRefugees,
            'editRefugees' => $editRefugees,
            'availablePackages' => $availablePackages,
            'selectedPackagePreview' => $packageId ? $availablePackages->firstWhere('id', $packageId) : null,
            'items' => Item::orderBy('name')->get(),
        ];
    }

    /**
     * Uraikan kebutuhan item dan jumlah per item dari penyaluran satuan atau paket bantuan (PBI-12).
     *
     * @return list<array{item_id: int, item: Item, quantity: int, per_unit: int}>
     */
    public function resolveItemQuantities(?int $itemId, ?int $aidPackageId, int $quantity): array
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('Jumlah penyaluran minimal 1.');
        }

        if ($itemId && $aidPackageId) {
            throw new InvalidArgumentException('Pilih salah satu: barang satuan atau paket bantuan.');
        }

        if (! $itemId && ! $aidPackageId) {
            throw new InvalidArgumentException('Barang satuan atau paket bantuan wajib dipilih.');
        }

        if ($itemId) {
            $item = Item::findOrFail($itemId);

            return [['item_id' => $item->id, 'item' => $item, 'quantity' => $quantity, 'per_unit' => 1]];
        }

        return $this->resolvePackageItemQuantities($aidPackageId, $quantity);
    }

    /**
     * Cek apakah keluarga pengungsi sudah menerima barang yang sama pada hari yang sama.
     *
     * @return list<array{item_id: int, item_name: string, unit: string, total_today: int, count: int}>
     */
    public function findSameDayDuplicates(
        int $shelterId,
        int $refugeeId,
        ?int $itemId,
        ?int $aidPackageId,
        ?Carbon $date = null,
        ?int $excludeDistributionId = null
    ): array {
        $targetItems = $this->tryResolveTargetItems($itemId, $aidPackageId);
        if (empty($targetItems)) {
            return [];
        }

        $targetItemIds = array_column($targetItems, 'item_id');
        $existing = $this->querySameDayRefugeeDistributions($shelterId, $refugeeId, $date ?? now(), $excludeDistributionId);
        $receivedByItem = $this->aggregateReceivedQuantitiesByItem($existing, $targetItemIds);

        return $this->formatDuplicateWarnings($targetItems, $receivedByItem);
    }

    /**
     * Hitung daftar ID penyaluran aktif yang terindikasi ganda pada hari yang sama.
     *
     * @param  iterable<Distribution>  $distributions
     * @return array<int, list<string>>
     */
    public function detectDuplicateFlagsForList(iterable $distributions): array
    {
        $flags = [];

        foreach ($distributions as $dist) {
            if ($dist->isCancelled() || ! $dist->refugee_id || ! $dist->distributed_at) {
                continue;
            }

            $duplicates = $this->findSameDayDuplicates(
                (int) $dist->shelter_id,
                (int) $dist->refugee_id,
                $dist->item_id ? (int) $dist->item_id : null,
                $dist->aid_package_id ? (int) $dist->aid_package_id : null,
                $dist->distributed_at,
                (int) $dist->id
            );

            if (! empty($duplicates)) {
                $flags[$dist->id] = array_map(
                    fn (array $d) => "{$d['item_name']} ({$d['total_today']} {$d['unit']} lainnya di hari yang sama)",
                    $duplicates
                );
            }
        }

        return $flags;
    }

    /**
     * Simpan catatan penyaluran baru beserta unggahan foto opsional dari UI.
     */
    public function storeWithUpload(array $data, mixed $photo, User $actor): Distribution
    {
        $photoPath = $photo instanceof UploadedFile ? $photo->store('distributions', 'public') : null;

        try {
            return $this->recordDistribution($data + ['photo_path' => $photoPath], $actor);
        } catch (\Throwable $e) {
            $this->deleteStoredPhoto($photoPath);
            throw $e;
        }
    }

    /**
     * Koreksi catatan penyaluran beserta penggantian foto opsional dari UI.
     */
    public function updateWithUpload(Distribution $distribution, array $data, mixed $newPhoto, User $actor): Distribution
    {
        $newPhotoPath = $newPhoto instanceof UploadedFile ? $newPhoto->store('distributions', 'public') : null;
        $oldPhoto = $distribution->photo_path;

        if ($newPhotoPath) {
            $data['photo_path'] = $newPhotoPath;
        }

        try {
            $updated = $this->updateDistribution($distribution, $data, $actor);
            if ($newPhotoPath) {
                $this->deleteStoredPhoto($oldPhoto);
            }

            return $updated;
        } catch (\Throwable $e) {
            $this->deleteStoredPhoto($newPhotoPath);
            throw $e;
        }
    }

    /**
     * AC 1 (Tambah): Catat penyaluran bantuan barang satuan atau paket bantuan.
     */
    public function recordDistribution(array $data, User $actor): Distribution
    {
        $shelter = $this->assertCanManageShelter($actor, (int) ($data['shelter_id'] ?? 0), 'mencatat');
        $itemId = ! empty($data['item_id']) ? (int) $data['item_id'] : null;
        $aidPackageId = ! empty($data['aid_package_id']) ? (int) $data['aid_package_id'] : null;
        $quantity = (int) ($data['quantity'] ?? 0);

        $recipient = $this->resolveAndValidateRecipient($shelter->id, $data);
        $resolvedItems = $this->resolveItemQuantities($itemId, $aidPackageId, $quantity);
        $distributedAt = ! empty($data['distributed_at']) ? Carbon::parse($data['distributed_at']) : now();

        return DB::transaction(function () use ($shelter, $itemId, $aidPackageId, $quantity, $recipient, $data, $distributedAt, $resolvedItems, $actor) {
            $lockedStocks = $this->lockAndValidateStocks($shelter->id, $resolvedItems);

            $distribution = Distribution::create([
                'shelter_id' => $shelter->id,
                'item_id' => $itemId,
                'aid_package_id' => $aidPackageId,
                'refugee_id' => $recipient['refugee']?->id,
                'recipient_note' => $recipient['note'] !== '' ? $recipient['note'] : null,
                'quantity' => $quantity,
                'photo_path' => $data['photo_path'] ?? null,
                'distributed_by' => $actor->id,
                'distributed_at' => $distributedAt,
                'cancel_reason' => null,
            ]);

            $this->deductStocksForDistribution($distribution, $lockedStocks, $resolvedItems, $recipient['label'], $actor);

            return $distribution;
        });
    }

    /**
     * AC 3 (Ubah): Koreksi jumlah atau penerima penyaluran pada hari yang sama.
     */
    public function updateDistribution(Distribution $distribution, array $data, User $actor): Distribution
    {
        $this->assertCanModifyOrCancel($distribution, $actor, 'mengubah');

        $newQuantity = (int) ($data['quantity'] ?? $distribution->quantity);
        $recipientInput = [
            'refugee_id' => array_key_exists('refugee_id', $data) ? $data['refugee_id'] : $distribution->refugee_id,
            'recipient_note' => array_key_exists('recipient_note', $data) ? $data['recipient_note'] : $distribution->recipient_note,
        ];
        $recipient = $this->resolveAndValidateRecipient((int) $distribution->shelter_id, $recipientInput);

        $oldByItem = $this->mapDistributionItemsByItemId($distribution, (int) $distribution->quantity);
        $newItems = $this->resolveDistributionItems($distribution, $newQuantity);
        $editReason = trim((string) ($data['edit_reason'] ?? ''));

        return DB::transaction(function () use ($distribution, $newQuantity, $recipient, $data, $newItems, $oldByItem, $editReason, $actor) {
            $lockedStocks = $this->lockAndValidateStocks((int) $distribution->shelter_id, $newItems, $oldByItem);
            $oldQuantity = (int) $distribution->quantity;

            $payload = [
                'quantity' => $newQuantity,
                'refugee_id' => $recipient['refugee']?->id,
                'recipient_note' => $recipient['note'] !== '' ? $recipient['note'] : null,
            ];
            if (! empty($data['photo_path'])) {
                $payload['photo_path'] = $data['photo_path'];
            }

            $distribution->update($payload);
            $this->applyStockAdjustmentsForUpdate($distribution, $lockedStocks, $newItems, $oldByItem, $oldQuantity, $newQuantity, $editReason, $actor);

            return $distribution->fresh();
        });
    }

    /**
     * AC 4 (Hapus/Batalkan): Pembatalan penyaluran pada hari yang sama dengan alasan wajib.
     */
    public function cancelDistribution(Distribution $distribution, string $cancelReason, User $actor): Distribution
    {
        $this->assertCanModifyOrCancel($distribution, $actor, 'membatalkan');

        $cancelReason = trim($cancelReason);
        if ($cancelReason === '') {
            throw new InvalidArgumentException('Alasan pembatalan wajib diisi.');
        }

        $resolvedItems = $this->resolveDistributionItems($distribution, (int) $distribution->quantity);

        return DB::transaction(function () use ($distribution, $cancelReason, $actor, $resolvedItems) {
            $distribution->update(['cancel_reason' => $cancelReason]);
            $distribution->delete();

            $this->restoreStocksForCancellation($distribution, $resolvedItems, $cancelReason, $actor);

            return $distribution;
        });
    }

    /**
     * Sinkronisasi status donasi barang ('diterima' <-> 'disalurkan') secara FIFO
     * berdasarkan total kuantitas penyaluran aktif di posko untuk item terkait.
     */
    public function syncDonationStatusesFifo(int $shelterId, int $itemId): void
    {
        $remainingDistributed = $this->calculateTotalDistributedQuantity($shelterId, $itemId);
        $receipts = $this->getActiveReceiptsInFifoOrder($shelterId, $itemId);

        foreach ($receipts as $receipt) {
            $donation = $receipt->goodsDonation;
            if (! $donation || ! in_array($donation->status, [GoodsDonationStatus::Diterima, GoodsDonationStatus::Disalurkan], true)) {
                continue;
            }

            $targetStatus = $remainingDistributed > 0 ? GoodsDonationStatus::Disalurkan : GoodsDonationStatus::Diterima;
            if ($donation->status !== $targetStatus) {
                $donation->update(['status' => $targetStatus]);
            }

            if ($remainingDistributed > 0) {
                $remainingDistributed -= (int) $receipt->qty_good;
            }
        }
    }

    /**
     * Bangun query dasar penyaluran dengan pembatasan akses posko milik user.
     */
    private function baseShelterScopedQuery(User $user, string $shelterFilter = '', bool $withTrashed = false): Builder
    {
        $query = $withTrashed ? Distribution::withTrashed() : Distribution::query();

        if (! $user->isAdmin()) {
            $query->whereIn('shelter_id', $this->getSheltersForUser($user)->pluck('id'));
        }

        if ($shelterFilter !== '') {
            $query->where('shelter_id', $shelterFilter);
        }

        return $query;
    }

    /**
     * Terapkan seluruh filter pencarian pada query penyaluran.
     */
    private function applyDistributionFilters(Builder $query, array $filters): void
    {
        if (($filters['item'] ?? '') !== '') {
            $itemId = (int) $filters['item'];
            $query->where(fn (Builder $q) => $q->where('item_id', $itemId)
                ->orWhereHas('aidPackage.packageItems', fn (Builder $pq) => $pq->where('item_id', $itemId)));
        }

        if (($filters['recipient'] ?? '') === 'refugee') {
            $query->whereNotNull('refugee_id');
        } elseif (($filters['recipient'] ?? '') === 'group') {
            $query->whereNull('refugee_id');
        }

        if (($filters['status'] ?? 'all') === 'aktif') {
            $query->whereNull('deleted_at')->whereNull('cancel_reason');
        } elseif (($filters['status'] ?? 'all') === 'dibatalkan') {
            $query->where(fn (Builder $q) => $q->whereNotNull('deleted_at')->orWhereNotNull('cancel_reason'));
        }

        if (($filters['start_date'] ?? '') !== '') {
            $query->whereDate('distributed_at', '>=', $filters['start_date']);
        }
        if (($filters['end_date'] ?? '') !== '') {
            $query->whereDate('distributed_at', '<=', $filters['end_date']);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $term = "%{$search}%";
            $query->where(fn (Builder $q) => $q->where('recipient_note', 'like', $term)
                ->orWhereHas('refugee', fn (Builder $r) => $r->where('head_name', 'like', $term)->orWhere('nik', 'like', $term))
                ->orWhereHas('item', fn (Builder $i) => $i->where('name', 'like', $term))
                ->orWhereHas('aidPackage', fn (Builder $p) => $p->where('name', 'like', $term))
                ->orWhereHas('shelter', fn (Builder $s) => $s->where('name', 'like', $term)));
        }
    }

    /**
     * Uraikan komposisi item paket bantuan sesuai jumlah paket yang disalurkan.
     *
     * @return list<array{item_id: int, item: Item, quantity: int, per_unit: int}>
     */
    private function resolvePackageItemQuantities(int $aidPackageId, int $quantity): array
    {
        $package = AidPackage::with('packageItems.item')->findOrFail($aidPackageId);

        if ($package->packageItems->isEmpty()) {
            throw new InvalidArgumentException("Paket bantuan '{$package->name}' belum memiliki daftar barang.");
        }

        $resolved = [];
        foreach ($package->packageItems as $packageItem) {
            if ($packageItem->item) {
                $resolved[] = [
                    'item_id' => (int) $packageItem->item_id,
                    'item' => $packageItem->item,
                    'quantity' => (int) $packageItem->quantity * $quantity,
                    'per_unit' => (int) $packageItem->quantity,
                ];
            }
        }

        if (empty($resolved)) {
            throw new InvalidArgumentException("Paket bantuan '{$package->name}' tidak memiliki barang yang valid.");
        }

        return $resolved;
    }

    /**
     * Uraikan item secara aman untuk pengecekan duplikat tanpa memunculkan exception.
     *
     * @return list<array{item_id: int, item: Item, quantity: int, per_unit: int}>
     */
    private function tryResolveTargetItems(?int $itemId, ?int $aidPackageId): array
    {
        if (! $itemId && ! $aidPackageId) {
            return [];
        }

        try {
            return $this->resolveItemQuantities($itemId, $aidPackageId, 1);
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Ambil daftar penyaluran aktif keluarga di posko pada tanggal tertentu.
     */
    private function querySameDayRefugeeDistributions(int $shelterId, int $refugeeId, Carbon $date, ?int $excludeId): Collection
    {
        return Distribution::query()
            ->with(['item', 'aidPackage.packageItems.item'])
            ->where('shelter_id', $shelterId)
            ->where('refugee_id', $refugeeId)
            ->whereNull('cancel_reason')
            ->whereDate('distributed_at', $date->toDateString())
            ->when($excludeId, fn (Builder $q) => $q->where('id', '!=', $excludeId))
            ->get();
    }

    /**
     * Agregasikan total jumlah dan frekuensi tiap item yang telah diterima pada hari yang sama.
     *
     * @param  list<int>  $targetItemIds
     * @return array<int, array{total_today: int, count: int}>
     */
    private function aggregateReceivedQuantitiesByItem(Collection $distributions, array $targetItemIds): array
    {
        $totals = [];

        foreach ($distributions as $dist) {
            if ($dist->item_id && in_array((int) $dist->item_id, $targetItemIds, true)) {
                $this->accumulateReceivedItem($totals, (int) $dist->item_id, (int) $dist->quantity);
                continue;
            }

            foreach ($dist->aidPackage?->packageItems ?? [] as $packageItem) {
                $iid = (int) $packageItem->item_id;
                if (in_array($iid, $targetItemIds, true)) {
                    $this->accumulateReceivedItem($totals, $iid, (int) $packageItem->quantity * (int) $dist->quantity);
                }
            }
        }

        return $totals;
    }

    private function accumulateReceivedItem(array &$totals, int $itemId, int $qty): void
    {
        $totals[$itemId]['total_today'] = ($totals[$itemId]['total_today'] ?? 0) + $qty;
        $totals[$itemId]['count'] = ($totals[$itemId]['count'] ?? 0) + 1;
    }

    /**
     * @return list<array{item_id: int, item_name: string, unit: string, total_today: int, count: int}>
     */
    private function formatDuplicateWarnings(array $targetItems, array $receivedByItem): array
    {
        $warnings = [];

        foreach ($targetItems as $target) {
            $iid = $target['item_id'];
            if (isset($receivedByItem[$iid])) {
                $warnings[] = [
                    'item_id' => $iid,
                    'item_name' => $target['item']->name,
                    'unit' => $target['item']->unit,
                    'total_today' => $receivedByItem[$iid]['total_today'],
                    'count' => $receivedByItem[$iid]['count'],
                ];
            }
        }

        return $warnings;
    }

    private function assertCanManageShelter(User $actor, int $shelterId, string $verb): Shelter
    {
        $shelter = Shelter::findOrFail($shelterId);

        if (! $actor->canManageShelter($shelter)) {
            throw new AuthorizationException("Anda tidak berwenang {$verb} penyaluran untuk posko ini.");
        }

        return $shelter;
    }

    private function assertCanModifyOrCancel(Distribution $distribution, User $actor, string $verb): void
    {
        if (! $actor->canManageShelter((int) $distribution->shelter_id)) {
            throw new AuthorizationException("Anda tidak berwenang {$verb} penyaluran posko ini.");
        }

        if ($distribution->isCancelled()) {
            $suffix = $verb === 'membatalkan' ? 'dibatalkan sebelumnya.' : 'dibatalkan tidak dapat diubah.';
            throw new InvalidArgumentException("Penyaluran yang sudah {$suffix}");
        }

        if (! $distribution->isSameDay()) {
            $action = $verb === 'membatalkan' ? 'dibatalkan' : 'dikoreksi';
            throw new InvalidArgumentException("Penyaluran hanya dapat {$action} pada hari yang sama.");
        }
    }

    /**
     * @return array{refugee: ?Refugee, note: string, label: string}
     */
    private function resolveAndValidateRecipient(int $shelterId, array $data): array
    {
        $refugeeId = ! empty($data['refugee_id']) ? (int) $data['refugee_id'] : null;
        $note = trim((string) ($data['recipient_note'] ?? ''));

        if (! $refugeeId && $note === '') {
            throw new InvalidArgumentException('Penerima wajib diisi: pilih kepala keluarga terdaftar atau isi keterangan kelompok penerima.');
        }

        $refugee = null;
        if ($refugeeId) {
            $refugee = Refugee::findOrFail($refugeeId);
            if ((int) $refugee->shelter_id !== $shelterId) {
                throw new InvalidArgumentException('Keluarga pengungsi yang dipilih bukan berasal dari posko ini.');
            }
        }

        $label = $refugee
            ? "Keluarga {$refugee->head_name}" . ($note !== '' ? " ({$note})" : '')
            : $note;

        return ['refugee' => $refugee, 'note' => $note, 'label' => $label];
    }

    private function resolveDistributionItems(Distribution $distribution, int $quantity): array
    {
        return $this->resolveItemQuantities(
            $distribution->item_id ? (int) $distribution->item_id : null,
            $distribution->aid_package_id ? (int) $distribution->aid_package_id : null,
            $quantity
        );
    }

    /**
     * @return array<int, int>
     */
    private function mapDistributionItemsByItemId(Distribution $distribution, int $quantity): array
    {
        $mapped = [];
        foreach ($this->resolveDistributionItems($distribution, $quantity) as $entry) {
            $mapped[$entry['item_id']] = $entry['quantity'];
        }

        return $mapped;
    }

    /**
     * Kunci baris stok dan pastikan jumlah stok mencukupi untuk penambahan barang keluar.
     *
     * @return array<int, ?Stock>
     */
    private function lockAndValidateStocks(int $shelterId, array $resolvedItems, array $oldByItem = []): array
    {
        $locked = [];

        foreach ($resolvedItems as $entry) {
            $iid = $entry['item_id'];
            $neededOut = $entry['quantity'] - ($oldByItem[$iid] ?? 0);

            $stock = Stock::withTrashed()
                ->where('shelter_id', $shelterId)
                ->where('item_id', $iid)
                ->lockForUpdate()
                ->first();

            if ($neededOut > 0) {
                $available = ($stock && ! $stock->trashed()) ? (int) $stock->quantity : 0;
                if ($available < $neededOut) {
                    throw new InvalidArgumentException(
                        "Stok {$entry['item']->name} tidak mencukupi (tersedia: {$available} {$entry['item']->unit}, dibutuhkan: {$neededOut} {$entry['item']->unit})."
                    );
                }
            }

            $locked[$iid] = $stock;
        }

        return $locked;
    }

    private function deductStocksForDistribution(
        Distribution $distribution,
        array $lockedStocks,
        array $resolvedItems,
        string $recipientLabel,
        User $actor
    ): void {
        $packageName = $distribution->aid_package_id ? AidPackage::find($distribution->aid_package_id)?->name : null;

        foreach ($resolvedItems as $entry) {
            $stock = $lockedStocks[$entry['item_id']];
            $reason = $packageName
                ? "Penyaluran paket {$packageName} ({$distribution->quantity} paket) ke {$recipientLabel}"
                : "Penyaluran bantuan ke {$recipientLabel}";

            $this->applyStockMutationAndFifo(
                (int) $distribution->shelter_id,
                $entry['item_id'],
                $stock,
                -$entry['quantity'],
                'keluar',
                $entry['quantity'],
                $reason,
                $distribution,
                $actor
            );
        }
    }

    private function applyStockAdjustmentsForUpdate(
        Distribution $distribution,
        array $lockedStocks,
        array $newItems,
        array $oldByItem,
        int $oldQty,
        int $newQty,
        string $editReason,
        User $actor
    ): void {
        $suffix = $editReason !== '' ? " ({$editReason})" : '';

        foreach ($newItems as $entry) {
            $diffOut = $entry['quantity'] - ($oldByItem[$entry['item_id']] ?? 0);
            if ($diffOut === 0) {
                continue;
            }

            $stockDelta = -$diffOut;
            $this->applyStockMutationAndFifo(
                (int) $distribution->shelter_id,
                $entry['item_id'],
                $lockedStocks[$entry['item_id']] ?? null,
                $stockDelta,
                'penyesuaian',
                $stockDelta,
                "Koreksi penyaluran #{$distribution->id}: jumlah {$oldQty}->{$newQty}{$suffix}",
                $distribution,
                $actor
            );
        }
    }

    private function restoreStocksForCancellation(
        Distribution $distribution,
        array $resolvedItems,
        string $cancelReason,
        User $actor
    ): void {
        foreach ($resolvedItems as $entry) {
            $stock = Stock::withTrashed()
                ->where('shelter_id', $distribution->shelter_id)
                ->where('item_id', $entry['item_id'])
                ->lockForUpdate()
                ->first();

            $this->applyStockMutationAndFifo(
                (int) $distribution->shelter_id,
                $entry['item_id'],
                $stock,
                $entry['quantity'],
                'penyesuaian',
                $entry['quantity'],
                "Pembatalan penyaluran #{$distribution->id}: {$cancelReason}",
                $distribution,
                $actor
            );
        }
    }

    private function applyStockMutationAndFifo(
        int $shelterId,
        int $itemId,
        ?Stock $stock,
        int $stockDelta,
        string $movementType,
        int $movementQty,
        string $reason,
        Distribution $distribution,
        User $actor
    ): void {
        $targetStock = $this->resolveWritableStock($shelterId, $itemId, $stock, $stockDelta > 0);
        if (! $targetStock) {
            return;
        }

        $targetStock->increment('quantity', $stockDelta);

        StockMovement::create([
            'stock_id' => $targetStock->id,
            'type' => $movementType,
            'quantity' => $movementQty,
            'reason' => $reason,
            'donation_receipt_id' => null,
            'distribution_id' => $distribution->id,
            'created_by' => $actor->id,
        ]);

        $this->syncDonationStatusesFifo($shelterId, $itemId);
    }

    private function resolveWritableStock(int $shelterId, int $itemId, ?Stock $stock, bool $allowRestoreOrCreate): ?Stock
    {
        if (! $stock) {
            return $allowRestoreOrCreate ? Stock::create([
                'shelter_id' => $shelterId,
                'item_id' => $itemId,
                'quantity' => 0,
                'min_threshold' => 10,
            ]) : null;
        }

        if ($stock->trashed() && $allowRestoreOrCreate) {
            $stock->restore();
        }

        return $stock;
    }

    private function calculateTotalDistributedQuantity(int $shelterId, int $itemId): int
    {
        $singleOut = (int) Distribution::query()
            ->where('shelter_id', $shelterId)
            ->where('item_id', $itemId)
            ->whereNull('cancel_reason')
            ->sum('quantity');

        $packageOut = (int) DB::table('distributions')
            ->join('aid_package_items', 'aid_package_items.aid_package_id', '=', 'distributions.aid_package_id')
            ->where('distributions.shelter_id', $shelterId)
            ->where('aid_package_items.item_id', $itemId)
            ->whereNull('distributions.deleted_at')
            ->whereNull('distributions.cancel_reason')
            ->sum(DB::raw('distributions.quantity * aid_package_items.quantity'));

        return $singleOut + $packageOut;
    }

    private function getActiveReceiptsInFifoOrder(int $shelterId, int $itemId): Collection
    {
        return DonationReceipt::query()
            ->with('goodsDonation')
            ->where('shelter_id', $shelterId)
            ->whereNull('cancel_reason')
            ->where('qty_good', '>', 0)
            ->whereHas('goodsDonation.aidNeed', fn (Builder $q) => $q->where('item_id', $itemId))
            ->orderBy('received_at')
            ->orderBy('id')
            ->get();
    }

    private function deleteStoredPhoto(?string $photoPath): void
    {
        if ($photoPath && Storage::disk('public')->exists($photoPath)) {
            Storage::disk('public')->delete($photoPath);
        }
    }
}
