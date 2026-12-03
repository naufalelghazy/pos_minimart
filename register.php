<?php
require_once 'config/config.php';
require_once 'models/Mahasiswa.php';

// Redirect ke dashboard jika sudah login
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

// Inisialisasi variabel agar tidak muncul warning "Undefined variable"
$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = sanitizeInput($_POST['nama'] ?? '');
    $nim = sanitizeInput($_POST['nim'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!empty($nama) && !empty($nim) && !empty($email) && !empty($username) && !empty($password)) {
        $database = new Database();
        $db = $database->getConnection();

        $mahasiswa = new Mahasiswa($db);
        $mahasiswa->nama = $nama;
        $mahasiswa->nim = $nim;
        $mahasiswa->email = $email;
        $mahasiswa->username = $username;
        $mahasiswa->password = $password;

        if ($mahasiswa->isExist()) {
            $error_message = 'NIM, Email, atau Username sudah terdaftar!';
        } else {
            if ($mahasiswa->register()) {
                $success_message = 'Registrasi berhasil! Silakan <a href="login.php">Login di sini</a>.';
            } else {
                $error_message = 'Gagal melakukan registrasi!';
            }
        }
    } else {
        $error_message = 'Semua field wajib diisi!';
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Mahasiswa - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <h1>Registrasi Mahasiswa</h1>
                <p>Isi data diri Anda untuk membuat akun baru</p>
            </div>

            <?php if (!empty($error_message)): ?>
                <div class="alert alert-error"><?php echo $error_message; ?></div>
            <?php endif; ?>

            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success"><?php echo $success_message; ?></div>
            <?php endif; ?>

            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" required
                        value="<?php echo isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="nim">NIM</label>
                    <input type="text" id="nim" name="nim" required
                        value="<?php echo isset($_POST['nim']) ? htmlspecialchars($_POST['nim']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required
                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required
                        value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-full">Daftar Sekarang</button>
            </form>

            <div class="login-footer">
                <p>Sudah punya akun? <a href="login.php">Login di sini</a></p>
            </div>
        </div>
    </div>
</body>

</html>