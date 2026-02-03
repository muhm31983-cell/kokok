<?php
/**
 * Riwayat Absensi - SIAKAD SMKN 1 LEMAHABANG
 * Menampilkan data riwayat absensi dengan filter tanggal
 * 
 * @version 2.0
 */

// Load configuration
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/functions.php';

// Check role
requireRole('petugas');

$pageTitle = 'Riwayat Absensi';
$userId = getUserId();

// Filter Tanggal
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');

// Get Data Absensi by Date
$stmt = $pdo->prepare("
    SELECT a.*, u.full_name, sd.nis, sd.kelas, u.foto
    FROM absensi a
    JOIN users u ON a.siswa_id = u.id
    LEFT JOIN siswa_details sd ON u.id = sd.user_id
    WHERE DATE(a.waktu_scan) = ?
    ORDER BY a.waktu_scan DESC
");
$stmt->execute([$tanggal]);
$absensiList = $stmt->fetchAll();

// Count Stats for selected date
$hadir = 0;
$terlambat = 0;
foreach ($absensiList as $a) {
    if ($a['status'] === 'Hadir') $hadir++;
    if ($a['status'] === 'Terlambat') $terlambat++;
}
$total = count($absensiList);

// Include header
include __DIR__ . '/../../layout/header.php';
?>

<!-- Main Layout Container -->
<div class="flex min-h-screen">
    <!-- Sidebar -->
    <?php include __DIR__ . '/../../layout/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="flex-1 lg:ml-64 flex flex-col">
        <!-- Topbar -->
        <?php include __DIR__ . '/../../layout/topbar.php'; ?>

        <!-- Page Content -->
        <main class="flex-1 p-4 lg:p-6 space-y-6">
            <!-- Filter & Summary -->
            <div class="glass-card p-6 fade-in">
                <div class="flex flex-col md:flex-row items-center justify-between gap-4 mb-6">
                    <h2 class="text-xl font-bold flex items-center gap-2">
                        <i class="fas fa-calendar-alt text-blue-400"></i>
                        Riwayat: <?= formatTanggal($tanggal) ?>
                    </h2>

                    <!-- Date Filter -->
                    <form action="" method="GET" class="flex items-center gap-2">
                        <input type="date" name="tanggal" value="<?= $tanggal ?>" max="<?= date('Y-m-d') ?>"
                               class="bg-white/10 border border-white/20 rounded-lg px-4 py-2 text-white outline-none focus:border-blue-500">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-lg transition-colors">
                            <i class="fas fa-filter"></i>
                        </button>
                    </form>
                </div>

                <!-- Mini Stats -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="bg-blue-500/10 p-4 rounded-xl border border-blue-500/20 flex items-center justify-between">
                        <div>
                            <p class="text-xs text-white/50">Total Scan</p>
                            <p class="text-xl font-bold text-blue-400"><?= $total ?></p>
                        </div>
                        <i class="fas fa-list text-2xl text-blue-500/30"></i>
                    </div>
                    <div class="bg-green-500/10 p-4 rounded-xl border border-green-500/20 flex items-center justify-between">
                        <div>
                            <p class="text-xs text-white/50">Hadir Tepat Waktu</p>
                            <p class="text-xl font-bold text-green-400"><?= $hadir ?></p>
                        </div>
                        <i class="fas fa-check text-2xl text-green-500/30"></i>
                    </div>
                    <div class="bg-yellow-500/10 p-4 rounded-xl border border-yellow-500/20 flex items-center justify-between">
                        <div>
                            <p class="text-xs text-white/50">Terlambat</p>
                            <p class="text-xl font-bold text-yellow-400"><?= $terlambat ?></p>
                        </div>
                        <i class="fas fa-clock text-2xl text-yellow-500/30"></i>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="glass-card overflow-hidden fade-in" style="animation-delay: 0.2s">
                <?php if ($total === 0): ?>
                    <div class="p-12 text-center">
                        <div class="w-16 h-16 bg-white/5 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-calendar-xmark text-2xl text-white/30"></i>
                        </div>
                        <h3 class="text-lg font-medium text-white/80">Tidak ada data absensi</h3>
                        <p class="text-white/50 text-sm">Tidak ada data scan pada tanggal ini.</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-white/50 uppercase bg-white/5 border-b border-white/10">
                                <tr>
                                    <th class="px-6 py-4">Siswa</th>
                                    <th class="px-6 py-4">Waktu Scan</th>
                                    <th class="px-6 py-4">Status</th>
                                    <th class="px-6 py-4 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/5">
                                <?php foreach ($absensiList as $row): ?>
                                    <tr class="hover:bg-white/5 transition-colors">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-4">
                                                <img class="w-10 h-10 rounded-full object-cover border border-white/20" 
                                                     src="<?= getPhotoUrl($row['foto']) ?>" 
                                                     onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($row['full_name']) ?>&background=random'"
                                                     alt="Foto">
                                                <div class="font-medium text-white">
                                                    <div><?= htmlspecialchars($row['full_name']) ?></div>
                                                    <div class="text-xs text-white/50"><?= htmlspecialchars($row['kelas'] ?? '-') ?> • <?= htmlspecialchars($row['nis']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 font-mono text-white/80">
                                            <i class="far fa-clock mr-2 text-white/40"></i>
                                            <?= date('H:i:s', strtotime($row['waktu_scan'])) ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium 
                                                <?= $row['status'] === 'Hadir' ? 'bg-green-500/10 text-green-400 border border-green-500/20' : 'bg-yellow-500/10 text-yellow-400 border border-yellow-500/20' ?>">
                                                <span class="w-1.5 h-1.5 rounded-full <?= $row['status'] === 'Hadir' ? 'bg-green-400' : 'bg-yellow-400' ?>"></span>
                                                <?= $row['status'] ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <!-- Example action: delete (if needed) -->
                                            <button onclick="deleteAbsensi(<?= $row['id'] ?>)" class="text-red-400 hover:text-red-300 transition-colors p-2" title="Hapus">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>

        <!-- Footer -->
        <?php include __DIR__ . '/../../layout/footer.php'; ?>
    </div>
</div>

<script>
function deleteAbsensi(id) {
    confirmDelete('Yakin ingin menghapus data absensi ini?').then((result) => {
        if (result.isConfirmed) {
            // Implement simple delete via fetch (omitted for brevity, assume simple integration logic)
            // For now just show alert
             Swal.fire('Info', 'Fitur hapus belum diimplementasikan di demo ini.', 'info');
        }
    });
}
</script>
