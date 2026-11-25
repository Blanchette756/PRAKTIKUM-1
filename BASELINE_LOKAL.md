# Baseline hasil test lokal

Hasil test di Laragon sebelum audit dan deployment. File ini jadi pembanding waktu regression check setelah perbaikan dan setelah deploy. Langkah dan expected result tiap test ada di `TEST_PLAN.md`.

## Lingkungan

| Komponen | Nilai |
| :--- | :--- |
| Tanggal test | 25 November 2026 |
| URL | `http://localhost/pemweb-obe/` |
| Web server | Apache 2.4.68 (Win64) |
| PHP | 8.3.33 |
| MySQL | 8.4.3 |
| Branch | `security-review` |
| Alat | curl, Postman, Chrome DevTools |
| Data awal tabel `alat` | 3 baris (id 1, 7, 9) |

## Ringkasan per area

| Area | Nomor test | Lulus | Gagal | Belum |
| :--- | :--- | :---: | :---: | :---: |
| Authentication | 1, 2, 3, 4 | 4 | 0 | 0 |
| Role | 11 | 0 | 0 | 1 |
| CRUD | 5, 6, 8, 12 | 4 | 0 | 0 |
| Validation | 7, 9, 10 | 3 | 0 | 0 |
| API error | 13 | 0 | 0 | 1 |
| Responsive | 14 | 0 | 0 | 1 |
| Proteksi file | 15 | 1 | 0 | 0 |

## Hasil detail

| No | Request / Aksi | Status | Response |
| :--- | :--- | :---: | :--- |
| 1 | `POST API/login.php` admin, password benar | 200 | `Login berhasil.`, role admin, ada `csrf_token`, cookie `PHPSESSID` |
| 2 | `POST API/login.php` password `salah123` | 401 | `Email atau password salah.` |
| 3 | `POST API/login.php` email `admin`, password kosong | 422 | fields `email` dan `password` terisi |
| 4 | `GET API/me.php` tanpa cookie | 401 | `Silakan login terlebih dahulu.` |
| 5 | `GET API/alat.php` | 200 | `total` 4, sama dengan `COUNT(*)` tabel `alat` |
| 6 | `GET API/alat.php?id=99999` | 404 | `Data alat dengan id 99999 tidak ditemukan.` |
| 7 | `GET API/alat.php?kondisi=Hilang` | 400 | `Parameter kondisi harus Baik, Perlu Cek, atau Rusak.` |
| 8 | `POST API/alat.php` admin + CSRF, data valid | 201 | `Data alat berhasil ditambahkan.`, id 10 |
| 9 | `POST API/alat.php` nama kosong, jumlah -1 | 422 | fields `nama` dan `jumlah` terisi, data tidak masuk |
| 10 | `POST API/alat.php` tanpa `X-CSRF-Token` | 403 | `Permintaan tidak valid. CSRF token tidak cocok.` |
| 11 | `DELETE API/alat.php?id=1` login viewer | - | - |
| 12 | `DELETE API/alat.php?id=10` admin + CSRF | 204 | tanpa body, lalu `GET ?id=10` 404 |
| 13 | MySQL dimatikan, `GET API/alat.php` | 500 | `Terjadi kesalahan pada server.` tanpa detail SQL. Dashboard: - |
| 14 | Dashboard lebar 320px | - | - |
| 15 | Akses `.env`, `schema.sql`, `TEST_PLAN.md`, `vendor/autoload.php`, `config/database.php` lewat browser | 403 | Semua ditolak Apache |

## Catatan temuan

1. Waktu MySQL mati, `POST API/login.php` juga mengembalikan 500 dengan pesan umum yang sama, jadi detail koneksi database tidak bocor ke client.
2. Header response masih memuat `X-Powered-By: PHP/8.3.33` dan `Server: Apache/2.4.68 (Win64) OpenSSL/3.0.21 PHP/8.3.33`. Versi server ikut terlihat, perlu disembunyikan di production.
3. PHP yang aktif di Laragon 8.3.33, sedangkan modul memakai standar PHP 8.4.
4. Data uji id 10 dari test nomor 8 sudah dihapus lagi oleh test nomor 12, jadi isi tabel `alat` kembali 3 baris seperti awal.
