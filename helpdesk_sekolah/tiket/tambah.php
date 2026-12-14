<?php

require_once '../auth.php';

wajib_login();

$user = $_SESSION['user'];

if (!in_array($user['role'], ['admin', 'pelapor'], true)) {
    http_response_code(403);
    exit('Kamu tidak memiliki akses membuat tiket.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    cek_csrf();

    $judul = trim($_POST['judul'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $lokasi = trim($_POST['lokasi'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $prioritas = $_POST['prioritas'] ?? 'sedang';

    $prioritasValid = ['rendah', 'sedang', 'tinggi'];

    if ($judul === '' || $deskripsi === '' || $lokasi === '') {
        $error = 'Judul, deskripsi, dan lokasi wajib diisi.';

    } elseif (!in_array($prioritas, $prioritasValid, true)) {
        $error = 'Pilihan prioritas tidak valid.';

    } else {

        $stmt = $pdo->prepare("
            INSERT INTO tiket
            (id_pelapor, judul, deskripsi, lokasi,
             kategori, prioritas, status)
            VALUES (?, ?, ?, ?, ?, ?, 'baru')
        ");

        $stmt->execute([
            $user['id_user'],
            $judul,
            $deskripsi,
            $lokasi,
            $kategori,
            $prioritas
        ]);

        header('Location: index.php');
        exit;
    }
}

layout_awal('Tambah Tiket');

?>

<div class="card">

    <h2>Tambah Pengaduan</h2>

    <?php if ($error): ?>
        <p style="color:red;">
            <?= e($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden"
               name="csrf"
               value="<?= e(csrf_token()) ?>">

        <label>Judul Pengaduan</label>
        <input type="text" name="judul"
               required style="width:100%;padding:10px;">
        <br><br>

        <label>Deskripsi Kerusakan</label>
        <textarea name="deskripsi" required
                  style="width:100%;padding:10px;"
                  rows="5"></textarea>
        <br><br>

        <label>Lokasi Kerusakan</label>
        <input type="text" name="lokasi"
               required style="width:100%;padding:10px;">
        <br><br>

        <label>Kategori</label>
        <select name="kategori"
                style="width:100%;padding:10px;">
            <option value="Elektronik">Elektronik</option>
            <option value="Kelistrikan">Kelistrikan</option>
            <option value="Perabotan">Perabotan</option>
            <option value="Sanitasi">Sanitasi</option>
            <option value="Bangunan">Bangunan</option>
            <option value="Lainnya">Lainnya</option>
        </select>
        <br><br>

        <label>Prioritas</label>
        <select name="prioritas"
                style="width:100%;padding:10px;">
            <option value="rendah">Rendah</option>
            <option value="sedang" selected>Sedang</option>
            <option value="tinggi">Tinggi</option>
        </select>
        <br><br>

        <button type="submit">Kirim Pengaduan</button>

        <a href="index.php">Kembali</a>

    </form>

</div>

<?php layout_akhir(); ?>