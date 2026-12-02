# Manajemen Daftar Mobil (`pemweb-obe`)

## 1. Nama dan Tujuan Aplikasi
**Manajemen Daftar Mobil** adalah aplikasi web full-stack untuk mengelola inventaris kendaraan operasional/pool mobil secara terstruktur, aman, dan terdokumentasi. Aplikasi ini dikembangkan sebagai proyek semester individu pada mata kuliah Pemrograman Web (OBE 2026).

## 2. Masalah dan Pengguna Sasaran
Pengelolaan daftar kendaraan secara manual menyulitkan pemantauan kondisi unit (`Baik`, `Perlu Cek`, `Rusak`), jumlah armada, serta kontrol perubahan data.
Pengguna sasaran aplikasi:
- **Admin:** Mengelola penuh data kendaraan (lihat, tambah, ubah, hapus).
- **Petugas:** Memantau daftar kendaraan, menambah unit baru, dan memperbarui kondisi/jumlah unit.
- **Viewer:** Melihat, mencari, dan memfilter daftar kendaraan secara aman tanpa hak ubah/hapus.

## 3. Fitur Utama
- Autentikasi berbasis session (`PHP Session` dengan `HttpOnly` & `SameSite=Lax`), hashing password (`password_hash` / `password_verify`), dan proteksi CSRF (`X-CSRF-Token`).
- Otorisasi berbasis role (*Role-Based Access Control*): `admin`, `petugas`, dan `viewer`.
- CRUD inventaris kendaraan (`GET`, `POST`, `PUT`, `PATCH`, `DELETE`) terhubung ke database MySQL via PDO *prepared statements*.
- Pencarian kata kunci (`q`), filter `kondisi` dan `kategori`, serta pagination (`page` dan `limit`).
- Antarmuka HTML5 semantik, responsif hingga lebar 320px, tombol ganti tema, indikator status loading/error dengan tombol **Coba Lagi**, serta validasi input di client dan server.

## 4. Arsitektur dan Teknologi
- **Frontend:** HTML5, CSS3 (`css/styles.css`), JavaScript ES Module (`js/app.js`, `js/utils.js`).
- **Backend:** PHP 8.4 (kompatibel PHP 8.3+) dengan arsitektur REST API (`API/*.php`) dan middleware terpusat (`API/middleware.php`).
- **Basis Data:** MySQL 8 dengan PDO (`config/database.php`).
- **Lingkungan Lokal (Fallback):** Laragon 5 (Apache + MySQL + PHP).
- **Lingkungan Production:** Hostinger (LiteSpeed + PHP 8.4 + MySQL + HTTPS).

## 5. Persyaratan dan Instalasi (Laragon 5 + PHP 8.4)
1. Pastikan **Laragon 5** sudah terpasang dengan layanan Apache, MySQL, dan PHP 8.4 (atau cabang PHP 8.x yang didukung).
2. Letakkan proyek pada direktori `C:\laragon\www\pemweb-obe`.
3. Jalankan Laragon lalu klik **Start All**.
4. Buat database MySQL baru bernama `pemweb_obe`, lalu impor skema lengkap dari [schema.sql](schema.sql).
5. Salin `.env.example` menjadi `.env` dan sesuaikan kredensial database lokal.
6. Jalankan script seed user admin lewat terminal di folder proyek:
   ```bash
   php database/seed_user.php
   ```
7. Akses aplikasi melalui browser di `http://localhost/pemweb-obe/`.

## 6. Konfigurasi Environment
Aplikasi membaca konfigurasi sensitif dari file `.env` (tidak di-commit ke Git dan dilindungi `.htaccess`). Contoh variabel pada `.env.example`:
- `APP_ENV`, `APP_DEBUG`, `APP_KEY`
- `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`
- `SEED_PASSWORD` (minimal 8 karakter untuk `database/seed_user.php`)

## 7. Skema Database / ERD
Skema basis data lengkap tersedia di [schema.sql](schema.sql) (dapat langsung divisualisasikan dengan **Liam ERD**) dan terdiri dari tabel:
- **`users`**: Menyimpan akun pengguna sistem (`id`, `nama`, `email`, `password_hash`, `role`, `created_at`).
- **`alat`**: Menyimpan data inventaris mobil (`id`, `nama`, `kategori`, `jumlah`, `kondisi`, `created_at`).
- **`peminjaman`**: Menyimpan riwayat peminjaman dengan foreign key `user_id -> users(id)` dan `alat_id -> alat(id)`.
- **`admin`**: Tabel skema awal admin.

## 8. Dokumentasi API Aktual
Seluruh endpoint berada di bawah direktori `API/` dan mengembalikan format JSON (`Content-Type: application/json; charset=utf-8`). Endpoint tulis (`POST`, `PUT`, `PATCH`, `DELETE`) selain `API/login.php` mewajibkan session login aktif dan header `X-CSRF-Token`.

