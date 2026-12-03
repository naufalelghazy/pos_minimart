# 📋 Laporan Code Review Individu

## Aplikasi POS Minimart

<p align="center">
  <strong>Muhammad Naufal Nurelghazy</strong><br>
  IF-2-KM &nbsp;•&nbsp; NIM 4112755201250129<br>
  Mata Kuliah Proyek Web &nbsp;•&nbsp; Dosen: Deden
</p>

---

## 📌 Ringkasan

Folder ini berisi laporan **code review individu** terhadap aplikasi **POS Minimart** berbasis PHP dan MySQL. Review mencakup pembacaan source code, pengujian black-box, perbaikan kode, dan regression test.

| Metrik | Hasil |
|---|---|
| Temuan code review | **12 temuan** |
| Tingkat kritis | **2** |
| Tingkat tinggi | **3** |
| Regression test | **14 PASS / 0 FAIL** |
| File kode yang diperbaiki | **13 file** |
| Status | ✅ Selesai dan teruji |

### Komposisi Temuan

| Tingkat | Jumlah | Contoh Temuan |
|---|---:|---|
| 🔴 Kritis | 2 | Manipulasi total transaksi, oversell stok |
| 🟠 Tinggi | 3 | Pembelian ganda, status `rejected` tidak valid, tidak ada CSRF |
| 🟡 Sedang | 5 | Tabel `payment`/`mahasiswa` hilang, stok negatif, session |
| 🔵 Rendah | 2 | Metode pembayaran tidak tersimpan, validasi pembelian keliru |

---

## 🚀 Akses Cepat

| Dokumen | Format | Kegunaan |
|---|---|---|
| [LAPORAN_CODE_REVIEW.pdf](LAPORAN_CODE_REVIEW.pdf) | PDF | **Versi final siap cetak/kumpul** |
| [LAPORAN_CODE_REVIEW.docx](LAPORAN_CODE_REVIEW.docx) | DOCX | Versi yang dapat diedit |
| [LAPORAN_CODE_REVIEW.md](LAPORAN_CODE_REVIEW.md) | Markdown | Sumber laporan |
| [LAPORAN_CODE_REVIEW.html](LAPORAN_CODE_REVIEW.html) | HTML | Versi web/print |

> 💡 **Disarankan:** gunakan file **PDF** untuk pengumpulan tugas, dan file **DOCX** jika perlu melakukan perubahan sebelum dikumpulkan.

### 📸 Dokumentasi Screenshot

Laporan versi PDF dan DOCX sudah dilengkapi **11 screenshot halaman aplikasi** yang diambil otomatis menggunakan **Playwright MCP**:

| No | Halaman | File |
|---:|---|---|
| 1 | Login | `screenshots/01-halaman-login.png` |
| 2 | Dashboard Admin | `screenshots/02-dashboard-admin.png` |
| 3 | Point of Sale (POS) | `screenshots/03-halaman-pos.png` |
| 4 | Keranjang & Perhitungan | `screenshots/04-keranjang-pos.png` |
| 5 | Struk Transaksi | `screenshots/05-struk-transaksi.png` |
| 6 | Laporan Penjualan | `screenshots/06-laporan-penjualan.png` |
| 7 | Pembelian | `screenshots/07-halaman-pembelian.png` |
| 8 | Manajemen Stok | `screenshots/08-manajemen-stok.png` |
| 9 | Payment | `screenshots/09-halaman-payment.png` |
| 10 | Data Barang | `screenshots/10-data-barang.png` |
| 11 | Pengaturan | `screenshots/11-pengaturan.png` |

---

## 🔍 Temuan Utama

### 1. Manipulasi Total Transaksi — 🔴 Kritis

Total belanja, PPN, dan kembalian sebelumnya diambil langsung dari hidden input browser.

```text
2 barang × Rp10.000 = Rp20.000
total_harga dikirim  = Rp1
total_bayar dikirim  = Rp1
```

**Dampak:** transaksi tersimpan sebesar Rp1 walaupun detail barang bernilai Rp20.000.

**Perbaikan:** server menghitung ulang harga, diskon, PPN, total, dan kembalian langsung dari tabel `barang`.

---

### 2. Oversell / Stok Negatif — 🔴 Kritis

Validasi stok hanya dilakukan di JavaScript, sehingga dapat dilewati dengan request langsung.

```text
Stok tersedia : 1
Jumlah dibeli : 5
Stok akhir    : -4
```

**Perbaikan:** validasi stok dilakukan di server dengan `SELECT ... FOR UPDATE` dan pengurangan stok atomik `WHERE stok >= jumlah`.

---

### 3. Penerimaan Pembelian Ganda — 🟠 Tinggi

Tombol **Terima** tidak mengecek status pembelian.

```text
Klik Terima #1 → stok +10
Klik Terima #2 → stok +10 lagi
```

**Perbaikan:** status dikunci dan diverifikasi harus `pending` sebelum stok ditambahkan.

---

