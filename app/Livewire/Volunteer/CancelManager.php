<?php

namespace App\Livewire\Volunteer;

use App\Models\TaskAssignment;
use App\Models\VolunteerTask;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class CancelManager extends Component
{
    public function render()
    {
        return '';
    }

    public function mount(): void
    {
        //
    }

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

    public string $notification = null;

    public string $notificationType = 'success';

    public function mount(): void
    {
        //
    }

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

        DB::transaction(function () use ($task, $reason) {
            $fresh = VolunteerTask::whereKey($task->id)->first();

            if (! $fresh || $fresh->status !== 'terbuka') {
                return;
            }

            $fresh->update([
                'status' => 'dibatalkan',
                'cancel_reason' => $reason,
            ]);

            $assignments = $fresh->assignments()
                ->with('volunteerProfile.user')
                ->get();

            foreach ($assignments as $assignment) {
                if (! in_array($assignment->status, ['ditawarkan', 'diterima'], true)) {
                    continue;
                }

                $assignment->update([
                    'status' => 'ditolak',
                    'reject_reason' => 'Tugas dibatalkan: '.$reason,
                ]);
            }

            $assignments
                ->each(fn (TaskAssignment $assignment) => $assignment->volunteerProfile?->user?->notify(new \App\Notifications\TaskUpdated($fresh)));
        });

        $this->dismissCancelModal();
        $this->notify("Tugas \"{$task->title}\" dibatalkan. Seluruh penawaran ikut dibatalkan dan relawan menerima notifikasi.");
        $this->closePanel();
    }

    public function isCoordinator(): bool
    {
        $user = auth()->user();

        return $user->isKoordinator() || $user->isAdmin();
    }
}