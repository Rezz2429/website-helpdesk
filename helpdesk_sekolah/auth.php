<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config.php';

function wajib_login() {
    if (empty($_SESSION['user'])) {
        header('Location: /helpdesk_sekolah/login.php');
        exit;
    }
}

function wajib_role(array $roles) {
    wajib_login();

    if (!in_array($_SESSION['user']['role'] ?? '', $roles, true)) {
        http_response_code(403);
        exit('Akses ditolak!');
    }
}

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function cek_csrf() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token_session = $_SESSION['csrf'] ?? '';
        $token_form = $_POST['csrf'] ?? '';

        if (
            $token_session === '' ||
            $token_form === '' ||
            !hash_equals($token_session, $token_form)
        ) {
            http_response_code(419);
            exit('Token keamanan tidak valid.');
        }
    }
}

function layout_awal($judul) {

    $nama = e($_SESSION['user']['nama'] ?? '');
    $role = $_SESSION['user']['role'] ?? '';
    $base = '/helpdesk_sekolah';

    $menu = '
    <nav>
    '; $menu .= '</nav>';

    echo '
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>'.e($judul).' - Helpdesk Sekolah</title>
        <link rel="stylesheet" href="'.$base.'/style.css">
    </head>
    <body>
        <header>
            <strong>HELPDESK FASILITAS SEKOLAH</strong>
            <span>'.$nama.' | <a href="'.$base.'/logout.php">Logout</a></span>
        </header>
        '.$menu.'
        <main>
    ';
}

function layout_akhir() {
    echo '
    </main>
    </body>
    </html>
    ';
}


?>