<?php
/**
 * Nilai Siswa - SIAKAD SMKN 1 LEMAHABANG
 * Menampilkan transkrip nilai dari database
 * 
 * @version 2.0
 */

// Load configuration
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/functions.php';

// Check role
requireRole('siswa');

$pageTitle = 'Nilai';
$userId = getUserId();

// Get filter semester
$filterSemester = $_GET['semester'] ?? 'all';

// Get nilai siswa
$sql = "
    SELECT n.*, m.nama_mapel, u.full_name as nama_guru
    FROM nilai n
    JOIN mapel m ON n.mapel_id = m.id
    JOIN users u ON m.guru_id = u.id
    WHERE n.siswa_id = ?
";
$params = [$userId];

if ($filterSemester !== 'all') {
    $sql .= " AND n.semester = ?";
    $params[] = $filterSemester;
}

$sql .= " ORDER BY m.nama_mapel";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$nilaiList = $stmt->fetchAll();

// Calculate statistics
$totalNilai = count($nilaiList);
$sumPengetahuan = 0;
$sumKeterampilan = 0;

foreach ($nilaiList as $n) {
    $sumPengetahuan += $n['nilai_pengetahuan'];
    $sumKeterampilan += $n['nilai_keterampilan'];
}

$avgPengetahuan = $totalNilai > 0 ? $sumPengetahuan / $totalNilai : 0;
$avgKeterampilan = $totalNilai > 0 ? $sumKeterampilan / $totalNilai : 0;
$avgTotal = ($avgPengetahuan + $avgKeterampilan) / 2;

