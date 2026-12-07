<?php

namespace App\Livewire\Warning;

use App\Models\EarlyWarning;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Detail peringatan dini untuk warga dan pengunjung: instruksi, area sasaran
 * di peta, dan tombol menuju posko terdekat (PBI-02 AC 2).
 */
#[Layout('layouts.public')]
#[Title('Detail Peringatan Dini')]
class PublicWarning extends Component
{
    #[Locked]
    public int $warningId;

    public function mount(EarlyWarning $warning): void
    {
        $this->warningId = $warning->id;
    }

    public function render()
    {
        // AC 4: peringatan draf, dicabut, atau kedaluwarsa tidak tampil ke warga.
        $warning = EarlyWarning::query()
            ->currentlyActive()
            ->with('disasterEvent')
            ->findOrFail($this->warningId);

        return view('livewire.warning.public-warning', [
            'warning' => $warning,
        ]);
    }
}
