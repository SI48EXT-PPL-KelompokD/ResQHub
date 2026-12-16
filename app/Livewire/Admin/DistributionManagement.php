<?php

namespace App\Livewire\Admin;

use App\Models\AidPackage;
use App\Models\Distribution;
use App\Models\Item;
use App\Models\Refugee;
use App\Models\Stock;
use App\Services\DistributionService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Penyaluran Bantuan Posko - ResQHub')]
class DistributionManagement extends Component
{
    use WithFileUploads, WithPagination;

    protected string $paginationTheme = 'tailwind';

    // Filter & Search
    public string $search = '';
    public string $shelterFilter = '';
    public string $itemFilter = '';
    public string $recipientFilter = ''; // '', 'refugee', 'group'
    public string $statusFilter = 'all'; // 'all', 'aktif', 'dibatalkan'
    public string $startDate = '';
    public string $endDate = '';

    // Modals
    public bool $showCreateModal = false;
    public bool $showDetailModal = false;
    public bool $showEditModal = false;
    public bool $showCancelModal = false;

    // Form: Tambah Penyaluran (AC 1)
    public string|int $shelterId = '';
    public string $distributionType = 'item'; // 'item' | 'package'
    public string|int $itemId = '';
    public string|int $aidPackageId = '';
    public string|int $quantity = 1;
    public string $recipientType = 'refugee'; // 'refugee' | 'group'
    public string|int $refugeeId = '';
    public string $recipientNote = '';
    public string $distributedAt = '';
    public $photo = null;
    public array $duplicateWarnings = [];

    // Modal Detail (AC 2)
    public ?int $detailDistributionId = null;
    public ?Distribution $detailDistribution = null;

    // Form: Koreksi Penyaluran (AC 3)
    public ?int $editDistributionId = null;
    public ?Distribution $editDistribution = null;
    public string|int $editQuantity = 1;
    public string $editRecipientType = 'refugee';
    public string|int $editRefugeeId = '';
    public string $editRecipientNote = '';
    public string $editReason = '';
    public $editPhoto = null;
    public array $editDuplicateWarnings = [];

    // Form: Pembatalan Penyaluran (AC 4)
    public ?int $cancelDistributionId = null;
    public ?Distribution $cancelDistribution = null;
    public string $cancelReason = '';

    // Flash Notification
    public ?array $notification = null;

    public function mount(DistributionService $service): void
    {
        $user = Auth::user();
        if (! $user || (! $user->isAdmin() && ! $user->isKoordinator())) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang mengakses halaman penyaluran bantuan.');
        }

        $shelters = $service->getSheltersForUser($user);
        if ($user->isKoordinator() && $shelters->isNotEmpty()) {
            $this->shelterId = $shelters->first()->id;
        }

        $this->distributedAt = now()->format('Y-m-d\TH:i');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingShelterFilter(): void
    {
        $this->resetPage();
    }

    public function updatingItemFilter(): void
    {
        $this->resetPage();
    }

    public function updatingRecipientFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStartDate(): void
    {
        $this->resetPage();
    }

    public function updatingEndDate(): void
    {
        $this->resetPage();
    }

    public function updatedShelterId(): void
    {
        $this->itemId = '';
        $this->refugeeId = '';
        $this->refreshDuplicateWarnings();
    }

    public function updatedDistributionType(): void
    {
        if ($this->distributionType === 'item') {
            $this->aidPackageId = '';
        } else {
            $this->itemId = '';
        }
        $this->refreshDuplicateWarnings();
    }

    public function updatedItemId(): void
    {
        $this->refreshDuplicateWarnings();
    }

    public function updatedAidPackageId(): void
    {
        $this->refreshDuplicateWarnings();
    }

    public function updatedRecipientType(): void
    {
        if ($this->recipientType === 'group') {
            $this->refugeeId = '';
            $this->duplicateWarnings = [];
        } else {
            $this->refreshDuplicateWarnings();
        }
    }

    public function updatedRefugeeId(): void
    {
        $this->refreshDuplicateWarnings();
    }

