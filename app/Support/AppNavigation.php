<?php

namespace App\Support;

use App\Enums\FundDonationStatus;
use App\Models\DisasterReport;
use App\Models\EarlyWarning;
use App\Models\FundDonation;
use App\Models\User;

/**
 * Menyusun menu sidebar berdasarkan peran pengguna.
 * Menu bertanda `soon` tetap tampil tetapi nonaktif sampai fiturnya tersedia.
 */
class AppNavigation
{
    /** Menu yang dipakai lebih dari satu peran: [label, route, ikon, pola route aktif]. */
    private const SHARED_MENU = [
        'sos' => ['SOS Masuk', 'admin.sos.index', 'alert', ['admin.sos.*']],
        'shelters' => ['Posko', 'admin.shelters', 'building', ['admin.shelters*']],
        'refugees' => ['Pengungsi', 'admin.refugees', 'users', ['admin.refugees*']],
        'health-checks' => ['Pemeriksaan', 'admin.health-checks', 'heart', ['admin.health-checks*']],
        'medical-referrals' => ['Rujukan Medis', 'admin.medical-referrals', 'cross', ['admin.medical-referrals*']],
        'tasks' => ['Tugas Relawan', 'admin.tasks', 'clipboard', ['admin.tasks']],
        'volunteers' => ['Daftar Relawan', 'admin.volunteers', 'users', ['admin.volunteers']],
        'stocks' => ['Stok Logistik', 'admin.stocks.index', 'chart', ['admin.stocks.*', 'admin.aid-needs.*']],
        'donation-receipts' => ['Penerimaan Donasi', 'admin.donation-receipts.index', 'inbox', ['admin.donation-receipts.*']],
        'distributions' => ['Penyaluran', 'admin.distributions.index', 'truck', ['admin.distributions.*']],
        'public.shelters' => ['Peta Posko', 'public.shelters', 'map', ['public.shelters']],
        'needs.public' => ['Kebutuhan Bantuan', 'needs.public', 'box', ['needs.public']],
    ];

    /**
     * @return list<array{title: string|null, items: list<array<string, mixed>>}>
     */
    public static function forUser(User $user): array
    {
        $dashboard = ['title' => null, 'items' => [self::link('Dashboard', 'admin.dashboard', 'home', ['admin.dashboard'])]];

        $sections = match ($user->role) {
            'admin' => self::admin(),
            'koordinator' => self::koordinator(),
            'nakes' => self::nakes(),
            'relawan' => self::relawan(),
            'donatur' => self::donatur(),
            default => self::warga(),
        };

        return [$dashboard, ...$sections];
    }

    private static function admin(): array
    {
        $pendingUsers = User::query()->whereIn('role', ['koordinator', 'nakes'])->where('is_active', false)->count();
        $pendingReports = DisasterReport::query()->pending()->count();
        $activeWarnings = EarlyWarning::query()->where('status', EarlyWarning::STATUS_ACTIVE)->count();
        $pendingFundDonations = FundDonation::query()->withStatus(FundDonationStatus::MenungguVerifikasi)->count();

        return [
            self::section('Tanggap Darurat', [
                self::link('Verifikasi Laporan', 'admin.reports.verification', 'check', ['admin.reports.verification', 'admin.reports.verify'], $pendingReports),
                self::menu('sos'),
                self::link('Peringatan Dini', 'admin.warnings.index', 'bell', ['admin.warnings.*'], $activeWarnings),
            ]),
            self::section('Posko dan Pengungsi', [
                self::menu('shelters'),
                self::menu('refugees'),
                self::menu('health-checks'),
                self::menu('medical-referrals'),
                self::menu('tasks'),
                self::menu('volunteers'),
            ]),
            self::section('Logistik dan Donasi', [
                self::link('Katalog Barang', 'admin.items.index', 'box', ['admin.items.*']),
                self::menu('stocks'),
                self::menu('donation-receipts'),
                self::menu('distributions'),
                self::link('Rekening Donasi', 'admin.donation-accounts', 'card', ['admin.donation-accounts']),
                self::link('Donasi Dana', 'admin.fund-donations.index', 'wallet', ['admin.fund-donations.*'], $pendingFundDonations),
            ]),
            self::section('Sistem', [
                self::link('Manajemen Pengguna', 'admin.users', 'user-cog', ['admin.users'], $pendingUsers),
            ]),
        ];
    }

    private static function koordinator(): array
    {
        return [
            self::section('Posko', [
                self::menu('shelters', 'Posko Saya'),
                self::link('Titik Kumpul', 'admin.assembly-points', 'pin', ['admin.assembly-points*']),
                self::menu('refugees'),
                self::menu('health-checks'),
                self::menu('medical-referrals'),
            ]),
            self::section('Logistik', [
                self::link('Kebutuhan', 'admin.needs.index', 'box', ['admin.needs.*']),
                self::menu('stocks'),
                self::link('Paket Bantuan', 'admin.packages.index', 'gift', ['admin.packages.*']),
                self::menu('donation-receipts'),
                self::menu('distributions'),
            ]),
            self::section('Tanggap Darurat', [
                self::menu('sos'),
                self::menu('tasks'),
                self::menu('volunteers'),
            ]),
        ];
    }

    private static function nakes(): array
    {
        return [
            self::section('Layanan Kesehatan', [
                self::menu('refugees'),
                self::menu('health-checks'),
                self::menu('medical-referrals'),
            ]),
            self::section('Penugasan', [
                self::menu('tasks', 'Tugas Saya'),
                self::soon('Laporan Tugas', 'document'),
            ]),
        ];
    }

    private static function relawan(): array
    {
        return [
            self::section('Penugasan', [
                self::menu('tasks', 'Tugas Saya'),
                self::soon('Laporan Tugas', 'document'),
            ]),
            self::section('Informasi', [
                self::menu('public.shelters'),
            ]),
        ];
    }

    private static function warga(): array
    {
        return [
            self::section('Darurat', [
                self::link('Laporan Saya', 'admin.reports.index', 'document', ['admin.reports.*']),
                self::menu('sos', 'SOS Saya'),
                self::link('Peringatan Dini', 'warnings.public', 'bell', ['warnings.public', 'warnings.public.*']),
            ]),
            self::section('Informasi', [
                self::menu('public.shelters'),
                self::menu('needs.public'),
            ]),
        ];
    }

    private static function donatur(): array
    {
        return [
            self::section('Donasi', [
                self::link('Donasi Barang Saya', 'donor.goods-donations.index', 'gift', ['donor.goods-donations.*']),
                self::link('Rekening Donasi', 'donor.donation-accounts.index', 'card', ['donor.donation-accounts.*']),
                self::link('Donasi Dana', 'donor.fund-donations.index', 'wallet', ['donor.fund-donations.*']),
            ]),
            self::section('Informasi', [
                self::menu('needs.public'),
                self::menu('public.shelters'),
            ]),
        ];
    }

    private static function section(string $title, array $items): array
    {
        return ['title' => $title, 'items' => $items];
    }

    private static function link(string $label, string $route, string $icon, array $active, int $badge = 0): array
    {
        return compact('label', 'route', 'icon', 'active', 'badge') + ['soon' => false];
    }

    private static function menu(string $key, ?string $label = null): array
    {
        [$defaultLabel, $route, $icon, $active] = self::SHARED_MENU[$key];

        return self::link($label ?? $defaultLabel, $route, $icon, $active);
    }

    private static function soon(string $label, string $icon): array
    {
        return ['label' => $label, 'route' => null, 'icon' => $icon, 'active' => [], 'badge' => 0, 'soon' => true];
    }
}
