<?php

require_once '../auth.php';
wajib_login();

$user = $_SESSION['user'];
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT t.*, u.nama AS nama_pelapor
    FROM tiket t
    JOIN users u ON t.id_pelapor = u.id_user
    WHERE t.id_tiket = ?
");

$stmt->execute([$id]);
$t = $stmt->fetch();

if (!$t) {
    exit('Tiket tidak ditemukan.');
}

// Pemeriksaan hak akses
$bolehLihat = in_array(
    $user['role'],
    ['admin', 'kepala_sapras']
);

if (
    $user['role'] === 'pelapor' &&
    $t['id_pelapor'] == $user['id_user']
) {
    $bolehLihat = true;
}

if ($user['role'] === 'teknisi') {
    $cek = $pdo->prepare("
        SELECT id_assignment
        FROM assignments
        WHERE id_tiket = ? AND id_teknisi = ?
    ");

    $cek->execute([$id, $user['id_user']]);
    $bolehLihat = (bool)$cek->fetch();
}

if (!$bolehLihat) {
    http_response_code(403);
    exit('Kamu tidak memiliki akses.');
}

layout_awal('Detail Tiket');
?>

<div class="card">

    <h2>Detail Tiket Pengaduan</h2>

    <table>
        <tr>
            <th>ID Tiket</th>
            <td><?= e($t['id_tiket']) ?></td>
        </tr>

        <tr>
            <th>Nama Pelapor</th>
            <td><?= e($t['nama_pelapor']) ?></td>
        </tr>

        <tr>
            <th>Judul</th>
            <td><?= e($t['judul']) ?></td>
        </tr>

        <tr>
            <th>Deskripsi</th>
            <td><?= nl2br(e($t['deskripsi'])) ?></td>
        </tr>

        <tr>
            <th>Lokasi</th>
            <td><?= e($t['lokasi']) ?></td>
        </tr>

        <tr>
            <th>Kategori</th>
            <td><?= e($t['kategori']) ?></td>
        </tr>

        <tr>
            <th>Prioritas</th>
            <td><?= e($t['prioritas']) ?></td>
        </tr>

        <tr>
            <th>Status</th>
            <td><?= e($t['status']) ?></td>
        </tr>

        <tr>
            <th>Tanggal Pengaduan</th>
            <td><?= e($t['created_at']) ?></td>
        </tr>
    </table>

    <br>

    <a href="index.php">Kembali ke Daftar Tiket</a>

</div>

<?php layout_akhir(); ?>