// Get grade label
function getGradeLabel($nilai) {
    if ($nilai >= 90) return ['A', 'bg-green-500/20 text-green-400'];
    if ($nilai >= 80) return ['B', 'bg-blue-500/20 text-blue-400'];
    if ($nilai >= 70) return ['C', 'bg-yellow-500/20 text-yellow-400'];
    if ($nilai >= 60) return ['D', 'bg-orange-500/20 text-orange-400'];
    return ['E', 'bg-red-500/20 text-red-400'];
}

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
            <!-- Stats Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="glass-card p-5 fade-in">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-blue-500/20 flex items-center justify-center">
                            <i class="fas fa-brain text-xl text-blue-400"></i>
                        </div>
                        <div>
                            <p class="text-white/60 text-sm">Rata-rata Pengetahuan</p>
                            <p class="text-2xl font-bold"><?= number_format($avgPengetahuan, 1) ?></p>
                        </div>
                    </div>
                </div>
                <div class="glass-card p-5 fade-in" style="animation-delay: 0.1s">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-green-500/20 flex items-center justify-center">
                            <i class="fas fa-hands text-xl text-green-400"></i>
                        </div>
                        <div>
                            <p class="text-white/60 text-sm">Rata-rata Keterampilan</p>
                            <p class="text-2xl font-bold"><?= number_format($avgKeterampilan, 1) ?></p>
                        </div>
                    </div>
                </div>
                <div class="glass-card p-5 fade-in" style="animation-delay: 0.2s">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-yellow-500/20 flex items-center justify-center">
                            <i class="fas fa-chart-line text-xl text-yellow-400"></i>
                        </div>
                        <div>
                            <p class="text-white/60 text-sm">Rata-rata Total</p>
                            <p class="text-2xl font-bold"><?= number_format($avgTotal, 1) ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter & Table -->
            <div class="glass-card p-6 fade-in" style="animation-delay: 0.3s">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
                    <h2 class="text-lg font-semibold flex items-center gap-2">
                        <i class="fas fa-scroll text-blue-400"></i>
                        Transkrip Nilai
                    </h2>
                    
                    <!-- Filter Semester -->
                    <div class="flex items-center gap-2">
                        <span class="text-sm text-white/60">Semester:</span>
                        <select onchange="window.location.href='?semester='+this.value" 
                                class="bg-white/10 border border-white/20 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-blue-500">
                            <option value="all" <?= $filterSemester === 'all' ? 'selected' : '' ?>>Semua</option>
                            <option value="Ganjil" <?= $filterSemester === 'Ganjil' ? 'selected' : '' ?>>Ganjil</option>
                            <option value="Genap" <?= $filterSemester === 'Genap' ? 'selected' : '' ?>>Genap</option>
                        </select>
                    </div>
                </div>

                <?php if (empty($nilaiList)): ?>
                    <div class="text-center py-12 text-white/50">
                        <i class="fas fa-clipboard text-5xl mb-4"></i>
                        <p class="text-lg">Belum ada data nilai</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-white/60 border-b border-white/10">
                                    <th class="pb-3 px-2">No</th>
                                    <th class="pb-3 px-2">Mata Pelajaran</th>
                                    <th class="pb-3 px-2">Guru</th>
                                    <th class="pb-3 px-2 text-center">Pengetahuan</th>
                                    <th class="pb-3 px-2 text-center">Keterampilan</th>
                                    <th class="pb-3 px-2 text-center">Rata-rata</th>
                                    <th class="pb-3 px-2 text-center">Grade</th>
                                    <th class="pb-3 px-2">Semester</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($nilaiList as $i => $nilai): ?>
                                    <?php 
                                    $avg = ($nilai['nilai_pengetahuan'] + $nilai['nilai_keterampilan']) / 2;
                                    $grade = getGradeLabel($avg);
                                    ?>
                                    <tr class="border-b border-white/5 hover:bg-white/5">
                                        <td class="py-4 px-2"><?= $i + 1 ?></td>
                                        <td class="py-4 px-2 font-medium"><?= htmlspecialchars($nilai['nama_mapel']) ?></td>
                                        <td class="py-4 px-2 text-white/70"><?= htmlspecialchars($nilai['nama_guru']) ?></td>
                                        <td class="py-4 px-2 text-center">
                                            <span class="<?= $nilai['nilai_pengetahuan'] >= 75 ? 'text-green-400' : 'text-red-400' ?>">
                                                <?= $nilai['nilai_pengetahuan'] ?>
                                            </span>
                                        </td>
                                        <td class="py-4 px-2 text-center">
                                            <span class="<?= $nilai['nilai_keterampilan'] >= 75 ? 'text-green-400' : 'text-red-400' ?>">
                                                <?= $nilai['nilai_keterampilan'] ?>
                                            </span>
                                        </td>
                                        <td class="py-4 px-2 text-center font-semibold"><?= number_format($avg, 1) ?></td>
                                        <td class="py-4 px-2 text-center">
                                            <span class="px-2 py-1 rounded-full text-xs font-bold <?= $grade[1] ?>">
                                                <?= $grade[0] ?>
                                            </span>
                                        </td>
                                        <td class="py-4 px-2">
                                            <span class="px-2 py-1 rounded-full text-xs bg-white/10">
                                                <?= $nilai['semester'] ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Keterangan Grade -->
                    <div class="mt-6 pt-4 border-t border-white/10">
                        <p class="text-sm text-white/60 mb-2">Keterangan Grade:</p>
                        <div class="flex flex-wrap gap-3 text-xs">
                            <span class="px-2 py-1 rounded bg-green-500/20 text-green-400">A: 90-100</span>
                            <span class="px-2 py-1 rounded bg-blue-500/20 text-blue-400">B: 80-89</span>
                            <span class="px-2 py-1 rounded bg-yellow-500/20 text-yellow-400">C: 70-79</span>
                            <span class="px-2 py-1 rounded bg-orange-500/20 text-orange-400">D: 60-69</span>
                            <span class="px-2 py-1 rounded bg-red-500/20 text-red-400">E: < 60</span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>

        <!-- Footer -->
        <?php include __DIR__ . '/../../layout/footer.php'; ?>
    </div>
</div>
