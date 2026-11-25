# Test Plan Aplikasi Manajemen Daftar Mobil

## 1. Identitas

| Komponen | Keterangan |
| :--- | :--- |
| Nama | Rizky Rahmad Dani |
| NPM | 2440304001 |
| Mata Kuliah | Pemrograman Web (26TJ453127) |
| Modul | Modul 14 - Testing, Audit, Deployment, dan Pengantar CI/CD |
| Aplikasi | Manajemen Daftar Mobil (inventaris kendaraan) |
| Branch | `security-review` |

## 2. Tujuan

Test plan ini dipakai untuk mengecek apakah fitur aplikasi sudah jalan sesuai requirement. Selain itu juga dicek apa yang terjadi kalau API diakses tanpa login, dipakai role yang tidak punya izin, diisi data yang salah, datanya kosong, atau database sedang mati. Hasil test di Laragon dijadikan baseline sebelum audit dan deployment.

## 3. Lingkungan pengujian

| Komponen | Keterangan |
| :--- | :--- |
| Server lokal | Laragon 5 (Apache + MySQL) |
| PHP | 8.3.33 (versi yang aktif di Laragon saat test) |
| URL lokal | `http://localhost/pemweb-obe/` |
| Database | MySQL `pemweb_obe` (tabel `users`, `alat`, `peminjaman`) |
| Konfigurasi | `.env` (DB_HOST, DB_NAME, DB_USER, DB_PASS) |
| Alat uji API | Postman |
| Alat uji UI | Browser Chrome + DevTools (Network, Console, Device Toolbar) |
| Alat audit | Lighthouse (Chrome DevTools) |

## 4. Fitur yang diuji

| No | Fitur | Endpoint / Lokasi | Keterangan |
| :--- | :--- | :--- | :--- |
| 1 | Health check API | `GET API/health.php` | Cek API hidup, method selain GET ditolak 405 |
| 2 | Login | `POST API/login.php` | Validasi email/password, `password_verify`, session baru, CSRF token |
| 3 | Profil user login | `GET API/me.php` | Data user aktif + CSRF token, wajib login |
| 4 | Logout | `POST API/logout.php` | Wajib login + CSRF, session dihapus |
| 5 | Daftar alat | `GET API/alat.php` | Ambil semua data alat (publik) |
| 6 | Detail alat | `GET API/alat.php?id=` | Validasi id, 404 bila tidak ada |
| 7 | Filter, cari, pagination | `GET API/alat.php?kondisi=&kategori=&q=&page=&limit=` | Validasi parameter query |
| 8 | Tambah alat | `POST API/alat.php` | Role admin/petugas + CSRF + validasi 422 |
| 9 | Ubah alat | `PUT/PATCH API/alat.php?id=` | Role admin/petugas + CSRF + validasi 422 |
| 10 | Hapus alat | `DELETE API/alat.php?id=` | Hanya role admin + CSRF, 204 bila berhasil |
| 11 | Penanganan error server | Semua endpoint | Error database tidak bocor, client terima 500 generik |
| 12 | Proteksi file sensitif | `.htaccess` | `.env`, `.sql`, `.md`, `vendor`, `config` tidak bisa diakses |
| 13 | Dashboard UI | `index.html` + `js/app.js` | Render kartu, loading, error + tombol Coba Lagi, form tambah/edit/hapus |
| 14 | Tampilan responsif | `css/styles.css` | Layout tetap rapi di lebar 320px tanpa horizontal scroll |

## 5. Hak akses tiap role

| Aksi | Tanpa login | viewer | petugas | admin |
| :--- | :---: | :---: | :---: | :---: |
| GET daftar/detail alat | Ya | Ya | Ya | Ya |
| GET `me.php` | 401 | Ya | Ya | Ya |
| POST alat | 401 | 403 | Ya | Ya |
| PUT/PATCH alat | 401 | 403 | Ya | Ya |
| DELETE alat | 401 | 403 | 403 | Ya |
| POST logout | 401 | Ya | Ya | Ya |

## 6. Risiko

