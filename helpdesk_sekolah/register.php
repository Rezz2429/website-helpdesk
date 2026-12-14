<?php

require_once 'auth.php';

if (!empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$sukses = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    cek_csrf();

    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if ($nama === '' || $username === '' || $password === '') {
        $error = 'Semua data wajib diisi.';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {

        $stmt = $pdo->prepare(
            "SELECT id_user FROM users WHERE username = ?"
        );

        $stmt->execute([$username]);

        if ($stmt->fetch()) {
            $error = 'Username sudah digunakan.';
        } else {

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                "INSERT INTO users (nama, username, password, role)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->execute([
                $nama,
                $username,
                $hash,
                'pelapor'
            ]);

            $sukses = 'Registrasi berhasil. Silakan login.';
        }
    }
}

?>

<?php layout_awal('Register'); ?>

<div class="card" style="max-width:500px;margin:30px auto;">

    <h2>Registrasi Pengguna</h2>

    <?php if ($error): ?>
        <div class="alert" style="background:#fee2e2;">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($sukses): ?>
        <div class="alert">
            <?= e($sukses) ?>
            <br><br>
            <a href="login.php">Login sekarang</a>
        </div>
    <?php endif; ?>

    <?php if (!$sukses): ?>

    <form method="POST">

        <input type="hidden"
               name="csrf"
               value="<?= e(csrf_token()) ?>">

        <label>Nama Lengkap</label>
        <input type="text"
               name="nama"
               required>

        <label>Username</label>
        <input type="text"
               name="username"
               required>

        <label>Password</label>
        <input type="password"
               name="password"
               minlength="8"
               required>

        <label>Konfirmasi Password</label>
        <input type="password"
               name="konfirmasi"
               minlength="8"
               required>

        <button type="submit">Daftar</button>

    </form>

    <?php endif; ?>

    <p>Sudah punya akun? <a href="login.php">Login</a></p>

</div>

<?php layout_akhir(); ?>