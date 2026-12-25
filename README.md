<div align="center">

# AksiKita

**Platform Kolaborasi Relawan, Manajemen Shift & E-Sertifikat Terverifikasi (Jabodetabek)**

![Vue.js](https://img.shields.io/badge/Vue_3-4FC08D?style=for-the-badge&logo=vuedotjs&logoColor=white)
![Vite](https://img.shields.io/badge/Vite_4-646CFF?style=for-the-badge&logo=vite&logoColor=white)
![PHP](https://img.shields.io/badge/PHP_8.2-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL_InnoDB-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Leaflet](https://img.shields.io/badge/Leaflet-199900?style=for-the-badge&logo=leaflet&logoColor=white)

<img src="./public/images/hero-1.webp" alt="AksiKita Platform" width="760" />

</div>

---

## Ringkasan Proyek

**AksiKita** adalah platform web kolaborasi kerelawanan **Multi-Role** untuk wilayah **Jabodetabek** yang mengelola siklus penuh kegiatan sosial—mulai dari verifikasi legalitas organisasi, publikasi kegiatan multi-divisi & shift dengan penguncian kuota transaksi (*concurrency-safe*), eksplorasi peta interaktif, rekomendasi **Smart Matching**, absensi hari-H via kode sesi/QR, hingga penerbitan **E-Sertifikat kriptografi (SHA-256)** dengan portal verifikasi publik.

### Highlight Teknis
- **Kuota Anti-Overbooking (`SELECT ... FOR UPDATE`):** Pendaftaran shift dibungkus transaksi database MySQL `InnoDB` dengan *row-level locking* untuk mencegah *race condition*.
- **E-Sertifikat Ber-QR & Verifikasi Publik (`SHA-256`):** Otomatis menerbitkan sertifikat dengan kode unik (`AK-TAHUN-KEGIATAN-RELAWAN`) dan sidik jari kriptografi SHA-256 yang dapat diverifikasi publik tanpa login (`?verify=...`).
- **Smart Matching (0–100%):** Menghitung kecocokan kegiatan secara dinamis berdasarkan minat isu (`+45%`), keahlian relawan (`hingga +40%`), dan domisili (`+15%`).
- **Check-In Lapangan via Kode Sesi / QR:** Mendukung validasi kehadiran satuan maupun *bulk validation* sekali klik beserta akumulasi jam kontribusi otomatis.
- **Peta Interaktif & Lazy-Loaded SPA:** Integrasi **Leaflet 1.9 + OpenStreetMap** dengan *async component splitting* (`defineAsyncComponent`) dan antarmuka *mobile-first* (bottom nav & bottom-sheet modals).

---

## Arsitektur 3 Portal Pengguna

| Portal | Peran | Kemampuan Utama |
| --- | --- | --- |
| **Portal Publik & Relawan** | `Public` / `Volunteer` | Eksplorasi & filter kegiatan, Peta Aksi Leaflet, *Smart Matching* (**Cocok Untukmu**), pendaftaran shift, check-in kode sesi, portofolio jam kontribusi, E-Sertifikat PDF, ulasan, dan bookmark. |
| **Workspace Organisasi** | `Organizer` | Dashboard KPI komunitas, *Dynamic Multi-Role & Shift Builder*, manajemen kode/QR check-in hari-H, validasi peserta satuan/massal, dan penerbitan E-Sertifikat otomatis. |
| **Admin Control Center** | `Admin` | Analitik ekosistem, verifikasi legalitas organisasi (`pending` → `verified`), moderasi kegiatan sebelum tayang, direktori pengguna, registri sertifikat, dan log audit. |

---

## Tech Stack

| Lapisan | Teknologi |
| --- | --- |
| **Frontend SPA** | Vue 3 (`<script setup>` Composition API), Vite 4, Axios, `lucide-vue-next` |
| **Peta & QR** | Leaflet 1.9 (OpenStreetMap), `qrcode` |
| **Backend API** | PHP 8.2+ (Strict Types, Controllers, RBAC Guards) |
| **Database** | MySQL / MariaDB (`InnoDB`, 9 Tabel Relasional, JSON Columns) |

---

## Struktur Proyek

```text
├── backend/
│   ├── Auth.php & Database.php           # Guard RBAC, PDO persisten & audit log
│   ├── Response.php                      # Helper respons JSON standar
│   └── controllers/                      # Auth, Event, Registration, Certificate, Admin
├── database/
│   └── aksikita.sql                      # Skema 9 tabel relasional + seed data awal
├── public/
│   ├── api.php & index.php               # Front-controller REST API & entry SPA
│   ├── build/                            # Bundle produksi Vite
│   └── images/                           # Aset foto komunitas lokal terkompresi
└── resources/
    ├── css/aksikita.css                  # Compact Mobile-First CSS
    └── js/
        ├── App.vue & services/api.js     # Root orchestrator & Axios client
        ├── pages/                        # PublicPortal, OrganizerWorkspace, AdminWorkspace
        └── components/                   # MapExplorer, EventFormModal, CertificateModal, dll.
```

---

## Dokumentasi Teknis & Setup

<details>
<summary><b>1. Skema Database Relasional (9 Tabel)</b></summary>

`users`, `organizations`, `events`, `event_roles`, `registrations`, `certificates`, `reviews`, `bookmarks`, dan `activity_logs` didefinisikan pada `database/aksikita.sql`.

</details>

<details>
<summary><b>2. Daftar Endpoint REST API (public/api.php?action=...)</b></summary>

- **Autentikasi & Profil:** `bootstrap`, `login`, `register_volunteer`, `register_organization`, `logout`, `update_profile`, `update_organization`
- **Kegiatan & Ulasan:** `toggle_bookmark`, `my_hosted_events`, `create_event`, `update_event`, `regenerate_checkin`, `complete_event`, `delete_event`, `submit_review`
- **Shift, Check-In & Validasi:** `register_event`, `unregister_event`, `checkin_code`, `verify_participant`, `bulk_verify`, `reject_participant`
- **E-Sertifikat:** `verify_certificate&code=...` (publik), `my_certificates`
- **Administrasi:** `admin_overview`, `admin_verify_org`, `admin_moderate_event`

</details>

<details>
<summary><b>3. Panduan Instalasi Lokal (XAMPP / MySQL) & Akun Demo</b></summary>

```powershell
# 1. Impor database aksikita ke MySQL
Get-Content database\aksikita.sql | C:\xampp\mysql\bin\mysql.exe -u root

# 2. (Opsional) Build ulang aset frontend Vite
npm install
npm run build
```

Akses melalui Apache XAMPP (misal `http://localhost/PWL/AksiKita/public/index.php`).

### Akun Pengujian Bawaan
| Peran | Email | Kata Sandi |
| --- | --- | --- |
| **Administrator** | `admin@aksikita.id` | `admin123` |
| **Organisasi (Peduli Laut)** | `raka@pedulilaut.id` | `organisasi123` |
| **Organisasi (Depok Mengajar)** | `sinta@depokmengajar.org` | `organisasi123` |
| **Relawan** | `andi.pratama@gmail.com` | `relawan123` |

*Catatan uji cepat:* Login sebagai `andi.pratama@gmail.com`, check-in tiket *Workshop Coding Depok* dengan kode `CODE-88X`, lalu validasi melalui akun `sinta@depokmengajar.org` untuk menerbitkan E-Sertifikat otomatis.

</details>
