# 🛒 POS Minimart

Aplikasi **Point of Sale (POS) Minimart** berbasis **PHP Native** dan **MySQL/MariaDB** dengan pembagian hak akses Admin, Kasir, dan Gudang. Project ini dibuat untuk memenuhi tugas mata kuliah **Proyek Web** dan telah melalui proses **code review, pengujian, serta perbaikan**.

<p align="left">
  <img alt="PHP" src="https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white">
  <img alt="MySQL" src="https://img.shields.io/badge/MySQL-MariaDB-4479A1?logo=mysql&logoColor=white">
  <img alt="Status" src="https://img.shields.io/badge/Regression%20Test-14%2F14%20PASS-10b981">
  <img alt="License" src="https://img.shields.io/badge/License-Educational-0f766e">
</p>

---

## 📖 Tentang Project

POS Minimart membantu proses operasional toko minimart, mulai dari transaksi kasir, pengelolaan stok, pembelian dari vendor, hingga laporan penjualan dan pembelian.

Project ini juga menjadi studi kasus **code review individu**, dengan fokus pada:

- Validasi input di sisi server
- Integritas transaksi dan stok
- Keamanan session dan CSRF
- Konsistensi schema database
- Pengujian regresi otomatis

📄 **Laporan lengkap:** [`laporan/LAPORAN_CODE_REVIEW.pdf`](laporan/LAPORAN_CODE_REVIEW.pdf)

---

## ✨ Fitur

### 🔐 Autentikasi & Hak Akses

- Login dengan username dan password
- Password di-hash menggunakan `password_hash()`
- Session regeneration setelah login
- Cookie `HttpOnly` dan `SameSite`
- Role-based access control: **Admin**, **Kasir**, **Gudang**

### 👨‍💼 Admin

- Dashboard statistik
- Manajemen user
- Manajemen kategori barang
- Manajemen vendor
- Manajemen customer
- Manajemen payment
- Pengaturan aplikasi (nama toko, PPN, warna, footer struk)
- Laporan penjualan dan pembelian

### 🛒 Kasir

- Point of Sale (POS) dengan pencarian barang
- Keranjang belanja interaktif
- Diskon per item dan diskon global
- Perhitungan PPN otomatis
- Perhitungan kembalian
- Pemilihan metode pembayaran
- Cetak struk

### 📦 Gudang

- Manajemen data barang
- Pembelian dari vendor
- Penerimaan pembelian (stok bertambah otomatis)
- Penolakan pembelian dengan alasan
- Manajemen stok
- Audit penyesuaian stok
- Peringatan stok minimum dan barang kedaluwarsa

---

## 🔒 Perbaikan Keamanan & Integritas Data

Project ini sudah melalui perbaikan berdasarkan hasil code review:

| Masalah | Perbaikan |
|---|---|
| Total transaksi bisa dimanipulasi dari browser | Total, PPN, diskon, dan kembalian dihitung ulang di server |
| Stok bisa menjadi negatif (oversell) | Validasi stok + row lock + update stok atomik |
| Pembelian bisa diterima dua kali | Status `pending` diverifikasi dengan row lock |
| Tidak ada proteksi CSRF | CSRF token pada transaksi penjualan dan pembelian |
| Status `rejected` tidak tersimpan | Schema dan migrasi database diperbaiki |
| Penyesuaian stok bisa negatif | Validasi stok + audit `penyesuaian_stok` |
| Session fixation | `session_regenerate_id(true)` setelah login |
| Struk menampilkan user yang salah | Struk memakai kasir dari data transaksi |

---

## 🧰 Teknologi

| Komponen | Keterangan |
|---|---|
| Bahasa | PHP 8.x (native, PDO) |
| Database | MySQL 5.7+ / MariaDB 10.4+ |
| Frontend | HTML, CSS, JavaScript |
| Web Server | Apache (XAMPP) atau PHP Built-in Server |
| Pengujian | PHP CLI + cURL regression test |
| Dokumentasi UI | Playwright MCP (`@playwright/mcp`) + Google Chrome headless |

---

## 📋 Persyaratan

- PHP **8.0+**
- MySQL **5.7+** atau MariaDB **10.4+**
- Ekstensi PHP: `pdo_mysql`, `session`, `mbstring`
- Web server (XAMPP/Laragon) atau PHP built-in server

---

## 🚀 Instalasi

### 1. Clone Repository

```bash
git clone git@github.com:naufalelghazy/pos_minimart.git
cd pos_minimart
```

### 2. Siapkan Database

**Database baru:**

```bash
mysql -u root < database/schema.sql
```

**Database lama yang sudah berisi data:**

```bash
mysql -u root pos_minimart < database/migration_code_review.sql
```

### 3. Konfigurasi Database

Sesuaikan file `config/database.php`:

