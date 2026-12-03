# LAPORAN CODE REVIEW INDIVIDU

## Aplikasi POS Minimart

<br>

| Identitas | Keterangan |
|---|---|
| **Nama** | **Muhammad Naufal Nurelghazy** |
| **Kelas** | **IF-2-KM** |
| **NIM** | **4112755201250129** |
| **Mata Kuliah** | **Proyek Web** |
| **Dosen** | **Deden** |
| **Tanggal** | 3 Desember 2026 |

<br>

---

## BAB I — PENDAHULUAN

### 1.1 Latar Belakang

Aplikasi POS Minimart merupakan aplikasi Point of Sale berbasis PHP dan MySQL yang digunakan untuk mengelola penjualan, pembelian, stok barang, pelanggan, vendor, serta laporan transaksi. Aplikasi ini memiliki beberapa level pengguna, yaitu Admin, Kasir, dan Gudang.

Sebagai bagian dari tugas Proyek Web, dilakukan **code review individu** untuk mengevaluasi kualitas source code dan perilaku aplikasi. Code review tidak hanya membaca kode, tetapi juga melakukan pengujian, menemukan kesalahan, memberikan kritik, memperbaiki temuan, lalu mendemonstrasikan hasil pengujian dan perbaikan.

### 1.2 Tujuan

1. Menguji fungsi utama aplikasi POS Minimart.
2. Menemukan kesalahan, celah keamanan, dan kekurangan pada source code.
3. Memberikan kritik serta komentar terhadap hasil pengujian.
4. Melakukan perbaikan berdasarkan temuan.
5. Mendemonstrasikan hasil pengujian sebelum dan sesudah perbaikan.

### 1.3 Ruang Lingkup

Ruang lingkup review difokuskan pada:

- Proses autentikasi dan session.
- Transaksi penjualan (POS): perhitungan total, PPN, diskon, pembayaran, dan stok.
- Transaksi pembelian: pembuatan, penerimaan, dan penolakan pembelian.
- Manajemen stok.
- Struk transaksi.
- Halaman pendukung yang mengalami error: Payment dan Registrasi Mahasiswa.
- Keamanan dasar: CSRF, validasi server-side, dan penanganan error.

### 1.4 Metode Pengujian

| Metode | Keterangan |
|---|---|
| **Static review** | Membaca source code PHP, model, query SQL, dan schema database. |
| **Black-box testing** | Menguji aplikasi melalui HTTP request menggunakan cURL dan halaman web lokal. |
| **Regression testing** | Menjalankan ulang skenario setelah perbaikan untuk memastikan bug tidak muncul kembali. |
| **Database verification** | Memeriksa langsung isi tabel `penjualan`, `detail_penjualan`, `pembelian`, `barang`, dan tabel audit. |
| **Dokumentasi antarmuka** | Mengambil screenshot halaman aplikasi secara otomatis menggunakan **Playwright MCP**. |

### 1.5 Lingkungan Pengujian

| Komponen | Spesifikasi |
|---|---|
| Sistem Operasi | Windows |
| PHP | 8.2.12 |
| Database | MariaDB 10.4.32 (XAMPP) |
| Web Server | PHP Built-in Server (`php -S 127.0.0.1:8080`) |
| Alat Uji | cURL, browser, PHP CLI, query SQL langsung, dan **Playwright MCP** |
| Alat Screenshot | Playwright MCP (`@playwright/mcp`) dengan browser Chrome headless |
| Akun Uji | `admin / password` |

---

## BAB II — PROFIL APLIKASI

### 2.1 Struktur Utama

| Folder/File | Fungsi |
|---|---|
| `config/` | Konfigurasi aplikasi, session, dan koneksi database. |
| `models/` | Model untuk User, Barang, Penjualan, Pembelian, Customer, Vendor, dan lainnya. |
| `database/` | Schema dan data awal aplikasi. |
| `penjualan.php` | Halaman POS dan proses checkout. |
| `pembelian.php` | Halaman pembelian dan proses penerimaan/penolakan. |
| `stok.php` | Manajemen dan penyesuaian stok. |
| `struk.php` | Cetak struk penjualan. |
| `payment.php` | CRUD metode/master pembayaran. |
| `register.php` | Registrasi akun mahasiswa. |