| Method | Endpoint | Tujuan | Auth/Role | Request | Response | Status Code |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `GET` | `/API/index.php` | Cek status dasar API | Publik | Tidak ada | `{"status":"success","message":"..."}` | `200` |
| `GET` | `/API/health.php` | Health check API & versi PHP | Publik | Tidak ada | `{"status":"healthy","message":"...","timestamp":"...","php_version":"..."}` | `200` / `405` |
| `POST` | `/API/login.php` | Autentikasi user & buat session | Publik | JSON `{"email","password"}` (`Content-Type: application/json`) | `{"status":"success","message":"Login berhasil.","data":{"id","nama","email","role","csrf_token"}}` | `200` / `400` / `401` / `405` / `415` / `422` |
| `GET` | `/API/me.php` | Ambil profil user yang sedang login | Wajib Login (`viewer`, `petugas`, `admin`) | Cookie `PHPSESSID` | `{"status":"success","data":{"id","nama","email","role","created_at","csrf_token"}}` | `200` / `401` / `405` |
| `POST` | `/API/logout.php` | Mengakhiri session user | Wajib Login + `X-CSRF-Token` | Cookie `PHPSESSID` + Header `X-CSRF-Token` | `{"status":"success","message":"Logout berhasil."}` | `200` / `401` / `403` / `405` |
| `GET` | `/API/alat.php` | Ambil daftar alat (cari, filter, pagination) | Publik | Query opsional: `kondisi`, `kategori`, `q`, `page`, `limit` | `{"status":"success","total":N,"data":[...],"pagination":{...}}` | `200` / `400` |
| `GET` | `/API/alat.php?id={id}` | Ambil detail satu alat berdasarkan `id` | Publik | Query `id` (angka bulat positif) | `{"status":"success","data":{"id","nama","kategori","jumlah","kondisi",...}}` | `200` / `400` / `404` |
| `POST` | `/API/alat.php` | Tambah data alat baru | `admin`, `petugas` + `X-CSRF-Token` | JSON `{"nama","kategori","jumlah","kondisi"}` | `{"status":"success","message":"Data alat berhasil ditambahkan.","data":{...}}` | `201` / `400` / `401` / `403` / `422` |
| `PUT` | `/API/alat.php?id={id}` | Perbarui seluruh field data alat | `admin`, `petugas` + `X-CSRF-Token` | Query `id` + JSON `{"nama","kategori","jumlah","kondisi"}` | `{"status":"success","message":"Data alat berhasil diperbarui.","data":{...}}` | `200` / `400` / `401` / `403` / `404` / `422` |
| `PATCH` | `/API/alat.php?id={id}` | Perbarui sebagian field data alat | `admin`, `petugas` + `X-CSRF-Token` | Query `id` + JSON minimal 1 field (`nama`/`kategori`/`jumlah`/`kondisi`) | `{"status":"success","message":"Data alat berhasil diperbarui.","data":{...}}` | `200` / `400` / `401` / `403` / `404` / `422` |
| `DELETE` | `/API/alat.php?id={id}` | Hapus data alat | `admin` + `X-CSRF-Token` | Query `id` (angka bulat positif) | Tidak ada body (`204 No Content`) | `204` / `400` / `401` / `403` / `404` / `409` |

## 9. Akun Demo / Role
Akun uji disiapkan sesuai [TEST_PLAN.md](TEST_PLAN.md) tanpa menyimpan password plaintext di repositori:

| Role | Email | Hak Akses |
| :--- | :--- | :--- |
| `admin` | `admin@pemweb.test` | Lihat, tambah, ubah, dan hapus data mobil |
| `petugas` | `petugas@pemweb.test` | Lihat, tambah, dan ubah data mobil |
| `viewer` | `viewer@pemweb.test` | Hanya melihat, mencari, dan memfilter data mobil |

## 10. Panduan Pengguna (User Guide)
Alur utama penggunaan: `Buka Aplikasi -> Masuk (Login) -> Cari / Filter / Kelola Data Mobil -> Lihat Hasil -> Keluar (Logout)`.
1. **Membuka Aplikasi:** Akses `https://royal-darkorchid-deer-55.hostingersite.com/` (atau `http://localhost/pemweb-obe/` untuk lokal). Pengunjung tetap bisa melihat daftar, mencari, dan memfilter kondisi kendaraan.
2. **Login:** Masuk menggunakan email dan password akun sesuai role (`admin`, `petugas`, atau `viewer`) untuk mengakses fitur manajemen data.
3. **Cari & Filter:** Gunakan kolom **Cari mobil**, tombol filter kondisi (**Semua**, **Baik**, **Perlu Cek**, **Rusak**), dropdown **Tampilkan** (`5`, `10`, `20 item`), serta tombol **Ganti Tema**.
4. **Tambah / Ubah / Hapus:** `admin` dan `petugas` dapat menambah/mengubah data mobil (nama minimal 3 karakter, kategori, jumlah >= 0, kondisi); hanya `admin` yang dapat menghapus data.
5. **Logout:** Klik tombol **Logout** setelah selesai agar sesi berakhir aman.

