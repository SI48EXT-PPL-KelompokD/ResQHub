<?php

namespace App\Livewire\Warning;

use App\Services\EarlyWarningService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Daftar peringatan dini yang sedang berlaku untuk warga dan pengunjung (PBI-02 AC 2).
 * Peringatan draf, dicabut, atau kedaluwarsa tidak pernah tampil di sini (AC 4).
 */
#[Layout('layouts.public')]
#[Title('Peringatan Dini Aktif')]
class ActiveWarnings extends Component
{
    public function render(EarlyWarningService $service)
    {
        $user = auth()->user();

        return view('livewire.warning.active-warnings', [
            'warnings' => $service->activeForUser($user),
            'regency' => $user?->isWarga() && filled($user->regency) ? $user->regency : null,
        ]);
    }
}