### 2.2 Alur Bisnis yang Diuji

1. Pengguna login sesuai role.
2. Kasir memilih barang, mengatur jumlah dan diskon, lalu membayar.
3. Sistem menyimpan transaksi, detail transaksi, dan mengurangi stok.
4. Gudang membuat pembelian dari vendor.
5. Pembelian diterima (stok bertambah) atau ditolak (stok tidak berubah).
6. Admin melihat laporan dan struk.

### 2.3 Dokumentasi Antarmuka Aplikasi

Screenshot berikut diambil langsung dari aplikasi yang berjalan menggunakan **Playwright MCP** pada resolusi desktop 1440 × 900 px (beberapa halaman menggunakan tinggi/lebar tambahan agar seluruh konten terlihat). Data yang tampil merupakan data uji yang dibuat untuk keperluan dokumentasi.

#### 2.3.1 Halaman Login

![Halaman Login](screenshots/01-halaman-login.png)

*Gambar 2.1 — Halaman login dengan form username, password, dan informasi akun demo.*

#### 2.3.2 Dashboard Admin

![Dashboard Admin](screenshots/02-dashboard-admin.png)

*Gambar 2.2 — Dashboard admin menampilkan ringkasan penjualan hari ini, jumlah transaksi, total barang, stok minimum, dan aktivitas terbaru.*

#### 2.3.3 Halaman Point of Sale (POS)

![Halaman POS](screenshots/03-halaman-pos.png)

*Gambar 2.3 — Halaman POS dengan daftar barang, pencarian, dan panel keranjang belanja.*

#### 2.3.4 Keranjang dan Perhitungan Transaksi

![Keranjang POS](screenshots/04-keranjang-pos.png)

*Gambar 2.4 — Keranjang berisi dua jenis barang, diskon, PPN 10%, total, customer, metode pembayaran, jumlah bayar, dan kembalian.*

#### 2.3.5 Struk Transaksi

![Struk Transaksi](screenshots/05-struk-transaksi.png)

*Gambar 2.5 — Struk hasil transaksi yang menampilkan nomor transaksi, kasir, rincian barang, subtotal, PPN, total, pembayaran, dan kembalian.*

#### 2.3.6 Laporan Penjualan

![Laporan Penjualan](screenshots/06-laporan-penjualan.png)

*Gambar 2.6 — Laporan penjualan dengan filter tanggal, ringkasan total penjualan, jumlah transaksi, rata-rata transaksi, dan detail transaksi.*

#### 2.3.7 Halaman Pembelian

![Halaman Pembelian](screenshots/07-halaman-pembelian.png)

*Gambar 2.7 — Form pembelian barang dari vendor beserta tabel daftar pembelian.*

#### 2.3.8 Manajemen Stok

![Manajemen Stok](screenshots/08-manajemen-stok.png)

*Gambar 2.8 — Halaman manajemen stok dengan filter, form penyesuaian stok, alasan penyesuaian, dan daftar stok barang.*

#### 2.3.9 Halaman Payment

![Halaman Payment](screenshots/09-halaman-payment.png)

*Gambar 2.9 — Halaman master payment yang sebelumnya mengalami fatal error karena tabel belum tersedia.*

#### 2.3.10 Data Barang

![Data Barang](screenshots/10-data-barang.png)

*Gambar 2.10 — Form tambah data barang dengan kategori, satuan, harga beli, harga jual, diskon, stok, stok minimum, dan tanggal kedaluwarsa.*

#### 2.3.11 Pengaturan Aplikasi

![Pengaturan Aplikasi](screenshots/11-pengaturan.png)

*Gambar 2.11 — Halaman pengaturan untuk nama toko, alamat, kontak, PPN, footer struk, dan tema warna aplikasi.*

---

## BAB III — HASIL CODE REVIEW

### 3.1 Ringkasan Temuan

Ditemukan **12 temuan** dengan rincian:

| Tingkat | Jumlah |
|---|---|
| Kritis | 2 |
| Tinggi | 3 |
| Sedang | 5 |
| Rendah | 2 |

### 3.2 Daftar Temuan

