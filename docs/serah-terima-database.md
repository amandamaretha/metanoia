# Panduan Serah Terima & Inisialisasi Database Produksi (METANOIA BSSE)

Dokumen ini berisi langkah resmi menyiapkan database produksi yang bersih **tanpa data uji**.

> **Penting:** Jangan menjalankan `DataUjiSeeder` di lingkungan produksi/serah terima.

## 1. Konfigurasi `.env` (MySQL & Akun Awal Petugas)

Salin `.env.example` menjadi `.env` (jika belum ada) dan atur koneksi database MySQL:

```env
APP_ENV=production
APP_DEBUG=false

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_metanoia
DB_USERNAME=user_mysql_anda
DB_PASSWORD=password_mysql_anda

PENARIKAN_POTONG_SALDO_SAAT=persetujuan
PENARIKAN_PERIODE_BULAN=6
SETORAN_BAGIAN_NASABAH_PERSEN=90
```

Isi seluruh kredensial 3 akun petugas awal pada `.env` (tidak ada kata sandi bawaan di dalam kode):

```env
AKUN_KETUA_NAMA="Nama Ketua BSSE"
AKUN_KETUA_TELP=0812xxxxxxxx
AKUN_KETUA_PASSWORD="PasswordKuatKetua"

AKUN_BENDAHARA_NAMA="Nama Bendahara BSSE"
AKUN_BENDAHARA_TELP=0813xxxxxxxx
AKUN_BENDAHARA_PASSWORD="PasswordKuatBendahara"

AKUN_PENGELOLA_NAMA="Nama Pengelola BSSE"
AKUN_PENGELOLA_TELP=0815xxxxxxxx
AKUN_PENGELOLA_PASSWORD="PasswordKuatPengelola"
```

## 2. Migrasi Struktur Database

Jalankan migrasi dengan flag `--force`:

```bash
php artisan migrate --force
```

## 3. Buat 3 Akun Petugas Awal

Jalankan `AkunAwalSeeder` (hanya membuat 3 petugas: `ketua`, `bendahara`, `pengelola`, dan akan berhenti otomatis jika ada variabel `AKUN_*` yang kosong):

```bash
php artisan db:seed --class=AkunAwalSeeder --force
```

## 4. Hubungkan Storage Gambar Publik

Buat symbolic link agar gambar sampah yang diunggah tersaji di `public/storage`:

```bash
php artisan storage:link
```

## 5. Isi Data `jenis_sampah` & `harga_sampah`

Data produk sampah dan harga aktif tiga kondisi harus tersedia di tabel `jenis_sampah` dan `harga_sampah`. Melalui menu web **Detail Sampah**, form tambah/ubah hanya mengelola harga kondisi `sudah_dipilah`, sehingga pengisian penuh ketiga kondisi dapat dilakukan langsung lewat database sesuai struktur berikut:

- **Tabel `jenis_sampah`**:
  - `kode` (string, unik per produk)
  - `nama` (string, nama produk)
  - `deskripsi` (text, opsional/nullable)
  - `kategori` (string, hanya salah satu dari: `Plastik`, `Kertas`, `Logam`, `Kaca`, `Lainnya`)
  - `gambar` (string path file pada disk `public`, opsional/nullable)
- **Tabel `harga_sampah`**:
  - `jenis_sampah_id` (foreign key mengacu ke `jenis_sampah.id`)
  - `kondisi` (string, persis salah satu dari: `sudah_dipilah`, `belum_dipilah`, `campuran`)
  - `harga_per_kg` (integer rupiah bulat `> 0`)
  - `tanggal_mulai` (date format `Y-m-d`, zona waktu `Asia/Jakarta`)
  - `tanggal_berakhir` (date format `Y-m-d` atau `NULL` bila masih berlaku)

Untuk memeriksa kesiapan katalog tanpa mengubah data (mode baca saja), jalankan:

```bash
php artisan katalog:periksa
```

Perintah tersebut keluar dengan status `0` bila seluruh data bersih, atau non-nol jika ditemukan produk tanpa tiga harga aktif `> 0`, kode duplikat, kategori di luar daftar valid, `tanggal_mulai` di masa depan, atau nilai `kondisi` di luar tiga nilai di atas.

## 6. Input Data Nasabah dengan Tanggal Daftar Asli

1. Daftarkan data nasabah BSSE (melalui endpoint/aplikasi atau migrasi data resmi BSSE) sesuai NIK, nomor telepon, alamat, dan status aktif masing-masing.
2. Pastikan kolom `created_at` pada tabel `nasabah` menggunakan **tanggal pendaftaran asli** nasabah karena sistem menerapkan aturan periode penarikan minimal `PENARIKAN_PERIODE_BULAN` (default 6 bulan) sejak tanggal pendaftaran.
