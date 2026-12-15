# StokATK — Sistem Pencatatan Stok Gudang Toko ATK

Aplikasi pencatatan stok gudang untuk Toko Alat Tulis (1 gudang) yang menggantikan pencatatan Excel agar saldo barang selalu tepercaya, tidak pernah minus, bebas transaksi ganda saat sinyal lemah, dan setiap mutasi dapat ditelusuri sampai ke petugas pencatatnya.

## 1. Cara Menjalankan
- **Tech stack dan versi:**
  - PHP 8.2+ (diuji pada PHP 8.2.12)
  - Laravel 12.x (`laravel/framework` ^12.0)
  - Database: SQLite (default, siap pakai tanpa setup server database) atau MySQL/MariaDB
  - Frontend: Blade + Tailwind CSS 3.4 (Pure-JS PostCSS build) + Vanilla JavaScript
  - Testing: PHPUnit 11.5
- **Prasyarat yang harus terinstall:**
  - PHP >= 8.2 dengan ekstensi `pdo_sqlite` (atau `pdo_mysql`), `mbstring`, `openssl`, `fileinfo`, `ctype`, `tokenizer`, `xml`
  - Composer >= 2.x
  - Node.js >= 18 dan npm (opsional jika hanya menjalankan aplikasi, karena aset hasil build sudah tersedia di `public/assets/`; wajib jika ingin membangun ulang CSS/JS)
- **Cara mengisi konfigurasi (`.env`):**
  1. Salin berkas `.env.example` menjadi `.env`:
     ```bash
     cp .env.example .env
     ```
     *(Di Windows PowerShell: `Copy-Item .env.example .env`)*
  2. Buat `APP_KEY`:
     ```bash
     php artisan key:generate
     ```
  3. Konfigurasi default `.env` sudah memakai SQLite (`DB_CONNECTION=sqlite`, `DB_BUSY_TIMEOUT=5000`, `DB_FOREIGN_KEYS=true`). Jika ingin memakai MySQL, ubah `DB_CONNECTION=mysql` serta isi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`.
- **Cara menyiapkan database:**
  1. Pasang dependensi PHP (dan aset frontend):
     ```bash
     composer install
     npm install
     npm run build
     ```
  2. Jika memakai SQLite, buat berkas database kosong bila belum ada:
     - Linux/macOS: `touch database/database.sqlite`
     - Windows PowerShell: `New-Item -ItemType File -Force database\database.sqlite`
  3. Jalankan migrasi dan seeder data awal Toko ATK (4 akun pengguna, 12 barang ATK, serta riwayat transaksi 2 bulan):
     ```bash
     php artisan migrate --seed
     ```
- **Cara menjalankan aplikasi:**
  1. Jalankan server lokal Laravel:
     ```bash
     php artisan serve
     ```
  2. Buka browser ke `http://127.0.0.1:8000` dan masuk menggunakan salah satu akun uji coba pada bagian 2.
  3. Untuk menjalankan seluruh automated test:
     ```bash
     php artisan test
     ```

## 2. Akun Uji Coba
| Role | Email | Password | Yang bisa dilakukan |
| --- | --- | --- | --- |
| Pemilik Toko (Owner) | `hendra@tokoatk.id` | `password123` | Semua fitur operasional gudang (Master Barang, Barang Masuk, Barang Keluar, Riwayat & Koreksi, Stock Opname, Rekap Bulanan & ekspor CSV) **ditambah** kelola akun petugas dan melihat Log Aktivitas sistem. |
| Petugas Gudang 1 (Staff) | `budi@tokoatk.id` | `password123` | Mengelola Master Barang, mencatat Barang Masuk, Barang Keluar, membuat Transaksi Koreksi, melakukan Stock Opname, serta melihat/mengunduh Rekap Bulanan. |
| Petugas Gudang 2 (Staff) | `siti@tokoatk.id` | `password123` | Sama seperti Petugas Gudang 1; setiap transaksi tercatat atas nama Siti Aminah. |
| Petugas Gudang 3 (Staff) | `agus@tokoatk.id` | `password123` | Sama seperti Petugas Gudang 1; setiap transaksi tercatat atas nama Agus Pratama. |

## 3. Keputusan dan Asumsi
**Kenapa memilih kasus ini:**
Masalah Pak Hendra adalah masalah integritas data yang paling sering ditemui di operasional toko nyata: angka stok berubah tanpa jejak, saldo tidak konsisten antarbulan, dan petugas kesulitan saat ada keterlambatan input. Saya memilih Kasus C karena dapat menunjukkan kekuatan arsitektur *immutable ledger* (buku besar permanen), validasi kronologi saldo tanggal mundur, mekanisme *idempotency* untuk koneksi tidak stabil, serta penguncian transaksi konkurensi agar sistem benar-benar bisa dipercaya pemilik usaha.

