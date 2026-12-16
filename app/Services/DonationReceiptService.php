<?php

namespace App\Services;

use App\Enums\GoodsDonationStatus;
use App\Models\AidNeed;
use App\Models\DonationReceipt;
use App\Models\GoodsDonation;
use App\Models\Shelter;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\DonationReceivedNotification;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DonationReceiptService
{
    /**
     * Catat penerimaan donasi barang baru dan perbarui stok serta pemenuhan kebutuhan.
     */
    public function recordReceipt(
        GoodsDonation $donation,
        int $shelterId,
        int $qtyGood,
        int $qtyDamaged,
        User $receivedBy,
        ?Carbon $receivedAt = null
    ): DonationReceipt {
        $shelter = Shelter::findOrFail($shelterId);

        $this->assertCanRecordReceipt($donation, $shelter, $receivedBy);
        $this->assertQuantitiesValid($qtyGood, $qtyDamaged);

        return DB::transaction(function () use ($donation, $shelter, $qtyGood, $qtyDamaged, $receivedBy, $receivedAt) {
            $receipt = DonationReceipt::create([
                'goods_donation_id' => $donation->id,
                'shelter_id' => $shelter->id,
                'qty_good' => $qtyGood,
                'qty_damaged' => $qtyDamaged,
                'received_by' => $receivedBy->id,
                'received_at' => $receivedAt ?? now(),
                'cancel_reason' => null,
            ]);

            $donation->update(['status' => GoodsDonationStatus::Diterima]);

            $itemId = $donation->aidNeed?->item_id;
            if ($itemId) {
                $reason = "Penerimaan donasi barang {$donation->code} (kondisi baik: {$qtyGood}, rusak: {$qtyDamaged})";
                $this->applyReceiptStockDelta($shelter->id, $itemId, $qtyGood, 'masuk', $reason, $receipt, $receivedBy);
            }

            $this->syncAidNeedFulfillment($donation->aidNeed, $qtyGood);

            if ($donation->donor) {
                $donation->donor->notify(new DonationReceivedNotification($receipt, $donation, $shelter));
            }

            return $receipt;
        });
    }

    /**
     * Koreksi jumlah atau kondisi catatan penerimaan donasi sebelum barang disalurkan.
     */
    public function updateReceipt(
        DonationReceipt $receipt,
        int $newQtyGood,
        int $newQtyDamaged,
        User $user,
        ?string $reason = null
    ): DonationReceipt {
        $this->assertCanModifyOrCancelReceipt($receipt, $user, 'mengubah');
        $this->assertQuantitiesValid($newQtyGood, $newQtyDamaged);

        $diffGood = $newQtyGood - $receipt->qty_good;
        $itemId = $receipt->goodsDonation?->aidNeed?->item_id;

        if ($itemId && $diffGood < 0) {
            $this->assertSufficientStock(
                (int) $receipt->shelter_id,
                (int) $itemId,
                abs($diffGood),
                'Jumlah barang baik tidak dapat dikurangi melebihi sisa stok'
            );
        }

        return DB::transaction(function () use ($receipt, $itemId, $diffGood, $newQtyGood, $newQtyDamaged, $user, $reason) {
            if ($itemId && $diffGood !== 0) {
                $movementReason = "Koreksi penerimaan donasi {$receipt->goodsDonation->code}: baik {$receipt->qty_good}->{$newQtyGood}, rusak {$receipt->qty_damaged}->{$newQtyDamaged}"
                    . ($reason ? " ({$reason})" : '');

                $this->applyReceiptStockDelta((int) $receipt->shelter_id, (int) $itemId, $diffGood, 'penyesuaian', $movementReason, $receipt, $user);
            }

            $this->syncAidNeedFulfillment($receipt->goodsDonation?->aidNeed, $diffGood);

            $receipt->update([
                'qty_good' => $newQtyGood,
                'qty_damaged' => $newQtyDamaged,
            ]);

            return $receipt;
        });
    }

    /**
     * Batalkan catatan penerimaan donasi dan kembalikan stok serta status donasi.
     */
    public function cancelReceipt(
        DonationReceipt $receipt,
        string $cancelReason,
        User $user
    ): DonationReceipt {
        $this->assertCanModifyOrCancelReceipt($receipt, $user, 'membatalkan');

        if (trim($cancelReason) === '') {
            throw new InvalidArgumentException('Alasan pembatalan wajib diisi.');
        }

        $itemId = $receipt->goodsDonation?->aidNeed?->item_id;
        if ($itemId && $receipt->qty_good > 0) {
            $this->assertSufficientStock(
                (int) $receipt->shelter_id,
                (int) $itemId,
                (int) $receipt->qty_good,
                'Penerimaan tidak dapat dibatalkan karena sisa stok tidak mencukupi'
            );
        }

        return DB::transaction(function () use ($receipt, $itemId, $cancelReason, $user) {
            if ($itemId && $receipt->qty_good > 0) {
                $reason = "Pembatalan penerimaan donasi {$receipt->goodsDonation->code}: {$cancelReason}";
                $this->applyReceiptStockDelta((int) $receipt->shelter_id, (int) $itemId, -$receipt->qty_good, 'penyesuaian', $reason, $receipt, $user);
            }

            $this->syncAidNeedFulfillment($receipt->goodsDonation?->aidNeed, -$receipt->qty_good);

            $receipt->goodsDonation?->update(['status' => GoodsDonationStatus::Dijanjikan]);
            $receipt->update(['cancel_reason' => $cancelReason]);
            $receipt->delete();

            return $receipt;
        });
    }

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
     * Validasi wewenang dan status donasi sebelum pencatatan penerimaan baru.
     */
    private function assertCanRecordReceipt(GoodsDonation $donation, Shelter $shelter, User $actor): void
    {
        if (! $actor->canManageShelter($shelter)) {
            throw new AuthorizationException('Anda tidak berwenang mencatat penerimaan untuk posko ini.');
        }

        if ($donation->aidNeed && ! $actor->canManageShelter((int) $donation->aidNeed->shelter_id)) {
            throw new AuthorizationException('Anda tidak berwenang mencatat penerimaan untuk donasi milik posko lain.');
        }

        if (! $donation->isDijanjikan()) {
            throw new InvalidArgumentException("Hanya donasi berstatus 'Dijanjikan' yang dapat dicatat penerimaannya.");
        }
    }

    /**
     * Validasi jumlah kondisi baik dan rusak harus non-negatif dan total > 0.
     */
    private function assertQuantitiesValid(int $qtyGood, int $qtyDamaged): void
    {
        if ($qtyGood < 0 || $qtyDamaged < 0) {
            throw new InvalidArgumentException('Jumlah barang baik dan rusak tidak boleh bernilai negatif.');
        }

        if (($qtyGood + $qtyDamaged) <= 0) {
            throw new InvalidArgumentException('Total barang yang diterima harus lebih dari 0.');
        }
    }

    /**
     * Validasi wewenang, status pembatalan, dan status penyaluran sebelum ubah/batal.
     */
    private function assertCanModifyOrCancelReceipt(DonationReceipt $receipt, User $user, string $verb): void
    {
        if (! $user->canManageShelter((int) $receipt->shelter_id)) {
            throw new AuthorizationException("Anda tidak berwenang {$verb} penerimaan untuk posko ini.");
        }

        if ($receipt->isCancelled()) {
            $suffix = $verb === 'membatalkan' ? 'dibatalkan sebelumnya.' : 'dibatalkan tidak dapat diubah.';
            throw new InvalidArgumentException("Penerimaan donasi yang sudah {$suffix}");
        }

        if ($receipt->goodsDonation && $receipt->goodsDonation->isDisalurkan()) {
            throw new InvalidArgumentException("Penerimaan tidak dapat {$verb} karena barang donasi ini sudah disalurkan.");
        }
    }

    /**
     * Pastikan sisa stok aktif cukup sebelum pengurangan akibat koreksi atau pembatalan.
     */
    private function assertSufficientStock(int $shelterId, int $itemId, int $needed, string $message): void
    {
        $stock = Stock::where('shelter_id', $shelterId)
            ->where('item_id', $itemId)
            ->first();

        $current = $stock ? (int) $stock->quantity : 0;
        if (! $stock || $current < $needed) {
            throw new InvalidArgumentException("{$message} (stok saat ini: {$current}, dibutuhkan: {$needed}).");
        }
    }

    /**
     * Sesuaikan kuantitas stok (termasuk restore jika soft-deleted) dan catat mutasi stok.
     */
    private function applyReceiptStockDelta(
        int $shelterId,
        int $itemId,
        int $qtyDelta,
        string $movementType,
        string $reason,
        DonationReceipt $receipt,
        User $actor
    ): void {
        $stock = $this->resolveStockForReceipt($shelterId, $itemId, $qtyDelta >= 0);

        if (! $stock || $qtyDelta === 0) {
            return;
        }

        $stock->increment('quantity', $qtyDelta);

        StockMovement::create([
            'stock_id' => $stock->id,
            'type' => $movementType,
            'quantity' => $qtyDelta,
            'reason' => $reason,
            'donation_receipt_id' => $receipt->id,
            'distribution_id' => null,
            'created_by' => $actor->id,
        ]);
    }

    /**
     * Cari baris stok (termasuk yang soft-deleted), pulihkan atau buat baru bila menambah stok.
     */
    private function resolveStockForReceipt(int $shelterId, int $itemId, bool $allowRestoreOrCreate): ?Stock
    {
        $stock = Stock::withTrashed()
            ->where('shelter_id', $shelterId)
            ->where('item_id', $itemId)
            ->first();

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

        return $stock->trashed() ? null : $stock;
    }

    /**
     * Sinkronkan jumlah terpenuhi dan status kebutuhan posko (terbuka / terpenuhi).
     */
    private function syncAidNeedFulfillment(?AidNeed $aidNeed, int $qtyDelta): void
    {
        if (! $aidNeed || $qtyDelta === 0) {
            return;
        }

        $aidNeed->increment('qty_fulfilled', $qtyDelta);

        if ($aidNeed->qty_fulfilled >= $aidNeed->qty_needed) {
            $aidNeed->update(['status' => 'terpenuhi']);
        } elseif ($aidNeed->status === 'terpenuhi') {
            $aidNeed->update(['status' => 'terbuka']);
        }
    }
}
