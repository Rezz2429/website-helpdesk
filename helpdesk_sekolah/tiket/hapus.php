<?php

require_once '../auth.php';
wajib_login();

$user = $_SESSION['user'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

cek_csrf();

$id = (int)($_POST['id_tiket'] ?? 0);

$stmt = $pdo->prepare("
    SELECT * FROM tiket WHERE id_tiket = ?
");
$stmt->execute([$id]);
$t = $stmt->fetch();

if (!$t) {
    exit('Tiket tidak ditemukan.');
}

// Hak akses hapus
$bolehHapus = (
    $user['role'] === 'admin' ||
    (
        $user['role'] === 'pelapor' &&
        $t['id_pelapor'] == $user['id_user']
    )
);

if (!$bolehHapus) {
    http_response_code(403);
    exit('Kamu tidak memiliki akses menghapus tiket.');
}

if ($t['status'] !== 'baru') {
    exit('Tiket yang sudah diproses tidak boleh dihapus.');
}

// Periksa apakah tiket sudah ditugaskan
$cek = $pdo->prepare("
    SELECT COUNT(*)
    FROM assignments
    WHERE id_tiket = ?
");
$cek->execute([$id]);

if ($cek->fetchColumn() > 0) {
    exit('Tiket sudah memiliki penugasan dan tidak boleh dihapus.');
}

// Hapus tiket
$hapus = $pdo->prepare("
    DELETE FROM tiket WHERE id_tiket = ?
");
$hapus->execute([$id]);

header('Location: index.php');
exit;