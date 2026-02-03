<?php
/**
 * Dashboard Siswa - SIAKAD SMKN 1 LEMAHABANG
 * Menampilkan rangkuman data siswa
 * 
 * @version 2.0
 */

// Load configuration
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/functions.php';

// Check role - only siswa can access
requireRole('siswa');

$pageTitle = 'Dashboard';
$userId = getUserId();

// Get siswa details
$stmt = $pdo->prepare("
    SELECT u.*, sd.nis, sd.kelas, sd.kompetensi_keahlian, sd.email, sd.hp, sd.alamat
    FROM users u
    LEFT JOIN siswa_details sd ON u.id = sd.user_id
    WHERE u.id = ?
");
$stmt->execute([$userId]);
$siswa = $stmt->fetch();

// Count total mapel (jadwal)
$stmtMapel = $pdo->query("SELECT COUNT(*) as total FROM mapel");
$totalMapel = $stmtMapel->fetch()['total'];

// Count kehadiran bulan ini
$stmtAbsen = $pdo->prepare("
    SELECT COUNT(*) as total 
    FROM absensi 
    WHERE siswa_id = ? 
    AND MONTH(waktu_scan) = MONTH(CURRENT_DATE())
    AND YEAR(waktu_scan) = YEAR(CURRENT_DATE())
");
$stmtAbsen->execute([$userId]);
$totalHadir = $stmtAbsen->fetch()['total'];

// Get rata-rata nilai
$stmtNilai = $pdo->prepare("
    SELECT AVG((nilai_pengetahuan + nilai_keterampilan) / 2) as rata_rata
    FROM nilai
    WHERE siswa_id = ?
");
$stmtNilai->execute([$userId]);
$rataRata = $stmtNilai->fetch()['rata_rata'] ?? 0;

// Get jadwal hari ini
$hariIni = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][date('w')];
$stmtJadwal = $pdo->prepare("
    SELECT m.*, u.full_name as nama_guru
    FROM mapel m
    JOIN users u ON m.guru_id = u.id
    WHERE m.hari = ?
    ORDER BY m.jam_mulai
");
$stmtJadwal->execute([$hariIni]);
$jadwalHariIni = $stmtJadwal->fetchAll();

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
                    <img src="<?= getPhotoUrl($siswa['foto']) ?>" 
                         alt="Profile" 
                         class="w-24 h-24 rounded-2xl object-cover border-4 border-white/20 shadow-xl"
                         onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($siswa['full_name']) ?>&background=3b82f6&color=fff&size=96'">
                    <div class="text-center md:text-left">
                        <p class="text-white/60 text-sm">Selamat datang,</p>
                        <h1 class="text-2xl lg:text-3xl font-bold mb-1"><?= htmlspecialchars($siswa['full_name']) ?></h1>
                        <p class="text-blue-400"><?= htmlspecialchars($siswa['kelas'] ?? '-') ?> • <?= htmlspecialchars($siswa['kompetensi_keahlian'] ?? '-') ?></p>
                        <p class="text-white/50 text-sm mt-1">NIS: <?= htmlspecialchars($siswa['nis'] ?? '-') ?></p>
                    </div>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Total Mapel -->
                <div class="glass-card p-5 fade-in pulse-glow" style="animation-delay: 0.1s">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-blue-500 to-blue-700 flex items-center justify-center shadow-lg">
                            <i class="fas fa-book text-2xl"></i>
                        </div>
                        <div>
                            <p class="text-white/60 text-sm">Mata Pelajaran</p>
                            <p class="text-2xl font-bold"><?= $totalMapel ?></p>
                        </div>
                    </div>
                </div>

                <!-- Kehadiran Bulan Ini -->
                <div class="glass-card p-5 fade-in pulse-glow" style="animation-delay: 0.2s">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-green-500 to-green-700 flex items-center justify-center shadow-lg">
                            <i class="fas fa-calendar-check text-2xl"></i>
                        </div>
                        <div>
                            <p class="text-white/60 text-sm">Kehadiran Bulan Ini</p>
                            <p class="text-2xl font-bold"><?= $totalHadir ?> <span class="text-sm font-normal text-white/60">hari</span></p>
                        </div>
                    </div>
                </div>

                <!-- Rata-rata Nilai -->
                <div class="glass-card p-5 fade-in pulse-glow" style="animation-delay: 0.3s">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-yellow-500 to-orange-600 flex items-center justify-center shadow-lg">
                            <i class="fas fa-chart-line text-2xl"></i>
                        </div>
                        <div>
                            <p class="text-white/60 text-sm">Rata-rata Nilai</p>
                            <p class="text-2xl font-bold"><?= number_format($rataRata, 1) ?></p>
                        </div>
                    </div>
                </div>

                <!-- Jadwal Hari Ini -->
                <div class="glass-card p-5 fade-in pulse-glow" style="animation-delay: 0.4s">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-purple-500 to-purple-700 flex items-center justify-center shadow-lg">
                            <i class="fas fa-clock text-2xl"></i>
                        </div>
                        <div>
                            <p class="text-white/60 text-sm">Jadwal Hari Ini</p>
                            <p class="text-2xl font-bold"><?= count($jadwalHariIni) ?> <span class="text-sm font-normal text-white/60">mapel</span></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Jadwal Hari Ini Section -->
            <div class="glass-card p-6 fade-in" style="animation-delay: 0.5s">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-semibold flex items-center gap-2">
                        <i class="fas fa-calendar-day text-blue-400"></i>
                        Jadwal Hari Ini (<?= $hariIni ?>)
                    </h2>
                    <a href="jadwal.php" class="text-blue-400 hover:text-blue-300 text-sm flex items-center gap-1">
                        Lihat Semua <i class="fas fa-arrow-right"></i>
                    </a>
                </div>

                <?php if (empty($jadwalHariIni)): ?>
                    <div class="text-center py-8 text-white/50">
                        <i class="fas fa-coffee text-4xl mb-3"></i>
                        <p>Tidak ada jadwal hari ini</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($jadwalHariIni as $jadwal): ?>
                            <div class="flex items-center gap-4 p-4 rounded-xl bg-white/5 hover:bg-white/10 transition-colors">
                                <div class="text-center min-w-[80px]">
                                    <p class="text-lg font-bold text-blue-400"><?= formatJam($jadwal['jam_mulai']) ?></p>
                                    <p class="text-xs text-white/50"><?= formatJam($jadwal['jam_selesai']) ?></p>
                                </div>
                                <div class="w-1 h-12 bg-gradient-to-b from-blue-500 to-blue-700 rounded-full"></div>
                                <div class="flex-1">
                                    <p class="font-semibold"><?= htmlspecialchars($jadwal['nama_mapel']) ?></p>
                                    <p class="text-sm text-white/60">
                                        <i class="fas fa-user-tie mr-1"></i>
                                        <?= htmlspecialchars($jadwal['nama_guru']) ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Quick Actions -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 fade-in" style="animation-delay: 0.6s">
                <a href="kartu.php" class="glass-card p-5 text-center hover:bg-white/15 transition-all hover:-translate-y-1">
                    <div class="w-12 h-12 rounded-xl bg-blue-500/20 flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-id-card text-xl text-blue-400"></i>
                    </div>
                    <p class="font-medium">Kartu Pelajar</p>
                </a>
                <a href="jadwal.php" class="glass-card p-5 text-center hover:bg-white/15 transition-all hover:-translate-y-1">
                    <div class="w-12 h-12 rounded-xl bg-green-500/20 flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-calendar-days text-xl text-green-400"></i>
                    </div>
                    <p class="font-medium">Jadwal</p>
                </a>
                <a href="nilai.php" class="glass-card p-5 text-center hover:bg-white/15 transition-all hover:-translate-y-1">
                    <div class="w-12 h-12 rounded-xl bg-yellow-500/20 flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-chart-line text-xl text-yellow-400"></i>
                    </div>
                    <p class="font-medium">Nilai</p>
                </a>
                <a href="profile.php" class="glass-card p-5 text-center hover:bg-white/15 transition-all hover:-translate-y-1">
                    <div class="w-12 h-12 rounded-xl bg-purple-500/20 flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-user-pen text-xl text-purple-400"></i>
                    </div>
                    <p class="font-medium">Edit Profil</p>
                </a>
            </div>
        </main>

        <!-- Footer -->
        <?php include __DIR__ . '/../../layout/footer.php'; ?>
    </div>
</div>