    public function updatedDistributedAt(): void
    {
        $this->refreshDuplicateWarnings();
    }

    public function updatedEditRecipientType(): void
    {
        if ($this->editRecipientType === 'group') {
            $this->editRefugeeId = '';
            $this->editDuplicateWarnings = [];
        } else {
            $this->refreshEditDuplicateWarnings();
        }
    }

    public function updatedEditRefugeeId(): void
    {
        $this->refreshEditDuplicateWarnings();
    }

    private function refreshDuplicateWarnings(): void
    {
        if ($this->recipientType !== 'refugee' || ! $this->shelterId || ! $this->refugeeId) {
            $this->duplicateWarnings = [];
            return;
        }

        $service = app(DistributionService::class);
        $date = $this->distributedAt ? Carbon::parse($this->distributedAt) : now();

        $this->duplicateWarnings = $service->findSameDayDuplicates(
            (int) $this->shelterId,
            (int) $this->refugeeId,
            $this->distributionType === 'item' && $this->itemId ? (int) $this->itemId : null,
            $this->distributionType === 'package' && $this->aidPackageId ? (int) $this->aidPackageId : null,
            $date
        );
    }

    private function refreshEditDuplicateWarnings(): void
    {
        if (! $this->editDistribution || $this->editRecipientType !== 'refugee' || ! $this->editRefugeeId) {
            $this->editDuplicateWarnings = [];
            return;
        }

        $service = app(DistributionService::class);
        $this->editDuplicateWarnings = $service->findSameDayDuplicates(
            (int) $this->editDistribution->shelter_id,
            (int) $this->editRefugeeId,
            $this->editDistribution->item_id ? (int) $this->editDistribution->item_id : null,
            $this->editDistribution->aid_package_id ? (int) $this->editDistribution->aid_package_id : null,
            $this->editDistribution->distributed_at ?? now(),
            (int) $this->editDistribution->id
        );
    }

    /**
     * Modal Tambah Penyaluran (AC 1)
     */
    public function openCreateModal(DistributionService $service): void
    {
        $this->resetCreateForm($service);
        $this->showCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
        $this->photo = null;
        $this->duplicateWarnings = [];
        $this->resetErrorBag();
    }

    private function resetCreateForm(DistributionService $service): void
    {
        $shelters = $service->getSheltersForUser(Auth::user());
        $this->shelterId = $this->shelterFilter !== ''
            ? $this->shelterFilter
            : ($shelters->first()?->id ?? '');
        $this->distributionType = 'item';
        $this->itemId = '';
        $this->aidPackageId = '';
        $this->quantity = 1;
        $this->recipientType = 'refugee';
        $this->refugeeId = '';
        $this->recipientNote = '';
        $this->distributedAt = now()->format('Y-m-d\TH:i');
        $this->photo = null;
        $this->duplicateWarnings = [];
        $this->resetErrorBag();
    }

