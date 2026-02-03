<?php
/**
 * Jadwal Pelajaran Siswa - SIAKAD SMKN 1 LEMAHABANG
 * Menampilkan jadwal pelajaran dari database
 * 
 * @version 2.0
 */

// Load configuration
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/functions.php';

// Check role
requireRole('siswa');

$pageTitle = 'Jadwal Pelajaran';
$userId = getUserId();

// Get all jadwal grouped by day
$stmt = $pdo->query("
    SELECT m.*, u.full_name as nama_guru
    FROM mapel m
    JOIN users u ON m.guru_id = u.id
    ORDER BY FIELD(m.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'), m.jam_mulai
");
$allJadwal = $stmt->fetchAll();

// Group jadwal by day
$jadwalByHari = [];
foreach ($allJadwal as $j) {
    $jadwalByHari[$j['hari']][] = $j;
}

// Days order
$hariOrder = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$hariIni = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][date('w')];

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
            <!-- Info Hari Ini -->
            <div class="glass-card p-4 flex items-center gap-4 fade-in">
                <div class="w-12 h-12 rounded-xl bg-blue-500/20 flex items-center justify-center">
                    <i class="fas fa-calendar-day text-xl text-blue-400"></i>
                </div>
                <div>
                    <p class="text-white/60 text-sm">Hari ini</p>
                    <p class="font-semibold text-lg"><?= $hariIni ?>, <?= date('d F Y') ?></p>
                </div>
            </div>

            <!-- Jadwal Table per Hari -->
            <div class="space-y-4">
                <?php foreach ($hariOrder as $hari): ?>
                    <?php $isToday = ($hari === $hariIni); ?>
                    <div class="glass-card overflow-hidden fade-in <?= $isToday ? 'ring-2 ring-blue-500' : '' ?>">
                        <!-- Day Header -->
                        <div class="px-5 py-3 bg-white/5 flex items-center justify-between <?= $isToday ? 'bg-blue-500/20' : '' ?>">
                            <h3 class="font-semibold flex items-center gap-2">
                                <?php if ($isToday): ?>
                                    <span class="w-2 h-2 bg-blue-400 rounded-full animate-pulse"></span>
                                <?php endif; ?>
                                <?= $hari ?>
                                <?php if ($isToday): ?>
                                    <span class="text-xs text-blue-400">(Hari ini)</span>
                                <?php endif; ?>
                            </h3>
                            <span class="text-sm text-white/50">
                                <?= isset($jadwalByHari[$hari]) ? count($jadwalByHari[$hari]) : 0 ?> mapel
                            </span>
                        </div>

                        <!-- Jadwal List -->
                        <?php if (isset($jadwalByHari[$hari]) && !empty($jadwalByHari[$hari])): ?>
                            <div class="divide-y divide-white/5">
                                <?php foreach ($jadwalByHari[$hari] as $jadwal): ?>
                                    <div class="flex items-center gap-4 p-4 hover:bg-white/5 transition-colors">
                                        <!-- Time -->
                                        <div class="text-center min-w-[80px]">
                                            <p class="text-lg font-bold text-blue-400"><?= formatJam($jadwal['jam_mulai']) ?></p>
                                            <p class="text-xs text-white/50"><?= formatJam($jadwal['jam_selesai']) ?></p>
                                        </div>
                                        
                                        <!-- Divider -->
                                        <div class="w-1 h-12 bg-gradient-to-b from-blue-500 to-blue-700 rounded-full"></div>
                                        
                                        <!-- Subject Info -->
                                        <div class="flex-1">
                                            <p class="font-semibold"><?= htmlspecialchars($jadwal['nama_mapel']) ?></p>
                                            <p class="text-sm text-white/60 flex items-center gap-1">
                                                <i class="fas fa-user-tie"></i>
                                                <?= htmlspecialchars($jadwal['nama_guru']) ?>
                                            </p>
                                        </div>

                                        <!-- Duration Badge -->
                                        <div class="hidden sm:block">
                                            <?php 
                                            $start = strtotime($jadwal['jam_mulai']);
                                            $end = strtotime($jadwal['jam_selesai']);
                                            $duration = ($end - $start) / 60; // in minutes
                                            ?>
                                            <span class="px-3 py-1 rounded-full text-xs bg-white/10">
                                                <?= $duration ?> menit
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="p-6 text-center text-white/40">
                                <i class="fas fa-coffee mr-2"></i>Tidak ada jadwal
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </main>

        <!-- Footer -->
        <?php include __DIR__ . '/../../layout/footer.php'; ?>
    </div>
</div>