| ID | Tingkat | Temuan | Lokasi | Dampak |
|---|---|---|---|---|
| CR-01 | **Kritis** | Total transaksi, PPN, kembalian, dan subtotal dipercaya dari browser | `penjualan.php` blok `process_transaction` | Penjual dapat memanipulasi total menjadi Rp1 untuk barang bernilai Rp20.000. |
| CR-02 | **Kritis** | Stok tidak divalidasi di server saat checkout | `penjualan.php`, `Barang::updateStok()` | Stok dapat menjadi negatif (oversell). |
| CR-03 | **Tinggi** | Penerimaan pembelian tidak mengecek status `pending` | `pembelian.php` action `complete` | Tombol "Terima" ditekan dua kali membuat stok bertambah dua kali. |
| CR-04 | **Tinggi** | Status `rejected` dan kolom `alasan_tolak` tidak ada di schema | `database/schema.sql`, `pembelian.php` | Penolakan pembelian dilaporkan sukses, tetapi status tersimpan kosong. |
| CR-05 | **Tinggi** | Tidak ada proteksi CSRF pada form transaksi | `penjualan.php`, `pembelian.php` | Transaksi dapat dipalsukan dari situs lain selama session korban aktif. |
| CR-06 | **Sedang** | Tabel `payment` dan `mahasiswa` tidak ada di schema | `models/Payment.php`, `models/Mahasiswa.php` | Halaman Payment dan Registrasi mengalami fatal error. |
| CR-07 | **Sedang** | Penyesuaian stok dapat membuat stok negatif dan menimpa deskripsi barang | `stok.php`, `Barang::updateStok()` | Data stok tidak valid dan deskripsi barang hilang. |
| CR-08 | **Sedang** | Struk menampilkan user yang sedang login, bukan kasir transaksi | `struk.php` | Riwayat struk menjadi tidak akurat saat dibuka user lain. |
| CR-09 | **Sedang** | Session tidak diperbarui setelah login dan cookie kurang aman | `config/config.php`, `login.php`, `logout.php` | Rentan session fixation dan cookie theft. |
| CR-10 | **Sedang** | Nomor transaksi/faktur memakai `COUNT(*)` | `models/Penjualan.php`, `models/Pembelian.php` | Nomor dapat duplikat saat transaksi bersamaan atau setelah data dihapus. |
| CR-11 | **Rendah** | Metode pembayaran dipilih di UI tetapi tidak disimpan | `penjualan.php` | Laporan tidak mengetahui metode pembayaran yang digunakan. |
| CR-12 | **Rendah** | Pembelian dibatasi oleh stok yang tersedia saat ini | `pembelian.php` | Barang masuk tidak bisa dibeli dalam jumlah besar, padahal pembelian menambah stok. |

### 3.3 Kritik dan Komentar

Secara umum aplikasi sudah memiliki struktur yang cukup baik: pemisahan model, penggunaan PDO prepared statement, pembatasan role, dan transaksi database pada proses pembelian. Namun, prinsip **"jangan percaya input dari client"** belum diterapkan pada proses checkout. Harga, subtotal, PPN, total, dan kembalian dikirim sebagai hidden input lalu langsung disimpan. Akibatnya, validasi yang terlihat di JavaScript hanya bersifat kosmetik karena dapat dilewati dengan mudah menggunakan alat seperti cURL atau Postman.

Selain itu, beberapa fitur terlihat sudah dirancang di UI tetapi belum didukung database, misalnya metode pembayaran, status `rejected`, dan tabel `payment`. Hal ini menunjukkan adanya ketidaksesuaian antara tampilan, logika aplikasi, dan schema database.

---

## BAB IV — PENGUJIAN SEBELUM PERBAIKAN

### 4.1 Skenario dan Hasil