| Hal yang kurang jelas | Keputusan saya | Alasannya |
| --- | --- | --- |
| Apakah petugas gudang boleh menambah barang baru atau hanya pemilik toko? | Pemilik toko dan petugas gudang sama-sama dapat mengelola Master Barang, namun hanya Pemilik Toko (`owner`) yang bisa menambah/menonaktifkan akun petugas dan melihat Log Aktivitas keamanan. | Di toko kecil, petugas gudang sering perlu langsung mendaftarkan barang ATK baru yang baru datang, sementara kontrol akun & log audit tetap dipegang Pak Hendra. |
| Apa arti "di bawah stok minimum": `<` atau `<=`? | Peringatan aktif saat `saldo < stok_minimum`, dengan status tambahan **Habis** (`saldo = 0`) dan **Di Bawah Minimum** (`0 < saldo < stok_minimum`). | Sesuai kalimat soal *"di bawah stok minimum"*. Jika stok minimum 15 rim, angka 15 masih batas aman, sedangkan 14 ke bawah langsung memicu peringatan. |
| Bagaimana cara mengoreksi salah input jika transaksi tidak boleh diedit atau dihapus? | Menyediakan fitur **Buat Koreksi** yang mencatat baris mutasi baru (`Koreksi (+)` atau `Koreksi (-)`) dengan referensi ke transaksi asal dan alasan wajib diisi. | Transaksi lama tetap utuh sebagai bukti audit sehingga tidak pernah ada angka yang hilang diam-diam, tetapi saldo barang dan rekap bulanan tetap akurat. |
| Apakah transaksi koreksi dan stock opname masuk ke hitungan Rekap Bulanan? | Ya. Seluruh penambah stok (`Barang Masuk`, `Koreksi (+)`, `Opname (+)`) dihitung di kolom **Total Masuk**, dan seluruh pengurang (`Barang Keluar`, `Koreksi (-)`, `Opname (-)`) dihitung di kolom **Total Keluar**. | Menjamin persamaan matematis `Saldo Akhir = Saldo Awal + Total Masuk − Total Keluar` selalu tepat 100% dan `Saldo Awal(bulan N) == Saldo Akhir(bulan N-1)`. |
| Bagaimana jika petugas input transaksi tanggal mundur (*backdated*)? | Sistem menghitung ulang saldo berjalan secara kronologis dari tanggal transaksi sampai hari ini. Jika pada tanggal mana pun saldo menjadi `< 0`, transaksi langsung ditolak dengan pesan tanggal & kode transaksi penyebabnya. | Mencegah kasus di mana stok hari ini cukup, tetapi penyelipan barang keluar di masa lalu membuat saldo historis di tengah bulan menjadi minus. |
| Bagaimana mencegah transaksi dobel saat sinyal lemah? | Kombinasi dua lapis: UI menonaktifkan tombol Simpan saat request berjalan + server mewajibkan `idempotency_key` unik per formulir yang dikunci di level database (`UNIQUE`). | Jika request terkirim ulang akibat putus-sambung atau klik ganda sebelum halaman berpindah, server mengembalikan transaksi yang sudah tersimpan tanpa menduplikasi mutasi stok. |
| Bagaimana mencegah 2 petugas mengambil stok terakhir bersamaan? | Menggunakan penguncian transaksi eksklusif (`BEGIN IMMEDIATE` dengan retry pada SQLite, serta `lockForUpdate()` pada MySQL/PostgreSQL). | Memaksa dua permintaan paralel diproses berurutan secara atomik: petugas pertama berhasil, petugas kedua langsung ditolak dengan pesan stok habis. |
| Database default untuk evaluasi | Menggunakan **SQLite** sebagai default di `.env.example`, tetap kompatibel dengan MySQL/PostgreSQL. | Penguji dapat langsung menjalankan `php artisan migrate --seed` tanpa harus menyalakan atau mengonfigurasi server database eksternal terlebih dahulu. |

## 4. Yang Belum Selesai
Tidak ada. Seluruh kebutuhan inti (anti-minus, peringatan stok minimum, riwayat permanen + koreksi tanpa edit/hapus, rekap bulanan dengan kontinuitas saldo awal/akhir + ekspor CSV, dan anti-dobel *idempotency*), ketiga masalah lanjutan (validasi tanggal mundur, stock opname otomatis, dan proteksi konkurensi dua petugas bersamaan), serta panduan pengguna `.docx` dan 21 automated tests (177 assertions) sudah berjalan dan terverifikasi.
