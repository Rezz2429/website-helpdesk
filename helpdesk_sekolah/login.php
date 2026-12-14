<?php

require_once 'auth.php';

if (!empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    cek_csrf();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare(
        "SELECT * FROM users WHERE username = ?"
    );

    $stmt->execute([$username]);

    $user = $stmt->fetch();

    if (
        $user &&
        password_verify($password, $user['password'])
    ) {

        session_regenerate_id(true);

        $_SESSION['user'] = [

            'id_user' => $user['id_user'],
            'nama' => $user['nama'],
            'username' => $user['username'],
            'role' => $user['role']

        ];

        header('Location: index.php');
        exit;

    } else {

        $error = 'Username atau password salah!';

    }

}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login Helpdesk</title>

    <style>

    body {
        font-family: Arial, sans-serif;
        background: #edf2f7;
        display: grid;
        place-items: center;
        min-height: 100vh;
        margin: 0;
        padding: 20px;
    }

    .box {
        background: white;
        padding: 30px;
        border-radius: 10px;
        width: 100%;
        max-width: 380px;
        box-sizing: border-box;
    }

    input {
        width: 100%;
        padding: 12px;
        margin: 10px 0;
        box-sizing: border-box;
        border: 1px solid #ccc;
        border-radius: 5px;
    }

    button {
        width: 100%;
        padding: 12px;
        background: #1769aa;
        color: white;
        border: none;
        border-radius: 5px;
        cursor: pointer;
    }

    .error {
        color: red;
    }

    .success {
        color: #166534;
        background: #dcfce7;
        padding: 10px;
        border-radius: 5px;
    }

    .register {
        text-align: center;
        margin-top: 20px;
    }

    a {
        color: #1769aa;
        text-decoration: none;
    }

    </style>

</head>

<body>

<form class="box" method="POST">

    <h2>LOGIN HELPDESK SAPRAS</h2>

    <p>Silakan masuk menggunakan akun Anda.</p>

    <?php if (isset($_GET['daftar']) && $_GET['daftar'] === 'berhasil'): ?>

        <p class="success">
            Registrasi berhasil! Silakan login menggunakan akun baru.
        </p>

    <?php endif; ?>

    <?php if ($error): ?>

        <p class="error">
            <?= e($error) ?>
        </p>

    <?php endif; ?>

    <input
        type="hidden"
        name="csrf"
        value="<?= e(csrf_token()) ?>"
    >

    <label>Username</label>

    <input
        type="text"
        name="username"
        required
    >

    <label>Password</label>

    <input
        type="password"
        name="password"
        required
    >

    <button type="submit">
        Login
    </button>

    <div class="register">
        Belum punya akun?
        <a href="register.php">Daftar Sekarang</a>
    </div>

</form>

</body>
</html>