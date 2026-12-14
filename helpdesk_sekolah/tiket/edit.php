<?php

require_once '../auth.php';
wajib_login();

$user = $_SESSION['user'];
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT * FROM tiket WHERE id_tiket = ?
");
$stmt->execute([$id]);
$t = $stmt->fetch();

if (!$t) {
    exit('Tiket tidak ditemukan.');
}

// Hak akses edit
$bolehEdit = (
    $user['role'] === 'admin' ||
    (
        $user['role'] === 'pelapor' &&
        $t['id_pelapor'] == $user['id_user']
    )
);

if (!$bolehEdit) {
    http_response_code(403);
    exit('Kamu tidak memiliki akses mengedit tiket.');
}

if ($t['status'] !== 'baru') {
    exit('Tiket hanya bisa diedit jika statusnya masih baru.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    cek_csrf();

    $judul = trim($_POST['judul'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $lokasi = trim($_POST['lokasi'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $prioritas = $_POST['prioritas'] ?? '';

    if ($judul === '' || $deskripsi === '' || $lokasi === '') {
        $error = 'Semua kolom wajib diisi.';

    } elseif (!in_array($prioritas, ['rendah', 'sedang', 'tinggi'], true)) {
        $error = 'Prioritas tidak valid.';

    } else {

        $stmt = $pdo->prepare("
            UPDATE tiket
            SET judul = ?,
                deskripsi = ?,
                lokasi = ?,
                kategori = ?,
                prioritas = ?
            WHERE id_tiket = ?
        ");

        $stmt->execute([
            $judul,
            $deskripsi,
            $lokasi,
            $kategori,
            $prioritas,
            $id
        ]);

        header('Location: index.php');
        exit;
    }
}

layout_awal('Edit Tiket');
?>

<div class="card">

    <h2>Edit Tiket Pengaduan</h2>

    <?php if ($error): ?>
        <p style="color:red;"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden"
               name="csrf"
               value="<?= e(csrf_token()) ?>">

        <label>Judul Pengaduan</label>
        <input type="text" name="judul"
               value="<?= e($t['judul']) ?>" required>

        <br><br>

        <label>Deskripsi</label>
        <textarea name="deskripsi" required><?= e($t['deskripsi']) ?></textarea>

        <br><br>

        <label>Lokasi</label>
        <input type="text" name="lokasi"
               value="<?= e($t['lokasi']) ?>" required>

        <br><br>

        <label>Kategori</label>
        <select name="kategori">
            <?php
            $kategoriList = [
                'Elektronik',
                'Kelistrikan',
                'Perabotan',
                'Sanitasi',
                'Bangunan',
                'Lainnya'
            ];
            foreach ($kategoriList as $k):
            ?>
                <option value="<?= e($k) ?>"
                    <?= $t['kategori'] === $k ? 'selected' : '' ?>>
                    <?= e($k) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <br><br>

        <label>Prioritas</label>
        <select name="prioritas">
            <?php foreach (['rendah', 'sedang', 'tinggi'] as $p): ?>
                <option value="<?= e($p) ?>"
                    <?= $t['prioritas'] === $p ? 'selected' : '' ?>>
                    <?= ucfirst($p) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <br><br>

        <button type="submit">Simpan Perubahan</button>
        <a href="index.php">Kembali</a>

    </form>

</div>

<?php layout_akhir(); ?>