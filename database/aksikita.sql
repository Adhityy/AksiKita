-- =====================================================================
-- AksiKita — Normalized Database Schema & Initial Platform Data
-- Multi-Role Platform: Relawan, Organisasi Terverifikasi, Admin
-- Features: Multi-Role Shifts, Concurrency-Safe Quotas, QR/Code Check-In,
--           Auto E-Certificates + Public Verification, Map Geolocation,
--           Smart Matching, Post-Event Reviews, Audit Trail
-- =====================================================================

DROP DATABASE IF EXISTS `aksikita`;
CREATE DATABASE `aksikita`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `aksikita`;

-- 1. USERS
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `city` VARCHAR(60) NOT NULL DEFAULT 'Jakarta',
  `bio` VARCHAR(280) NULL,
  `role` VARCHAR(80) NOT NULL DEFAULT 'Relawan Aktif',
  `account_type` ENUM('volunteer', 'organizer', 'admin') NOT NULL DEFAULT 'volunteer',
  `monthly_goal` INT NOT NULL DEFAULT 20,
  `interests` JSON NULL,
  `skills` JSON NULL,
  `notifications` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_type` (`account_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. ORGANIZATIONS
CREATE TABLE `organizations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `name` VARCHAR(140) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `category` ENUM('Lingkungan', 'Pendidikan', 'Kesehatan', 'Sosial') NOT NULL DEFAULT 'Lingkungan',
  `city` ENUM('Jakarta', 'Bogor', 'Depok', 'Tangerang', 'Bekasi') NOT NULL DEFAULT 'Jakarta',
  `legal_number` VARCHAR(80) NULL,
  `description` TEXT NULL,
  `website` VARCHAR(200) NULL,
  `logo_color` VARCHAR(20) NOT NULL DEFAULT '#064e3b',
  `verification_status` ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
  `rejection_reason` VARCHAR(255) NULL,
  `verified_by` INT UNSIGNED NULL,
  `verified_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_org_slug` (`slug`),
  KEY `idx_org_status` (`verification_status`),
  CONSTRAINT `fk_org_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_org_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. EVENTS
CREATE TABLE `events` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organization_id` INT UNSIGNED NOT NULL,
  `created_by` INT UNSIGNED NULL,
  `title` VARCHAR(160) NOT NULL,
  `category` ENUM('Lingkungan', 'Pendidikan', 'Kesehatan', 'Sosial') NOT NULL,
  `area` ENUM('Jakarta', 'Bogor', 'Depok', 'Tangerang', 'Bekasi') NOT NULL DEFAULT 'Jakarta',
  `event_date` DATE NOT NULL,
  `event_time` VARCHAR(60) NOT NULL DEFAULT '08:00 - 12:00 WIB',
  `hours` INT NOT NULL DEFAULT 4,
  `location` VARCHAR(180) NOT NULL,
  `latitude` DECIMAL(10, 7) NOT NULL DEFAULT -6.2087634,
  `longitude` DECIMAL(10, 7) NOT NULL DEFAULT 106.8455990,
  `description` TEXT NULL,
  `image` VARCHAR(500) NOT NULL,
  `required_skills` JSON NULL,
  `checkin_code` VARCHAR(16) NOT NULL,
  `featured` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('pending', 'published', 'rejected', 'completed') NOT NULL DEFAULT 'published',
  `review_note` VARCHAR(255) NULL,
  `reviewed_by` INT UNSIGNED NULL,
  `reviewed_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_events_status` (`status`),
  KEY `idx_events_area` (`area`),
  KEY `idx_events_category` (`category`),
  CONSTRAINT `fk_event_org` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_event_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_event_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. EVENT ROLES & SHIFTS (Concurrency-Safe Quota per Role/Shift)
CREATE TABLE `event_roles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_id` INT UNSIGNED NOT NULL,
  `role_name` VARCHAR(100) NOT NULL,
  `shift_label` VARCHAR(80) NOT NULL DEFAULT 'Shift Penuh',
  `description` VARCHAR(255) NULL,
  `quota` INT UNSIGNED NOT NULL DEFAULT 15,
  `filled_count` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_roles_event` (`event_id`),
  CONSTRAINT `fk_role_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. REGISTRATIONS
CREATE TABLE `registrations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `event_id` INT UNSIGNED NOT NULL,
  `event_role_id` INT UNSIGNED NOT NULL,
  `note` VARCHAR(255) NULL,
  `status` ENUM('pending', 'approved', 'rejected', 'checked_in', 'completed') NOT NULL DEFAULT 'approved',
  `check_in_at` TIMESTAMP NULL,
  `verified_by` INT UNSIGNED NULL,
  `verified_at` TIMESTAMP NULL,
  `hours_earned` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reg_user_event` (`user_id`, `event_id`),
  KEY `idx_reg_status` (`status`),
  CONSTRAINT `fk_reg_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reg_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reg_role` FOREIGN KEY (`event_role_id`) REFERENCES `event_roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reg_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. CERTIFICATES (Verifiable Public E-Certificates)