### 4. Status Penolakan Tidak Valid — 🟠 Tinggi

`ENUM` pada tabel `pembelian` tidak memiliki nilai `rejected`, dan kolom `alasan_tolak` tidak ada.

**Perbaikan:** schema diperbarui dan ditambahkan migrasi database.

---

### 5. Tidak Ada Proteksi CSRF — 🟠 Tinggi

Form transaksi dapat dikirim dari situs lain selama session pengguna aktif.

**Perbaikan:** ditambahkan CSRF token pada proses penjualan dan pembelian.

---

### 6. Tabel `payment` dan `mahasiswa` Tidak Ada — 🟡 Sedang

Halaman Payment dan Registrasi mengalami fatal error karena tabelnya tidak ada di database.

**Perbaikan:** tabel ditambahkan ke schema dan file migrasi.

---

## 🛠️ Ringkasan Perbaikan

| Area | Perbaikan |
|---|---|
| 💳 Penjualan | Rekalkulasi total di server, validasi stok, CSRF, simpan metode pembayaran |
| 📦 Pembelian | Penerimaan idempoten, status `rejected`, alasan penolakan, CSRF |
| 📊 Stok | Stok tidak bisa negatif, audit penyesuaian stok |
| 🔐 Keamanan | CSRF, regenerasi session, cookie HttpOnly/SameSite |
| 🗄️ Database | Migrasi kolom dan tabel yang hilang |
| 🧾 Struk | Nama kasir sesuai transaksi dan escaping output |
| 🧪 Pengujian | Regression test otomatis 14 skenario |

---

## 🧪 Bukti Pengujian

Regression test tersedia di:

```text
../tests/code_review_test.php
```

Jalankan:

```bash
php tests/code_review_test.php
```

Hasil terakhir:

```text
=====================================
PASS: 14 | FAIL: 0
=====================================
```

Skenario yang diuji meliputi:

- Login dan token CSRF
- Penolakan transaksi tanpa CSRF
- Penolakan pembayaran di bawah total
- Rekalkulasi total palsu
- Penyimpanan metode pembayaran
- Pengurangan stok yang benar
- Penolakan oversell
- Pembelian melebihi stok saat ini
- Penerimaan pembelian idempoten
- Penolakan pembelian beserta alasan
- Penolakan stok negatif
- Audit penyesuaian stok

---

## 📂 Struktur Folder

```text
pos_minimart/
├── laporan/
│   ├── README.md                     ← halaman ini
│   ├── LAPORAN_CODE_REVIEW.pdf       ← versi final
│   ├── LAPORAN_CODE_REVIEW.docx      ← versi editable
│   ├── LAPORAN_CODE_REVIEW.md        ← sumber Markdown
│   ├── LAPORAN_CODE_REVIEW.html      ← versi web
│   └── screenshots/                  ← 11 screenshot halaman aplikasi
│
├── tests/
│   └── code_review_test.php          ← regression test
│
├── database/
│   ├── schema.sql                    ← schema terbaru
│   └── migration_code_review.sql     ← migrasi database lama
│
└── ... source code aplikasi
```

---

## 📖 Isi Laporan

| Bab | Pembahasan |
|---|---|
| **BAB I** | Pendahuluan: latar belakang, tujuan, ruang lingkup, metode, lingkungan uji |
| **BAB II** | Profil aplikasi dan alur bisnis |
| **BAB III** | Hasil code review dan 12 temuan |
| **BAB IV** | Pengujian sebelum perbaikan beserta bukti |
| **BAB V** | Perbaikan yang dilakukan |
| **BAB VI** | Pengujian setelah perbaikan dan perbandingan hasil |
| **BAB VII** | Kesimpulan dan rekomendasi |

---

## ⚙️ Cara Menjalankan Aplikasi

```bash
# 1. Import database baru
mysql -u root < database/schema.sql

# 2. Jika memakai database lama, jalankan migrasi
mysql -u root pos_minimart < database/migration_code_review.sql

# 3. Jalankan aplikasi
php -S 127.0.0.1:8080 -t .

# 4. Login
# URL      : http://127.0.0.1:8080
# Admin    : admin / password
# Kasir    : kasir1 / password
# Gudang   : gudang1 / password
```

---

## ✅ Kesimpulan

Aplikasi POS Minimart sudah memiliki struktur yang cukup baik, tetapi masih memiliki dua bug kritis pada proses penjualan. Setelah perbaikan dilakukan:

- Total transaksi tidak lagi dapat dimanipulasi dari browser.
- Stok tidak dapat menjadi negatif.
- Pembelian tidak dapat diterima dua kali.
- Penolakan pembelian tersimpan dengan status dan alasan yang benar.
- Seluruh regression test berhasil dijalankan.

---

<p align="center">
  <strong>Muhammad Naufal Nurelghazy</strong><br>
  NIM 4112755201250129 &nbsp;•&nbsp; IF-2-KM<br>
  Proyek Web &nbsp;•&nbsp; Dosen: Deden
</p>
