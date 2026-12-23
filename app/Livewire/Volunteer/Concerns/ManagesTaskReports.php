<?php

namespace App\Livewire\Volunteer\Concerns;

use App\Models\TaskReport;
use App\Models\VolunteerTask;
use App\Services\TaskReportService;
use App\Support\GeoDistance;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

trait ManagesTaskReports
{
    // Laporan pelaksanaan tugas
    public const REPORT_TYPES = [
        'checkin' => 'Check-in',
        'progres' => 'Progres',
        'selesai' => 'Selesai',
    ];

    public bool $showReportModal = false;

    public ?int $reportTaskId = null;

    public ?int $editingReportId = null;

    public string $reportType = 'progres';

    public string $reportNote = '';

    public $reportLat = '';

    public $reportLng = '';

    public array $reportPhotos = [];

    /** @var list<string> */
    public array $reportExistingPhotos = [];

    public bool $showDeleteReportModal = false;

    public ?int $deletingReportId = null;

    public string $deletingReportLabel = '';

    public function openReportModal(int $taskId, string $type = 'checkin'): void
    {
        $assignment = $this->myAssignmentForTask($taskId);

        if (! $assignment || $assignment->status !== 'diterima') {
            $this->notify('Laporan hanya dapat dibuat setelah Anda menerima tawaran tugas.', 'error');

            return;
        }

        $this->resetValidation();
        $this->showReportModal = true;
        $this->editingReportId = null;
        $this->reportTaskId = $taskId;
        $this->reportType = array_key_exists($type, self::REPORT_TYPES) ? $type : 'progres';
        $this->reportNote = '';
        $this->reportLat = '';
        $this->reportLng = '';
        $this->reportPhotos = [];
        $this->reportExistingPhotos = [];
    }

    public function editReport(int $reportId): void
    {
        $report = $this->ownReport($reportId);

        if (! $report) {
            return;
        }

        if ($report->isConfirmed()) {
            $this->notify('Laporan yang sudah dikonfirmasi koordinator tidak dapat diubah.', 'error');

            return;
        }

        $this->resetValidation();
        $this->showReportModal = true;
        $this->editingReportId = $report->id;
        $this->reportTaskId = $report->assignment?->volunteer_task_id;
        $this->reportType = $report->type;
        $this->reportNote = (string) $report->note;
        $this->reportLat = $report->lat !== null ? (string) $report->lat : '';
        $this->reportLng = $report->lng !== null ? (string) $report->lng : '';
        $this->reportPhotos = [];
        $this->reportExistingPhotos = array_values(array_filter(
            $report->photoPaths(),
            fn (string $path) => Storage::disk('public')->exists($path)
        ));
    }

    public function removeExistingReportPhoto(string $path): void
    {
        $this->reportExistingPhotos = array_values(array_filter(
            $this->reportExistingPhotos,
            fn (string $existing) => $existing !== $path
        ));
    }

    public function removeNewReportPhoto(int $index): void
    {
        if (array_key_exists($index, $this->reportPhotos)) {
            unset($this->reportPhotos[$index]);
            $this->reportPhotos = array_values($this->reportPhotos);
        }
    }

    public function closeReportModal(): void
    {
        $this->showReportModal = false;
        $this->editingReportId = null;
        $this->reportTaskId = null;
        $this->reportNote = '';
        $this->reportLat = '';
        $this->reportLng = '';
        $this->reportPhotos = [];
        $this->reportExistingPhotos = [];
        $this->resetValidation();
    }

    public function saveReport(): void
    {
        $assignment = $this->reportTaskId ? $this->myAssignmentForTask($this->reportTaskId) : null;

        if (! $assignment || $assignment->status !== 'diterima') {
            $this->notify('Laporan hanya dapat dibuat untuk tugas yang sudah Anda terima.', 'error');

            return;
        }

        $task = $assignment->volunteerTask;

        if (! $task || ! in_array($task->status, ['terbuka', 'berjalan'], true)) {
            $this->notify('Tugas ini sudah tidak aktif sehingga laporan tidak dapat dikirim.', 'error');

            return;
        }

        $this->validateReport();

        try {
            $report = app(TaskReportService::class)->create($assignment, [
                'type' => $this->reportType,
                'note' => $this->reportNote,
                'lat' => $this->reportLat,
                'lng' => $this->reportLng,
            ], $this->reportPhotos);
        } catch (ValidationException $exception) {
            $this->notify($exception->errors()['report'][0] ?? 'Tugas sudah tidak aktif.', 'error');

            return;
        }

        $distance = $report->distanceFromTaskMeters();
        $warning = $this->reportType === 'checkin' && $distance !== null && $distance > 1000;

        $this->closeReportModal();

        if ($warning) {
            $this->notify('Check-in tersimpan. Perhatian: lokasi Anda sekitar '.GeoDistance::formatMeters($distance).' dari titik tugas (lebih dari 1 km).', 'warning');
        } else {
            $this->notify('Laporan '.$report->typeLabel().' berhasil dikirim dan menunggu konfirmasi koordinator.');
        }
    }

