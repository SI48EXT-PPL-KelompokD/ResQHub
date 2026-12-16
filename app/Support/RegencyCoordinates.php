<?php

namespace App\Support;

/**
 * Titik pusat kabupaten/kota di Jawa Barat.
 * Dipakai untuk menurunkan koordinat domisili saat pengguna hanya memilih
 * wilayah (tanpa mengambil titik GPS).
 */
class RegencyCoordinates
{
    /** @var array<string, array{0: float, 1: float}> pasangan [latitude, longitude] */
    private const CENTERS = [
        'Kabupaten Bandung' => [-7.0060, 107.5180],
        'Kabupaten Bandung Barat' => [-6.8310, 107.4990],
        'Kota Bandung' => [-6.9175, 107.6191],
        'Kota Cimahi' => [-6.8730, 107.5425],
        'Kabupaten Sumedang' => [-6.8380, 107.9270],
        'Kabupaten Garut' => [-7.2140, 107.9020],
        'Kabupaten Subang' => [-6.5710, 107.7580],
        'Kabupaten Purwakarta' => [-6.5570, 107.4430],
        'Kabupaten Karawang' => [-6.3010, 107.3070],
        'Kabupaten Bekasi' => [-6.2630, 107.1510],
        'Kota Bekasi' => [-6.2383, 106.9756],
        'Kabupaten Bogor' => [-6.4810, 106.8540],
        'Kota Bogor' => [-6.5971, 106.8060],
        'Kota Depok' => [-6.4025, 106.7942],
        'Kabupaten Cianjur' => [-6.8170, 107.1390],
        'Kabupaten Sukabumi' => [-6.9270, 106.9300],
        'Kota Sukabumi' => [-6.9200, 106.9270],
        'Kabupaten Tasikmalaya' => [-7.3490, 108.1110],
        'Kota Tasikmalaya' => [-7.3195, 108.2208],
        'Kabupaten Ciamis' => [-7.3260, 108.3530],
        'Kabupaten Pangandaran' => [-7.6810, 108.6560],
        'Kabupaten Kuningan' => [-6.9760, 108.4840],
        'Kabupaten Majalengka' => [-6.8360, 108.2270],
        'Kabupaten Indramayu' => [-6.3270, 108.3240],
        'Kabupaten Cirebon' => [-6.7600, 108.4790],
        'Kota Cirebon' => [-6.7320, 108.5523],
    ];

    /** @return array{lat: float, lng: float}|null */
    public static function for(?string $regency): ?array
    {
        if ($regency === null || trim($regency) === '') {
            return null;
        }

        $center = self::CENTERS[trim($regency)] ?? null;

        return $center === null ? null : ['lat' => $center[0], 'lng' => $center[1]];
    }
}
