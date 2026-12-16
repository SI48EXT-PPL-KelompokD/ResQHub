<?php

use App\Http\Controllers\Admin\AidNeedController;
use App\Http\Controllers\Admin\AidPackageController;
use App\Http\Controllers\Admin\FundDonationVerificationController;
use App\Http\Controllers\Admin\ItemController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Donor\DonationAccountController as DonorDonationAccountController;
use App\Http\Controllers\Donor\FundDonationController;
use App\Http\Controllers\Donor\GoodsDonationController;
use App\Http\Controllers\HealthCheckController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MedicalReferralController;
use App\Http\Controllers\RefugeeController;
use App\Http\Controllers\SosRequestController;
use App\Livewire\Admin\AidNeedForm;
use App\Livewire\Admin\AssemblyPointManagement;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\DistributionManagement;
use App\Livewire\Admin\DonationAccountManagement;
use App\Livewire\Admin\DonationReceiptManagement;
use App\Livewire\Admin\HealthCheckManagement;
use App\Livewire\Admin\MedicalReferralManagement;
use App\Livewire\Admin\RefugeeManagement;
use App\Livewire\Admin\ShelterManagement;
use App\Livewire\Admin\StockManagement;
use App\Livewire\Admin\UserManagement;
use App\Livewire\Auth\Register;
use App\Livewire\Public\ShelterSearch;
use App\Livewire\Report\CreateReport;
use App\Livewire\Report\EditReport;
use App\Livewire\Report\MyReports;
use App\Livewire\Report\ShowReport;
use App\Livewire\Report\VerificationQueue;
use App\Livewire\Report\VerifyReport;
use App\Livewire\Volunteer\TaskManager;
use App\Livewire\Volunteer\VolunteerDirectory;
use App\Livewire\Warning\ActiveWarnings;
use App\Livewire\Warning\PublicWarning;
use App\Livewire\Warning\ShowWarning;
use App\Livewire\Warning\WarningForm;
use App\Livewire\Warning\WarningList;
use Illuminate\Support\Facades\Route;

// Rute Publik (Warga & Pengunjung) - PBI-04 Pencarian Posko Terdekat (Haversine)
Route::get('/posko', ShelterSearch::class)->name('public.shelters');

// Modul A - Peringatan dini aktif untuk warga dan pengunjung (PBI-02)
Route::get('/peringatan', ActiveWarnings::class)->name('warnings.public');
Route::get('/peringatan/{warning}', PublicWarning::class)->name('warnings.public.show');

// Beranda publik
Route::get('/', [HomeController::class, 'index'])->name('home');