    public function updateReport(): void
    {
        $report = $this->editingReportId ? $this->ownReport($this->editingReportId) : null;

        if (! $report) {
            $this->notify('Laporan tidak ditemukan.', 'error');

            return;
        }

        if ($report->isConfirmed()) {
            $this->notify('Laporan yang sudah dikonfirmasi koordinator tidak dapat diubah.', 'error');

            return;
        }

        $this->validateReport();

        try {
            app(TaskReportService::class)->update($report, [
                'type' => $this->reportType,
                'note' => $this->reportNote,
                'lat' => $this->reportLat,
                'lng' => $this->reportLng,
            ], $this->reportPhotos, $this->reportExistingPhotos);
        } catch (ValidationException $exception) {
            $this->notify($exception->errors()['report'][0] ?? 'Tugas sudah tidak aktif.', 'error');

            return;
        }

        $report->refresh();
        $this->closeReportModal();
        $this->notify('Laporan '.$report->typeLabel().' berhasil diperbarui.');
    }

    public function requestDeleteReport(int $reportId): void
    {
        $report = $this->ownReport($reportId);

        if (! $report) {
            return;
        }

        if ($report->isConfirmed()) {
            $this->notify('Laporan yang sudah dikonfirmasi koordinator tidak dapat dihapus.', 'error');

            return;
        }

        $this->deletingReportId = $report->id;
        $this->deletingReportLabel = $report->typeLabel().' · '.$report->created_at?->format('H.i');
        $this->showDeleteReportModal = true;
    }

    public function dismissDeleteReportModal(): void
    {
        $this->showDeleteReportModal = false;
        $this->deletingReportId = null;
        $this->deletingReportLabel = '';
    }

    public function confirmDeleteReport(): void
    {
        if (! $this->deletingReportId) {
            return;
        }

        $this->deleteReport($this->deletingReportId);
        $this->dismissDeleteReportModal();
    }

    public function deleteReport(int $reportId): void
    {
        $report = $this->ownReport($reportId);

        if (! $report) {
            return;
        }

        if ($report->isConfirmed()) {
            $this->notify('Laporan yang sudah dikonfirmasi koordinator tidak dapat dihapus.', 'error');

            return;
        }

        try {
            app(TaskReportService::class)->delete($report);
        } catch (ValidationException $exception) {
            $this->notify($exception->errors()['report'][0] ?? 'Tugas sudah tidak aktif.', 'error');

            return;
        }

        $this->notify('Laporan '.$report->typeLabel().' berhasil dihapus.');
    }

    public function confirmReport(int $reportId): void
    {
        if (! $this->isCoordinator()) {
            return;
        }

        $report = TaskReport::find($reportId);

        if (! $report) {
            return;
        }

        if ($report->isConfirmed()) {
            $this->notify('Laporan ini sudah dikonfirmasi.', 'error');

            return;
        }

        $task = app(TaskReportService::class)->confirm($report, $this->currentUser());

        if ($task) {
            $this->detailId = $task->id;
            $this->notify("Laporan {$report->typeLabel()} dikonfirmasi. Seluruh relawan sudah menyelesaikan tugas, status tugas \"{$task->title}\" menjadi Selesai.");

            return;
        }

        $this->notify('Laporan '.$report->typeLabel().' dikonfirmasi.');
    }

    private function validateReport(): void
    {
        $this->reportLat = $this->reportLat === '' ? null : $this->reportLat;
        $this->reportLng = $this->reportLng === '' ? null : $this->reportLng;

        $remainingSlots = max(0, 3 - count($this->reportExistingPhotos));

        $rules = [
            'reportType' => ['required', Rule::in(array_keys(self::REPORT_TYPES))],
            'reportNote' => [in_array($this->reportType, ['progres', 'selesai'], true) ? 'required' : 'nullable', 'string', 'max:1000'],
            'reportLat' => ['nullable', 'numeric', 'between:-90,90'],
            'reportLng' => ['nullable', 'numeric', 'between:-180,180'],
            'reportPhotos' => ['array', 'max:'.$remainingSlots],
            'reportPhotos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        $this->validate($rules, [
            'reportType.required' => 'Jenis laporan wajib dipilih.',
            'reportNote.required' => 'Catatan laporan wajib diisi untuk progres atau selesai.',
            'reportPhotos.max' => 'Foto maksimal 3.',
            'reportPhotos.*.image' => 'Foto harus berupa gambar.',
            'reportPhotos.*.max' => 'Ukuran setiap foto maksimal 2 MB.',
        ]);
    }

    private function ownReport(int $reportId): ?TaskReport
    {
        $profileId = $this->currentUser()->volunteerProfile?->id;

        if (! $profileId) {
            return null;
        }

        return TaskReport::with('assignment.volunteerTask')
            ->where('id', $reportId)
            ->whereHas('assignment', fn ($query) => $query->where('volunteer_profile_id', $profileId))
            ->first();
    }

    /**
     * Linimasa laporan pelaksanaan. Relawan hanya melihat laporannya sendiri,
     * koordinator melihat seluruh laporan relawan pada tugas tersebut.
     *
     * @return Collection<int, TaskReport>
     */
    public function taskReports(int $taskId): Collection
    {
        $profileId = $this->isCoordinator() ? null : ($this->currentUser()->volunteerProfile?->id ?? 0);

        return app(TaskReportService::class)->timeline($taskId, $profileId);
    }

    public function reportDistanceMeters(): ?float
    {
        if (! $this->reportTaskId || ! is_numeric($this->reportLat) || ! is_numeric($this->reportLng)) {
            return null;
        }

        $task = VolunteerTask::find($this->reportTaskId);

        if (! $task || $task->lat === null || $task->lng === null) {
            return null;
        }

        return GeoDistance::meters(
            (float) $this->reportLat,
            (float) $this->reportLng,
            (float) $task->lat,
            (float) $task->lng,
        );
    }
}
