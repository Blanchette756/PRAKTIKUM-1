# Deployment

## URL

| Lingkungan | URL |
| :--- | :--- |
| Production | https://royal-darkorchid-deer-55.hostingersite.com/ |
| API health | https://royal-darkorchid-deer-55.hostingersite.com/API/health.php |
| Lokal | http://localhost/pemweb-obe/ |

Domain memakai subdomain gratis dari Hostinger, jadi tidak perlu membeli domain.

## Lingkungan production

| Komponen | Lokal (Laragon) | Production (Hostinger) |
| :--- | :--- | :--- |
| Web server | Apache 2.4.68 | LiteSpeed (Hostinger CDN `hcdn`) |
| PHP | 8.3.33 | 8.4 |
| Database | MySQL 8.4.3, `pemweb_obe` | MySQL Hostinger, `u535511263_pemweb` |
| HTTPS | Tidak | Ya, `http://` otomatis dialihkan 301 ke `https://` |
| `display_errors` | Diatur `0` di setiap file API | `Off` di setting PHP hosting, dan tetap `0` di file API |
| `expose_php` | On | Off |
| Konfigurasi | `.env` lokal | `.env` production di server, berbeda dari lokal |

## Langkah deploy

1. Membuat website baru di paket Hostinger dengan subdomain gratis. Website lain di akun yang sama tidak diubah.
2. Mengganti versi PHP website ke 8.4 dan mematikan `expose_php`.
3. Membuat database MySQL baru beserta user khusus untuk aplikasi ini.
4. Export tabel `users`, `alat`, dan `peminjaman` dari database lokal dengan `mysqldump`.
5. Membuat paket zip berisi `.htaccess`, `index.html`, `API/`, `config/`, `css/`, `js/`, `img/`, `data/`, `vendor/`, dan `.env` production. Folder `.git`, `postman`, `txt`, file `.md`, PDF modul, dan `.env` lokal tidak ikut di-upload.
6. Upload zip dan script setup sekali pakai ke `public_html`. Script mengekstrak zip, menjalankan SQL, lalu menghapus zip, `default.php` bawaan Hostinger, dan dirinya sendiri.
7. Menjalankan regression test dan Lighthouse ke URL production.

## Checklist deployment

| No | Item | Hasil |
| :---: | :--- | :---: |
| 1 | Halaman utama bisa dibuka lewat HTTPS | Ya |
| 2 | HTTP dialihkan ke HTTPS | Ya, 301 |
| 3 | Database production terpisah dari lokal, punya user dan password sendiri | Ya |
| 4 | Password database hanya ada di `.env` di server, tidak ada di repository | Ya, `.env` ada di `.gitignore` |
| 5 | `.env` tidak bisa diakses dari browser | Ya, 403 |
| 6 | `.htaccess`, `vendor/`, `config/` tidak bisa diakses dari browser | Ya, 403 |
| 7 | `schema.sql`, `composer.json`, file `.md` tidak ada di server | Ya, 404 |
| 8 | File setup sementara sudah terhapus | Ya, 404 |
| 9 | Error detail tidak tampil ke client | Ya, `display_errors` Off dan API mengembalikan pesan umum |
| 10 | Versi PHP tidak terlihat di header response | Ya, tidak ada `X-Powered-By` |
| 11 | Kompresi gzip dan cache aktif | Ya, `Content-Encoding: gzip` dan `Cache-Control` muncul |
| 12 | Cookie session `Secure` dan `HttpOnly` | Ya |
| 13 | Backup database lokal sebelum deploy | Ya, hasil `mysqldump` |

## Regression check di production

Test dari `TEST_PLAN.md` dijalankan ulang ke URL production pada 25 November 2026.

| No | Test | Lokal | Production |
| :---: | :--- | :---: | :---: |
| 1 | Login admin valid | 200 | 200 |
| 2 | Password salah | 401 | 401 |
| 3 | Email salah, password kosong | 422 | 422 |
| 4 | `me.php` tanpa login | 401 | 401 |
| 5 | Daftar alat | 200 | 200 |
| 6 | Id tidak ada | 404 | 404 |
| 7 | Kondisi tidak valid | 400 | 400 |
| 8 | Tambah alat | 201 | 201 |
| 9 | Validasi input salah | 422 | 422 |
| 10 | Tanpa CSRF token | 403 | 403 |
| 12 | Hapus alat, lalu cek id | 204, 404 | 204, 404 |
| 15 | Akses `.env` | 403 | 403 |

Data uji yang dibuat test nomor 8 sudah dihapus lagi oleh test nomor 12, jadi isi tabel `alat` di production tetap 3 baris.

## Lighthouse production (mobile)

| Kategori | Skor |
| :--- | :---: |
| Performance | 100 |
| Accessibility | 100 |
| Best Practices | 96 |
| SEO | 100 |

FCP 0,9 s, LCP 1,1 s, TBT 30 ms, CLS 0. Report lengkap ada di `audit/lighthouse-production-mobile.html`. Best Practices masih 96 karena console error 401 dari `me.php` dan `favicon.ico` 404, sama seperti di lokal.