| No | Skenario | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|
| T-01 | Login dengan `admin / password` | Masuk ke dashboard | Masuk ke dashboard | Lulus |
| T-02 | Login dengan password salah | Ditolak | Ditolak | Lulus |
| T-03 | Transaksi normal 2 barang × Rp10.000 | Total Rp20.000 + PPN | Total sesuai | Lulus |
| T-04 | Manipulasi `total_harga=1`, `total_bayar=1` | Ditolak | Transaksi tersimpan dengan total Rp1 | **Gagal** |
| T-05 | Checkout qty 5 dari stok 1 | Ditolak | Transaksi tersimpan, stok menjadi **-4** | **Gagal** |
| T-06 | Klik "Terima" pembelian dua kali | Stok hanya bertambah sekali | Stok bertambah dua kali | **Gagal** |
| T-07 | Tolak pembelian dengan alasan | Status `rejected` + alasan tersimpan | Status kosong, alasan tidak tersimpan | **Gagal** |
| T-08 | Buka halaman Payment | Halaman tampil normal | Fatal error: tabel `payment` tidak ada | **Gagal** |
| T-09 | Registrasi mahasiswa | Registrasi berhasil | Fatal error: tabel `mahasiswa` tidak ada | **Gagal** |
| T-10 | Penyesuaian stok -100 dari stok 5 | Ditolak | Stok dapat menjadi negatif | **Gagal** |
| T-11 | Kirim transaksi tanpa CSRF token | Ditolak | Sebelum perbaikan tidak ada mekanisme CSRF | **Gagal** |
| T-12 | Buka struk transaksi milik kasir lain | Nama kasir transaksi tampil | Nama user yang sedang login tampil | **Gagal** |

### 4.2 Bukti Pengujian Awal

**T-04 — Manipulasi total transaksi**

Request yang dikirim:

```text
items          = 2 × Rp10.000 (subtotal Rp20.000)
total_harga    = 1
total_bayar    = 1
ppn            = 0
```

Hasil di database:

```text
penjualan.total_harga = 1.00
penjualan.total_bayar = 1.00
detail_penjualan.subtotal = 20000.00
barang.stok: 5 -> 3
```

**Komentar:** server menyimpan total Rp1 walaupun detail transaksi bernilai Rp20.000. Ini adalah bug integritas data yang sangat serius.

**T-05 — Oversell**

```text
barang.stok sebelum = 1
quantity dikirim     = 5
barang.stok sesudah = -4
```

**Komentar:** validasi stok hanya ada di JavaScript. Request langsung ke server melewati validasi tersebut.

**T-06 — Penerimaan pembelian ganda**

```text
stok sebelum = 3
complete #1  -> stok 5
complete #2  -> stok 7
```

**Komentar:** action `complete` tidak memeriksa apakah pembelian masih `pending`.

**T-07 — Penolakan pembelian**

```text
Aplikasi menampilkan: "Pembelian telah ditolak"
Database status      : "" (kosong)
Query alasan_tolak   : ERROR 1054 Unknown column 'alasan_tolak'
```

**Komentar:** status `rejected` tidak ada pada `ENUM`, sehingga nilai tidak tersimpan dengan benar.

**T-08 dan T-09 — Fatal error**

```text
Fatal error: Uncaught PDOException: SQLSTATE[42S02]:
Base table or view not found: 1146 Table 'pos_minimart.payment' doesn't exist
```

```text
Fatal error: Uncaught PDOException: SQLSTATE[42S02]:
Base table or view not found: 1146 Table 'pos_minimart.mahasiswa' doesn't exist
```

---

## BAB V — PERBAIKAN YANG DILAKUKAN

### 5.1 Ringkasan Perbaikan

| Temuan | Perbaikan | File yang Diubah |
|---|---|---|
| CR-01 | Server menghitung ulang harga, diskon, PPN, total, dan kembalian dari database | `penjualan.php` |
| CR-02 | Validasi stok + `SELECT ... FOR UPDATE` + pengurangan stok atomik | `penjualan.php`, `models/Barang.php` |
| CR-03 | Cek status `pending` dengan row lock sebelum menerima pembelian | `pembelian.php` |
| CR-04 | Menambah `rejected` pada ENUM dan kolom `alasan_tolak` | `database/schema.sql`, `database/migration_code_review.sql` |
| CR-05 | Menambah CSRF token pada transaksi penjualan dan pembelian | `config/config.php`, `penjualan.php`, `pembelian.php` |
| CR-06 | Menambah tabel `payment` dan `mahasiswa` | `database/schema.sql`, migrasi |
| CR-07 | Stok tidak boleh negatif + audit `penyesuaian_stok` | `models/Barang.php`, `stok.php`, schema |
| CR-08 | Struk memakai nama kasir dari transaksi + escaping output | `models/Penjualan.php`, `struk.php` |
| CR-09 | `session_regenerate_id(true)`, cookie HttpOnly/SameSite, logout membersihkan cookie | `login.php`, `config/config.php`, `logout.php` |
| CR-10 | Nomor transaksi/faktur memakai komponen acak | `models/Penjualan.php`, `models/Pembelian.php` |
| CR-11 | Menyimpan `metode_pembayaran` ke database | `penjualan.php`, `models/Penjualan.php`, schema |
| CR-12 | Menghapus pembatasan qty pembelian terhadap stok saat ini | `pembelian.php` |

