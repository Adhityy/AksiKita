# AksiKita — Platform Kolaborasi Relawan, Manajemen Shift & E-Sertifikat Terverifikasi

**AksiKita** adalah platform web kolaborasi kerelawanan **Multi-Role** untuk wilayah **Jabodetabek** (*Jakarta, Bogor, Depok, Tangerang, Bekasi*) yang mengelola siklus lengkap aksi sosial—mulai dari verifikasi legalitas organisasi, publikasi kegiatan multi-divisi & shift dengan penguncian kuota aman (*concurrency-safe*), eksplorasi berbasis peta interaktif, rekomendasi cerdas (*Smart Matching*), validasi kehadiran hari-H via kode sesi/QR, hingga penerbitan **E-Sertifikat kriptografi (SHA-256)** dengan portal verifikasi publik.

---

## Daftar Isi

1. [Teknologi yang Digunakan](#teknologi-yang-digunakan)
2. [Fitur Unggulan & Arsitektur Tingkat Mahir](#fitur-unggulan--arsitektur-tingkat-mahir)
3. [Arsitektur 3 Portal Pengguna](#arsitektur-3-portal-pengguna)
4. [Skema Database Relasional (9 Tabel)](#skema-database-relasional-9-tabel)
5. [Struktur Proyek](#struktur-proyek)
6. [Daftar Endpoint REST API](#daftar-endpoint-rest-api)
7. [Panduan Instalasi & Menjalankan di XAMPP](#panduan-instalasi--menjalankan-di-xampp)
8. [Kredensial Awal Sistem & Skenario Pengujian](#kredensial-awal-sistem--skenario-pengujian)

---

## Teknologi yang Digunakan

| Lapisan | Teknologi |
| :--- | :--- |
| **Frontend SPA** | Vue 3 (`<script setup>` Composition API), Vite 4 (ES2020 + Async Code-Splitting), Axios |
| **Peta & Geolocation** | Leaflet 1.9 + OpenStreetMap (`ResizeObserver` & pin warna per kategori isu) |
| **QR Code & Ikon** | `qrcode` (QR E-Sertifikat & QR Sesi Check-In Lapangan), `lucide-vue-next` |
| **Desain & Responsivitas** | Custom Compact Mobile-First CSS (`aksikita.css`), Mobile Bottom Navigation, Bottom-Sheet Modals |
| **Backend API** | Modular PHP 8.2+ (Strict Types, MVC-style Controllers, RBAC Guards, Session Lock Release) |
| **Database** | MySQL / MariaDB (`InnoDB`, Foreign Keys, JSON Columns, `SELECT ... FOR UPDATE` Row-Level Locking) |

---

## Fitur Unggulan & Arsitektur Tingkat Mahir

1. **Multi-Role & Verifikasi Legalitas Organisasi**
   - Memisahkan hak akses dan antarmuka secara tegas antara **Pengunjung/Relawan**, **Organisasi/Komunitas**, dan **Administrator Platform**.
   - Komunitas baru yang mendaftar berstatus `pending` dan baru dapat mengajukan kegiatan setelah nomor legalitas/SK diverifikasi oleh Admin.

2. **Manajemen Multi-Divisi, Shift & Kuota Anti-Overbooking (*Concurrency-Safe*)**
   - Setiap kegiatan memiliki banyak divisi/peran independen (misal: *Mentor Coding*, *Logistik*, *Dokumentasi*) dengan jadwal shift dan kuota masing-masing pada tabel `event_roles`.
   - Pendaftaran menggunakan transaksi database (`BEGIN TRANSACTION`) dan penguncian baris `SELECT ... FOR UPDATE` di InnoDB sehingga kuota dijamin akurat dan bebas *race-condition / overbooking*.

3. **Check-In Hari-H (Kode Sesi / QR) & Pelacakan Jam Kontribusi**
   - Setiap kegiatan memiliki **Kode Sesi Check-In** unik (misal: `CODE-88X`) beserta QR sesi di Workspace Organisasi yang dapat diacak ulang kapan saja oleh koordinator.
   - Relawan memasukkan kode sesi saat hadir di lokasi (`approved` → `checked_in`), lalu koordinator/admin memvalidasi kehadiran akhir (`checked_in` → `completed`).
   - Jam kontribusi terverifikasi otomatis terakumulasi ke portofolio relawan dan dirinci per kategori isu (*Lingkungan*, *Pendidikan*, *Kesehatan*, *Sosial*).

4. **Auto-Generate E-Sertifikat Ber-QR + Portal Verifikasi Publik (`SHA-256`)**
   - Begitu kehadiran divalidasi (satuan maupun *bulk validation* sekali klik), sistem otomatis menerbitkan E-Sertifikat resmi dengan format `AK-TAHUN-KEGIATAN-RELAWAN` dan sidik jari kriptografi **SHA-256**.
   - Sertifikat dapat dicetak/disimpan sebagai PDF dan dilengkapi **QR Code** yang mengarah langsung ke URL verifikasi publik (`?verify=AK-2026-0001-0005`) untuk pengecekan keaslian oleh pihak kampus atau HRD tanpa perlu login.

5. **Eksplorasi Peta Interaktif & *Smart Matching***
   - **Peta Aksi**: Menampilkan sebaran titik koordinat kegiatan di Jabodetabek lengkap dengan legenda warna kategori, daftar kartu sinkron, dan popup pemilihan shift.
   - **Smart Matching**: Menghitung skor kecocokan (`0–100%`) secara dinamis berdasarkan irisan minat kategori isu (`+45%`), keahlian relawan (`hingga +40%`), dan kesamaan wilayah domisili (`+15%`).

6. **Performa Ringan & Compact Mobile-First UX**
   - Seluruh foto kegiatan menggunakan fotografi komunitas Indonesia lokal terkompresi (`50–79 KB`) tanpa ketergantungan CDN gambar eksternal.
   - Komponen berat (`Leaflet`, `QRCode`, `AdminWorkspace`, `OrganizerWorkspace`, dan seluruh modal) dimuat secara *lazy-loaded* (`defineAsyncComponent`).
   - Di perangkat mobile (`<= 768px`), navigasi otomatis beradaptasi menjadi **Fixed Bottom Navigation Bar**, kartu kegiatan menjadi **Compact Horizontal Cards**, dan dialog menggunakan **Bottom-Sheet Modals**.

---

## Arsitektur 3 Portal Pengguna

### 1. Portal Publik & Relawan (`resources/js/pages/PublicPortal.vue`)
- **Jelajahi Aksi**: Hero ringkas, statistik dampak platform real-time, rak *Smart Matching* (**Cocok Untukmu**), pencarian kata kunci, filter chip kategori & kota Jabodetabek, serta pengurutan.
- **Peta Aksi**: Peta interaktif Leaflet dengan klik-fokus lokasi dan akses langsung ke pemilihan shift.
- **Organisasi Mitra**: Direktori komunitas terverifikasi beserta jumlah kegiatan, relawan, rating ulasan, dan filter kegiatan per organisasi.
- **Cek Sertifikat**: Portal publik pencarian nomor E-Sertifikat beserta informasi penerima, legalitas organisasi penerbit, dan hash SHA-256.
- **Portofolio Relawan**: Ringkasan jam kontribusi sah, progress target jam bulanan, grafik distribusi isu, lencana pencapaian, daftar tiket & input cepat **Kode Sesi Check-In Hari-H**, galeri **E-Sertifikat PDF**, ulasan bintang pasca-kegiatan, dan daftar kegiatan tersimpan (*bookmark*).

### 2. Workspace Organisasi (`resources/js/pages/OrganizerWorkspace.vue`)
- **Ringkasan**: KPI kegiatan aktif, total pendaftar lintas shift, jumlah relawan sudah check-in, dan total sertifikat diterbitkan.
- **Kegiatan & Shift**: Form pembuatan & pengeditan kegiatan dengan *Dynamic Multi-Role & Shift Builder* (tambah/hapus divisi, jadwal shift, kuota, keahlian relevan, dan pin koordinat peta Jabodetabek), tandai kegiatan selesai, atau hapus kegiatan.
- **Absensi & E-Sertifikat**: Menampilkan **Kode Sesi Check-In Hari-H & QR Sesi**, tombol acak ulang kode, filter status peserta, tombol **Validasi Semua Check-In** (*bulk issue certificates*), validasi satuan, serta tolak pendaftar (otomatis mengembalikan slot kuota).
- **Profil Organisasi**: Pembaruan nama komunitas, nomor legalitas/SK, kategori fokus, wilayah, website, dan deskripsi.

### 3. Admin Control Center (`resources/js/pages/AdminWorkspace.vue`)
- **Analitik Ekosistem**: KPI seluruh platform, peringatan antrean verifikasi/moderasi, grafik batang distribusi kategori isu & wilayah Jabodetabek, serta aktivitas terbaru.
- **Verifikasi Organisasi**: Tinjau pengajuan komunitas baru (termasuk nomor legalitas & PIC) untuk disetujui (`Terverifikasi`) atau ditolak beserta catatan alasan.
- **Moderasi Kegiatan**: Tinjau pengajuan kegiatan & pembagian shift sebelum dipublikasikan ke portal publik, dilengkapi panel pengawasan peserta per kegiatan.
- **Direktori Pengguna**: Pencarian seluruh pengguna (*Admin*, *Organisasi*, *Relawan*) beserta jumlah partisipasi dan jam kontribusi sah.
- **Sertifikat & Log Audit**: Registri seluruh E-Sertifikat resmi yang telah terbit dan catatan jejak audit sistem (`activity_logs`).

---

## Skema Database Relasional (9 Tabel)

Database MySQL **`aksikita`** didefinisikan pada `database/aksikita.sql`:

1. `users` — Akun multi-role (`volunteer`, `organizer`, `admin`), domisili, bio, target jam bulanan, serta kolom JSON `interests` dan `skills`.
2. `organizations` — Profil komunitas mitra, nomor legalitas (`legal_number`), warna identitas, dan status verifikasi (`pending`, `verified`, `rejected`).
3. `events` — Data kegiatan sosial, koordinat `latitude` & `longitude`, durasi jam, JSON `required_skills`, `checkin_code`, dan status moderasi (`pending`, `published`, `rejected`, `completed`).
4. `event_roles` — Pembagian divisi/peran & jadwal shift per kegiatan dengan `quota` dan `filled_count` yang dikunci secara transaksional.
5. `registrations` — Pendaftaran relawan pada `event_role_id` tertentu, status siklus (`pending`, `approved`, `rejected`, `checked_in`, `completed`), waktu check-in, validator, dan jam diperoleh.
6. `certificates` — E-Sertifikat resmi dengan `certificate_code` unik, `verification_hash` (SHA-256), nama peran, shift, dan jam kontribusi.
7. `reviews` — Ulasan dan rating bintang (`1–5`) dari relawan yang telah menyelesaikan kegiatan (`completed`).
8. `bookmarks` — Daftar kegiatan favorit yang disimpan pengguna.
9. `activity_logs` — Jejak audit seluruh aktivitas penting di platform.

---

## Struktur Proyek

```text
├── backend/
│   ├── Auth.php                          # Guard autentikasi, RBAC, & agregasi profil pengguna
│   ├── Database.php                      # Koneksi PDO persisten MySQL & pencatat activity_logs
│   ├── Response.php                      # Helper standar respons JSON & pembacaan payload
│   └── controllers/
│       ├── AdminController.php           # Analitik platform, verifikasi organisasi & moderasi kegiatan
│       ├── AuthController.php            # Bootstrap, login, registrasi relawan/organisasi, update profil
│       ├── CertificateController.php     # Verifikasi sertifikat publik & daftar sertifikat relawan
│       ├── EventController.php           # Query kegiatan + Smart Matching, CRUD shift, bookmark, ulasan
│       └── RegistrationController.php    # Booking shift FOR UPDATE, check-in kode sesi, penerbitan sertifikat
├── database/
│   └── aksikita.sql                      # DDL 9 tabel relasional + data awal komunitas Indonesia
├── public/
│   ├── api.php                           # Front-controller REST API
│   ├── db.php                            # Wrapper kompatibilitas koneksi database
│   ├── index.php                         # Entry HTML SPA pembaca manifest hasil build Vite
│   ├── build/                            # Output bundle produksi Vite (JS/CSS teroptimasi)
│   └── images/                           # Foto kegiatan relawan Indonesia lokal terkompresi
├── resources/
│   ├── css/
│   │   └── aksikita.css                  # Design tokens & utilitas Compact Mobile-First UI
│   └── js/
│       ├── app.js                        # Mount point Vue 3
│       ├── App.vue                       # Root orchestrator, lazy-loader, & global state
│       ├── services/api.js               # Klien HTTP Axios terpusat
│       ├── utils/format.js               # Formatter tanggal Indonesia, warna kategori, & konstanta
│       ├── pages/
│       │   ├── PublicPortal.vue          # Portal Publik & Portofolio Relawan
│       │   ├── OrganizerWorkspace.vue    # Workspace khusus Organisasi/Komunitas
│       │   └── AdminWorkspace.vue        # Control Center khusus Administrator
│       └── components/
│           ├── AuthModal.vue             # Modal Masuk, Daftar Relawan, & Daftar Organisasi
│           ├── EventCard.vue             # Kartu kegiatan responsif (grid desktop & horizontal mobile)
│           ├── EventDetailModal.vue      # Detail aksi, pemilih shift, check-in kode, & form ulasan
│           ├── EventFormModal.vue        # Builder kegiatan & multi-shift untuk organisasi
│           ├── MapExplorer.vue           # Peta interaktif Leaflet + OpenStreetMap
│           ├── CertificateModal.vue      # Tampilan cetak PDF E-Sertifikat ber-QR Code
│           ├── CertificateVerifyView.vue # Halaman verifikasi keaslian E-Sertifikat publik
│           └── ProfileSettingsModal.vue  # Pengaturan profil, target bulanan, minat, & keahlian
├── index.php                             # Redirect otomatis root folder ke public/index.php
├── package.json                          # Konfigurasi dependensi frontend & skrip Vite
└── vite.config.js                        # Konfigurasi build relatif & pemisahan vendor chunks
```

---

## Daftar Endpoint REST API

Seluruh endpoint diakses melalui `public/api.php?action=<nama_action>`:

- **Autentikasi & Profil**: `bootstrap` (`GET`), `login` (`POST`), `register_volunteer` (`POST`), `register_organization` (`POST`), `logout` (`POST`), `update_profile` (`POST`), `update_organization` (`POST`).
- **Kegiatan, Bookmark & Ulasan**: `toggle_bookmark` (`POST`), `my_hosted_events` (`GET`), `create_event` (`POST`), `update_event` (`POST`), `regenerate_checkin` (`POST`), `complete_event` (`POST`), `delete_event` (`POST`), `submit_review` (`POST`).
- **Pendaftaran Shift, Check-In & Validasi**: `register_event` (`POST`), `unregister_event` (`POST`), `checkin_code` (`POST`), `verify_participant` (`POST`), `bulk_verify` (`POST`), `reject_participant` (`POST`).
- **E-Sertifikat**: `verify_certificate&code=...` (`GET` publik), `my_certificates` (`GET`).
- **Administrasi**: `admin_overview` (`GET`), `admin_verify_org` (`POST`), `admin_moderate_event` (`POST`).

---

## Panduan Instalasi & Menjalankan di XAMPP

1. **Jalankan Layanan XAMPP**
   Aktifkan **Apache** dan **MySQL** melalui XAMPP Control Panel.
2. **Impor Database `aksikita`**
   Impor file `database/aksikita.sql` melalui `http://localhost/phpmyadmin` atau terminal MySQL:
   ```powershell
   Get-Content database\aksikita.sql | C:\xampp\mysql\bin\mysql.exe -u root
   ```
3. **Instalasi & Build Frontend** *(opsional bila mengubah kode di `resources/`)*
   ```bash
   npm install
   npm run build
   ```
4. **Buka Aplikasi di Browser**
   Akses folder proyek di `htdocs` (misal: `http://localhost/PWL/VolunteerHub/public/index.php` atau `http://localhost/PWL/AksiKita/` bila folder di-rename menjadi `AksiKita`).

---

## Kredensial Awal Sistem & Skenario Pengujian

Pengguna dapat mendaftarkan akun **Relawan** maupun **Organisasi** baru secara langsung melalui formulir registrasi di aplikasi. Untuk menguji alur lengkap lintas peran sejak awal, tersedia akun dan data terverifikasi berikut di database:

| Peran | Nama | Email | Kata Sandi | Catatan Pengujian |
| :--- | :--- | :--- | :--- | :--- |
| **Administrator** | Nadira Kusuma | `admin@aksikita.id` | `admin123` | Meninjau 1 organisasi *pending* (*Dapur Berbagi Bekasi*) & 1 kegiatan *pending* (*Audit Sampah Sungai Ciliwung*) |
| **Organisasi Terverifikasi** | Raka Mahendra | `raka@pedulilaut.id` | `organisasi123` | Mengelola *Komunitas Peduli Laut Jakarta* & memvalidasi relawan yang sudah `checked_in` (*Maya Putri Lestari*) |
| **Organisasi Terverifikasi** | Sinta Rahmawati | `sinta@depokmengajar.org` | `organisasi123` | Mengelola *Depok Dev & Literasi Mengajar* (Kode Check-In kegiatan Coding Depok: `CODE-88X`) |
| **Relawan** | Andi Pratama | `andi.pratama@gmail.com` | `relawan123` | Memiliki E-Sertifikat `AK-2026-0001-0005` & jadwal aktif *Workshop Coding Depok* (siap dites Check-In dengan kode `CODE-88X`) |

### Skenario Uji Cepat End-to-End (Untuk Demo UAS)
1. **Registrasi Relawan & Smart Matching**: Buka menu **Masuk** → tab **Relawan**, pilih chip **Minat Isu Sosial** & **Keahlian**, lalu buat akun. Rak **Cocok Untukmu** otomatis menampilkan skor kecocokan kegiatan.
2. **Eksplorasi Peta & Booking Shift**: Buka **Peta Aksi**, klik pin lokasi kegiatan → **Pilih Peran & Shift** → daftar pada salah satu divisi dan amati kuota berkurang secara transaksional.
3. **Check-In Hari-H & Terbit E-Sertifikat**: Masuk sebagai `andi.pratama@gmail.com` → buka **Portofolio** → masukkan kode sesi `CODE-88X` pada tiket *Workshop Coding Depok*. Kemudian masuk sebagai `sinta@depokmengajar.org` → menu **Absensi** → klik **Validasi** untuk menerbitkan E-Sertifikat otomatis.
4. **Verifikasi Sertifikat Publik**: Buka menu **Cek Sertifikat** (atau akses `?verify=AK-2026-0001-0005`) tanpa login untuk melihat bukti keaslian dokumen beserta sidik jari SHA-256.
