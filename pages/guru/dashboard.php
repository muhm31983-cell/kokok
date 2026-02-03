<?php
/**
 * Dashboard Guru - SIAKAD SMKN 1 LEMAHABANG
 * Menampilkan rangkuman data guru
 * 
 * @version 2.0
 */

// Load configuration
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/functions.php';

// Check role - only guru can access
requireRole('guru');

$pageTitle = 'Dashboard';
$userId = getUserId();

// Get guru data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$guru = $stmt->fetch();

// Count mapel yang diajar
$stmtMapel = $pdo->prepare("SELECT COUNT(*) as total FROM mapel WHERE guru_id = ?");
$stmtMapel->execute([$userId]);
$totalMapel = $stmtMapel->fetch()['total'];

// Count total siswa
$stmtSiswa = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'siswa'");
$totalSiswa = $stmtSiswa->fetch()['total'];

// Count nilai yang sudah diinput
$stmtNilai = $pdo->prepare("
    SELECT COUNT(*) as total 
    FROM nilai n
    JOIN mapel m ON n.mapel_id = m.id
    WHERE m.guru_id = ?
");
$stmtNilai->execute([$userId]);
$totalNilai = $stmtNilai->fetch()['total'];

// Get jadwal mengajar hari ini
$hariIni = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][date('w')];
$stmtJadwal = $pdo->prepare("
    SELECT * FROM mapel 
    WHERE guru_id = ? AND hari = ?
    ORDER BY jam_mulai
");
$stmtJadwal->execute([$userId, $hariIni]);
$jadwalHariIni = $stmtJadwal->fetchAll();

// Get semua mapel yang diajar
$stmtAllMapel = $pdo->prepare("SELECT * FROM mapel WHERE guru_id = ? ORDER BY hari, jam_mulai");
$stmtAllMapel->execute([$userId]);
$semuaMapel = $stmtAllMapel->fetchAll();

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
                    <img src="<?= getPhotoUrl($guru['foto']) ?>" 
                         alt="Profile" 
                         class="w-24 h-24 rounded-2xl object-cover border-4 border-white/20 shadow-xl"
                         onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($guru['full_name']) ?>&background=22c55e&color=fff&size=96'">
                    <div class="text-center md:text-left">
                        <p class="text-white/60 text-sm">Selamat datang,</p>
                        <h1 class="text-2xl lg:text-3xl font-bold mb-1"><?= htmlspecialchars($guru['full_name']) ?></h1>
                        <p class="text-green-400">Guru Pengajar</p>
                    </div>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <!-- Mapel Diajar -->
                <div class="glass-card p-5 fade-in pulse-glow" style="animation-delay: 0.1s">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-blue-500 to-blue-700 flex items-center justify-center shadow-lg">
                            <i class="fas fa-book text-2xl"></i>
                        </div>
                        <div>
                            <p class="text-white/60 text-sm">Mapel Diajar</p>
                            <p class="text-2xl font-bold"><?= $totalMapel ?></p>
                        </div>
                    </div>
                </div>

                <!-- Total Siswa -->
                <div class="glass-card p-5 fade-in pulse-glow" style="animation-delay: 0.2s">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-green-500 to-green-700 flex items-center justify-center shadow-lg">
                            <i class="fas fa-users text-2xl"></i>
                        </div>
                        <div>
                            <p class="text-white/60 text-sm">Total Siswa</p>
                            <p class="text-2xl font-bold"><?= $totalSiswa ?></p>
                        </div>
                    </div>
                </div>

                <!-- Nilai Diinput -->
                <div class="glass-card p-5 fade-in pulse-glow" style="animation-delay: 0.3s">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-yellow-500 to-orange-600 flex items-center justify-center shadow-lg">
                            <i class="fas fa-pen-to-square text-2xl"></i>
                        </div>
                        <div>
                            <p class="text-white/60 text-sm">Nilai Diinput</p>
                            <p class="text-2xl font-bold"><?= $totalNilai ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Two Column Layout -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Jadwal Hari Ini -->
                <div class="glass-card p-6 fade-in" style="animation-delay: 0.4s">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-semibold flex items-center gap-2">
                            <i class="fas fa-calendar-day text-green-400"></i>
                            Jadwal Mengajar Hari Ini (<?= $hariIni ?>)
                        </h2>
                    </div>

                    <?php if (empty($jadwalHariIni)): ?>
                        <div class="text-center py-8 text-white/50">
                            <i class="fas fa-coffee text-4xl mb-3"></i>
                            <p>Tidak ada jadwal mengajar hari ini</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($jadwalHariIni as $jadwal): ?>
                                <div class="flex items-center gap-4 p-4 rounded-xl bg-white/5 hover:bg-white/10 transition-colors">
                                    <div class="text-center min-w-[80px]">
                                        <p class="text-lg font-bold text-green-400"><?= formatJam($jadwal['jam_mulai']) ?></p>
                                        <p class="text-xs text-white/50"><?= formatJam($jadwal['jam_selesai']) ?></p>
                                    </div>
                                    <div class="w-1 h-12 bg-gradient-to-b from-green-500 to-green-700 rounded-full"></div>
                                    <div class="flex-1">
                                        <p class="font-semibold"><?= htmlspecialchars($jadwal['nama_mapel']) ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Quick Actions -->
                <div class="glass-card p-6 fade-in" style="animation-delay: 0.5s">
                    <h2 class="text-lg font-semibold flex items-center gap-2 mb-4">
                        <i class="fas fa-bolt text-yellow-400"></i>
                        Aksi Cepat
                    </h2>

                    <div class="grid grid-cols-2 gap-4">
                        <a href="input_nilai.php" class="p-5 rounded-xl bg-white/5 text-center hover:bg-white/15 transition-all hover:-translate-y-1">
                            <div class="w-12 h-12 rounded-xl bg-blue-500/20 flex items-center justify-center mx-auto mb-3">
                                <i class="fas fa-pen-to-square text-xl text-blue-400"></i>
                            </div>
                            <p class="font-medium">Input Nilai</p>
                        </a>
                        <a href="jadwal.php" class="p-5 rounded-xl bg-white/5 text-center hover:bg-white/15 transition-all hover:-translate-y-1">
                            <div class="w-12 h-12 rounded-xl bg-green-500/20 flex items-center justify-center mx-auto mb-3">
                                <i class="fas fa-calendar-days text-xl text-green-400"></i>
                            </div>
                            <p class="font-medium">Jadwal</p>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Semua Mapel yang Diajar -->
            <div class="glass-card p-6 fade-in" style="animation-delay: 0.6s">
                <h2 class="text-lg font-semibold flex items-center gap-2 mb-4">
                    <i class="fas fa-chalkboard-user text-blue-400"></i>
                    Mata Pelajaran yang Diampu
                </h2>

                <?php if (empty($semuaMapel)): ?>
                    <div class="text-center py-8 text-white/50">
                        <i class="fas fa-book-open text-4xl mb-3"></i>
                        <p>Belum ada mata pelajaran</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-white/60 border-b border-white/10">
                                    <th class="pb-3 px-2">Mata Pelajaran</th>
                                    <th class="pb-3 px-2">Hari</th>
                                    <th class="pb-3 px-2">Jam</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($semuaMapel as $mp): ?>
                                    <tr class="border-b border-white/5 hover:bg-white/5">
                                        <td class="py-3 px-2 font-medium"><?= htmlspecialchars($mp['nama_mapel']) ?></td>
                                        <td class="py-3 px-2"><?= htmlspecialchars($mp['hari']) ?></td>
                                        <td class="py-3 px-2"><?= formatJam($mp['jam_mulai']) ?> - <?= formatJam($mp['jam_selesai']) ?></td>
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