### 5.2 Perbaikan CR-01 — Hitung Ulang Total di Server

**Sebelum:** total diambil langsung dari `$_POST`.

```php
$total_harga = floatval(sanitizeInput($_POST['total_harga'] ?? 0));
$total_bayar = floatval(sanitizeInput($_POST['total_bayar'] ?? 0));
$kembalian   = floatval(sanitizeInput($_POST['kembalian'] ?? 0));
```

**Sesudah:** harga diambil dari tabel `barang`, lalu total dihitung ulang.

```php
$row_lock->execute([':id' => $barang_id]);
$row = $row_lock->fetch(PDO::FETCH_ASSOC);

$price       = (float)$row['harga_jual'];
$line_total  = $price * $qty;
$item_diskon = min((float)$data['diskon'], $line_total);
$item_subtotal = $line_total - $item_diskon;

$subtotal_setelah_diskon = max(0, $subtotal_kotor - $diskon_global);
$ppn_nilai = round($subtotal_setelah_diskon * ($ppn_persen / 100));
$total_harga = round($subtotal_setelah_diskon + $ppn_nilai);
$kembalian = $total_bayar - $total_harga;

if ($kembalian < 0) {
    throw new Exception('Jumlah pembayaran kurang dari total tagihan!');
}
```

Dengan perbaikan ini, nilai `total_harga`, `ppn`, `kembalian`, `price`, dan `subtotal` yang dikirim browser tidak lagi dipercaya.

### 5.3 Perbaikan CR-02 — Stok Tidak Boleh Negatif

**Sebelum:**

```php
$barang->updateStok($item['id'], -$item['quantity']);
```

**Sesudah:** validasi stok dilakukan di dalam transaksi dengan row lock, lalu pengurangan stok dilakukan secara atomik.

```php
$row_lock = $db->prepare(
    "SELECT id, nama_barang, harga_jual, stok
     FROM barang WHERE id = :id FOR UPDATE"
);

if ($qty > $stock) {
    throw new Exception("Stok '{$row['nama_barang']}' tidak mencukupi...");
}

if (!$barang->reduceStok($item['id'], $item['quantity'])) {
    throw new Exception('Stok barang berubah saat transaksi diproses.');
}
```

Method `reduceStok()` di `models/Barang.php`:

```php
UPDATE barang
SET stok = stok - :jumlah
WHERE id = :id AND stok >= :jumlah
```

### 5.4 Perbaikan CR-03 — Penerimaan Pembelian Idempoten

```php
$lock_stmt = $db->prepare(
    "SELECT status FROM pembelian WHERE id = :id FOR UPDATE"
);
$lock_stmt->execute([':id' => $pembelian_id]);
$current = $lock_stmt->fetch(PDO::FETCH_ASSOC);

if ($current['status'] !== 'pending') {
    throw new Exception('Hanya pembelian berstatus Pending yang dapat diterima.');
}
```

Dengan row lock dan pengecekan status, klik "Terima" berulang tidak lagi menambah stok berkali-kali.

### 5.5 Perbaikan CR-04 — Status Penolakan

**Schema sebelum:**

```sql
status ENUM('pending', 'completed') DEFAULT 'pending'
```

**Schema sesudah:**

```sql
status ENUM('pending', 'completed', 'rejected') DEFAULT 'pending',
alasan_tolak TEXT
```

**Query penolakan sesudah:**

```php
UPDATE pembelian
SET status = 'rejected', alasan_tolak = :alasan
WHERE id = :id
```

### 5.6 Perbaikan CR-05 — CSRF Token

Helper pada `config/config.php`:

