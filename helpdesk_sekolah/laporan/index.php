<?php

require_once '../auth.php';

wajib_role(['admin', 'kepala_sapras']);

$total = $pdo->query(
    "SELECT COUNT(*) FROM tiket"
)->fetchColumn();

$statistik = $pdo->query(
    "SELECT status, COUNT(*) AS jumlah
     FROM tiket
     GROUP BY status
     ORDER BY status"
)->fetchAll();

$data = $pdo->query(
    "SELECT t.id_tiket, t.judul, t.lokasi,
            t.kategori, t.prioritas, t.status,
            t.created_at,
            u.nama AS nama_pelapor
     FROM tiket t
     JOIN users u ON t.id_pelapor = u.id_user
     ORDER BY t.created_at DESC"
)->fetchAll();

layout_awal('Laporan Pengaduan');

?>

<div class="card">
    <h2>Laporan Pengaduan Sekolah</h2>
    <p>Rekapitulasi pengaduan dan layanan perbaikan fasilitas sekolah.</p>
</div>

<div class="card">
    <h3>Ringkasan Pengaduan</h3>

    <div class="laporan-ringkasan">
        <div class="laporan-box">
            <span>Total Pengaduan</span>
            <h2><?= (int)$total ?></h2>
        </div>

        <?php foreach ($statistik as $s): ?>
            <div class="laporan-box">
                <span><?= e(ucfirst($s['status'])) ?></span>
                <h2><?= (int)$s['jumlah'] ?></h2>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <h3>Rekapitulasi Data Pengaduan</h3>

    <div class="table-laporan">
        <table>
            <tr>
                <th>No</th>
                <th>ID Tiket</th>
                <th>Pelapor</th>
                <th>Judul Pengaduan</th>
                <th>Lokasi</th>
                <th>Kategori</th>
                <th>Prioritas</th>
                <th>Status</th>
                <th>Tanggal</th>
            </tr>

            <?php foreach ($data as $i => $t): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= (int)$t['id_tiket'] ?></td>
                    <td><?= e($t['nama_pelapor']) ?></td>
                    <td><?= e($t['judul']) ?></td>
                    <td><?= e($t['lokasi']) ?></td>
                    <td><?= e($t['kategori'] ?? '-') ?></td>
                    <td><?= e($t['prioritas']) ?></td>
                    <td><?= e($t['status']) ?></td>
                    <td><?= e($t['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (empty($data)): ?>
                <tr>
                    <td colspan="9">Belum ada data pengaduan.</td>
                </tr>
            <?php endif; ?>
        </table>
    </div>
</div>

<style>
.laporan-ringkasan {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
}

.laporan-box {
    background: #eef4fb;
    padding: 18px;
    border-radius: 10px;
    border-left: 4px solid #1769aa;
}

.laporan-box span {
    color: #64748b;
    font-size: 14px;
}

.laporan-box h2 {
    margin: 10px 0 0;
    color: #173b68;
    font-size: 28px;
}

.table-laporan {
    overflow-x: auto;
}

.table-laporan table {
    min-width: 900px;
}

</style>

<?php layout_akhir(); ?>