## Cek error detail di production

Setting PHP website production: `display_errors` Off, `log_errors` On, `expose_php` Off. Error tetap tercatat di log server, tapi tidak dikirim ke browser. File API juga memanggil `ini_set('display_errors', '0')` dan menangkap error dengan `try/catch`, lalu hanya mengirim pesan umum.

| No | Request ke production | Status | Response | Ada detail error? |
| :---: | :--- | :---: | :--- | :---: |
| 1 | `POST API/login.php` body JSON rusak `{"email":` | 400 | `Body request harus berupa JSON object yang valid.` | Tidak |
| 2 | `POST API/login.php` dengan `Content-Type: text/plain` | 415 | `Header Content-Type wajib berupa application/json` | Tidak |
| 3 | `POST API/login.php` dengan `email` berupa array (memicu warning PHP) | 422 | `Data login tidak valid.` | Tidak, warning tidak tampil |
| 4 | `GET API/alat.php?q[]=x` (memicu warning PHP) | 200 | `{"status":"success","total":0,"data":[]}` | Tidak, warning tidak tampil |
| 5 | `GET API/alat.php?id=1 OR 1=1` | 400 | `Parameter id harus berupa angka bulat positif.` | Tidak |
| 6 | `PUT API/health.php` | 405 | `Method tidak diizinkan. Hanya menerima GET.` | Tidak |
| 7 | `GET API/tidakada.php` | 404 | Halaman 404 bawaan Hostinger | Tidak |
| 8 | `GET API/middleware.php` dibuka langsung | 200 | Kosong | Tidak |

Semua response di atas sudah dicek tidak memuat kata `Warning`, `Fatal error`, `Stack trace`, path `/home/`, maupun `.php on line`. Error database (MySQL mati) sudah diuji di lokal pada test nomor 13 dan menghasilkan 500 `Terjadi kesalahan pada server.` tanpa detail SQL.

## Cek secret

| No | Tempat | Yang dicek | Hasil |
| :---: | :--- | :--- | :--- |
| 1 | Repository GitHub (publik) | `.env` ikut ter-track | Tidak, hanya `.env.example` |
| 2 | Riwayat git semua commit | `.env` pernah di-commit | Tidak pernah |
| 3 | Riwayat git semua commit | Nilai `DB_PASS` dan `SEED_PASSWORD` | `DB_PASS` selalu kosong, `SEED_PASSWORD` hanya placeholder |
| 4 | `.env.example` | Isi secret asli | Tidak, hanya contoh nilai |
| 5 | `postman/globals/workspace.globals.yaml` | Token atau password | Kosong (`values: []`) |
| 6 | File dokumentasi di repo | Password database production | Tidak ada |
| 7 | Source publik production (`index.html`, `app.js`, `utils.js`, `styles.css`) | Kata `password`, `DB_`, `secret`, `api_key`, nama user hosting, `localhost` | Tidak ada |
| 8 | `.env` production | Bisa dibuka dari browser | Tidak, 403 |
| 9 | `.env.example`, `.htaccess`, `config/`, `vendor/` di production | Bisa dibuka dari browser | Tidak, 403 |
| 10 | File log PHP (`error_log`) | Bisa dibuka dari browser | Diblokir lewat `.htaccess` baris 3, saat ini belum ada file log di server |
| 11 | Header response | Versi PHP dan server | Tidak ada `X-Powered-By`, header `Server` hanya `hcdn` |

Password database production hanya ada di `.env` di server. File itu tidak pernah masuk ke repository dan tidak bisa diakses lewat browser.

## Simulasi display_errors

Simulasi memakai script `tests/simulasi_error.php` yang dijalankan dengan PHP built-in server. Script ini sengaja memakai password database yang salah supaya koneksi gagal. Lewat Apache script ini ditolak 403, dan script ini tidak ikut di-upload ke production.

Perintah di terminal Laragon dari folder proyek:

```
php -S 127.0.0.1:8091 -d display_errors=On tests/simulasi_error.php
php -S 127.0.0.1:8092 -d display_errors=Off tests/simulasi_error.php
```

| URL | `display_errors=On` | `display_errors=Off` |
| :--- | :--- | :--- |
| `/simulasi` (error tanpa `try/catch`) | `Fatal error: Uncaught PDOException ... Access denied for user 'root'@'localhost'`, path `C:\laragon\www\pemweb-obe\config\database.php` baris 18, dan stack trace tampil di browser | HTTP 500, body kosong |
| `/API/alat.php` (kode aplikasi) | HTTP 500, `{"error":{"code":500,"message":"Terjadi kesalahan pada server."}}` | HTTP 500, pesan yang sama |

Kesimpulannya, kalau `display_errors` On, error mentah membocorkan user database, host, path folder, dan nomor baris kode. Dengan `display_errors` Off, detail itu tidak sampai ke client. API aplikasi tetap aman di kedua setting karena setiap file API memanggil `ini_set('display_errors', '0')` dan menangkap error dengan `try/catch`. Production di Hostinger memakai `display_errors` Off.
