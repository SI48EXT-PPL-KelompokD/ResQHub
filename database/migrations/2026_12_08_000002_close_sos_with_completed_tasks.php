<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tutup SOS yang seluruh tugasnya sudah selesai/dibatalkan.
     * Mencegah SOS lama muncul lagi di pilihan "buat tugas dari SOS".
     */
    public function up(): void
    {
        $ids = DB::table('sos_requests')
            ->whereIn('status', ['baru', 'ditangani'])
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('volunteer_tasks')
                    ->whereColumn('volunteer_tasks.sos_request_id', 'sos_requests.id')
                    ->where('volunteer_tasks.status', 'selesai');
            })
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('volunteer_tasks')
                    ->whereColumn('volunteer_tasks.sos_request_id', 'sos_requests.id')
                    ->whereIn('volunteer_tasks.status', ['terbuka', 'berjalan']);
            })
            ->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        DB::table('sos_requests')
            ->whereIn('id', $ids)
            ->update(['status' => 'selesai', 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Status SOS yang sudah ditutup tidak dibuka kembali.
    }
};
