<?php
/**
 * Regression test hasil code review POS Minimart.
 *
 * Cara menjalankan:
 *   1. Pastikan MySQL/XAMPP berjalan dan database pos_minimart sudah diimpor.
 *   2. Jalankan aplikasi: php -S 127.0.0.1:8080 -t .
 *   3. Jalankan: php tests/code_review_test.php
 *
 * Script ini membuat data uji sementara dan menghapusnya kembali di akhir.
 */

require_once __DIR__ . '/../config/database.php';

$baseUrl = getenv('APP_URL') ?: 'http://127.0.0.1:8080';
$cookieFile = tempnam(sys_get_temp_dir(), 'pos_qa_cookie_');
$suffix = date('His') . '_' . random_int(1000, 9999);

$passed = 0;
$failed = 0;
$cleanup = [
    'penjualan' => [],
    'pembelian' => [],
    'barang' => [],
    'customer' => [],
];

function request($method, $path, $data = null, $follow = false)
{
    global $baseUrl, $cookieFile;

    $ch = curl_init($baseUrl . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_FOLLOWLOCATION => $follow,
        CURLOPT_TIMEOUT => 20,
    ]);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($data) ? http_build_query($data) : $data);
    }

    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($body === false) {
        throw new RuntimeException('HTTP request gagal: ' . $error);
    }

    return ['code' => $code, 'body' => $body];
}

function assertTest($label, $condition, $detail = '')
{
    global $passed, $failed;

    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}" . ($detail ? " -> {$detail}" : '') . "\n";
    }
}

function extractToken($html)
{
    if (preg_match('/name="csrf_token" value="([a-f0-9]+)"/', $html, $m)) {
        return $m[1];
    }
    if (preg_match("/const csrfToken = '([a-f0-9]+)'/", $html, $m)) {
        return $m[1];
    }
    return '';
}

function fee($key)
{
    global $db;
    $stmt = $db->prepare("SELECT nilai FROM pengaturan WHERE kunci = :kunci LIMIT 1");
    $stmt->execute([':kunci' => $key]);
    return $stmt->fetchColumn();
}

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    fwrite(STDERR, "Tidak dapat terhubung ke database.\n");
    exit(1);
}

// ---------- SETUP DATA UJI ----------
$kode = 'QA' . $suffix;
$stmt = $db->prepare(
    "INSERT INTO barang (kode_barang, nama_barang, kategori_id, satuan, harga_beli, harga_jual, diskon, stok, stok_minimum)
     VALUES (:kode, :nama, 1, 'pcs', 5000, 10000, 0, 5, 1)"
);
$stmt->execute([':kode' => $kode, ':nama' => 'Barang Uji ' . $suffix]);
$barangId = (int)$db->lastInsertId();
$cleanup['barang'][] = $barangId;

$stmt = $db->prepare(
    "INSERT INTO customer (nama_customer, alamat, telepon, email)
     VALUES (:nama, 'Alamat Uji', '08123456789', :email)"
);
$stmt->execute([':nama' => 'Customer Uji ' . $suffix, ':email' => 'qa' . $suffix . '@test.local']);
$customerId = (int)$db->lastInsertId();
$cleanup['customer'][] = $customerId;

$token = '';
$penjualanJml = function () use ($db, $barangId) {
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM detail_penjualan WHERE barang_id = :id"
    );
    $stmt->execute([':id' => $barangId]);
    return (int)$stmt->fetchColumn();
};
$stok = function () use ($db, $barangId) {
    $stmt = $db->prepare("SELECT stok FROM barang WHERE id = :id");
    $stmt->execute([':id' => $barangId]);
    return (int)$stmt->fetchColumn();
};

$item = [[
    'id' => $barangId,
    'kode_barang' => $kode,
    'nama_barang' => 'Barang Uji',
    'price' => 10000,
    'diskon' => 0,
    'quantity' => 2,
    'max_stock' => 5,
    'subtotal' => 20000,
]];

// ---------- LOGIN ----------
$res = request('POST', '/login.php', ['username' => 'admin', 'password' => 'password'], true);
assertTest('Login admin berhasil', strpos($res['body'], 'Dashboard') !== false);

$res = request('GET', '/penjualan.php');
$token = extractToken($res['body']);
assertTest('CSRF token tersedia pada halaman penjualan', strlen($token) === 64);

