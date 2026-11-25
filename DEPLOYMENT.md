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
