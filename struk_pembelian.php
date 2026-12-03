<?php
require_once 'config/config.php';
requireRole(['admin', 'gudang']);

require_once 'models/Pembelian.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    die('ID pembelian tidak valid.');
}

$database = new Database();
$db = $database->getConnection();
$pembelian = new Pembelian($db);

$stmtHeader = $db->prepare("SELECT p.*, v.nama_vendor, u.nama_lengkap AS petugas
                           FROM pembelian p
                           LEFT JOIN vendor v ON p.vendor_id = v.id
                           LEFT JOIN users u ON p.user_id = u.id
                           WHERE p.id = :id
                           LIMIT 1");
$stmtHeader->bindParam(':id', $id, PDO::PARAM_INT);
$stmtHeader->execute();
$header = $stmtHeader->fetch(PDO::FETCH_ASSOC);

if (!$header) {
    die('Data pembelian tidak ditemukan.');
}

$stmtDetail = $pembelian->getDetailPembelian($id);
$details = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembelian - <?php echo htmlspecialchars($header['no_faktur']); ?></title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f3f4f6;
            margin: 0;
            padding: 24px;
            color: #111827;
        }

        .receipt-card {
            max-width: 520px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            padding: 24px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
        }

        .receipt-header {
            text-align: center;
            border-bottom: 1px dashed #9ca3af;
            padding-bottom: 14px;
            margin-bottom: 16px;
        }

        .receipt-header h2 {
            margin: 0 0 4px;
            color: #14532d;
        }

        .receipt-header p {
            margin: 0;
            font-size: 0.9rem;
            color: #4b5563;
        }

        .meta-row {
            display: flex;
            justify-content: space-between;
            font-size: 0.9rem;
            margin-bottom: 6px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 14px 0;
            font-size: 0.88rem;
        }

        th, td {
            padding: 8px 6px;
            border-bottom: 1px solid #e5e7eb;
            text-align: left;
        }

        th.num, td.num {
            text-align: right;
        }

        .total-box {
            display: flex;
            justify-content: space-between;
            font-size: 1.05rem;
            font-weight: 700;
            padding-top: 10px;
            border-top: 2px solid #111827;
        }

        .actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .btn {
            flex: 1;
            padding: 10px 14px;
            border-radius: 6px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            font-size: 0.92rem;
        }

        .btn-print {
            background: #16a34a;
            color: #ffffff;
        }

        .btn-back {
            background: #e5e7eb;
            color: #1f2937;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }

            .receipt-card {
                box-shadow: none;
                border: none;
                max-width: 100%;
            }

            .actions {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="receipt-card">
        <div class="receipt-header">
            <h2><?php echo htmlspecialchars(APP_NAME); ?></h2>
            <p>Struk / Bukti Pembelian Barang</p>
        </div>

        <div class="meta-row">
            <span>No. Faktur</span>
            <strong><?php echo htmlspecialchars($header['no_faktur']); ?></strong>
        </div>
        <div class="meta-row">
            <span>Tanggal</span>
            <span><?php echo date('d/m/Y', strtotime($header['tanggal_pembelian'])); ?></span>
        </div>
        <div class="meta-row">
            <span>Vendor</span>
            <span><?php echo htmlspecialchars($header['nama_vendor'] ?? '-'); ?></span>
        </div>
        <div class="meta-row">
            <span>Petugas</span>
            <span><?php echo htmlspecialchars($header['petugas'] ?? '-'); ?></span>
        </div>
        <div class="meta-row">
            <span>Status</span>
            <span><?php echo ucfirst(htmlspecialchars($header['status'])); ?></span>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Barang</th>
                    <th class="num">Qty</th>
                    <th class="num">Harga</th>
                    <th class="num">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($details)): ?>
                    <tr>
                        <td colspan="4" style="text-align: center; color: #6b7280;">Tidak ada rincian item</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($details as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['nama_barang'] ?? ('Barang #' . $item['barang_id'])); ?></td>
                            <td class="num"><?php echo htmlspecialchars($item['jumlah']); ?></td>
                            <td class="num"><?php echo formatCurrency($item['harga_satuan']); ?></td>
                            <td class="num"><?php echo formatCurrency($item['subtotal']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="total-box">
            <span>Total Pembelian</span>
            <span><?php echo formatCurrency($header['total_harga']); ?></span>
        </div>

        <div class="actions">
            <button type="button" class="btn btn-print" onclick="window.print()">Cetak Struk</button>
            <a href="pembelian.php" class="btn btn-back">Kembali</a>
        </div>
    </div>
</body>
</html>