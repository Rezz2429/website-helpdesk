<?php

require_once '../auth.php';
wajib_login();

$user = $_SESSION['user'];
$role = $user['role'];
$id_login = $user['id_user'];

if ($role === 'pelapor') {

    $stmt = $pdo->prepare("
        SELECT t.*, u.nama AS nama_pelapor
        FROM tiket t
        JOIN users u ON t.id_pelapor = u.id_user
        WHERE t.id_pelapor = ?
        ORDER BY t.created_at DESC
    ");

    $stmt->execute([$id_login]);

} elseif ($role === 'teknisi') {

    $stmt = $pdo->prepare("
        SELECT DISTINCT t.*, u.nama AS nama_pelapor
        FROM tiket t
        JOIN users u ON t.id_pelapor = u.id_user
        JOIN assignments a ON a.id_tiket = t.id_tiket
        WHERE a.id_teknisi = ?
        ORDER BY t.created_at DESC
    ");

    $stmt->execute([$id_login]);

} else {

    $stmt = $pdo->query("
        SELECT t.*, u.nama AS nama_pelapor
        FROM tiket t
        JOIN users u ON t.id_pelapor = u.id_user
        ORDER BY t.created_at DESC
    ");

}

$data = $stmt->fetchAll();

layout_awal('Tiket Pengaduan');

?>

<div class="card">

    <h2>Data Tiket Pengaduan</h2>

    <p>Daftar laporan kerusakan fasilitas sekolah.</p>

    <?php if (in_array($role, ['admin', 'pelapor'], true)): ?>

        <a href="tambah.php" class="btn">
            + Tambah Pengaduan
        </a>

    <?php endif; ?>

</div>

<div class="card">

    <table>

        <tr>
            <th>No</th>
            <th>Pelapor</th>
            <th>Judul</th>
            <th>Lokasi</th>
            <th>Prioritas</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>

        <?php foreach ($data as $i => $t): ?>

        <?php

        $boleh_edit = (
            $role === 'admin' ||
            (
                $role === 'pelapor' &&
                $id_login == $t['id_pelapor'] &&
                $t['status'] === 'baru'
            )
        );

        $boleh_hapus = ($role === 'admin');

        ?>

        <tr>

            <td><?= $i + 1 ?></td>

            <td><?= e($t['nama_pelapor']) ?></td>

            <td><?= e($t['judul']) ?></td>

            <td><?= e($t['lokasi']) ?></td>

            <td><?= e($t['prioritas']) ?></td>

            <td><?= e($t['status']) ?></td>

            <td>

                <a href="detail.php?id=<?= (int)$t['id_tiket'] ?>">
                    Detail
                </a>

                <?php if ($boleh_edit): ?>

                    |
                    <a href="edit.php?id=<?= (int)$t['id_tiket'] ?>">
                        Edit
                    </a>

                <?php endif; ?>

                <?php if ($boleh_hapus): ?>

                    |

                    <form method="POST"
                          action="hapus.php"
                          style="display:inline;">

                        <input type="hidden"
                               name="id_tiket"
                               value="<?= (int)$t['id_tiket'] ?>">

                        <input type="hidden"
                               name="csrf"
                               value="<?= e(csrf_token()) ?>">

                        <button type="submit"
                                class="danger"
                                onclick="return confirm('Yakin ingin menghapus tiket ini?')">
                            Hapus
                        </button>

                    </form>

                <?php endif; ?>

            </td>

        </tr>

        <?php endforeach; ?>

        <?php if (empty($data)): ?>

        <tr>
            <td colspan="7">
                Belum ada tiket pengaduan.
            </td>
        </tr>

        <?php endif; ?>

    </table>

</div>

<?php layout_akhir(); ?>