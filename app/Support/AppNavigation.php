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
                self::link('SOS Masuk', 'admin.sos.index', 'alert', ['admin.sos.*']),
                self::link('Peringatan Dini', 'admin.warnings.index', 'bell', ['admin.warnings.*'], $activeWarnings),
            ]),
            self::section('Posko dan Pengungsi', [
                self::link('Posko', 'admin.shelters', 'building', ['admin.shelters*']),
                self::link('Pengungsi', 'admin.refugees', 'users', ['admin.refugees*']),
                self::link('Pemeriksaan', 'admin.health-checks', 'heart', ['admin.health-checks*']),
                self::link('Rujukan Medis', 'admin.medical-referrals', 'cross', ['admin.medical-referrals*']),
                self::link('Tugas Relawan', 'admin.tasks', 'clipboard', ['admin.tasks']),
                self::link('Daftar Relawan', 'admin.volunteers', 'users', ['admin.volunteers']),
            ]),
            self::section('Logistik dan Donasi', [
                self::link('Katalog Barang', 'admin.items.index', 'box', ['admin.items.*']),
                self::link('Stok Logistik', 'admin.stocks.index', 'chart', ['admin.stocks.*', 'admin.aid-needs.*']),
                self::link('Penerimaan Donasi', 'admin.donation-receipts.index', 'inbox', ['admin.donation-receipts.*']),
                self::link('Penyaluran', 'admin.distributions.index', 'truck', ['admin.distributions.*']),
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
                self::link('Posko Saya', 'admin.shelters', 'building', ['admin.shelters*']),
                self::link('Titik Kumpul', 'admin.assembly-points', 'pin', ['admin.assembly-points*']),
                self::link('Pengungsi', 'admin.refugees', 'users', ['admin.refugees*']),
                self::link('Pemeriksaan', 'admin.health-checks', 'heart', ['admin.health-checks*']),
                self::link('Rujukan Medis', 'admin.medical-referrals', 'cross', ['admin.medical-referrals*']),
            ]),
            self::section('Logistik', [
                self::link('Kebutuhan', 'admin.needs.index', 'box', ['admin.needs.*']),
                self::link('Stok Logistik', 'admin.stocks.index', 'chart', ['admin.stocks.*', 'admin.aid-needs.*']),
                self::link('Paket Bantuan', 'admin.packages.index', 'gift', ['admin.packages.*']),
                self::link('Penerimaan Donasi', 'admin.donation-receipts.index', 'inbox', ['admin.donation-receipts.*']),
                self::link('Penyaluran', 'admin.distributions.index', 'truck', ['admin.distributions.*']),
            ]),
            self::section('Tanggap Darurat', [
                self::link('SOS Masuk', 'admin.sos.index', 'alert', ['admin.sos.*']),
                self::link('Tugas Relawan', 'admin.tasks', 'clipboard', ['admin.tasks']),
                self::link('Daftar Relawan', 'admin.volunteers', 'users', ['admin.volunteers']),
            ]),
        ];
    }

    private static function nakes(): array
    {
        return [
            self::section('Layanan Kesehatan', [
                self::link('Pengungsi', 'admin.refugees', 'users', ['admin.refugees*']),
                self::link('Pemeriksaan', 'admin.health-checks', 'heart', ['admin.health-checks*']),
                self::link('Rujukan Medis', 'admin.medical-referrals', 'cross', ['admin.medical-referrals*']),
            ]),
            self::section('Penugasan', [
                self::link('Tugas Saya', 'admin.tasks', 'clipboard', ['admin.tasks']),
                self::soon('Laporan Tugas', 'document'),
            ]),
        ];
    }

    private static function relawan(): array
    {
        return [
            self::section('Penugasan', [
                self::link('Tugas Saya', 'admin.tasks', 'clipboard', ['admin.tasks']),
                self::soon('Laporan Tugas', 'document'),
            ]),
            self::section('Informasi', [
                self::link('Peta Posko', 'public.shelters', 'map', ['public.shelters']),
            ]),
        ];
    }

    private static function warga(): array
    {
        return [
            self::section('Darurat', [
                self::link('Laporan Saya', 'admin.reports.index', 'document', ['admin.reports.*']),
                self::link('SOS Saya', 'admin.sos.index', 'alert', ['admin.sos.*']),
                self::link('Peringatan Dini', 'warnings.public', 'bell', ['warnings.public', 'warnings.public.*']),
            ]),
            self::section('Informasi', [
                self::link('Peta Posko', 'public.shelters', 'map', ['public.shelters']),
                self::link('Kebutuhan Bantuan', 'needs.public', 'box', ['needs.public']),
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
                self::link('Kebutuhan Bantuan', 'needs.public', 'box', ['needs.public']),
                self::link('Peta Posko', 'public.shelters', 'map', ['public.shelters']),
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

    private static function soon(string $label, string $icon): array
    {
        return ['label' => $label, 'route' => null, 'icon' => $icon, 'active' => [], 'badge' => 0, 'soon' => true];
    }
}