| Masalah Umum | Solusi |
| :--- | :--- |
| Gagal memuat data dan muncul tombol **Coba Lagi** | Cek koneksi internet atau pastikan layanan MySQL di Laragon aktif, lalu klik **Coba Lagi** |
| Tidak bisa tambah/ubah/hapus data | Pastikan sudah login dengan role yang sesuai (`petugas`/`admin` untuk tambah & ubah, `admin` untuk hapus) |
| Error validasi di bawah kolom input | Perbaiki isian sesuai pesan (nama 3-120 karakter, jumlah angka bulat >= 0) |

## 11. Testing, Security, dan Deployment
- **URL Production:** `https://royal-darkorchid-deer-55.hostingersite.com/`
- **URL Health Check Production:** `https://royal-darkorchid-deer-55.hostingersite.com/API/health.php`
- **URL Fallback Lokal (Laragon 5 + PHP 8.4):** `http://localhost/pemweb-obe/`
- **Dokumen Pendukung:** [TEST_PLAN.md](TEST_PLAN.md), [AUDIT_LIGHTHOUSE.md](AUDIT_LIGHTHOUSE.md), [DEPLOYMENT.md](DEPLOYMENT.md), dan [DEFINITION_OF_DONE.md](DEFINITION_OF_DONE.md).

### Security Checklist
| No | Aspek Keamanan | Implementasi di `pemweb-obe` | Status |
| :---: | :--- | :--- | :---: |
| 1 | **Autentikasi & Password** | `password_hash()` & `password_verify()`, pesan gagal login generik (`401`) | **LULUS** |
| 2 | **Session Hardening** | `session_regenerate_id(true)`, cookie `HttpOnly` & `SameSite=Lax`, logout hapus cookie & session | **LULUS** |
| 3 | **Otorisasi (RBAC)** | `requireLogin()` & `requireRole()` di `API/middleware.php` dan `API/alat.php` | **LULUS** |
| 4 | **Proteksi CSRF** | Token acak `random_bytes(32)` & `hash_equals()` via header `X-CSRF-Token` | **LULUS** |
| 5 | **SQL Injection Prevention** | Seluruh query menggunakan PDO *prepared statements* | **LULUS** |
| 6 | **Validasi & Error Handling** | `jsonMiddleware()` (`415`), validasi `422`, `display_errors = 0`, error internal ke `error_log()` | **LULUS** |
| 7 | **Proteksi File & HTTPS** | `.htaccess` memblokir `.env`, `.sql`, `.md`, `vendor/`, `config/`; production pakai HTTPS (`301`) | **LULUS** |

### Ringkasan Bukti Before-After (Modul 13-15)
| Temuan (Sebelum) | Perbaikan | Uji Ulang & Hasil (Sesudah) |
| :--- | :--- | :--- |
| Endpoint tulis belum seragam memakai CSRF & RBAC | Menambahkan `jsonMiddleware()`, `requireRole()`, dan `requireCsrf()` di `API/middleware.php` | Tanpa login `401`, tanpa CSRF `403`, role `viewer` `403` (`TEST_PLAN.md`) — **LULUS** |
| File sensitif berisiko terbaca lewat browser | Memblokir `.env`, `.sql`, `.md`, `config/` di `.htaccess` dan memisahkan secret ke `.env` | Akses file sensitif via browser ditolak; `display_errors = 0` — **LULUS** |
| Duplikasi `kirimJson()`, `kirimError()`, & baca JSON di `API/login.php` & `API/alat.php` | Memusatkan helper ke `API/middleware.php` | `php -l` lolos (`No syntax errors detected`) & respons JSON tetap konsisten — **LULUS** |
| Skor Performance Lighthouse mobile awal 96 (LCP 2,7 s) & tombol filter tanpa `aria-pressed` | Optimasi gambar hero (`img/Mobil_4_640.jpg`), cache & gzip di `.htaccess`, perbaikan case nama file, tambah `aria-pressed` | Skor Lighthouse mobile **100**, LCP **1,5 s**, payload turun dari 283 KiB ke 104 KiB (`AUDIT_LIGHTHOUSE.md`) — **LULUS** |

## 12. Kontributor
- **Nama:** Rizky Rahmad Dani
- **NPM:** 2440304001
- **Program Studi:** Teknik Komputer, Universitas Borneo Tarakan

