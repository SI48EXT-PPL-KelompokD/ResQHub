<?php

use App\Support\RegencyCoordinates;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Isi koordinat domisili untuk profil lama yang dibuat sebelum form
     * menyimpan titik wilayah. Sumber titik: pusat kabupaten/kota pengguna.
     */
    public function up(): void
    {
        $profiles = DB::table('volunteer_profiles')
            ->join('users', 'users.id', '=', 'volunteer_profiles.user_id')
            ->whereNull('volunteer_profiles.domicile_lat')
            ->whereNull('volunteer_profiles.domicile_lng')
            ->select('volunteer_profiles.id', 'users.regency')
            ->get();

        foreach ($profiles as $profile) {
            $center = RegencyCoordinates::for($profile->regency);

            if ($center === null) {
                continue;
            }

            DB::table('volunteer_profiles')
                ->where('id', $profile->id)
                ->update([
                    'domicile_lat' => $center['lat'],
                    'domicile_lng' => $center['lng'],
                ]);
        }
    }

    public function down(): void
    {
        // Data koordinat hasil backfill tidak dikosongkan lagi.
    }
};
