<?php

namespace App\Livewire\Admin;

use App\Models\Distribution;
use App\Services\DistributionService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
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

    public array $filters = [
        'search' => '',
        'shelter' => '',
        'item' => '',
        'recipient' => '',
        'status' => 'all',
        'start_date' => '',
        'end_date' => '',
    ];

    public string $activeModal = ''; // '', 'create', 'detail', 'edit', 'cancel'

    public ?Distribution $activeDistribution = null;

    public ?array $notification = null;

    public array $createForm = [
        'shelter_id' => '',
        'distribution_type' => 'item',
        'item_id' => '',
        'aid_package_id' => '',
        'quantity' => 1,
        'recipient_type' => 'refugee',
        'refugee_id' => '',
        'recipient_note' => '',
        'distributed_at' => '',
    ];

    public $photo = null;

    public array $duplicateWarnings = [];

    public array $editForm = [
        'id' => null,
        'quantity' => 1,
        'recipient_type' => 'refugee',
        'refugee_id' => '',
        'recipient_note' => '',
        'reason' => '',
    ];

    public $editPhoto = null;

    public array $editDuplicateWarnings = [];

    public string $cancelReason = '';

    public function mount(DistributionService $service): void
    {
        $user = Auth::user();
        if (! $user || (! $user->isAdmin() && ! $user->isKoordinator())) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang mengakses halaman penyaluran bantuan.');
        }

        $shelters = $service->getSheltersForUser($user);
        if ($user->isKoordinator() && $shelters->isNotEmpty()) {
            $this->createForm['shelter_id'] = $shelters->first()->id;
        }

        $this->createForm['distributed_at'] = now()->format('Y-m-d\TH:i');
    }

    public function updatingFilters(): void
    {
        $this->resetPage();
    }

    public function updatedCreateForm(mixed $value, string $key): void
    {
        if ($key === 'shelter_id') {
            $this->createForm['item_id'] = '';
            $this->createForm['refugee_id'] = '';
        } elseif ($key === 'distribution_type') {
            $clearKey = $value === 'item' ? 'aid_package_id' : 'item_id';
            $this->createForm[$clearKey] = '';
        } elseif ($key === 'recipient_type' && $value === 'group') {
            $this->createForm['refugee_id'] = '';
        }

        $this->refreshDuplicateWarnings();
    }

    public function updatedEditForm(mixed $value, string $key): void
    {
        if ($key === 'recipient_type' && $value === 'group') {
            $this->editForm['refugee_id'] = '';
        }

        $this->refreshEditDuplicateWarnings();
    }

    public function openCreateModal(DistributionService $service): void
    {
        $shelters = $service->getSheltersForUser(Auth::user());
        $defaultShelter = $this->filters['shelter'] !== '' ? $this->filters['shelter'] : ($shelters->first()?->id ?? '');

        $this->createForm = [
            'shelter_id' => $defaultShelter,
            'distribution_type' => 'item',
            'item_id' => '',
            'aid_package_id' => '',
            'quantity' => 1,
            'recipient_type' => 'refugee',
            'refugee_id' => '',
            'recipient_note' => '',
            'distributed_at' => now()->format('Y-m-d\TH:i'),
        ];
        $this->photo = null;
        $this->duplicateWarnings = [];
        $this->resetErrorBag();
        $this->activeModal = 'create';
    }

    public function closeModal(): void
    {
        $this->activeModal = '';
        $this->activeDistribution = null;
        $this->photo = null;
        $this->editPhoto = null;
        $this->duplicateWarnings = [];
        $this->editDuplicateWarnings = [];
        $this->cancelReason = '';
        $this->resetErrorBag();
    }

    public function saveDistribution(DistributionService $service): void
    {
        $this->validateCreateForm();
        $user = Auth::user();

        if (! $user->canManageShelter((int) $this->createForm['shelter_id'])) {
            abort(403, 'Anda tidak berwenang mencatat penyaluran untuk posko ini.');
        }

        try {
            $distribution = $service->storeWithUpload($this->buildCreatePayload(), $this->photo, $user);
            $label = $distribution->aidPackage?->name ?? $distribution->item?->name ?? 'Bantuan';

            $this->closeModal();
            $this->notify('success', "Penyaluran {$label} ({$distribution->quantity}) berhasil dicatat. Stok gudang berkurang sebagai mutasi keluar dan status donasi asal diperbarui (FIFO).");
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (InvalidArgumentException $e) {
            $this->addError('createForm.quantity', $e->getMessage());
        } catch (\Throwable $e) {
            $this->notify('error', 'Gagal mencatat penyaluran: '.$e->getMessage());
        }
    }

    public function openDetailModal(int $distributionId): void
    {
        $this->activeDistribution = $this->findAuthorizedDistribution(
            $distributionId,
            'melihat detail',
            ['shelter.disasterEvent', 'item', 'aidPackage.packageItems.item', 'refugee', 'distributor', 'stockMovements.stock.item'],
            true
        );
        $this->activeModal = 'detail';
    }

    public function openEditModal(int $distributionId): void
    {
        $distribution = $this->findAuthorizedDistribution($distributionId, 'mengubah', ['shelter', 'item', 'aidPackage.packageItems.item', 'refugee']);

        if (! $distribution->canBeModifiedOrCancelled()) {
            $this->notify('error', 'Penyaluran hanya dapat dikoreksi pada hari yang sama dan belum dibatalkan.');

            return;
        }

        $this->activeDistribution = $distribution;
        $this->editForm = [
            'id' => $distribution->id,
            'quantity' => $distribution->quantity,
            'recipient_type' => $distribution->refugee_id ? 'refugee' : 'group',
            'refugee_id' => $distribution->refugee_id ?? '',
            'recipient_note' => $distribution->recipient_note ?? '',
            'reason' => '',
        ];
        $this->editPhoto = null;
        $this->resetErrorBag();
        $this->refreshEditDuplicateWarnings();
        $this->activeModal = 'edit';
    }

    public function updateDistribution(DistributionService $service): void
    {
        $this->validateEditForm();

        $distributionId = $this->editForm['id'] ?? $this->activeDistribution?->id;
        if (! $distributionId) {
            return;
        }

        $distribution = $this->findAuthorizedDistribution((int) $distributionId, 'mengubah', ['shelter', 'item', 'aidPackage.packageItems.item']);

        try {
            $service->updateWithUpload($distribution, $this->buildEditPayload(), $this->editPhoto, Auth::user());
            $this->closeModal();
            $this->notify('success', 'Catatan penyaluran berhasil dikoreksi dan stok posko disesuaikan otomatis.');
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (InvalidArgumentException $e) {
            $this->addError('editForm.quantity', $e->getMessage());
        } catch (\Throwable $e) {
            $this->notify('error', 'Gagal mengoreksi penyaluran: '.$e->getMessage());
        }
    }

    public function openCancelModal(int $distributionId): void
    {
        $distribution = $this->findAuthorizedDistribution($distributionId, 'membatalkan', ['shelter', 'item', 'aidPackage', 'refugee']);

        if (! $distribution->canBeModifiedOrCancelled()) {
            $this->notify('error', 'Penyaluran hanya dapat dibatalkan pada hari yang sama dan belum dibatalkan.');

            return;
        }

        $this->activeDistribution = $distribution;
        $this->cancelReason = '';
        $this->resetErrorBag();
        $this->activeModal = 'cancel';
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

        $distribution = $this->activeDistribution;
        if (! $distribution) {
            return;
        }

        $distribution = $this->findAuthorizedDistribution($distribution->id, 'membatalkan', ['shelter', 'item', 'aidPackage.packageItems.item']);

        try {
            $service->cancelDistribution($distribution, $this->cancelReason, Auth::user());
            $this->closeModal();
            $this->notify('success', 'Penyaluran berhasil dibatalkan. Stok gudang telah dikembalikan dan status donasi asal disesuaikan.');
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (InvalidArgumentException $e) {
            $this->addError('cancelReason', $e->getMessage());
        } catch (\Throwable $e) {
            $this->notify('error', 'Gagal membatalkan penyaluran: '.$e->getMessage());
        }
    }

    public function dismissNotification(): void
    {
        $this->notification = null;
    }

    public function render(DistributionService $service): View
    {
        $user = Auth::user();
        $distributions = $service->getFilteredDistributions($user, $this->filters);
        $editTarget = $this->activeModal === 'edit' ? $this->activeDistribution : null;
        $options = $service->getModalOptions(
            $this->createForm['shelter_id'] !== '' ? (int) $this->createForm['shelter_id'] : null,
            $this->createForm['distribution_type'] === 'package' && $this->createForm['aid_package_id'] ? (int) $this->createForm['aid_package_id'] : null,
            $editTarget
        );

        return view('livewire.admin.distribution-management', [
            'distributions' => $distributions,
            'duplicateFlags' => $service->detectDuplicateFlagsForList($distributions->items()),
            'userShelters' => $service->getSheltersForUser($user),
            'stats' => $service->getSummaryStats($user, (string) ($this->filters['shelter'] ?? '')),
            ...$options,
        ]);
    }

    private function findAuthorizedDistribution(int $id, string $verb, array $relations = [], bool $withTrashed = false): Distribution
    {
        $query = $withTrashed ? Distribution::withTrashed() : Distribution::query();
        $distribution = $query->with($relations)->findOrFail($id);

        if (! Auth::user()->canManageShelter((int) $distribution->shelter_id)) {
            abort(403, "Anda tidak berwenang {$verb} penyaluran posko ini.");
        }

        return $distribution;
    }

    private function refreshDuplicateWarnings(): void
    {
        if ($this->createForm['recipient_type'] !== 'refugee' || ! $this->createForm['shelter_id'] || ! $this->createForm['refugee_id']) {
            $this->duplicateWarnings = [];

            return;
        }

        $date = $this->createForm['distributed_at'] ? Carbon::parse($this->createForm['distributed_at']) : now();
        $this->duplicateWarnings = app(DistributionService::class)->findSameDayDuplicates(
            (int) $this->createForm['shelter_id'],
            (int) $this->createForm['refugee_id'],
            $this->createForm['distribution_type'] === 'item' && $this->createForm['item_id'] ? (int) $this->createForm['item_id'] : null,
            $this->createForm['distribution_type'] === 'package' && $this->createForm['aid_package_id'] ? (int) $this->createForm['aid_package_id'] : null,
            $date
        );
    }

    private function refreshEditDuplicateWarnings(): void
    {
        if (! $this->activeDistribution || $this->editForm['recipient_type'] !== 'refugee' || ! $this->editForm['refugee_id']) {
            $this->editDuplicateWarnings = [];

            return;
        }

        $this->editDuplicateWarnings = app(DistributionService::class)->findSameDayDuplicates(
            (int) $this->activeDistribution->shelter_id,
            (int) $this->editForm['refugee_id'],
            $this->activeDistribution->item_id ? (int) $this->activeDistribution->item_id : null,
            $this->activeDistribution->aid_package_id ? (int) $this->activeDistribution->aid_package_id : null,
            $this->activeDistribution->distributed_at ?? now(),
            (int) $this->activeDistribution->id
        );
    }

    private function validateCreateForm(): void
    {
        $isItem = $this->createForm['distribution_type'] === 'item';
        $isRefugee = $this->createForm['recipient_type'] === 'refugee';

        $this->validate([
            'createForm.shelter_id' => 'required|exists:shelters,id',
            'createForm.distribution_type' => 'required|in:item,package',
            'createForm.item_id' => $isItem ? 'required|exists:items,id' : 'nullable',
            'createForm.aid_package_id' => ! $isItem ? 'required|exists:aid_packages,id' : 'nullable',
            'createForm.quantity' => 'required|integer|min:1',
            'createForm.recipient_type' => 'required|in:refugee,group',
            'createForm.refugee_id' => $isRefugee ? 'required|exists:refugees,id' : 'nullable',
            'createForm.recipient_note' => $isRefugee ? 'nullable|string|max:255' : 'required|string|min:3|max:255',
            'createForm.distributed_at' => 'required|date',
            'photo' => 'nullable|image|max:2048',
        ], [
            'createForm.shelter_id.required' => 'Posko penyaluran wajib dipilih.',
            'createForm.item_id.required' => 'Barang bantuan wajib dipilih.',
            'createForm.aid_package_id.required' => 'Paket bantuan wajib dipilih.',
            'createForm.quantity.required' => 'Jumlah penyaluran wajib diisi.',
            'createForm.quantity.min' => 'Jumlah penyaluran minimal 1.',
            'createForm.refugee_id.required' => 'Kepala keluarga pengungsi wajib dipilih.',
            'createForm.recipient_note.required' => 'Keterangan kelompok penerima wajib diisi (misal: Dapur Umum).',
            'createForm.recipient_note.min' => 'Keterangan kelompok penerima minimal 3 karakter.',
            'createForm.distributed_at.required' => 'Waktu penyaluran wajib diisi.',
            'photo.image' => 'File bukti harus berupa gambar (JPG, PNG, WEBP).',
            'photo.max' => 'Ukuran foto bukti maksimal 2 MB.',
        ]);
    }

    private function validateEditForm(): void
    {
        $isRefugee = $this->editForm['recipient_type'] === 'refugee';

        $this->validate([
            'editForm.quantity' => 'required|integer|min:1',
            'editForm.recipient_type' => 'required|in:refugee,group',
            'editForm.refugee_id' => $isRefugee ? 'required|exists:refugees,id' : 'nullable',
            'editForm.recipient_note' => $isRefugee ? 'nullable|string|max:255' : 'required|string|min:3|max:255',
            'editForm.reason' => 'nullable|string|max:255',
            'editPhoto' => 'nullable|image|max:2048',
        ], [
            'editForm.quantity.required' => 'Jumlah penyaluran wajib diisi.',
            'editForm.quantity.min' => 'Jumlah penyaluran minimal 1.',
            'editForm.refugee_id.required' => 'Kepala keluarga pengungsi wajib dipilih.',
            'editForm.recipient_note.required' => 'Keterangan kelompok penerima wajib diisi.',
            'editForm.recipient_note.min' => 'Keterangan kelompok penerima minimal 3 karakter.',
            'editPhoto.image' => 'File bukti harus berupa gambar.',
            'editPhoto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);
    }

    private function buildCreatePayload(): array
    {
        return [
            'shelter_id' => (int) $this->createForm['shelter_id'],
            'item_id' => $this->createForm['distribution_type'] === 'item' ? (int) $this->createForm['item_id'] : null,
            'aid_package_id' => $this->createForm['distribution_type'] === 'package' ? (int) $this->createForm['aid_package_id'] : null,
            'quantity' => (int) $this->createForm['quantity'],
            'refugee_id' => $this->createForm['recipient_type'] === 'refugee' ? (int) $this->createForm['refugee_id'] : null,
            'recipient_note' => $this->createForm['recipient_note'],
            'distributed_at' => $this->createForm['distributed_at'],
        ];
    }

    private function buildEditPayload(): array
    {
        return [
            'quantity' => (int) $this->editForm['quantity'],
            'refugee_id' => $this->editForm['recipient_type'] === 'refugee' ? (int) $this->editForm['refugee_id'] : null,
            'recipient_note' => $this->editForm['recipient_note'],
            'edit_reason' => $this->editForm['reason'],
        ];
    }

    private function notify(string $type, string $message): void
    {
        $this->notification = ['type' => $type, 'message' => $message];
    }
}
