<?php

namespace App\Livewire\Volunteer\Concerns;

use App\Models\VolunteerTask;
use App\Services\TaskCancellationService;

trait ManagesTaskCancellation
{
    // Pembatalan tugas
    public const CANCEL_REASONS = [
        'Warga sudah dievakuasi tim SAR',
        'Kebutuhan sudah tertangani',
        'Posko sudah ditutup',
        'Jadwal bertabrakan dengan tugas lain',
        'Data tugas tidak valid',
    ];

    public bool $showCancelModal = false;

    public ?int $cancelTaskId = null;

    public ?string $cancelTaskTitle = null;

    public string $cancelReason = '';

    public string $cancelReasonOther = '';

    public function requestCancel(int $taskId): void
    {
        if (! $this->isCoordinator()) {
            return;
        }

        $task = VolunteerTask::find($taskId);

        if (! $task || $task->status !== 'terbuka') {
            $this->notify('Hanya tugas yang belum berjalan yang dapat dibatalkan.', 'error');

            return;
        }

        $this->cancelTaskId = $task->id;
        $this->cancelTaskTitle = $task->title;
        $this->cancelReason = '';
        $this->cancelReasonOther = '';
        $this->showCancelModal = true;
        $this->resetValidation();
    }

    public function dismissCancelModal(): void
    {
        $this->showCancelModal = false;
        $this->cancelTaskId = null;
        $this->cancelTaskTitle = null;
        $this->cancelReason = '';
        $this->cancelReasonOther = '';
        $this->resetValidation();
    }

    public function cancelTask(int $taskId): void
    {
        if (! $this->isCoordinator()) {
            return;
        }

        if ($this->cancelTaskId !== $taskId) {
            $this->requestCancel($taskId);

            return;
        }

        $this->validateCancellationReason();

        $task = VolunteerTask::findOrFail($taskId);

        if ($task->status !== 'terbuka') {
            $this->notify('Tugas yang sudah berjalan atau selesai tidak dapat dibatalkan.', 'error');
            $this->dismissCancelModal();

            return;
        }

        $reason = $this->cancelReason === 'lainnya'
            ? trim($this->cancelReasonOther)
            : trim($this->cancelReason);

        if ($reason === '') {
            $this->addError('cancelReason', 'Alasan pembatalan wajib dipilih.');

            return;
        }

        app(TaskCancellationService::class)->cancel($task, $reason);

        $this->dismissCancelModal();
        $this->notify("Tugas \"{$task->title}\" dibatalkan. Seluruh penawaran ikut dibatalkan dan relawan menerima notifikasi.");
        $this->closePanel();
    }

    private function validateCancellationReason(): void
    {
        $this->validate([
            'cancelReason' => ['required', 'string', 'in:'.implode(',', self::CANCEL_REASONS).',lainnya'],
            'cancelReasonOther' => ['nullable', 'string', 'min:5', 'max:200', 'required_if:cancelReason,lainnya'],
        ], [
            'cancelReason.required' => 'Alasan pembatalan wajib dipilih.',
            'cancelReason.in' => 'Alasan pembatalan tidak valid.',
            'cancelReasonOther.required_if' => 'Tulis alasan pembatalan lainnya.',
            'cancelReasonOther.min' => 'Alasan pembatalan minimal 5 karakter.',
            'cancelReasonOther.max' => 'Alasan pembatalan maksimal 200 karakter.',
        ]);
    }
}
