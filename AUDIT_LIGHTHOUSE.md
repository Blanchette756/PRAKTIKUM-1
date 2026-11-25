# Audit Lighthouse halaman utama

## Cara audit

| Komponen | Keterangan |
| :--- | :--- |
| Tanggal | 25 November 2026, 20:39 WITA |
| Halaman | `http://localhost/pemweb-obe/` |
| Alat | Lighthouse 12.6.1 (CLI) dengan Microsoft Edge 158 headless |
| Mode | Mobile (throttling simulasi) dan Desktop |
| Kategori | Performance, Accessibility, Best Practices, SEO |
| Report asli | `audit/lighthouse-before-mobile.html` dan `audit/lighthouse-before-desktop.html` |

Selain Lighthouse, halaman juga dicek manual di `index.html` dan `js/app.js`, karena skor accessibility 100 dari Lighthouse belum tentu berarti halaman sudah nyaman dipakai semua orang.

## Skor awal

| Kategori | Mobile | Desktop |
| :--- | :---: | :---: |
| Performance | 96 | 100 |
| Accessibility | 100 | 100 |
| Best Practices | 96 | 96 |
| SEO | 100 | 100 |

| Metrik (mobile) | Nilai |
| :--- | :--- |
| First Contentful Paint | 1,2 s |
| Largest Contentful Paint | 2,7 s (elemen `h1`, 83% waktunya habis di render delay) |
| Total Blocking Time | 0 ms |
| Cumulative Layout Shift | 0 |
| Speed Index | 1,2 s |

## Temuan yang bisa diperbaiki

| No | Kategori | Temuan | Bukti | Dampak ke pengguna | Prioritas |
| :--- | :--- | :--- | :--- | :--- | :---: |
| 1 | Performance | Gambar hero `img/Mobil_4.jpg` berukuran 172 KB dan lebih besar dari ukuran tampilnya, masih format JPG | Lighthouse "Improve image delivery", hemat sekitar 191 KiB (mobile) | Halaman lama terbuka dan boros kuota di HP, terutama di jaringan lambat | Tinggi |
| 2 | Performance | Server belum mengirim header cache untuk gambar, CSS, dan JS | "Use efficient cache lifetimes", 8 file dengan cache 0, total 268 KiB. `curl -I js/app.js` tidak ada `Cache-Control` | Setiap buka ulang halaman, semua file diunduh lagi dari awal | Tinggi |
| 3 | Performance | HTML, CSS, dan JS dikirim tanpa kompresi gzip | "Enable text compression", hemat sekitar 26 KiB. Tidak ada `Content-Encoding` di response | Ukuran unduhan lebih besar dari yang perlu | Sedang |
| 4 | Performance | 5 gambar tidak punya atribut `width` dan `height` | "Image elements do not have explicit width and height" (`Mobil_4`, `mobil_2`, `Mobil_2`, `Mobil_3`, `Mobil_1`) | Layout bisa bergeser saat gambar selesai dimuat, pengguna bisa salah klik | Sedang |
| 5 | Performance | Gambar yang sama dimuat dua kali karena beda huruf besar kecil: `img/mobil_2.jpg` dan `img/Mobil_2.jpg`. File aslinya hanya `mobil_2.jpg` | Dua URL muncul terpisah di daftar request Lighthouse, masing-masing 22 KB | Unduhan dobel. Di hosting Linux yang membedakan huruf besar kecil, `Mobil_2.jpg` akan 404 dan gambar galeri hilang | Tinggi |
| 6 | Performance | LCP mobile 2,7 s, sebagian besar di render delay. `styles.css` jadi render-blocking sekitar 150 ms dan `<link>`/`<script>` ditaruh sebelum `<meta charset>` | "Largest Contentful Paint" skor 0,84, "Render blocking requests" | Judul halaman terlambat muncul di HP | Sedang |
| 7 | Best Practices | Console error 401 dari `API/me.php` setiap halaman dibuka tanpa login | "Browser errors were logged to the console". `muatCsrfToken()` di `js/app.js` selalu memanggil `me.php` | Console penuh error untuk pengunjung biasa, error asli jadi susah dilacak | Sedang |
| 8 | Best Practices | `favicon.ico` 404 karena halaman tidak punya `<link rel="icon">` | "Browser errors were logged to the console", request `http://localhost/favicon.ico` 404 | Tab browser tanpa ikon, ada request gagal di setiap kunjungan | Rendah |
| 9 | Accessibility (manual) | Tombol filter Semua, Baik, Perlu Cek, dan Rusak tidak menandai filter yang sedang aktif, baik secara visual maupun lewat `aria-pressed` | `index.html` baris 45–48, handler `js/app.js` baris 272–277 hanya mengubah `currentFilter` | Pengguna screen reader dan pengguna biasa tidak tahu filter mana yang sedang dipakai | Tinggi |
| 10 | Accessibility (manual) | Link foto `target="_blank"` tidak memberi tahu bahwa link membuka tab baru | `index.html` baris 177 | Pengguna screen reader tiba-tiba pindah tab tanpa tahu | Rendah |
| 11 | Accessibility (manual) | Judul `h1` dan `h2` sama persis, "Manajemen daftar Mobil" | `index.html` baris 17 dan 31 | Navigasi heading di screen reader membaca judul yang sama dua kali | Rendah |

## Catatan

1. Skor accessibility 100 karena Lighthouse hanya mengecek hal yang bisa diotomatisasi seperti kontras warna, label form, dan alt gambar. Temuan nomor 9 sampai 11 tidak terdeteksi Lighthouse dan didapat dari cek manual.
2. Skor desktop jauh lebih baik dari mobile karena mode mobile memakai simulasi CPU dan jaringan lambat. Perbaikan diprioritaskan untuk mobile.
3. Temuan nomor 2 dan 3 juga bergantung pada server. Di Laragon bisa diatur lewat `.htaccess`, di hosting perlu dicek lagi setelah deploy.