    public function saveDistribution(DistributionService $service): void
    {
        $rules = [
            'shelterId' => 'required|exists:shelters,id',
            'distributionType' => 'required|in:item,package',
            'quantity' => 'required|integer|min:1',
            'recipientType' => 'required|in:refugee,group',
            'distributedAt' => 'required|date',
            'photo' => 'nullable|image|max:2048',
        ];

        if ($this->distributionType === 'item') {
            $rules['itemId'] = 'required|exists:items,id';
        } else {
            $rules['aidPackageId'] = 'required|exists:aid_packages,id';
        }

        if ($this->recipientType === 'refugee') {
            $rules['refugeeId'] = 'required|exists:refugees,id';
            $rules['recipientNote'] = 'nullable|string|max:255';
        } else {
            $rules['recipientNote'] = 'required|string|min:3|max:255';
        }

        $this->validate($rules, [
            'shelterId.required' => 'Posko penyaluran wajib dipilih.',
            'itemId.required' => 'Barang bantuan wajib dipilih.',
            'aidPackageId.required' => 'Paket bantuan wajib dipilih.',
            'quantity.required' => 'Jumlah penyaluran wajib diisi.',
            'quantity.min' => 'Jumlah penyaluran minimal 1.',
            'refugeeId.required' => 'Kepala keluarga pengungsi wajib dipilih.',
            'recipientNote.required' => 'Keterangan kelompok penerima wajib diisi (misal: Dapur Umum).',
            'recipientNote.min' => 'Keterangan kelompok penerima minimal 3 karakter.',
            'distributedAt.required' => 'Waktu penyaluran wajib diisi.',
            'photo.image' => 'File bukti harus berupa gambar (JPG, PNG, WEBP).',
            'photo.max' => 'Ukuran foto bukti maksimal 2 MB.',
        ]);

        $user = Auth::user();
        if (! $user->canManageShelter((int) $this->shelterId)) {
            abort(403, 'Anda tidak berwenang mencatat penyaluran untuk posko ini.');
        }

        $photoPath = null;
        if ($this->photo) {
            $photoPath = $this->photo->store('distributions', 'public');
        }

        try {
            $distribution = $service->recordDistribution([
                'shelter_id' => (int) $this->shelterId,
                'item_id' => $this->distributionType === 'item' ? (int) $this->itemId : null,
                'aid_package_id' => $this->distributionType === 'package' ? (int) $this->aidPackageId : null,
                'quantity' => (int) $this->quantity,
                'refugee_id' => $this->recipientType === 'refugee' ? (int) $this->refugeeId : null,
                'recipient_note' => $this->recipientNote,
                'photo_path' => $photoPath,
                'distributed_at' => $this->distributedAt,
            ], $user);

            $label = $distribution->aidPackage?->name ?? $distribution->item?->name ?? 'Bantuan';
            $this->closeCreateModal();
            $this->notify(
                'success',
                "Penyaluran {$label} ({$distribution->quantity}) berhasil dicatat. Stok gudang berkurang sebagai mutasi keluar dan status donasi asal diperbarui (FIFO)."
            );
        } catch (AuthorizationException $e) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            abort(403, $e->getMessage());
        } catch (\InvalidArgumentException $e) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            $this->addError('quantity', $e->getMessage());
        } catch (\Exception $e) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            $this->notify('error', 'Gagal mencatat penyaluran: ' . $e->getMessage());
        }
    }

    /**
     * Modal Detail Penyaluran (AC 2)
     */
    public function openDetailModal(int $distributionId): void
    {
        $distribution = Distribution::withTrashed()
            ->with([
                'shelter.disasterEvent',
                'item',
                'aidPackage.packageItems.item',
                'refugee',
                'distributor',
                'stockMovements.stock.item',
            ])
            ->findOrFail($distributionId);

        if (! Auth::user()->canManageShelter((int) $distribution->shelter_id)) {
            abort(403, 'Anda tidak berwenang melihat detail penyaluran posko ini.');
        }

        $this->detailDistributionId = $distributionId;
        $this->detailDistribution = $distribution;
        $this->showDetailModal = true;
    }

    public function closeDetailModal(): void
    {
        $this->showDetailModal = false;
        $this->detailDistributionId = null;
        $this->detailDistribution = null;
    }

    /**
     * Modal Koreksi Penyaluran (AC 3)
     */
    public function openEditModal(int $distributionId): void
    {
        $distribution = Distribution::with(['shelter', 'item', 'aidPackage.packageItems.item', 'refugee'])
            ->findOrFail($distributionId);

        if (! Auth::user()->canManageShelter((int) $distribution->shelter_id)) {
            abort(403, 'Anda tidak berwenang mengubah penyaluran posko ini.');
        }

        if (! $distribution->canBeModifiedOrCancelled()) {
            $this->notify('error', 'Penyaluran hanya dapat dikoreksi pada hari yang sama dan belum dibatalkan.');
            return;
        }

        $this->editDistributionId = $distribution->id;
        $this->editDistribution = $distribution;
        $this->editQuantity = $distribution->quantity;
        $this->editRecipientType = $distribution->refugee_id ? 'refugee' : 'group';
        $this->editRefugeeId = $distribution->refugee_id ?? '';
        $this->editRecipientNote = $distribution->recipient_note ?? '';
        $this->editReason = '';
        $this->editPhoto = null;
        $this->resetErrorBag();
        $this->refreshEditDuplicateWarnings();

        $this->showEditModal = true;
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->editDistributionId = null;
        $this->editDistribution = null;
        $this->editQuantity = 1;
        $this->editRefugeeId = '';
        $this->editRecipientNote = '';
        $this->editReason = '';
        $this->editPhoto = null;
        $this->editDuplicateWarnings = [];
        $this->resetErrorBag();
    }

    public function updateDistribution(DistributionService $service): void
    {
        $rules = [
            'editQuantity' => 'required|integer|min:1',
            'editRecipientType' => 'required|in:refugee,group',
            'editReason' => 'nullable|string|max:255',
            'editPhoto' => 'nullable|image|max:2048',
        ];

        if ($this->editRecipientType === 'refugee') {
            $rules['editRefugeeId'] = 'required|exists:refugees,id';
            $rules['editRecipientNote'] = 'nullable|string|max:255';
        } else {
            $rules['editRecipientNote'] = 'required|string|min:3|max:255';
        }

        $this->validate($rules, [
            'editQuantity.required' => 'Jumlah penyaluran wajib diisi.',
            'editQuantity.min' => 'Jumlah penyaluran minimal 1.',
            'editRefugeeId.required' => 'Kepala keluarga pengungsi wajib dipilih.',
            'editRecipientNote.required' => 'Keterangan kelompok penerima wajib diisi.',
            'editRecipientNote.min' => 'Keterangan kelompok penerima minimal 3 karakter.',
            'editPhoto.image' => 'File bukti harus berupa gambar.',
            'editPhoto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $distributionId = $this->editDistributionId ?? $this->editDistribution?->id;
        if (! $distributionId) {
            return;
        }

        $distribution = Distribution::with(['shelter', 'item', 'aidPackage.packageItems.item'])->findOrFail($distributionId);
        $user = Auth::user();

        if (! $user->canManageShelter((int) $distribution->shelter_id)) {
            abort(403, 'Anda tidak berwenang mengubah penyaluran posko ini.');
        }

        $newPhotoPath = null;
        if ($this->editPhoto) {
            $newPhotoPath = $this->editPhoto->store('distributions', 'public');
        }

        try {
            $payload = [
                'quantity' => (int) $this->editQuantity,
                'refugee_id' => $this->editRecipientType === 'refugee' ? (int) $this->editRefugeeId : null,
                'recipient_note' => $this->editRecipientNote,
                'edit_reason' => $this->editReason,
            ];

            if ($newPhotoPath) {
                $payload['photo_path'] = $newPhotoPath;
            }

            $oldPhoto = $distribution->photo_path;
            $service->updateDistribution($distribution, $payload, $user);

            if ($newPhotoPath && $oldPhoto && Storage::disk('public')->exists($oldPhoto)) {
                Storage::disk('public')->delete($oldPhoto);
            }

            $this->closeEditModal();
            $this->notify('success', 'Catatan penyaluran berhasil dikoreksi dan stok posko disesuaikan otomatis.');
        } catch (AuthorizationException $e) {
            if ($newPhotoPath) {
                Storage::disk('public')->delete($newPhotoPath);
            }
            abort(403, $e->getMessage());
        } catch (\InvalidArgumentException $e) {
            if ($newPhotoPath) {
                Storage::disk('public')->delete($newPhotoPath);
            }
            $this->addError('editQuantity', $e->getMessage());
        } catch (\Exception $e) {
            if ($newPhotoPath) {
                Storage::disk('public')->delete($newPhotoPath);
            }
            $this->notify('error', 'Gagal mengoreksi penyaluran: ' . $e->getMessage());
        }
    }

    /**
     * Modal Pembatalan Penyaluran (AC 4)
     */
    public function openCancelModal(int $distributionId): void
    {
        $distribution = Distribution::with(['shelter', 'item', 'aidPackage', 'refugee'])
            ->findOrFail($distributionId);

        if (! Auth::user()->canManageShelter((int) $distribution->shelter_id)) {
            abort(403, 'Anda tidak berwenang membatalkan penyaluran posko ini.');
        }

        if (! $distribution->canBeModifiedOrCancelled()) {
            $this->notify('error', 'Penyaluran hanya dapat dibatalkan pada hari yang sama dan belum dibatalkan.');
            return;
        }

        $this->cancelDistributionId = $distribution->id;
        $this->cancelDistribution = $distribution;
        $this->cancelReason = '';
        $this->resetErrorBag();
        $this->showCancelModal = true;
    }

    public function closeCancelModal(): void
    {
        $this->showCancelModal = false;
        $this->cancelDistributionId = null;
        $this->cancelDistribution = null;
        $this->cancelReason = '';
        $this->resetErrorBag();
    }

    public function confirmCancel(DistributionService $service): void
    {
        $this->validate([
            'cancelReason' => 'required|string|min:5|max:255',
        ], [
            'cancelReason.required' => 'Alasan pembatalan penyaluran wajib diisi.',
            'cancelReason.min' => 'Alasan pembatalan minimal 5 karakter.',
            'cancelReason.max' => 'Alasan pembatalan maksimal 255 karakter.',
        ]);

        $distributionId = $this->cancelDistributionId ?? $this->cancelDistribution?->id;
        if (! $distributionId) {
            return;
        }

        $distribution = Distribution::with(['shelter', 'item', 'aidPackage.packageItems.item'])->findOrFail($distributionId);
        $user = Auth::user();

        if (! $user->canManageShelter((int) $distribution->shelter_id)) {
            abort(403, 'Anda tidak berwenang membatalkan penyaluran posko ini.');
        }

        try {
            $service->cancelDistribution($distribution, $this->cancelReason, $user);

            $this->closeCancelModal();
            $this->notify('success', 'Penyaluran berhasil dibatalkan. Stok gudang telah dikembalikan dan status donasi asal disesuaikan.');
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (\InvalidArgumentException $e) {
            $this->addError('cancelReason', $e->getMessage());
        } catch (\Exception $e) {
            $this->notify('error', 'Gagal membatalkan penyaluran: ' . $e->getMessage());
        }
    }

    public function notify(string $type, string $message): void
    {
        $this->notification = [
            'type' => $type,
            'message' => $message,
        ];
    }

    public function dismissNotification(): void
    {
        $this->notification = null;
    }

    public function render(DistributionService $service): View
    {
        $user = Auth::user();
        $userShelters = $service->getSheltersForUser($user);
        $userShelterIds = $userShelters->pluck('id')->toArray();

        // Query Riwayat Penyaluran
        $query = Distribution::withTrashed()
            ->with([
                'shelter',
                'item',
                'aidPackage.packageItems.item',
                'refugee',
                'distributor',
            ]);

        if (! $user->isAdmin()) {
            $query->whereIn('shelter_id', $userShelterIds);
        }

        if ($this->shelterFilter !== '') {
            $query->where('shelter_id', $this->shelterFilter);
        }

        // Filter Barang (mencakup barang satuan DAN paket bantuan yang mengandung barang tsb)
        if ($this->itemFilter !== '') {
            $filterItemId = (int) $this->itemFilter;
            $query->where(function ($q) use ($filterItemId) {
                $q->where('item_id', $filterItemId)
                    ->orWhereHas('aidPackage.packageItems', fn ($pq) => $pq->where('item_id', $filterItemId));
            });
        }

        // Filter Tipe Penerima
        if ($this->recipientFilter === 'refugee') {
            $query->whereNotNull('refugee_id');
        } elseif ($this->recipientFilter === 'group') {
            $query->whereNull('refugee_id');
        }

        // Filter Status
        if ($this->statusFilter === 'aktif') {
            $query->whereNull('deleted_at')->whereNull('cancel_reason');
        } elseif ($this->statusFilter === 'dibatalkan') {
            $query->where(function ($q) {
                $q->whereNotNull('deleted_at')->orWhereNotNull('cancel_reason');
            });
        }

        // Filter Tanggal
        if ($this->startDate !== '') {
            $query->whereDate('distributed_at', '>=', $this->startDate);
        }
        if ($this->endDate !== '') {
            $query->whereDate('distributed_at', '<=', $this->endDate);
        }

        // Pencarian Penerima / Barang / Paket / Posko
        if (trim($this->search) !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('recipient_note', 'like', $term)
                    ->orWhereHas('refugee', fn ($r) => $r->where('head_name', 'like', $term)->orWhere('nik', 'like', $term))
                    ->orWhereHas('item', fn ($i) => $i->where('name', 'like', $term))
                    ->orWhereHas('aidPackage', fn ($p) => $p->where('name', 'like', $term))
                    ->orWhereHas('shelter', fn ($s) => $s->where('name', 'like', $term));
            });
        }

        $distributions = $query->latest('distributed_at')->latest('id')->paginate(10);

        // Deteksi flag ganda hari yang sama untuk baris di halaman saat ini
        $duplicateFlags = $service->detectDuplicateFlagsForList($distributions->items());

        // KPI Summary Cards
        $statsBase = Distribution::query()->whereNull('cancel_reason');
        if (! $user->isAdmin()) {
            $statsBase->whereIn('shelter_id', $userShelterIds);
        }
        if ($this->shelterFilter !== '') {
            $statsBase->where('shelter_id', $this->shelterFilter);
        }

        $totalDistributions = (clone $statsBase)->count();
        $todayDistributions = (clone $statsBase)->whereDate('distributed_at', today())->count();
        $uniqueFamiliesServed = (clone $statsBase)->whereNotNull('refugee_id')->distinct('refugee_id')->count('refugee_id');
        $totalCancelled = Distribution::withTrashed()
            ->when(! $user->isAdmin(), fn ($q) => $q->whereIn('shelter_id', $userShelterIds))
            ->when($this->shelterFilter !== '', fn ($q) => $q->where('shelter_id', $this->shelterFilter))
            ->where(fn ($q) => $q->whereNotNull('deleted_at')->orWhereNotNull('cancel_reason'))
            ->count();

        // Data pendukung Modal Tambah
        $availableStocks = collect();
        $availableRefugees = collect();
        $stockByItemId = [];

        if ($this->shelterId !== '') {
            $availableStocks = Stock::with('item')
                ->where('shelter_id', (int) $this->shelterId)
                ->where('quantity', '>', 0)
                ->orderBy('quantity', 'desc')
                ->get();

            $stockByItemId = $availableStocks->pluck('quantity', 'item_id')->toArray();

            $availableRefugees = Refugee::where('shelter_id', (int) $this->shelterId)
                ->whereIn('status', ['di_posko', 'pindah'])
                ->orderBy('head_name')
                ->get();
        }

        $editRefugees = collect();
        if ($this->editDistribution) {
            $editRefugees = Refugee::where('shelter_id', (int) $this->editDistribution->shelter_id)
                ->whereIn('status', ['di_posko', 'pindah'])
                ->orderBy('head_name')
                ->get();
        }

        $availablePackages = AidPackage::with('packageItems.item')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $selectedPackagePreview = null;
        if ($this->distributionType === 'package' && $this->aidPackageId) {
            $selectedPackagePreview = $availablePackages->firstWhere('id', (int) $this->aidPackageId);
        }

        $items = Item::orderBy('name')->get();

        return view('livewire.admin.distribution-management', [
            'distributions' => $distributions,
            'duplicateFlags' => $duplicateFlags,
            'userShelters' => $userShelters,
            'items' => $items,
            'availableStocks' => $availableStocks,
            'stockByItemId' => $stockByItemId,
            'availableRefugees' => $availableRefugees,
            'editRefugees' => $editRefugees,
            'availablePackages' => $availablePackages,
            'selectedPackagePreview' => $selectedPackagePreview,
            'stats' => [
                'total' => $totalDistributions,
                'today' => $todayDistributions,
                'families' => $uniqueFamiliesServed,
                'cancelled' => $totalCancelled,
            ],
        ]);
    }
}