| No | Risiko | Dampak | Prioritas | Fitur terkait |
| :--- | :--- | :--- | :---: | :--- |
| 1 | Login berhasil dengan password salah atau pesan error membocorkan info akun | Akun diambil alih | Tinggi | Login |
| 2 | Endpoint tulis bisa diakses tanpa login | Data diubah orang luar | Tinggi | Tambah, ubah, hapus alat |
| 3 | Role viewer/petugas bisa melakukan aksi di luar haknya | Data terhapus tanpa izin | Tinggi | Ubah dan hapus alat |
| 4 | Request tanpa CSRF token tetap diproses | Serangan CSRF | Tinggi | Logout, tambah, ubah, hapus alat |
| 5 | Input tidak valid tersimpan ke database | Data rusak/tidak konsisten | Sedang | Tambah dan ubah alat |
| 6 | Parameter query/id tidak valid menyebabkan error 500 | API tidak stabil | Sedang | Detail alat, filter |
| 7 | Detail error database tampil ke client | Kebocoran informasi server | Tinggi | Penanganan error server |
| 8 | File `.env`/`.sql` bisa diunduh lewat browser | Secret bocor | Tinggi | Proteksi file sensitif |
| 9 | UI kosong atau macet saat API gagal | Pengguna bingung | Sedang | Dashboard UI |
| 10 | Layout rusak di layar kecil | Sulit dipakai di HP | Rendah | Tampilan responsif |

## 7. Jenis pengujian

| Jenis | Cakupan | Cara |
| :--- | :--- | :--- |
| Functional test | Alur normal fitur nomor 1 sampai 10 di tabel fitur | Postman + browser |
| Negative test | Input tidak valid, id salah, method salah, data kosong | Postman |
| Security test | Tanpa login, role salah, tanpa CSRF, akses file sensitif | Postman + browser |
| Integration test | Alur UI -> `js/app.js` -> API -> MySQL | Browser DevTools Network |
| Error dependency test | MySQL dimatikan / nama DB salah | Stop MySQL di Laragon lalu akses API dan UI |
| Responsive test | Lebar 320px, 768px, 1280px | DevTools Device Toolbar |
| Regression test | Ulangi test utama setelah perbaikan dan deployment | Postman + browser |

## 8. Akun dan data uji

| Role | Email | Sumber |
| :--- | :--- | :--- |
| admin | `admin@pemweb.test` | `php database/seed_user.php` (password dari `SEED_PASSWORD` di `.env`) |
| petugas | `petugas@pemweb.test` | Insert manual ke tabel `users` dengan `password_hash()` |
| viewer | `viewer@pemweb.test` | Insert manual ke tabel `users` dengan `password_hash()` |

Tabel `alat` diisi minimal 3 data, masing-masing dengan kondisi `Baik`, `Perlu Cek`, dan `Rusak`, supaya filter kondisi bisa dites.

## 9. Kriteria lulus

1. Status code sama dengan expected result (200, 201, 204, 400, 401, 403, 404, 405, 415, 422, 500).
2. Response berupa JSON. Pesan error cukup pesan umum, tanpa query SQL, path file, atau stack trace.
3. UI menampilkan loading, data, pesan error, dan tombol Coba Lagi sesuai kondisinya.
4. Di lebar 320px tidak ada horizontal scroll.
5. Test case prioritas Tinggi harus lulus semua sebelum deploy.

## 10. Format test case

