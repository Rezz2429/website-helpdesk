<?php
require_once 'config.php';

$akun = [
    ['Administrator', 'admin', 'AdminSekolah2026!', 'admin'],
    ['Pelapor Sekolah', 'pelapor', 'Pelapor2026!', 'pelapor'],
    ['Teknisi Sekolah', 'teknisi', 'Teknisi2026!', 'teknisi'],
    ['Kepala Sapras', 'kepala', 'Kepala2026!', 'kepala_sapras']
];

foreach ($akun as $a) {
    $hash = password_hash($a[2], PASSWORD_DEFAULT);

    $cek = $pdo->prepare(
        "SELECT id_user FROM users WHERE username = ?"
    );
    $cek->execute([$a[1]]);

    if (!$cek->fetch()) {
        $stmt = $pdo->prepare(
            "INSERT INTO users (nama, username, password, role)
             VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$a[0], $a[1], $hash, $a[3]]);
    }
}

echo "Semua akun awal berhasil diperiksa!";