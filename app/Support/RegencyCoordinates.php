<?php

namespace App\Support;

/**
 * Titik pusat kabupaten/kota di Jawa Barat.
 * Dipakai untuk menurunkan koordinat domisili saat pengguna hanya memilih
 * wilayah (tanpa mengambil titik GPS).
 */
class RegencyCoordinates
{
    /** @var array<string, array{lat: float, lng: float}> */
    public const CENTERS = [
        'Kabupaten Bandung' => ['lat' => -7.0060, 'lng' => 107.5180],
        'Kabupaten Bandung Barat' => ['lat' => -6.8310, 'lng' => 107.4990],
        'Kota Bandung' => ['lat' => -6.9175, 'lng' => 107.6191],
        'Kota Cimahi' => ['lat' => -6.8730, 'lng' => 107.5425],
        'Kabupaten Sumedang' => ['lat' => -6.8380, 'lng' => 107.9270],
        'Kabupaten Garut' => ['lat' => -7.2140, 'lng' => 107.9020],
        'Kabupaten Subang' => ['lat' => -6.5710, 'lng' => 107.7580],
        'Kabupaten Purwakarta' => ['lat' => -6.5570, 'lng' => 107.4430],
        'Kabupaten Karawang' => ['lat' => -6.3010, 'lng' => 107.3070],
        'Kabupaten Bekasi' => ['lat' => -6.2630, 'lng' => 107.1510],
        'Kota Bekasi' => ['lat' => -6.2383, 'lng' => 106.9756],
        'Kabupaten Bogor' => ['lat' => -6.4810, 'lng' => 106.8540],
        'Kota Bogor' => ['lat' => -6.5971, 'lng' => 106.8060],
        'Kota Depok' => ['lat' => -6.4025, 'lng' => 106.7942],
        'Kabupaten Cianjur' => ['lat' => -6.8170, 'lng' => 107.1390],
        'Kabupaten Sukabumi' => ['lat' => -6.9270, 'lng' => 106.9300],
        'Kota Sukabumi' => ['lat' => -6.9200, 'lng' => 106.9270],
        'Kabupaten Tasikmalaya' => ['lat' => -7.3490, 'lng' => 108.1110],
        'Kota Tasikmalaya' => ['lat' => -7.3195, 'lng' => 108.2208],
        'Kabupaten Ciamis' => ['lat' => -7.3260, 'lng' => 108.3530],
        'Kabupaten Pangandaran' => ['lat' => -7.6810, 'lng' => 108.6560],
        'Kabupaten Kuningan' => ['lat' => -6.9760, 'lng' => 108.4840],
        'Kabupaten Majalengka' => ['lat' => -6.8360, 'lng' => 108.2270],
        'Kabupaten Indramayu' => ['lat' => -6.3270, 'lng' => 108.3240],
        'Kabupaten Cirebon' => ['lat' => -6.7600, 'lng' => 108.4790],
        'Kota Cirebon' => ['lat' => -6.7320, 'lng' => 108.5523],
    ];

    /** @return array{lat: float, lng: float}|null */
    public static function for(?string $regency): ?array
    {
        if ($regency === null || trim($regency) === '') {
            return null;
        }

        return self::CENTERS[trim($regency)] ?? null;
    }
}
