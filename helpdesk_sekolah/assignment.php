<?php

require_once 'auth.php';

wajib_role(['admin']);

$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();

    $id_tiket = (int)($_POST['id_tiket'] ?? 0);
    $id_teknisi = (int)($_POST['id_teknisi'] ?? 0);
    $catatan = trim($_POST['catatan'] ?? '');

    $cek_tiket = $pdo->prepare(
        "SELECT id_tiket FROM tiket WHERE id_tiket = ?"
    );
    $cek_tiket->execute([$id_tiket]);

    $cek_teknisi = $pdo->prepare(
        "SELECT id_user FROM users
         WHERE id_user = ? AND role = 'teknisi'"
    );
    $cek_teknisi->execute([$id_teknisi]);

    if (!$cek_tiket->fetch()) {
        $pesan = 'Tiket tidak ditemukan.';
    } elseif (!$cek_teknisi->fetch()) {
        $pesan = 'Teknisi tidak ditemukan.';
    } else {
        $cek_assignment = $pdo->prepare(
            "SELECT id_assignment FROM assignments
             WHERE id_tiket = ?"
        );
        $cek_assignment->execute([$id_tiket]);

        $assignment = $cek_assignment->fetch();

        if ($assignment) {
            $stmt = $pdo->prepare(
                "UPDATE assignments
                 SET id_teknisi = ?, catatan = ?,
                     tanggal_assign = NOW()
                 WHERE id_tiket = ?"
            );
            $stmt->execute([
                $id_teknisi,
                $catatan,
                $id_tiket
            ]);

            $pesan = 'Penugasan berhasil diperbarui.';
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO assignments
                 (id_tiket, id_teknisi, catatan, tanggal_assign)
                 VALUES (?, ?, ?, NOW())"
            );
            $stmt->execute([
                $id_tiket,
                $id_teknisi,
                $catatan
            ]);

            $pesan = 'Teknisi berhasil ditugaskan.';
        }
    }
}

$teknisi = $pdo->query(
    "SELECT id_user, nama
     FROM users
     WHERE role = 'teknisi'
     ORDER BY nama ASC"
)->fetchAll();

$tiket = $pdo->query(
    "SELECT t.id_tiket, t.judul, t.lokasi,
            t.prioritas, t.status,
            u.nama AS nama_pelapor,
            a.id_teknisi,
            a.catatan,
            a.tanggal_assign,
            teknisi.nama AS nama_teknisi
     FROM tiket t
     JOIN users u ON t.id_pelapor = u.id_user
     LEFT JOIN assignments a ON a.id_tiket = t.id_tiket
     LEFT JOIN users teknisi ON a.id_teknisi = teknisi.id_user
     ORDER BY t.created_at DESC"
)->fetchAll();

layout_awal('Penugasan Teknisi');

?>

<div class="card">
    <h2>Penugasan Teknisi</h2>
    <p>Kelola penugasan perbaikan fasilitas sekolah kepada teknisi.</p>

    <?php if ($pesan): ?>
        <div class="alert">
            <?= e($pesan) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($teknisi)): ?>
        <p>Belum ada akun teknisi. Tambahkan akun teknisi terlebih dahulu.</p>
    <?php else: ?>
        <form method="POST">
            <label>Pilih Tiket</label>
            <select name="id_tiket" required>
                <option value="">-- Pilih Tiket --</option>
                <?php foreach ($tiket as $t): ?>
                    <option value="<?= (int)$t['id_tiket'] ?>">
                        <?= e($t['judul']) ?> - <?= e($t['lokasi']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Pilih Teknisi</label>
            <select name="id_teknisi" required>
                <option value="">-- Pilih Teknisi --</option>
                <?php foreach ($teknisi as $k): ?>
                    <option value="<?= (int)$k['id_user'] ?>">
                        <?= e($k['nama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Catatan Penugasan</label>
            <textarea name="catatan" rows="3"
                placeholder="Tuliskan catatan untuk teknisi"></textarea>

            <input type="hidden" name="csrf"
                value="<?= e(csrf_token()) ?>">

            <button type="submit">Simpan Penugasan</button>
        </form>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Daftar Penugasan</h3>

    <table>
        <tr>
            <th>No</th>
            <th>Judul Tiket</th>
            <th>Pelapor</th>
            <th>Lokasi</th>
            <th>Prioritas</th>
            <th>Teknisi</th>
            <th>Catatan</th>
            <th>Status Tiket</th>
        </tr>

        <?php foreach ($tiket as $i => $t): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($t['judul']) ?></td>
                <td><?= e($t['nama_pelapor']) ?></td>
                <td><?= e($t['lokasi']) ?></td>
                <td><?= e($t['prioritas']) ?></td>
                <td>
                    <?= e($t['nama_teknisi'] ?? 'Belum ditugaskan') ?>
                </td>
                <td><?= e($t['catatan'] ?? '-') ?></td>
                <td><?= e($t['status']) ?></td>
            </tr>
        <?php endforeach; ?>

        <?php if (empty($tiket)): ?>
            <tr>
                <td colspan="8">Belum ada tiket pengaduan.</td>
            </tr>
        <?php endif; ?>
    </table>
</div>

<?php layout_akhir(); ?>