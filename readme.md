# CampusMerch — Sistem Informasi Penjualan & Pre-Order Merchandise Kampus

**CampusMerch** adalah aplikasi web berbasis **PHP Native (MVC)** untuk mengelola penjualan dan *pre-order* merchandise kampus secara terpusat—mulai dari katalog produk, keranjang, *checkout* dengan berbagai metode pembayaran, verifikasi bukti bayar, hingga rekap ukuran untuk vendor.

## Fitur Utama

- **Autentikasi & Registrasi:** Daftar akun mahasiswa, login multi-role (`admin` & `mahasiswa`) dengan *toggle* lihat password, serta logout.
- **Pengaturan Profil:** Ubah foto profil, nama lengkap, nomor WhatsApp, dan password (opsional). Email dan NIM terkunci otomatis.
- **Katalog, Pencarian & Pengurutan:** Menampilkan produk *Pre-Order* dan *Ready Stock*, progres kuota PO, pratinjau *zoom* gambar (*lightbox*), pencarian kata kunci, serta pengurutan menggunakan algoritma **Bubble Sort**.
- **Keranjang & Checkout:** Keranjang berbasis *session* atau pesan langsung (*direct checkout*), pilihan ambil di kampus / kirim kurir, dan transaksi database atomik (ACID).
- **Pembayaran & Verifikasi:** Mendukung pilihan metode pembayaran **QRIS** (`assets/qris.jpeg`), **Virtual Account** (BCA, Mandiri, BNI, BRI) lengkap dengan tombol salin, **DANA**, dan **Tunai** di Sekretariat. Termasuk unggah/verifikasi bukti bayar (non-tunai) serta fitur **Batalkan Pesanan** untuk pesanan yang belum dibayar.
- **Panel Admin:** CRUD produk, varian ukuran, dan stok; verifikasi pembayaran (Lunas / Ditolak); serta cetak rekap produksi per ukuran untuk vendor.

## Teknologi yang Digunakan

- **Backend:** PHP 8.0+ Native dengan pola arsitektur **MVC** (tanpa framework)
- **Frontend:** HTML, CSS, dan JavaScript Native (tanpa Bootstrap/Tailwind/jQuery)
- **Database:** MySQL / MariaDB menggunakan ekstensi **PDO**
- **Ekstensi PHP Wajib:** `pdo_mysql` dan `fileinfo` (`finfo`)

## Cara Menjalankan di Lokal (Laragon / XAMPP)

1. **Clone repositori** ke folder web server (`C:\laragon\www\`):
   ```bash
   git clone [https://github.com/syahazahra0-lab/CAMPUS_MERCH.git](https://github.com/syahazahra0-lab/CAMPUS_MERCH.git) campusmerch
   ```

2. **Import database:**
   - Nyalakan Laragon (**Start All**) atau XAMPP (Apache & MySQL).
   - Buka **HeidiSQL** atau **phpMyAdmin**, buat database baru sesuai konfigurasi database, lalu *import* file **`database/db_campusmerch.sql`**.

3. **Cek folder aset & unggahan:**
   Pastikan folder dan file berikut tersedia serta memiliki izin tulis (*write permission*):
   - `uploads/products/`
   - `uploads/payments/`
   - `uploads/profiles/`
   - `assets/qris.jpeg`

4. **Buka di browser:**
   ```text
   http://localhost/campusmerch
   ```
   Tekan `Ctrl + F5` jika tampilan CSS/JS belum ter-refresh.

## Kolaborasi Tim (Git)

- **Ambil update terbaru sebelum mulai mengedit:**
  ```bash
  git pull origin main
  ```
- **Simpan dan kirim perubahan ke GitHub:**
  ```bash
  git add .
  git commit -m "Deskripsi perubahan"
  git push origin main
  ```

## Tim Pengembang

- **Raihan Permana Putra** (25416255201014)
- **Syah Azahra Sriningtyas** (25416255201018)
- **Nazmi Arlinda Raha** (25416255201037)
- **Muhammad Raffi Alfiansyah** (25416255201222)

*Program Studi Teknik Informatika — 2026*