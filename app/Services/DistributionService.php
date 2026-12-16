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
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DistributionService
{
    /**
     * Dapatkan daftar posko yang dapat diakses oleh user.
     */
    public function getSheltersForUser(User $user): Collection
    {
        if ($user->isAdmin()) {
            return Shelter::orderBy('name')->get();
        }

        return Shelter::where('coordinator_id', $user->id)->orderBy('name')->get();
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

            return [[
                'item_id' => $item->id,
                'item' => $item,
                'quantity' => $quantity,
                'per_unit' => 1,
            ]];
        }

        $package = AidPackage::with('packageItems.item')->findOrFail($aidPackageId);

        if ($package->packageItems->isEmpty()) {
            throw new InvalidArgumentException("Paket bantuan '{$package->name}' belum memiliki daftar barang.");
        }

        $resolved = [];
        foreach ($package->packageItems as $packageItem) {
            if (! $packageItem->item) {
                continue;
            }
            $resolved[] = [
                'item_id' => (int) $packageItem->item_id,
                'item' => $packageItem->item,
                'quantity' => (int) $packageItem->quantity * $quantity,
                'per_unit' => (int) $packageItem->quantity,
            ];
        }

        if (empty($resolved)) {
            throw new InvalidArgumentException("Paket bantuan '{$package->name}' tidak memiliki barang yang valid.");
        }

        return $resolved;
    }

    /**
     * Cek apakah keluarga pengungsi sudah menerima barang yang sama pada hari yang sama.
     * Mencakup penyaluran barang satuan maupun paket bantuan yang mengandung barang sama.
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
        if (! $itemId && ! $aidPackageId) {
            return [];
        }

        try {
            $targetItems = $this->resolveItemQuantities($itemId, $aidPackageId, 1);
        } catch (\Throwable) {
            return [];
        }

        $targetDate = ($date ?? now())->toDateString();
        $targetItemIds = array_column($targetItems, 'item_id');

        $existing = Distribution::query()
            ->with(['item', 'aidPackage.packageItems.item'])
            ->where('shelter_id', $shelterId)
            ->where('refugee_id', $refugeeId)
            ->whereNull('cancel_reason')
            ->whereDate('distributed_at', $targetDate)
            ->when($excludeDistributionId, fn ($q) => $q->where('id', '!=', $excludeDistributionId))
            ->get();

        $receivedByItem = [];
        foreach ($existing as $dist) {
            if ($dist->item_id && in_array((int) $dist->item_id, $targetItemIds, true)) {
                $iid = (int) $dist->item_id;
                $receivedByItem[$iid]['total_today'] = ($receivedByItem[$iid]['total_today'] ?? 0) + (int) $dist->quantity;
                $receivedByItem[$iid]['count'] = ($receivedByItem[$iid]['count'] ?? 0) + 1;
            } elseif ($dist->aid_package_id && $dist->aidPackage) {
                foreach ($dist->aidPackage->packageItems as $pi) {
                    $iid = (int) $pi->item_id;
                    if (in_array($iid, $targetItemIds, true)) {
                        $receivedByItem[$iid]['total_today'] = ($receivedByItem[$iid]['total_today'] ?? 0) + ((int) $pi->quantity * (int) $dist->quantity);
                        $receivedByItem[$iid]['count'] = ($receivedByItem[$iid]['count'] ?? 0) + 1;
                    }
                }
            }
        }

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

    /**
     * Hitung daftar ID penyaluran aktif yang terindikasi ganda (keluarga sama menerima barang sama di hari yang sama).
     *
     * @param  iterable<Distribution>  $distributions
     * @return array<int, list<string>> Map distribution_id => list nama barang yang diterima ganda di hari itu
     */
    public function detectDuplicateFlagsForList(iterable $distributions): array
    {
        $flags = [];
        $activeWithRefugee = [];

        foreach ($distributions as $dist) {
            if ($dist->isCancelled() || ! $dist->refugee_id || ! $dist->distributed_at) {
                continue;
            }
            $activeWithRefugee[] = $dist;
        }

        foreach ($activeWithRefugee as $dist) {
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
                    fn ($d) => "{$d['item_name']} ({$d['total_today']} {$d['unit']} lainnya di hari yang sama)",
                    $duplicates
                );
            }
        }

        return $flags;
    }

    /**
     * AC 1 (Tambah): Catat penyaluran bantuan barang satuan atau paket bantuan.
     * - Stok berkurang sebagai mutasi keluar.
     * - Status donasi asal berubah menjadi 'disalurkan' secara FIFO.
     */
    public function recordDistribution(array $data, User $actor): Distribution
    {
        $shelterId = (int) ($data['shelter_id'] ?? 0);
        $shelter = Shelter::findOrFail($shelterId);

        if (! $actor->canManageShelter($shelter)) {
            throw new AuthorizationException('Anda tidak berwenang mencatat penyaluran untuk posko ini.');
        }

        $itemId = ! empty($data['item_id']) ? (int) $data['item_id'] : null;
        $aidPackageId = ! empty($data['aid_package_id']) ? (int) $data['aid_package_id'] : null;
        $quantity = (int) ($data['quantity'] ?? 0);
        $refugeeId = ! empty($data['refugee_id']) ? (int) $data['refugee_id'] : null;
        $recipientNote = isset($data['recipient_note']) ? trim((string) $data['recipient_note']) : null;
        $photoPath = $data['photo_path'] ?? null;
        $distributedAt = isset($data['distributed_at']) && $data['distributed_at']
            ? Carbon::parse($data['distributed_at'])
            : now();

        if (! $refugeeId && empty($recipientNote)) {
            throw new InvalidArgumentException('Penerima wajib diisi: pilih kepala keluarga terdaftar atau isi keterangan kelompok penerima.');
        }

        $refugee = null;
        if ($refugeeId) {
            $refugee = Refugee::findOrFail($refugeeId);
            if ((int) $refugee->shelter_id !== $shelter->id) {
                throw new InvalidArgumentException('Keluarga pengungsi yang dipilih bukan berasal dari posko ini.');
            }
        }

        $resolvedItems = $this->resolveItemQuantities($itemId, $aidPackageId, $quantity);

        return DB::transaction(function () use (
            $shelter,
            $itemId,
            $aidPackageId,
            $refugeeId,
            $refugee,
            $recipientNote,
            $quantity,
            $photoPath,
            $actor,
            $distributedAt,
            $resolvedItems
        ) {
            // 1. Validasi stok tersedia untuk semua barang sebelum mengurangi stok
            $lockedStocks = [];
            foreach ($resolvedItems as $entry) {
                $stock = Stock::where('shelter_id', $shelter->id)
                    ->where('item_id', $entry['item_id'])
                    ->lockForUpdate()
                    ->first();

                $available = $stock ? (int) $stock->quantity : 0;
                if (! $stock || $available < $entry['quantity']) {
                    throw new InvalidArgumentException(
                        "Stok {$entry['item']->name} tidak mencukupi (tersedia: {$available} {$entry['item']->unit}, dibutuhkan: {$entry['quantity']} {$entry['item']->unit})."
                    );
                }

                $lockedStocks[$entry['item_id']] = $stock;
            }

            // 2. Buat catatan penyaluran
            $distribution = Distribution::create([
                'shelter_id' => $shelter->id,
                'item_id' => $itemId,
                'aid_package_id' => $aidPackageId,
                'refugee_id' => $refugeeId,
                'recipient_note' => $recipientNote ?: null,
                'quantity' => $quantity,
                'photo_path' => $photoPath,
                'distributed_by' => $actor->id,
                'distributed_at' => $distributedAt,
                'cancel_reason' => null,
            ]);

            $recipientLabel = $refugee
                ? "Keluarga {$refugee->head_name}" . ($recipientNote ? " ({$recipientNote})" : '')
                : $recipientNote;

            $packageName = $aidPackageId ? AidPackage::find($aidPackageId)?->name : null;

            // 3. Kurangi stok, catat mutasi keluar, dan perbarui status donasi asal secara FIFO
            foreach ($resolvedItems as $entry) {
                $stock = $lockedStocks[$entry['item_id']];
                $stock->decrement('quantity', $entry['quantity']);

                $reason = $packageName
                    ? "Penyaluran paket {$packageName} ({$quantity} paket) ke {$recipientLabel}"
                    : "Penyaluran bantuan ke {$recipientLabel}";

                StockMovement::create([
                    'stock_id' => $stock->id,
                    'type' => 'keluar',
                    'quantity' => $entry['quantity'],
                    'reason' => $reason,
                    'donation_receipt_id' => null,
                    'distribution_id' => $distribution->id,
                    'created_by' => $actor->id,
                ]);

                $this->syncDonationStatusesFifo($shelter->id, $entry['item_id']);
            }

            return $distribution;
        });
    }

    /**
     * AC 3 (Ubah): Koreksi jumlah atau penerima penyaluran pada hari yang sama.
     * - Hanya boleh pada hari yang sama & belum dibatalkan.
     * - Stok & status donasi FIFO disesuaikan otomatis.
     */
    public function updateDistribution(Distribution $distribution, array $data, User $actor): Distribution
    {
        if (! $actor->canManageShelter((int) $distribution->shelter_id)) {
            throw new AuthorizationException('Anda tidak berwenang mengubah penyaluran posko ini.');
        }

        if ($distribution->isCancelled()) {
            throw new InvalidArgumentException('Penyaluran yang sudah dibatalkan tidak dapat diubah.');
        }

        if (! $distribution->isSameDay()) {
            throw new InvalidArgumentException('Penyaluran hanya dapat dikoreksi pada hari yang sama.');
        }

        $newQuantity = (int) ($data['quantity'] ?? $distribution->quantity);
        if ($newQuantity < 1) {
            throw new InvalidArgumentException('Jumlah penyaluran minimal 1.');
        }

        $newRefugeeId = array_key_exists('refugee_id', $data)
            ? (! empty($data['refugee_id']) ? (int) $data['refugee_id'] : null)
            : $distribution->refugee_id;

        $newRecipientNote = array_key_exists('recipient_note', $data)
            ? trim((string) ($data['recipient_note'] ?? ''))
            : ($distribution->recipient_note ?? '');

        if (! $newRefugeeId && $newRecipientNote === '') {
            throw new InvalidArgumentException('Penerima wajib diisi: pilih kepala keluarga terdaftar atau isi keterangan kelompok penerima.');
        }

        if ($newRefugeeId) {
            $refugee = Refugee::findOrFail($newRefugeeId);
            if ((int) $refugee->shelter_id !== (int) $distribution->shelter_id) {
                throw new InvalidArgumentException('Keluarga pengungsi yang dipilih bukan berasal dari posko ini.');
            }
        }

        $oldItems = $this->resolveItemQuantities(
            $distribution->item_id ? (int) $distribution->item_id : null,
            $distribution->aid_package_id ? (int) $distribution->aid_package_id : null,
            (int) $distribution->quantity
        );

        $newItems = $this->resolveItemQuantities(
            $distribution->item_id ? (int) $distribution->item_id : null,
            $distribution->aid_package_id ? (int) $distribution->aid_package_id : null,
            $newQuantity
        );

        $oldByItem = [];
        foreach ($oldItems as $entry) {
            $oldByItem[$entry['item_id']] = $entry['quantity'];
        }

        $editReason = isset($data['edit_reason']) ? trim((string) $data['edit_reason']) : '';

        return DB::transaction(function () use (
            $distribution,
            $newQuantity,
            $newRefugeeId,
            $newRecipientNote,
            $data,
            $newItems,
            $oldByItem,
            $editReason,
            $actor
        ) {
            // Cek kecukupan stok untuk item yang jumlah penyalurannya bertambah
            $lockedStocks = [];
            foreach ($newItems as $entry) {
                $iid = $entry['item_id'];
                $diffOut = $entry['quantity'] - ($oldByItem[$iid] ?? 0);

                $stock = Stock::withTrashed()
                    ->where('shelter_id', $distribution->shelter_id)
                    ->where('item_id', $iid)
                    ->lockForUpdate()
                    ->first();

                if ($diffOut > 0) {
                    $available = ($stock && ! $stock->trashed()) ? (int) $stock->quantity : 0;
                    if (! $stock || $stock->trashed() || $available < $diffOut) {
                        throw new InvalidArgumentException(
                            "Stok {$entry['item']->name} tidak mencukupi untuk penambahan penyaluran (tersedia: {$available} {$entry['item']->unit}, tambahan dibutuhkan: {$diffOut} {$entry['item']->unit})."
                        );
                    }
                }

                $lockedStocks[$iid] = $stock;
            }

            $oldQuantity = (int) $distribution->quantity;

            // Update catatan penyaluran
            $updatePayload = [
                'quantity' => $newQuantity,
                'refugee_id' => $newRefugeeId,
                'recipient_note' => $newRecipientNote !== '' ? $newRecipientNote : null,
            ];

            if (array_key_exists('photo_path', $data) && $data['photo_path'] !== null) {
                $updatePayload['photo_path'] = $data['photo_path'];
            }

            $distribution->update($updatePayload);

            // Sesuaikan stok & catat mutasi penyesuaian untuk tiap item yang berubah
            foreach ($newItems as $entry) {
                $iid = $entry['item_id'];
                $diffOut = $entry['quantity'] - ($oldByItem[$iid] ?? 0);

                if ($diffOut === 0) {
                    continue;
                }

                $stock = $lockedStocks[$iid];
                // Perubahan stok adalah kebalikan dari perubahan penyaluran keluar:
                // diffOut > 0 (lebih banyak disalurkan) => stok berkurang (-$diffOut)
                // diffOut < 0 (lebih sedikit disalurkan) => stok kembali (+abs($diffOut))
                $stockDelta = -$diffOut;

                if (! $stock) {
                    $stock = Stock::create([
                        'shelter_id' => $distribution->shelter_id,
                        'item_id' => $iid,
                        'quantity' => 0,
                        'min_threshold' => 10,
                    ]);
                } elseif ($stock->trashed() && $stockDelta > 0) {
                    $stock->restore();
                }

                $stock->increment('quantity', $stockDelta);

                StockMovement::create([
                    'stock_id' => $stock->id,
                    'type' => 'penyesuaian',
                    'quantity' => $stockDelta,
                    'reason' => "Koreksi penyaluran #{$distribution->id}: jumlah {$oldQuantity}->{$newQuantity}" . ($editReason !== '' ? " ({$editReason})" : ''),
                    'donation_receipt_id' => null,
                    'distribution_id' => $distribution->id,
                    'created_by' => $actor->id,
                ]);

                $this->syncDonationStatusesFifo((int) $distribution->shelter_id, $iid);
            }

            return $distribution->fresh();
        });
    }

    /**
     * AC 4 (Hapus/Batalkan): Pembatalan penyaluran pada hari yang sama dengan alasan wajib.
     * - Stok dikembalikan (restore baris stok bila sebelumnya di-soft delete).
     * - Status donasi asal disesuaikan kembali secara FIFO.
     */
    public function cancelDistribution(Distribution $distribution, string $cancelReason, User $actor): Distribution
    {
        if (! $actor->canManageShelter((int) $distribution->shelter_id)) {
            throw new AuthorizationException('Anda tidak berwenang membatalkan penyaluran posko ini.');
        }

        if ($distribution->isCancelled()) {
            throw new InvalidArgumentException('Penyaluran ini sudah dibatalkan sebelumnya.');
        }

        if (! $distribution->isSameDay()) {
            throw new InvalidArgumentException('Penyaluran hanya dapat dibatalkan pada hari yang sama.');
        }

        $cancelReason = trim($cancelReason);
        if ($cancelReason === '') {
            throw new InvalidArgumentException('Alasan pembatalan wajib diisi.');
        }

        $resolvedItems = $this->resolveItemQuantities(
            $distribution->item_id ? (int) $distribution->item_id : null,
            $distribution->aid_package_id ? (int) $distribution->aid_package_id : null,
            (int) $distribution->quantity
        );

        return DB::transaction(function () use ($distribution, $cancelReason, $actor, $resolvedItems) {
            // Tandai dibatalkan & soft-delete lebih dulu agar kalkulasi FIFO mengecualikan baris ini
            $distribution->update(['cancel_reason' => $cancelReason]);
            $distribution->delete();

            // Kembalikan stok & sesuaikan status donasi terkait
            foreach ($resolvedItems as $entry) {
                $iid = $entry['item_id'];
                $restoredQty = $entry['quantity'];

                $stock = Stock::withTrashed()
                    ->where('shelter_id', $distribution->shelter_id)
                    ->where('item_id', $iid)
                    ->lockForUpdate()
                    ->first();

                if ($stock) {
                    if ($stock->trashed()) {
                        $stock->restore();
                    }
                } else {
                    $stock = Stock::create([
                        'shelter_id' => $distribution->shelter_id,
                        'item_id' => $iid,
                        'quantity' => 0,
                        'min_threshold' => 10,
                    ]);
                }

                $stock->increment('quantity', $restoredQty);

                StockMovement::create([
                    'stock_id' => $stock->id,
                    'type' => 'penyesuaian',
                    'quantity' => $restoredQty,
                    'reason' => "Pembatalan penyaluran #{$distribution->id}: {$cancelReason}",
                    'donation_receipt_id' => null,
                    'distribution_id' => $distribution->id,
                    'created_by' => $actor->id,
                ]);

                $this->syncDonationStatusesFifo((int) $distribution->shelter_id, $iid);
            }

            return $distribution;
        });
    }

    /**
     * Sinkronisasi status donasi barang ('diterima' <-> 'disalurkan') secara FIFO
     * berdasarkan total kuantitas penyaluran aktif di posko untuk item terkait.
     */
    public function syncDonationStatusesFifo(int $shelterId, int $itemId): void
    {
        // Total penyaluran aktif barang satuan
        $singleOut = (int) Distribution::query()
            ->where('shelter_id', $shelterId)
            ->where('item_id', $itemId)
            ->whereNull('cancel_reason')
            ->sum('quantity');

        // Total penyaluran aktif melalui paket bantuan yang mengandung item ini
        $packageOut = (int) DB::table('distributions')
            ->join('aid_package_items', 'aid_package_items.aid_package_id', '=', 'distributions.aid_package_id')
            ->where('distributions.shelter_id', $shelterId)
            ->where('aid_package_items.item_id', $itemId)
            ->whereNull('distributions.deleted_at')
            ->whereNull('distributions.cancel_reason')
            ->sum(DB::raw('distributions.quantity * aid_package_items.quantity'));

        $remainingDistributed = $singleOut + $packageOut;

        // Ambil seluruh penerimaan donasi aktif untuk (shelter, item) secara FIFO (paling awal diterima dulu)
        $receipts = DonationReceipt::query()
            ->with('goodsDonation')
            ->where('shelter_id', $shelterId)
            ->whereNull('cancel_reason')
            ->where('qty_good', '>', 0)
            ->whereHas('goodsDonation.aidNeed', fn ($q) => $q->where('item_id', $itemId))
            ->orderBy('received_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        foreach ($receipts as $receipt) {
            $donation = $receipt->goodsDonation;
            if (! $donation) {
                continue;
            }

            // Hanya kelola transisi antara 'diterima' dan 'disalurkan'
            if (! in_array($donation->status, [GoodsDonationStatus::Diterima, GoodsDonationStatus::Disalurkan], true)) {
                continue;
            }

            if ($remainingDistributed > 0) {
                if ($donation->status !== GoodsDonationStatus::Disalurkan) {
                    $donation->update(['status' => GoodsDonationStatus::Disalurkan]);
                }
                $remainingDistributed -= (int) $receipt->qty_good;
            } else {
                if ($donation->status !== GoodsDonationStatus::Diterima) {
                    $donation->update(['status' => GoodsDonationStatus::Diterima]);
                }
            }
        }
    }
}