// ---------- TEST 1: CSRF ----------
$before = $penjualanJml();
$res = request('POST', '/penjualan.php', [
    'action' => 'process_transaction',
    'items' => json_encode($item),
    'customer_id' => $customerId,
    'total_bayar' => 25000,
]);
assertTest(
    'Transaksi tanpa CSRF token ditolak',
    strpos($res['body'], 'Sesi transaksi tidak valid') !== false && $penjualanJml() === $before
);

// ---------- TEST 2: MANIPULASI TOTAL ----------
$before = $penjualanJml();
$res = request('POST', '/penjualan.php', [
    'action' => 'process_transaction',
    'csrf_token' => $token,
    'items' => json_encode($item),
    'customer_id' => $customerId,
    'diskon' => 0,
    'ppn' => 0,
    'total_harga' => 1,
    'total_bayar' => 1,
    'kembalian' => 0,
]);
assertTest(
    'Pembayaran lebih kecil dari hasil hitung server ditolak',
    strpos($res['body'], 'Jumlah pembayaran kurang') !== false && $penjualanJml() === $before
);

// ---------- TEST 3: HITUNG ULANG DI SERVER ----------
$ppnPersen = (float)(fee('ppn_persen') ?? 0);
$expectedPpn = round(20000 * ($ppnPersen / 100));
$expectedTotal = 20000 + $expectedPpn;
$before = $penjualanJml();
$note = 'QA ' . $suffix;
$res = request('POST', '/penjualan.php', [
    'action' => 'process_transaction',
    'csrf_token' => $token,
    'items' => json_encode($item),
    'customer_id' => $customerId,
    'metode_id' => 'BCA',
    'diskon' => 0,
    'ppn' => 0,          // sengaja dipalsukan
    'total_harga' => 1,  // sengaja dipalsukan
    'total_bayar' => 25000,
    'kembalian' => 999999,
    'note' => $note,
]);

$stmt = $db->prepare("SELECT * FROM penjualan WHERE note = :note ORDER BY id DESC LIMIT 1");
$stmt->execute([':note' => $note]);
$sale = $stmt->fetch(PDO::FETCH_ASSOC);
if ($sale) {
    $cleanup['penjualan'][] = (int)$sale['id'];
}

assertTest(
    'Server mengabaikan total_harga/ppn palsu dan menghitung ulang',
    $sale
        && (float)$sale['total_harga'] === (float)$expectedTotal
        && (float)$sale['ppn'] === (float)$expectedPpn
        && (float)$sale['kembalian'] === (float)(25000 - $expectedTotal),
    $sale ? "total={$sale['total_harga']} ppn={$sale['ppn']}" : 'transaksi tidak tersimpan'
);
assertTest('Metode pembayaran tersimpan', $sale && $sale['metode_pembayaran'] === 'BCA');
assertTest('Stok berkurang tepat 2', $stok() === 3);

// ---------- TEST 4: OVERSALE ----------
$before = $penjualanJml();
$oversell = $item;
$oversell[0]['quantity'] = 100;
$res = request('POST', '/penjualan.php', [
    'action' => 'process_transaction',
    'csrf_token' => $token,
    'items' => json_encode($oversell),
    'customer_id' => $customerId,
    'total_bayar' => 2000000,
]);
assertTest(
    'Pembelian melebihi stok ditolak oleh server',
    strpos($res['body'], 'tidak mencukupi') !== false
        && $penjualanJml() === $before
        && $stok() === 3
);

// ---------- TEST 5: PEMBELIAN & IDEMPOTENSI ----------
$purchaseItem = [[
    'id' => $barangId,
    'quantity' => 10,
    'price' => 5000,
    'subtotal' => 50000,
]];
$res = request('POST', '/pembelian.php', [
    'action' => 'create',
    'csrf_token' => $token,
    'vendor_id' => 1,
    'tanggal_pembelian' => date('Y-m-d'),
    'items' => json_encode($purchaseItem),
]);
$stmt = $db->prepare("SELECT id FROM pembelian ORDER BY id DESC LIMIT 1");
$stmt->execute();
$purchaseId = (int)$stmt->fetchColumn();
$cleanup['pembelian'][] = $purchaseId;

assertTest(
    'Pembelian dengan jumlah melebihi stok saat ini tetap boleh dibuat (barang masuk)',
    $purchaseId > 0 && strpos($res['body'], 'Pembelian berhasil ditambahkan') !== false
);