```php
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken($token) {
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}
```

Token diverifikasi pada proses checkout penjualan dan seluruh action pembelian.

### 5.7 Perbaikan CR-07 — Audit Penyesuaian Stok

Tabel baru:

```sql
CREATE TABLE penyesuaian_stok (
    id INT AUTO_INCREMENT PRIMARY KEY,
    barang_id INT,
    user_id INT,
    perubahan INT NOT NULL,
    alasan TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

Penyesuaian sekarang memakai `adjustStok()` yang menolak stok negatif, lalu menyimpan alasan ke tabel audit. Kolom `deskripsi` barang tidak lagi ditimpa.

### 5.8 Perbaikan CR-08 — Kasir pada Struk

Model `Penjualan::readOne()` sekarang mengambil dan menyimpan alias `kasir`, lalu struk menampilkannya:

```php
$this->kasir = $row['kasir'] ?? null;
```

```php
<span><?php echo htmlspecialchars($penjualan->kasir ?: $_SESSION['nama_lengkap']); ?></span>
```

### 5.9 Perbaikan CR-09 — Session

```php
session_regenerate_id(true);
```

```php
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
```

Logout sekarang menghapus `$_SESSION`, cookie session, lalu `session_destroy()`.

---

## BAB VI — PENGUJIAN SETELAH PERBAIKAN

### 6.1 Hasil Regression Test Otomatis

Perintah:

```bash
php tests/code_review_test.php
```

Output:

```text
[PASS] Login admin berhasil
[PASS] CSRF token tersedia pada halaman penjualan
[PASS] Transaksi tanpa CSRF token ditolak
[PASS] Pembayaran lebih kecil dari hasil hitung server ditolak
[PASS] Server mengabaikan total_harga/ppn palsu dan menghitung ulang
[PASS] Metode pembayaran tersimpan
[PASS] Stok berkurang tepat 2
[PASS] Pembelian melebihi stok ditolak oleh server
[PASS] Pembelian dengan jumlah melebihi stok saat ini tetap boleh dibuat (barang masuk)
[PASS] Penerimaan pembelian menambah stok sekali (3 + 10)
[PASS] Klik "Terima" kedua kali ditolak dan stok tidak bertambah lagi
[PASS] Pembelian dapat ditolak dengan status dan alasan tersimpan
[PASS] Penyesuaian stok yang membuat stok negatif ditolak
[PASS] Penyesuaian stok valid tersimpan di audit dan deskripsi barang tidak tertimpa

