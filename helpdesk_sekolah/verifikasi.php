<?php
require_once __DIR__ . '/auth.php';
wajib_role(['admin', 'kepala_sapras']);
cek_csrf();

$role = $_SESSION['user']['role'];
$uid = (int) $_SESSION['user']['id_user'];
$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($role !== 'kepala_sapras') {

        $pesan = 'Admin hanya dapat melihat riwayat. Verifikasi dilakukan oleh Kepala Sarpras.';

    } else {

        $idTiket = (int) ($_POST['id_tiket'] ?? 0);
        $hasil = $_POST['status_verifikasi'] ?? '';
        $catatan = trim($_POST['catatan'] ?? '');

        if (
            $idTiket < 1 ||
            !in_array(
                $hasil,
                ['Disetujui', 'Perlu Perbaikan'],
                true
            ) ||
            strlen($catatan) > 500
        ) {
            $pesan = 'Data verifikasi tidak valid. Catatan maksimal 500 byte.';

        } else {

            try {

                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    'SELECT status
                     FROM tiket
                     WHERE id_tiket = ?
                     FOR UPDATE'
                );

                $stmt->execute([$idTiket]);
                $data = $stmt->fetch();

                if (!$data) {
                    throw new DomainException(
                        'Tiket tidak ditemukan.'
                    );
                }

                if ($data['status'] !== 'Resolved') {
                    throw new DomainException(
                        'Tiket hanya dapat diverifikasi setelah teknisi mengubah status menjadi Resolved.'
                    );
                }

                $stmt = $pdo->prepare(
                    'SELECT id_assignment
                     FROM assignments
                     WHERE id_tiket = ?'
                );

                $stmt->execute([$idTiket]);

                if (!$stmt->fetch()) {
                    throw new DomainException(
                        'Tiket belum memiliki penugasan teknisi.'
                    );
                }

                $stmt = $pdo->prepare(
                    'INSERT INTO verifikasi
                     (id_tiket, id_user,
                      status_verifikasi, catatan)
                     VALUES (?, ?, ?, ?)'
                );

                $stmt->execute([
                    $idTiket,
                    $uid,
                    $hasil,
                    $catatan !== '' ? $catatan : null
                ]);

                // Disetujui = Closed.
                // Perlu Perbaikan = kembali ke antrean teknisi.
                $statusTiket = $hasil === 'Disetujui'
                    ? 'Closed'
                    : 'Ditugaskan';

                $stmt = $pdo->prepare(
                    "UPDATE tiket
                     SET status = ?
                     WHERE id_tiket = ?
                       AND status = 'Resolved'"
                );

                $stmt->execute([
                    $statusTiket,
                    $idTiket
                ]);

                if ($stmt->rowCount() !== 1) {
                    throw new DomainException(
                        'Status tiket berubah. Muat ulang halaman dan coba kembali.'
                    );
                }

                $pdo->commit();

                $pesan = $hasil === 'Disetujui'
                    ? 'Verifikasi disetujui. Tiket sekarang berstatus Closed.'
                    : 'Tiket perlu perbaikan. Status dikembalikan ke Ditugaskan.';

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $pesan = $e instanceof DomainException
                    ? $e->getMessage()
                    : 'Verifikasi gagal disimpan. Silakan coba kembali.';
            }
        }
    }
}

if ($role === 'kepala_sapras') {

    $tiket = $pdo->query(
        "SELECT id_tiket, judul
         FROM tiket
         WHERE status = 'Resolved'
         ORDER BY id_tiket DESC"
    )->fetchAll();

} else {

    $tiket = [];
}

$rows = $pdo->query(
    'SELECT v.*, t.judul,
            u.nama AS verifier
     FROM verifikasi v
     JOIN tiket t ON t.id_tiket = v.id_tiket
     JOIN users u ON u.id_user = v.id_user
     ORDER BY v.id_verifikasi DESC'
)->fetchAll();

layout_awal('Verifikasi Tiket');
?>

<div class="card">

    <h2>Verifikasi & Penutupan Tiket</h2>

    <?php if ($pesan): ?>
        <div class="alert"><?= e($pesan) ?></div>
    <?php endif; ?>

    <?php if ($role === 'kepala_sapras'): ?>

        <form method="post">

            <input type="hidden"
                   name="csrf"
                   value="<?= e(csrf_token()) ?>">

            <label>Tiket berstatus Resolved</label>

            <select name="id_tiket" required>

                <option value="">-- Pilih tiket --</option>

                <?php foreach ($tiket as $t): ?>

                    <option value="<?= (int) $t['id_tiket'] ?>">
                        #<?= (int) $t['id_tiket'] ?>
                        - <?= e($t['judul']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <label>Hasil verifikasi</label>

            <select name="status_verifikasi" required>

                <option value="Disetujui">
                    Disetujui (tutup tiket)
                </option>

                <option value="Perlu Perbaikan">
                    Perlu Perbaikan (kembali ke teknisi)
                </option>

            </select>

            <label>Catatan maksimal 500 karakter</label>

            <textarea name="catatan"
                      maxlength="500"></textarea>

            <button type="submit">
                Simpan verifikasi
            </button>

        </form>

        <?php if (!$tiket): ?>
            <p class="muted">
                Belum ada tiket berstatus Resolved untuk diverifikasi.
            </p>
        <?php endif; ?>

    <?php else: ?>

        <p class="muted">
            Mode admin: hanya melihat hasil verifikasi.
            Persetujuan penutupan dilakukan oleh Kepala Sarpras.
        </p>

    <?php endif; ?>

</div>

<div class="card">

    <h3>Riwayat Verifikasi</h3>

    <table>

        <tr>
            <th>Tiket</th>
            <th>Oleh</th>
            <th>Hasil</th>
            <th>Catatan</th>
            <th>Tanggal</th>
        </tr>

        <?php foreach ($rows as $r): ?>

            <tr>

                <td>
                    #<?= (int) $r['id_tiket'] ?>
                    - <?= e($r['judul']) ?>
                </td>

                <td><?= e($r['verifier']) ?></td>

                <td><?= e($r['status_verifikasi']) ?></td>

                <td><?= e($r['catatan'] ?? '') ?></td>

                <td><?= e($r['tanggal_verifikasi']) ?></td>

            </tr>

        <?php endforeach; ?>

        <?php if (!$rows): ?>
            <tr>
                <td colspan="5">Belum ada riwayat verifikasi.</td>
            </tr>
        <?php endif; ?>

    </table>

    <p class="small muted">
        Riwayat verifikasi tidak dapat diedit atau dihapus
        agar keputusan pemeriksaan tetap tercatat.
    </p>

</div>

<?php layout_akhir(); ?>