$res = request('POST', '/pembelian.php', [
    'action' => 'complete',
    'csrf_token' => $token,
    'id' => $purchaseId,
]);
assertTest('Penerimaan pembelian menambah stok sekali (3 + 10)', $stok() === 13);

$res = request('POST', '/pembelian.php', [
    'action' => 'complete',
    'csrf_token' => $token,
    'id' => $purchaseId,
]);
assertTest(
    'Klik "Terima" kedua kali ditolak dan stok tidak bertambah lagi',
    strpos($res['body'], 'Hanya pembelian berstatus Pending') !== false && $stok() === 13
);

// ---------- TEST 6: TOLAK PEMBELIAN ----------
$res = request('POST', '/pembelian.php', [
    'action' => 'create',
    'csrf_token' => $token,
    'vendor_id' => 1,
    'tanggal_pembelian' => date('Y-m-d'),
    'items' => json_encode([[
        'id' => $barangId,
        'quantity' => 1,
        'price' => 5000,
        'subtotal' => 5000,
    ]]),
]);
$stmt = $db->prepare("SELECT id FROM pembelian ORDER BY id DESC LIMIT 1");
$stmt->execute();
$rejectId = (int)$stmt->fetchColumn();
$cleanup['pembelian'][] = $rejectId;

$res = request('POST', '/pembelian.php', [
    'action' => 'reject',
    'csrf_token' => $token,
    'id' => $rejectId,
    'alasan_tolak' => 'Harga tidak sesuai',
]);
$stmt = $db->prepare("SELECT status, alasan_tolak FROM pembelian WHERE id = :id");
$stmt->execute([':id' => $rejectId]);
$rejected = $stmt->fetch(PDO::FETCH_ASSOC);

assertTest(
    'Pembelian dapat ditolak dengan status dan alasan tersimpan',
    $rejected
        && $rejected['status'] === 'rejected'
        && $rejected['alasan_tolak'] === 'Harga tidak sesuai'
);

// ---------- TEST 7: PENYESUAIAN STOK ----------
$res = request('POST', '/stok.php', [
    'action' => 'adjust_stock',
    'barang_id' => $barangId,
    'adjustment' => -100,
    'reason' => 'Uji stok negatif',
]);
assertTest(
    'Penyesuaian stok yang membuat stok negatif ditolak',
    strpos($res['body'], 'Gagal menyesuaikan stok') !== false && $stok() === 13
);

$res = request('POST', '/stok.php', [
    'action' => 'adjust_stock',
    'barang_id' => $barangId,
    'adjustment' => -2,
    'reason' => 'Barang rusak',
]);
$stmt = $db->prepare(
    "SELECT COUNT(*) FROM penyesuaian_stok
     WHERE barang_id = :id AND perubahan = -2 AND alasan = 'Barang rusak'"
);
$stmt->execute([':id' => $barangId]);
assertTest(
    'Penyesuaian stok valid tersimpan di audit dan deskripsi barang tidak tertimpa',
    $stok() === 11 && (int)$stmt->fetchColumn() === 1
);

// ---------- CLEANUP ----------
foreach ($cleanup['penjualan'] as $id) {
    $db->prepare("DELETE FROM detail_penjualan WHERE penjualan_id = :id")->execute([':id' => $id]);
    $db->prepare("DELETE FROM penjualan WHERE id = :id")->execute([':id' => $id]);
}
foreach ($cleanup['pembelian'] as $id) {
    $db->prepare("DELETE FROM detail_pembelian WHERE pembelian_id = :id")->execute([':id' => $id]);
    $db->prepare("DELETE FROM pembelian WHERE id = :id")->execute([':id' => $id]);
}
$db->prepare("DELETE FROM penyesuaian_stok WHERE barang_id = :id")->execute([':id' => $barangId]);
foreach ($cleanup['barang'] as $id) {
    $db->prepare("DELETE FROM barang WHERE id = :id")->execute([':id' => $id]);
}
foreach ($cleanup['customer'] as $id) {
    $db->prepare("DELETE FROM customer WHERE id = :id")->execute([':id' => $id]);
}

@unlink($cookieFile);

echo "\n=====================================\n";
echo "PASS: {$passed} | FAIL: {$failed}\n";
echo "=====================================\n";

exit($failed === 0 ? 0 : 1);
