<?php
require_once 'config/config.php';
requireRole(['admin', 'gudang']);

require_once 'models/Pembelian.php';
require_once 'models/Vendor.php';
require_once 'models/Barang.php';

$database = new Database();
$db = $database->getConnection();

$pembelian = new Pembelian($db);
$vendor = new Vendor($db);
$barang = new Barang($db);

$message = '';
$message_type = '';

// Handle form submission
if ($_POST) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $message = 'Error: Sesi tidak valid (CSRF token). Silakan muat ulang halaman.';
        $message_type = 'error';
    } elseif (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                try {
                    $db->beginTransaction();

                    // Validasi vendor
                    $vendor_id = (int)sanitizeInput($_POST['vendor_id'] ?? 0);
                    if ($vendor_id <= 0) {
                        throw new Exception('Silakan pilih vendor terlebih dahulu.');
                    }

                    // Validasi tanggal pembelian
                    $tanggal_pembelian = sanitizeInput($_POST['tanggal_pembelian'] ?? '');
                    if (empty($tanggal_pembelian)) {
                        throw new Exception('Tanggal pembelian wajib diisi.');
                    }

                    // Ambil dan validasi item
                    $items = json_decode($_POST['items'] ?? '[]', true);
                    if (!is_array($items) || count($items) === 0) {
                        throw new Exception('Transaksi gagal! Pilih minimal 1 barang serta isi jumlah dan harganya.');
                    }

                    $total_harga_valid = 0;
                    $validated_items = [];

                    $cek_stok_stmt = $db->prepare("SELECT nama_barang, stok FROM barang WHERE id = :id LIMIT 1");

                    foreach ($items as $index => $item) {
                        $baris = $index + 1;
                        $barang_id = (int)($item['id'] ?? 0);
                        $jumlah = (int)($item['quantity'] ?? 0);
                        $harga_satuan = (float)($item['price'] ?? 0);

                        if ($barang_id <= 0) {
                            throw new Exception("Barang pada baris ke-{$baris} belum dipilih.");
                        }

                        if ($jumlah <= 0) {
                            throw new Exception("Jumlah barang pada baris ke-{$baris} harus lebih dari 0.");
                        }

                        if ($harga_satuan <= 0) {
                            throw new Exception("Harga barang pada baris ke-{$baris} harus lebih dari 0.");
                        }

                        $cek_stok_stmt->execute([':id' => $barang_id]);
                        $data_barang = $cek_stok_stmt->fetch(PDO::FETCH_ASSOC);

                        if (!$data_barang) {
                            throw new Exception("Data barang pada baris ke-{$baris} tidak ditemukan.");
                        }

                        // Pembelian adalah barang MASUK, sehingga tidak boleh dibatasi
                        // oleh stok yang sedang tersedia (stok akan bertambah saat diterima).
                        $subtotal = $jumlah * $harga_satuan;
                        $total_harga_valid += $subtotal;

                        $validated_items[] = [
                            'id' => $barang_id,
                            'quantity' => $jumlah,
                            'price' => $harga_satuan,
                            'subtotal' => $subtotal
                        ];
                    }

                    if (empty($validated_items) || $total_harga_valid <= 0) {
                        throw new Exception('Total transaksi harus lebih dari Rp 0.');
                    }
                    
                    // Create pembelian record
                    $pembelian->no_faktur = $pembelian->generateNoFaktur();
                    $pembelian->vendor_id = $vendor_id;
                    $pembelian->user_id = $_SESSION['user_id'];
                    $pembelian->total_harga = $total_harga_valid;
                    $pembelian->tanggal_pembelian = $tanggal_pembelian;
                    $pembelian->status = 'pending';
                    
                    $pembelian_id = $pembelian->create();
                    
                    if (!$pembelian_id) {
                        throw new Exception('Gagal membuat transaksi pembelian.');
                    }
                    
                    // Simpan detail pembelian
                    $detail_query = "INSERT INTO detail_pembelian (pembelian_id, barang_id, jumlah, harga_satuan, subtotal) 
                                     VALUES (:pembelian_id, :barang_id, :jumlah, :harga_satuan, :subtotal)";
                    $detail_stmt = $db->prepare($detail_query);

                    foreach ($validated_items as $item) {
                        $detail_stmt->bindParam(':pembelian_id', $pembelian_id);
                        $detail_stmt->bindParam(':barang_id', $item['id']);
                        $detail_stmt->bindParam(':jumlah', $item['quantity']);
                        $detail_stmt->bindParam(':harga_satuan', $item['price']);
                        $detail_stmt->bindParam(':subtotal', $item['subtotal']);
                        
                        if (!$detail_stmt->execute()) {
                            throw new Exception('Gagal menyimpan detail pembelian.');
                        }
                    }
                    
                    $db->commit();
                    $message = 'Pembelian berhasil ditambahkan!';
                    $message_type = 'success';
                    
                } catch (Exception $e) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    $message = 'Error: ' . $e->getMessage();
                    $message_type = 'error';
                }
                break;
                
            case 'complete':
                $pembelian_id = (int)sanitizeInput($_POST['id'] ?? 0);
                
                try {
                    $db->beginTransaction();

                    // Kunci baris dan pastikan hanya status pending yang dapat diproses.
                    // Ini mencegah stok bertambah dua kali akibat tombol "Terima" ditekan ulang.
                    $lock_stmt = $db->prepare("SELECT status FROM pembelian WHERE id = :id FOR UPDATE");
                    $lock_stmt->execute([':id' => $pembelian_id]);
                    $current = $lock_stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$current) {
                        throw new Exception('Data pembelian tidak ditemukan.');
                    }

                    if ($current['status'] !== 'pending') {
                        throw new Exception('Hanya pembelian berstatus Pending yang dapat diterima.');
                    }

                    if (!$pembelian->updateStatus($pembelian_id, 'completed')) {
                        throw new Exception('Gagal memperbarui status pembelian.');
                    }
                    
                    // Update stock sekali saja
                    $detail_stmt = $pembelian->getDetailPembelian($pembelian_id);
                    while ($row = $detail_stmt->fetch(PDO::FETCH_ASSOC)) {
                        if (!$barang->updateStok($row['barang_id'], (int)$row['jumlah'])) {
                            throw new Exception('Gagal menambahkan stok barang.');
                        }
                    }
                    
                    $db->commit();
                    $message = 'Pembelian berhasil diselesaikan dan stok telah ditambahkan!';
                    $message_type = 'success';
                    
                } catch (Exception $e) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    $message = 'Error: ' . $e->getMessage();
                    $message_type = 'error';
                }
                break;

            case 'reject':
                $pembelian_id = (int)sanitizeInput($_POST['id'] ?? 0);
                $alasan_tolak = sanitizeInput($_POST['alasan_tolak'] ?? '');

                if (empty($alasan_tolak)) {
                    $message = 'Error: Alasan penolakan pembelian wajib diisi!';
                    $message_type = 'error';
                    break;
                }

                try {
                    $db->beginTransaction();

                    // Pastikan hanya pembelian pending yang bisa ditolak
                    $cek_stmt = $db->prepare("SELECT status FROM pembelian WHERE id = :id LIMIT 1");
                    $cek_stmt->execute([':id' => $pembelian_id]);
                    $current = $cek_stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$current) {
                        throw new Exception('Data pembelian tidak ditemukan.');
                    }

                    if ($current['status'] !== 'pending') {
                        throw new Exception('Hanya pembelian berstatus Pending yang dapat ditolak.');
                    }

                    // Update status dan alasan penolakan dalam satu query
                    $reject_stmt = $db->prepare(
                        "UPDATE pembelian SET status = 'rejected', alasan_tolak = :alasan WHERE id = :id"
                    );
                    $reject_stmt->execute([
                        ':alasan' => $alasan_tolak,
                        ':id'     => $pembelian_id
                    ]);

                    if ($reject_stmt->rowCount() !== 1) {
                        throw new Exception('Gagal menolak pembelian.');
                    }

                    $db->commit();
                    $message = 'Pembelian telah ditolak (' . htmlspecialchars($alasan_tolak) . ').';
                    $message_type = 'success';

                } catch (Exception $e) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    $message = 'Error: ' . $e->getMessage();
                    $message_type = 'error';
                }
                break;
        }
    }
}