## 13. AI Usage Log & Disclosure
Penggunaan AI dalam proyek ini bersifat terbatas sebagai asisten pembantu (penjelasan konsep, penelusuran error, dan perapihan struktur dokumentasi). Seluruh implementasi kode, pengujian, dan verifikasi akhir dilakukan oleh mahasiswa.

| Tujuan Penggunaan AI | Prompt Ringkas | Hasil | Verifikasi | Keputusan Mahasiswa |
| :--- | :--- | :--- | :--- | :--- |
| Memahami instruksi modul praktikum | Meminta ringkasan langkah kerja dari lampiran gambar instruksi | Pemaparan ringkas mengenai 10 langkah pengerjaan praktikum | Analisis sesuai dengan isi dokumen asli | Diterima sebagai acuan langkah kerja |
| Mengatasi galat kompatibilitas PHP 8.4 pada Laragon | Melampirkan tangkapan layar galat terminal saat mengeksekusi PHP | Identifikasi galat `VCRUNTIME140.dll` beserta instruksi pembaruan pustaka Visual C++ | Pesan galat pada sistem relevan dengan analisis | Diterima dan diterapkan |
| Mengidentifikasi parameter inspeksi jaringan pada peramban | Meminta lokasi "waktu response" dan "content type" | Arahan teknis untuk meninjau tab *Timing* dan *Headers* setelah *hard reload* | Lokasi metrik terverifikasi pada *Developer Tools* | Diterima dan dicatat pada laporan inspeksi |
| Menyusun dokumentasi proyek awal | "buatkan aku Readme MD nya" | Berkas `README.md` terstruktur dengan format identitas dan instruksi OBE | Parameter konten sesuai dengan langkah ke-9 modul praktikum | Diterima dan diintegrasikan ke repositori |
| Menyelesaikan galat penolakan unggahan Git | Meminta solusi atas peringatan "failed to push some refs" | Opsi penyelesaian melalui *force push* atau *pull* | Galat disebabkan perbedaan riwayat repositori lokal dan *remote* | Diterima, diputuskan menggunakan metode penimpaan paksa |
| Memahami instruksi & kerangka HTML5 (Modul 02) | Meminta penjelasan Modul 02 dan perbaikan struktur HTML dasar | Rangkuman langkah praktikum serta kerangka HTML5 semantik | Struktur diuji dan dirender dengan baik pada peramban lokal | Diterima dan disalin ke `index.html` |
| Menyelesaikan konflik riwayat Git | Melampirkan pesan galat *rebase*, *unrelated histories*, dan konflik *merge* | Solusi sinkronisasi dan penyelesaian penanda konflik secara manual | Eksekusi CLI berhasil menyatukan riwayat repositori | Diterima dan dieksekusi pada terminal |
| Memahami cakupan keamanan API & CSRF (Modul 13) | Meminta penjelasan alur validasi CSRF token dan pengecekan role di PHP | Penjelasan konsep `random_bytes`, `hash_equals`, dan pemisahan middleware | Mahasiswa menulis dan menguji implementasi di `API/middleware.php` & `API/alat.php` via Postman | Dipahami, diimplementasikan sendiri, dan lolos uji `401`/`403` |
| Menyusun skenario pengujian & audit Lighthouse (Modul 14) | Meminta contoh test case negatif dan cara membaca temuan Lighthouse | Daftar poin uji negatif dan arahan optimasi gambar/cache | Mahasiswa menjalankan pengujian sendiri di Laragon & Hostinger (`TEST_PLAN.md`, `AUDIT_LIGHTHOUSE.md`) | Dipahami, diuji langsung, dan skor mobile mencapai 100 |
| Mengidentifikasi duplikasi kode & struktur dokumentasi final (Modul 15) | Meminta bantuan meninjau ulang kode API yang berulang dan kelengkapan poin `README.md` | Penunjukan letak duplikasi `kirimJson`/`kirimError` di `API/login.php` & `API/alat.php` serta daftar kelengkapan dokumentasi | Mahasiswa memverifikasi hasil refactor dengan `php -l` dan memeriksa kesesuaian isi `README.md` dan `schema.sql` | Diterima sebagai referensi, diverifikasi dan disesuaikan oleh mahasiswa |

Referensi log awal: `https://share.gemini.google/QrfLWS7Z8roF` dan `https://share.gemini.google/spbkfGB5DPwm`

## 14. Lisensi dan Sumber Aset
- Proyek ini disusun untuk keperluan pembelajaran Mata Kuliah Pemrograman Web (OBE 2026) Program Studi Teknik Komputer, Universitas Borneo Tarakan.
- Aset gambar lokal tersimpan di folder `img/` (`img/Mobil_4_640.jpg`, `img/mobil_2.jpg`, `img/Mobil_3.jpg`, `img/Mobil_1.jpg`).