=====================================
PASS: 14 | FAIL: 0
=====================================
```

### 6.2 Perbandingan Sebelum dan Sesudah

| Skenario | Sebelum | Sesudah |
|---|---|---|
| Manipulasi total menjadi Rp1 | Diterima, total tersimpan Rp1 | Ditolak, total dihitung ulang dari database |
| Checkout qty 5 dari stok 1 | Diterima, stok -4 | Ditolak, stok tetap 1 |
| Terima pembelian dua kali | Stok bertambah dua kali | Klik kedua ditolak |
| Tolak pembelian | Status kosong | Status `rejected`, alasan tersimpan |
| Buka halaman Payment | Fatal error | Halaman tampil normal |
| Registrasi mahasiswa | Fatal error | Registrasi berhasil |
| Penyesuaian stok -100 | Stok negatif | Ditolak |
| Transaksi tanpa CSRF | Diterima | Ditolak |
| Struk kasir lain | Nama user yang login | Nama kasir transaksi |

### 6.3 Bukti Setelah Perbaikan

**Manipulasi total ditolak:**

```text
Error: Jumlah pembayaran kurang dari total tagihan!
Jumlah penjualan baru: 0
Stok barang tetap: 5
```

**Total dihitung ulang walaupun client memalsukan data:**

```text
Request client : total_harga=1, ppn=0, total_bayar=25000
Database       : total_harga=22000, ppn=2000, kembalian=3000
Metode         : BCA
Stok           : 5 -> 3
```

**Oversell ditolak:**

```text
Error: Stok 'Test Barang B' tidak mencukupi (tersedia 1, diminta 5).
Stok tetap 1; tidak ada transaksi baru.
```

**Penerimaan pembelian idempoten:**

```text
complete #1: stok 3 -> 13
complete #2: Error: Hanya pembelian berstatus Pending yang dapat diterima.
Stok tetap 13.
```

**Penolakan pembelian:**

```text
id | status   | alasan_tolak
2  | rejected | Harga tidak sesuai
```

---

## BAB VII — KESIMPULAN DAN REKOMENDASI

### 7.1 Kesimpulan

1. Aplikasi POS Minimart memiliki fitur yang cukup lengkap, tetapi masih mengandung **dua bug kritis** pada proses penjualan, yaitu manipulasi total transaksi dan oversell.
2. Masih ditemukan **ketidaksesuaian schema database** dengan kode aplikasi, sehingga fitur pembelian, payment, dan registrasi tidak berjalan sebagaimana mestinya.
3. Praktik keamanan dasar seperti CSRF, regenerasi session, dan validasi stok di server belum diterapkan.
4. Setelah perbaikan, seluruh skenario regression test (**14/14**) lulus. Total transaksi kini dihitung ulang di server, stok tidak dapat negatif, pembelian tidak dapat diterima dua kali, dan penolakan pembelian tersimpan dengan benar.

### 7.2 Rekomendasi

1. Terapkan **CSRF token pada seluruh form POST**, bukan hanya transaksi penjualan dan pembelian.
2. Gunakan **environment variable** untuk konfigurasi database; jangan hardcode kredensial.
3. Jangan tampilkan pesan exception database mentah kepada pengguna; gunakan logging.
4. Tambahkan **rate limiting** dan **password policy** pada login.
5. Tambahkan **pagination** pada tabel barang, penjualan, dan pembelian.
6. Pisahkan logika bisnis checkout ke service/model khusus agar lebih mudah diuji.
7. Tambahkan **audit log** untuk perubahan harga, diskon, dan penghapusan data.
8. Perbaiki dokumentasi `README.md` agar sesuai dengan aplikasi Minimart (saat ini masih menyebut "Apotek" dan "Obat").
9. Jalankan pengujian beban dan pengujian keamanan lanjutan sebelum aplikasi digunakan secara produksi.

---

## LAMPIRAN

### A. File yang Diubah

| File | Perubahan |
|---|---|
| `config/config.php` | Cookie session, CSRF helper |
| `login.php` | Regenerasi session |
| `logout.php` | Pembersihan session dan cookie |
| `penjualan.php` | Rekalkulasi total, validasi stok, CSRF, metode pembayaran |
| `models/Penjualan.php` | Kolom kasir & metode, nomor transaksi acak |
| `models/Barang.php` | `reduceStok()`, `adjustStok()` |
| `models/Pembelian.php` | Nomor faktur acak |
| `pembelian.php` | Idempotensi penerimaan, penolakan, CSRF, validasi qty |
| `stok.php` | Stok tidak negatif, audit penyesuaian |
| `struk.php` | Kasir transaksi & escaping |
| `database/schema.sql` | Kolom/tabel baru |
| `database/migration_code_review.sql` | Migrasi untuk database lama |
| `tests/code_review_test.php` | Regression test otomatis |
| `laporan/screenshots/*.png` | 11 screenshot antarmuka aplikasi (Playwright MCP) |

### B. Cara Menjalankan Aplikasi dan Pengujian

```bash
# 1. Import database
mysql -u root < database/schema.sql

# 2. Untuk database lama, jalankan migrasi
mysql -u root pos_minimart < database/migration_code_review.sql

# 3. Jalankan aplikasi
php -S 127.0.0.1:8080 -t .

# 4. Jalankan regression test (di terminal lain)
php tests/code_review_test.php
```

### C. Catatan Keterbatasan

- Pengujian dilakukan pada lingkungan lokal, bukan produksi.
- Pengujian keamanan bersifat dasar dan tidak menggantikan penetration test profesional.
- Pengujian performa/beban tidak termasuk dalam ruang lingkup laporan ini.
- Data uji dibuat sementara dan dihapus kembali oleh script pengujian.

<br>

---

**Disusun oleh:**

**Muhammad Naufal Nurelghazy**  
NIM 4112755201250129  
Kelas IF-2-KM  
Mata Kuliah Proyek Web  
Dosen: Deden