// Get all pembelian
$stmt = $pembelian->readAll();

// Get all vendor for dropdown
$vendor_stmt = $vendor->readAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembelian - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dynamic.php">
</head>
<body>
    <div class="main-container">
        <!-- Sidebar -->
        <?php 
        $role = $_SESSION['user_role'];
        require_once 'sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Navigation -->
            <header class="top-nav">
                <h1>Pembelian Barang</h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['nama_lengkap'], 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name"><?php echo $_SESSION['nama_lengkap']; ?></div>
                        <div class="user-role"><?php echo ucfirst($_SESSION['user_role']); ?></div>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <div class="content">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <!-- Add Pembelian Form -->
                <div class="form-container">
                    <h2>Tambah Pembelian Baru</h2>
                    <form method="POST" id="pembelianForm" novalidate onsubmit="return validatePembelianForm(event)">
                        <input type="hidden" name="action" value="create">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="items" id="itemsInput">
                        <input type="hidden" name="total_harga" id="totalHargaInput">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="vendor_id">Vendor</label>
                                <select id="vendor_id" name="vendor_id" required>
                                    <option value="">Pilih vendor</option>
                                    <?php while ($row = $vendor_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                                        <option value="<?php echo $row['id']; ?>"><?php echo $row['nama_vendor']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="tanggal_pembelian">Tanggal Pembelian</label>
                                <input type="date" id="tanggal_pembelian" name="tanggal_pembelian" 
                                       value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>

                        <!-- Items Section -->
                        <div class="form-group">
                            <label>Items Pembelian</label>
                            <div id="itemsContainer">
                                <div class="item-row" style="display: grid; grid-template-columns: 2fr 1fr 1fr 1fr auto; gap: 10px; margin-bottom: 10px; padding: 10px; border: 1px solid #ddd; border-radius: 5px; align-items: center;">
                                    <select class="barang-select" required onchange="loadbarangInfo(this)">
                                        <option value="" data-stok="0" data-harga="0">Pilih barang</option>
                                        <?php 
                                        $barang_stmt = $barang->readAll();
                                        while ($row = $barang_stmt->fetch(PDO::FETCH_ASSOC)): 
                                        ?>
                                            <option value="<?php echo $row['id']; ?>" 
                                                    data-harga="<?php echo $row['harga_beli']; ?>"
                                                    data-stok="<?php echo (int)$row['stok']; ?>"
                                                    data-nama="<?php echo htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <?php echo $row['nama_barang']; ?> (Stok: <?php echo (int)$row['stok']; ?>)
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                    <input type="text" inputmode="numeric" class="quantity-input" placeholder="Jumlah" required
                                           onkeydown="return !['e', 'E', '+', '-', '.', ','].includes(event.key)"
                                           oninput="this.value = this.value.replace(/[^0-9]/g, ''); validateQuantity(this);">
                                    <input type="text" inputmode="numeric" class="price-input" placeholder="Harga" required
                                           onkeydown="return !['e', 'E', '+', '-', '.', ','].includes(event.key)"
                                           oninput="this.value = this.value.replace(/[^0-9]/g, ''); calculateSubtotal(this);">
                                    <input type="text" class="subtotal-input" placeholder="Subtotal" readonly>
                                    <button type="button" onclick="removeItem(this)" class="btn btn-danger btn-sm" style="padding: 6px 12px;">Hapus</button>
                                </div>
                            </div>
                            <button type="button" onclick="addItem()" class="btn btn-success">Tambah Item</button>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Total Harga:</label>
                                <input type="text" id="totalDisplay" value="Rp 0" readonly style="font-weight: bold; font-size: 16px;">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary">Simpan Pembelian</button>
                    </form>
                </div>

                <!-- Data Pembelian Table -->
                <div class="table-container">
                    <div class="table-header">
                        <h3 class="table-title">Daftar Pembelian</h3>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No. Faktur</th>
                                <th>Vendor</th>
                                <th>Total Harga</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th style="width: 230px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                            <tr>
                                <td><?php echo $row['no_faktur']; ?></td>
                                <td><?php echo $row['nama_vendor']; ?></td>
                                <td><?php echo formatCurrency($row['total_harga']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($row['tanggal_pembelian'])); ?></td>
                                <td>
                                    <?php
                                    if ($row['status'] === 'completed') {
                                        echo '<span class="badge badge-success">Completed</span>';
                                    } elseif ($row['status'] === 'rejected') {
                                        echo '<span class="badge badge-danger">Ditolak</span>';
                                    } else {
                                        echo '<span class="badge badge-warning">' . ucfirst($row['status']) . '</span>';
                                    }
                                    ?>
                                </td>
                                <td style="white-space: nowrap;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <?php if ($row['status'] === 'pending'): ?>
                                            <form method="POST" style="margin: 0;">
                                                <input type="hidden" name="action" value="complete">
                                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                                <?php echo csrfField(); ?>
                                                <button type="submit" class="btn btn-success btn-sm" 
                                                        style="padding: 6px 12px; font-weight: 600;"
                                                        onclick="return confirm('Konfirmasi penerimaan barang?')">
                                                    Terima
                                                </button>
                                            </form>
                                            <button type="button" 
                                                    onclick="openRejectModal(<?php echo (int)$row['id']; ?>, '<?php echo htmlspecialchars($row['no_faktur'], ENT_QUOTES, 'UTF-8'); ?>')" 
                                                    class="btn btn-danger btn-sm"
                                                    style="padding: 6px 12px; font-weight: 600;">
                                                Tolak
                                            </button>
                                        <?php endif; ?>
                                        <button type="button" 
                                                onclick="viewDetail(<?php echo htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8'); ?>)" 
                                                class="btn btn-info btn-sm"
                                                style="padding: 6px 12px; font-weight: 600;">
                                            Detail
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Tolak Pembelian -->
    <div id="rejectModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
        <div style="background: #ffffff; width: 100%; max-width: 450px; border-radius: 12px; overflow: hidden; box-shadow: 0 20px 40px rgba(0,0,0,0.2);">
            <div style="background: #dc2626; color: white; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin: 0; font-size: 1.15rem;">Tolak Pembelian (<span id="rej_faktur_title"></span>)</h3>
                <button type="button" onclick="closeRejectModal()" style="background: none; border: none; color: white; font-size: 1.5rem; cursor: pointer; line-height: 1;">&times;</button>
            </div>

            <form method="POST" style="padding: 20px;">
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="id" id="rej_pembelian_id">
                <?php echo csrfField(); ?>

                <div class="form-group" style="margin-bottom: 12px;">
                    <label for="preset_alasan" style="display: block; margin-bottom: 6px; font-weight: 600;">Pilih Kendala / Alasan Cepat:</label>
                    <select id="preset_alasan" onchange="pilihAlasanCepat(this.value)" style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px;">
                        <option value="">-- Pilih kendala (atau ketik manual di bawah) --</option>
                        <option value="Stok barang dari vendor kosong / habis">Stok barang dari vendor kosong / habis</option>
                        <option value="PT / Vendor sedang bermasalah atau tutup operasional">PT / Vendor sedang bermasalah atau tutup operasional</option>
                        <option value="Harga tidak sesuai kesepakatan">Harga tidak sesuai kesepakatan</option>
                        <option value="Barang yang dikirim rusak / tidak sesuai pesanan">Barang yang dikirim rusak / tidak sesuai pesanan</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 16px;">
                    <label for="alasan_tolak" style="display: block; margin-bottom: 6px; font-weight: 600;">Keterangan / Alasan Penolakan <span style="color: #dc2626;">*</span></label>
                    <textarea id="alasan_tolak" name="alasan_tolak" rows="3" required 
                              placeholder="Tuliskan detail alasan penolakan transaksi pembelian ini..."
                              style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px;"></textarea>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" onclick="closeRejectModal()" class="btn btn-secondary" style="padding: 8px 16px;">Batal</button>
                    <button type="submit" class="btn btn-danger" style="padding: 8px 18px; font-weight: 600;">Konfirmasi Tolak</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Detail Pembelian -->
    <div id="detailModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
        <div style="background: #ffffff; width: 100%; max-width: 480px; border-radius: 12px; overflow: hidden; box-shadow: 0 20px 40px rgba(0,0,0,0.2);">
            
            <!-- Header Modal -->
            <div style="background: linear-gradient(135deg, #0f766e 0%, #059669 100%); color: white; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin: 0; font-size: 1.15rem;">Detail Transaksi Pembelian</h3>
                <button type="button" onclick="closeDetailModal()" style="background: none; border: none; color: white; font-size: 1.5rem; cursor: pointer; line-height: 1;">&times;</button>
            </div>

            <!-- Isi Data -->
            <div style="padding: 20px;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.95rem;">
                    <tr style="border-bottom: 1px solid #e2e8f0;">
                        <td style="padding: 10px 0; color: #64748b; width: 42%;">ID Pembelian</td>
                        <td style="padding: 10px 0; font-weight: 600; color: #0f172a;" id="det_id">-</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #e2e8f0;">
                        <td style="padding: 10px 0; color: #64748b;">No. Faktur</td>
                        <td style="padding: 10px 0; font-weight: 600; color: #0f766e;" id="det_no_faktur">-</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #e2e8f0;">
                        <td style="padding: 10px 0; color: #64748b;">Vendor ID</td>
                        <td style="padding: 10px 0; font-weight: 600; color: #0f172a;" id="det_vendor_id">-</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #e2e8f0;">
                        <td style="padding: 10px 0; color: #64748b;">User ID (Petugas)</td>
                        <td style="padding: 10px 0; font-weight: 600; color: #0f172a;" id="det_user_id">-</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #e2e8f0;">
                        <td style="padding: 10px 0; color: #64748b;">Tanggal Pembelian</td>
                        <td style="padding: 10px 0; font-weight: 600; color: #0f172a;" id="det_tanggal">-</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #e2e8f0;">
                        <td style="padding: 10px 0; color: #64748b;">Status</td>
                        <td style="padding: 10px 0;" id="det_status">-</td>
                    </tr>
                    <tr id="det_alasan_row" style="display: none; border-bottom: 1px solid #e2e8f0; background: #fef2f2;">
                        <td style="padding: 10px 6px; color: #b91c1c; font-weight: 600;">Alasan Ditolak</td>
                        <td style="padding: 10px 6px; color: #991b1b;" id="det_alasan_tolak">-</td>
                    </tr>
                    <tr>
                        <td style="padding: 14px 0 4px; color: #64748b; font-weight: 600;">Total Harga</td>
                        <td style="padding: 14px 0 4px; font-weight: 700; font-size: 1.15rem; color: #059669;" id="det_total_harga">-</td>
                    </tr>
                </table>
            </div>

            <!-- Footer Modal -->
            <div style="background: #f8fafc; padding: 12px 20px; text-align: right; border-top: 1px solid #e2e8f0;">
                <button type="button" onclick="closeDetailModal()" style="background: #0f766e; color: white; border: none; padding: 8px 20px; border-radius: 6px; font-weight: 600; cursor: pointer;">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <script>
        let itemCount = 1;

        function addItem() {
            const container = document.getElementById('itemsContainer');
            const newItem = document.createElement('div');
            newItem.className = 'item-row';
            newItem.style.cssText = 'display: grid; grid-template-columns: 2fr 1fr 1fr 1fr auto; gap: 10px; margin-bottom: 10px; padding: 10px; border: 1px solid #ddd; border-radius: 5px; align-items: center;';
            
            newItem.innerHTML = `
                <select class="barang-select" required onchange="loadbarangInfo(this)">
                    ${document.querySelector('.barang-select').innerHTML}
                </select>
                <input type="text" inputmode="numeric" class="quantity-input" placeholder="Jumlah" required
                       onkeydown="return !['e', 'E', '+', '-', '.', ','].includes(event.key)"
                       oninput="this.value = this.value.replace(/[^0-9]/g, ''); validateQuantity(this);">
                <input type="text" inputmode="numeric" class="price-input" placeholder="Harga" required
                       onkeydown="return !['e', 'E', '+', '-', '.', ','].includes(event.key)"
                       oninput="this.value = this.value.replace(/[^0-9]/g, ''); calculateSubtotal(this);">
                <input type="text" class="subtotal-input" placeholder="Subtotal" readonly>
                <button type="button" onclick="removeItem(this)" class="btn btn-danger btn-sm" style="padding: 6px 12px;">Hapus</button>
            `;
            
            container.appendChild(newItem);
            itemCount++;
        }

        function removeItem(button) {
            if (document.querySelectorAll('.item-row').length > 1) {
                button.parentElement.remove();
                calculateTotal();
            } else {
                alert('Minimal harus ada 1 item');
            }
        }

        function loadbarangInfo(select) {
            const option = select.options[select.selectedIndex];
            const row = select.parentElement;
            const priceInput = row.querySelector('.price-input');
            const qtyInput = row.querySelector('.quantity-input');

            if (option.value) {
                const stok = parseInt(option.dataset.stok) || 0;
                const nama = option.dataset.nama || 'Barang';

                if (stok <= 0) {
                    alert(`Stok "${nama}" saat ini kosong (0)! Tidak dapat melakukan transaksi.`);
                    select.value = '';
                    priceInput.value = '';
                    qtyInput.value = '';
                    calculateSubtotal(select);
                    return;
                }

                priceInput.value = Math.round(parseFloat(option.dataset.harga) || 0);
                qtyInput.placeholder = `Maks: ${stok}`;
                validateQuantity(qtyInput);
            } else {
                priceInput.value = '';
                qtyInput.value = '';
                qtyInput.placeholder = 'Jumlah';
                calculateSubtotal(select);
            }
        }

        function validateQuantity(qtyInput) {
            const row = qtyInput.parentElement;
            const select = row.querySelector('.barang-select');
            const option = select.options[select.selectedIndex];

            if (option && option.value) {
                const stok = parseInt(option.dataset.stok) || 0;
                const nama = option.dataset.nama || 'Barang';
                const qty = parseInt(qtyInput.value) || 0;

                if (qty > stok) {
                    alert(`Jumlah pembelian "${nama}" (${qty}) melebihi stok tersedia (${stok})!`);
                    qtyInput.value = stok;
                }
            }

            calculateSubtotal(qtyInput);
        }

        function calculateSubtotal(element) {
            const row = element.parentElement;
            const quantity = parseFloat(row.querySelector('.quantity-input').value) || 0;
            const price = parseFloat(row.querySelector('.price-input').value) || 0;
            const subtotal = quantity * price;
            
            row.querySelector('.subtotal-input').value = subtotal;
            calculateTotal();
        }

        function calculateTotal() {
            let total = 0;
            const items = [];
            
            document.querySelectorAll('.item-row').forEach(row => {
                const select = row.querySelector('.barang-select');
                const quantity = parseFloat(row.querySelector('.quantity-input').value) || 0;
                const price = parseFloat(row.querySelector('.price-input').value) || 0;
                const subtotal = quantity * price;
                
                if (select.value && quantity > 0 && price > 0) {
                    total += subtotal;
                    items.push({
                        id: select.value,
                        quantity: quantity,
                        price: price,
                        subtotal: subtotal
                    });
                }
            });
            
            document.getElementById('totalDisplay').value = 'Rp ' + total.toLocaleString('id-ID');
            document.getElementById('totalHargaInput').value = total;
            document.getElementById('itemsInput').value = JSON.stringify(items);
        }

        function validatePembelianForm(event) {
            const vendorSelect = document.getElementById('vendor_id');
            const tanggalInput = document.getElementById('tanggal_pembelian');

            if (!vendorSelect.value) {
                alert('Silakan pilih Vendor terlebih dahulu!');
                vendorSelect.focus();
                event.preventDefault();
                return false;
            }

            if (!tanggalInput.value) {
                alert('Silakan isi Tanggal Pembelian!');
                tanggalInput.focus();
                event.preventDefault();
                return false;
            }

            const rows = document.querySelectorAll('.item-row');
            if (rows.length === 0) {
                alert('Minimal harus ada 1 item pembelian!');
                event.preventDefault();
                return false;
            }

            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                const nomorBaris = i + 1;
                const select = row.querySelector('.barang-select');
                const qtyInput = row.querySelector('.quantity-input');
                const priceInput = row.querySelector('.price-input');

                const qty = parseInt(qtyInput.value, 10) || 0;
                const price = parseInt(priceInput.value, 10) || 0;

                if (!select.value) {
                    alert(`Baris ke-${nomorBaris}: Silakan pilih barang terlebih dahulu!`);
                    select.focus();
                    event.preventDefault();
                    return false;
                }

                if (qty <= 0) {
                    alert(`Baris ke-${nomorBaris}: Jumlah barang wajib diisi dan harus lebih dari 0!`);
                    qtyInput.focus();
                    event.preventDefault();
                    return false;
                }

                if (price <= 0) {
                    alert(`Baris ke-${nomorBaris}: Harga barang wajib diisi dan harus lebih dari 0!`);
                    priceInput.focus();
                    event.preventDefault();
                    return false;
                }

                // Tidak ada validasi qty terhadap stok saat ini: pembelian
                // menambah stok, bukan mengurangi stok.
            }

            calculateTotal();
            const totalHarga = parseFloat(document.getElementById('totalHargaInput').value) || 0;
            if (totalHarga <= 0) {
                alert('Total harga pembelian tidak boleh Rp 0!');
                event.preventDefault();
                return false;
            }

            return true;
        }

        // Kontrol Modal Tolak Pembelian
        function openRejectModal(id, noFaktur) {
            document.getElementById('rej_pembelian_id').value = id;
            document.getElementById('rej_faktur_title').textContent = noFaktur;
            document.getElementById('preset_alasan').value = '';
            document.getElementById('alasan_tolak').value = '';
            document.getElementById('rejectModal').style.display = 'flex';
        }

        function closeRejectModal() {
            document.getElementById('rejectModal').style.display = 'none';
        }

        function pilihAlasanCepat(val) {
            if (val) {
                document.getElementById('alasan_tolak').value = val;
            }
        }

        // Kontrol Modal Detail Pembelian
        function viewDetail(data) {
            document.getElementById('det_id').textContent = '#' + (data.id ?? '-');
            document.getElementById('det_no_faktur').textContent = data.no_faktur ?? '-';
            
            const vendorInfo = data.nama_vendor 
                ? `${data.vendor_id ?? '-'} (${data.nama_vendor})` 
                : (data.vendor_id ?? '-');
            document.getElementById('det_vendor_id').textContent = vendorInfo;
            
            document.getElementById('det_user_id').textContent = data.user_id ?? '-';
            document.getElementById('det_tanggal').textContent = data.tanggal_pembelian ?? '-';

            const total = Number(data.total_harga || 0);
            document.getElementById('det_total_harga').textContent = 'Rp ' + total.toLocaleString('id-ID');

            const statusRaw = (data.status || '-').toLowerCase();
            let badgeBg = '#fef3c7';
            let badgeColor = '#92400e';
            let statusLabel = statusRaw.toUpperCase();

            if (statusRaw === 'completed') {
                badgeBg = '#dcfce7';
                badgeColor = '#166534';
            } else if (statusRaw === 'rejected') {
                badgeBg = '#fee2e2';
                badgeColor = '#991b1b';
                statusLabel = 'DITOLAK (REJECTED)';
            }

            document.getElementById('det_status').innerHTML = 
                `<span style="background: ${badgeBg}; color: ${badgeColor}; padding: 4px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: 700;">${statusLabel}</span>`;

            // Tampilkan baris alasan penolakan jika status ditolak
            const alasanRow = document.getElementById('det_alasan_row');
            if (statusRaw === 'rejected') {
                alasanRow.style.display = 'table-row';
                document.getElementById('det_alasan_tolak').textContent = data.alasan_tolak || 'Ditolak karena kendala stok / vendor.';
            } else {
                alasanRow.style.display = 'none';
            }

            document.getElementById('detailModal').style.display = 'flex';
        }

        function closeDetailModal() {
            document.getElementById('detailModal').style.display = 'none';
        }

        window.addEventListener('click', function(e) {
            const detailModal = document.getElementById('detailModal');
            const rejectModal = document.getElementById('rejectModal');
            if (e.target === detailModal) closeDetailModal();
            if (e.target === rejectModal) closeRejectModal();
        });

        document.addEventListener('DOMContentLoaded', function() {
            calculateTotal();
        });
    </script>
</body>
</html>