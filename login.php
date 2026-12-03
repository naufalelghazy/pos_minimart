<?php
require_once 'config/config.php';

// Jika sudah login, redirect ke dashboard
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error_message = '';

if ($_POST) {
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];

    if (!empty($username) && !empty($password)) {
        $database = new Database();
        $db = $database->getConnection();

        $user = new User($db);

        if ($user->login($username, $password)) {
            // Cegah session fixation: buat ID session baru setelah login berhasil
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user->id;
            $_SESSION['username'] = $user->username;
            $_SESSION['nama_lengkap'] = $user->nama_lengkap;
            $_SESSION['user_role'] = $user->role;
            $_SESSION['email'] = $user->email;

            header('Location: dashboard.php');
            exit();
        } else {
            $error_message = 'Username atau password salah!';
        }
    } else {
        $error_message = 'Username dan password harus diisi!';
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dynamic.php">
    <style>
        /* Penyelarasan tema warna dengan index.php (Emerald & Teal) */
        body.login-page {
            background: linear-gradient(135deg, #0f766e 0%, #059669 100%) !important;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .login-box {
            background: #ffffff;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(15, 23, 42, 0.2);
            border-top: 5px solid #10b981;
        }

        .login-header h1 {
            color: #0f766e !important;
        }

        .login-header p {
            color: #475569;
        }

        .login-form .form-group label {
            color: #1e293b;
            font-weight: 600;
        }

        .login-form .form-group input:focus {
            border-color: #059669 !important;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.15) !important;
            outline: none;
        }

        .login-form .btn-primary {
            background: linear-gradient(135deg, #0f766e 0%, #059669 100%) !important;
            border: none !important;
            color: #ffffff !important;
            font-weight: 600;
            border-radius: 8px;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .login-form .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(15, 118, 110, 0.3) !important;
        }

        .login-footer {
            color: #475569;
        }

        .login-footer a.back-home {
            color: #0f766e;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.2s;
        }

        .login-footer a.back-home:hover {
            color: #059669;
            text-decoration: underline;
        }
    </style>
</head>

<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <h1><?php echo APP_NAME; ?></h1>
                <p>Silakan masuk dengan akun Anda</p>
            </div>

            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required
                        value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-full">Masuk</button>
            </form>

            <div class="login-footer">
                <p><strong>Demo Account:</strong></p>
                <p>Admin: admin / password</p>
                <p>Kasir: kasir1 / password</p>
                <p>Gudang: gudang1 / password</p>
                <p style="margin-top: 15px;">
                    <a href="index.php" class="back-home">← Kembali ke Beranda</a>
                </p>
            </div>
        </div>
    </div>
</body>

</html>