```php
private $host = 'localhost';
private $db_name = 'pos_minimart';
private $username = 'root';
private $password = '';
```

### 4. Jalankan Aplikasi

**Menggunakan PHP built-in server:**

```bash
php -S 127.0.0.1:8080 -t .
```

Buka:

```text
http://127.0.0.1:8080
```

**Menggunakan XAMPP:**

Letakkan folder project di `C:\xampp\htdocs\pos_minimart`, lalu buka:

```text
http://localhost/pos_minimart
```

---

## 👤 Akun Default

| Username | Password | Role | Akses |
|---|---|---|---|
| `admin` | `password` | Admin | Semua fitur |
| `kasir1` | `password` | Kasir | POS, struk, laporan penjualan |
| `gudang1` | `password` | Gudang | Barang, pembelian, stok |

> ⚠️ Segera ubah password default sebelum digunakan di lingkungan nyata.

---

## 🧪 Pengujian

Regression test tersedia di `tests/code_review_test.php`.

**Persiapan:**

1. Database sudah diimpor.
2. Aplikasi berjalan di `http://127.0.0.1:8080`.

**Jalankan:**

```bash
php tests/code_review_test.php
```

**Hasil terakhir:**

```text
=====================================
PASS: 14 | FAIL: 0
=====================================
```

Skenario yang diuji:

- Login dan CSRF token
- Transaksi tanpa CSRF token
- Manipulasi total pembayaran
- Rekalkulasi total oleh server
- Penyimpanan metode pembayaran
- Pengurangan stok
- Oversell / stok tidak cukup
- Pembelian melebihi stok saat ini
- Penerimaan pembelian idempoten
- Penolakan pembelian dan alasan
- Penyesuaian stok negatif
- Audit penyesuaian stok

---

## 📂 Struktur Project

```text
pos_minimart/
├── assets/
│   └── css/
│       ├── style.css
│       └── dynamic.php
├── config/
│   ├── config.php
│   └── database.php
├── database/
│   ├── schema.sql
│   ├── pos_minimart.sql
│   └── migration_code_review.sql
├── laporan/
│   ├── README.md
│   ├── LAPORAN_CODE_REVIEW.pdf
│   ├── LAPORAN_CODE_REVIEW.docx
│   ├── LAPORAN_CODE_REVIEW.md
│   └── LAPORAN_CODE_REVIEW.html
├── models/
│   ├── Barang.php
│   ├── Customer.php
│   ├── KategoriBarang.php
│   ├── Mahasiswa.php
│   ├── Payment.php
│   ├── Pembelian.php
│   ├── Pengaturan.php
│   ├── Penjualan.php
│   ├── User.php
│   └── Vendor.php
├── tests/
│   └── code_review_test.php
├── dashboard.php
├── penjualan.php
├── pembelian.php
├── stok.php
├── struk.php
├── barang.php
├── kategori.php
├── vendor.php
├── customer.php
├── payment.php
├── users.php
├── pengaturan.php
├── laporan_penjualan.php
├── laporan_pembelian.php
├── login.php
├── register.php
├── logout.php
├── index.php
├── sidebar.php
└── README.md
```

---

## 📊 Hasil Code Review

| Tingkat | Jumlah |
|---|---:|
| 🔴 Kritis | 2 |
| 🟠 Tinggi | 3 |
| 🟡 Sedang | 5 |
| 🔵 Rendah | 2 |
| **Total** | **12** |

Dokumen lengkap berisi analisis, bukti pengujian, perbaikan, dan regression test tersedia di folder [`laporan/`](laporan/). Laporan PDF/DOCX juga dilengkapi **11 screenshot antarmuka** yang diambil otomatis menggunakan **Playwright MCP**.

---

## 🛠️ Troubleshooting

### Koneksi database gagal

- Pastikan MySQL/MariaDB berjalan.
- Periksa `host`, `db_name`, `username`, dan `password` pada `config/database.php`.
- Pastikan database `pos_minimart` sudah dibuat.

### Halaman blank / fatal error

- Pastikan seluruh tabel sudah dibuat melalui `database/schema.sql`.
- Jika memakai database lama, jalankan `database/migration_code_review.sql`.
- Periksa log PHP/Apache.

### CSS tidak muncul

- Pastikan folder `assets/` ikut ter-clone.
- Gunakan URL yang sesuai, misalnya `http://127.0.0.1:8080`.

---

## 👨‍🎓 Author

| Identitas | Keterangan |
|---|---|
| Nama | **Muhammad Naufal Nurelghazy** |
| Kelas | IF-2-KM |
| NIM | 4112755201250129 |
| Mata Kuliah | Proyek Web |
| Dosen | Deden |

---

## 📄 Lisensi

Project ini dibuat untuk keperluan pembelajaran dan tugas akademik. Silakan digunakan dan dikembangkan dengan mencantumkan sumber.
