<?php

require_once 'auth.php';

wajib_login();

$user = $_SESSION['user'];
$role = $user['role'];
$id_user = $user['id_user'];

layout_awal('Dashboard');

if ($role === 'pelapor') {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM tiket WHERE id_pelapor = ?"
    );
    $stmt->execute([$id_user]);
    $total = $stmt->fetchColumn();

} elseif ($role === 'teknisi') {
    $stmt = $pdo->prepare(
        "SELECT COUNT(DISTINCT id_tiket)
         FROM assignments WHERE id_teknisi = ?"
    );
    $stmt->execute([$id_user]);
    $total = $stmt->fetchColumn();

} else {
    $total = $pdo->query(
        "SELECT COUNT(*) FROM tiket"
    )->fetchColumn();
}

if ($role === 'pelapor') {
    $stmt = $pdo->prepare(
        "SELECT status, COUNT(*) AS jumlah
         FROM tiket
         WHERE id_pelapor = ?
         GROUP BY status"
    );
    $stmt->execute([$id_user]);
    $jumlah = $stmt->fetchAll();

} elseif ($role === 'teknisi') {
    $stmt = $pdo->prepare(
        "SELECT t.status, COUNT(DISTINCT t.id_tiket) AS jumlah
         FROM tiket t
         JOIN assignments a ON a.id_tiket = t.id_tiket
         WHERE a.id_teknisi = ?
         GROUP BY t.status"
    );
    $stmt->execute([$id_user]);
    $jumlah = $stmt->fetchAll();

} else {
    $jumlah = $pdo->query(
        "SELECT status, COUNT(*) AS jumlah
         FROM tiket
         GROUP BY status"
    )->fetchAll();
}

?>

<section class="dashboard-welcome">
    <div>
        <span class="welcome-label">SISTEM INFORMASI SEKOLAH</span>
        <h1>Dashboard Helpdesk</h1>
        <p>Selamat datang, <strong><?= e($user['nama']) ?></strong>!</p>
        <span class="role-label">Akun: <?= e($role) ?></span>
    </div>
    <div class="welcome-icon">🏫</div>
</section>

<section class="dashboard-stats">
    <div class="stat-card stat-total">
        <div class="stat-icon">🎫</div>
        <div>
            <p>Total Pengaduan</p>
            <h2><?= (int)$total ?></h2>
            <small>Jumlah tiket sesuai akun</small>
        </div>
    </div>

    <?php foreach ($jumlah as $j): ?>
        <div class="stat-card">
            <div class="stat-icon">📌</div>
            <div>
                <p><?= e(ucfirst($j['status'])) ?></p>
                <h2><?= (int)$j['jumlah'] ?></h2>
                <small>Jumlah tiket</small>
            </div>
        </div>
    <?php endforeach; ?>
</section>

<section class="dashboard-section">
    <div class="section-heading">
        <div>
            <h2>Menu Helpdesk Sekolah</h2>
            <p>Pilih layanan yang ingin kamu buka.</p>
        </div>
    </div>

    <div class="menu-dashboard">

        <a href="index.php" class="menu-item">
            <span class="menu-icon">🏠</span>
            <b>Dashboard</b>
            <small>Halaman utama sistem</small>
        </a>

        <a href="tiket/index.php" class="menu-item">
            <span class="menu-icon">🎫</span>
            <b>Tiket Pengaduan</b>
            <small>Lihat dan kelola laporan</small>
        </a>

        <?php if ($role === 'admin'): ?>
        <a href="assignment.php" class="menu-item">
            <span class="menu-icon">📋</span>
            <b>Penugasan</b>
            <small>Menugaskan teknisi</small>
        </a>
        <?php endif; ?>

        <?php if ($role === 'teknisi'): ?>
        <a href="update.php" class="menu-item">
            <span class="menu-icon">🔧</span>
            <b>Pengerjaan</b>
            <small>Daftar tugas perbaikan</small>
        </a>
        <?php endif; ?>

        <?php if ($role === 'kepala_sapras'): ?>
        <a href="verifikasi/index.php" class="menu-item">
            <span class="menu-icon">✅</span>
            <b>Verifikasi</b>
            <small>Periksa hasil pekerjaan</small>
        </a>
        <?php endif; ?>

        <?php if (in_array($role, ['admin', 'kepala_sapras'], true)): ?>
        <a href="laporan/index.php" class="menu-item">
            <span class="menu-icon">📊</span>
            <b>Laporan</b>
            <small>Rekap data pengaduan</small>
        </a>
        <?php endif; ?>

    </div>
</section>

<section class="dashboard-section">
    <div class="section-heading">
        <div>
            <h2>Statistik Pengaduan</h2>
            <p>Ringkasan status tiket pengaduan.</p>
        </div>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Status Tiket</th>
                    <th>Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($jumlah)): ?>
                <tr>
                    <td colspan="3" class="empty-data">
                        Belum ada data pengaduan.
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($jumlah as $i => $j): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td>
                            <span class="status-badge">
                                <?= e(ucfirst($j['status'])) ?>
                            </span>
                        </td>
                        <td><strong><?= (int)$j['jumlah'] ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="dashboard-section flow-section">
    <div class="section-heading">
        <div>
            <h2>Alur Sistem Helpdesk</h2>
            <p>Tahapan penanganan pengaduan fasilitas sekolah.</p>
        </div>
    </div>

    <div class="system-flow">
        <div class="flow-item">
            <span>1</span>
            <b>Pengaduan</b>
            <small>Pelapor membuat tiket</small>
        </div>
        <div class="flow-item">
            <span>2</span>
            <b>Penugasan</b>
            <small>Admin memilih teknisi</small>
        </div>
        <div class="flow-item">
            <span>3</span>
            <b>Perbaikan</b>
            <small>Teknisi menangani masalah</small>
        </div>
        <div class="flow-item">
            <span>4</span>
            <b>Verifikasi</b>
            <small>Kepala Sapras memeriksa</small>
        </div>
        <div class="flow-item">
            <span>5</span>
            <b>Selesai</b>
            <small>Tiket ditutup</small>
        </div>
    </div>
</section>

<?php layout_akhir(); ?>