// Autentikasi Tamu (Guest)
Route::middleware(['guest'])->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
    Route::get('/register', Register::class)->name('register');
    Route::get('/lupa-kata-sandi', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/lupa-kata-sandi', [PasswordResetController::class, 'store'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/atur-ulang-kata-sandi/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/atur-ulang-kata-sandi', [PasswordResetController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Group Terotentikasi
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::resource('sos', SosRequestController::class)
        ->parameters(['sos' => 'sos'])
        ->middleware('role:warga,koordinator,admin')
        ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'role:warga');
    Route::patch('/sos/{sos}/status', [SosRequestController::class, 'updateStatus'])
        ->middleware('role:koordinator')->name('sos.status');
    Route::get('/users', UserManagement::class)->middleware('role:admin')->name('users');
    Route::get('/shelters', ShelterManagement::class)->middleware('role:admin,koordinator')->name('shelters');
    Route::get('/assembly-points', AssemblyPointManagement::class)->middleware('role:koordinator')->name('assembly-points');

    // Modul C: Pengungsi (PBI-07)
    Route::get('/refugees', RefugeeManagement::class)->name('refugees');
    Route::get('/refugees/list', [RefugeeController::class, 'index'])->name('refugees.index');
    Route::get('/refugees/{refugee}', [RefugeeController::class, 'show'])->name('refugees.show');
    Route::post('/refugees', [RefugeeController::class, 'store'])->name('refugees.store');
    Route::put('/refugees/{refugee}', [RefugeeController::class, 'update'])->name('refugees.update');
    Route::post('/refugees/{refugee}/checkout', [RefugeeController::class, 'checkout'])->name('refugees.checkout');
    Route::post('/refugees/{refugee}/transfer', [RefugeeController::class, 'transfer'])->name('refugees.transfer');
    Route::delete('/refugees/{refugee}', [RefugeeController::class, 'destroy'])->name('refugees.destroy');

    // Modul C: Pemeriksaan & Triase Pengungsi (PBI-08)
    Route::get('/health-checks', HealthCheckManagement::class)->name('health-checks');
    Route::get('/health-checks/list', [HealthCheckController::class, 'index'])->name('health-checks.index');
    Route::get('/health-checks/summary', [HealthCheckController::class, 'summary'])->name('health-checks.summary');
    Route::get('/health-checks/refugee/{refugee}', [HealthCheckController::class, 'history'])
        ->whereNumber('refugee')
        ->name('health-checks.history');
    Route::get('/health-checks/{healthCheck}', [HealthCheckController::class, 'show'])->name('health-checks.show');
    Route::post('/health-checks', [HealthCheckController::class, 'store'])->name('health-checks.store');
    Route::put('/health-checks/{healthCheck}', [HealthCheckController::class, 'update'])->name('health-checks.update');
    Route::delete('/health-checks/{healthCheck}', [HealthCheckController::class, 'destroy'])->name('health-checks.destroy');

    // Modul C: Rujukan Medis Pengungsi (PBI-09)
    Route::get('/medical-referrals', MedicalReferralManagement::class)->name('medical-referrals');
    Route::get('/medical-referrals/list', [MedicalReferralController::class, 'index'])->name('medical-referrals.index');
    Route::get('/medical-referrals/summary', [MedicalReferralController::class, 'summary'])->name('medical-referrals.summary');
    Route::get('/medical-referrals/{medicalReferral}', [MedicalReferralController::class, 'show'])->name('medical-referrals.show');
    Route::post('/medical-referrals', [MedicalReferralController::class, 'store'])->name('medical-referrals.store');
    Route::put('/medical-referrals/{medicalReferral}', [MedicalReferralController::class, 'update'])->name('medical-referrals.update');
    Route::delete('/medical-referrals/{medicalReferral}', [MedicalReferralController::class, 'destroy'])->name('medical-referrals.destroy');

    // Modul A - Laporan Kejadian (PBI-01) untuk warga
    Route::middleware('role:warga')->group(function () {
        Route::get('/laporan', MyReports::class)->name('reports.index');
        Route::get('/laporan/buat', CreateReport::class)->name('reports.create');
        Route::get('/laporan/{report}', ShowReport::class)->name('reports.show');
        Route::get('/laporan/{report}/ubah', EditReport::class)->name('reports.edit');
    });

    // Modul A - Verifikasi Laporan Kejadian (PBI-01) untuk Admin Pusdalops
    Route::middleware('role:admin')->group(function () {
        Route::get('/verifikasi-laporan', VerificationQueue::class)->name('reports.verification');
        Route::get('/verifikasi-laporan/{report}', VerifyReport::class)->name('reports.verify');
    });

    // Modul A - Peringatan Dini dan Instruksi Evakuasi (PBI-02) untuk Admin Pusdalops
    Route::middleware('role:admin')->group(function () {
        Route::get('/peringatan-dini', WarningList::class)->name('warnings.index');
        Route::get('/peringatan-dini/buat', WarningForm::class)->name('warnings.create');
        Route::get('/peringatan-dini/{warning}', ShowWarning::class)->name('warnings.show');
        Route::get('/peringatan-dini/{warning}/ubah', WarningForm::class)->name('warnings.edit');
    });

    // Donation Accounts
    Route::get('/donation-accounts', DonationAccountManagement::class)
        ->middleware('role:admin')
        ->name('donation-accounts');

    // Modul E: Verifikasi Donasi Dana (PBI-15) untuk Admin Pusdalops
    Route::middleware('role:admin')->group(function () {
        Route::get('/fund-donations', [FundDonationVerificationController::class, 'index'])
            ->name('fund-donations.index');
        Route::get('/fund-donations/{fundDonation}', [FundDonationVerificationController::class, 'show'])
            ->name('fund-donations.show');
        Route::patch('/fund-donations/{fundDonation}/verify', [FundDonationVerificationController::class, 'verify'])
            ->name('fund-donations.verify');
    });

    // Modul D: Katalog barang (PBI-10) dan kebutuhan posko (PBI-11)
    Route::get('/items/create', [ItemController::class, 'create'])->name('items.create');
    Route::get('/items', [ItemController::class, 'index'])->name('items.index');
    Route::post('/items', [ItemController::class, 'store'])->name('items.store');
    Route::get('/items/{item}/edit', [ItemController::class, 'edit'])->name('items.edit');
    Route::put('/items/{item}', [ItemController::class, 'update'])->name('items.update');
    Route::delete('/items/{item}', [ItemController::class, 'destroy'])->name('items.destroy');
    Route::patch('/items/{item}/activate', [ItemController::class, 'activate'])->name('items.activate');

    Route::middleware(['role:koordinator'])->group(function () {
        Route::resource('needs', AidNeedController::class)
            ->except(['show'])
            ->parameters(['needs' => 'aid_need']);
        Route::resource('packages', AidPackageController::class)
            ->parameters(['packages' => 'aid_package']);
    });

    // Modul G: Tugas relawan (PBI-20)
    Route::get('/tasks', TaskManager::class)->name('tasks');

    // Modul G: Daftar relawan untuk koordinator (PBI-19)
    Route::get('/volunteers', VolunteerDirectory::class)
        ->middleware('role:admin,koordinator')
        ->name('volunteers');

    // Modul F: Stok Logistik (PBI-16), Penerimaan Donasi (PBI-17), & Penyaluran Bantuan (PBI-18)
    Route::middleware(['role:admin,koordinator'])->group(function () {
        Route::get('/stocks', StockManagement::class)->name('stocks.index');
        Route::get('/aid-needs/create', AidNeedForm::class)->name('aid-needs.create');
        Route::get('/donation-receipts', DonationReceiptManagement::class)->name('donation-receipts.index');
        Route::get('/distributions', DistributionManagement::class)->name('distributions.index');
    });
});

// Donatur: janji donasi barang (PBI-13), rekening aktif (PBI-14) & donasi dana (PBI-15)
Route::middleware(['auth', 'role:donatur'])->prefix('donor')->name('donor.')->group(function () {
    Route::get('donation-accounts', [DonorDonationAccountController::class, 'index'])
        ->name('donation-accounts.index');
    Route::resource('goods-donations', GoodsDonationController::class)
        ->parameters(['goods-donations' => 'goodsDonation']);
    Route::resource('fund-donations', FundDonationController::class)
        ->parameters(['fund-donations' => 'fundDonation']);
});

// Bukti transfer donasi dana (privat, otorisasi Policy: pemilik atau admin) & ringkasan total dana kejadian
Route::middleware(['auth'])->group(function () {
    Route::get('/fund-donations/{fundDonation}/proof', [FundDonationController::class, 'proof'])
        ->name('fund-donations.proof');
});
Route::get('/events/{disasterEvent}/fund-summary', [FundDonationController::class, 'eventSummary'])
    ->name('events.fund-summary');

// Papan kebutuhan publik (PBI-11)
Route::get('/needs', [AidNeedController::class, 'publicIndex'])->name('needs.public');
