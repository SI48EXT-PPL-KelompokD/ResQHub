<div align="center">

# 🚨 ResQHub
### *Platform Kolaborasi Masyarakat dalam Kesiapsiagaan dan Respons Bencana*

[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![Telkom University](https://img.shields.io/badge/Telkom_University-FRI-ED1C24?style=for-the-badge)](https://telkomuniversity.ac.id)
[![SDG 11](https://img.shields.io/badge/SDG_11-Sustainable_Cities_%26_Communities-FD9D24?style=for-the-badge)](https://sdgs.un.org/goals/goal11)

<br/>

**Proyek Perangkat Lunak (BBK3EAB3)**  
Program Studi S1 Sistem Informasi • Fakultas Rekayasa Industri  
**Telkom University**

</div>

---

## 📌 Tentang ResQHub

**ResQHub** adalah platform web kolaboratif yang mengintegrasikan pelaporan darurat, manajemen posko evakuasi, data pengungsi, pencatatan logistik, penerimaan donasi, hingga penugasan relawan dalam satu ekosistem terpadu secara *real-time*.

Dikembangkan selaras dengan **Tujuan Pembangunan Berkelanjutan (SDG 11.5 & 11.b)** untuk memperkuat resiliensi dan kesiapsiagaan menghadapi bencana di Indonesia.

---

## 👥 Tim Pengembang (Development Team)

<div align="center">

### **Kelompok SI-48-EXT [B-A]**
*Total: 7 Full-Stack Developers • 7 Modul • 21 Product Backlog Items (PBI)*

</div>

<br/>

| No | Foto / Avatar | NIM | Nama Anggota | Peran (Role) | Modul Tanggung Jawab |
| :---: | :---: | :---: | :--- | :--- | :--- |
| **1** | <img src="https://ui-avatars.com/api/?name=Ivan+Tanjaya+Sutrisna&background=0D8ABC&color=fff&rounded=true&size=64" width="48" alt="Ivan"/> | `102022580061` | **Ivan Tanjaya Sutrisna** | `Product Owner`<br/>`Full-stack Developer` | **Modul A — Laporan Kejadian & Darurat**<br/>• PBI-01: Laporan kejadian bencana<br/>• PBI-02: Peringatan dini & instruksi evakuasi<br/>• PBI-03: Permintaan bantuan darurat (SOS) |
| **2** | <img src="https://ui-avatars.com/api/?name=Maheswari+Maharani+Mahfud&background=D63384&color=fff&rounded=true&size=64" width="48" alt="Maheswari"/> | `102022580005` | **Maheswari Maharani Mahfud** | `Scrum Master`<br/>`Full-stack Developer` | **Modul B — Posko Evakuasi**<br/>• PBI-04: Posko evakuasi bencana<br/>• PBI-05: Fasilitas posko evakuasi<br/>• PBI-06: Titik kumpul evakuasi |
| **3** | <img src="https://ui-avatars.com/api/?name=M+Ariq+Nafis&background=198754&color=fff&rounded=true&size=64" width="48" alt="Ariq"/> | `102022580002` | **M. 'Ariq Nafis** | `Full-stack Developer` | **Modul E — Donasi**<br/>• PBI-13: Janji donasi barang<br/>• PBI-14: Rekening donasi resmi<br/>• PBI-15: Donasi dana terverifikasi |
| **4** | <img src="https://ui-avatars.com/api/?name=Novendini+Faradita&background=6F42C1&color=fff&rounded=true&size=64" width="48" alt="Novendini"/> | `102022580021` | **Novendini Faradita** | `Full-stack Developer` | **Modul G — Relawan & Penugasan**<br/>• PBI-19: Profil keahlian relawan<br/>• PBI-20: Tugas relawan & rekomendasi<br/>• PBI-21: Laporan pelaksanaan tugas |
| **5** | <img src="https://ui-avatars.com/api/?name=Shalman+Rafli+Alva+Rizqi&background=FD7E14&color=fff&rounded=true&size=64" width="48" alt="Shalman"/> | `102022580041` | **Shalman Rafli Alva Rizqi** | `Full-stack Developer` | **Modul C — Pengungsi & Kesehatan**<br/>• PBI-07: Pendataan pengungsi<br/>• PBI-08: Pemeriksaan dan triase<br/>• PBI-09: Rujukan medis pengungsi |
| **6** | <img src="https://ui-avatars.com/api/?name=Muhammad+Fadli+Raditya&background=20C997&color=fff&rounded=true&size=64" width="48" alt="Fadli"/> | `102022580057` | **Muhammad Fadli Raditya** | `Full-stack Developer` | **Modul D — Kebutuhan Bantuan**<br/>• PBI-10: Katalog barang bantuan<br/>• PBI-11: Kebutuhan bantuan posko<br/>• PBI-12: Paket bantuan standar |
| **7** | <img src="https://ui-avatars.com/api/?name=Arifin+Dwi+Saputra&background=0D6EFD&color=fff&rounded=true&size=64" width="48" alt="Arifin"/> | `102022580059` | **Arifin Dwi Saputra** | `Full-stack Developer` | **Modul F — Logistik & Penyaluran**<br/>• PBI-16: Stok logistik posko<br/>• PBI-17: Penerimaan donasi barang<br/>• PBI-18: Penyaluran bantuan posko |

---

## 🏗️ Struktur Modul Sistem

```mermaid
graph TD
    User([Warga / Korban]) -->|Lapor & SOS| ModA[Modul A: Laporan & Darurat]
    ModA -->|Pemicu Evakuasi| ModB[Modul B: Posko Evakuasi]
    ModB -->|Daftar Warga Masuk| ModC[Modul C: Pengungsi & Kesehatan]
    ModB -->|Kebutuhan Fasilitas| ModD[Modul D: Kebutuhan Bantuan]
    ModD -->|Penggalangan| ModE[Modul E: Donasi Dana & Barang]
    ModE -->|Barang Diterima| ModF[Modul F: Logistik & Penyaluran]
    ModC -->|Distribusi Bantuan| ModF
    ModB & ModF -->|Permintaan Bantuan Petugas| ModG[Modul G: Relawan & Penugasan]
```

---

## 🚨 Modul A — Laporan Kejadian & Darurat

Penanggung jawab: **Ivan Tanjaya Sutrisna**. Modul ini menjadi pintu masuk informasi darurat dari warga dan peringatan resmi dari Admin Pusdalops.

| PBI | Fitur | Peran | Halaman |
| :--- | :--- | :--- | :--- |
| **PBI-01** | Laporan kejadian bencana: jenis, waktu, titik peta dengan alamat otomatis, maksimal 3 foto, lalu verifikasi Admin (terima ke kejadian yang ada atau kejadian baru, atau tolak dengan alasan) | Warga, Admin | `/admin/laporan`, `/admin/verifikasi-laporan` |
| **PBI-02** | Peringatan dini: tingkat Waspada/Siaga/Awas, minimal satu kabupaten/kota sasaran dengan radius peta opsional, draf atau terbit, riwayat pembaruan, cabut dengan alasan, kedaluwarsa otomatis | Admin, Warga, Publik | `/admin/peringatan-dini`, `/peringatan` |
| **PBI-03** | Permintaan bantuan darurat (SOS): form singkat dengan GPS, terhubung otomatis ke kejadian aktif terdekat, antrean koordinator urut urgensi, status Baru → Ditangani → Selesai, batal dengan alasan | Warga, Koordinator, Admin (lihat) | `/admin/sos` |

**Aturan bisnis penting**
- Laporan hanya dapat diubah atau dihapus selama berstatus *Menunggu Verifikasi*.
- Notifikasi peringatan dikirim ke warga yang terdaftar di kabupaten/kota sasaran. Kenaikan tingkat dan pencabutan mengirim notifikasi ulang.
- SOS baru memberi notifikasi ke koordinator posko pada kejadian terkait. Perubahan status memberi notifikasi ke pemohon.
- Urutan urgensi SOS: status, ada kelompok rentan, jenis bantuan (Medis → Evakuasi → Pangan/Air), jumlah orang, lalu waktu tunggu.
- Peringatan yang melewati masa berlaku ditandai kedaluwarsa oleh scheduler `warnings:expire` (setiap 5 menit, jalankan `php artisan schedule:work` saat pengembangan).

**Alur demo singkat** (kata sandi akun seeder: `password`)
1. `warga.nurul@resqhub.id` mengirim SOS dari menu **SOS Saya** dengan tombol *Gunakan lokasi saya*.
2. `koordinator.budi@resqhub.id` membuka **SOS Masuk**, mengubah status menjadi *Ditangani*, lalu *Buat tugas relawan*.
3. `warga.nurul@resqhub.id` melihat status dan riwayat penanganan pada detail SOS.
4. `admin@resqhub.id` memverifikasi laporan kejadian dan menerbitkan peringatan dini.

**Pengujian Modul A**
```bash
php artisan test --filter='DisasterReport|EarlyWarning|Sos'
```

---

## 💻 Tech Stack & Tools

| Komponen | Teknologi |
| :--- | :--- |
| **Back-end Framework** | Laravel 13 (PHP 8.3) dengan arsitektur MVC |
| **Front-end UI** | Blade Templating, Tailwind CSS, Alpine.js, Flowbite |
| **Authentication** | Laravel Breeze |
| **Database & ORM** | MySQL 8.0, Eloquent ORM, Database Migrations & Seeders |
| **Peta & Geospasial** | Leaflet.js, OpenStreetMap, Nominatim Geocoding, Haversine Distance |
| **Background Processing** | Laravel Queues (Database Driver) & Laravel Notifications |
| **Testing & CI/CD** | PHPUnit / Pest PHP, GitHub Actions |
| **Manajemen Proyek** | Jira Software, Slack, Git & GitHub |

---

## 🚀 Panduan Memulai (Quick Start)

### Prasyarat
- PHP >= 8.3
- Composer >= 2.x
- Node.js & NPM
- MySQL Server

### Instalasi Langkah Demi Langkah

1. **Clone repositori:**
   ```bash
   git clone https://github.com/mikaelll-id/ResQHub.git
   cd ResQHub
   ```

2. **Install dependensi PHP & JavaScript:**
   ```bash
   composer install
   npm install
   ```

3. **Konfigurasi Environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *Sesuaikan pengaturan koneksi database MySQL pada file `.env`.*

4. **Jalankan Migrasi & Seeder:**
   ```bash
   php artisan migrate --seed
   ```

5. **Jalankan Aplikasi:**
   ```bash
   # Jalankan build asset dan server Laravel
   npm run dev
   php artisan serve
   ```
   Aplikasi dapat diakses melalui browser di `http://127.0.0.1:8000`.

---

## Deployment ke homelab

Setiap push ke `main` memicu [workflow deploy](.github/workflows/deploy.yml). GitHub membangun image Linux AMD64, mengirimnya ke GHCR, lalu menguji migrasi pada MySQL kosong dan membuka halaman login. Setelah itu runner `vps-ivantans-resqhub` mengaktifkan image dengan digest yang sama di `/home/ivantans/apps/resqhub`. Worker antrean dan scheduler menjalankan versi aplikasi yang sama dengan web.

Cloudflare Tunnel meneruskan hostname publik ke `http://resqhub-web:8080` melalui jaringan Docker `proxy`. Masuk ke server melalui Tailscale dengan `ssh vps-ivantans`. MySQL dan unggahan memakai volume `resqhub_mysql` dan `resqhub_uploads`.

### Penyiapan server pertama

1. Buat direktori `~/apps/resqhub` di VPS. Salin [contoh environment](deploy/env.production.example) ke `.env` di direktori itu dengan izin `600`. Tetapkan `APP_URL`, buat `APP_KEY` dan kedua kata sandi sekali, lalu pertahankan nilainya selama data digunakan. Isi SMTP untuk pengiriman surel pemulihan akun.
2. Isi `TRUSTED_PROXIES` dengan alamat konektor dari `docker inspect cloudflared --format '{{(index .NetworkSettings.Networks "proxy").IPAddress}}'`. Perbarui nilai dan buat ulang layanan aplikasi bila alamat konektor berubah. Di tunnel yang sama, tambahkan rute aplikasi untuk hostname `APP_URL` dengan service `http://resqhub-web:8080`.
3. Pasang runner dari checkout yang sudah ditinjau. Kunci runner hanya dapat menjalankan [skrip rilis](deploy/release.sh) dengan commit terbaru dari `main` dan digest image. Skrip menyimpan konfigurasi Docker di direktori sementara selama pull. Salin ulang skrip rilis ke VPS saat implementasinya berubah.

   ```bash
   scp deploy/{release,install-runner,runner-guard}.sh vps-ivantans:apps/resqhub/
   gh api --method POST repos/SI48EXT-PPL-KelompokD/ResQHub/actions/runners/registration-token --jq .token |
     ssh vps-ivantans 'cd ~/apps/resqhub && chmod 700 release.sh install-runner.sh && chmod 755 runner-guard.sh && ./install-runner.sh'
   ```

### Operasi

Di VPS, jalankan `cd ~/apps/resqhub && docker compose ps` untuk melihat layanan dan `docker compose logs --tail 50 web worker scheduler` untuk melihat log. Deployment menjalankan migrasi. Pada instalasi demonstrasi dengan `APP_ENV=staging`, halaman login menampilkan enam peran demo. Isi data contoh sekali saat menyiapkan staging. Seeder bawaan memakai ID tetap dan ditujukan untuk database kosong.

Setiap rilis menyimpan Compose beserta digest image di `releases/<commit>/<digest>/docker-compose.yml`. Jika pemeriksaan kesehatan gagal, skrip berusaha menjalankan image sebelumnya. Untuk kembali secara manual, pilih rilis yang kompatibel dengan skema database saat ini, lalu jalankan perintah berikut dari `~/apps/resqhub`. Cadangkan database dan unggahan sebelum perubahan skema yang memerlukan pemulihan data.

```bash
file="releases/<commit>/<digest>/docker-compose.yml"
docker compose --project-directory "$PWD" --env-file .env -f "$file" up -d --wait &&
  ln -sfn "$file" docker-compose.yml
```

---

## 🌿 Alur Kerja Git & Branching

Untuk menjaga konsistensi pengerjaan tim dan menghindari konflik:

1. **Selalu update branch utama sebelum mulai bekerja:**
   ```bash
   git checkout main
   git pull origin main
   ```

2. **Pindah / Buat branch pengerjaan fitur masing-masing:**
   ```bash
   # Contoh pindah ke branch anggota
   git checkout <nama-branch>
   ```

3. **Commit dan Push sesuai konvensi:**
   ```bash
   git add .
   git commit -m "feat(posko): implementasi manajemen fasilitas posko (PBI-05)"
   git push origin <nama-branch>
   ```

---

## 📝 Aturan & Konvensi Commit Pesan (Commit Rules)

Agar riwayat perubahan rapi, mudah dilacak antar anggota tim, dan sesuai standar kolaborasi profesional, seluruh anggota kelompok wajib mengikuti format commit berikut:

### 📌 Format Standar
```text
<tipe>(<nama-modul>): <deskripsi perubahan secara ringkas>
```

### 🏷️ 1. Tipe Commit (`<tipe>`)

| Tipe | Kapan Digunakan? |
| :--- | :--- |
| **`feat`** / **`add`** | Menambahkan fitur baru, halaman baru, atau file baru |
| **`fix`** | Memperbaiki bug, error logika, atau validasi yang bermasalah |
| **`refactor`** | Merapikan / menyusun ulang struktur kode tanpa mengubah fungsi |
| **`docs`** | Menambah atau mengubah dokumentasi (README, proposal, markdown) |
| **`style`** | Mengubah tampilan UI/CSS, merapikan indentasi/format tanpa ubah logika |
| **`test`** | Menambahkan atau memperbaiki Automated Test (Pest/PHPUnit) |
| **`chore`** | Pembaruan dependensi (Composer/NPM), konfigurasi environment, atau build script |

### 📂 2. Cakupan Modul (`<nama-modul>`)

Gunakan nama modul sesuai dengan pembagian tanggung jawab di tim:
- `laporan` : Modul A (Laporan Kejadian & Darurat / SOS)
- `posko` : Modul B (Posko Evakuasi & Fasilitas)
- `pengungsi` : Modul C (Pengungsi, Triase, & Medis)
- `bantuan` : Modul D (Kebutuhan & Paket Bantuan)
- `donasi` : Modul E (Donasi Barang & Dana)
- `logistik` : Modul F (Stok Logistik & Penyaluran)
- `relawan` : Modul G (Relawan & Penugasan)
- *Umum:* `auth`, `database`, `core`, `ui`, `readme`

---

### 💡 Contoh Penulisan Pesan Commit yang Baik

```bash
# Menambah fitur baru pada modul posko
git commit -m "add(posko): tambah form pendaftaran titik kumpul evakuasi (PBI-06)"

# Menambah logika / method baru
git commit -m "feat(donasi): implementasi verifikasi donasi dana via transfer bank (PBI-15)"

# Memperbaiki bug
git commit -m "fix(pengungsi): perbaiki validasi nomor identitas pengungsi duplikat (PBI-07)"

# Merapikan kode controller/service
git commit -m "refactor(relawan): optimasi query rekomendasi penugasan relawan (PBI-20)"

# Menyesuaikan antarmuka / Tailwind
git commit -m "style(laporan): sesuaikan warna badge status darurat bencana"

# Menulis atau memperbarui unit test
git commit -m "test(logistik): buat test case validasi stok barang keluar (PBI-18)"

# Dokumentasi
git commit -m "docs(readme): tambahkan panduan aturan commit tim"
```

> [!TIP]
> **Hal yang Perlu Dihindari:**  
> ❌ Jangan menulis pesan singkat tanpa konteks seperti: `"fix"`, `"update"`, `"revisi"`, `"bismillah"`, `"selesai"`.  
> ✅ Selalu sertakan modul dan penjelasan ringkas apa yang diubah agar rekan tim saat *pull* langsung mengerti perubahannya.

---

<div align="center">
  <sub>Dibangun dengan dedikasi oleh <b>Kelompok SI-48-EXT B-A</b> • Telkom University © 2026</sub>
</div>