CREATE TABLE `certificates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `registration_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `event_id` INT UNSIGNED NOT NULL,
  `organization_id` INT UNSIGNED NOT NULL,
  `certificate_code` VARCHAR(40) NOT NULL,
  `verification_hash` VARCHAR(64) NOT NULL,
  `role_name` VARCHAR(100) NOT NULL,
  `shift_label` VARCHAR(80) NOT NULL,
  `hours_earned` INT UNSIGNED NOT NULL DEFAULT 4,
  `issued_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cert_reg` (`registration_id`),
  UNIQUE KEY `uq_cert_code` (`certificate_code`),
  CONSTRAINT `fk_cert_reg` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cert_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cert_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cert_org` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. REVIEWS (Post-Event Volunteer Feedback)
CREATE TABLE `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `comment` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_review_user_event` (`user_id`, `event_id`),
  CONSTRAINT `fk_rev_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rev_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. BOOKMARKS
CREATE TABLE `bookmarks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `event_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bm_user_event` (`user_id`, `event_id`),
  CONSTRAINT `fk_bm_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bm_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. ACTIVITY LOGS (Admin Audit Trail)
CREATE TABLE `activity_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `actor_id` INT UNSIGNED NULL,
  `action` VARCHAR(60) NOT NULL,
  `target_type` VARCHAR(40) NOT NULL,
  `target_id` INT UNSIGNED NULL,
  `summary` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_logs_created` (`created_at`),
  CONSTRAINT `fk_log_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- INITIAL PLATFORM ACCOUNTS & ACTIVITIES
-- =====================================================================

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `city`, `bio`, `role`, `account_type`, `monthly_goal`, `interests`, `skills`, `notifications`) VALUES
  (1, 'Nadira Kusuma', 'admin@aksikita.id', '$2y$10$F0QscjGPhoMKlFJSeRO2G.e6WnpJYB3HCBX/h9o/oS1dpmHgCyOoa', 'Jakarta', 'Administrator Platform AksiKita & Verifikator Komunitas', 'Administrator Platform', 'admin', 20, '["Lingkungan","Pendidikan","Kesehatan","Sosial"]', '["Manajemen Program","Verifikasi"]', 1),
  (2, 'Raka Mahendra', 'raka@pedulilaut.id', '$2y$10$9xOGUegXAizyW7Ce/Cv6BOiKzeGboehxFJPVtjf9UFHOAJV02Yq0a', 'Jakarta', 'Koordinator Aksi Pesisir & Edukasi Lingkungan Jabodetabek', 'Koordinator Organisasi', 'organizer', 24, '["Lingkungan","Pendidikan"]', '["Koordinasi Lapangan","Logistik"]', 1),
  (3, 'Sinta Rahmawati', 'sinta@depokmengajar.org', '$2y$10$9xOGUegXAizyW7Ce/Cv6BOiKzeGboehxFJPVtjf9UFHOAJV02Yq0a', 'Depok', 'Pendiri gerakan literasi dan teknologi untuk pelajar', 'Koordinator Organisasi', 'organizer', 20, '["Pendidikan","Sosial"]', '["Pengajaran","Mentoring"]', 1),
  (4, 'dr. Bagas Wibowo', 'bagas@relawanmedis.id', '$2y$10$9xOGUegXAizyW7Ce/Cv6BOiKzeGboehxFJPVtjf9UFHOAJV02Yq0a', 'Tangerang', 'Koordinator layanan kesehatan masyarakat & donor darah', 'Koordinator Organisasi', 'organizer', 20, '["Kesehatan","Sosial"]', '["Medis Dasar","Pertolongan Pertama"]', 1),
  (5, 'Andi Pratama', 'andi.pratama@gmail.com', '$2y$10$4vRZ8midek4yK.EZUskwRubkdk2sFeo3tdh4FcKI3jMqcSHNaF2Wy', 'Jakarta', 'Mahasiswa teknik yang aktif di aksi lingkungan, mentoring coding, dan dokumentasi sosial.', 'Relawan Aktif', 'volunteer', 20, '["Lingkungan","Pendidikan"]', '["Dokumentasi","Logistik","Pengajaran","IT & Coding"]', 1),
  (6, 'Maya Putri Lestari', 'maya.lestari@gmail.com', '$2y$10$4vRZ8midek4yK.EZUskwRubkdk2sFeo3tdh4FcKI3jMqcSHNaF2Wy', 'Bogor', 'Desainer grafis dan relawan literasi anak.', 'Relawan Kreatif', 'volunteer', 16, '["Pendidikan","Sosial"]', '["Dokumentasi","Desain & Media","Pengajaran"]', 1),
  (7, 'Dimas Arya', 'dimas@dapurberbagi.org', '$2y$10$9xOGUegXAizyW7Ce/Cv6BOiKzeGboehxFJPVtjf9UFHOAJV02Yq0a', 'Bekasi', 'Inisiator bank makanan & dapur umum untuk warga prasejahtera Bekasi.', 'Koordinator Organisasi', 'organizer', 20, '["Sosial"]', '["Logistik","Koordinasi Lapangan"]', 1);

INSERT INTO `organizations` (`id`, `user_id`, `name`, `slug`, `category`, `city`, `legal_number`, `description`, `website`, `logo_color`, `verification_status`, `verified_by`, `verified_at`) VALUES
  (1, 2, 'Komunitas Peduli Laut Jakarta', 'peduli-laut-jakarta', 'Lingkungan', 'Jakarta', 'AHU-0048219.AH.01.07.2023', 'Gerakan konservasi pesisir utara Jakarta, pengurangan sampah plastik laut, dan edukasi ekosistem bahari.', 'https://pedulilaut.id', '#065f46', 'verified', 1, '2026-10-12 09:00:00'),
  (2, 3, 'Depok Dev & Literasi Mengajar', 'depok-dev-mengajar', 'Pendidikan', 'Depok', 'AHU-0091420.AH.01.07.2024', 'Komunitas pengajar sukarela untuk kelas literasi anak, coding dasar pelajar SMA/SMK, dan taman baca warga.', 'https://depokmengajar.org', '#1d4ed8', 'verified', 1, '2026-10-18 10:30:00'),
  (3, 4, 'Relawan Medis & Donor Jabodetabek', 'relawan-medis-jabodetabek', 'Kesehatan', 'Tangerang', 'AHU-0033182.AH.01.07.2022', 'Jaringan tenaga medis dan relawan kesehatan untuk donor darah, skrining gizi, serta posyandu keliling.', 'https://relawanmedis.id', '#be123c', 'verified', 1, '2026-11-01 14:15:00'),
  (4, 2, 'Bogor Hijau Lestari', 'bogor-hijau-lestari', 'Lingkungan', 'Bogor', 'AHU-0077211.AH.01.07.2023', 'Inisiatif reboisasi perkotaan, pembibitan pohon produktif, dan kebun komunitas ramah iklim di Bogor.', 'https://bogorhijau.id', '#15803d', 'verified', 1, '2026-11-05 11:00:00'),
  (5, 7, 'Dapur Berbagi Bekasi', 'dapur-berbagi-bekasi', 'Sosial', 'Bekasi', 'SK-KOM-BKS-2026-089', 'Komunitas distribusi paket makanan bergizi mingguan dan pengurangan food waste untuk pekerja informal di Bekasi.', 'https://dapurberbagi.org', '#c2410c', 'pending', NULL, NULL);

INSERT INTO `events` (`id`, `organization_id`, `created_by`, `title`, `category`, `area`, `event_date`, `event_time`, `hours`, `location`, `latitude`, `longitude`, `description`, `image`, `required_skills`, `checkin_code`, `featured`, `status`, `reviewed_by`, `reviewed_at`) VALUES
  (1, 1, 2, 'Gotong Royong Bersih Pantai Ancol', 'Lingkungan', 'Jakarta', '2026-12-20', '06:30 - 10:30 WIB', 4, 'Pantai Carnaval Ancol, Jakarta Utara', -6.1182450, 106.8548320, 'Aksi bersih pesisir Pantai Ancol dari sampah plastik sekali pakai bersama komunitas lokal. Sarung tangan, karung pilah, dan edukasi audit sampah disediakan panitia.', 'images/hero-1.webp', '["Logistik","Dokumentasi","Koordinasi Lapangan"]', 'ANCOL-26', 1, 'published', 1, '2026-12-01 08:00:00'),
  (2, 2, 3, 'Workshop Coding & Logika Gratis Pelajar', 'Pendidikan', 'Depok', '2026-12-28', '09:00 - 14:00 WIB', 5, 'Depok Creative Hub, Jl. Margonda Raya, Depok', -6.3727890, 106.8323210, 'Menjadi mentor kelas pengenalan HTML, CSS, dan logika pemrograman untuk pelajar SMA/SMK se-Depok. Cocok bagi relawan bidang IT, desain, maupun fasilitator kelas.', 'images/events/coding-depok.jpg', '["IT & Coding","Pengajaran","Dokumentasi"]', 'CODE-88X', 1, 'published', 1, '2026-12-03 09:00:00'),
  (3, 3, 4, 'Donor Darah & Cek Kesehatan Balai Kota', 'Kesehatan', 'Jakarta', '2026-12-30', '08:00 - 12:00 WIB', 4, 'Pendopo Balai Kota DKI, Jakarta Pusat', -6.1812090, 106.8283830, 'Mendukung registrasi pendonor, alur skrining tekanan darah, dan distribusi paket nutrisi pasca-donor bersama PMI DKI Jakarta.', 'images/events/donor-pmi.jpg', '["Medis Dasar","Komunikasi","Logistik"]', 'PMI-409A', 1, 'published', 1, '2026-12-04 10:00:00'),
  (4, 4, 2, 'Penanaman 500 Bibit Pohon Kota Bogor', 'Lingkungan', 'Bogor', '2027-01-04', '07:00 - 11:00 WIB', 4, 'Taman Sempur & Sempadan Ciliwung, Bogor', -6.5912810, 106.8012930, 'Penanaman 500 bibit pohon peneduh dan buah untuk memperkuat resapan air dan ruang terbuka hijau kota Bogor.', 'images/events/tanam-bogor.jpg', '["Koordinasi Lapangan","Logistik","Dokumentasi"]', 'BOGOR-5H', 0, 'published', 1, '2026-12-05 11:00:00'),
  (5, 2, 3, 'Kelas Literasi & Dongeng Anak Senen', 'Pendidikan', 'Jakarta', '2027-01-09', '09:00 - 13:00 WIB', 4, 'Rumah Singgah Sahabat Anak, Senen, Jakarta Pusat', -6.1765420, 106.8428910, 'Pendampingan belajar membaca, berhitung kreatif, dan sesi mendongeng interaktif untuk anak-anak prasejahtera di kawasan Senen.', 'images/events/literasi-senen.jpg', '["Pengajaran","Desain & Media","Komunikasi"]', 'BACA-77K', 0, 'published', 1, '2026-12-06 13:00:00'),
  (6, 3, 4, 'Posyandu Keliling & Edukasi Gizi Tangerang', 'Kesehatan', 'Tangerang', '2027-01-14', '08:00 - 12:00 WIB', 4, 'Alun-Alun Ahmad Yani, Kota Tangerang', -6.1714820, 106.6302910, 'Layanan cek gula darah, konsultasi gizi seimbang untuk balita dan lansia, serta pendataan kesehatan keluarga.', 'images/events/posyandu-tangerang.jpg', '["Medis Dasar","Logistik","Komunikasi"]', 'SEHAT-91', 0, 'published', 1, '2026-12-08 09:00:00'),
  (7, 1, 2, 'Konservasi Mangrove & Pelepasan Tukik', 'Lingkungan', 'Jakarta', '2027-01-18', '06:30 - 12:30 WIB', 6, 'Ekowisata Mangrove PIK, Jakarta Utara', -6.1054210, 106.7358120, 'Penanaman 300 bibit mangrove, pembersihan area pesisir, dan pendataan vegetasi pesisir utara Jakarta bersama ahli konservasi.', 'images/events/mangrove-pik.jpg', '["Koordinasi Lapangan","Dokumentasi","Logistik"]', 'MGRV-312', 1, 'published', 1, '2026-12-10 08:30:00'),
  (8, 2, 3, 'Gerakan Pojok Baca Ceria Bekasi', 'Pendidikan', 'Bekasi', '2027-01-24', '09:00 - 13:00 WIB', 4, 'Perpustakaan Umum Daerah, Bekasi Selatan', -6.2473920, 106.9923810, 'Katalogisasi donasi buku anak, menata ruang baca ramah anak, dan memandu sesi kreasi seni kertas untuk siswa SD.', 'images/events/pojok-baca-bekasi.jpg', '["Pengajaran","Desain & Media","Logistik"]', 'BUKU-502', 0, 'published', 1, '2026-12-11 10:00:00'),
  (9, 1, 2, 'Audit Sampah Sungai Ciliwung & Edukasi Warga', 'Lingkungan', 'Depok', '2027-02-02', '07:30 - 11:30 WIB', 4, 'Saung Komunitas Ciliwung, Bojong Pondok Terong, Depok', -6.4256100, 106.8091200, 'Pengajuan aksi susur sungai, pemilahan sampah anorganik, dan pelatihan kompos rumah tangga bersama warga bantaran.', 'images/hero-2.webp', '["Logistik","Koordinasi Lapangan","Dokumentasi"]', 'CLWG-104', 0, 'pending', NULL, NULL);

-- EVENT ROLES & SHIFTS
INSERT INTO `event_roles` (`id`, `event_id`, `role_name`, `shift_label`, `description`, `quota`, `filled_count`) VALUES
  (1, 1, 'Relawan Sapu Pesisir', 'Shift Pagi (06:30 - 10:30)', 'Pengumpulan & pemilahan sampah plastik pesisir', 30, 1),
  (2, 1, 'Tim Logistik & Penimbangan', 'Shift Pagi (06:00 - 10:30)', 'Distribusi karung, sarung tangan, dan pencatatan berat sampah', 12, 1),
  (3, 1, 'Dokumentasi & Publikasi', 'Shift Pagi (06:30 - 10:30)', 'Foto, video pendek, dan wawancara singkat peserta', 6, 0),
  (4, 2, 'Mentor Coding (HTML/CSS)', 'Shift Sesi 1 (09:00 - 14:00)', 'Mendampingi kelompok 5 pelajar menyelesaikan proyek web mini', 15, 1),
  (5, 2, 'Fasilitator Kelas & Registrasi', 'Shift Penuh (08:30 - 14:00)', 'Registrasi peserta, manajemen modul, dan ice breaking', 10, 0),
  (6, 2, 'Dokumentasi & Media', 'Shift Penuh (09:00 - 14:00)', 'Liputan foto kelas dan testimoni pelajar', 5, 0),
  (7, 3, 'Petugas Registrasi Pendonor', 'Shift Pagi (08:00 - 10:00)', 'Membantu pengisian formulir & antrean digital pendonor', 20, 0),
  (8, 3, 'Tim Konsumsi & Pemulihan', 'Shift Siang (10:00 - 12:00)', 'Membagikan paket nutrisi dan memantau kenyamanan pendonor', 18, 0),
  (9, 3, 'Relawan Medis Pendamping', 'Shift Penuh (08:00 - 12:00)', 'Membantu tenaga PMI pada tahap skrining awal', 10, 0),
  (10, 4, 'Tim Tanam Bibit', 'Shift Pagi (07:00 - 11:00)', 'Penanaman & penyiraman bibit pohon di titik resapan', 40, 0),
  (11, 4, 'Tim Logistik Bibit', 'Shift Pagi (06:30 - 11:00)', 'Distribusi bibit, pupuk organik, dan peralatan tanam', 15, 0),
  (12, 5, 'Pengajar Baca & Hitung', 'Shift Pagi (09:00 - 13:00)', 'Pendampingan belajar kelompok kecil usia 6-12 tahun', 16, 0),
  (13, 5, 'Pendongeng & Permainan Kreatif', 'Shift Pagi (09:00 - 13:00)', 'Membawakan cerita edukatif dan aktivitas menggambar', 8, 0),
  (14, 6, 'Pendata Kesehatan Warga', 'Shift Pagi (08:00 - 12:00)', 'Pencatatan tinggi/berat balita dan hasil skrining lansia', 20, 0),
  (15, 6, 'Edukator Gizi Seimbang', 'Shift Pagi (08:00 - 12:00)', 'Penyuluhan ringan tentang menu sehat keluarga', 12, 0),
  (16, 7, 'Penanam Mangrove', 'Shift Pagi (06:30 - 11:30)', 'Menanam bibit mangrove di zona lumpur konservasi', 25, 0),
  (17, 7, 'Dokumentasi Alam', 'Shift Pagi (06:30 - 12:30)', 'Dokumentasi kegiatan dan edukasi konten lingkungan', 6, 0),
  (18, 8, 'Kurator & Katalog Buku', 'Shift Pagi (09:00 - 13:00)', 'Menyortir, melabeli, dan menata buku donasi anak', 18, 0),
  (19, 8, 'Fasilitator Kreasi Anak', 'Shift Pagi (09:00 - 13:00)', 'Memandu kelas origami dan membaca nyaring', 12, 0),
  (20, 9, 'Relawan Susur & Pilah', 'Shift Pagi (07:30 - 11:30)', 'Pembersihan bantaran sungai dan pencatatan jenis sampah', 20, 0),
  (21, 9, 'Fasilitator Pelatihan Kompos', 'Shift Pagi (08:00 - 11:30)', 'Praktik pengolahan sampah organik rumah tangga', 10, 0);

-- REGISTRATIONS
INSERT INTO `registrations` (`id`, `user_id`, `event_id`, `event_role_id`, `note`, `status`, `check_in_at`, `verified_by`, `verified_at`, `hours_earned`) VALUES
  (1, 5, 1, 1, 'Membawa tumbler pribadi dan siap membantu pilah plastik.', 'completed', '2026-12-20 06:35:00', 2, '2026-12-20 10:45:00', 4),
  (2, 6, 1, 2, 'Siap bantu pencatatan logistik & dokumentasi ringan.', 'checked_in', '2026-12-20 06:40:00', NULL, NULL, 0),
  (3, 5, 2, 4, 'Berpengalaman mengajar dasar HTML, CSS, dan Vue untuk pemula.', 'approved', NULL, NULL, NULL, 0);

-- VERIFIABLE E-CERTIFICATES
INSERT INTO `certificates` (`id`, `registration_id`, `user_id`, `event_id`, `organization_id`, `certificate_code`, `verification_hash`, `role_name`, `shift_label`, `hours_earned`, `issued_at`) VALUES
  (1, 1, 5, 1, 1, 'AK-2026-0001-0005', 'a7c9f21d4e8b603192f0c44d812e9b3f510a2e8c7d419f6a0b3e2c1d9a4f8b21', 'Relawan Sapu Pesisir', 'Shift Pagi (06:30 - 10:30)', 4, '2026-12-20 10:45:00');

-- REVIEWS
INSERT INTO `reviews` (`id`, `event_id`, `user_id`, `rating`, `comment`, `created_at`) VALUES
  (1, 1, 5, 5, 'Koordinasi panitia sangat rapi, peralatan lengkap, dan penjelasan audit sampah plastik membuka wawasan baru. Sangat direkomendasikan!', '2026-12-20 14:20:00');

-- BOOKMARKS
INSERT INTO `bookmarks` (`id`, `user_id`, `event_id`) VALUES
  (1, 5, 7);

-- AUDIT LOGS
INSERT INTO `activity_logs` (`actor_id`, `action`, `target_type`, `target_id`, `summary`, `created_at`) VALUES
  (1, 'org.verified', 'organization', 1, 'Memverifikasi legalitas Komunitas Peduli Laut Jakarta', '2026-12-01 07:30:00'),
  (1, 'event.approved', 'event', 1, 'Menyetujui & mempublikasikan "Gotong Royong Bersih Pantai Ancol"', '2026-12-01 08:00:00'),
  (2, 'attendance.verified', 'registration', 1, 'Memvalidasi kehadiran Andi Pratama & menerbitkan sertifikat AK-2026-0001-0005', '2026-12-20 10:45:00'),
  (7, 'org.registered', 'organization', 5, 'Dapur Berbagi Bekasi mengajukan verifikasi organisasi baru', '2026-12-23 11:15:00'),
  (2, 'event.submitted', 'event', 9, 'Mengajukan kegiatan baru "Audit Sampah Sungai Ciliwung & Edukasi Warga"', '2026-12-24 15:40:00');
