<?php
require_once __DIR__ . '/auth.php';
wajib_role(['admin', 'teknisi']);

$uid = (int) $_SESSION['user']['id_user'];
$role = $_SESSION['user']['role'];
$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();

    if ($role !== 'teknisi') {
        $pesan = 'Admin hanya dapat melihat riwayat pengerjaan.';
    } else {
        $idTiket = (int) ($_POST['id_tiket'] ?? 0);
        $statusBaru = $_POST['status'] ?? '';
        $catatan = trim($_POST['catatan'] ?? '');

        if (
            $idTiket < 1 ||
            !in_array($statusBaru, ['diproses', 'dikerjakan', 'selesai'], true) ||
            $catatan === '' ||
            strlen($catatan) > 10000
        ) {
            $pesan = 'Data pengerjaan tidak valid. Periksa kembali formulir.';
        } else {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    "SELECT t.status, a.id_teknisi
                     FROM tiket t
                     JOIN assignments a ON a.id_tiket = t.id_tiket
                     WHERE t.id_tiket = ?
                     AND a.id_teknisi = ?
                     FOR UPDATE"
                );

                $stmt->execute([$idTiket, $uid]);
                $data = $stmt->fetch();

                if (!$data) {
                    throw new DomainException(
                        'Tiket ini bukan tugas teknisi yang sedang login.'
                    );
                }

                $alur = [
                    'baru' => 'diproses',
                    'diproses' => 'dikerjakan',
                    'dikerjakan' => 'selesai'
                ];

                if (
                    !isset($alur[$data['status']]) ||
                    $alur[$data['status']] !== $statusBaru
                ) {
                    throw new DomainException(
                        'Urutan status tidak sesuai. Perbarui status secara bertahap.'
                    );
                }

                $stmt = $pdo->prepare(
                    "INSERT INTO updates_tiket
                    (id_tiket, id_user, status, keterangan)
                    VALUES (?, ?, ?, ?)"
                );

                $stmt->execute([
                    $idTiket,
                    $uid,
                    $statusBaru,
                    $catatan
                ]);

                $stmt = $pdo->prepare(
                    "UPDATE tiket
                     SET status = ?
                     WHERE id_tiket = ?"
                );

                $stmt->execute([
                    $statusBaru,
                    $idTiket
                ]);

                $pdo->commit();

                $pesan = 'Update pengerjaan berhasil disimpan.';
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $pesan = $e instanceof DomainException
                    ? $e->getMessage()
                    : 'Update gagal disimpan. Periksa struktur database.';
            }
        }
    }
}

if ($role === 'teknisi') {
    $stmt = $pdo->prepare(
        "SELECT DISTINCT t.id_tiket, t.judul, t.status
         FROM tiket t
         JOIN assignments a ON a.id_tiket = t.id_tiket
         WHERE a.id_teknisi = ?
         AND t.status IN ('baru', 'diproses', 'dikerjakan')
         ORDER BY t.id_tiket DESC"
    );

    $stmt->execute([$uid]);
    $tiket = $stmt->fetchAll();

    $stmt = $pdo->prepare(
        "SELECT u.id_tiket, u.status, u.keterangan,
                u.created_at, t.judul,
                p.nama AS nama_teknisi
         FROM updates_tiket u
         JOIN tiket t ON t.id_tiket = u.id_tiket
         JOIN users p ON p.id_user = u.id_user
         WHERE u.id_user = ?
         ORDER BY u.id_update DESC"
    );

    $stmt->execute([$uid]);
    $rows = $stmt->fetchAll();
} else {
    $tiket = [];

    $rows = $pdo->query(
        "SELECT u.id_tiket, u.status, u.keterangan,
                u.created_at, t.judul,
                p.nama AS nama_teknisi
         FROM updates_tiket u
         JOIN tiket t ON t.id_tiket = u.id_tiket
         JOIN users p ON p.id_user = u.id_user
         ORDER BY u.id_update DESC"
    )->fetchAll();
}

layout_awal('Update Pengerjaan');
?>

<div class="card">

    <h2>Update Pengerjaan</h2>

    <?php if ($pesan): ?>
        <div class="alert"><?= e($pesan) ?></div>
    <?php endif; ?>

    <?php if ($role === 'teknisi'): ?>

        <form method="POST">

            <input type="hidden"
                   name="csrf"
                   value="<?= e(csrf_token()) ?>">

            <label>Tiket Tugas</label>

            <select name="id_tiket" required>
                <option value="">-- Pilih tiket --</option>

                <?php foreach ($tiket as $t): ?>
                    <option value="<?= (int) $t['id_tiket'] ?>">
                        #<?= (int) $t['id_tiket'] ?>
                        - <?= e($t['judul']) ?>
                        (<?= e($t['status']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Status Berikutnya</label>

            <select name="status" required>
                <option value="">-- Pilih status --</option>
                <option value="diproses">Diproses</option>
                <option value="dikerjakan">Dikerjakan</option>
                <option value="selesai">Selesai</option>
            </select>

            <label>Catatan Pengerjaan</label>

            <textarea name="catatan"
                      maxlength="10000"
                      required></textarea>

            <button type="submit">Simpan Update</button>

        </form>

        <?php if (!$tiket): ?>
            <p class="muted">
                Belum ada tiket aktif yang ditugaskan kepada Anda.
            </p>
        <?php endif; ?>

    <?php else: ?>

        <p class="muted">
            Mode admin: hanya dapat melihat riwayat pengerjaan teknisi.
        </p>

    <?php endif; ?>

</div>

<div class="card">

    <h3>Riwayat Update Pengerjaan</h3>

    <table>
        <tr>
            <th>Tiket</th>
            <th>Teknisi</th>
            <th>Status</th>
            <th>Catatan</th>
            <th>Tanggal</th>
        </tr>

        <?php foreach ($rows as $r): ?>
            <tr>
                <td>
                    #<?= (int) $r['id_tiket'] ?>
                    - <?= e($r['judul']) ?>
                </td>

                <td><?= e($r['nama_teknisi']) ?></td>
                <td><?= e($r['status']) ?></td>
                <td><?= nl2br(e($r['keterangan'])) ?></td>
                <td><?= e($r['created_at']) ?></td>
            </tr>
        <?php endforeach; ?>

        <?php if (!$rows): ?>
            <tr>
                <td colspan="5">Belum ada riwayat pengerjaan.</td>
            </tr>
        <?php endif; ?>
    </table>

    <p class="small muted">
        Riwayat pengerjaan tidak dapat diedit atau dihapus.
    </p>

</div>

<?php layout_akhir(); ?>