<?php
/**
 * Dashboard Petugas - SIAKAD SMKN 1 LEMAHABANG
 * Menampilkan rangkuman data absensi dan scan QR
 * 
 * @version 2.0
 */

// Load configuration
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/functions.php';

// Check role - only petugas can access
requireRole('petugas');

$pageTitle = 'Dashboard';
$userId = getUserId();

// Get petugas data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$petugas = $stmt->fetch();

// Count absensi hari ini
$stmtHariIni = $pdo->query("
    SELECT COUNT(*) as total 
    FROM absensi 
    WHERE DATE(waktu_scan) = CURDATE()
");
$absensiHariIni = $stmtHariIni->fetch()['total'];

// Count siswa hadir
$stmtHadir = $pdo->query("
    SELECT COUNT(*) as total 
    FROM absensi 
    WHERE DATE(waktu_scan) = CURDATE() AND status = 'Hadir'
");
$siswaHadir = $stmtHadir->fetch()['total'];

// Count siswa terlambat
$stmtTerlambat = $pdo->query("
    SELECT COUNT(*) as total 
    FROM absensi 
    WHERE DATE(waktu_scan) = CURDATE() AND status = 'Terlambat'
");
$siswaTerlambat = $stmtTerlambat->fetch()['total'];

// Count total siswa
$stmtSiswa = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'siswa'");
$totalSiswa = $stmtSiswa->fetch()['total'];

// Get recent absensi
$stmtRecent = $pdo->query("
    SELECT a.*, u.full_name, sd.nis, sd.kelas
    FROM absensi a
    JOIN users u ON a.siswa_id = u.id
    LEFT JOIN siswa_details sd ON u.id = sd.user_id
    WHERE DATE(a.waktu_scan) = CURDATE()
    ORDER BY a.waktu_scan DESC
    LIMIT 10
");
$recentAbsensi = $stmtRecent->fetchAll();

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
            <!-- Welcome Banner -->
            <div class="glass-card p-6 fade-in">
                <div class="flex flex-col md:flex-row items-center gap-6">
                    <img src="<?= getPhotoUrl($petugas['foto']) ?>" 
                         alt="Profile" 
                         class="w-24 h-24 rounded-2xl object-cover border-4 border-white/20 shadow-xl"
                         onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($petugas['full_name']) ?>&background=8b5cf6&color=fff&size=96'">
                    <div class="text-center md:text-left">
                        <p class="text-white/60 text-sm">Selamat datang,</p>
                        <h1 class="text-2xl lg:text-3xl font-bold mb-1"><?= htmlspecialchars($petugas['full_name']) ?></h1>
                        <p class="text-purple-400">Petugas Piket</p>
                    </div>
                    <div class="md:ml-auto">
                        <a href="scan.php" class="inline-flex items-center gap-2 px-6 py-3 bg-gradient-to-r from-purple-500 to-purple-700 rounded-xl font-semibold hover:from-purple-600 hover:to-purple-800 transition-all shadow-lg hover:shadow-purple-500/30">
                            <i class="fas fa-qrcode text-xl"></i>
                            Mulai Scan
                        </a>
                    </div>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Total Siswa -->
                <div class="glass-card p-5 fade-in pulse-glow" style="animation-delay: 0.1s">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-blue-500 to-blue-700 flex items-center justify-center shadow-lg">
                            <i class="fas fa-users text-2xl"></i>
                        </div>
                        <div>
                            <p class="text-white/60 text-sm">Total Siswa</p>
                            <p class="text-2xl font-bold"><?= $totalSiswa ?></p>
                        </div>
                    </div>
                </div>

                <!-- Absensi Hari Ini -->
                <div class="glass-card p-5 fade-in pulse-glow" style="animation-delay: 0.2s">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-purple-500 to-purple-700 flex items-center justify-center shadow-lg">
                            <i class="fas fa-clipboard-check text-2xl"></i>
                        </div>
                        <div>
                            <p class="text-white/60 text-sm">Scan Hari Ini</p>
                            <p class="text-2xl font-bold"><?= $absensiHariIni ?></p>
                        </div>
                    </div>
                </div>

                <!-- Hadir -->
                <div class="glass-card p-5 fade-in pulse-glow" style="animation-delay: 0.3s">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-green-500 to-green-700 flex items-center justify-center shadow-lg">
                            <i class="fas fa-check-circle text-2xl"></i>
                        </div>
                        <div>
                            <p class="text-white/60 text-sm">Hadir</p>
                            <p class="text-2xl font-bold"><?= $siswaHadir ?></p>
                        </div>
                    </div>
                </div>

                <!-- Terlambat -->
                <div class="glass-card p-5 fade-in pulse-glow" style="animation-delay: 0.4s">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-yellow-500 to-orange-600 flex items-center justify-center shadow-lg">
                            <i class="fas fa-clock text-2xl"></i>
                        </div>
                        <div>
                            <p class="text-white/60 text-sm">Terlambat</p>
                            <p class="text-2xl font-bold"><?= $siswaTerlambat ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Scan Button (Mobile) -->
            <div class="lg:hidden">
                <a href="scan.php" class="glass-card p-6 flex items-center justify-center gap-3 text-center bg-gradient-to-r from-purple-500/20 to-purple-700/20 border-purple-500/50">
                    <i class="fas fa-qrcode text-3xl text-purple-400"></i>
                    <span class="text-xl font-semibold">Scan QR Code</span>
                </a>
            </div>

            <!-- Recent Absensi -->
            <div class="glass-card p-6 fade-in" style="animation-delay: 0.5s">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-semibold flex items-center gap-2">
                        <i class="fas fa-history text-purple-400"></i>
                        Absensi Terbaru Hari Ini
                    </h2>
                    <a href="riwayat.php" class="text-purple-400 hover:text-purple-300 text-sm flex items-center gap-1">
                        Lihat Semua <i class="fas fa-arrow-right"></i>
                    </a>
                </div>

                <?php if (empty($recentAbsensi)): ?>
                    <div class="text-center py-12 text-white/50">
                        <i class="fas fa-qrcode text-5xl mb-4"></i>
                        <p class="text-lg">Belum ada absensi hari ini</p>
                        <p class="text-sm mt-2">Mulai scan QR Code untuk mencatat kehadiran</p>
                        <a href="scan.php" class="inline-block mt-4 px-6 py-2 bg-purple-500 rounded-lg hover:bg-purple-600 transition-colors">
                            <i class="fas fa-qrcode mr-2"></i>Mulai Scan
                        </a>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-white/60 border-b border-white/10">
                                    <th class="pb-3 px-2">Siswa</th>
                                    <th class="pb-3 px-2">NIS</th>
                                    <th class="pb-3 px-2">Kelas</th>
                                    <th class="pb-3 px-2">Waktu</th>
                                    <th class="pb-3 px-2">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentAbsensi as $absen): ?>
                                    <tr class="border-b border-white/5 hover:bg-white/5">
                                        <td class="py-3 px-2 font-medium"><?= htmlspecialchars($absen['full_name']) ?></td>
                                        <td class="py-3 px-2"><?= htmlspecialchars($absen['nis'] ?? '-') ?></td>
                                        <td class="py-3 px-2"><?= htmlspecialchars($absen['kelas'] ?? '-') ?></td>
                                        <td class="py-3 px-2"><?= date('H:i:s', strtotime($absen['waktu_scan'])) ?></td>
                                        <td class="py-3 px-2">
                                            <span class="px-2 py-1 rounded-full text-xs <?= $absen['status'] === 'Hadir' ? 'bg-green-500/20 text-green-400' : 'bg-yellow-500/20 text-yellow-400' ?>">
                                                <?= $absen['status'] ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Quick Actions -->
            <div class="grid grid-cols-2 gap-4 fade-in" style="animation-delay: 0.6s">
                <a href="scan.php" class="glass-card p-5 text-center hover:bg-white/15 transition-all hover:-translate-y-1">
                    <div class="w-12 h-12 rounded-xl bg-purple-500/20 flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-qrcode text-xl text-purple-400"></i>
                    </div>
                    <p class="font-medium">Scan QR</p>
                </a>
                <a href="riwayat.php" class="glass-card p-5 text-center hover:bg-white/15 transition-all hover:-translate-y-1">
                    <div class="w-12 h-12 rounded-xl bg-blue-500/20 flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-clipboard-list text-xl text-blue-400"></i>
                    </div>
                    <p class="font-medium">Riwayat</p>
                </a>
            </div>
        </main>

        <!-- Footer -->
        <?php include __DIR__ . '/../../layout/footer.php'; ?>
    </div>
</div>