| No | Fitur | Skenario | Langkah | Expected result | Actual result | Status |
| :--- | :--- | :--- | :--- | :--- | :--- | :---: |
| 1 | Login | Login admin dengan email dan password benar | `POST API/login.php`, header `Content-Type: application/json`, body `{"email":"admin@pemweb.test","password":"<password seed>"}` | 200, `status` success, `data.role` admin, ada `data.csrf_token`, cookie `PHPSESSID` terbentuk | 200, `Login berhasil.`, `data.id` 2, `data.role` admin, `csrf_token` 64 karakter hex, cookie `PHPSESSID` tersimpan | Lulus |
| 2 | Login | Password salah | `POST API/login.php` dengan email admin dan password `salah123` | 401, pesan `Email atau password salah.` (tidak menyebut mana yang salah) | 401, `Email atau password salah.` | Lulus |
| 3 | Login | Email format salah dan password kosong | `POST API/login.php` body `{"email":"admin","password":""}` | 422, `error.fields.email` dan `error.fields.password` terisi | 422, `Data login tidak valid.`, fields email `Email wajib diisi dengan format yang valid.` dan password `Password wajib diisi.` | Lulus |
| 4 | Profil | Buka `me.php` tanpa login | `GET API/me.php` tanpa cookie session | 401, pesan `Silakan login terlebih dahulu.` | 401, `Silakan login terlebih dahulu.` | Lulus |
| 5 | Daftar alat | Ambil semua data alat | `GET API/alat.php` | 200, `status` success, `total` sama dengan jumlah baris tabel `alat`, `data` berupa array | 200, `status` success, `total` 4 sama dengan `SELECT COUNT(*) FROM alat` (4), `data` array 4 item | Lulus |
| 6 | Detail alat | Id tidak ada di database | `GET API/alat.php?id=99999` | 404, pesan `Data alat dengan id 99999 tidak ditemukan.` | 404, `Data alat dengan id 99999 tidak ditemukan.` | Lulus |
| 7 | Filter | Nilai kondisi di luar pilihan | `GET API/alat.php?kondisi=Hilang` | 400, pesan `Parameter kondisi harus Baik, Perlu Cek, atau Rusak.` | 400, `Parameter kondisi harus Baik, Perlu Cek, atau Rusak.` | Lulus |
| 8 | Tambah alat | Admin menambah data valid | Login admin seperti nomor 1, lalu `POST API/alat.php` dengan header `X-CSRF-Token` dari login, body `{"nama":"Avanza 2022","kategori":"MPV","jumlah":2,"kondisi":"Baik"}` | 201, pesan `Data alat berhasil ditambahkan.`, `data.id` terisi, data muncul di daftar alat | 201, `Data alat berhasil ditambahkan.`, `data.id` 10, `total` di `GET API/alat.php` naik dari 3 ke 4 | Lulus |
| 9 | Validasi | Nama kosong dan jumlah negatif | Login admin, `POST API/alat.php` body `{"nama":"","kategori":"MPV","jumlah":-1,"kondisi":"Baik"}` | 422, `error.fields.nama` dan `error.fields.jumlah` terisi, data tidak tersimpan | 422, `Data alat tidak valid.`, fields nama `Nama wajib diisi, 3-120 karakter.` dan jumlah `Jumlah harus angka bulat 0 atau lebih.`, `total` tetap 4 | Lulus |
| 10 | CSRF | Tambah alat tanpa header CSRF | Login admin, `POST API/alat.php` body valid tanpa header `X-CSRF-Token` | 403, pesan `Permintaan tidak valid. CSRF token tidak cocok.` | 403, `Permintaan tidak valid. CSRF token tidak cocok.`, `total` tetap 4 | Lulus |
| 11 | Role | Viewer menghapus data | Login sebagai viewer, `DELETE API/alat.php?id=1` | 403, pesan `Akses ditolak. Role Anda tidak memiliki izin untuk aksi ini.`, data tetap ada | - | - |
| 12 | Hapus alat | Admin menghapus data | Login admin, `DELETE API/alat.php?id=<id dari nomor 8>` dengan header `X-CSRF-Token` | 204 tanpa body, lalu `GET API/alat.php?id=<id>` menghasilkan 404 | `HTTP/1.1 204 No Content` untuk id 10, lalu `GET API/alat.php?id=10` 404 `Data alat dengan id 10 tidak ditemukan.` | Lulus |
| 13 | Error database | MySQL mati saat API dipanggil | Stop MySQL di Laragon, `GET API/alat.php`, lalu buka `http://localhost/pemweb-obe/` | API 500 dengan pesan `Terjadi kesalahan pada server.` tanpa detail SQL. Dashboard menampilkan kotak error dan tombol Coba Lagi | - | - |
| 14 | Responsif | Layout di layar 320px | Buka dashboard, DevTools Device Toolbar lebar 320px, geser ke kanan | Tidak ada horizontal scroll, kartu dan form tetap terbaca | - | - |
| 15 | Proteksi file | File sensitif dibuka lewat browser | Buka `http://localhost/pemweb-obe/.env`, `schema.sql`, `TEST_PLAN.md`, `vendor/autoload.php`, dan `config/database.php` | 403 untuk semua file, isi file tidak tampil | 403 untuk kelima file | Lulus |
| 16 | Tambah alat | Tambah data tanpa login | `POST API/alat.php` tanpa cookie session, body `{"nama":"Innova 2023","kategori":"MPV","jumlah":1,"kondisi":"Baik"}` | 401, pesan `Silakan login terlebih dahulu.`, data tidak tersimpan | 401, `Silakan login terlebih dahulu.`, `total` tetap 3 (lokal dan production) | Lulus |
| 17 | Ubah alat | PATCH hanya berisi field yang tidak dikenal | Login admin, `PATCH API/alat.php?id=1` dengan header `X-CSRF-Token`, body `{"warna":"merah"}` | 422, pesan `Tidak ada field yang diubah.`, `error.fields.body` terisi, data id 1 tidak berubah | 422, `Tidak ada field yang diubah.`, fields body `Isi minimal satu field: nama, kategori, jumlah, atau kondisi.`, data id 1 tetap `Toyota Avanza 1.3 G` (lokal dan production) | Lulus |
