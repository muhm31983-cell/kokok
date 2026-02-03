<?php
/**
 * Jadwal Mengajar Guru - SIAKAD SMKN 1 LEMAHABANG
 * Menampilkan jadwal mengajar guru
 * 
 * @version 2.0
 */

// Load configuration
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/functions.php';

// Check role
requireRole('guru');

$pageTitle = 'Jadwal Mengajar';
$userId = getUserId();

// Get jadwal guru
$stmt = $pdo->prepare("
    SELECT * FROM mapel 
    WHERE guru_id = ?
    ORDER BY FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'), jam_mulai
");
$stmt->execute([$userId]);
$allJadwal = $stmt->fetchAll();

// Group jadwal by day
$jadwalByHari = [];
foreach ($allJadwal as $j) {
    $jadwalByHari[$j['hari']][] = $j;
}

// Days order
$hariOrder = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$hariIni = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][date('w')];

// Count stats
$totalMapel = count($allJadwal);
$jadwalHariIni = $jadwalByHari[$hariIni] ?? [];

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
            <!-- Stats -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="glass-card p-5 fade-in">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-green-500/20 flex items-center justify-center">
                            <i class="fas fa-book text-xl text-green-400"></i>
                        </div>
                        <div>
                            <p class="text-white/60 text-sm">Total Jadwal Mengajar</p>
                            <p class="text-2xl font-bold"><?= $totalMapel ?> <span class="text-sm font-normal text-white/60">sesi</span></p>
                        </div>
                    </div>
                </div>
                <div class="glass-card p-5 fade-in" style="animation-delay: 0.1s">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-blue-500/20 flex items-center justify-center">
                            <i class="fas fa-calendar-day text-xl text-blue-400"></i>
                        </div>
                        <div>
                            <p class="text-white/60 text-sm">Jadwal Hari Ini (<?= $hariIni ?>)</p>
                            <p class="text-2xl font-bold"><?= count($jadwalHariIni) ?> <span class="text-sm font-normal text-white/60">mapel</span></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Jadwal Hari Ini Highlight -->
            <?php if (!empty($jadwalHariIni)): ?>
                <div class="glass-card p-6 border-2 border-green-500/30 fade-in" style="animation-delay: 0.2s">
                    <h2 class="text-lg font-semibold flex items-center gap-2 mb-4">
                        <span class="w-3 h-3 bg-green-400 rounded-full animate-pulse"></span>
                        Jadwal Hari Ini - <?= $hariIni ?>
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <?php foreach ($jadwalHariIni as $jadwal): ?>
                            <div class="p-4 rounded-xl bg-green-500/10 border border-green-500/20">
                                <div class="flex items-center gap-3 mb-2">
                                    <div class="w-10 h-10 rounded-lg bg-green-500/20 flex items-center justify-center">
                                        <i class="fas fa-book text-green-400"></i>
                                    </div>
                                    <div>
                                        <p class="font-semibold"><?= htmlspecialchars($jadwal['nama_mapel']) ?></p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 text-sm text-white/60">
                                    <i class="fas fa-clock"></i>
                                    <span><?= formatJam($jadwal['jam_mulai']) ?> - <?= formatJam($jadwal['jam_selesai']) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Jadwal Lengkap -->
            <div class="glass-card p-6 fade-in" style="animation-delay: 0.3s">
                <h2 class="text-lg font-semibold flex items-center gap-2 mb-6">
                    <i class="fas fa-calendar-week text-blue-400"></i>
                    Jadwal Mengajar Mingguan
                </h2>

                <?php if (empty($allJadwal)): ?>
                    <div class="text-center py-12 text-white/50">
                        <i class="fas fa-calendar-xmark text-5xl mb-4"></i>
                        <p class="text-lg">Belum ada jadwal mengajar</p>
                        <p class="text-sm mt-2">Hubungi admin untuk menambahkan jadwal</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($hariOrder as $hari): ?>
                            <?php $isToday = ($hari === $hariIni); ?>
                            <div class="rounded-xl overflow-hidden <?= $isToday ? 'ring-2 ring-green-500' : '' ?>">
                                <!-- Day Header -->
                                <div class="px-4 py-3 bg-white/5 flex items-center justify-between <?= $isToday ? 'bg-green-500/20' : '' ?>">
                                    <h3 class="font-semibold flex items-center gap-2">
                                        <?php if ($isToday): ?>
                                            <span class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></span>
                                        <?php endif; ?>
                                        <?= $hari ?>
                                        <?php if ($isToday): ?>
                                            <span class="text-xs text-green-400">(Hari ini)</span>
                                        <?php endif; ?>
                                    </h3>
                                    <span class="text-sm text-white/50">
                                        <?= isset($jadwalByHari[$hari]) ? count($jadwalByHari[$hari]) : 0 ?> mapel
                                    </span>
                                </div>

                                <!-- Jadwal List -->
                                <?php if (isset($jadwalByHari[$hari]) && !empty($jadwalByHari[$hari])): ?>
                                    <div class="divide-y divide-white/5 bg-white/5">
                                        <?php foreach ($jadwalByHari[$hari] as $jadwal): ?>
                                            <div class="flex items-center gap-4 p-4 hover:bg-white/5 transition-colors">
                                                <!-- Time -->
                                                <div class="text-center min-w-[90px]">
                                                    <p class="text-lg font-bold text-green-400"><?= formatJam($jadwal['jam_mulai']) ?></p>
                                                    <p class="text-xs text-white/50"><?= formatJam($jadwal['jam_selesai']) ?></p>
                                                </div>
                                                
                                                <!-- Divider -->
                                                <div class="w-1 h-12 bg-gradient-to-b from-green-500 to-green-700 rounded-full"></div>
                                                
                                                <!-- Subject Info -->
                                                <div class="flex-1">
                                                    <p class="font-semibold"><?= htmlspecialchars($jadwal['nama_mapel']) ?></p>
                                                    <?php 
                                                    $start = strtotime($jadwal['jam_mulai']);
                                                    $end = strtotime($jadwal['jam_selesai']);
                                                    $duration = ($end - $start) / 60;
                                                    ?>
                                                    <p class="text-sm text-white/50">Durasi: <?= $duration ?> menit</p>
                                                </div>

                                                <!-- Action -->
                                                <a href="input_nilai.php" class="px-3 py-2 rounded-lg bg-white/10 hover:bg-white/20 text-sm transition-colors">
                                                    <i class="fas fa-pen mr-1"></i> Input Nilai
                                                </a>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="p-4 text-center text-white/40 bg-white/5">
                                        <i class="fas fa-coffee mr-2"></i>Tidak ada jadwal
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>

        <!-- Footer -->
        <?php include __DIR__ . '/../../layout/footer.php'; ?>
    </div>
</div>
